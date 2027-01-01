@php $client = $client ?? null; @endphp
<div class="grid sm:grid-cols-2 gap-4">
 <div><label class="label" for="name">{{ __('workshop.name') }} *</label><input id="name" name="name" class="field" required maxlength="120" value="{{ old('name',$client?->name) }}">@error('name')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="phone">{{ __('workshop.phone') }}</label><input id="phone" name="phone" class="field" maxlength="30" value="{{ old('phone',$client?->phone) }}">@error('phone')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="email">{{ __('workshop.email') }}</label><input id="email" type="email" name="email" class="field" value="{{ old('email',$client?->email) }}">@error('email')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="gender">{{ __('workshop.gender') }}</label><select id="gender" name="gender" class="field"><option value="">—</option>
  @foreach (['female','male','other','prefer_not_say'] as $g)<option value="{{ $g }}" @selected(old('gender',$client?->gender)===$g)>{{ __('workshop.gender_'.$g) }}</option>@endforeach</select></div>
 <div class="sm:col-span-2"><label class="label" for="address">{{ __('workshop.address') }}</label><input id="address" name="address" class="field" maxlength="255" value="{{ old('address',$client?->address) }}"></div>
</div>
<h2 class="font-display text-2xl mt-8">{{ __('workshop.measurements_text') }}</h2>
<p class="text-sm opacity-75 mt-1">{{ __('workshop.measurements_hint') }}</p>
<div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mt-4">
 @foreach (['shoulders','chest','waist','hips','sleeves','neck','total_length'] as $field)
  <div><label class="label" for="{{ $field }}">{{ __('workshop.measure_'.$field) }}</label>
  <input id="{{ $field }}" name="{{ $field }}" class="field" maxlength="50" value="{{ old($field,$client?->{$field}) }}"></div>
 @endforeach
</div>
<div class="mt-4"><label class="label" for="notes">{{ __('workshop.notes') }}</label><textarea id="notes" name="notes" rows="3" class="field" maxlength="2000">{{ old('notes',$client?->notes) }}</textarea></div>
<div class="flex gap-3 mt-6"><button class="btn-primary">{{ __('workshop.save') }}</button><a class="btn-ghost" href="{{ $client ? route('clients.show',$client) : route('clients.index') }}">{{ __('workshop.cancel') }}</a></div>
