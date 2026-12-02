@extends('layouts.app')
@section('title','Monitoring Ujian')
@section('page-title','Monitoring Ujian')
@include('cbt.ui')
@section('content')
<div class="exam-page">
<h1>Monitoring {{ $quiz->title }}</h1>
<p class="exam-muted">Seluruh siswa target ujian. IP menunjukkan jaringan sesi, bukan alamat lokasi fisik. Data diperbarui otomatis setiap 30 detik.</p>
@php $tokenInfo=app(\App\Services\CbtService::class)->getTokenInfo($quiz); @endphp
<p class="exam-card exam-body" style="margin-top:16px">Token aktif: <strong style="font-size:24px;letter-spacing:4px">{{ $tokenInfo['token'] ?? '—' }}</strong></p>
<nav aria-label="Filter peserta" class="exam-stats">
@foreach(['all'=>'Semua siswa','pending'=>'Belum mengerjakan','ongoing'=>'Mengerjakan','completed'=>'Selesai','violations'=>'Pelanggaran'] as $key=>$label)
<a class="exam-stat" href="{{ route('cbt.monitor',[$quiz->id,'filter'=>$key]) }}" @if($filter===$key) aria-current="page" style="border:2px solid #6542d9" @endif><strong>{{ $counts[$key] }}</strong>{{ $label }}</a>
@endforeach
</nav>
<div class="exam-card" style="overflow-x:auto">
<table class="exam-table"><caption style="text-align:left;padding:20px;font-weight:700">Peserta dan aktivitas ujian</caption>
<thead><tr><th scope="col">Nama / NISN</th><th scope="col">Kelas</th><th scope="col">Status</th><th scope="col">Device / Browser / Jaringan</th><th scope="col">Aktivitas terakhir</th><th scope="col">Pelanggaran</th></tr></thead>
<tbody>
@forelse($rows as $row)
@php
$student=$row['student']; $attempt=$row['attempt']; $ua=$attempt?->device ?? '';
$device=str_contains($ua,'Android') ? 'Android' : (preg_match('/iPhone|iPad/',$ua) ? 'iPhone / iPad' : (str_contains($ua,'Windows') ? 'Windows' : (str_contains($ua,'Macintosh') ? 'Mac' : 'Belum terlapor')));
$browser=preg_match('/Edg\//',$ua) ? 'Edge' : (preg_match('/Chrome|CriOS/',$ua) ? 'Chrome' : (str_contains($ua,'Firefox') ? 'Firefox' : (str_contains($ua,'Safari') ? 'Safari' : 'Belum terlapor')));
@endphp
<tr><td><strong>{{ $student->name }}</strong><p class="exam-muted">NISN {{ $student->nisn ?: '—' }} · NIS {{ $student->nis }}</p></td><td>{{ $student->class?->name }}</td>
<td>{{ ['pending'=>'Belum mengerjakan','ongoing'=>'Mengerjakan','completed'=>'Selesai / waktu habis'][$row['status']] }}</td>
<td>{{ $device }} · {{ $browser }}<p class="exam-muted">IP {{ $attempt?->ip_address ?? '—' }}</p><details><summary>Detail browser</summary><p class="exam-muted" style="max-width:280px;overflow-wrap:anywhere">{{ $ua ?: 'Belum ada sesi' }}</p></details></td>
<td>{{ $attempt?->last_seen_at ?? '—' }}</td><td>
@forelse($row['violations'] as $event)<p>{{ $event->type==='hidden' ? 'Meninggalkan halaman' : 'Keluar fullscreen' }}<span class="exam-muted"> · {{ $event->created_at }}</span></p>@empty — @endforelse
</td></tr>
@empty <tr><td colspan="6">Tidak ada siswa pada filter ini.</td></tr> @endforelse
</tbody></table></div>
@unless(auth()->user()->isGuru())
<details class="exam-card exam-body" style="margin-top:24px"><summary>Pengaturan pelanggaran dan izin terlambat</summary>
<form method="POST" action="{{ route('cbt.monitor.settings',$quiz->id) }}" class="exam-form">@csrf
<label>Batas pelanggaran<input name="violation_limit" type="number" min="1" max="100" value="{{ $quiz->violation_limit }}" required></label>
<label>Izinkan siswa terlambat<select name="student_id"><option value="">Pilih siswa (opsional)</option>@foreach(\App\Models\Student::whereIn('class_id',$quiz->all_target_classes->pluck('id'))->get() as $student)<option value="{{ $student->id }}">{{ $student->name }}</option>@endforeach</select></label><button class="exam-button">Simpan pengaturan</button></form></details>
@endunless
</div>
@endsection
@push('scripts')
<script>setTimeout(()=>{if(!document.querySelector('details[open]') && !document.hidden) location.reload();},30000);</script>
@endpush
