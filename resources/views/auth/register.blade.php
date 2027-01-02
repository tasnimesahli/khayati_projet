@extends('layouts.app')
@section('title', __('auth.register'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-2xl px-4 py-12 sm:py-16">
    <div class="card">
        <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="mx-auto h-14 w-14 dark:hidden">
        <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="mx-auto hidden h-14 w-14 dark:block">
        <h1 class="mt-4 text-center font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ __('auth.register') }}</h1>
        <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-5">
            @csrf
            <fieldset>
                <legend class="label">{{ __('auth.role') }}</legend>
                <div class="grid grid-cols-2 gap-3">
                    @foreach (['client' => __('auth.client'), 'tailor' => __('auth.tailor')] as $value => $label)
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-full border border-stone-300 px-4 py-3 font-semibold has-checked:border-emerald-atelier has-checked:bg-emerald-atelier has-checked:text-white dark:border-white/20">
                            <input type="radio" name="role" value="{{ $value }}" @checked(old('role', 'client') === $value) class="accent-saffron"> {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="error">{{ $message }}</p>@enderror
            </fieldset>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="first_name">{{ __('site.first_name') }}</label>
                    <input id="first_name" name="first_name" maxlength="80" autocomplete="given-name" class="field" value="{{ old('first_name') }}"></div>
                <div><label class="label" for="last_name">{{ __('site.last_name') }}</label>
                    <input id="last_name" name="last_name" maxlength="80" autocomplete="family-name" class="field" value="{{ old('last_name') }}"></div>
                <div><label class="label" for="name">{{ __('site.full_name') }} *</label>
                    <input id="name" name="name" required autocomplete="name" class="field" value="{{ old('name') }}">
                    @error('name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="email">{{ __('site.email') }} *</label>
                    <input id="email" type="email" name="email" required autocomplete="email" class="field" dir="ltr" value="{{ old('email') }}">
                    @error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="phone">{{ __('site.phone') }}</label>
                    <input id="phone" name="phone" autocomplete="tel" class="field" dir="ltr" value="{{ old('phone') }}"></div>
                <x-dropdown name="city" :label="__('site.city')"
                            :options="array_merge([['value' => '', 'label' => '—']], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                            :selected="old('city', '')" />
            </div>
            <div data-role-fields="tailor" class="space-y-4 rounded-3xl bg-stone-soft p-4 dark:bg-white/5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="username">{{ __('site.username') }}</label>
                        <input id="username" name="username" autocomplete="username" class="field" dir="ltr" value="{{ old('username') }}"></div>
                    <div><label class="label" for="shop_name">{{ __('site.shop_name') }}</label>
                        <input id="shop_name" name="shop_name" class="field" value="{{ old('shop_name') }}"></div>
                    <div><label class="label" for="specialty">{{ __('site.specialty') }}</label>
                        <input id="specialty" name="specialty" class="field" value="{{ old('specialty') }}"></div>
                </div>
                <div><label class="label" for="bio">{{ __('site.bio') }}</label>
                    <textarea id="bio" name="bio" rows="3" class="field">{{ old('bio') }}</textarea></div>
            </div>
            <div data-role-fields="client" class="space-y-4 rounded-3xl bg-stone-soft p-4 dark:bg-white/5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="address">{{ __('site.address') }}</label>
                        <input id="address" name="address" autocomplete="street-address" class="field" value="{{ old('address') }}"></div>
                    <x-dropdown name="gender" :label="__('site.gender')"
                                :options="array_merge([['value' => '', 'label' => '—']], collect(['female','male','other','prefer_not_say'])->map(fn ($g) => ['value' => $g, 'label' => __('auth.'.$g)])->all())"
                                :selected="old('gender', '')" />
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="password">{{ __('auth.password') }} *</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" class="field">
                    @error('password')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label" for="password_confirmation">{{ __('auth.confirm_password') }} *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
            </div>
            <button class="btn-primary w-full">{{ __('auth.register') }}</button>
        </form>
        <p class="mt-6 text-center text-sm">{{ __('auth.have_account') }}
            <a href="{{ route('login') }}" class="font-bold text-emerald-atelier hover:underline dark:text-saffron">{{ __('auth.login') }}</a></p>
    </div>
</section>
@endsection
