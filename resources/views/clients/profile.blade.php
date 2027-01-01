@extends('layouts.app')
@section('title', __('marketplace.client_profile'))
@section('content')
<section class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-center gap-5 sm:gap-8">
        <x-user-avatar :user="$user" size="h-24 w-24 text-3xl sm:h-28 sm:w-28" :ring="true" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl font-bold text-emerald-atelier dark:text-white sm:text-3xl">{{ $user->name }}</h1>
                <a href="#edit-profile" class="btn-ghost !py-1.5" onclick="document.getElementById('edit-profile').open = true">{{ __('demo.edit_profile') }}</a>
                <a href="{{ route('settings.index') }}" class="btn-ghost !py-1.5">{{ __('demo.settings') }}</a>
            </div>
            <p class="mt-2 text-sm text-stone-500 dark:text-stone-400">
                @if ($user->city){{ \App\Support\Cities::label($user->city) }} · @endif<span dir="ltr">{{ $user->phone }}</span>
            </p>
            <dl class="mt-4 flex gap-8 text-center">
                <div><dd class="text-lg font-bold">{{ $requests->count() }}</dd><dd class="text-sm text-stone-500 dark:text-stone-400">{{ __('demo.my_requests') }}</dd></div>
                <div><dd class="text-lg font-bold">{{ $orders->count() }}</dd><dd class="text-sm text-stone-500 dark:text-stone-400">{{ __('demo.my_orders') }}</dd></div>
            </dl>
        </div>
    </div>

    <details id="edit-profile" class="card mt-8" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">{{ __('demo.edit_profile') }}</summary>
        <form method="POST" action="{{ route('client.profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="cp-photo">{{ __('auth.avatar') }}</label>
                    <input id="cp-photo" type="file" name="avatar" accept="image/*" class="field"></div>
                <div><label class="label" for="cp-first">{{ __('demo.first_name') }}</label>
                    <input id="cp-first" name="first_name" maxlength="80" class="field" value="{{ old('first_name', $user->first_name) }}"></div>
                <div><label class="label" for="cp-last">{{ __('demo.last_name') }}</label>
                    <input id="cp-last" name="last_name" maxlength="80" class="field" value="{{ old('last_name', $user->last_name) }}"></div>
                <div><label class="label" for="cp-email">{{ __('demo.email') }}</label>
                    <input id="cp-email" type="email" name="email" required class="field" dir="ltr" value="{{ old('email', $user->email) }}"></div>
                <div><label class="label" for="cp-phone">{{ __('demo.phone') }}</label>
                    <input id="cp-phone" name="phone" maxlength="30" class="field" dir="ltr" value="{{ old('phone', $user->phone) }}"></div>
                <x-dropdown name="city" :label="__('demo.city')"
                            :options="array_merge([['value' => '', 'label' => '—']], collect(\App\Support\Cities::ALL)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                            :selected="old('city', $user->city ?? '')" />
                <div><label class="label" for="cp-address">{{ __('demo.address') }}</label>
                    <input id="cp-address" name="address" maxlength="255" class="field" value="{{ old('address', $user->clientProfile?->address) }}"></div>
                <x-dropdown name="gender" :label="__('demo.gender')"
                            :options="array_merge([['value' => '', 'label' => '—']], collect(['female','male','other','prefer_not_say'])->map(fn ($g) => ['value' => $g, 'label' => __('auth.'.$g)])->all())"
                            :selected="old('gender', $user->clientProfile?->gender ?? '')" />
            </div>
            @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
            <button class="btn-primary">{{ __('demo.save') }}</button>
        </form>
    </details>

    <div data-tabs class="mt-10">
        <div class="flex border-b border-stone-200 dark:border-white/10" role="tablist">
            <button type="button" data-tab-button="orders" aria-selected="true" class="tab-btn">{{ __('demo.my_orders') }}</button>
            <button type="button" data-tab-button="requests" aria-selected="false" class="tab-btn">{{ __('demo.my_requests') }}</button>
            <button type="button" data-tab-button="measurements" aria-selected="false" class="tab-btn">{{ __('demo.my_measurements') }}</button>
        </div>

        <section data-tab-panel="orders" class="pt-6">
            @if ($orders->isEmpty())
                <p class="py-10 text-center text-stone-500 dark:text-stone-400">{{ __('demo.empty_orders') }}</p>
            @else
                <div class="space-y-3">
                    @foreach ($orders as $order)
                        <article class="card !p-5 flex flex-wrap items-center gap-4">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold">{{ $order->clothing_type }} · {{ $order->tailor?->tailorProfile?->shop_name ?: $order->tailor?->name }}</p>
                                <p class="mt-1 text-sm text-stone-500 dark:text-stone-400">
                                    {{ __('demo.tracking_code') }} : <span dir="ltr" class="font-semibold">{{ $order->tracking_code }}</span>
                                </p>
                            </div>
                            <span class="badge">{{ __('demo.order_status_'.$order->status) }}</span>
                            <a href="{{ route('client.orders.show', $order) }}" class="btn-ghost !py-1.5">{{ __('demo.view') }}</a>
                        </article>
                    @endforeach
                </div>
                <a href="{{ route('client.orders.index') }}" class="btn-ghost mt-5">{{ __('discovery.view_all') }}</a>
            @endif
        </section>

        <section data-tab-panel="requests" class="hidden pt-6">
            @if ($requests->isEmpty())
                <p class="py-10 text-center text-stone-500 dark:text-stone-400">{{ __('demo.empty_requests') }}</p>
            @else
                <div class="space-y-3">
                    @foreach ($requests as $item)
                        <article class="card !p-5 flex flex-wrap items-center gap-4">
                            <div class="min-w-0 flex-1">
                                <p class="font-bold">{{ $item->garment_type ?: __('demo.garment') }} · {{ $item->tailor?->tailorProfile?->shop_name ?: $item->tailor?->name }}</p>
                                <p class="mt-1 truncate text-sm text-stone-500 dark:text-stone-400">{{ $item->description }}</p>
                            </div>
                            <span @class(['badge', '!bg-saffron/25' => $item->status === 'pending', '!bg-emerald-atelier !text-white' => $item->status === 'accepted', '!bg-clay/15 !text-clay' => in_array($item->status, ['declined', 'cancelled'])])>{{ __('demo.status_'.$item->status) }}</span>
