@extends('layouts.app')
@section('title', __('demo.edit'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <h1 class="section-title">{{ __('demo.edit') }} · {{ $order->order_code }}</h1>
    <form method="POST" action="{{ route('orders.update', $order) }}" class="card mt-8">
        @csrf
        @method('PUT')
        @include('workshop.orders.partials.form')
    </form>
</section>
@endsection
