<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;

class OperationsController extends Controller
{
    public function personnel(Request $request)
    {
        $rows=DB::table('personnel')->orderBy('name')->paginate(15);
        return view('operations.module',['module'=>'personnel','title'=>'Personnel Management','rows'=>$rows]);
    }

    public function cameras(Request $request)
    {
        $rows=DB::table('cameras')->orderBy('camera_identifier')->paginate(15);
        return view('operations.module',['module'=>'cameras','title'=>'CCTV Camera Register','rows'=>$rows]);
    }

    public function duty(Request $request)
    {
        $rows=DB::table('duty_rosters')->leftJoin('personnel','personnel.id','=','duty_rosters.personnel_id')->select('duty_rosters.*','personnel.name')->orderByDesc('duty_date')->paginate(15);
        $personnel=DB::table('personnel')->whereNull('deleted_at')->orderBy('name')->get(['id','name','staff_number','position']);
        $offDuty=DB::table('off_duty_periods')->leftJoin('personnel','personnel.id','=','off_duty_periods.personnel_id')->select('off_duty_periods.*','personnel.name')->orderByDesc('start_date')->paginate(15,'*','off_duty_page');
        return view('operations.module',['module'=>'duty','title'=>'Duty Roster','rows'=>$rows,'personnel'=>$personnel,'offDuty'=>$offDuty]);
    }

    public function patrols(Request $request)
    {
        $rows=DB::table('patrols')->leftJoin('users','users.id','=','patrols.officer_id')->select('patrols.*','users.name as officer_name')->orderByDesc('created_at')->paginate(15);
        return view('operations.module',['module'=>'patrols','title'=>'Patrol Management','rows'=>$rows]);
    }

    public function keys(Request $request)
    {
        $rows=DB::table('keys')->orderBy('key_identifier')->paginate(15);
        return view('operations.module',['module'=>'keys','title'=>'Key Register','rows'=>$rows]);
    }

    public function access(Request $request)
    {
        $rows=DB::table('restricted_access_requests')->orderByDesc('created_at')->paginate(15);
        return view('operations.module',['module'=>'access','title'=>'Restricted Area Access','rows'=>$rows]);
    }

    public function store(Request $request,string $module)
    {
        if (in_array($module, ['duty', 'patrols'], true)) {
            abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        }

        $id=null;
        try {
            DB::transaction(function()use($request,$module,&$id){
            $now=now();
            if($module==='personnel'){
                $id=DB::table('personnel')->insertGetId(['staff_number'=>$request->input('staff_number'),'name'=>$request->input('name'),'phone'=>$request->input('phone'),'email'=>$request->input('email'),'department'=>$request->input('department','Security Unit'),'position'=>$request->input('position'),'employment_status'=>$request->input('employment_status','Active'),'notes'=>$request->input('notes'),'created_at'=>$now,'updated_at'=>$now]);
            }elseif($module==='cameras'){
                $id=DB::table('cameras')->insertGetId(['camera_identifier'=>$request->input('camera_identifier'),'location'=>$request->input('location'),'coverage_area'=>$request->input('coverage_area'),'gate_or_building'=>$request->input('gate_or_building'),'status'=>$request->input('status','Operational'),'maintenance_notes'=>$request->input('maintenance_notes'),'last_status_update'=>$now,'created_at'=>$now,'updated_at'=>$now]);
            }elseif($module==='duty'){
                $data=$request->validate([
                    'personnel_id'=>'required|integer|exists:personnel,id',
                    'duty_date'=>'required|date',
                    'duty_end_date'=>'required|date|after_or_equal:duty_date',
                    'shift_start'=>'required|date_format:H:i',
                    'shift_end'=>'required|date_format:H:i|after:shift_start',
                    'post'=>'nullable|string|max:150',
                ]);
                $offDuty=DB::table('off_duty_periods')->where('personnel_id',$data['personnel_id'])->where('start_date','<=',$data['duty_end_date'])->where('end_date','>=',$data['duty_date'])->exists();
                if($offDuty) throw new \RuntimeException('This person is marked off duty within the selected date range.');

                $periodConflict=DB::table('duty_rosters')->where('personnel_id',$data['personnel_id'])->where(function($query)use($data){$query->where(function($q)use($data){$q->whereRaw('COALESCE(duty_end_date,duty_date) >= ?',[$data['duty_date']])->where('duty_date','<=',$data['duty_end_date']);})->where('shift_start','<=',$data['shift_end'])->where('shift_end','>=',$data['shift_start']);})->exists();
                if($periodConflict) throw new \RuntimeException('This person already has a conflicting duty assignment in the selected date range.');

                $id=DB::table('duty_rosters')->insertGetId(['personnel_id'=>$data['personnel_id'],'duty_date'=>$data['duty_date'],'duty_end_date'=>$data['duty_end_date'],'shift_start'=>$data['shift_start'],'shift_end'=>$data['shift_end'],'post'=>$data['post']??null,'status'=>'Scheduled','created_at'=>$now,'updated_at'=>$now]);
            }elseif($module==='off-duty'){
                $data=$request->validate([
                    'personnel_id'=>'required|integer|exists:personnel,id',
                    'start_date'=>'required|date',
                    'end_date'=>'required|date|after_or_equal:start_date',
                    'reason'=>'nullable|string|max:200',
                ]);
                $conflict=DB::table('duty_rosters')->where('personnel_id',$data['personnel_id'])->where(function($query)use($data){$query->where('duty_date','<=',$data['end_date'])->whereRaw('COALESCE(duty_end_date,duty_date) >= ?',[$data['start_date']]);})->exists();
                if($conflict) throw new \RuntimeException('This person has duty assigned within the proposed off-duty period.');
                $id=DB::table('off_duty_periods')->insertGetId(['personnel_id'=>$data['personnel_id'],'start_date'=>$data['start_date'],'end_date'=>$data['end_date'],'reason'=>$data['reason']??null,'approved_by'=>$request->user()->id,'created_at'=>$now,'updated_at'=>$now]);
                DB::table('duty_rosters')->where('personnel_id',$data['personnel_id'])->where('duty_date','<=',$data['end_date'])->whereRaw('COALESCE(duty_end_date,duty_date) >= ?',[$data['start_date']])->update(['status'=>'Off Duty','updated_at'=>$now]);
            }elseif($module==='patrols'){
                $id=DB::table('patrols')->insertGetId(['officer_id'=>$request->user()->id,'area'=>$request->input('area'),'status'=>'Assigned','observations'=>$request->input('observations'),'created_at'=>$now,'updated_at'=>$now]);
            }elseif($module==='keys'){
                $id=DB::table('keys')->insertGetId(['key_identifier'=>$request->input('key_identifier'),'description'=>$request->input('description'),'room_or_building'=>$request->input('room_or_building'),'restricted_classification'=>$request->input('restricted_classification','Standard'),'status'=>'Available','created_at'=>$now,'updated_at'=>$now]);
            }elseif($module==='access'){
                $id=DB::table('restricted_access_requests')->insertGetId(['requester_id'=>$request->user()->id,'area'=>$request->input('area'),'reason'=>$request->input('reason'),'requested_start'=>$request->input('requested_start'),'requested_end'=>$request->input('requested_end'),'status'=>'Pending','notes'=>$request->input('notes'),'created_at'=>$now,'updated_at'=>$now]);
            }
        });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['schedule' => $exception->getMessage()])->withInput();
        }
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>$module.'.record.created','record_type'=>$module,'record_id'=>$id,'summary'=>'Operational record created','ip_address'=>$request->ip()]);
        return back()->with('success','Operational record saved.');
    }
}
