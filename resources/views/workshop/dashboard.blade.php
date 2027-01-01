@extends('layouts.app')
@section('title', __('workshop.dashboard'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
 <div class="flex flex-wrap items-end justify-between gap-4">
  <div><h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.dashboard') }}</h1>
  <div class="stitch w-32 my-5"></div><p class="opacity-80">{{ __('workshop.dashboard_intro') }}</p></div>
  <div class="flex gap-2"><a class="btn-ghost" href="{{ route('clients.create') }}">{{ __('workshop.new_client') }}</a>
  <a class="btn-primary" href="{{ route('orders.create') }}">{{ __('workshop.new_order') }}</a></div>
 </div>
 <div class="mt-8 grid grid-cols-2 lg:grid-cols-4 gap-4">
  @foreach ([['stat_clients',$stats['clients'],route('clients.index')],['stat_orders',$stats['orders'],route('orders.index')],['stat_active',$stats['active'],route('orders.index',['status'=>'in_progress'])],['stat_pending_requests',$stats['pending_requests'],route('requests.index')],['stat_completed',$stats['completed'],route('orders.index',['status'=>'completed'])],['stat_delivered',$stats['delivered'],route('orders.index',['status'=>'delivered'])],['stat_revenue',number_format($stats['revenue'],2).' '.__('workshop.currency'),route('orders.index')],['stat_outstanding',number_format($stats['outstanding'],2).' '.__('workshop.currency'),route('orders.index')]] as [$label,$value,$url])
   <a href="{{ $url }}" class="card !p-5 hover:border-saffron transition"><p class="text-xs font-bold uppercase tracking-wide opacity-60">{{ __('workshop.'.$label) }}</p><p class="font-display text-3xl mt-2 text-emerald-atelier dark:text-ivory">{{ $value }}</p></a>
  @endforeach
 </div>
 <p class="mt-4 text-sm opacity-75">{{ __('workshop.stat_collected') }} : <strong>{{ number_format($stats['collected'],2) }} {{ __('workshop.currency') }}</strong></p>
 <div class="mt-10 grid lg:grid-cols-2 gap-6">
  <div class="card">
   <div class="flex justify-between items-center"><h2 class="font-display text-2xl">{{ __('workshop.recent_orders') }}</h2><a class="text-sm font-bold hover:text-clay" href="{{ route('orders.index') }}">{{ __('workshop.view_all') }}</a></div>
   @forelse ($recentOrders as $order)
    <a href="{{ route('orders.show',$order) }}" class="flex items-center gap-3 py-3 border-b border-emerald-atelier/10 last:border-0">
     <span class="flex-1 min-w-0"><strong class="block truncate">{{ $order->order_code }} · {{ $order->clothing_type }}</strong><span class="text-sm opacity-70">{{ $order->tailorClient?->name }}</span></span>
     @include('workshop.partials.status-badge',['status'=>$order->status])
     <span class="text-sm font-bold">{{ number_format($order->balance,2) }} {{ __('workshop.currency') }}</span></a>
   @empty <p class="opacity-75 mt-4">{{ __('workshop.no_orders') }}</p> @endforelse
  </div>
  <div class="card">
   <h2 class="font-display text-2xl">{{ __('workshop.upcoming') }}</h2>
   @forelse ($upcoming as $order)
    <a href="{{ route('orders.show',$order) }}" class="flex items-center gap-3 py-3 border-b border-emerald-atelier/10 last:border-0">
     <span class="flex-1 min-w-0"><strong class="block truncate">{{ $order->clothing_type }} · {{ $order->tailorClient?->name }}</strong><span class="text-sm opacity-70">{{ $order->order_code }}</span></span>
     <time class="text-sm font-bold" datetime="{{ $order->delivery_date?->toDateString() }}">{{ $order->delivery_date?->translatedFormat('d M Y') }}</time></a>
   @empty <p class="opacity-75 mt-4">{{ __('workshop.no_upcoming') }}</p> @endforelse
  </div>
 </div>
</section>
@endsection
