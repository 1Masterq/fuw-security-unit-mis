<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Response;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\AuditLog;

class ReportController extends Controller
{
    protected function query(Request $request)
    {
        $category=$request->input('category','visitors');
        $start=$request->input('start_date');
        $end=$request->input('end_date');
        $status=$request->input('status');

        return match($category){
            'vehicles'=>DB::table('vehicle_movements')->leftJoin('vehicles','vehicles.id','=','vehicle_movements.vehicle_id')->select('vehicle_movements.*','vehicles.registration_number')->when($start,fn($q,$v)=>$q->whereDate('entry_at','>=',$v))->when($end,fn($q,$v)=>$q->whereDate('entry_at','<=',$v))->orderByDesc('entry_at')->get(),
            'incidents'=>DB::table('incidents')->when($start,fn($q,$v)=>$q->whereDate('occurred_at','>=',$v))->when($end,fn($q,$v)=>$q->whereDate('occurred_at','<=',$v))->when($status,fn($q,$v)=>$q->where('status',$v))->orderByDesc('occurred_at')->get(),
            'lost_found'=>DB::table('lost_found_items')->when($start,fn($q,$v)=>$q->whereDate('found_at','>=',$v))->when($end,fn($q,$v)=>$q->whereDate('found_at','<=',$v))->when($status,fn($q,$v)=>$q->where('status',$v))->orderByDesc('found_at')->get(),
            'personnel'=>DB::table('personnel')->orderBy('name')->get(),
            'audit'=>DB::table('audit_logs')->when($start,fn($q,$v)=>$q->whereDate('created_at','>=',$v))->when($end,fn($q,$v)=>$q->whereDate('created_at','<=',$v))->orderByDesc('created_at')->get(),
            default=>DB::table('visitors')->when($start,fn($q,$v)=>$q->whereDate('arrival_at','>=',$v))->when($end,fn($q,$v)=>$q->whereDate('arrival_at','<=',$v))->when($status,fn($q,$v)=>$q->where('verification_status',$v))->orderByDesc('arrival_at')->get(),
        };
    }

    public function index(Request $request)
    {
        $reports=$this->query($request);
        return view('reports.index',['rows'=>$reports,'category'=>$request->input('category','visitors')]);
    }

    public function csv(Request $request)
    {
        $rows=$this->query($request);
        $filename='security-report-'.now()->format('Ymd-His').'.csv';
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'report.export','summary'=>'CSV report exported','ip_address'=>$request->ip()]);
        $callback=function()use($rows){$output=fopen('php://output','w');if($rows->isNotEmpty())fputcsv($output,array_keys((array)$rows->first()));foreach($rows as$row)fputcsv($output,(array)$row);fclose($output);};
        return Response::streamDownload($callback,$filename,['Content-Type'=>'text/csv']);
    }

    public function pdf(Request $request)
    {
        $rows=$this->query($request);
        $category=$request->input('category','visitors');
        AuditLog::create(['user_id'=>$request->user()->id,'action'=>'report.export','summary'=>'PDF report exported','ip_address'=>$request->ip()]);
        return Pdf::loadView('reports.pdf',compact('rows','category'))->download('security-report-'.now()->format('Ymd-His').'.pdf');
    }
}
