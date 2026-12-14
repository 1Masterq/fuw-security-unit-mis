<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PublicPortalController extends Controller
{
    public function index(Request $request)
    {
        $submissions=DB::table('public_portal_submissions')->where('user_id',$request->user()->id)->orderByDesc('created_at')->paginate(15);
        $availableFound=DB::table('lost_found_items')->where('status','Found / Available')->orderByDesc('found_at')->limit(20)->get(['reference','item_name','category','location_found','found_at','status']);
        return view('portal.index',compact('submissions','availableFound'));
    }

    public function store(Request $request)
    {
        $data=$request->validate([
            'type'=>'required|in:Complaint,Lost Item Report,Found Item Report',
            'title'=>'required|string|max:150',
            'category'=>'required|string|max:100',
            'description'=>'required|string|max:5000',
            'location'=>'nullable|string|max:200',
            'occurred_at'=>'nullable|date',
            'phone'=>'nullable|string|max:30',
            'identifier'=>'nullable|string|max:80',
        ]);

        $submission=DB::transaction(function()use($request,$data){
            $count=DB::table('public_portal_submissions')->count();
            $reference='PUB-'.now()->format('Ymd').'-'.str_pad((string)($count+1),4,'0',STR_PAD_LEFT);
            $id=DB::table('public_portal_submissions')->insertGetId(array_merge($data,[
                'reference'=>$reference,
                'user_id'=>$request->user()->id,
                'status'=>'Submitted',
                'created_at'=>now(),
                'updated_at'=>now(),
            ]));
            AuditLog::create(['user_id'=>$request->user()->id,'action'=>'portal.submission','record_type'=>'public_portal_submission','record_id'=>$id,'summary'=>$data['type'].' submitted','ip_address'=>$request->ip()]);
            return ['id'=>$id,'reference'=>$reference];
        });

        return redirect()->route('portal.index')->with('success','Submission '.$submission['reference'].' recorded successfully.');
    }

    public function adminIndex(Request $request)
    {
        abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        $submissions=DB::table('public_portal_submissions')->leftJoin('users','users.id','=','public_portal_submissions.user_id')->select('public_portal_submissions.*','users.name as submitter_name','users.email as submitter_email')->orderByDesc('public_portal_submissions.created_at')->paginate(20);
        return view('portal.admin',compact('submissions'));
    }

    public function review(Request $request,string $submission)
    {
        abort_unless($request->user()->hasAnyRole(['Chief Security Officer','Supervisor']),403);
        $data=$request->validate(['status'=>'required|in:Submitted,Under Review,Resolved,Closed','security_response'=>'nullable|string|max:5000']);
        DB::table('public_portal_submissions')->where('id',$submission)->update(array_merge($data,['reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'portal.submission.reviewed','record_type'=>'public_portal_submission','record_id'=>$submission,'summary'=>'Submission status changed to '.$data['status'],'ip_address'=>$request->ip()]);
        return back()->with('success','Submission status updated.');
    }

    public function show(Request $request,string $submission)
    {
        $record=DB::table('public_portal_submissions')->where('id',$submission)->where('user_id',$request->user()->id)->first();
        abort_if(!$record,404);
        return view('portal.show',compact('record'));
    }
}
