@extends('layouts.app')
@section('title', __('demo.my_orders'))
@section('content')
<section class="mx-auto max-w-5xl px-4 py-10 sm:py-14">
    <h1 class="section-title">{{ __('demo.my_orders') }}</h1>
    @if ($orders->isEmpty())
        <p class="card mt-8 text-stone-500 dark:text-stone-400">{{ __('demo.empty_orders') }}</p>
    @else
        <div class="table-wrap mt-8">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.code') }}</th><th>{{ __('demo.atelier') }}</th><th>{{ __('demo.garment') }}</th>
                    <th>{{ __('demo.tracking_code') }}</th><th>{{ __('demo.status') }}</th><th>{{ __('demo.delivery') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td class="font-bold" dir="ltr">{{ $order->order_code }}</td>
                        <td>{{ $order->tailor?->tailorProfile?->shop_name ?: $order->tailor?->name }}</td>
                        <td>{{ $order->clothing_type }}</td>
                        <td dir="ltr">{{ $order->tracking_code }}</td>
                        <td>@include('workshop.partials.status-badge', ['status' => $order->status])</td>
                        <td>{{ $order->delivery_date?->translatedFormat('d M Y') ?: '—' }}</td>
                        <td><div class="flex flex-wrap gap-2">
                            <a href="{{ route('client.orders.show', $order) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a>
                            @if ($order->status === 'delivered')
                                <a href="{{ route('client.orders.show', $order) }}#avis" class="btn-primary !px-3 !py-1.5">{{ __('demo.leave_review') }}</a>
                            @endif
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $orders->links() }}</nav>
    @endif
</section>
@endsection
