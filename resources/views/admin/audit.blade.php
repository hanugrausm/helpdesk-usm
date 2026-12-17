@extends('layouts.app')
@section('title','Audit trail')
@section('content')
<div class="heading"><div><h1>Audit trail</h1><p>Riwayat perubahan operasional · 5.000 peristiwa terbaru</p></div><form class="row"><input name="q" value="{{ $q }}" placeholder="Aktor, aktivitas, target"><button class="btn">Cari</button></form></div>
<section class="card flush"><div class="table-scroll"><table><thead><tr><th>Waktu</th><th>Aktor</th><th>Aktivitas</th><th>Target</th><th>Perubahan</th></tr></thead><tbody>
@forelse($events as $e)<tr><td>{{ $e->created_at }}</td><td>{{ $e->actor }}<small>{{ $e->actor_role }}</small></td><td>{{ $e->action }}</td><td>{{ $e->target ?? '—' }}</td><td>@foreach(json_decode($e->changes??'{}',true)??[] as $field=>$value)<small>{{ $field }}: {{ is_array($value)?json_encode($value,JSON_UNESCAPED_UNICODE):'diubah' }}</small>@endforeach</td></tr>
@empty<tr><td colspan="5">Belum ada peristiwa audit.</td></tr>@endforelse
</tbody></table></div>@include('partials.pager',['pages'=>$events])</section>
<p class="academic-note">Tidak menyimpan isi tiket, kata sandi, token, atau kunci autentikasi. Riwayat ini terpisah dari backup dan tidak ikut dikembalikan ke masa lalu saat restore.</p>
@endsection
