<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;

class VehicleController extends Controller
{
    public function index(Request $request)
    {
        $vehicles = DB::table('vehicles')->when($request->search, fn($q,$s)=>$q->where('registration_number','like',"%{$s}%"))->orderBy('registration_number')->paginate(15)->withQueryString();
        $activeMovements = DB::table('vehicle_movements')->leftJoin('vehicles','vehicles.id','=','vehicle_movements.vehicle_id')->whereNull('exit_at')->select('vehicle_movements.*','vehicles.registration_number')->orderByDesc('entry_at')->get();
        return view('vehicles.index', compact('vehicles','activeMovements'));
    }

    public function create() { return view('vehicles.create'); }

    public function store(Request $request)
    {
        $data=$request->validate(['registration_number'=>'required|string|max:30|unique:vehicles,registration_number','vehicle_type'=>'required|string|max:50','make'=>'nullable|string|max:80','model'=>'nullable|string|max:80','colour'=>'nullable|string|max:50','ownership_class'=>'required|string|max:50','classification'=>'required|string|max:50','security_status'=>'required|string|max:50','notes'=>'nullable|string']);
        $data['registration_number']=strtoupper(trim($data['registration_number']));
        $data['created_at']=$data['updated_at']=now();
        DB::table('vehicles')->insert($data);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'vehicle.registered','record_type'=>'vehicle','summary'=>'Vehicle registered','ip_address'=>$request->ip()]);
        return redirect()->route('vehicles.index')->with('success','Vehicle registered.');
    }

    public function show(string $id)
    {
        $vehicle=DB::table('vehicles')->where('id',$id)->first();
        abort_if(!$vehicle,404);
        $movements=DB::table('vehicle_movements')->where('vehicle_id',$id)->orderByDesc('entry_at')->get();
        return view('vehicles.show', compact('vehicle','movements'));
    }

    public function edit(string $id) {$vehicle=DB::table('vehicles')->where('id',$id)->first();abort_if(!$vehicle,404);return view('vehicles.edit',compact('vehicle'));}

    public function update(Request $request,string $id)
    {
        $data=$request->validate(['registration_number'=>'required|string|max:30|unique:vehicles,registration_number,'.$id,'vehicle_type'=>'required|string|max:50','make'=>'nullable|string|max:80','model'=>'nullable|string|max:80','colour'=>'nullable|string|max:50','ownership_class'=>'required|string|max:50','classification'=>'required|string|max:50','security_status'=>'required|string|max:50','notes'=>'nullable|string']);
        $data['updated_at']=now();
        DB::table('vehicles')->where('id',$id)->update($data);
        return back()->with('success','Vehicle updated.');
    }

    public function entry(Request $request,string $vehicle)
    {
        $data=$request->validate(['entry_driver_name'=>'required|string|max:150','entry_driver_phone'=>'nullable|string|max:30','purpose'=>'required|string|max:200','destination'=>'nullable|string|max:200','entry_gate'=>'required|string|max:100','verification_status'=>'required|in:Verified,Pending,Rejected','exception_notes'=>'nullable|string']);
        try {
            DB::transaction(function() use ($request,$vehicle,$data) {
                $active=DB::table('vehicle_movements')->where('vehicle_id',$vehicle)->whereNull('exit_at')->lockForUpdate()->exists();
                if ($active) throw new \RuntimeException('An active movement already exists for this vehicle.');
                $id=DB::table('vehicle_movements')->insertGetId(array_merge($data,[
                    'vehicle_id'=>$vehicle,'reference'=>'VM-'.now()->format('YmdHis').'-'.str_pad((string)(DB::table('vehicle_movements')->count()+1),4,'0',STR_PAD_LEFT),
                    'entry_at'=>now(),'entry_gatekeeper_id'=>$request->user()->id,'has_exception'=>$data['verification_status']!=='Verified','created_at'=>now(),'updated_at'=>now()
                ]));
                AuditLog::create(['user_id'=>$request->user()->id,'action'=>'vehicle.entry','record_type'=>'vehicle_movement','record_id'=>$id,'summary'=>'Vehicle entry recorded','ip_address'=>$request->ip()]);
            });
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['vehicle' => $exception->getMessage()])->withInput();
        }
        return redirect()->route('vehicles.index')->with('success','Vehicle entry recorded and visible on the dashboard.');
    }

    public function exit(Request $request,string $movement)
    {
        $data=$request->validate(['exit_gate'=>'required|string|max:100','current_driver_name'=>'required|string|max:150','verification_status'=>'required|in:Verified,Pending,Rejected','notes'=>'nullable|string']);
        DB::transaction(function() use ($request,$movement,$data) {
            $record=DB::table('vehicle_movements')->where('id',$movement)->whereNull('exit_at')->lockForUpdate()->first();
            if (!$record) throw new \Exception('This vehicle movement is already closed.');
            DB::table('vehicle_movements')->where('id',$movement)->update(['exit_at'=>now(),'exit_gate'=>$data['exit_gate'],'exit_gatekeeper_id'=>$request->user()->id,'current_driver_name'=>$data['current_driver_name'],'verification_status'=>$data['verification_status'],'has_exception'=>($data['verification_status']!=='Verified'||strcasecmp($record->entry_driver_name,$data['current_driver_name'])!==0),'exception_notes'=>$data['notes']??null,'updated_at'=>now()]);
            AuditLog::create(['user_id'=>$request->user()->id,'action'=>'vehicle.exit','record_type'=>'vehicle_movement','record_id'=>$movement,'summary'=>'Vehicle exit recorded','ip_address'=>$request->ip()]);
        });
        return back()->with('success','Vehicle exit recorded.');
    }

    public function handover(Request $request,string $movement)
    {
        $data=$request->validate(['new_driver'=>'required|string|max:150','reason'=>'required|string|max:200','verification_status'=>'required|in:Verified,Pending,Rejected','authorisation_status'=>'required|in:Approved,Pending,Rejected','notes'=>'nullable|string']);
        $record=DB::table('vehicle_movements')->where('id',$movement)->first();
        abort_if(!$record,404);
        DB::table('driver_handovers')->insert(array_merge($data,['vehicle_movement_id'=>$movement,'original_driver'=>$record->entry_driver_name,'handover_at'=>now(),'recorded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'vehicle.handover','record_type'=>'vehicle_movement','record_id'=>$movement,'summary'=>'Driver handover recorded','ip_address'=>$request->ip()]);
        return back()->with('success','Driver handover recorded.');
    }

    public function destroy(string $id) { abort(403); }
}
