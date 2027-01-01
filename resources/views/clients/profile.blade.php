@extends('layouts.app')
@section('title', __('marketplace.client_profile'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14 space-y-6">
    <div>
        <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('marketplace.client_profile') }}</h1>
        <div class="stitch w-32 my-5" aria-hidden="true"></div>
        <p class="opacity-80">{{ __('marketplace.client_profile_intro') }}</p>
    </div>

    <form method="POST" action="{{ route('client.profile.update') }}" enctype="multipart/form-data" class="card space-y-4">
        @csrf @method('PUT')
        <h2 class="font-display text-2xl">{{ __('marketplace.personal_info') }}</h2>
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
        <button class="btn-primary">{{ __('auth.save') }}</button>
    </form>

    <form method="POST" action="{{ route('measurements.update') }}" class="card space-y-4">
        @csrf @method('PUT')
        <h2 class="font-display text-2xl">{{ __('marketplace.measurements') }}</h2>
        <p class="text-sm opacity-80">{{ __('marketplace.measurements_intro') }}</p>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
            @foreach (\App\Models\Measurement::FIELDS as $field)
                <div><label class="label" for="measure-{{ $field }}">{{ __('marketplace.measure_'.$field) }} ({{ __('marketplace.cm') }})</label>
                    <input id="measure-{{ $field }}" type="number" step="0.1" min="10" max="300" inputmode="decimal"
                           name="{{ $field }}" value="{{ old($field, $user->measurements?->{$field}) }}" class="field">
                    @error($field)<p class="error">{{ $message }}</p>@enderror</div>
            @endforeach
        </div>
        <div><label class="label" for="notes">{{ __('marketplace.measure_notes') }}</label>
            <textarea id="notes" name="notes" rows="3" placeholder="{{ __('marketplace.measure_notes_placeholder') }}" class="field">{{ old('notes', $user->measurements?->notes) }}</textarea>
            @error('notes')<p class="error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary">{{ __('marketplace.measurements_save') }}</button>
    </form>
</section>
@endsection
