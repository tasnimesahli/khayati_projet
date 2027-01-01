@extends('layouts.app')
@section('title', __('demo.atelier'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="section-title">{{ __('demo.atelier') }}</h1>
            <p class="mt-2 text-stone-600 dark:text-stone-300">{{ __('demo.hello') }}, {{ auth()->user()->name }} — {{ auth()->user()->tailorProfile?->shop_name }}</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a href="{{ route('orders.create') }}" class="btn-primary">+ {{ __('demo.add_order') }}</a>
            <a href="{{ route('clients.create') }}" class="btn-ghost">+ {{ __('demo.add_client') }}</a>
        </div>
    </div>

    <dl class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([
            ['dashboard_clients', $stats['clients']],
            ['dashboard_orders', $stats['orders']],
            ['active_orders', $stats['active']],
            ['dashboard_requests', $stats['pending_requests']],
            ['revenue', \App\Support\Format::money($stats['revenue'])],
            ['balance', \App\Support\Format::money($stats['outstanding'])],
        ] as [$label, $value])
            <div class="card !p-4 text-center">
                <dd class="text-xl font-bold text-emerald-atelier dark:text-white" dir="ltr">{{ $value }}</dd>
                <dt class="mt-1 text-xs font-semibold text-stone-500 dark:text-stone-400">{{ __('demo.'.$label) }}</dt>
            </div>
        @endforeach
    </dl>

    @if ($pendingModifications->isNotEmpty())
        <h2 class="mt-10 text-xl font-bold">{{ __('demo.modification_requests') }}</h2>
        <div class="mt-4 space-y-3">
            @foreach ($pendingModifications as $modification)
                <article class="card !p-5 flex flex-wrap items-center gap-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ $modification->client?->name }} · <span dir="ltr">{{ $modification->order?->order_code }}</span></p>
                        <p class="mt-1 text-sm text-stone-600 dark:text-stone-300">{{ $modification->message }}
                            @if ($modification->requested_date) · {{ $modification->requested_date->translatedFormat('d M Y') }}@endif</p>
                    </div>
                    <form method="POST" action="{{ route('orders.modification.respond', $modification) }}">
                        @csrf @method('PATCH')<input type="hidden" name="decision" value="accepted">
                        <button class="btn-primary !py-1.5">{{ __('demo.accept') }}</button>
                    </form>
                    <form method="POST" action="{{ route('orders.modification.respond', $modification) }}">
                        @csrf @method('PATCH')<input type="hidden" name="decision" value="declined">
                        <button class="btn-danger !py-1.5">{{ __('demo.decline') }}</button>
                    </form>
                </article>
            @endforeach
        </div>
    @endif

    <div class="mt-10 flex items-center justify-between gap-4">
        <h2 class="text-xl font-bold">{{ __('demo.dashboard_orders') }}</h2>
        <a href="{{ route('orders.index') }}" class="text-sm font-bold text-emerald-atelier hover:underline dark:text-saffron">{{ __('discovery.view_all') }}</a>
    </div>
    @if ($ordersTable->isEmpty())
        <p class="card mt-4 text-stone-500 dark:text-stone-400">{{ __('demo.empty_orders') }}</p>
    @else
        <div class="table-wrap mt-5">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.code') }}</th><th>{{ __('demo.client') }}</th><th>{{ __('demo.garment') }}</th>
                    <th>{{ __('demo.price') }}</th><th>{{ __('demo.advance') }}</th><th>{{ __('demo.balance') }}</th>
                    <th>{{ __('demo.status') }}</th><th>{{ __('demo.delivery') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>@foreach ($ordersTable as $order)
                        <tr>
                            <td class="font-bold" dir="ltr">{{ $order->order_code }}</td>
                            <td>{{ $order->tailorClient?->name }}</td>
                            <td>{{ $order->clothing_type }}</td>
                            <td dir="ltr">{{ \App\Support\Format::money($order->price) }}</td>
                            <td dir="ltr">{{ \App\Support\Format::money($order->advance_payment) }}</td>
                            <td dir="ltr">{{ \App\Support\Format::money($order->balance) }}</td>
                            <td>@include('workshop.partials.status-badge', ['status' => $order->status])</td>
                            <td>{{ $order->delivery_date?->translatedFormat('d M Y') ?: '—' }}</td>
                            <td><div class="flex gap-2">
                                <a href="{{ route('orders.show', $order) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a>
                                <a href="{{ route('orders.edit', $order) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.edit') }}</a>
                                <form method="POST" action="{{ route('orders.destroy', $order) }}"
                                      onsubmit="return confirm(@js(__('demo.delete_order_confirm')))">
                                    @csrf @method('DELETE')
                                    <button class="btn-danger !px-3 !py-1.5">{{ __('demo.delete') }}</button>
                                </form>
                            </div></td>
                        </tr>@endforeach</tbody>
            </table>
        </div>
    @endif

    <div class="mt-10 flex items-center justify-between gap-4">
        <h2 class="text-xl font-bold">{{ __('demo.dashboard_clients') }}</h2>
        <a href="{{ route('clients.index') }}" class="text-sm font-bold text-emerald-atelier hover:underline dark:text-saffron">{{ __('discovery.view_all') }}</a>
    </div>
    @if ($clientsTable->isEmpty())
        <p class="card mt-4 text-stone-500 dark:text-stone-400">{{ __('demo.empty_clients') }}</p>
    @else
        <div class="table-wrap mt-5">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.client') }}</th><th>{{ __('demo.phone') }}</th><th>{{ __('demo.city') }}</th>
                    <th>{{ __('demo.my_measurements') }}</th><th>{{ __('demo.dashboard_orders') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($clientsTable as $client)
                    <tr>
                        <td><span class="font-bold">{{ $client->name }}</span>
                            <span class="badge ms-2">{{ $client->isManual() ? __('demo.manual_client') : __('demo.linked_account') }}</span></td>
                        <td dir="ltr">{{ $client->phone ?: '—' }}</td>
                        <td>{{ $client->city ? \App\Support\Cities::label($client->city) : '—' }}</td>
                        <td class="max-w-56 truncate text-stone-500 dark:text-stone-400">{{ collect(['shoulders','chest','waist','hips','sleeves','neck','total_length'])->map(fn ($f) => $client->{$f})->filter()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $client->orders_count }}</td>
                        <td><div class="flex gap-2">
                            <a href="{{ route('clients.show', $client) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a>
                            <a href="{{ route('clients.edit', $client) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.edit') }}</a>
                            <form method="POST" action="{{ route('clients.destroy', $client) }}"
                                  onsubmit="return confirm(@js(__('demo.delete_client_confirm')))">
                                @csrf @method('DELETE')
                                <button class="btn-danger !px-3 !py-1.5">{{ __('demo.delete') }}</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="mt-10 flex items-center justify-between gap-4">
        <h2 class="text-xl font-bold">{{ __('demo.dashboard_requests') }}</h2>
        <a href="{{ route('requests.index') }}" class="text-sm font-bold text-emerald-atelier hover:underline dark:text-saffron">{{ __('discovery.view_all') }}</a>
    </div>
    @if ($requestsTable->isEmpty())
        <p class="card mt-4 text-stone-500 dark:text-stone-400">{{ __('demo.empty_requests') }}</p>
    @else
        <div class="table-wrap mt-5">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.client') }}</th><th>{{ __('demo.garment') }}</th><th>{{ __('demo.status') }}</th>
                    <th>{{ __('demo.desired') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($requestsTable as $item)
                    <tr>
                        <td class="font-bold">{{ $item->clientFullName() }}</td>
                        <td>{{ $item->garment_type ?: '—' }}</td>
                        <td><span class="badge">{{ __('demo.status_'.$item->status) }}</span>
                            @if ($item->modified_at && $item->status === 'pending')<span class="badge-saffron">{{ __('demo.request_modified_badge') }}</span>@endif</td>
                        <td>{{ $item->desired_date?->translatedFormat('d M Y') ?: '—' }}</td>
                        <td><a href="{{ route('requests.show', $item) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
