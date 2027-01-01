@props(['user', 'size' => 'h-10 w-10 text-sm', 'ring' => false])
@if ($user?->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}"
         class="{{ $size }} rounded-full object-cover {{ $ring ? 'ring-2 ring-saffron ring-offset-2 ring-offset-white dark:ring-offset-[#101716]' : '' }}">
@else
    <span aria-hidden="true" class="{{ $size }} inline-flex items-center justify-center rounded-full bg-emerald-atelier font-bold text-white {{ $ring ? 'ring-2 ring-saffron ring-offset-2 ring-offset-white dark:ring-offset-[#101716]' : '' }}">{{ collect(explode(' ', trim($user?->name ?? '?')))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
@endif
