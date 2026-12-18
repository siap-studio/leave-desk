@php($total = max($b->total(), 0.0001))
@php($usedPct = min(100, $b->used / $total * 100))
@php($pendPct = min(100 - $usedPct, $b->pending() / $total * 100))
<div class="ring lt-{{ $b->leaveType->color }}" @isset($size) style="width:{{ $size }}px;height:{{ $size }}px" @endisset>
    <svg viewBox="0 0 36 36" aria-hidden="true">
        <circle class="track" cx="18" cy="18" r="15.5" fill="none" stroke-width="3.5"/>
        @if ($pendPct > 0)<circle class="pend" cx="18" cy="18" r="15.5" fill="none" stroke-width="3.5" pathLength="100" stroke-dasharray="{{ $pendPct }} 100" stroke-dashoffset="-{{ $usedPct }}"/>@endif
        @if ($usedPct > 0)<circle class="used" cx="18" cy="18" r="15.5" fill="none" stroke-width="3.5" stroke-linecap="butt" pathLength="100" stroke-dasharray="{{ $usedPct }} 100"/>@endif
    </svg>
    <span class="val num">{{ \App\Support\Days::fmt($b->available()) }}</span>
</div>
