<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->hasRole('System Administrator')) {
            return redirect()->route('admin.index');
        }
        if ($request->user()->hasAnyRole(['Student', 'Staff'])) {
            return redirect()->route('portal.index');
        }

        $today = now()->toDateString();
        $stats = [
            'personnel' => DB::table('personnel')->whereNull('deleted_at')->count(),
            'visitors_on_campus' => DB::table('visitors')->whereNull('departure_at')->count(),
            'visitors_today' => DB::table('visitors')->whereDate('arrival_at', $today)->count(),
            'vehicles_on_campus' => DB::table('vehicle_movements')->whereNull('exit_at')->count(),
            'entries_today' => DB::table('vehicle_movements')->whereDate('entry_at', $today)->count(),
            'exits_today' => DB::table('vehicle_movements')->whereDate('exit_at', $today)->count(),
            'open_incidents' => DB::table('incidents')->whereNotIn('status', ['Resolved', 'Closed'])->count(),
            'lost_available' => DB::table('lost_found_items')->where('status', 'Found / Available')->count(),
            'overdue_keys' => DB::table('key_transactions')->whereNull('returned_at')->where('due_at', '<', now())->count(),
            'pending_access' => DB::table('restricted_access_requests')->where('status', 'Pending')->count(),
            'offline_cameras' => DB::table('cameras')->where('status', '!=', 'Operational')->count(),
            'duties_today' => DB::table('duty_rosters')->whereDate('duty_date', $today)->count(),
            'active_patrols' => DB::table('patrols')->whereNotIn('status', ['Completed', 'Closed'])->count(),
            'available_keys' => DB::table('keys')->where('status', 'Available')->count(),
        ];

        $recentVisitors = DB::table('visitors')->orderByDesc('arrival_at')->limit(5)->get();
        $recentIncidents = DB::table('incidents')->orderByDesc('occurred_at')->limit(5)->get();
        $recentLostFound = DB::table('lost_found_items')->orderByDesc('found_at')->limit(5)->get();
        $recentActivity = DB::table('audit_logs')
            ->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as user_name')
            ->orderByDesc('audit_logs.created_at')
            ->limit(10)
            ->get();
        $activeVehicles = DB::table('vehicle_movements')
            ->leftJoin('vehicles', 'vehicles.id', '=', 'vehicle_movements.vehicle_id')
            ->whereNull('vehicle_movements.exit_at')
            ->select('vehicle_movements.*', 'vehicles.registration_number')
            ->orderByDesc('vehicle_movements.entry_at')
            ->limit(8)
            ->get();
        $notifications = $request->user()->notifications()->latest()->limit(8)->get();

        return view('dashboard', compact('stats', 'recentVisitors', 'recentIncidents', 'recentLostFound', 'recentActivity', 'activeVehicles', 'notifications'));
    }
}
