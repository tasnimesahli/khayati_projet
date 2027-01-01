@extends('layouts.app')
@section('title', __('workshop.order_edit'))
@section('content')<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
<h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.order_edit') }} · {{ $order->order_code }}</h1><div class="stitch w-32 my-5"></div>
<form method="POST" action="{{ route('orders.update',$order) }}" class="card">@csrf @method('PUT') @include('workshop.orders.partials.form')</form>
</section>@endsection
