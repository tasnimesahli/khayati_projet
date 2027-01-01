@extends('layouts.app')
@section('title', __('auth.settings'))
@section('meta_description', __('app.meta_settings'))
@section('content')
<section class="mx-auto max-w-3xl space-y-6 px-4 py-10 sm:py-14">
    <div class="flex items-center gap-4">
        <x-user-avatar :user="$user" size="h-16 w-16 text-2xl" :ring="true" />
        <div>
            <h1 class="section-title !text-3xl">{{ __('demo.settings') }}</h1>
            <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">{{ $user->name }} · {{ __('auth.'.$user->role) }}@if ($user->username) · {{ '@'.$user->username }}@endif</p>
        </div>
    </div>

    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf @method('PUT')
        <div class="card">
            <h2 class="text-xl font-bold">{{ __('demo.account') }}</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="set-avatar">{{ __('auth.avatar') }}</label>
                    <input id="set-avatar" type="file" name="avatar" accept="image/*" class="field"></div>
                <div><label class="label" for="set-username">{{ __('demo.username') }}</label>
                    <input id="set-username" name="username" maxlength="50" class="field" dir="ltr" value="{{ old('username', $user->username) }}"></div>
                <div><label class="label" for="set-first">{{ __('demo.first_name') }}</label>
                    <input id="set-first" name="first_name" maxlength="80" class="field" value="{{ old('first_name', $user->first_name) }}"></div>
                <div><label class="label" for="set-last">{{ __('demo.last_name') }}</label>
                    <input id="set-last" name="last_name" maxlength="80" class="field" value="{{ old('last_name', $user->last_name) }}"></div>
                <div><label class="label" for="set-name">{{ __('demo.full_name') }}</label>
                    <input id="set-name" name="name" required maxlength="120" class="field" value="{{ old('name', $user->name) }}"></div>
                <div><label class="label" for="set-email">{{ __('demo.email') }}</label>
                    <input id="set-email" type="email" name="email" required class="field" dir="ltr" value="{{ old('email', $user->email) }}"></div>
                <div><label class="label" for="set-phone">{{ __('demo.phone') }} / WhatsApp</label>
                    <input id="set-phone" name="phone" maxlength="30" class="field" dir="ltr" value="{{ old('phone', $user->phone) }}"></div>
                @if (! $user->isTailor())
                    <x-dropdown name="city" :label="__('demo.city')"
                                :options="array_merge([['value' => '', 'label' => '—']], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                                :selected="old('city', $user->city ?? '')" />
                @endif
            </div>
            @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
        </div>

        @if ($user->isTailor())
            <div class="card">
                <h2 class="text-xl font-bold">{{ __('demo.public_profile') }}</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="set-shop">{{ __('demo.shop_name') }}</label>
                        <input id="set-shop" name="shop_name" required maxlength="150" class="field" value="{{ old('shop_name', $user->tailorProfile?->shop_name) }}"></div>
                    <x-dropdown name="city" :label="__('demo.city')"
                                :options="collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all()"
                                :selected="old('city', $user->tailorProfile?->city)" />
                    <div><label class="label" for="set-specialty">{{ __('demo.specialty') }}</label>
                        <input id="set-specialty" name="specialty" maxlength="150" class="field" value="{{ old('specialty', $user->tailorProfile?->specialty) }}"></div>
                    <div><label class="label" for="set-address">{{ __('demo.address') }}</label>
                        <input id="set-address" name="address" maxlength="255" class="field" value="{{ old('address', $user->tailorProfile?->address) }}"></div>
                </div>
                <div class="mt-4"><label class="label" for="set-highlights">{{ __('demo.highlights') }}</label>
                    <input id="set-highlights" name="highlights" class="field" placeholder="{{ __('demo.highlights_hint') }}"
                           value="{{ old('highlights', collect($user->tailorProfile?->highlights ?? [])->implode(', ')) }}"></div>
                <div class="mt-4"><label class="label" for="set-bio">{{ __('demo.bio') }}</label>
                    <textarea id="set-bio" name="bio" rows="3" maxlength="2000" class="field">{{ old('bio', $user->tailorProfile?->bio) }}</textarea></div>
            </div>
        @else
            <div class="card">
                <h2 class="text-xl font-bold">{{ __('demo.public_profile') }}</h2>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="set-caddress">{{ __('demo.address') }}</label>
                        <input id="set-caddress" name="address" maxlength="255" class="field" value="{{ old('address', $user->clientProfile?->address) }}"></div>
                    <x-dropdown name="gender" :label="__('demo.gender')"
                                :options="array_merge([['value' => '', 'label' => '—']], collect(['female','male','other','prefer_not_say'])->map(fn ($g) => ['value' => $g, 'label' => __('auth.'.$g)])->all())"
                                :selected="old('gender', $user->clientProfile?->gender ?? '')" />
                </div>
            </div>
        @endif
        <button class="btn-primary">{{ __('demo.save') }}</button>
    </form>

    <form method="POST" action="{{ route('settings.preferences') }}" class="space-y-6">
        @csrf @method('PUT')
        <input type="hidden" name="preferences_form" value="1">
        <div class="card">
            <h2 class="text-xl font-bold">{{ __('demo.notifications_section') }}</h2>
            <div class="mt-2 divide-y divide-stone-200 dark:divide-white/10">
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.notify_requests') }}</span>
                        <input type="checkbox" name="notify_requests" value="1" class="toggle" @checked(old('notify_requests', $user->notify_requests))>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.notify_reviews') }}</span>
                        <input type="checkbox" name="notify_reviews" value="1" class="toggle" @checked(old('notify_reviews', $user->notify_reviews))>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.notify_orders') }}</span>
                        <input type="checkbox" name="notify_orders" value="1" class="toggle" @checked(old('notify_orders', $user->notify_orders))>
                    </label>
            </div>
        </div>
        <div class="card">
            <h2 class="text-xl font-bold">{{ __('demo.preferences') }}</h2>
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <x-dropdown name="locale" :label="__('demo.language')"
                            :options="[['value' => 'fr', 'label' => 'Français'], ['value' => 'ar', 'label' => 'العربية'], ['value' => 'en', 'label' => 'English']]"
                            :selected="$user->locale" />
                <x-dropdown name="theme" :label="__('demo.theme')"
                            :options="collect(['system','light','dark'])->map(fn ($t) => ['value' => $t, 'label' => __('auth.theme_'.$t)])->all()"
                            :selected="$user->theme" />
            </div>
        </div>
        <div class="card">
            <h2 class="text-xl font-bold">{{ __('demo.privacy') }}</h2>
            <div class="mt-2 divide-y divide-stone-200 dark:divide-white/10">
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.show_phone') }}</span>
                        <input type="checkbox" name="show_phone" value="1" class="toggle" @checked(old('show_phone', $user->show_phone))>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.show_whatsapp') }}</span>
                        <input type="checkbox" name="show_whatsapp" value="1" class="toggle" @checked(old('show_whatsapp', $user->show_whatsapp))>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.show_call') }}</span>
                        <input type="checkbox" name="show_call" value="1" class="toggle" @checked(old('show_call', $user->show_call))>
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-4 py-3">
                        <span class="font-semibold">{{ __('demo.show_city') }}</span>
                        <input type="checkbox" name="show_city" value="1" class="toggle" @checked(old('show_city', $user->show_city))>
                    </label>
            </div>
        </div>
        <button class="btn-primary">{{ __('demo.save') }}</button>
    </form>

    <div class="card">
        <h2 class="text-xl font-bold">{{ __('demo.security') }}</h2>
        <form method="POST" action="{{ route('settings.password.update') }}" class="mt-5 space-y-4">
            @csrf @method('PUT')
            <div><label class="label" for="current_password">{{ __('auth.current_password') }}</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="field">
                @error('current_password')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="new_password">{{ __('auth.new_password') }}</label>
                    <input id="new_password" type="password" name="password" required autocomplete="new-password" class="field">
                    @error('password')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
            </div>
            <button class="btn-primary">{{ __('demo.save') }}</button>
        </form>
    </div>

    <div class="card !border-clay/50">
        <h2 class="text-xl font-bold text-clay">{{ __('demo.danger_zone') }}</h2>
        <p class="mt-2 text-sm text-stone-600 dark:text-stone-300">{{ __('auth.delete_warning') }}</p>
        @if (array_sum($history) > 0)
            <p class="mt-3 text-sm font-semibold">{{ __('auth.history_warning') }}</p>
            <ul class="mt-1 space-y-0.5 text-sm">
                @foreach ($history as $key => $count)
                    @if ($count > 0)<li>· {{ $count }} {{ __('auth.'.$key) }}</li>@endif
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('settings.destroy') }}" class="mt-5 space-y-3"
              onsubmit="return confirm(@js(__('auth.delete_warning')))">
            @csrf @method('DELETE')
            <div><label class="label" for="delete_password">{{ __('auth.delete_confirm_password') }}</label>
                <input id="delete_password" type="password" name="password" required autocomplete="current-password" class="field max-w-sm"></div>
            <button class="btn-danger">{{ __('demo.delete_account') }}</button>
        </form>
    </div>
</section>
@endsection
