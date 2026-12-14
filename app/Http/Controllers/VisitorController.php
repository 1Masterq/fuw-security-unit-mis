<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AuditLog;

class VisitorController extends Controller
{
    public function index(Request $request)
    {
        $visitors = DB::table('visitors')
            ->when($request->search, fn ($q, $s) => $q->where(function ($q) use ($s) { $q->where('full_name', 'like', "%{$s}%") ->orWhere('reference', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"); }))
            ->when($request->status === 'on_campus', fn ($q) => $q->whereNull('departure_at'))
            ->orderByDesc('arrival_at')->paginate(15)->withQueryString();
        return view('visitors.index', compact('visitors'));
    }

    public function create() { return view('visitors.create'); }

    public function store(Request $request)
    {
        $data = $request->validate([
            'full_name' => 'required|string|max:150', 'visitor_category' => 'required|in:Student,Staff,Contractor,External Visitor', 'matric_or_staff_number' => 'nullable|string|max:80', 'phone' => 'nullable|string|max:30',
            'identification_type' => 'required|string|max:80', 'identification_reference' => 'required|string|max:100',
            'purpose' => 'required|string|max:200', 'host_name' => 'nullable|string|max:150',
            'host_department' => 'nullable|string|max:150', 'entry_gate' => 'required|string|max:100',
            'verification_status' => 'required|in:Verified,Pending,Rejected', 'notes' => 'nullable|string',
        ]);
        $id = DB::table('visitors')->insertGetId(array_merge($data, [
            'reference' => 'VIS-' . now()->format('Ymd') . '-' . str_pad((string) (DB::table('visitors')->count()+1), 4, '0', STR_PAD_LEFT),
            'registered_by' => $request->user()->id, 'arrival_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]));
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'visitor.registered','record_type'=>'visitor','record_id'=>$id,'summary'=>'Visitor registered','ip_address'=>$request->ip()]);
        return redirect()->route('visitors.index')->with('success', 'Visitor registered successfully.');
    }

    public function show(string $id) {$visitor=DB::table('visitors')->where('id',$id)->first();abort_if(!$visitor,404);return view('visitors.show',compact('visitor'));}

    public function edit(string $id) {$visitor=DB::table('visitors')->where('id',$id)->first();abort_if(!$visitor,404);return view('visitors.edit',compact('visitor'));}

    public function update(Request $request, string $id)
    {
        $data = $request->validate(['full_name'=>'required|string|max:150','visitor_category'=>'required|in:Student,Staff,Contractor,External Visitor','matric_or_staff_number'=>'nullable|string|max:80','phone'=>'nullable|string|max:30','identification_type'=>'required|string|max:80','identification_reference'=>'required|string|max:100','purpose'=>'required|string|max:200','host_name'=>'nullable|string|max:150','host_department'=>'nullable|string|max:150','entry_gate'=>'required|string|max:100','verification_status'=>'required|in:Verified,Pending,Rejected','notes'=>'nullable|string']);
        DB::table('visitors')->where('id',$id)->update([...$data,'updated_at'=>now()]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'visitor.updated','record_type'=>'visitor','record_id'=>$id,'summary'=>'Visitor record updated','ip_address'=>$request->ip()]);
        return redirect()->route('visitors.index')->with('success','Visitor record updated.');
    }

    public function checkout(Request $request, string $visitor)
    {
        DB::table('visitors')->where('id',$visitor)->whereNull('departure_at')->update(['departure_at'=>now(),'exit_gate'=>$request->input('exit_gate','Main Gate'),'checked_out_by'=>$request->user()->id,'updated_at'=>now()]);
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'visitor.checkout','record_type'=>'visitor','record_id'=>$visitor,'summary'=>'Visitor checked out','ip_address'=>$request->ip()]);
        return back()->with('success','Visitor checkout recorded.');
    }

    public function destroy(string $id) { abort(403); }
}
