@extends('layouts.app')
@section('title', __('marketplace.request_detail'))
@section('content')
@php($other = auth()->id() === $tailoringRequest->client_id ? $tailoringRequest->tailor : $tailoringRequest->client)
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <a href="{{ route('requests.index') }}" class="text-sm font-semibold text-clay hover:underline"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('marketplace.back_requests') }}</a>
    <div class="card mt-6">
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('marketplace.request_detail') }}</h1>
            <span @class(['rounded-full px-3 py-1 text-xs font-bold',
                'bg-saffron/25 text-ink dark:text-saffron' => $tailoringRequest->status === 'pending',
                'bg-emerald-atelier text-ivory' => $tailoringRequest->status === 'accepted',
                'bg-clay/20 text-clay' => $tailoringRequest->status === 'declined'])>{{ __('marketplace.status_'.$tailoringRequest->status) }}</span>
        </div>
        <dl class="mt-6 grid sm:grid-cols-2 gap-4 text-sm">
            <div><dt class="font-bold opacity-70">{{ __('marketplace.from_client') }}</dt><dd class="mt-1">{{ $tailoringRequest->client?->name }}</dd></div>
            <div><dt class="font-bold opacity-70">{{ __('marketplace.to_tailor') }}</dt><dd class="mt-1">{{ $tailoringRequest->tailor?->tailorProfile?->shop_name ?: $tailoringRequest->tailor?->name }}</dd></div>
            <div><dt class="font-bold opacity-70">{{ __('marketplace.sent_on') }}</dt><dd class="mt-1">{{ $tailoringRequest->created_at->translatedFormat('d M Y H:i') }}</dd></div>
            @if ($tailoringRequest->responded_at)
                <div><dt class="font-bold opacity-70">{{ __('marketplace.responded_on') }}</dt><dd class="mt-1">{{ $tailoringRequest->responded_at->translatedFormat('d M Y H:i') }}</dd></div>
            @endif
        </dl>
        <h2 class="font-display mt-8 text-xl">{{ __('marketplace.request_description') }}</h2>
        <p class="mt-2 leading-relaxed whitespace-pre-line opacity-90">{{ $tailoringRequest->description }}</p>

        @if ($other?->whatsappUrl())
            <a href="{{ $other->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-primary mt-6">{{ __('marketplace.whatsapp_other') }}</a>
        @endif

        @can('respond', $tailoringRequest)
            <div class="mt-8 flex flex-wrap gap-3 border-t border-emerald-atelier/15 pt-6">
                <form method="POST" action="{{ route('requests.update', $tailoringRequest) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="accepted">
                    <button class="btn-primary">{{ __('marketplace.request_accept') }}</button>
                </form>
                <form method="POST" action="{{ route('requests.update', $tailoringRequest) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="status" value="declined">
                    <button class="btn-danger">{{ __('marketplace.request_decline') }}</button>
                </form>
            </div>
            @error('status')<p class="error">{{ $message }}</p>@enderror
        @endcan
    </div>
</section>
@endsection
