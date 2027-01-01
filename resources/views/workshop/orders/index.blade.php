@extends('layouts.app')
@section('title', __('demo.dashboard_orders'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="section-title">{{ __('demo.dashboard_orders') }}</h1>
        <a href="{{ route('orders.create') }}" class="btn-primary">+ {{ __('demo.add_order') }}</a>
    </div>
    @if ($orders->isEmpty())
        <p class="card mt-8 text-stone-500 dark:text-stone-400">{{ __('demo.empty_orders') }}</p>
    @else
        <div class="table-wrap mt-5">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.code') }}</th><th>{{ __('demo.client') }}</th><th>{{ __('demo.garment') }}</th>
                    <th>{{ __('demo.price') }}</th><th>{{ __('demo.advance') }}</th><th>{{ __('demo.balance') }}</th>
                    <th>{{ __('demo.status') }}</th><th>{{ __('demo.delivery') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>@foreach ($orders as $order)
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
        <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $orders->links() }}</nav>
    @endif
</section>
@endsection
