<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Set New Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light min-vh-100 d-grid place-items-center p-3">
<main class="card border-0 shadow-sm" style="width:min(420px,100%)">
    <div class="card-body p-4">
        <h1 class="h5">Set a new password</h1>
        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="mb-3">
                <label class="form-label">Email address</label>
                <input type="email" name="email" value="{{ $email }}" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">New password</label>
                <input type="password" name="password" minlength="12" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Confirm new password</label>
                <input type="password" name="password_confirmation" minlength="12" class="form-control" required>
            </div>
            <button class="btn btn-dark w-100">Reset password</button>
        </form>
    </div>
</main>
</body>
</html>
