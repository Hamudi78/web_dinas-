@props(['status'])

@php
    $status = $status instanceof \App\Enums\PencairanStatus
        ? $status
        : \App\Enums\PencairanStatus::from((string) $status);
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset ' . $status->badgeClasses()]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $status->dotClasses() }}"></span>
    {{ $status->label() }}
</span>
