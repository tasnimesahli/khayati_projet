@extends('layouts.app')
@section('title', $client->name)
@section('content')
<section class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <a href="{{ route('clients.index') }}" class="text-sm font-semibold text-emerald-atelier hover:underline dark:text-saffron"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('site.dashboard_clients') }}</a>
    <div class="card mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-3xl font-bold text-emerald-atelier dark:text-white">{{ $client->name }}</h1>
            <span class="badge">{{ $client->isManual() ? __('site.manual_client') : __('site.linked_account') }}</span>
            <div class="ms-auto flex gap-2">
                <a href="{{ route('clients.edit', $client) }}" class="btn-ghost btn-sm">{{ __('site.edit') }}</a>
                <a href="{{ route('orders.create', ['client' => $client->id]) }}" class="btn-primary btn-sm">+ {{ __('site.add_order') }}</a>
            </div>
        </div>
        <dl class="mt-6 grid gap-4 text-sm sm:grid-cols-2">
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('site.phone') }}</dt><dd class="mt-1" dir="ltr">{{ $client->phone ?: '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('site.email') }}</dt><dd class="mt-1" dir="ltr">{{ $client->email ?: '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('site.city') }}</dt>
                <dd class="mt-1">{{ $client->city ? \App\Support\Cities::label($client->city) : '—' }}</dd></div>
            <div><dt class="font-bold text-stone-500 dark:text-stone-400">{{ __('site.address') }}</dt><dd class="mt-1">{{ $client->address ?: '—' }}</dd></div>
        </dl>
        <h2 class="mt-6 text-lg font-bold text-emerald-atelier dark:text-[#F4F0E6]">{{ __('site.my_measurements') }}</h2>
        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm sm:grid-cols-4">
            @foreach (['shoulders','chest','waist','hips','sleeves','neck','total_length'] as $field)
                <div class="rounded-2xl bg-stone-soft px-3 py-2 dark:bg-white/5">
                    <dt class="text-xs font-semibold text-stone-500 dark:text-stone-400">{{ __('workshop.measure_'.$field) }}</dt>
                    <dd class="font-bold">{{ $client->{$field} ?: '—' }}</dd>
                </div>
            @endforeach
        </dl>
        @if ($client->notes)<p class="mt-4 whitespace-pre-line text-sm text-stone-600 dark:text-stone-300">{{ $client->notes }}</p>@endif
    </div>

    <h2 class="mt-8 text-xl font-bold text-emerald-atelier dark:text-[#F4F0E6]">{{ __('site.dashboard_orders') }}</h2>
    @if ($client->orders->isEmpty())
        <p class="card mt-4 text-stone-500 dark:text-stone-400">{{ __('site.empty_orders') }}</p>
    @else
        <div class="table-wrap mt-4">
            <table class="table">
                <thead><tr><th>{{ __('site.code') }}</th><th>{{ __('site.garment') }}</th><th>{{ __('site.status') }}</th><th>{{ __('site.delivery') }}</th><th>{{ __('site.actions') }}</th></tr></thead>
                <tbody>
                @foreach ($client->orders as $order)
                    <tr>
                        <td class="font-bold" dir="ltr">{{ $order->order_code }}</td>
                        <td>{{ $order->clothing_type }}</td>
                        <td>@include('workshop.partials.status-badge', ['status' => $order->status])</td>
                        <td>{{ $order->delivery_date?->translatedFormat('d M Y') ?: '—' }}</td>
                        <td><div class="flex gap-2">
                            <a href="{{ route('orders.show', $order) }}" class="btn-ghost btn-sm">{{ __('site.view') }}</a>
                            <a href="{{ route('orders.edit', $order) }}" class="btn-ghost btn-sm">{{ __('site.edit') }}</a>
                            <form method="POST" action="{{ route('orders.destroy', $order) }}"
                                  onsubmit="return confirm(@js(__('site.delete_order_confirm')))">
                                @csrf @method('DELETE')<button class="btn-danger btn-sm">{{ __('site.delete') }}</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="card mt-8">
        <h2 class="text-lg font-bold text-emerald-atelier dark:text-[#F4F0E6]">{{ __('workshop.link_title') }}</h2>
        <p class="mt-2 text-sm text-stone-600 dark:text-[#B9C4BC]">{{ __('workshop.link_intro') }}</p>
        @if ($client->linkedUser)
            <p class="mt-3 text-sm font-semibold text-ink dark:text-[#F4F0E6]">{{ __('workshop.linked_to', ['name' => $client->linkedUser->name, 'email' => $client->linkedUser->email]) }}</p>
            <form method="POST" action="{{ route('clients.unlink', $client) }}" class="mt-4">
                @csrf @method('DELETE')
                <button class="btn-ghost">{{ __('workshop.unlink_button') }}</button>
            </form>
        @else
            <form method="POST" action="{{ route('clients.link', $client) }}" class="mt-4 space-y-3">
                @csrf
                <div><label class="label" for="link_email">{{ __('site.email') }}</label>
                    <input id="link_email" type="email" name="email" required class="field max-w-md" dir="ltr" value="{{ old('email') }}">
                    @error('email')<p class="error">{{ $message }}</p>@enderror</div>
                <label class="flex items-start gap-2 text-sm">
                    <input type="checkbox" name="confirm_link" value="1" required class="mt-1 accent-emerald-atelier">
                    {{ __('workshop.link_confirm') }}
                </label>
                <button class="btn-primary">{{ __('workshop.link_button') }}</button>
            </form>
        @endif
        <form method="POST" action="{{ route('clients.destroy', $client) }}" class="mt-6 border-t border-stone-200 pt-5 dark:border-white/10"
              onsubmit="return confirm(@js(__('site.delete_client_confirm')))">
            @csrf @method('DELETE')
            <button class="btn-danger">{{ __('site.delete') }}</button>
        </form>
    </div>
</section>
@endsection
