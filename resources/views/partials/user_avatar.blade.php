@php
    $avatarTarget = $avatarUser ?? auth()->user();
    $avatarSize = $size ?? '30px';
    $avatarBg = $bgClass ?? 'bg-light-success text-success';
    $avatarExtra = $extraClass ?? 'me-2';
    $avatarLabel = $avatarTarget?->name ?? ($fallbackName ?? 'Pengguna');
    $avatarStyle = trim("width: {$avatarSize}; height: {$avatarSize}; min-width: {$avatarSize}; min-height: {$avatarSize}; ".($style ?? ''));
@endphp

@if ($avatarTarget && method_exists($avatarTarget, 'getHasCustomAvatarAttribute') ? $avatarTarget->has_custom_avatar : ! empty($avatarTarget?->avatar_url))
    <div class="symbol symbol-{{ $avatarSize }} symbol-circle {{ $avatarExtra }} overflow-hidden flex-shrink-0" style="{{ $avatarStyle }}">
        <img src="{{ $avatarTarget->avatar_url }}" alt="{{ $avatarLabel }}" style="width: {{ $avatarSize }}; height: {{ $avatarSize }}; object-fit: cover; border-radius: 50%; display: block;" />
    </div>
@else
    <div class="symbol symbol-{{ $avatarSize }} symbol-circle {{ $avatarExtra }} {{ $avatarBg }} fw-bolder d-flex align-items-center justify-content-center flex-shrink-0" style="{{ $avatarStyle }}">
        {{ strtoupper(substr($avatarLabel, 0, 1)) }}
    </div>
@endif
