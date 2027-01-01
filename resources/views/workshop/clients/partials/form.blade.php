@php $client = $client ?? null; @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div><label class="label" for="name">{{ __('demo.full_name') }} *</label>
        <input id="name" name="name" required maxlength="120" class="field" value="{{ old('name', $client?->name) }}">
        @error('name')<p class="error">{{ $message }}</p>@enderror</div>
    <div><label class="label" for="phone">{{ __('demo.phone') }}</label>
        <input id="phone" name="phone" maxlength="30" class="field" dir="ltr" value="{{ old('phone', $client?->phone) }}"></div>
    <div><label class="label" for="email">{{ __('demo.email') }}</label>
        <input id="email" type="email" name="email" class="field" dir="ltr" value="{{ old('email', $client?->email) }}"></div>
    <x-dropdown name="city" :label="__('demo.city')"
                :options="array_merge([['value' => '', 'label' => '—']], collect(\App\Support\Cities::ALL)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                :selected="old('city', $client?->city ?? '')" />
    <x-dropdown name="gender" :label="__('demo.gender')"
                :options="array_merge([['value' => '', 'label' => '—']], collect(['female','male','other','prefer_not_say'])->map(fn ($g) => ['value' => $g, 'label' => __('auth.'.$g)])->all())"
                :selected="old('gender', $client?->gender ?? '')" />
    <div><label class="label" for="address">{{ __('demo.address') }}</label>
        <input id="address" name="address" maxlength="255" class="field" value="{{ old('address', $client?->address) }}"></div>
</div>
<h2 class="mt-8 text-xl font-bold">{{ __('demo.my_measurements') }}</h2>
<p class="mt-1 text-sm text-stone-500 dark:text-stone-400">{{ __('workshop.measurements_hint') }}</p>
<div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-4">
    @foreach (['shoulders','chest','waist','hips','sleeves','neck','total_length'] as $field)
        <div><label class="label" for="{{ $field }}">{{ __('workshop.measure_'.$field) }}</label>
            <input id="{{ $field }}" name="{{ $field }}" maxlength="50" class="field" value="{{ old($field, $client?->{$field}) }}"></div>
    @endforeach
</div>
<div class="mt-4"><label class="label" for="notes">{{ __('workshop.notes') }}</label>
    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="field">{{ old('notes', $client?->notes) }}</textarea></div>
<div class="mt-6 flex gap-3">
    <button class="btn-primary">{{ __('demo.save') }}</button>
    <a class="btn-ghost" href="{{ $client ? route('clients.show', $client) : route('clients.index') }}">{{ __('demo.cancel') }}</a>
</div>
