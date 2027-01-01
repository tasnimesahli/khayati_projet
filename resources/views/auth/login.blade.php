@extends('layouts.app')
@section('title', __('auth.login'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-md px-4 py-12 sm:py-16">
    <div class="card">
        <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="mx-auto h-14 w-14 dark:hidden">
        <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="mx-auto hidden h-14 w-14 dark:block">
        <h1 class="mt-4 text-center font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ __('auth.login') }}</h1>

        <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">
            @csrf
            <div><label class="label" for="identifier">{{ __('auth.identifier') }}</label>
                <input id="identifier" name="identifier" required autofocus autocomplete="username" class="field" value="{{ old('identifier') }}">
                @error('identifier')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="password">{{ __('auth.password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="field">
                @error('password')<p class="error">{{ $message }}</p>@enderror</div>
            <div class="flex items-center justify-between gap-4 text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="accent-emerald-atelier"> {{ __('auth.remember') }}</label>
                <a href="{{ route('password.request') }}" class="font-semibold text-emerald-atelier hover:underline dark:text-saffron">{{ __('auth.forgot') }}</a>
            </div>
            <button class="btn-primary w-full">{{ __('auth.login') }}</button>
        </form>
        <p class="mt-6 text-center text-sm">{{ __('auth.no_account') }}
            <a href="{{ route('register') }}" class="font-bold text-emerald-atelier hover:underline dark:text-saffron">{{ __('auth.register') }}</a></p>
    </div>
</section>
@endsection
