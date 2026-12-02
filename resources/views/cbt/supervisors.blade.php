@extends('layouts.app')
@section('title',$external ? 'Pengawas Luar' : 'Kelola Pengawas')
@section('page-title',$external ? 'Pengawas Luar' : 'Kelola Pengawas')
@include('cbt.ui')
@section('content')
<div class="exam-page"><header class="exam-hero"><div><h1>{{ $external ? 'Pengawas Luar' : 'Kelola Pengawas Sekolah' }}</h1><p class="exam-muted">Pilih ujian/mapel yang boleh dipantau setiap pengawas. Akses monitoring hanya berlaku untuk penugasan yang disimpan.</p></div></header>
@if($external)
<details class="exam-card exam-body" style="margin-bottom:24px"><summary class="exam-button primary">Tambah pengawas luar</summary><form class="exam-form" action="{{ route('cbt.external.store') }}" method="POST">@csrf
<label>Nama lengkap<input name="name" required maxlength="150"></label><label>Kode login<input name="username" required maxlength="80" autocomplete="off"></label><label>No. HP (opsional)<input name="phone" maxlength="30"></label><button class="exam-button primary">Buat akun</button></form><p class="exam-muted">Password awal ditampilkan satu kali setelah akun dibuat. Akun ini hanya memiliki akses monitoring penugasan.</p></details>
@endif
<div class="exam-card" style="overflow-x:auto"><table class="exam-table"><thead><tr><th scope="col">Pengawas</th><th scope="col">Ujian / mata pelajaran yang boleh dipantau</th></tr></thead><tbody>
@forelse($teachers as $teacher)
<tr><td><strong>{{ $teacher->name }}</strong><p class="exam-muted">{{ $teacher->user?->username }}</p></td><td><form method="POST" action="{{ route('cbt.supervisor.assign',$teacher->id) }}">@csrf<fieldset><legend class="exam-label">Penugasan {{ $teacher->name }}</legend>
@foreach($quizzes as $quiz)<label style="display:flex;gap:10px;padding:8px"><input type="checkbox" name="quizzes[]" value="{{ $quiz->id }}" @checked($assignments->get($teacher->id,collect())->contains('quiz_id',$quiz->id))>{{ $quiz->classSubject?->subject?->name }} · {{ $quiz->title }}</label>@endforeach</fieldset><button class="exam-button primary">Simpan penugasan</button></form></td></tr>
@empty <tr><td colspan="2">Belum ada {{ $external ? 'pengawas luar' : 'guru sekolah' }}.</td></tr>@endforelse
</tbody></table></div></div>
@endsection