@extends('layouts.app')
@section('title',$title)
@section('content')
<h1 class="h4 mb-3">{{ $title }}</h1>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="table-card">
            @if($module === 'duty')
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Personnel</th><th>From</th><th>To</th><th>Shift Start</th><th>Shift End</th><th>Post</th><th>Status</th></tr></thead>
                    <tbody>
                    @forelse($rows as $row)
                    <tr><td>{{ $row->name ?? '-' }}</td><td>{{ $row->duty_date }}</td><td>{{ $row->duty_end_date ?: $row->duty_date }}</td><td>{{ $row->shift_start }}</td><td>{{ $row->shift_end }}</td><td>{{ $row->post ?: '-' }}</td><td><span class="badge {{ $row->status==='Off Duty'?'text-bg-warning':'text-bg-secondary' }}">{{ $row->status }}</span></td></tr>
                    @empty
                    <tr><td colspan="7" class="text-center py-5 text-secondary">No records yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @else
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    @if($rows->isNotEmpty())
                    @php($firstRow=(array)$rows->first())
                    <thead><tr>@foreach(array_keys($firstRow) as $key)<th>{{ str($key)->headline() }}</th>@endforeach</tr></thead>
                    @endif
                    <tbody>
                    @forelse($rows as $row)
                    <tr>@foreach((array)$row as $value)<td>{{ is_null($value) ? '-' : Str::limit((string)$value,60) }}</td>@endforeach</tr>
                    @empty
                    <tr><td colspan="20" class="text-center py-5 text-secondary">No records yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @endif
            <div class="p-3">{{ $rows->links() }}</div>
        </div>
    </div>

    @if($module === 'duty')
    <div class="col-12"><div class="table-card"><div class="p-3 border-bottom fw-semibold">Personnel Off Duty</div><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Personnel</th><th>Off From</th><th>Off To</th><th>Reason</th></tr></thead><tbody>@forelse($offDuty as $period)<tr><td>{{ $period->name }}</td><td>{{ $period->start_date }}</td><td>{{ $period->end_date }}</td><td>{{ $period->reason ?: '-' }}</td></tr>@empty<tr><td colspan="4" class="text-center py-4 text-secondary">No off-duty periods recorded.</td></tr>@endforelse</tbody></table></div><div class="p-3">{{ $offDuty->links('pagination::bootstrap-5',['off_duty_page'=>'off_duty_page']) }}</div></div></div>
    @endif

    @if(!(in_array($module,['duty','patrols']) && auth()->user()->hasRole('Guard')))
    <div class="col-lg-4">
        <div class="table-card p-4">
            <h2 class="h6 mb-3">Add record</h2>
            <form method="POST" action="{{ route('operations.store',$module) }}">
                @csrf
                @if($module==='personnel')
                <input name="staff_number" class="form-control mb-2" placeholder="Staff identifier" required>
                <input name="name" class="form-control mb-2" placeholder="Full name" required>
                <input name="phone" class="form-control mb-2" placeholder="Phone">
                <input name="email" type="email" class="form-control mb-2" placeholder="Email">
                <input name="position" class="form-control mb-2" placeholder="Position" required>
                @elseif($module==='cameras')
                <input name="camera_identifier" class="form-control mb-2" placeholder="Camera identifier" required>
                <input name="location" class="form-control mb-2" placeholder="Location" required>
                <input name="coverage_area" class="form-control mb-2" placeholder="Coverage area">
                <input name="gate_or_building" class="form-control mb-2" placeholder="Gate or building">
                <select name="status" class="form-select mb-2"><option>Operational</option><option>Maintenance</option><option>Offline</option></select>
                @elseif($module==='duty')
                <label class="form-label small">Personnel</label>
                <select name="personnel_id" class="form-select mb-2" required><option value="">Select personnel</option>@foreach($personnel as $person)<option value="{{ $person->id }}">{{ $person->name }} — {{ $person->staff_number }} ({{ $person->position }})</option>@endforeach</select>
                <label class="form-label small">Duty start date</label><input name="duty_date" type="date" class="form-control mb-2" required>
                <label class="form-label small">Duty end date</label><input name="duty_end_date" type="date" class="form-control mb-2" required>
                <label class="form-label small">Shift start</label><input name="shift_start" type="time" class="form-control mb-2" required>
                <label class="form-label small">Shift end</label><input name="shift_end" type="time" class="form-control mb-2" required>
                <label class="form-label small">Post</label><input name="post" class="form-control mb-2" placeholder="Post">
                @elseif($module==='off-duty')
                @elseif($module==='patrols')
                <input name="area" class="form-control mb-2" placeholder="Patrol area" required>
                <textarea name="observations" class="form-control mb-2" rows="3" placeholder="Initial observations"></textarea>
                @elseif($module==='keys')
                <input name="key_identifier" class="form-control mb-2" placeholder="Key identifier" required>
                <input name="description" class="form-control mb-2" placeholder="Key description" required>
                <input name="room_or_building" class="form-control mb-2" placeholder="Room or building">
                <select name="restricted_classification" class="form-select mb-2"><option>Standard</option><option>Restricted</option><option>Highly Restricted</option></select>
                @elseif($module==='access')
                <input name="area" class="form-control mb-2" placeholder="Restricted area" required>
                <textarea name="reason" class="form-control mb-2" rows="2" placeholder="Reason" required></textarea>
                <input name="requested_start" type="datetime-local" class="form-control mb-2" required>
                <input name="requested_end" type="datetime-local" class="form-control mb-2" required>
                @endif
                @if($module === 'duty')
                <button class="btn btn-dark w-100" style="background:#10243e">Assign duty period</button>
                @else
                <button class="btn btn-dark w-100" style="background:#10243e">Save record</button>
                @endif
            </form>
        </div>
        @if($module === 'duty')
        <div class="table-card p-4 mt-3">
            <h2 class="h6 mb-3">Add Off Duty Period</h2>
            <form method="POST" action="{{ route('operations.store','off-duty') }}">
                @csrf
                <label class="form-label small">Personnel</label>
                <select name="personnel_id" class="form-select mb-2" required><option value="">Select personnel</option>@foreach($personnel as $person)<option value="{{ $person->id }}">{{ $person->name }} — {{ $person->staff_number }}</option>@endforeach</select>
                <label class="form-label small">Off from</label><input name="start_date" type="date" class="form-control mb-2" required>
                <label class="form-label small">Off to</label><input name="end_date" type="date" class="form-control mb-2" required>
                <label class="form-label small">Reason</label><input name="reason" class="form-control mb-2" placeholder="Reason">
                <button class="btn btn-outline-dark w-100">Mark as off duty</button>
            </form>
        </div>
        @endif
    </div>
    @endif
</div>
@endsection
