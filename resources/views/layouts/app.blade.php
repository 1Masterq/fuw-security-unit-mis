<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'FUW Security MIS')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root{--navy:#10243e;--gold:#c9a24a;--slate:#607087}
        body{background:#f3f6fa;color:#1d2a39;font-family:"Segoe UI",sans-serif}
        .sidebar{position:fixed;inset:0 auto 0 0;width:248px;background:var(--navy);color:#fff;z-index:1030}
        .sidebar a{color:#dbe5f0;text-decoration:none;border-radius:6px;margin:2px 12px;padding:9px 11px;display:block}
        .sidebar a:hover,.sidebar a.active{background:#1d3c62;color:#fff}
        .brand{height:72px;border-bottom:1px solid rgba(255,255,255,.12)}
        .brand-mark{width:38px;height:38px;background:var(--gold);color:var(--navy);display:grid;place-items:center;border-radius:50%;font-weight:800}
        .main{margin-left:248px;min-height:100vh}
        .topbar{height:72px;background:#fff;border-bottom:1px solid #dde4ec}
        .content{padding:24px}
        .stat-card{background:#fff;border:1px solid #e3e8ef;border-left:4px solid var(--navy);border-radius:8px;padding:16px;height:100%}
        .stat-card.accent{border-left-color:var(--gold)}
        .stat-value{font-size:28px;font-weight:750;color:var(--navy)}
        .table-card{background:#fff;border:1px solid #e3e8ef;border-radius:8px;overflow:hidden}
        .table th{background:#f8fafc;color:#526174;font-size:.78rem;text-transform:uppercase}
        .status-dot{display:inline-block;width:8px;height:8px;border-radius:50%;background:#198754;margin-right:6px}
        @media(max-width:991px){.sidebar{transform:translateX(-100%);transition:.2s}.sidebar.show{transform:none}.main{margin-left:0}.content{padding:16px}}
    </style>
</head>
<body>
<div class="sidebar" id="sidebar">
    <div class="brand d-flex align-items-center px-3 gap-2"><div class="brand-mark">FUW</div><div><strong>Security Unit</strong><div class="small text-light opacity-75">MIS</div></div></div>
    <nav class="py-3">
        <a href="{{ route('dashboard') }}"><i class="bi bi-grid me-2"></i>Dashboard</a>
        @if(auth()->user()->hasRole('System Administrator'))
        <a href="{{ route('admin.index') }}"><i class="bi bi-shield-lock me-2"></i>Administration</a>
        <a href="{{ route('admin.incidents') }}"><i class="bi bi-exclamation-triangle me-2"></i>Incident Overview</a>
        @elseif(auth()->user()->hasRole('Gatekeeper'))
        <a href="{{ route('visitors.index') }}"><i class="bi bi-person-badge me-2"></i>Visitors</a>
        <a href="{{ route('vehicles.index') }}"><i class="bi bi-truck-front me-2"></i>Vehicles</a>
        @elseif(auth()->user()->hasRole('Guard'))
        <a href="{{ route('incidents.index') }}"><i class="bi bi-exclamation-triangle me-2"></i>Incidents</a>
        <a href="{{ route('duty.index') }}"><i class="bi bi-calendar-week me-2"></i>My Duty</a>
        <a href="{{ route('patrols.index') }}"><i class="bi bi-signpost me-2"></i>Patrols</a>
        <a href="{{ route('lost-found.index') }}"><i class="bi bi-box-seam me-2"></i>Lost & Found</a>
        @else
        <a href="{{ route('visitors.index') }}"><i class="bi bi-person-badge me-2"></i>Visitors</a>
        <a href="{{ route('vehicles.index') }}"><i class="bi bi-truck-front me-2"></i>Vehicles</a>
        <a href="{{ route('incidents.index') }}"><i class="bi bi-exclamation-triangle me-2"></i>Incidents</a>
        <a href="{{ route('lost-found.index') }}"><i class="bi bi-box-seam me-2"></i>Lost & Found</a>
        <a href="{{ route('personnel.index') }}"><i class="bi bi-people me-2"></i>Personnel</a>
        <a href="{{ route('duty.index') }}"><i class="bi bi-calendar-week me-2"></i>Duty & Attendance</a>
        <a href="{{ route('patrols.index') }}"><i class="bi bi-signpost me-2"></i>Patrols</a>
        <a href="{{ route('keys.index') }}"><i class="bi bi-key me-2"></i>Key Management</a>
        <a href="{{ route('access.index') }}"><i class="bi bi-door-closed me-2"></i>Restricted Access</a>
        @if(auth()->user()->hasRole('Chief Security Officer'))
        <a href="{{ route('cctv.index') }}"><i class="bi bi-camera-video me-2"></i>CCTV Register</a>
        @endif
        <a href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph me-2"></i>Reports</a>
        @if(auth()->user()->hasAnyRole(['Chief Security Officer','Supervisor']))
        <a href="{{ route('portal.admin.index') }}"><i class="bi bi-chat-left-text me-2"></i>Public Submissions</a>
        @endif
        @endif
    </nav>
</div>
<div class="main">
    <header class="topbar d-flex align-items-center justify-content-between px-3 px-lg-4">
        <button class="btn d-lg-none" onclick="document.getElementById('sidebar').classList.toggle('show')"><i class="bi bi-list fs-4"></i></button>
        <div class="small text-secondary d-none d-sm-block">Federal University Wukari</div>
        <div class="d-flex align-items-center gap-3">
            <span class="small fw-semibold">{{ auth()->user()->name }} <span class="badge text-bg-secondary">{{ auth()->user()->getRoleNames()->first() }}</span></span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-sm btn-outline-dark"><i class="bi bi-box-arrow-right"></i></button></form>
        </div>
    </header>
    <main class="content">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @yield('content')
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
