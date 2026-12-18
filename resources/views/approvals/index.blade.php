@extends('layouts.app')
@section('title', 'Approvals')
@section('content')
@php($D = \App\Support\Days::class)
<div class="page-head">
    <div>
        <div class="eyebrow">{{ auth()->user()->isHr() ? 'All departments' : auth()->user()->department }}</div>
        <h1>Approvals</h1>
        <p>{{ $pending->isEmpty() ? 'You\'re all caught up.' : $pending->count().' '.Str::plural('request', $pending->count()).' need your decision, soonest first.' }}</p>
    </div>
    <a href="{{ route('team.calendar') }}" class="btn btn-quiet"><i class="bi bi-calendar3"></i>Who's away</a>
</div>

<section class="panel mb-4">
    <div class="panel-head"><h2>Waiting for you</h2><span class="hint">Check clashes and balance before deciding</span></div>
    @forelse ($pending as $r)
        <article class="req-card">
            <div class="d-flex gap-3 align-items-start min-w-0">
                <span class="avatar lg" style="--hue: {{ $r->user->avatarHue() }}">{{ $r->user->initials() }}</span>
                <div class="min-w-0">
                    <div class="fw-bold">{{ $r->user->name }}</div>
                    <div class="small text-ink-3">{{ $r->user->position }}</div>
                    @if ($r->reason)<div class="reason">{{ $r->reason }}</div>@endif
                </div>
            </div>
            <div>
                @include('partials.type', ['type' => $r->leaveType])
                <div class="fw-semibold mt-1 num">{{ $r->dateLabel() }}</div>
                <div class="small text-ink-3">{{ $D::label($r->days) }} · {{ $D::when($r->start_date) }}</div>
                <div class="small text-ink-3">Applied {{ $r->created_at->diffForHumans(['parts' => 1]) }}</div>
            </div>
            <div class="d-flex flex-column gap-2 align-items-start">
                @if ($r->clashes->isEmpty())
                    <span class="flag flag-ok"><i class="bi bi-people"></i>No one else away</span>
                @else
                    <span class="flag flag-warn" title="{{ $r->clashes->map(fn ($c) => $c->user->name.' ('.$c->status->label().')')->implode(', ') }}"><i class="bi bi-exclamation-triangle"></i>{{ $r->clashes->count() }} teammate{{ $r->clashes->count() > 1 ? 's' : '' }} also away</span>
                    <span class="small text-ink-3">{{ $r->clashes->map(fn ($c) => $c->user->firstName())->implode(', ') }}</span>
                @endif
                <span class="small text-ink-2 num">Balance after: <b>{{ $D::fmt($r->balance_after) }}</b> / {{ $D::fmt($r->balance_total) }}</span>
            </div>
            <div class="actions d-flex gap-2 justify-content-end">
                <button class="btn btn-reject btn-sm" data-bs-toggle="modal" data-bs-target="#decide" data-mode="reject" data-action="{{ route('approvals.reject', $r) }}" data-name="{{ $r->user->firstName() }}" data-summary="{{ $r->leaveType->name }} · {{ $r->dateLabel() }}">Decline</button>
                <button class="btn btn-approve btn-sm" data-bs-toggle="modal" data-bs-target="#decide" data-mode="approve" data-action="{{ route('approvals.approve', $r) }}" data-name="{{ $r->user->firstName() }}" data-summary="{{ $r->leaveType->name }} · {{ $r->dateLabel() }}"><i class="bi bi-check-lg"></i>Approve</button>
            </div>
        </article>
    @empty
        @include('partials.empty', ['icon' => 'check2-circle', 'title' => 'Nothing waiting', 'text' => 'New requests from your team will appear here.'])
    @endforelse
</section>

<section class="panel">
    <div class="panel-head"><h2>Recently decided</h2><span class="hint">Last 10</span></div>
    @if ($history->isEmpty())
        @include('partials.empty', ['icon' => 'journal-check', 'title' => 'No decisions yet'])
    @else
        <div class="table-responsive">
            <table class="ld-table">
                <thead><tr><th>Employee</th><th>Leave</th><th class="text-end">Days</th><th>Decision</th><th>Note</th><th>When</th></tr></thead>
                <tbody>
                @foreach ($history as $r)
                    <tr>
                        <td><div class="d-flex align-items-center gap-2"><span class="avatar sm" style="--hue: {{ $r->user->avatarHue() }}">{{ $r->user->initials() }}</span><span class="fw-semibold">{{ $r->user->name }}</span></div></td>
                        <td>@include('partials.type', ['type' => $r->leaveType])<span class="cell-sub num">{{ $r->dateLabel() }}</span></td>
                        <td class="text-end num">{{ $D::fmt($r->days) }}</td>
                        <td>@include('partials.status', ['status' => $r->status])@if($r->approver && !$r->approver->is(auth()->user()))<span class="cell-sub">by {{ $r->approver->name }}</span>@endif</td>
                        <td class="text-ink-2" style="max-width:260px">{{ $r->approver_remark ?: '—' }}</td>
                        <td class="text-ink-3 small text-nowrap">{{ $r->decided_at?->diffForHumans() }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<div class="modal fade" id="decide" tabindex="-1" aria-labelledby="decideTitle">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">@csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title" id="decideTitle"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <p class="text-ink-2" id="decideSummary"></p>
                <label class="form-label" for="remark" id="remarkLabel"></label>
                <textarea name="remark" id="remark" rows="3" maxlength="500" class="form-control"></textarea>
                <div class="d-flex flex-wrap gap-2 mt-2" id="quickNotes"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Back</button><button class="btn" id="decideBtn"></button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
const notes = {
    approve: ['Enjoy your time off!', 'Approved. Please hand over to the team before you go.', 'Get well soon.'],
    reject: ['Clashes with a release. Could you pick other dates?', 'Too many people away that week.', 'Please discuss with me first.'],
};
document.getElementById('decide').addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget, approve = b.dataset.mode === 'approve', m = e.target, remark = m.querySelector('#remark');
    m.querySelector('form').action = b.dataset.action;
    m.querySelector('#decideTitle').textContent = (approve ? 'Approve ' : 'Decline ') + b.dataset.name + "'s leave?";
    m.querySelector('#decideSummary').textContent = b.dataset.summary;
    m.querySelector('#remarkLabel').textContent = approve ? 'Add a note (optional)' : 'Tell them why (required)';
    remark.required = !approve; remark.value = '';
    remark.placeholder = approve ? 'A short note they will see' : 'They will see this note';
    const btn = m.querySelector('#decideBtn');
    btn.className = 'btn ' + (approve ? 'btn-approve' : 'btn-danger-solid');
    btn.textContent = approve ? 'Approve leave' : 'Decline leave';
    const q = m.querySelector('#quickNotes'); q.innerHTML = '';
    notes[b.dataset.mode].forEach(n => {
        const chip = Object.assign(document.createElement('button'), { type: 'button', className: 'btn btn-quiet btn-sm', textContent: n });
        chip.style.fontWeight = 500;
        chip.onclick = () => { remark.value = n; remark.focus(); };
        q.appendChild(chip);
    });
});
document.getElementById('decide').addEventListener('shown.bs.modal', e => e.target.querySelector('#remark').focus());
</script>
@endpush
