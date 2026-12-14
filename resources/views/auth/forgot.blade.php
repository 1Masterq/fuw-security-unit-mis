<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light min-vh-100 d-grid place-items-center p-3">
<main class="card border-0 shadow-sm" style="width:min(420px,100%)">
    <div class="card-body p-4">
        <h1 class="h5">Reset password</h1>
        <p class="text-secondary small">Enter your authorised account email.</p>

        @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if(session('reset_url'))
        <div class="alert alert-info small">
            <strong>Local development link:</strong>
            <a class="d-block text-break mt-1" href="{{ session('reset_url') }}">Open reset link</a>
        </div>
        @endif

        @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label class="form-label">Email address</label>
            <input type="email" name="email" class="form-control mb-3" required>
            <button class="btn btn-dark w-100">Send reset link</button>
        </form>
        <a href="{{ route('login') }}" class="btn btn-link w-100 mt-2">Back to sign in</a>
    </div>
</main>
</body>
</html>

