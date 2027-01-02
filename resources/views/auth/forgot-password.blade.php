@extends('layouts.app')
@section('title', __('auth.forgot'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-md px-4 py-14"><div class="card">
 <h1 class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('auth.forgot') }}</h1>
 <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">@csrf
  <div><label class="label" for="email">{{ __('auth.email') }}</label>
  <input id="email" type="email" name="email" value="{{ old('email') }}" required class="field">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
  <button class="btn-primary w-full">{{ __('auth.send_reset') }}</button>
 </form></div></section>
@endsection
