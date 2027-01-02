{{-- Complete request form. Expects: $action, $method ('POST'|'PUT'), $cities,
     optional $requestModel (edit), optional $measurements (client profile). --}}
@php
    $req = $requestModel ?? null;
    $m = old('measurements', $req?->measurements ?? ($measurements ? collect(\App\Models\TailoringRequest::MEASUREMENT_FIELDS)
        ->mapWithKeys(fn ($f) => [$f => $measurements->{$f === 'sleeve' ? 'sleeve' : $f} ?? null])->all() + ['notes' => $measurements->notes] : []));
    $cityOptions = collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all();
    $garmentOptions = collect(\App\Models\TailoringRequest::GARMENT_TYPES)->map(fn ($g) => ['value' => $g, 'label' => $g])->all();
@endphp
<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-4">
    @csrf
    @if (($method ?? 'POST') !== 'POST') @method($method) @endif
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label class="label" for="req-first-name">{{ __('site.first_name') }}</label>
            <input id="req-first-name" name="first_name" required maxlength="80" class="field"
                   value="{{ old('first_name', $req?->first_name ?? auth()->user()->first_name) }}">
            @error('first_name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="req-last-name">{{ __('site.last_name') }}</label>
            <input id="req-last-name" name="last_name" required maxlength="80" class="field"
                   value="{{ old('last_name', $req?->last_name ?? auth()->user()->last_name) }}">
            @error('last_name')<p class="error">{{ $message }}</p>@enderror
        </div>
        <x-dropdown name="city" :label="__('site.city')" :options="$cityOptions"
                    :selected="old('city', $req?->city ?? auth()->user()->city ?? 'Casablanca')" />
        <div>
            <label class="label" for="req-phone">{{ __('site.phone') }}</label>
            <input id="req-phone" name="phone" required maxlength="30" inputmode="tel" class="field" dir="ltr"
                   value="{{ old('phone', $req?->phone ?? auth()->user()->phone) }}">
            @error('phone')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="label" for="req-date">{{ __('site.desired_date') }}</label>
            <input id="req-date" type="date" name="desired_date" class="field"
                   value="{{ old('desired_date', $req?->desired_date?->toDateString()) }}">
            @error('desired_date')<p class="error">{{ $message }}</p>@enderror
        </div>
        <x-dropdown name="garment_type" :label="__('site.garment_type')" :options="$garmentOptions"
                    :selected="old('garment_type', $req?->garment_type ?? 'Caftan')" />
    </div>
    <div>
        <label class="label" for="req-description">{{ __('site.description') }}</label>
        <textarea id="req-description" name="description" rows="4" required minlength="10" maxlength="2000"
                  placeholder="{{ __('marketplace.request_placeholder') }}" class="field">{{ old('description', $req?->description) }}</textarea>
        @error('description')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="req-photo">{{ __('site.inspiration_photo') }}</label>
        <input id="req-photo" type="file" name="inspiration_photo" accept="image/*" class="field">
        @error('inspiration_photo')<p class="error">{{ $message }}</p>@enderror
        @if ($req?->inspirationPhotoUrl())
            <img src="{{ $req->inspirationPhotoUrl() }}" alt="{{ __('site.inspiration') }}" class="mt-3 h-28 w-28 rounded-2xl object-cover">
        @endif
    </div>
    <fieldset class="rounded-3xl border border-stone-200 p-4 dark:border-white/10">
        <legend class="px-2 text-sm font-bold text-emerald-atelier dark:text-white">{{ __('site.measurements_prefill') }}</legend>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach (\App\Models\TailoringRequest::MEASUREMENT_FIELDS as $field)
                <div>
                    <label class="label" for="req-m-{{ $field }}">{{ __('marketplace.measure_'.$field) }} (cm)</label>
                    <input id="req-m-{{ $field }}" type="number" step="0.1" min="10" max="300" inputmode="decimal"
                           name="measurements[{{ $field }}]" class="field" dir="ltr" value="{{ $m[$field] ?? '' }}">
                    @error('measurements.'.$field)<p class="error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <div class="mt-3">
            <label class="label" for="req-m-notes">{{ __('marketplace.measure_notes') }}</label>
            <input id="req-m-notes" name="measurements[notes]" maxlength="1000" class="field" value="{{ $m['notes'] ?? '' }}">
        </div>
    </fieldset>
    <button class="btn-primary w-full">{{ $submitLabel ?? __('marketplace.request_send') }}</button>
</form>
