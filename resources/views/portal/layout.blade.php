<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Student / Staff Portal')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root{--navy:#10243e;--gold:#c9a24a}body{background:#f3f6fa}.topbar{height:72px;background:#fff;border-bottom:1px solid #dde4ec}.brand-mark{width:38px;height:38px;border-radius:50%;background:var(--gold);color:var(--navy);display:grid;place-items:center;font-weight:800}.table-card{background:#fff;border:1px solid #e3e8ef;border-radius:8px;overflow:hidden}
    </style>
</head>
<body>
<header class="topbar d-flex align-items-center justify-content-between px-3 px-lg-5">
    <div class="d-flex align-items-center gap-2">
        <div class="brand-mark">FUW</div>
        <div><strong>Student / Staff Portal</strong><div class="small text-secondary">Federal University Wukari</div></div>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="small fw-semibold">{{ auth()->user()->name }}</span>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-dark">Logout</button></form>
    </div>
</header>
<main class="container-fluid px-3 px-lg-5 py-4">
    @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
