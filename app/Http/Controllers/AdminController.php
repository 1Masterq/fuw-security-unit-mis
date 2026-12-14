<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    public function index()
    {
        $users=User::with('roles')->orderBy('name')->paginate(20);
        $roles=Role::orderBy('name')->get();
        $stats=[
            'users'=>$users->total(),
            'active'=>User::where('is_active',true)->count(),
            'inactive'=>User::where('is_active',false)->count(),
            'incidents'=>DB::table('incidents')->where('confidentiality','!=','Confidential')->count(),
            'open_incidents'=>DB::table('incidents')->where('confidentiality','!=','Confidential')->whereNotIn('status',['Resolved','Closed'])->count(),
        ];
        $recentIncidents=DB::table('incidents')->where('confidentiality','!=','Confidential')->orderByDesc('occurred_at')->limit(5)->get(['reference','category','location','severity','status','occurred_at','created_at']);
        return view('admin.index',compact('users','roles','stats','recentIncidents'));
    }

    public function incidents(Request $request)
    {
        $incidents=DB::table('incidents')
            ->where('confidentiality','!=','Confidential')
            ->when($request->status,fn($q,$status)=>$q->where('status',$status))
            ->when($request->severity,fn($q,$severity)=>$q->where('severity',$severity))
            ->orderByDesc('occurred_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.incidents',compact('incidents'));
    }

    public function store(Request $request)
    {
        $data=$request->validate([
            'name'=>'required|string|max:150',
            'email'=>'required|email|unique:users,email',
            'password'=>'required|string|min:12',
            'role'=>'required|in:System Administrator,Chief Security Officer,Supervisor,Guard,Gatekeeper,Student,Staff',
        ]);
        $user=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>Hash::make($data['password']),'is_active'=>true,'email_verified_at'=>now()]);
        $user->syncRoles([$data['role']]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'account.created','record_type'=>'user','record_id'=>$user->id,'summary'=>'Created '.$data['role'].' account for '.$data['email'],'ip_address'=>$request->ip()]);
        return back()->with('success','Account provisioned successfully.');
    }

    public function updateRole(Request $request,User $user)
    {
        $data=$request->validate(['role'=>'required|in:System Administrator,Chief Security Officer,Supervisor,Guard,Gatekeeper,Student,Staff']);
        $user->syncRoles([$data['role']]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'role.changed','record_type'=>'user','record_id'=>$user->id,'summary'=>'Role changed to '.$data['role'],'ip_address'=>$request->ip()]);
        return back()->with('success','User role updated.');
    }

    public function toggle(Request $request,User $user)
    {
        $user->is_active=!$user->is_active;
        $user->save();
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'account.status.changed','record_type'=>'user','record_id'=>$user->id,'summary'=>'Account '.($user->is_active?'activated':'deactivated'),'ip_address'=>$request->ip()]);
        return back()->with('success','Account status updated.');
    }
}
