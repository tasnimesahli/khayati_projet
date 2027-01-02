@props(['user', 'size' => 'h-10 w-10 text-sm', 'ring' => false])
@if ($ring)<span class="avatar-ring shrink-0">@endif
@if ($user?->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="{{ $size }} rounded-full object-cover">
@else
    <span aria-hidden="true" class="{{ $size }} inline-flex items-center justify-center rounded-full bg-emerald-atelier font-bold text-white">{{ collect(explode(' ', trim($user?->name ?? '?')))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
@endif
@if ($ring)</span>@endif
