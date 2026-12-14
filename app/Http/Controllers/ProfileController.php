<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The signed-in user's own profile: name, password and picture.
 *
 * Pictures live on the private disk and are served only to the signed-in
 * user, so the server needs no storage:link and they are never public.
 */
class ProfileController extends Controller
{
    private const DISK = 'local';

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('profile', [
            'name' => ['required', 'string', 'max:255'],
        ]);

        $request->user()->update(['name' => trim($data['name'])]);

        return redirect()->route('profile.edit')->with('status', 'Your name has been updated.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(12), 'different:current_password'],
        ], [
            'current_password.current_password' => 'Your current password is incorrect.',
            'password.different' => 'Choose a password different from your current one.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => $data['password'],
            // Signs out "remember me" logins on other devices.
            'remember_token' => Str::random(60),
        ])->save();

        // Sign out every other session too; this one carries on.
        $request->session()->regenerate();
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->getAuthIdentifier())
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }

        return redirect()->route('profile.edit')->with('status', 'Your password has been changed. Other devices have been signed out.');
    }

    public function storeAvatar(Request $request): RedirectResponse
    {
        $request->validateWithBag('avatar', [
            // No SVG: it can carry script.
            'avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=32,min_height=32,max_width=5000,max_height=5000'],
        ], [
            'avatar.max' => 'The picture must be 2 MB or smaller.',
            'avatar.mimes' => 'Use a JPG, PNG or WebP picture.',
            'avatar.image' => 'Use a JPG, PNG or WebP picture.',
        ]);

        $user = $request->user();
        $file = $request->file('avatar');
        $path = $file->storeAs('avatars', $user->getKey().'-'.Str::random(20).'.'.$file->guessExtension(), self::DISK);

        $old = $user->avatar_path;
        $user->update(['avatar_path' => $path]);
        $this->forget($old);

        return redirect()->route('profile.edit')->with('status', 'Your profile picture has been updated.');
    }

    public function destroyAvatar(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->forget($user->avatar_path);
        $user->update(['avatar_path' => null]);

        return redirect()->route('profile.edit')->with('status', 'Your profile picture has been removed.');
    }

    /** The signed-in user's picture. */
    public function avatar(Request $request): Response
    {
        $path = $request->user()->avatar_path;

        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, [
            // The URL changes with the picture, so it can be cached; private
            // because it is only for this user.
            'Cache-Control' => 'private, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function forget(?string $path): void
    {
        if ($path) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
