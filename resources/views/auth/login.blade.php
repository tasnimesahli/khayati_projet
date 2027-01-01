@extends('layouts.app')
@section('title', __('auth.login'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-md px-4 py-14">
 <div class="card">
  <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-14 w-14 mx-auto">
  <h1 class="font-display text-3xl text-center mt-4 text-emerald-atelier dark:text-ivory">{{ __('auth.login') }}</h1>
  <p class="text-center text-sm opacity-70 mt-1">{{ __('auth.demo_note') }}</p>
  <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4">@csrf
   <div><label class="label" for="identifier">{{ __('auth.identifier') }}</label>
   <input id="identifier" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username" class="field">@error('identifier')<p class="error">{{ $message }}</p>@enderror</div>
   <div><label class="label" for="password">{{ __('auth.password') }}</label>
   <input id="password" type="password" name="password" required autocomplete="current-password" class="field">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
   <div class="flex items-center justify-between text-sm">
    <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1" class="accent-emerald-atelier"> {{ __('auth.remember') }}</label>
    <a href="{{ route('password.request') }}" class="text-clay font-semibold">{{ __('auth.forgot') }}</a>
   </div>
   <button class="btn-primary w-full">{{ __('auth.login') }}</button>
  </form>
  <p class="text-sm text-center mt-6">{{ __('auth.no_account') }} <a href="{{ route('register') }}" class="text-clay font-bold">{{ __('auth.register') }}</a></p>
 </div>
</section>
@endsection
