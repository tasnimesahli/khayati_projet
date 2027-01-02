@extends('layouts.app')
@section('title', __('site.dashboard_clients'))
@section('content')
<section class="mx-auto max-w-6xl px-6 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="section-title">{{ __('site.dashboard_clients') }}</h1>
        <a href="{{ route('clients.create') }}" class="btn-primary">+ {{ __('site.add_client') }}</a>
    </div>
    @if ($clients->isEmpty())
        <p class="card mt-8 text-stone-500 dark:text-stone-400">{{ __('site.empty_clients') }}</p>
    @else
        <div class="table-wrap mt-8">
            <table class="table">
                <thead><tr>
                    <th>{{ __('site.client') }}</th><th>{{ __('site.phone') }}</th><th>{{ __('site.city') }}</th>
                    <th>{{ __('site.my_measurements') }}</th><th>{{ __('site.dashboard_orders') }}</th><th>{{ __('site.actions') }}</th>
                </tr></thead>
                <tbody>
                @foreach ($clients as $client)
                    <tr>
                        <td><span class="font-bold">{{ $client->name }}</span>
                            <span class="badge ms-2">{{ $client->isManual() ? __('site.manual_client') : __('site.linked_account') }}</span></td>
                        <td dir="ltr">{{ $client->phone ?: '—' }}</td>
                        <td>{{ $client->city ? \App\Support\Cities::label($client->city) : '—' }}</td>
                        <td class="max-w-56 truncate text-stone-500 dark:text-stone-400">{{ collect(['shoulders','chest','waist','hips','sleeves','neck','total_length'])->map(fn ($f) => $client->{$f})->filter()->implode(' · ') ?: '—' }}</td>
                        <td>{{ $client->orders_count }}</td>
                        <td><div class="flex gap-2">
                            <a href="{{ route('clients.show', $client) }}" class="btn-ghost btn-sm">{{ __('site.view') }}</a>
                            <a href="{{ route('clients.edit', $client) }}" class="btn-ghost btn-sm">{{ __('site.edit') }}</a>
                            <form method="POST" action="{{ route('clients.destroy', $client) }}"
                                  onsubmit="return confirm(@js(__('site.delete_client_confirm')))">
                                @csrf @method('DELETE')
                                <button class="btn-danger btn-sm">{{ __('site.delete') }}</button>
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
