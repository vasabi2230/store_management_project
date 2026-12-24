{{-- <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Store Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f3f4f6; }
        .auth-card { max-width: 480px; width: 100%; border-radius: 1rem; }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center min-vh-100 p-3">

<div class="card auth-card border-0 shadow-sm p-4">
    <div class="text-center mb-4">
        <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary text-white mb-2"
             style="width: 52px; height: 52px; font-size: 1.4rem;">
            <i class="fa-solid fa-user-plus"></i>
        </div>
        <h4 class="fw-bold mb-0">Create an account</h4>
        <span class="text-muted small">The admin switches your account on after you register</span>
    </div>

    <form method="POST" action="{{ route('register.submit') }}">
        @csrf

        <div class="mb-3">
            <label class="form-label fw-semibold">Name <span class="text-muted fw-normal">(this is your username to log in)</span></label>
            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
                   value="{{ old('name') }}" autocomplete="username" required autofocus>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Email</label>
            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror"
                   value="{{ old('email') }}" required>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Phone <span class="text-muted fw-normal">(optional)</span></label>
            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror"
                   value="{{ old('phone') }}">
            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Password</label>
                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                       autocomplete="new-password" minlength="8" required>
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Confirm password</label>
                <input type="password" name="password_confirmation" class="form-control"
                       autocomplete="new-password" minlength="8" required>
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100">
            <i class="fa-solid fa-user-plus me-1"></i> Register
        </button>
    </form>

    <div class="text-center mt-3 small">
        Already have an account? <a href="{{ route('login') }}" class="text-decoration-none">Log in</a>
    </div>
</div>

</body>
</html> --}}
