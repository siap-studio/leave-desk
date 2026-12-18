@extends('layouts.app')
@section('title', 'Balances')
@section('content')
@php($D = \App\Support\Days::class)
<div class="page-head">
    <div>
        <div class="eyebrow">{{ auth()->user()->isHr() ? 'All staff' : 'Your direct reports' }} · {{ $year }}</div>
        <h1>Leave balances</h1>
        <p>Days left per person. Anyone under 20% is flagged so you can plan cover early.</p>
    </div>
</div>

<section class="panel">
    @if ($rows->isEmpty())
        @include('partials.empty', ['icon' => 'people', 'title' => 'No team members yet'])
    @else
        <div class="table-responsive">
            <table class="ld-table">
                <thead><tr><th>Person</th>@foreach ($types as $t)<th><span class="type-tag lt-{{ $t->color }}" style="font-size:11.5px;letter-spacing:.06em"><span class="swatch"></span>{{ $t->name }}</span></th>@endforeach</tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar sm" style="--hue: {{ $row['user']->avatarHue() }}">{{ $row['user']->initials() }}</span>
                                <div style="line-height:1.3"><div class="fw-semibold">{{ $row['user']->name }}</div><div class="small text-ink-3">{{ $row['user']->position }} · {{ $row['user']->department }}</div></div>
                            </div>
                        </td>
                        @foreach ($types as $t)
                            @php($b = $row['balances'][$t->id])
                            @php($pct = $b->total() > 0 ? $b->available() / $b->total() * 100 : 0)
                            @php($low = $b->total() > 0 && $pct < 20)
                            <td style="min-width:150px">
                                <div class="d-flex justify-content-between align-items-baseline mb-1 num">
                                    <span class="fw-semibold" @if($low) style="color:var(--rose)" @endif>{{ $D::fmt($b->available()) }}<span class="text-ink-3 fw-normal"> / {{ $D::fmt($b->total()) }}</span></span>
                                    @if ($low)<span class="small fw-semibold" style="color:var(--rose)">Low</span>@elseif($b->pending() > 0)<span class="small text-ink-3">{{ $D::fmt($b->pending()) }} pending</span>@endif
                                </div>
                                <div class="meter lt-{{ $t->color }}" style="height:5px"><span style="width: {{ $pct }}%; background: {{ $low ? 'var(--rose)' : 'var(--c)' }}"></span></div>
                            </td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
