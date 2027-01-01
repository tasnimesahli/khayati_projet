@extends('layouts.app')
@section('title', __('demo.add_client'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <h1 class="section-title">{{ __('demo.add_client') }}</h1>
    <form method="POST" action="{{ route('clients.store') }}" class="card mt-8">
        @csrf
        @include('workshop.clients.partials.form')
    </form>
</section>
@endsection
