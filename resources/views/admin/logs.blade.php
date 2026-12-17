@extends('layouts.app')
@section('title','Log akses')
@section('content')
<div class="heading"><div><h1>Log akses</h1><p>Riwayat permintaan yang melewati middleware pencatatan.</p></div></div>
<section class="card flush">
    <div class="scroll"><table><thead><tr><th>Waktu (WIB)</th><th>Pengguna</th><th>Metode</th><th>Nama rute</th><th>Objek</th><th>HTTP</th></tr></thead>
    <tbody>@forelse($rows as $log)
    <tr><td>{{ $log->created_at }}</td><td>{{ $log->name ?? 'Tamu' }}<small>{{ $log->role }}</small></td><td>{{ $log->method }}</td><td>{{ $log->route }}</td><td>{{ $log->target ?: '—' }}</td><td>{{ $log->status }}</td></tr>
    @empty<tr><td colspan="6" class="empty">Belum ada aktivitas.</td></tr>@endforelse</tbody>
    </table></div>
    @include('partials.pager',['pages'=>$rows])
</section>
@endsection
