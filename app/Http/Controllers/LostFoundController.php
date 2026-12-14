<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\AuditLog;

class LostFoundController extends Controller
{
    public function index(Request $request)
    {
        $items=DB::table('lost_found_items')->when($request->search,fn($q,$s)=>$q->where(function($q)use($s){$q->where('reference','like',"%{$s}%")->orWhere('item_name','like',"%{$s}%") ;}))->when($request->status,fn($q,$s)=>$q->where('status',$s))->orderByDesc('found_at')->paginate(15)->withQueryString();
        return view('lost-found.index',compact('items'));
    }

    public function create(){return view('lost-found.create');}

    public function store(Request $request)
    {
        $data=$request->validate(['item_name'=>'required|string|max:150','category'=>'required|string|max:100','description'=>'required|string','location_found'=>'required|string|max:200','found_at'=>'required|date','storage_location'=>'required|string|max:200','photograph'=>'nullable|image|max:4096','notes'=>'nullable|string']);
        unset($data['photograph']);
        $photo=null;
        if ($request->hasFile('photograph')) {
            $photo=$request->file('photograph')->store('lost-found','local');
        }
        $id=DB::table('lost_found_items')->insertGetId(array_merge($data,['reference'=>'LF-'.now()->format('Ymd').'-'.str_pad((string)(DB::table('lost_found_items')->count()+1),4,'0',STR_PAD_LEFT),'received_by'=>$request->user()->id,'photograph_path'=>$photo,'status'=>'Found / Available','created_at'=>now(),'updated_at'=>now()]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'lost_found.registered','record_type'=>'lost_found_item','record_id'=>$id,'summary'=>'Lost and found item registered','ip_address'=>$request->ip()]);
        return redirect()->route('lost-found.index')->with('success','Lost and Found item registered.');
    }

    public function show(string $id)
    {
        $item=DB::table('lost_found_items')->where('id',$id)->first();
        abort_if(!$item,404);
        $claims=DB::table('lost_found_claims')->where('lost_found_item_id',$id)->orderByDesc('created_at')->get();
        return view('lost-found.show',compact('item','claims'));
    }

    public function edit(string $id){$item=DB::table('lost_found_items')->where('id',$id)->first();abort_if(!$item,404);return view('lost-found.edit',compact('item'));}

    public function update(Request $request,string $id)
    {
        $data=$request->validate(['item_name'=>'required|string|max:150','category'=>'required|string|max:100','description'=>'required|string','location_found'=>'required|string|max:200','found_at'=>'required|date','storage_location'=>'required|string|max:200','status'=>'required|string','notes'=>'nullable|string']);
        DB::table('lost_found_items')->where('id',$id)->update(array_merge($data,['updated_at'=>now()]));
        return back()->with('success','Lost and Found record updated.');
    }

    public function claim(Request $request,string $item)
    {
        $data=$request->validate(['claimant_name'=>'required|string|max:150','claimant_phone'=>'nullable|string|max:30','ownership_details'=>'required|string']);
        DB::transaction(function()use($item,$data,$request){
            $pending=DB::table('lost_found_claims')->where('lost_found_item_id',$item)->whereIn('verification_status',['Pending','Verified'])->lockForUpdate()->exists();
            if($pending) throw new \RuntimeException('A pending or verified claim already exists for this item.');
            DB::table('lost_found_claims')->insert(array_merge($data,['lost_found_item_id'=>$item,'verification_status'=>'Pending','created_at'=>now(),'updated_at'=>now()]));
            DB::table('lost_found_items')->where('id',$item)->update(['status'=>'Claim Pending Verification','updated_at'=>now()]);
        });
        return back()->with('success','Claim submitted for verification.');
    }

    public function status(Request $request,string $item)
    {
        abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        $data=$request->validate([
            'status'=>'required|in:Found / Available,Claim Pending Verification,Verified / Collected,Returned / Closed',
        ]);

        DB::transaction(function()use($item,$data,$request){
            $updated=DB::table('lost_found_items')->where('id',$item)->update([
                'status'=>$data['status'],
                'updated_at'=>now(),
            ]);
            if(!$updated) throw new \RuntimeException('Lost and Found item not found.');
            AuditLog::create([
                'user_id'=>$request->user()->id,
                'action'=>'lost_found.status_changed',
                'record_type'=>'lost_found_item',
                'record_id'=>$item,
                'summary'=>'Status changed to '.$data['status'],
                'ip_address'=>$request->ip(),
            ]);
        });

        return back()->with('success','Lost and Found status changed to '.$data['status']);
    }

    public function handover(Request $request,string $item)
    {
        abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        $data=$request->validate(['claim_id'=>'required|integer|exists:lost_found_claims,id','verification_status'=>'required|in:Verified,Rejected']);
        DB::transaction(function()use($item,$data,$request){
            $claim=DB::table('lost_found_claims')->where('id',$data['claim_id'])->where('lost_found_item_id',$item)->lockForUpdate()->first();
            if(!$claim||$claim->collected_at) throw new \RuntimeException('This claim cannot be handed over.');
            DB::table('lost_found_claims')->where('id',$data['claim_id'])->update(['verification_status'=>$data['verification_status'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'collected_at'=>$data['verification_status']==='Verified'?now():null,'updated_at'=>now()]);
            if($data['verification_status']==='Verified')DB::table('lost_found_items')->where('id',$item)->update(['status'=>'Verified / Collected','updated_at'=>now()]);
        });
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'lost_found.handover','record_type'=>'lost_found_item','record_id'=>$item,'summary'=>'Lost and found claim reviewed','ip_address'=>$request->ip()]);
        return back()->with('success','Claim review recorded.');
    }

    public function destroy(string $id){abort(403);}
}
