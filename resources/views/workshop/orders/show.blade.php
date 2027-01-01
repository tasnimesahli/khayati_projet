@extends('layouts.app')
@section('title', $order->order_code)
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
 <a class="text-sm font-bold hover:text-clay" href="{{ route('orders.index') }}"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('workshop.back_orders') }}</a>
 <div class="flex flex-wrap items-end justify-between gap-4 mt-4"><div><h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ $order->clothing_type }}</h1><div class="stitch w-32 my-5"></div></div>
 <div class="flex gap-2"><a class="btn-ghost" href="{{ route('clients.show',$order->tailorClient) }}">{{ __('workshop.client_detail') }}</a><a class="btn-primary" href="{{ route('orders.edit',$order) }}">{{ __('workshop.edit') }}</a></div></div>
<div class="grid lg:grid-cols-3 gap-6 mt-6">
 <div class="card lg:col-span-2">
  <div class="flex flex-wrap items-center gap-3">@include('workshop.partials.status-badge',['status'=>$order->status])
   <span class="text-sm opacity-70">{{ __('workshop.created_on') }} {{ $order->created_at->translatedFormat('d M Y') }}</span>
   @if($order->delivered_at)<span class="text-sm opacity-70">{{ __('workshop.delivered_on') }} {{ $order->delivered_at->translatedFormat('d M Y') }}</span>@endif</div>
  <dl class="grid sm:grid-cols-2 gap-4 mt-6 text-sm">
   <div><dt class="font-bold">{{ __('workshop.order_code') }}</dt><dd>{{ $order->order_code }}</dd></div>
   <div><dt class="font-bold">{{ __('workshop.tracking_code') }}</dt><dd>{{ $order->tracking_code }}</dd></div>
   <div><dt class="font-bold">{{ __('workshop.client') }}</dt><dd>{{ $order->tailorClient?->name }}</dd></div>
   <div><dt class="font-bold">{{ __('workshop.delivery_date') }}</dt><dd>{{ $order->delivery_date?->translatedFormat('d M Y') ?? '—' }}</dd></div>
  </dl>
  @if($order->description)<h2 class="font-display text-xl mt-6">{{ __('workshop.description') }}</h2><p class="mt-2 whitespace-pre-line">{{ $order->description }}</p>@endif
  @if($order->client_comment)<h2 class="font-display text-xl mt-6">{{ __('workshop.client_comment') }}</h2><p class="mt-2 whitespace-pre-line">{{ $order->client_comment }}</p>@endif
  <h2 class="font-display text-xl mt-6">{{ __('workshop.measurements_snapshot') }}</h2>
  @if($order->measurements_snapshot)<pre class="mt-2 whitespace-pre-wrap text-sm font-sans">{{ $order->measurements_snapshot }}</pre>
  @else<p class="opacity-75 mt-2">{{ __('workshop.no_snapshot') }}</p>@endif
 </div>
 <div class="space-y-6">
  <div class="card"><h2 class="font-display text-2xl">{{ __('workshop.money') }}</h2>
   <dl class="mt-4 space-y-2 text-sm">
    <div class="flex justify-between"><dt>{{ __('workshop.price') }}</dt><dd class="font-bold">{{ \App\Support\Format::money($order->price) }}</dd></div>
    <div class="flex justify-between"><dt>{{ __('workshop.advance') }}</dt><dd class="font-bold">{{ \App\Support\Format::money($order->advance_payment) }}</dd></div>
    <div class="flex justify-between border-t border-emerald-atelier/10 pt-2"><dt>{{ __('workshop.balance') }}</dt><dd class="font-bold text-clay">{{ \App\Support\Format::money($order->balance) }}</dd></div>
   </dl></div>
  <div class="card"><h2 class="font-display text-2xl">{{ __('workshop.status_history') }}</h2>
   <ol class="mt-4 space-y-3">
    @foreach ($order->statusHistory as $history)<li class="flex gap-3 text-sm">
     <span class="mt-1 h-2.5 w-2.5 rounded-full bg-saffron shrink-0"></span>
     <span><strong>{{ __('workshop.status_'.$history->to_status) }}</strong>
     @if($history->from_status)<span class="opacity-60"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('workshop.status_'.$history->from_status) }}</span>@endif
     <span class="block opacity-60">{{ $history->created_at?->translatedFormat('d M Y H:i') }}</span></span></li>@endforeach
   </ol></div>
 </div>
</div>

 <div class="card mt-6 !border-clay/40">
  <form method="POST" action="{{ route('orders.destroy',$order) }}" onsubmit="return confirm(@js(__('workshop.order_delete_confirm')))">@csrf @method('DELETE')
   <button class="btn-danger">{{ __('workshop.delete') }}</button></form></div>
</section>
@endsection
