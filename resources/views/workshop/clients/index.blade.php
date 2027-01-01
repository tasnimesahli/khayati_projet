@extends('layouts.app')
@section('title', __('workshop.clients'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
 <div class="flex flex-wrap items-end justify-between gap-4"><div>
  <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.clients') }}</h1><div class="stitch w-32 my-5"></div>
  <p class="opacity-80">{{ __('workshop.clients_intro') }}</p></div>
  <a class="btn-primary" href="{{ route('clients.create') }}">{{ __('workshop.new_client') }}</a></div>
 <form method="GET" class="mt-8 flex gap-2 max-w-xl"><input name="q" value="{{ $search }}" class="field" placeholder="{{ __('workshop.search_clients') }}">
  <button class="btn-ghost shrink-0">{{ __('workshop.search') }}</button></form>
 @if ($clients->isEmpty())<p class="card mt-8 opacity-80">{{ __('workshop.clients_empty') }}</p>
 @else<div class="mt-8 grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
  @foreach ($clients as $client)<article class="card !p-5">
   <h2 class="font-display text-2xl">{{ $client->name }}</h2>
   <p class="text-sm opacity-75 mt-1">{{ $client->phone }} @if($client->email)· {{ $client->email }}@endif</p>
   <p class="text-sm mt-3"><strong>{{ $client->orders_count }}</strong> {{ __('workshop.orders_count') }} ·
    <span class="{{ $client->linked_user_id ? 'text-emerald-atelier dark:text-saffron font-bold' : 'opacity-60' }}">{{ $client->linked_user_id ? __('workshop.linked_account') : __('workshop.not_linked') }}</span></p>
   <div class="flex gap-2 mt-5"><a class="btn-primary !px-4 !py-1.5 text-xs" href="{{ route('clients.show',$client) }}">{{ __('workshop.view') }}</a>
   <a class="btn-ghost !px-4 !py-1.5 text-xs" href="{{ route('orders.create',['client'=>$client->id]) }}">{{ __('workshop.new_order') }}</a></div>
  </article>@endforeach</div>
  <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $clients->links() }}</nav>@endif
</section>
@endsection
