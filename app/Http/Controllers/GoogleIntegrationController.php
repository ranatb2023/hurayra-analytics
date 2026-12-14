<?php

namespace App\Http\Controllers;

use App\Models\GoogleConnection;
use App\Models\GoogleMarketingSnapshot;
use App\Services\GoogleAdsReportingService;
use App\Services\GoogleMarketingSync;
use App\Services\GoogleOAuth;
use App\Services\GoogleSearchConsoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

/** Settings > Integrations: link Search Console and Google Ads with a Google sign-in. */
class GoogleIntegrationController extends Controller
{
    public const SOURCES = ['gsc' => 'Search Console', 'ads' => 'Google Ads'];

    public function __construct(
        private readonly GoogleOAuth $oauth,
        private readonly GoogleSearchConsoleService $gsc,
        private readonly GoogleAdsReportingService $ads,
    ) {}

    public function index(Request $request): View
    {
        $connections = GoogleConnection::all()->keyBy('source');
        $sources = [];
        foreach (self::SOURCES as $source => $label) {
            $connection = $connections->get($source);
            $credentials = GoogleMarketingSync::credentials($source);
            $choosing = $connection && (! $connection->account_id || $request->query('choose') === $source);
            $choiceError = null;
            if ($choosing && ! $connection->reauth_required) {
                try {
                    $token = $this->oauth->accessToken($connection->refresh_token);
                    $choices = $source === 'gsc' ? $this->gsc->properties($token) : $this->ads->accounts($token);
                    $request->session()->put("google.choices.{$source}", $choices);
                } catch (RuntimeException $error) {
                    $choiceError = $error->getMessage();
                }
            }

            $sources[$source] = [
                'label' => $label,
                'connection' => $connection,
                'fallback' => $credentials && ! $credentials['connection'] ? $credentials['account'] : null,
                'fallback_via' => $credentials['via'] ?? 'env',
                'choosing' => $choosing,
                'choices' => $choosing ? $request->session()->get("google.choices.{$source}", []) : [],
                'choice_error' => $choiceError,
                'snapshot' => $credentials
                    ? GoogleMarketingSnapshot::where(['source' => $source, 'account_key' => hash('sha256', $credentials['account'])])->first()
                    : null,
            ];
        }

        return view('settings.integrations', [
            'sources' => $sources,
            'oauthConfigured' => $this->oauth->isConfigured(),
            'redirectUri' => $this->oauth->redirectUri(),
        ]);
    }

    public function connect(Request $request, string $source): RedirectResponse
    {
        if (! $this->oauth->isConfigured()) {
            return $this->back()->withErrors(['google' => 'Set GOOGLE_OAUTH_CLIENT_ID and GOOGLE_OAUTH_CLIENT_SECRET in .env before connecting.']);
        }

        $state = Str::random(40);
        $verifier = Str::random(64);
        $request->session()->put('google.oauth', [
            'source' => $source,
            'state' => $state,
            'verifier' => $verifier,
            'expires' => now()->addMinutes(10)->getTimestamp(),
        ]);

        return redirect()->away($this->oauth->authorizationUrl($source, $state, $verifier));
    }

    public function callback(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('google.oauth');
        $state = $request->query('state');
        if (! is_array($pending) || ! is_string($state) || ! hash_equals($pending['state'], $state)
            || $pending['expires'] < now()->getTimestamp()) {
            return $this->back()->withErrors(['google' => 'The Google sign-in expired or did not match this browser. Try connecting again.']);
        }
        $source = $pending['source'];
        $label = self::SOURCES[$source];
        $code = $request->query('code');
        if ($request->query('error') !== null || ! is_string($code) || $code === '') {
            return $this->back()->withErrors(['google' => "{$label} was not connected because Google access was not granted."]);
        }

        try {
            $token = $this->oauth->exchange($code, $pending['verifier']);
        } catch (RuntimeException $error) {
            return $this->back()->withErrors(['google' => $error->getMessage()]);
        }
        if (! in_array(GoogleOAuth::SCOPES[$source], $token['scopes'], true)) {
            $this->oauth->revoke($token['refresh_token']);

            return $this->back()->withErrors(['google' => "Google did not grant {$label} access. Connect again and tick the {$label} permission."]);
        }

        $previous = GoogleConnection::where('source', $source)->first();
        if ($previous && $previous->refresh_token !== $token['refresh_token']) {
            $this->oauth->revoke($previous->refresh_token);
        }
        // Signing in again as the same Google user keeps the chosen account.
        $sameUser = $previous && $previous->account_id && $token['email'] !== null && $previous->google_email === $token['email'];
        GoogleConnection::updateOrCreate(['source' => $source], [
            'google_email' => $token['email'],
            'refresh_token' => $token['refresh_token'],
            'reauth_required' => false,
            'last_error' => null,
            'connected_by' => $request->user()?->getKey(),
        ] + ($sameUser ? [] : ['account_id' => null, 'account_name' => null, 'login_customer_id' => null]));
        $request->session()->forget("google.choices.{$source}");

        if ($sameUser) {
            $this->syncAfterResponse($source);

            return $this->back()->with('status', "{$label} reconnected. A sync is running in the background.");
        }

        return $this->back()->with('status', "Google account connected. Choose the {$label} account to report on.");
    }

    public function select(Request $request, string $source): RedirectResponse
    {
        $connection = GoogleConnection::where('source', $source)->firstOrFail();
        $id = $request->validate(['account' => ['required', 'string', 'max:255']])['account'];
        $choice = collect($request->session()->get("google.choices.{$source}", []))->firstWhere('id', $id);
        if (! $choice) {
            return $this->back()->withErrors(['google' => 'Choose one of the listed accounts.']);
        }

        $connection->update([
            'account_id' => $choice['id'],
            'account_name' => $choice['name'],
            'login_customer_id' => $choice['login'],
            'last_error' => null,
        ]);
        $request->session()->forget("google.choices.{$source}");
        $this->syncAfterResponse($source);

        return $this->back()->with('status', self::SOURCES[$source]." now reports on {$choice['name']}. The first sync is running in the background.");
    }

    public function sync(string $source): RedirectResponse
    {
        if (GoogleMarketingSync::account($source) === null) {
            return $this->back()->withErrors(['google' => self::SOURCES[$source].' has no account to sync yet.']);
        }
        $this->syncAfterResponse($source);

        return $this->back()->with('status', self::SOURCES[$source].' sync started. Refresh this page in a minute to see the result.');
    }

    public function disconnect(Request $request, string $source): RedirectResponse
    {
        $connection = GoogleConnection::where('source', $source)->firstOrFail();
        $this->oauth->revoke($connection->refresh_token);
        $connection->delete();
        $request->session()->forget("google.choices.{$source}");

        return $this->back()->with('status', self::SOURCES[$source].' disconnected and Google access revoked.');
    }

    private function syncAfterResponse(string $source): void
    {
        dispatch(fn () => app(GoogleMarketingSync::class)->sync($source))->afterResponse();
    }

    private function back(): RedirectResponse
    {
        return redirect()->route('integrations.index');
    }
}
