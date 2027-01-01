@extends('layouts.app')
@section('title', __('auth.reset'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-md px-4 py-14"><div class="card">
 <h1 class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('auth.reset') }}</h1>
 <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">@csrf
  <input type="hidden" name="token" value="{{ $token }}">
  <div><label class="label" for="email">{{ __('auth.email') }}</label>
  <input id="email" type="email" name="email" value="{{ old('email', $email) }}" required class="field">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
  <div><label class="label" for="password">{{ __('auth.new_password') }}</label>
  <input id="password" type="password" name="password" required autocomplete="new-password" class="field">@error('password')<p class="error">{{ $message }}</p>@enderror</div>
  <div><label class="label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
  <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
  <button class="btn-primary w-full">{{ __('auth.reset') }}</button>
 </form></div></section>
@endsection
