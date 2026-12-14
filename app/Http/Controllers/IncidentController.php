<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;

class IncidentController extends Controller
{
    public function index(Request $request)
    {
        $incidents=DB::table('incidents')->when($request->search,fn($q,$s)=>$q->where(function($q)use($s){$q->where('reference','like',"%{$s}%")->orWhere('description','like',"%{$s}%")->orWhere('location','like',"%{$s}%");}))->when($request->status,fn($q,$s)=>$q->where('status',$s))->orderByDesc('occurred_at')->paginate(15)->withQueryString();
        return view('incidents.index',compact('incidents'));
    }

    public function create(){return view('incidents.create');}

    public function store(Request $request)
    {
        $data=$request->validate(['category'=>'required|string','description'=>'required|string','occurred_at'=>'required|date','location'=>'required|string|max:200','severity'=>'required|in:Low,Medium,High,Critical','confidentiality'=>'required|in:Internal,Restricted,Confidential','assignee_id'=>'nullable|exists:users,id','deadline'=>'nullable|date']);
        $id=DB::table('incidents')->insertGetId(array_merge($data,['reference'=>'INC-'.now()->format('Ymd').'-'.str_pad((string)(DB::table('incidents')->count()+1),4,'0',STR_PAD_LEFT),'reporter_id'=>$request->user()->id,'status'=>'Submitted','created_at'=>now(),'updated_at'=>now()]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'incident.submitted','record_type'=>'incident','record_id'=>$id,'summary'=>'Incident submitted','ip_address'=>$request->ip()]);
        return redirect()->route('incidents.index')->with('success','Incident submitted.');
    }

    public function show(string $id)
    {
        $incident=DB::table('incidents')->where('id',$id)->first();
        abort_if(!$incident,404);
        $updates=DB::table('investigation_updates')->where('incident_id',$id)->orderByDesc('created_at')->get();
        $assignees=DB::table('users')->where('is_active',true)->orderBy('name')->get();
        return view('incidents.show',compact('incident','updates','assignees'));
    }

    public function edit(Request $request,string $id){abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);$incident=DB::table('incidents')->where('id',$id)->first();abort_if(!$incident,404);$assignees=DB::table('users')->where('is_active',true)->get();return view('incidents.edit',compact('incident','assignees'));}

    public function update(Request $request,string $id)
    {
        abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        $data=$request->validate(['category'=>'required|string','description'=>'required|string','occurred_at'=>'required|date','location'=>'required|string|max:200','severity'=>'required|in:Low,Medium,High,Critical','confidentiality'=>'required|in:Internal,Restricted,Confidential','status'=>'required|string','assignee_id'=>'nullable|exists:users,id','deadline'=>'nullable|date','resolution'=>'nullable|string']);
        DB::table('incidents')->where('id',$id)->update(array_merge($data,['updated_at'=>now()]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'incident.updated','record_type'=>'incident','record_id'=>$id,'summary'=>'Incident investigation status updated','ip_address'=>$request->ip()]);
        return back()->with('success','Incident updated.');
    }

    public function updateProgress(Request $request,string $incident)
    {
        $data=$request->validate(['update'=>'required|string','progress_status'=>'nullable|string|max:100']);
        DB::table('investigation_updates')->insert(array_merge($data,['incident_id'=>$incident,'officer_id'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]));
        if($data['progress_status']??null) DB::table('incidents')->where('id',$incident)->update(['status'=>$data['progress_status'],'updated_at'=>now()]);
        return back()->with('success','Investigation update recorded.');
    }

    public function destroy(Request $request,string $id){abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);abort(403);}
}
