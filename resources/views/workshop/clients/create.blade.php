@extends('layouts.app')
@section('title', __('workshop.client_create'))
@section('content')<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
<h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('workshop.client_create') }}</h1><div class="stitch w-32 my-5"></div>
<form method="POST" action="{{ route('clients.store') }}" class="card">@csrf @include('workshop.clients.partials.form')</form>
</section>@endsection
