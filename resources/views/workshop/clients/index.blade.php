@extends('layouts.app')
@section('title', __('demo.dashboard_clients'))
@section('content')
<section class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="section-title">{{ __('demo.dashboard_clients') }}</h1>
        <a href="{{ route('clients.create') }}" class="btn-primary">+ {{ __('demo.add_client') }}</a>
    </div>
    @if ($clients->isEmpty())
        <p class="card mt-8 text-stone-500 dark:text-stone-400">{{ __('demo.empty_clients') }}</p>
    @else
        <div class="table-wrap mt-8">
            <table class="table">
                <thead><tr>
                    <th>{{ __('demo.client') }}</th><th>{{ __('demo.phone') }}</th><th>{{ __('demo.city') }}</th>
                    <th>{{ __('demo.my_measurements') }}</th><th>{{ __('demo.dashboard_orders') }}</th><th>{{ __('demo.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($clients as $client)
                    <tr>
                        <td><span class="font-bold">{{ $client->name }}</span>
                            <span class="badge ms-2">{{ $client->isManual() ? __('demo.manual_client') : __('demo.linked_account') }}</span></td>
                        <td dir="ltr">{{ $client->phone ?: '—' }}</td>
                        <td>{{ $client->city ? \App\Support\Cities::label($client->city) : '—' }}</td>
                        <td class="max-w-56 truncate text-stone-500 dark:text-stone-400">{{ collect(['shoulders','chest','waist','hips','sleeves','neck','total_length'])->map(fn ($f) => $client->{$f})->filter()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $client->orders_count }}</td>
                        <td><div class="flex gap-2">
                            <a href="{{ route('clients.show', $client) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.view') }}</a>
                            <a href="{{ route('clients.edit', $client) }}" class="btn-ghost !px-3 !py-1.5">{{ __('demo.edit') }}</a>
                            <form method="POST" action="{{ route('clients.destroy', $client) }}"
                                  onsubmit="return confirm(@js(__('demo.delete_client_confirm')))">
                                @csrf @method('DELETE')
                                <button class="btn-danger !px-3 !py-1.5">{{ __('demo.delete') }}</button>
                            </form>
                        </div></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $clients->links() }}</nav>
    @endif
</section>
@endsection
