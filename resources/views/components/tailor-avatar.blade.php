@props(['tailor', 'size' => 'h-20 w-20 text-2xl'])
@if ($tailor->avatarUrl())
    <img src="{{ $tailor->avatarUrl() }}" alt="{{ $tailor->name }}" class="{{ $size }} rounded-t-[2.5rem] rounded-b-2xl object-cover border border-emerald-atelier/15">
@else
    <span aria-hidden="true" class="{{ $size }} inline-flex items-center justify-center rounded-t-[2.5rem] rounded-b-2xl bg-emerald-atelier text-ivory font-display font-semibold">{{ collect(explode(' ', trim($tailor->name)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') }}</span>
@endif
