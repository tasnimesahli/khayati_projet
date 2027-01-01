@extends('layouts.app')
@section('title', $client->name)
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
 <a class="text-sm font-bold hover:text-clay" href="{{ route('clients.index') }}"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('workshop.back_clients') }}</a>
 <div class="flex flex-wrap items-end justify-between gap-4 mt-4"><div>
  <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ $client->name }}</h1><div class="stitch w-32 my-5"></div></div>
  <div class="flex gap-2"><a class="btn-ghost" href="{{ route('clients.edit',$client) }}">{{ __('workshop.edit') }}</a>
  <a class="btn-primary" href="{{ route('orders.create',['client'=>$client->id]) }}">{{ __('workshop.new_order') }}</a></div></div>
 <div class="grid lg:grid-cols-3 gap-6 mt-6">
  <div class="card"><h2 class="font-display text-2xl">{{ __('workshop.contact') }}</h2>
   <dl class="mt-4 space-y-2 text-sm">
    @if($client->phone)<div><dt class="font-bold">{{ __('workshop.phone') }}</dt><dd>{{ $client->phone }}</dd></div>@endif
    @if($client->email)<div><dt class="font-bold">{{ __('workshop.email') }}</dt><dd>{{ $client->email }}</dd></div>@endif
    @if($client->address)<div><dt class="font-bold">{{ __('workshop.address') }}</dt><dd>{{ $client->address }}</dd></div>@endif
    @if($client->gender)<div><dt class="font-bold">{{ __('workshop.gender') }}</dt><dd>{{ __('workshop.gender_'.$client->gender) }}</dd></div>@endif
    @if($client->notes)<div><dt class="font-bold">{{ __('workshop.notes') }}</dt><dd>{{ $client->notes }}</dd></div>@endif
   </dl>
   <h3 class="font-display text-xl mt-6">{{ __('workshop.measurements_text') }}</h3>
   <dl class="grid grid-cols-2 gap-2 mt-3 text-sm">
    @foreach (['shoulders','chest','waist','hips','sleeves','neck','total_length'] as $field)
     @if(filled($client->{$field}))<div class="rounded-xl bg-emerald-atelier/5 dark:bg-white/5 px-3 py-2"><dt class="opacity-60 text-xs">{{ __('workshop.measure_'.$field) }}</dt><dd class="font-bold">{{ $client->{$field} }}</dd></div>@endif
    @endforeach
   </dl>
  </div>
  <div class="card lg:col-span-2"><h2 class="font-display text-2xl">{{ __('workshop.order_history') }}</h2>
   @forelse ($orders as $order)
    <a href="{{ route('orders.show',$order) }}" class="flex items-center gap-3 py-3 border-b border-emerald-atelier/10 last:border-0">
     <span class="flex-1 min-w-0"><strong class="block truncate">{{ $order->order_code }} · {{ $order->clothing_type }}</strong>
     <span class="text-sm opacity-70">{{ $order->created_at->translatedFormat('d M Y') }}@if($order->delivery_date) · {{ __('workshop.delivery_date') }} {{ $order->delivery_date->translatedFormat('d M Y') }}@endif</span></span>
     @include('workshop.partials.status-badge',['status'=>$order->status])
     <span class="text-sm font-bold">{{ \App\Support\Format::money($order->balance) }}</span></a>
   @empty <p class="opacity-75 mt-4">{{ __('workshop.no_orders') }}</p> @endforelse
   <nav class="mt-4" aria-label="{{ __('app.pagination') }}">{{ $orders->links() }}</nav>
  </div>
 </div>
 <div class="card mt-6"><h2 class="font-display text-2xl">{{ __('workshop.link_title') }}</h2>
  <p class="text-sm opacity-80 mt-2">{{ __('workshop.link_intro') }}</p>
  @if ($client->linkedUser)
   <p class="mt-4 font-bold text-emerald-atelier dark:text-saffron">{{ __('workshop.linked_to',['name'=>$client->linkedUser->name,'email'=>$client->linkedUser->email]) }}</p>
   <form method="POST" action="{{ route('clients.unlink',$client) }}" class="mt-4">@csrf @method('DELETE')
    <button class="btn-ghost">{{ __('workshop.unlink_button') }}</button></form>
  @else
   <form method="POST" action="{{ route('clients.link',$client) }}" class="mt-4 grid sm:grid-cols-[1fr_auto] gap-3 items-start">@csrf
    <div><label class="label" for="link_email">{{ __('workshop.link_email') }}</label>
     <input id="link_email" type="email" name="email" class="field" required value="{{ old('email') }}">
     @error('email')<p class="error">{{ $message }}</p>@enderror
     <label class="flex gap-2 items-start text-sm mt-3"><input type="checkbox" name="confirm_link" value="1" required class="mt-1"> {{ __('workshop.link_confirm') }}</label>
     @error('confirm_link')<p class="error">{{ $message }}</p>@enderror</div>
    <button class="btn-primary sm:mt-7">{{ __('workshop.link_button') }}</button></form>
  @endif
 </div>
 <div class="card mt-6 !border-clay/40"><p class="text-sm">{{ __('workshop.client_delete_warning',['count'=>$orders->total()]) }}</p>
  <form method="POST" action="{{ route('clients.destroy',$client) }}" class="mt-4" onsubmit="return confirm(@js(__('workshop.client_delete_confirm')))">@csrf @method('DELETE')
   <button class="btn-danger">{{ __('workshop.delete') }}</button></form></div>
</section>
@endsection
