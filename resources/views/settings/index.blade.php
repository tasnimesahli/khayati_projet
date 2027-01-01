@extends('layouts.app')
@section('title', __('auth.settings'))
@section('meta_description', __('app.meta_settings'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-12 space-y-6">
 <div class="flex items-center gap-4">
  @if ($user->avatarUrl())
   <img src="{{ $user->avatarUrl() }}" alt="" class="h-16 w-16 rounded-full object-cover border-2 border-saffron">
  @else
   <span class="h-16 w-16 rounded-full bg-emerald-atelier text-ivory grid place-items-center font-display text-2xl">{{ Str::substr($user->name, 0, 1) }}</span>
  @endif
  <div>
   <h1 class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('auth.settings') }}</h1>
   <p class="text-sm opacity-70">{{ $user->name }} · {{ __('auth.'.$user->role) }}@if($user->username) · {{ '@'.$user->username }}@endif</p>
  </div>
 </div>

 <div class="card">
  <h2 class="font-display text-2xl mb-5">{{ __('auth.profile') }}</h2>
  <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="space-y-4">
   @csrf @method('PUT')
   <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="label" for="name">{{ __('auth.name') }}</label>
     <input id="name" name="name" value="{{ old('name', $user->name) }}" required class="field">
     @error('name')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="email">{{ __('auth.email') }}</label>
     <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required class="field">
     @error('email')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="phone">{{ __('auth.phone') }}</label>
     <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="field">
     @error('phone')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="avatar">{{ __('auth.avatar') }}</label>
     <input id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="field">
     @error('avatar')<p class="error">{{ $message }}</p>@enderror</div>
   </div>
   @if ($user->isTailor())
    <div class="grid sm:grid-cols-2 gap-4">
     <div><label class="label" for="shop_name">{{ __('auth.shop') }}</label>
      <input id="shop_name" name="shop_name" value="{{ old('shop_name', $user->tailorProfile?->shop_name) }}" required class="field">
      @error('shop_name')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="city">{{ __('auth.city') }}</label>
      <select id="city" name="city" required class="field">
       @foreach ($cities as $city)
        <option value="{{ $city }}" @selected(old('city', $user->tailorProfile?->city) === $city)>{{ \App\Support\Cities::label($city) }}</option>
       @endforeach
      </select>
      @error('city')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="specialty">{{ __('auth.specialty') }}</label>
      <input id="specialty" name="specialty" value="{{ old('specialty', $user->tailorProfile?->specialty) }}" class="field">
      @error('specialty')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
    <div><label class="label" for="bio">{{ __('auth.bio') }}</label>
     <textarea id="bio" name="bio" rows="3" class="field">{{ old('bio', $user->tailorProfile?->bio) }}</textarea>
     @error('bio')<p class="error">{{ $message }}</p>@enderror</div>
   @else
    <div class="grid sm:grid-cols-2 gap-4">
     <div><label class="label" for="address">{{ __('auth.address') }}</label>
      <input id="address" name="address" value="{{ old('address', $user->clientProfile?->address) }}" class="field">
      @error('address')<p class="error">{{ $message }}</p>@enderror</div>
     <div><label class="label" for="gender">{{ __('auth.gender') }}</label>
      <select id="gender" name="gender" class="field">
       <option value="">—</option>
       @foreach (['female','male','other','prefer_not_say'] as $g)
        <option value="{{ $g }}" @selected(old('gender', $user->clientProfile?->gender) === $g)>{{ __('auth.'.$g) }}</option>
       @endforeach
      </select>
      @error('gender')<p class="error">{{ $message }}</p>@enderror</div>
    </div>
   @endif
   <button class="btn-primary">{{ __('auth.save') }}</button>
  </form>
 </div>

 <div class="card">
  <h2 class="font-display text-2xl mb-5">{{ __('auth.preferences') }}</h2>
  <form method="POST" action="{{ route('settings.preferences') }}" class="grid sm:grid-cols-2 gap-4 items-end">
   @csrf @method('PUT')
   <div><label class="label" for="locale">{{ __('auth.language') }}</label>
    <select id="locale" name="locale" class="field">
     @foreach (['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'] as $code => $label)
      <option value="{{ $code }}" @selected($user->locale === $code)>{{ $label }}</option>
     @endforeach
    </select></div>
   <div><label class="label" for="theme">{{ __('auth.theme') }}</label>
    <select id="theme" name="theme" class="field">
     @foreach (['system','light','dark'] as $theme)
      <option value="{{ $theme }}" @selected($user->theme === $theme)>{{ __('auth.theme_'.$theme) }}</option>
     @endforeach
    </select></div>
   <button class="btn-primary">{{ __('auth.save') }}</button>
  </form>
 </div>

 <div class="card">
  <h2 class="font-display text-2xl mb-5">{{ __('auth.password') }}</h2>
  <form method="POST" action="{{ route('settings.password.update') }}" class="space-y-4">
   @csrf @method('PUT')
   <div><label class="label" for="current_password">{{ __('auth.current_password') }}</label>
    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="field">
    @error('current_password')<p class="error">{{ $message }}</p>@enderror</div>
   <div class="grid sm:grid-cols-2 gap-4">
    <div><label class="label" for="new_password">{{ __('auth.new_password') }}</label>
     <input id="new_password" type="password" name="password" required autocomplete="new-password" class="field">
     @error('password')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="password_confirmation">{{ __('auth.confirm_password') }}</label>
     <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="field"></div>
   </div>
   <button class="btn-primary">{{ __('auth.save') }}</button>
  </form>
 </div>

 <div class="card !border-clay/50">
  <h2 class="font-display text-2xl mb-3 text-clay">{{ __('auth.danger') }}</h2>
  <p class="text-sm opacity-80">{{ __('auth.delete_warning') }}</p>
  @if (array_sum($history) > 0)
   <p class="text-sm font-semibold mt-3">{{ __('auth.history_warning') }}</p>
   <ul class="text-sm mt-1 space-y-0.5">
    @foreach ($history as $key => $count)
     @if ($count > 0)<li>· {{ $count }} {{ __('auth.'.$key) }}</li>@endif
    @endforeach
   </ul>
  @endif
  <form method="POST" action="{{ route('settings.destroy') }}" class="mt-5 space-y-3"
        onsubmit="return confirm(@js(__('auth.delete_warning')))">
   @csrf @method('DELETE')
   <div><label class="label" for="delete_password">{{ __('auth.delete_confirm_password') }}</label>
    <input id="delete_password" type="password" name="password" required autocomplete="current-password" class="field max-w-sm">
    @error('password')<p class="error">{{ $message }}</p>@enderror</div>
   <button class="btn-danger">{{ __('auth.delete_account') }}</button>
  </form>
 </div>
</section>
@endsection
