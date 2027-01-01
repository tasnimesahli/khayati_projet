@extends('layouts.app')
@section('title', __('auth.register'))
@section('meta_description', __('app.meta_auth'))
@section('content')
<section class="mx-auto max-w-2xl px-4 py-12">
 <div class="card">
  <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-14 w-14 mx-auto">
  <h1 class="font-display text-3xl text-center mt-4 text-emerald-atelier dark:text-ivory">{{ __('auth.register') }}</h1>
  <p class="text-center text-sm opacity-70 mt-1">{{ __('auth.demo_note') }}</p>
  <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-5">@csrf
   <fieldset>
    <legend class="label">{{ __('auth.role') }}</legend>
    <div class="grid grid-cols-2 gap-3">
     @foreach (['client' => __('auth.client'), 'tailor' => __('auth.tailor')] as $value => $label)
      <label class="rounded-2xl border border-emerald-atelier/25 px-4 py-3 flex items-center gap-2 font-semibold cursor-pointer has-checked:bg-emerald-atelier has-checked:text-ivory">
       <input type="radio" name="role" value="{{ $value }}" @checked(old('role', 'client') === $value) class="accent-saffron"> {{ $label }}
      </label>
     @endforeach
    </div>
    @error('role')<p class="error">{{ $message }}</p>@enderror
   </fieldset>
   <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="label" for="name">{{ __('auth.name') }}</label>
     <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="field">
     @error('name')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="email">{{ __('auth.email') }}</label>
     <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email" class="field">
     @error('email')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="phone">{{ __('auth.phone') }}</label>
     <input id="phone" name="phone" value="{{ old('phone') }}" autocomplete="tel" class="field">
     @error('phone')<p class="error">{{ $message }}</p>@enderror</div>
   </div>
   <div data-role-fields="tailor" class="space-y-4 rounded-2xl bg-saffron/10 p-4">
    <div class="grid sm:grid-cols-2 gap-4">
     <div><label class="label" for="username">{{ __('auth.username') }}</label>
      <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" class="field">
      @error('username')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="shop_name">{{ __('auth.shop') }}</label>
      <input id="shop_name" name="shop_name" value="{{ old('shop_name') }}" class="field">
      @error('shop_name')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="city">{{ __('auth.city') }}</label>
      <select id="city" name="city" class="field">
       <option value="">—</option>
       @foreach ($cities as $city)<option value="{{ $city }}" @selected(old('city') === $city)>{{ \App\Support\Cities::label($city) }}</option>@endforeach
      </select>
      @error('city')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="specialty">{{ __('auth.specialty') }}</label>
      <input id="specialty" name="specialty" value="{{ old('specialty') }}" class="field">
      @error('specialty')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
    <div><label class="label" for="bio">{{ __('auth.bio') }}</label>
     <textarea id="bio" name="bio" rows="3" class="field">{{ old('bio') }}</textarea>
     @error('bio')<p class="error">{{ $message }}</p>@enderror</div>
   </div>
   <div data-role-fields="client" class="grid sm:grid-cols-2 gap-4">
    <div><label class="label" for="address">{{ __('auth.address') }}</label>
     <input id="address" name="address" value="{{ old('address') }}" autocomplete="street-address" class="field">
     @error('address')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="gender">{{ __('auth.gender') }}</label>
     <select id="gender" name="gender" class="field">
      <option value="">—</option>
      @foreach (['female','male','other','prefer_not_say'] as $g)
       <option value="{{ $g }}" @selected(old('gender') === $g)>{{ __('auth.'.$g) }}</option>
      @endforeach
     </select>
     @error('gender')<p class="error">{{ $message }}</p>@enderror</div>
   </div>
   <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="label" for="password">{{ __('auth.password') }}</label>
     <input id="password" type="password" name="password" required autocomplete="new-password" class="field">
     @error('password')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
     <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
   </div>
   <button class="btn-primary w-full">{{ __('auth.register') }}</button>
  </form>
  <p class="text-sm text-center mt-6">{{ __('auth.have_account') }} <a href="{{ route('login') }}" class="text-clay font-bold">{{ __('auth.login') }}</a></p>
 </div>
</section>
@endsection
