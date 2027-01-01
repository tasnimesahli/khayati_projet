@extends('layouts.app')
@section('title', __('workshop.orders'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
 <div class="flex flex-wrap items-end justify-between gap-4"><div>
  <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.orders') }}</h1><div class="stitch w-32 my-5"></div>
  <p class="opacity-80">{{ __('workshop.orders_intro') }}</p></div>
  <a class="btn-primary" href="{{ route('orders.create') }}">{{ __('workshop.new_order') }}</a></div>
 <form method="GET" class="mt-8 flex flex-wrap gap-2 max-w-3xl">
  <input name="q" value="{{ $search }}" class="field !w-auto flex-1 min-w-56" placeholder="{{ __('workshop.search_orders') }}">
  <select name="status" class="field !w-auto"><option value="">{{ __('workshop.all_statuses') }}</option>
   @foreach (\App\Models\Order::STATUSES as $s)<option value="{{ $s }}" @selected($status===$s)>{{ __('workshop.status_'.$s) }}</option>@endforeach</select>
  <button class="btn-ghost">{{ __('workshop.search') }}</button></form>
 @if ($orders->isEmpty())<p class="card mt-8 opacity-80">{{ __('workshop.orders_empty') }}</p>
 @else<div class="mt-8 grid gap-4">
  @foreach ($orders as $order)<article class="card !p-5 flex flex-col sm:flex-row sm:items-center gap-4">
   <div class="flex-1 min-w-0"><div class="flex flex-wrap items-center gap-3">
    <strong>{{ $order->order_code }} · {{ $order->clothing_type }}</strong>@include('workshop.partials.status-badge',['status'=>$order->status])</div>
    <p class="text-sm opacity-75 mt-1">{{ $order->tailorClient?->name }} · {{ $order->tracking_code }}
    @if($order->delivery_date)· {{ __('workshop.delivery_date') }} {{ $order->delivery_date->translatedFormat('d M Y') }}@endif</p></div>
   <div class="text-sm"><span class="opacity-60">{{ __('workshop.balance') }}</span> <strong>{{ \App\Support\Format::money($order->balance) }}</strong></div>
   <a class="btn-ghost shrink-0" href="{{ route('orders.show',$order) }}">{{ __('workshop.view') }}</a>
  </article>@endforeach</div><nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $orders->links() }}</nav>@endif
</section>
@endsection
