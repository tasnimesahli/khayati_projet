@extends('layouts.app')
@section('title', $isTailor ? __('marketplace.requests_received') : __('marketplace.requests_sent'))
@section('content')
<section class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
    <h1 class="section-title">{{ $isTailor ? __('marketplace.requests_received') : __('demo.my_requests') }}</h1>
    <p class="mt-3 text-stone-600 dark:text-stone-300">{{ $isTailor ? __('marketplace.requests_intro_received') : __('marketplace.requests_intro_sent') }}</p>

    @if ($requests->isEmpty())
        <p class="card mt-8 text-stone-500 dark:text-stone-400">{{ __('demo.empty_requests') }}</p>
    @else
        <div class="table-wrap mt-8">
            <table class="table">
                <thead><tr>
                    <th>{{ $isTailor ? __('demo.client') : __('demo.atelier') }}</th>
                    <th>{{ __('demo.garment') }}</th>
                    <th>{{ __('demo.status') }}</th>
                    <th>{{ __('demo.desired') }}</th>
                    <th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($requests as $item)
                    <tr>
                        <td>
                            <div class="flex items-center gap-3">
                                <x-user-avatar :user="$isTailor ? $item->client : $item->tailor" size="h-9 w-9 text-xs" />
                                <div class="min-w-0">
                                    <p class="truncate font-bold">{{ $isTailor ? $item->clientFullName() : ($item->tailor?->tailorProfile?->shop_name ?: $item->tailor?->name) }}</p>
                                    <p class="truncate text-xs text-stone-500 dark:text-stone-400">{{ $item->description }}</p>
                                </div>
                            </div>
                        </td>
                        <td>{{ $item->garment_type ?: '—' }}</td>
                        <td><div class="flex flex-wrap gap-1.5"><span @class(['badge', '!bg-saffron/25' => $item->status === 'pending', '!bg-emerald-atelier !text-white' => $item->status === 'accepted', '!bg-clay/15 !text-clay' => in_array($item->status, ['declined', 'cancelled'])])>{{ __('demo.status_'.$item->status) }}</span>
@if ($item->modified_at && $item->status === 'pending')<span class="badge-saffron">{{ __('demo.request_modified_badge') }}</span>@endif</div></td>
                        <td>{{ $item->desired_date?->translatedFormat('d M Y') ?: '—' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('requests.show', $item) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a>
                                @if (! $isTailor && $item->status === 'pending')
                                    <a href="{{ route('requests.show', $item) }}#edit-request" class="btn-ghost !px-3 !py-1.5">{{ __('demo.edit_request') }}</a>
                                    <form method="POST" action="{{ route('requests.cancel', $item) }}"
                                          onsubmit="return confirm(@js(__('demo.cancel_confirm')))">
                                        @csrf
                                        <button class="btn-danger !px-3 !py-1.5">{{ __('demo.cancel_request') }}</button>
                                    </form>
                                @endif
                                @if (! $isTailor && $item->order)
                                    <a href="{{ route('client.orders.show', $item->order) }}" class="btn-primary !px-3 !py-1.5">{{ $item->order->tracking_code }}</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $requests->links() }}</nav>
    @endif
</section>
@endsection
