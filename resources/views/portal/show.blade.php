@extends('portal.layout')
@section('title','Submission '.$record->reference)
@section('content')
<div class="d-flex justify-content-between mb-3"><h1 class="h4">{{ $record->reference }}</h1><a href="{{ route('portal.index') }}" class="btn btn-outline-dark btn-sm">Back</a></div><div class="table-card p-4"><span class="badge text-bg-secondary mb-3">{{ $record->status }}</span><dl class="row mb-0"><dt class="col-md-3">Type</dt><dd class="col-md-9">{{ $record->type }}</dd><dt class="col-md-3">Title</dt><dd class="col-md-9">{{ $record->title }}</dd><dt class="col-md-3">Category</dt><dd class="col-md-9">{{ $record->category }}</dd><dt class="col-md-3">Location</dt><dd class="col-md-9">{{ $record->location ?: '-' }}</dd><dt class="col-md-3">Description</dt><dd class="col-md-9">{{ $record->description }}</dd><dt class="col-md-3">Security response</dt><dd class="col-md-9">{{ $record->security_response ?: 'No response yet.' }}</dd></dl></div>
@endsection
