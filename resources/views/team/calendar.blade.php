@extends('layouts.app')
@section('title', "Who's away")
@section('content')
@php($days = collect(\Carbon\CarbonPeriod::create($start, $end)))
@php($types = \App\Models\LeaveType::active()->orderBy('id')->get())
@php($awayCount = $leaves->filter(fn ($ls) => $ls->contains(fn ($l) => $l->status->value === 'approved'))->count())
<div class="page-head">
    <div>
        <div class="eyebrow">{{ auth()->user()->isHr() ? 'All departments' : auth()->user()->department }}</div>
        <h1>Who's away</h1>
        <p>{{ $awayCount ? $awayCount.' '.Str::plural('person', $awayCount).' with approved leave in '.$month->format('F') : 'No approved leave in '.$month->format('F').' yet' }}.</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a class="btn btn-quiet btn-sm" href="{{ route('team.calendar', ['month' => $month->subMonth()->format('Y-m')]) }}" aria-label="Previous month"><i class="bi bi-chevron-left"></i></a>
        <span class="fw-bold px-2" style="min-width:130px;text-align:center">{{ $month->format('F Y') }}</span>
        <a class="btn btn-quiet btn-sm" href="{{ route('team.calendar', ['month' => $month->addMonth()->format('Y-m')]) }}" aria-label="Next month"><i class="bi bi-chevron-right"></i></a>
        @unless ($month->isSameMonth(now()))<a class="btn btn-ink btn-sm" href="{{ route('team.calendar') }}">Today</a>@endunless
    </div>
</div>

<section class="panel">
    <div class="table-responsive">
        <table class="tcal">
            <colgroup><col style="width:210px">@foreach ($days as $d)<col>@endforeach</colgroup>
            <thead>
                <tr>
                    <th class="who eyebrow" style="font-size:11px">Person</th>
                    @foreach ($days as $d)
                        @php($ds = $d->toDateString())
                        <th class="{{ $d->isWeekend() || isset($holidays[$ds]) ? 'off' : '' }} {{ $d->isToday() ? 'today' : '' }}" title="{{ $holidays[$ds]->name ?? '' }}">
                            <span class="num">{{ $d->format('j') }}</span>
                            <span class="dn">@if(isset($holidays[$ds]))<i class="bi bi-circle-fill hol-dot"></i>@else{{ substr($d->format('D'), 0, 2) }}@endif</span>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @foreach ($members as $m)
                <tr>
                    <td class="who">
                        <div class="d-flex align-items-center gap-2">
                            <span class="avatar sm" style="--hue: {{ $m->avatarHue() }}">{{ $m->initials() }}</span>
                            <div class="min-w-0" style="line-height:1.25"><div class="fw-semibold text-truncate" style="font-size:13px">{{ $m->name }}</div><div class="text-ink-3 text-truncate" style="font-size:11.5px">{{ $m->position }}</div></div>
                        </div>
                    </td>
                    @foreach ($days as $i => $d)
                        @php($ds = $d->toDateString())
                        @php($isOff = $d->isWeekend() || isset($holidays[$ds]))
                        @php($leave = ($leaves[$m->id] ?? collect())->first(fn ($l) => $l->start_date->toDateString() <= $ds && $l->end_date->toDateString() >= $ds))
                        <td class="{{ $isOff ? 'off' : '' }} {{ $d->isToday() ? 'today' : '' }}">
                            @if ($leave)
                                @php($isStart = $ds === $leave->start_date->toDateString() || $d->day === 1)
                                @php($isEnd = $ds === $leave->end_date->toDateString() || $d->isLastOfMonth())
                                <span class="bar lt-{{ $leave->leaveType->color }} {{ $leave->isPending() ? 'pending' : '' }} {{ $isStart ? 'start' : '' }} {{ $isEnd ? 'end' : '' }}"
                                      style="{{ $isOff ? 'opacity:.35' : '' }}"
                                      title="{{ $m->name }} · {{ $leave->leaveType->name }} · {{ $leave->dateLabel() }} · {{ $leave->status->label() }}"></span>
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="panel-foot d-flex flex-wrap gap-4 align-items-center">
        @foreach ($types as $t)<span class="type-tag lt-{{ $t->color }}" style="font-weight:500;font-size:12.5px"><span class="swatch"></span>{{ $t->name }}</span>@endforeach
        <span class="d-inline-flex align-items-center gap-2 lt-slate"><span class="bar pending" style="display:inline-block;width:18px;height:10px;border-radius:3px;background:repeating-linear-gradient(135deg,var(--c-soft) 0 3px,transparent 3px 6px);box-shadow:inset 0 0 0 1px var(--c)"></span>Pending</span>
        <span class="d-inline-flex align-items-center gap-2"><i class="bi bi-circle-fill hol-dot" style="color:var(--clay);font-size:8px"></i>Public holiday</span>
    </div>
</section>
@endsection
