@extends('layouts.app')
@section('title', __('workshop.order_create'))
@section('content')<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
<h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.order_create') }}</h1><div class="stitch w-32 my-5"></div>
@if ($clients->isEmpty())<div class="card"><p>{{ __('workshop.need_client_first') }}</p>
<a class="btn-primary mt-4" href="{{ route('clients.create') }}">{{ __('workshop.new_client') }}</a></div>
@else<form method="POST" action="{{ route('orders.store') }}" class="card">@csrf @include('workshop.orders.partials.form')</form>@endif
</section>@endsection