@if ($item->modified_at && $item->status === 'pending')<span class="badge-saffron">{{ __('demo.request_modified_badge') }}</span>@endif
                            <a href="{{ route('requests.show', $item) }}" class="btn-ghost !py-1.5">{{ __('demo.view') }}</a>
                            @if ($item->status === 'pending')
                                <a href="{{ route('requests.show', $item) }}#edit-request" class="btn-ghost !py-1.5">{{ __('demo.edit_request') }}</a>
                                <form method="POST" action="{{ route('requests.cancel', $item) }}"
                                      onsubmit="return confirm(@js(__('demo.cancel_confirm')))">
                                    @csrf<button class="btn-danger !py-1.5">{{ __('demo.cancel_request') }}</button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </div>
                <a href="{{ route('requests.index') }}" class="btn-ghost mt-5">{{ __('discovery.view_all') }}</a>
            @endif
        </section>

        <section data-tab-panel="measurements" class="hidden pt-6">
            <form method="POST" action="{{ route('measurements.update') }}" class="card space-y-4">
                @csrf @method('PUT')
                <h2 class="text-lg font-bold">{{ __('demo.my_measurements') }}</h2>
                <p class="text-sm text-stone-500 dark:text-stone-400">{{ __('marketplace.measurements_intro') }}</p>
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                    @foreach (\App\Models\Measurement::FIELDS as $field)
                        <div>
                            <label class="label" for="measure-{{ $field }}">{{ __('marketplace.measure_'.$field) }} (cm)</label>
                            <input id="measure-{{ $field }}" type="number" step="0.1" min="10" max="300" inputmode="decimal"
                                   name="{{ $field }}" class="field" dir="ltr" value="{{ old($field, $user->measurements?->{$field}) }}">
                            @error($field)<p class="error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
                <div>
                    <label class="label" for="measure-notes">{{ __('marketplace.measure_notes') }}</label>
                    <textarea id="measure-notes" name="notes" rows="3" class="field"
                              placeholder="{{ __('marketplace.measure_notes_placeholder') }}">{{ old('notes', $user->measurements?->notes) }}</textarea>
                </div>
                <button class="btn-primary">{{ __('marketplace.measurements_save') }}</button>
            </form>
        </section>
    </div>
</section>
@endsection
