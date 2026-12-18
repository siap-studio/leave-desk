<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · LeaveDesk</title>
    <link rel="preload" href="{{ asset('vendor/fonts/plus-jakarta-sans-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/leavedesk.css') }}?v=2" rel="stylesheet">
</head>
<body>
@php($featured = $demoUsers->unique(fn ($u) => $u->role->value)->values())
@php($others = $demoUsers->diff($featured))
<div class="auth">
    <section class="auth-form">
        <a href="{{ route('login') }}" class="brand"><span class="brand-mark"></span>LeaveDesk</a>

        <div class="inner py-5">
            <div class="eyebrow mb-2">Welcome back</div>
            <h1 class="mb-2" style="font-size:30px">Sign in to your workspace</h1>
            <p class="text-ink-2 mb-4">Apply for time off, approve your team's requests and keep an eye on balances.</p>

            @if ($errors->any())
                <div class="flash flash-error"><i class="bi bi-exclamation-circle-fill"></i><span>{{ $errors->first() }}</span></div>
            @endif

            <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>@csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Work email</label>
                    <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control" placeholder="you@company.com" autocomplete="username" required autofocus>
                </div>
                <div class="mb-3">
                    <div class="d-flex justify-content-between"><label class="form-label" for="password">Password</label></div>
                    <div class="position-relative">
                        <input type="password" name="password" id="password" class="form-control pe-5" placeholder="••••••••" autocomplete="current-password" required>
                        <button type="button" class="icon-btn position-absolute top-50 end-0 translate-middle-y me-1" id="togglePw" aria-label="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label text-ink-2" for="remember">Keep me signed in</label>
                </div>
                <button class="btn btn-ink w-100 py-2">Sign in</button>
            </form>

            <div class="divider">or explore with a demo account</div>

            <div class="demo-list">
                @foreach ($featured as $u)
                    <button type="button" class="demo" data-email="{{ $u->email }}">
                        <span class="avatar" style="--hue: {{ $u->avatarHue() }}">{{ $u->initials() }}</span>
                        <span class="meta"><strong>{{ $u->name }}</strong><small>{{ $u->position }} · {{ $u->department }}</small></span>
                        <span class="role-tag">{{ $u->role->label() }}</span>
                    </button>
                @endforeach
            </div>
            @if ($others->isNotEmpty())
                <details class="mt-3">
                    <summary class="btn-link-quiet" style="cursor:pointer; list-style:none"><i class="bi bi-chevron-down me-1"></i>{{ $others->count() }} more people</summary>
                    <div class="demo-list mt-2">
                        @foreach ($others as $u)
                            <button type="button" class="demo" data-email="{{ $u->email }}">
                                <span class="avatar sm" style="--hue: {{ $u->avatarHue() }}">{{ $u->initials() }}</span>
                                <span class="meta"><strong>{{ $u->name }}</strong><small>{{ $u->position }}</small></span>
                                <i class="bi bi-arrow-right go"></i>
                            </button>
                        @endforeach
                    </div>
                </details>
            @endif
        </div>

        <div class="small text-ink-3">Portfolio demo with fictional data. Every account uses the password <code class="text-ink-2">password</code>.</div>
    </section>

    <aside class="auth-art">
        <div class="eyebrow" style="color:#b9b1a4">Leave management</div>
        <p class="quote mt-3">Time off, <em>without the paperwork.</em> Requests, approvals and balances that add up on their own.</p>
        <ul class="list-unstyled mt-4 mb-0 position-relative" style="color:#cfc7ba; font-size:14px; line-height:2">
            <li><i class="bi bi-check2 me-2" style="color:#ffb48f"></i>Weekends and public holidays never charged</li>
            <li><i class="bi bi-check2 me-2" style="color:#ffb48f"></i>Managers see clashes before they approve</li>
            <li><i class="bi bi-check2 me-2" style="color:#ffb48f"></i>Half days, notice periods and carry-forward built in</li>
        </ul>

        <div class="preview-card mt-5">
            <div class="d-flex align-items-center gap-3">
                <span class="avatar" style="--hue: 210">PN</span>
                <div class="flex-grow-1" style="line-height:1.3">
                    <div class="fw-semibold">Priya Nair</div>
                    <div class="small text-ink-3">Annual Leave · Mon 28 Dec · 1 day</div>
                </div>
                <span class="status status-approved">Approved</span>
            </div>
        </div>
        <div class="preview-card lt-moss">
            <div class="d-flex align-items-center gap-3">
                <div class="ring" style="width:52px;height:52px">
                    <svg viewBox="0 0 36 36"><circle class="track" cx="18" cy="18" r="15.5" fill="none" stroke-width="4"/><circle class="used" cx="18" cy="18" r="15.5" fill="none" stroke-width="4" stroke-linecap="round" stroke-dasharray="25 100" pathLength="100"/></svg>
                    <span class="val" style="font-size:15px">12</span>
                </div>
                <div style="line-height:1.35">
                    <div class="fw-semibold">Annual Leave</div>
                    <div class="small text-ink-3">12 of 16 days left this year</div>
                </div>
            </div>
        </div>
    </aside>
</div>
<script>
document.querySelectorAll('.demo').forEach(el => el.addEventListener('click', () => {
    document.getElementById('email').value = el.dataset.email;
    document.getElementById('password').value = 'password';
    el.querySelector('.go, .role-tag')?.replaceWith(Object.assign(document.createElement('span'), { className: 'spinner-border spinner-border-sm ms-auto text-secondary' }));
    document.getElementById('loginForm').submit();
}));
document.getElementById('togglePw').addEventListener('click', e => {
    const pw = document.getElementById('password'), show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    e.currentTarget.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
});
</script>
</body>
</html>
