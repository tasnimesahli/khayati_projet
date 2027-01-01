@php $order = $order ?? null; @endphp
@if (isset($nextCode))<p class="rounded-2xl bg-saffron/15 px-4 py-3 text-sm mb-5">{{ __('workshop.next_code') }} : <strong>{{ $nextCode }}</strong></p>@endif
<div class="grid sm:grid-cols-2 gap-4">
 <div><label class="label" for="tailor_client_id">{{ __('workshop.client') }} *</label>
  <select id="tailor_client_id" name="tailor_client_id" class="field" required><option value="">{{ __('workshop.choose_client') }}</option>
   @foreach ($clients as $c)<option value="{{ $c->id }}" @selected((int) old('tailor_client_id',$order?->tailor_client_id ?? $selectedClient ?? 0)===$c->id)>{{ $c->name }}@if($c->phone) · {{ $c->phone }}@endif</option>@endforeach</select>
  @error('tailor_client_id')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="clothing_type">{{ __('workshop.clothing_type') }} *</label>
  <input id="clothing_type" name="clothing_type" class="field" required maxlength="150" value="{{ old('clothing_type',$order?->clothing_type) }}">
  @error('clothing_type')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="status">{{ __('workshop.status') }} *</label>
  <select id="status" name="status" class="field" required>
   @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected(old('status',$order?->status ?? 'pending')===$s)>{{ __('workshop.status_'.$s) }}</option>@endforeach</select>
  <p class="text-xs opacity-70 mt-1">{{ __('workshop.status_hint') }}</p></div>
 <div><label class="label" for="delivery_date">{{ __('workshop.delivery_date') }}</label>
  <input id="delivery_date" type="date" name="delivery_date" class="field" value="{{ old('delivery_date',$order?->delivery_date?->toDateString()) }}">
  @error('delivery_date')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="price">{{ __('workshop.price') }} *</label>
  <input id="price" type="number" step="0.01" min="0" name="price" class="field" required value="{{ old('price',$order?->price ?? 0) }}">
  @error('price')<p class="error">{{ $message }}</p>@enderror</div>
 <div><label class="label" for="advance_payment">{{ __('workshop.advance') }} *</label>
  <input id="advance_payment" type="number" step="0.01" min="0" name="advance_payment" class="field" required value="{{ old('advance_payment',$order?->advance_payment ?? 0) }}">
  @error('advance_payment')<p class="error">{{ $message }}</p>@enderror
  @if($order)<p class="text-sm mt-2">{{ __('workshop.balance') }} : <strong>{{ number_format($order->balance,2) }} {{ __('workshop.currency') }}</strong></p>@endif</div>
 <div class="sm:col-span-2"><label class="label" for="description">{{ __('workshop.description') }}</label>
  <textarea id="description" name="description" rows="3" class="field" maxlength="5000">{{ old('description',$order?->description) }}</textarea></div>
 <div class="sm:col-span-2"><label class="label" for="client_comment">{{ __('workshop.client_comment') }}</label>
  <textarea id="client_comment" name="client_comment" rows="2" class="field" maxlength="2000">{{ old('client_comment',$order?->client_comment) }}</textarea></div>
</div>
<div class="flex gap-3 mt-6"><button class="btn-primary">{{ __('workshop.save') }}</button>
<a class="btn-ghost" href="{{ $order ? route('orders.show',$order) : route('orders.index') }}">{{ __('workshop.cancel') }}</a></div>
