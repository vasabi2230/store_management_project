<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Store Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: url('{{ asset('uploads/bglogin/background_login.jpg') }}');
            background-color: #020617;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        .auth-card {
            max-width: 420px;
            width: 100%;
            border-radius: 1rem;
            background: rgba(255, 255, 255, 0.10);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.25) !important;
            color: #fff;
        }

        .auth-card .text-muted {
            color: rgba(255, 255, 255, 0.7) !important;
        }

        .auth-card .form-control,
        .auth-card .form-control:focus {
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.3);
            color: #fff;
        }

        .auth-card .input-group-text {
            background: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.3);
            color: #fff;
        }

        .auth-card .input-group-text i {
            color: #fff !important;
        }

        .auth-card .btn-outline-secondary {
            color: #fff;
            border-color: rgba(255, 255, 255, 0.35);
        }
    </style>
</head>

<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">

    <div class="card auth-card shadow-sm p-4">
        <div class="text-center mb-4">
            <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white mb-2"
                style="width: 52px; height: 52px; font-size: 1.4rem;">
                <i class="fa-solid fa-store"></i>
            </div>
            <h4 class="fw-bold mb-0">Store Manager</h4>
            <span class="text-muted small">Log in to continue</span>
        </div>

        @if (session('status'))
            <div class="alert alert-success py-2">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger py-2">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-user text-muted"></i></span>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}"
                        autocomplete="username" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-lock text-muted"></i></span>
                    <input type="password" name="password" id="loginPassword" class="form-control"
                        autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="toggleLoginPassword(this)">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-check mb-2">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label" for="remember">Remember me</label>
            </div>
            @php
                $demo = config('app.demo');
                $demoEnds = !empty($demo['ends_at']) ? \Carbon\Carbon::parse($demo['ends_at']) : null;
            @endphp

            @if ($demoEnds && $demoEnds->isFuture())
                <div class="mb-3" id="demoBox">
                    <div class="text-muted small mb-1 text-center">
                        For Demo - ends in <strong id="demoCountdown"
                            data-end="{{ $demoEnds->toIso8601String() }}">...</strong>
                    </div>
                    <div class="d-flex gap-2">
                        @foreach ($demo['users'] as $label => $account)
                            @php
                                $username = is_array($account) ? $account['name'] ?? '' : $account;
                                $password = is_array($account)
                                    ? $account['password'] ?? ($demo['password'] ?? '')
                                    : $demo['password'] ?? '';
                            @endphp
                            <button type="button" class="btn btn-sm btn-outline-info flex-fill quick-login"
                                data-user="{{ $username }}" data-pass="{{ $password }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Log in
            </button>
        </form>
        {{-- 
    <div class="text-center mt-3 small">
        No account yet? <a href="{{ route('register') }}" class="text-decoration-none">Register</a>
    </div> --}}
    </div>

    <script>
        // demo buttons: fill the username and password
        document.querySelectorAll('.quick-login').forEach(function(btn) {
            btn.addEventListener('click', function() {
                document.querySelector('input[name="name"]').value = btn.dataset.user;
                document.getElementById('loginPassword').value = btn.dataset.pass;
            });
        });

        // demo countdown: 2d 05:12:33, and the buttons disappear at 0
        (function() {
            const el = document.getElementById('demoCountdown');
            if (!el) return;

            const end = new Date(el.dataset.end).getTime();
            const pad = (n) => String(n).padStart(2, '0');

            function tick() {
                let s = Math.floor((end - Date.now()) / 1000);
                if (s <= 0) {
                    document.getElementById('demoBox').remove();
                    return;
                }
                const d = Math.floor(s / 86400);
                s %= 86400;
                const h = Math.floor(s / 3600);
                s %= 3600;
                el.textContent = (d ? d + 'd ' : '') + pad(h) + ':' + pad(Math.floor(s / 60)) + ':' + pad(s % 60);
                setTimeout(tick, 1000);
            }
            tick();
        })();
        // eye button: show / hide the password
        function toggleLoginPassword(btn) {
            const input = document.getElementById('loginPassword');
            const icon = btn.querySelector('i');

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }
    </script>

</body>

</html>
