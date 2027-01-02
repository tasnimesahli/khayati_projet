@php $order = $order ?? null; @endphp
@if (isset($nextCode))
    <p class="mb-5 rounded-full bg-saffron/15 px-4 py-2.5 text-sm">{{ __('workshop.next_code') }} : <strong dir="ltr">{{ $nextCode }}</strong></p>
@endif
<div class="grid gap-4 sm:grid-cols-2">
    <x-dropdown name="tailor_client_id" :label="__('site.client').' *'"
                :options="array_merge([['value' => '', 'label' => __('workshop.choose_client')]], $clients->map(fn ($c) => ['value' => $c->id, 'label' => $c->name.($c->phone ? ' · '.$c->phone : '')])->all())"
                :selected="old('tailor_client_id', $order?->tailor_client_id ?? $selectedClient ?? '')" />
    <div>
        <label class="label" for="clothing_type">{{ __('site.garment_type') }} *</label>
        <input id="clothing_type" name="clothing_type" required maxlength="150" class="field" value="{{ old('clothing_type', $order?->clothing_type) }}">
        @error('clothing_type')<p class="error">{{ $message }}</p>@enderror
    </div>
    <x-dropdown name="status" :label="__('site.status').' *'"
                :options="collect(\App\Models\Order::STATUSES)->map(fn ($s) => ['value' => $s, 'label' => __('site.order_status_'.$s)])->all()"
                :selected="old('status', $order?->status ?? 'pending')" />
    <div>
        <label class="label" for="delivery_date">{{ __('site.delivery') }}</label>
        <input id="delivery_date" type="date" name="delivery_date" class="field" value="{{ old('delivery_date', $order?->delivery_date?->toDateString()) }}">
        @error('delivery_date')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="price">{{ __('site.price') }} *</label>
        <div class="relative">
            <input id="price" type="number" step="0.01" min="0" inputmode="decimal" name="price" required class="field !pe-16" dir="ltr" value="{{ old('price', $order?->price ?? 0) }}">
            <span class="pointer-events-none absolute end-4 top-1/2 -translate-y-1/2 text-sm font-bold text-stone-400">MAD</span>
        </div>
        @error('price')<p class="error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="label" for="advance_payment">{{ __('site.advance') }} *</label>
        <div class="relative">
            <input id="advance_payment" type="number" step="0.01" min="0" inputmode="decimal" name="advance_payment" required class="field !pe-16" dir="ltr" value="{{ old('advance_payment', $order?->advance_payment ?? 0) }}">
            <span class="pointer-events-none absolute end-4 top-1/2 -translate-y-1/2 text-sm font-bold text-stone-400">MAD</span>
        </div>
        @error('advance_payment')<p class="error">{{ $message }}</p>@enderror
        @if ($order)<p class="mt-2 text-sm">{{ __('site.balance') }} : <strong dir="ltr">{{ \App\Support\Format::money($order->balance) }}</strong></p>@endif
    </div>
    <div class="sm:col-span-2">
        <label class="label" for="description">{{ __('site.description') }}</label>
        <textarea id="description" name="description" rows="3" maxlength="5000" class="field">{{ old('description', $order?->description) }}</textarea>
    </div>
    <div class="sm:col-span-2">
        <label class="label" for="client_comment">{{ __('workshop.client_comment') }}</label>
        <textarea id="client_comment" name="client_comment" rows="2" maxlength="2000" class="field">{{ old('client_comment', $order?->client_comment) }}</textarea>
    </div>
</div>
<div class="mt-6 flex gap-3">
    <button class="btn-primary">{{ __('site.save') }}</button>
    <a class="btn-ghost" href="{{ $order ? route('orders.show', $order) : route('orders.index') }}">{{ __('site.cancel') }}</a>
</div>
