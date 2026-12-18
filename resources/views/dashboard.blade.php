@extends('layouts.app')
@section('title', 'Overview')
@section('content')
@php($D = \App\Support\Days::class)
@php($hour = now()->hour)
<div class="page-head">
    <div>
        <div class="eyebrow">{{ now()->format('l, j F Y') }}</div>
        <h1>Good {{ $hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->firstName() }}</h1>
        <p>Here's where your {{ $year }} leave stands.</p>
    </div>
    <a href="{{ route('leave.create') }}" class="btn btn-ink"><i class="bi bi-plus-lg"></i>Apply for leave</a>
</div>

@if ($pendingApprovals)
    <div class="callout">
        <span class="dot"><i class="bi bi-inbox-fill"></i></span>
        <div><strong>{{ $pendingApprovals }} {{ Str::plural('request', $pendingApprovals) }} waiting for you.</strong>
            <span style="color:#bdb5a8">Your team is waiting on a decision.</span></div>
        <a href="{{ route('approvals.index') }}" class="btn btn-sm" style="background:#fff;color:var(--ink)">Review<i class="bi bi-arrow-right"></i></a>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach ($balances as $b)
        <div class="col-sm-6 col-xl-3">
            <div class="panel balance">
                @include('partials.ring', ['b' => $b])
                <div class="min-w-0">
                    <div class="label lt-{{ $b->leaveType->color }}"><span class="swatch"></span>{{ $b->leaveType->name }}</div>
                    <div class="big">{{ $D::fmt($b->available()) }} of {{ $D::label($b->total()) }} left</div>
                    @if ($b->carried_forward > 0)<div class="small text-ink-3">incl. {{ $D::fmt($b->carried_forward) }} carried over</div>@endif
                    <div class="legend num">
                        <span>Used <b>{{ $D::fmt($b->used) }}</b></span>
                        <span>Pending <b>{{ $D::fmt($b->pending()) }}</b></span>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-8 d-flex flex-column gap-3">
        <section class="panel">
            <div class="panel-head"><h2>Coming up</h2><span class="hint">Your approved and pending time off</span></div>
            @if ($upcoming->isEmpty())
                @include('partials.empty', ['icon' => 'sun', 'title' => 'Nothing planned yet', 'text' => 'When did you last take a proper break? Your annual leave is waiting.', 'action' => '<a href="'.route('leave.create').'" class="btn btn-quiet btn-sm mt-3">Plan time off</a>'])
            @else
                <ul class="row-list">
                    @foreach ($upcoming as $r)
                        <li>
                            <span class="date-chip lt-{{ $r->leaveType->color }}"><span class="m">{{ $r->start_date->format('M') }}</span><span class="d">{{ $r->start_date->format('j') }}</span></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="fw-semibold">{{ $r->leaveType->name }} <span class="text-ink-3 fw-normal">· {{ $D::label($r->days) }}</span></div>
                                <div class="small text-ink-3">{{ $r->dateLabel() }} · {{ \App\Support\Days::when($r->start_date) }}</div>
                            </div>
                            @include('partials.status', ['status' => $r->status])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Recent activity</h2><a href="{{ route('leave.index') }}" class="btn-link-quiet">All requests <i class="bi bi-arrow-right"></i></a></div>
            @if ($recent->isEmpty())
                @include('partials.empty', ['icon' => 'clock-history', 'title' => 'No requests yet', 'text' => 'Requests you submit will show up here with their status.'])
            @else
                <div class="table-responsive">
                    <table class="ld-table">
                        <thead><tr><th>Type</th><th>Dates</th><th class="text-end">Days</th><th>Status</th><th>Decided by</th></tr></thead>
                        <tbody>
                        @foreach ($recent as $r)
                            <tr>
                                <td>@include('partials.type', ['type' => $r->leaveType])</td>
                                <td class="num">{{ $r->dateLabel() }}</td>
                                <td class="text-end num">{{ $D::fmt($r->days) }}</td>
                                <td>@include('partials.status', ['status' => $r->status])</td>
                                <td class="text-ink-2">{{ $r->approver?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <div class="col-xl-4 d-flex flex-column gap-3">
        <section class="panel">
            <div class="panel-head"><h2>Away this week</h2><span class="hint">{{ auth()->user()->department }}</span></div>
            @if ($awayThisWeek->isEmpty())
                <div class="panel-body text-ink-3 d-flex align-items-center gap-2"><i class="bi bi-people"></i>Everyone's around this week.</div>
            @else
                <ul class="row-list">
                    @foreach ($awayThisWeek as $l)
                        <li>
                            <span class="avatar sm" style="--hue: {{ $l->user->avatarHue() }}">{{ $l->user->initials() }}</span>
                            <div class="flex-grow-1 min-w-0" style="line-height:1.3">
                                <div class="fw-semibold" style="font-size:13.5px">{{ $l->user->name }}</div>
                                <div class="small text-ink-3">{{ $l->start_date->format('D j M') }}@if(!$l->start_date->equalTo($l->end_date)) – {{ $l->end_date->format('D j M') }}@endif</div>
                            </div>
                            <span class="code-tag lt-{{ $l->leaveType->color }}">{{ $l->leaveType->code }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="panel">
            <div class="panel-head"><h2>Public holidays</h2><span class="hint">Not charged as leave</span></div>
            @if ($holidays->isEmpty())
                <div class="panel-body text-ink-3">No upcoming holidays listed.</div>
            @else
                <ul class="row-list">
                    @foreach ($holidays as $h)
                        <li>
                            <span class="date-chip" style="--c: var(--clay)"><span class="m">{{ $h->date->format('M') }}</span><span class="d">{{ $h->date->format('j') }}</span></span>
                            <div style="line-height:1.3"><div class="fw-semibold" style="font-size:13.5px">{{ $h->name }}</div><div class="small text-ink-3">{{ $h->date->format('l') }} · {{ $h->date->isToday() ? 'today' : 'in '.(int) today()->diffInDays($h->date).' '.Str::plural('day', (int) today()->diffInDays($h->date)) }}</div></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
