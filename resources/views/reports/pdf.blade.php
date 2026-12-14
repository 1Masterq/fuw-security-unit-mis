<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px}h1{font-size:16px}table{width:100%;border-collapse:collapse}th,td{border:1px solid #bbb;padding:5px;text-align:left}th{background:#e9eef5}
</style>
</head>
<body>
<h1>Federal University Wukari - Security Unit Report</h1>
<p>Category: {{ str($category)->headline() }} | Generated: {{ now()->format('Y-m-d H:i:s') }}</p>
<table>
<thead><tr>
@if($rows->isNotEmpty())
@foreach(array_keys((array) $rows->first()) as $key)
<th>{{ str($key)->headline() }}</th>
@endforeach
@else
<th>No data</th>
@endif
</tr></thead>
<tbody>
@if($rows->isEmpty())
<tr><td>No records found.</td></tr>
@else
@foreach($rows as $row)
<tr>
@foreach((array) $row as $value)
<td>{{ is_null($value) ? '' : $value }}</td>
@endforeach
</tr>
@endforeach
@endif
</tbody>
</table>
</body>
</html>
