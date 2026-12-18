@extends('layouts.app')
@section('title', 'My requests')
@section('content')
@php($D = \App\Support\Days::class)
@php($current = request('status', ''))
<div class="page-head">
    <div>
        <div class="eyebrow">History</div>
        <h1>My requests</h1>
        <p>Everything you've applied for, newest dates first.</p>
    </div>
    <a href="{{ route('leave.create') }}" class="btn btn-ink"><i class="bi bi-plus-lg"></i>Apply for leave</a>
</div>

<section class="panel">
    <div class="panel-head">
        <nav class="tabs" aria-label="Filter by status">
            @foreach (['' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'cancelled' => 'Cancelled'] as $val => $label)
                @php($n = $val === '' ? $counts->sum() : ($counts[$val] ?? 0))
                <a href="{{ route('leave.index', array_filter(['status' => $val])) }}" class="tab @if($current === $val) active @endif">{{ $label }}<span class="count num">{{ $n }}</span></a>
            @endforeach
        </nav>
    </div>

    @if ($requests->isEmpty())
        @include('partials.empty', ['icon' => 'calendar2-x', 'title' => $current ? 'No '.$current.' requests' : 'No requests yet', 'text' => $current ? 'Try another filter.' : 'Your leave requests and their decisions will be listed here.'])
    @else
        <div class="table-responsive">
            <table class="ld-table">
                <thead><tr><th>Dates</th><th>Type</th><th class="text-end">Days</th><th>Status</th><th>Note from approver</th><th></th></tr></thead>
                <tbody>
                @foreach ($requests as $r)
                    @php($canCancel = $r->isPending() || ($r->status->value === 'approved' && $r->start_date->isFuture()))
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <span class="date-chip lt-{{ $r->leaveType->color }}"><span class="m">{{ $r->start_date->format('M') }}</span><span class="d">{{ $r->start_date->format('j') }}</span></span>
                                <div><span class="fw-semibold num">{{ $r->dateLabel() }}</span><span class="cell-sub">Applied {{ $r->created_at->format('j M Y') }}@if($r->reason) · “{{ Str::limit($r->reason, 40) }}”@endif</span></div>
                            </div>
                        </td>
                        <td>@include('partials.type', ['type' => $r->leaveType])</td>
                        <td class="text-end num fw-semibold">{{ $D::fmt($r->days) }}</td>
                        <td>@include('partials.status', ['status' => $r->status])</td>
                        <td style="max-width: 280px">
                            @if ($r->approver)
                                <div class="d-flex gap-2 align-items-start">
                                    <span class="avatar sm" style="--hue: {{ $r->approver->avatarHue() }}">{{ $r->approver->initials() }}</span>
                                    <div style="line-height:1.35"><span class="small fw-semibold">{{ $r->approver->name }}</span><span class="cell-sub mt-0">{{ $r->approver_remark ?: 'No note' }}</span></div>
                                </div>
                            @elseif ($r->isPending())
                                <span class="text-ink-3 small">Waiting for {{ auth()->user()->manager?->firstName() ?? 'approver' }}</span>
                            @else
                                <span class="text-ink-3">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            @if ($canCancel)
                                <button class="btn btn-quiet btn-sm" data-bs-toggle="modal" data-bs-target="#cancelModal" data-action="{{ route('leave.cancel', $r) }}" data-summary="{{ $r->leaveType->name }} · {{ $r->dateLabel() }} · {{ $D::label($r->days) }}" data-approved="{{ $r->status->value === 'approved' ? 1 : 0 }}">Cancel</button>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())<div class="panel-foot">{{ $requests->links('pagination::bootstrap-5') }}</div>@endif
    @endif
</section>

<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelTitle">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content">@csrf @method('PATCH')
            <div class="modal-header"><h5 class="modal-title" id="cancelTitle">Cancel this request?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <div class="panel p-3 mb-3" style="box-shadow:none;background:var(--surface-2)"><span class="fw-semibold" id="cancelSummary"></span></div>
                <p class="text-ink-2 mb-0" id="cancelNote"></p>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-quiet" data-bs-dismiss="modal">Keep it</button><button class="btn btn-danger-solid">Cancel request</button></div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.getElementById('cancelModal').addEventListener('show.bs.modal', e => {
    const b = e.relatedTarget, m = e.target;
    m.querySelector('form').action = b.dataset.action;
    m.querySelector('#cancelSummary').textContent = b.dataset.summary;
    m.querySelector('#cancelNote').textContent = b.dataset.approved === '1'
        ? 'This leave is already approved. Cancelling returns the days to your balance.'
        : 'Your manager hasn\'t decided yet. Cancelling withdraws the request.';
});
</script>
@endpush
