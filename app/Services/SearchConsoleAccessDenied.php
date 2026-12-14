<?php

namespace App\Services;

use RuntimeException;

final class SearchConsoleAccessDenied extends RuntimeException
{
    /** @param  bool  $connected  True when the request used a Google account linked in Settings. */
    public function __construct(public readonly string $reason, bool $connected = false)
    {
        $message = $connected ? match ($reason) {
            'api_disabled' => 'Enable the Search Console API in the Google Cloud project that owns the OAuth client.',
            'quota' => 'Google rejected the request because of a Search Console API quota. Retry after the quota resets.',
            'property_access' => 'The connected Google account cannot read this property. Reconnect Search Console in Settings > Integrations with an account that has access.',
            default => 'Check that the Search Console API is enabled and the connected Google account can read this property.',
        } : match ($reason) {
            'api_disabled' => 'Enable the Search Console API in the Google Cloud project that issued the service account key.',
            'quota' => 'Google rejected the request because of a Search Console API quota. Retry after the quota resets.',
            'property_access' => 'Grant the service account read access to the exact property in GSC_SITE_URL under Search Console > Settings > Users and permissions.',
            default => 'Check that the Search Console API is enabled and the service account has read access to the exact property in GSC_SITE_URL.',
        };

        parent::__construct('Google Search Console returned HTTP 403. '.$message, 403);
    }
}
