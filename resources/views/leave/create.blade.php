@extends('layouts.app')
@section('title', 'Apply for leave')
@section('content')
@php($D = \App\Support\Days::class)
@php($thisYear = now()->year)
<div class="page-head">
    <div>
        <a href="{{ route('dashboard') }}" class="btn-link-quiet"><i class="bi bi-arrow-left"></i> Overview</a>
        <h1>Apply for leave</h1>
        <p>Weekends and public holidays inside your dates are not charged.</p>
    </div>
</div>

<form method="POST" action="{{ route('leave.store') }}" id="leaveForm" novalidate>@csrf
<div class="row g-4 align-items-start">
    <div class="col-lg-7 d-flex flex-column gap-3">
        <section class="panel">
            <div class="panel-head"><h2><span class="text-ink-3 me-2 num">1</span>What kind of leave?</h2></div>
            <div class="panel-body">
                <div class="choice-grid">
                    @foreach ($types as $t)
                        @php($avail = $balances[$t->id][$thisYear]['available'])
                        <label class="choice lt-{{ $t->color }}">
                            <input type="radio" name="leave_type_id" value="{{ $t->id }}" data-reason="{{ $t->requires_reason ? 1 : 0 }}" data-notice="{{ $t->min_notice_days }}" data-name="{{ $t->name }}" @checked(old('leave_type_id', $types->first()->id) == $t->id)>
                            <span class="box">
                                <span class="title"><span class="swatch"></span>{{ $t->name }}</span>
                                <span class="sub num" data-avail-for="{{ $t->id }}">{{ $D::fmt($avail) }} days available</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('leave_type_id')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2><span class="text-ink-3 me-2 num">2</span>When?</h2><span class="hint" id="noticeHint"></span></div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <label class="form-label" for="start_date">First day off</label>
                        <input type="date" name="start_date" id="start_date" value="{{ old('start_date') }}" min="{{ $thisYear }}-01-01" class="form-control num @error('start_date') is-invalid @enderror" required>
                        @error('start_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="end_date">Last day off</label>
                        <input type="date" name="end_date" id="end_date" value="{{ old('end_date') }}" min="{{ $thisYear }}-01-01" class="form-control num @error('end_date') is-invalid @enderror" required>
                        @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3 mt-3">
                    <div class="segmented" role="radiogroup" aria-label="Duration">
                        <label><input type="radio" name="half_day" value="" @checked(!old('half_day'))><span>Full day</span></label>
                        <label><input type="radio" name="half_day" value="am" @checked(old('half_day') === 'am')><span>Morning off</span></label>
                        <label><input type="radio" name="half_day" value="pm" @checked(old('half_day') === 'pm')><span>Afternoon off</span></label>
                    </div>
                    <span class="form-text m-0" id="halfHint">Half days work when the first and last day are the same.</span>
                </div>
                @error('half_day')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2><span class="text-ink-3 me-2 num">3</span>Anything your manager should know?</h2><span class="hint" id="reasonFlag">Optional</span></div>
            <div class="panel-body">
                <textarea name="reason" id="reason" rows="3" maxlength="1000" class="form-control @error('reason') is-invalid @enderror" placeholder="e.g. Family trip, back on Monday. Handover notes are in the team drive.">{{ old('reason') }}</textarea>
                <div class="d-flex justify-content-between mt-1"><span class="form-text">Visible to your approver.</span><span class="form-text num" id="reasonCount">0 / 1000</span></div>
                @error('reason')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </section>
    </div>

    <div class="col-lg-5">
        <aside class="panel" style="position: sticky; top: 24px">
            <div class="panel-body">
                <div class="eyebrow">Summary</div>
                <div class="d-flex align-items-end gap-2 mt-2">
                    <span class="summary-figure num" id="sumDays">0</span>
                    <span class="text-ink-2 pb-1" id="sumUnit">working days</span>
                </div>
                <div class="text-ink-2 mt-1" id="sumRange">Pick your dates to see the breakdown.</div>

                <div class="mini-cal mt-4" id="miniCal" aria-hidden="true"></div>

                <div class="mt-4">
                    <div class="d-flex justify-content-between small mb-2"><span class="fw-semibold" id="sumTypeName">Balance</span><span class="text-ink-3 num" id="sumBalanceText"></span></div>
                    <div class="meter lt-moss" id="sumMeter"><span id="meterAfter" style="background:var(--c)"></span><span id="meterReq" style="background:var(--clay)"></span></div>
                </div>

                <div class="mt-3">
                    <div class="summary-line"><span>Calendar days</span><b class="num" id="sumCal">—</b></div>
                    <div class="summary-line"><span>Weekends &amp; holidays skipped</span><b class="num" id="sumSkipped">—</b></div>
                    <div class="summary-line"><span>Approver</span><b>{{ $approver?->name ?? 'HR' }}</b></div>
                </div>

                <div class="flash flash-error mt-3 mb-0 py-2 d-none" id="sumWarn"><i class="bi bi-exclamation-circle-fill"></i><span></span></div>

                <button class="btn btn-ink w-100 mt-4 py-2" id="submitBtn">Send request</button>
                <div class="form-text text-center mt-2">You can cancel it any time before it starts.</div>
            </div>
        </aside>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script>
(() => {
    const holidays = @json($holidays);
    const balances = @json($balances);
    const thisYear = {{ $thisYear }};
    const $ = id => document.getElementById(id);
    const start = $('start_date'), end = $('end_date');
    const fmt = n => (Math.round(n * 10) / 10).toString();
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const parse = s => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const isOff = d => d.getDay() === 0 || d.getDay() === 6 || holidays[iso(d)];
    const todayIso = iso(new Date());
    let calMonth = null;

    const type = () => document.querySelector('input[name=leave_type_id]:checked');
    const half = () => document.querySelector('input[name=half_day]:checked')?.value || '';

    function compute() {
        if (!start.value || !end.value || end.value < start.value) return null;
        let days = 0, cal = 0;
        for (let d = parse(start.value); iso(d) <= end.value; d.setDate(d.getDate() + 1)) { cal++; if (!isOff(d)) days++; }
        if (half() && start.value === end.value && days === 1) days = .5;
        return { days, cal, skipped: cal - Math.ceil(days) };
    }

    function renderCal() {
        const base = calMonth || (start.value ? parse(start.value) : new Date());
        const y = base.getFullYear(), m = base.getMonth();
        const first = new Date(y, m, 1), offset = (first.getDay() + 6) % 7, daysIn = new Date(y, m + 1, 0).getDate();
        let html = `<div class="head"><button type="button" class="icon-btn m-0" data-nav="-1" aria-label="Previous month"><i class="bi bi-chevron-left"></i></button><strong>${first.toLocaleString('en-GB', { month: 'long', year: 'numeric' })}</strong><button type="button" class="icon-btn m-0" data-nav="1" aria-label="Next month"><i class="bi bi-chevron-right"></i></button></div><div class="grid">`;
        ['M', 'T', 'W', 'T', 'F', 'S', 'S'].forEach(d => html += `<div class="dow">${d}</div>`);
        for (let i = 0; i < offset; i++) html += '<div class="day out">.</div>';
        for (let n = 1; n <= daysIn; n++) {
            const d = new Date(y, m, n), s = iso(d), cls = ['day'];
            if (d.getDay() === 0 || d.getDay() === 6) cls.push('off');
            if (holidays[s]) cls.push('hol');
            if (s === todayIso) cls.push('today');
            if (start.value && end.value && s >= start.value && s <= end.value) { cls.push('sel'); if (!isOff(d)) cls.push('charge'); }
            html += `<div class="${cls.join(' ')}" title="${holidays[s] || ''}">${n}</div>`;
        }
        html += `</div><div class="legend"><span><i style="background:var(--clay)"></i>Charged</span><span><i style="background:var(--clay-soft)"></i>Not charged</span><span><i style="background:var(--clay);border-radius:50%;width:6px;height:6px"></i>Public holiday</span></div>`;
        $('miniCal').innerHTML = html;
        $('miniCal').querySelectorAll('[data-nav]').forEach(b => b.addEventListener('click', () => { calMonth = new Date(y, m + +b.dataset.nav, 1); renderCal(); }));
    }

    function update() {
        const single = start.value && start.value === end.value;
        document.querySelectorAll('input[name=half_day]').forEach(r => { if (r.value) r.disabled = !single; });
        if (!single && half()) document.querySelector('input[name=half_day][value=""]').checked = true;
        $('halfHint').style.visibility = single ? 'hidden' : 'visible';

        const t = type(), r = compute(), warn = $('sumWarn');
        const year = start.value ? parse(start.value).getFullYear() : thisYear;
        const bal = t && balances[t.value] && balances[t.value][year] ? balances[t.value][year] : { available: 0, total: 0 };

        // per-type availability for the chosen year
        document.querySelectorAll('[data-avail-for]').forEach(el => {
            const b = balances[el.dataset.availFor]?.[year];
            el.textContent = b ? `${fmt(b.available)} days available${year !== thisYear ? ' in ' + year : ''}` : '';
        });

        const needsReason = t?.dataset.reason === '1';
        $('reason').required = needsReason;
        $('reasonFlag').textContent = needsReason ? 'Required for ' + t.dataset.name : 'Optional';
        $('reasonFlag').style.color = needsReason ? 'var(--clay)' : '';
        const notice = t ? +t.dataset.notice : 0;
        $('noticeHint').textContent = notice ? `Needs ${notice} days' notice` : '';

        const meter = $('sumMeter');
        meter.className = 'meter ' + (t ? t.closest('.choice').className.split(' ').find(c => c.startsWith('lt-')) : 'lt-moss');
        $('sumTypeName').textContent = t ? t.dataset.name : 'Balance';

        let msg = '';
        if (!r) {
            $('sumDays').textContent = '0'; $('sumUnit').textContent = 'working days';
            $('sumRange').textContent = end.value && end.value < start.value ? 'The last day is before the first day.' : 'Pick your dates to see the breakdown.';
            $('sumCal').textContent = $('sumSkipped').textContent = '—';
            $('sumBalanceText').textContent = `${fmt(bal.available)} of ${fmt(bal.total)} left`;
            $('meterAfter').style.width = (bal.total ? bal.available / bal.total * 100 : 0) + '%'; $('meterReq').style.width = '0%';
        } else {
            const after = bal.available - r.days;
            $('sumDays').textContent = fmt(r.days);
            $('sumUnit').textContent = r.days === 1 ? 'working day' : (r.days === .5 ? 'day (half)' : 'working days');
            const nice = (d, withYear) => `${d.toLocaleDateString('en-GB', { weekday: 'short' })} ${d.getDate()} ${d.toLocaleDateString('en-GB', { month: 'short' })}${withYear ? ' ' + d.getFullYear() : ''}`;
            $('sumRange').textContent = single
                ? nice(parse(start.value), true) + (half() ? (half() === 'am' ? ', morning' : ', afternoon') : '')
                : nice(parse(start.value), false) + ' → ' + nice(parse(end.value), true);
            $('sumCal').textContent = r.cal; $('sumSkipped').textContent = r.skipped;
            $('sumBalanceText').textContent = `${fmt(Math.max(after, 0))} left after this`;
            $('meterAfter').style.width = (bal.total ? Math.max(after, 0) / bal.total * 100 : 0) + '%';
            $('meterReq').style.width = (bal.total ? Math.min(r.days, bal.available) / bal.total * 100 : 0) + '%';
            if (r.days === 0) msg = 'Those dates are all weekends or public holidays. Nothing to apply for.';
            else if (after < 0) msg = `That's ${fmt(-after)} more than you have available.`;
            else if (parse(start.value).getFullYear() !== parse(end.value).getFullYear()) msg = 'Please split leave that runs into the new year into two requests.';
            else if (notice && start.value < iso(new Date(Date.now() + notice * 864e5))) msg = `${t.dataset.name} needs at least ${notice} days' notice.`;
        }
        warn.classList.toggle('d-none', !msg); warn.querySelector('span').textContent = msg;
        renderCal();
    }

    start.addEventListener('change', () => { if (start.value && (!end.value || end.value < start.value)) end.value = start.value; end.min = start.value; calMonth = null; update(); });
    end.addEventListener('change', update);
    document.querySelectorAll('input[name=half_day], input[name=leave_type_id]').forEach(el => el.addEventListener('change', update));
    const count = () => $('reasonCount').textContent = `${$('reason').value.length} / 1000`;
    $('reason').addEventListener('input', count); count();
    $('leaveForm').addEventListener('submit', () => { $('submitBtn').disabled = true; $('submitBtn').innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sending…'; });
    update();
})();
</script>
@endpush
