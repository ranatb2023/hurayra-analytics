@extends('layouts.app')

@section('title', 'Your profile — Hurayra Pet Foods Analytics')

@section('heading', 'Your profile')
@section('description', 'Change your name, password and profile picture.')

@section('content')
@php
    $opened = $errors->password->any() ? 'password' : ($errors->profile->any() ? 'name' : null);
@endphp
<div data-workspace-page class="mx-auto grid max-w-2xl gap-6"
     x-data="{
        open: @js($opened),
        preview: null,
        tipHidden: localStorage.getItem('profile-picture-tip') === 'dismissed',
        toggle(row) {
            this.open = this.open === row ? null : row;
            // After x-show has revealed the row.
            if (this.open) this.$nextTick(() => requestAnimationFrame(() => this.$refs[row + 'Field']?.focus()));
        },
        go(row) {
            this.open = row;
            this.$nextTick(() => requestAnimationFrame(() => {
                this.$refs.details.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
                this.$refs[row + 'Field']?.focus({ preventScroll: true });
            }));
        },
        choose() { this.$refs.avatarInput.click() },
        picked(e) {
            const f = e.target.files[0];
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.preview = f ? URL.createObjectURL(f) : null;
            if (f) this.$nextTick(() => this.$refs.savePicture.focus());
        },
        cancelPicture() {
            this.$refs.avatarInput.value = '';
            this.picked({ target: { files: [] } });
        },
        dismissTip() { this.tipHidden = true; localStorage.setItem('profile-picture-tip', 'dismissed') },
     }">

    {{-- Who you are --}}
    <section aria-labelledby="profile-name" class="flex flex-col items-center text-center">
        <form method="POST" action="{{ route('profile.avatar.store') }}" enctype="multipart/form-data" class="flex flex-col items-center">
            @csrf
            <input x-ref="avatarInput" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" tabindex="-1" aria-hidden="true" @change="picked($event)">

            <div class="relative">
                <img x-show="preview" x-cloak :src="preview" alt="New profile picture preview" class="h-28 w-28 rounded-ui-pill object-cover ring-4 ring-white shadow-md">
                <div x-show="!preview" class="rounded-ui-pill ring-4 ring-white shadow-md">
                    @include('partials.avatar', ['user' => $user, 'class' => 'h-28 w-28 text-4xl'])
                </div>
                <button type="button" @click="choose()"
                        class="profile-avatar-edit absolute -right-0.5 -bottom-0.5 flex h-9 w-9 items-center justify-center rounded-ui-pill"
                        aria-label="{{ $user->avatar_path ? 'Change profile picture' : 'Add a profile picture' }}" title="Change profile picture">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m16.86 4.49 1.69-1.69a1.88 1.88 0 1 1 2.65 2.65L10.58 16.07a4.5 4.5 0 0 1-1.9 1.13L6 18l.8-2.68a4.5 4.5 0 0 1 1.13-1.9l8.93-8.93Zm0 0L19.5 7.13"/></svg>
                </button>
            </div>

            <div x-show="preview" x-cloak class="mt-4 flex flex-wrap items-center justify-center gap-2">
                <button x-ref="savePicture" type="submit" class="ui-button-primary">Save new picture</button>
                <button type="button" @click="cancelPicture()" class="ui-button-secondary">Cancel</button>
            </div>
        </form>

        <h2 id="profile-name" class="profile-name mt-5">{{ $user->name ?: 'Your profile' }}</h2>
        <p class="mt-1 max-w-full truncate text-sm text-ui-muted">{{ $user->email }}</p>

        @error('avatar', 'avatar')
            <p role="alert" class="mt-3 rounded-ui-control bg-(--ui-danger-tint) px-3 py-2 text-sm text-(--ui-danger)">{{ $message }}</p>
        @enderror
    </section>

    {{-- Shortcuts --}}
    <nav aria-label="Profile shortcuts" class="flex flex-wrap justify-center gap-2">
        <button type="button" class="profile-chip" @click="go('name')">Name</button>
        <button type="button" class="profile-chip" @click="go('password')">Password</button>
        <button type="button" class="profile-chip" @click="choose()">Picture</button>
    </nav>

    {{-- A nudge, only while there is no picture --}}
    @unless ($user->avatar_path)
        <section x-show="!tipHidden && !preview" x-cloak aria-labelledby="picture-tip" class="profile-tip rounded-ui-panel px-5 py-5 sm:px-6">
            <div class="flex gap-4">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-ui-pill bg-white text-ui-primary shadow-sm" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.83 6.18A2.31 2.31 0 0 1 8.83 5h6.34c.83 0 1.6.45 2 1.18L18 7.5h1.25A1.75 1.75 0 0 1 21 9.25v8.5a1.75 1.75 0 0 1-1.75 1.75H4.75A1.75 1.75 0 0 1 3 17.75v-8.5A1.75 1.75 0 0 1 4.75 7.5H6l.83-1.32ZM15.75 13a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"/></svg>
                </span>
                <div class="min-w-0">
                    <h2 id="picture-tip" class="text-base">Add a profile picture</h2>
                    <p class="mt-1 text-sm leading-relaxed text-ui-secondary">It appears next to your name in the sidebar, so it's easy to see who is signed in.</p>
                </div>
            </div>
            <div class="mt-4 flex flex-wrap justify-end gap-2">
                <button type="button" @click="dismissTip()" class="profile-text-button">Dismiss</button>
                <button type="button" @click="choose()" class="ui-button-primary">Add picture</button>
            </div>
        </section>
    @endunless

    {{-- Details: each row opens in place --}}
    <section x-ref="details" aria-labelledby="profile-details" class="scroll-mt-6 overflow-hidden rounded-ui-panel border border-ui-line bg-white shadow-sm">
        <div class="px-5 pt-5 pb-3 sm:px-6">
            <h2 id="profile-details">Your details</h2>
            <p class="mt-1 text-sm text-ui-muted">What the dashboard shows for you, and how you sign in.</p>
        </div>

        <ul class="divide-y divide-slate-100 border-t border-slate-100">
            {{-- Name --}}
            <li>
                <button type="button" class="profile-row" @click="toggle('name')" :aria-expanded="open === 'name'" aria-controls="row-name">
                    <span class="profile-row-label">Name</span>
                    <span class="profile-row-value">{{ $user->name }}</span>
                    <svg class="profile-row-chevron" :class="open === 'name' && 'rotate-90'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                </button>
                <form id="row-name" x-show="open === 'name'" x-cloak method="POST" action="{{ route('profile.update') }}" class="profile-row-form">
                    @csrf
                    @method('PUT')
                    <label class="ui-field-label max-w-md">
                        Name
                        <input x-ref="nameField" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name" class="ui-field"
                               @error('name', 'profile') aria-invalid="true" aria-describedby="name-error" @enderror>
                        @error('name', 'profile')
                            <span id="name-error" class="mt-1 block text-sm font-normal text-(--ui-danger)">{{ $message }}</span>
                        @enderror
                    </label>
                    <div class="flex gap-2">
                        <button type="submit" class="ui-button-primary">Save name</button>
                        <button type="button" @click="open = null" class="ui-button-secondary">Cancel</button>
                    </div>
                </form>
            </li>

            {{-- Email: not editable here --}}
            <li class="profile-row profile-row-static">
                <span class="profile-row-label">Email</span>
                <span class="profile-row-value">
                    <span class="block truncate" title="{{ $user->email }}">{{ $user->email }}</span>
                    <span class="mt-0.5 block text-xs text-ui-muted">Your sign-in email. Ask an administrator to change it.</span>
                </span>
                <span class="w-4 shrink-0" aria-hidden="true"></span>
            </li>

            {{-- Password --}}
            <li>
                <button type="button" class="profile-row" @click="toggle('password')" :aria-expanded="open === 'password'" aria-controls="row-password">
                    <span class="profile-row-label">Password</span>
                    <span class="profile-row-value">
                        <span class="block tracking-[0.2em]" aria-label="Hidden">••••••••••••</span>
                        <span class="mt-0.5 block text-xs text-ui-muted">Changing it signs you out on other devices.</span>
                    </span>
                    <svg class="profile-row-chevron" :class="open === 'password' && 'rotate-90'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m9 6 6 6-6 6"/></svg>
                </button>
                <form id="row-password" x-show="open === 'password'" x-cloak method="POST" action="{{ route('profile.password') }}" class="profile-row-form">
                    @csrf
                    @method('PUT')
                    {{-- Lets password managers match the new password to this account. --}}
                    <input type="text" name="username" value="{{ $user->email }}" autocomplete="username" class="hidden" tabindex="-1" aria-hidden="true" readonly>
                    <label class="ui-field-label max-w-md">
                        Current password
                        <input x-ref="passwordField" type="password" name="current_password" required autocomplete="current-password" class="ui-field"
                               @error('current_password', 'password') aria-invalid="true" aria-describedby="current-password-error" @enderror>
                        @error('current_password', 'password')
                            <span id="current-password-error" class="mt-1 block text-sm font-normal text-(--ui-danger)">{{ $message }}</span>
                        @enderror
                    </label>
                    <div class="grid max-w-md gap-4">
                        <label class="ui-field-label">
                            New password <span class="font-normal text-ui-muted">· at least 12 characters</span>
                            <input type="password" name="password" required minlength="12" autocomplete="new-password" class="ui-field"
                                   @error('password', 'password') aria-invalid="true" aria-describedby="new-password-error" @enderror>
                            @error('password', 'password')
                                <span id="new-password-error" class="mt-1 block text-sm font-normal text-(--ui-danger)">{{ $message }}</span>
                            @enderror
                        </label>
                        <label class="ui-field-label">
                            Confirm new password
                            <input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password" class="ui-field">
                        </label>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="ui-button-primary">Change password</button>
                        <button type="button" @click="open = null" class="ui-button-secondary">Cancel</button>
                    </div>
                </form>
            </li>

            {{-- Picture --}}
            <li class="profile-row profile-row-static">
                <span class="profile-row-label">Picture</span>
                <span class="profile-row-value flex items-center gap-3">
                    @include('partials.avatar', ['user' => $user, 'class' => 'h-9 w-9 text-sm'])
                    <span class="text-ui-muted">{{ $user->avatar_path ? 'Shown in the sidebar' : 'Your initial is shown instead' }}</span>
                </span>
                <span class="flex shrink-0 flex-wrap justify-end gap-2">
                    <button type="button" @click="choose()" class="ui-button-secondary">{{ $user->avatar_path ? 'Change' : 'Add' }}</button>
                    @if ($user->avatar_path)
                        <form method="POST" action="{{ route('profile.avatar.destroy') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ui-button-danger">Remove</button>
                        </form>
                    @endif
                </span>
            </li>
        </ul>
    </section>

    <p class="text-center text-xs text-ui-muted">JPG, PNG or WebP pictures up to 2 MB. Square pictures look best.</p>
</div>
@endsection
