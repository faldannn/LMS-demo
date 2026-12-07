@extends('layouts.app')
@section('title','Remedial')
@section('page-title','Remedial')
@include('cbt.ui')
@section('content')
<div class="exam-page">
<header class="exam-hero"><div class="exam-icon"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></div><div><h1>Remedial</h1><p class="exam-muted">Jadwalkan perbaikan untuk siswa dengan nilai final di bawah KKM. Selesaikan koreksi esai terlebih dahulu.</p></div></header>
<div class="exam-stats"><div class="exam-stat"><strong>{{ $candidates->count() }}</strong>Hasil di bawah KKM</div><div class="exam-stat"><strong>{{ $remedials->count() }}</strong>Jadwal remedial dibuat</div></div>
<h2>Siswa yang memerlukan remedial</h2>
<div class="exam-card" style="overflow-x:auto;margin:20px 0 32px">
<table class="exam-table"><thead><tr><th scope="col">Siswa</th><th scope="col">Kelas</th><th scope="col">Ujian / Mapel</th><th scope="col">Nilai / KKM</th><th scope="col">Tindakan</th></tr></thead><tbody>
@forelse($candidates as $attempt)
<tr><td>{{ $attempt->student?->name }}<p class="exam-muted">NIS {{ $attempt->student?->nis }}</p></td><td>{{ $attempt->student?->class?->name }}</td><td>{{ $attempt->quiz->title }}<p class="exam-muted">{{ $attempt->quiz->classSubject?->subject?->name }}</p></td><td>{{ $attempt->score }} / {{ $attempt->quiz->pass_score }}</td><td>
<details><summary class="exam-button amber">Jadwalkan remedial</summary>
<form class="exam-form" method="POST" action="{{ route('cbt.followup',$attempt->quiz_id) }}">@csrf
<input type="hidden" name="student_id" value="{{ $attempt->student_id }}"><input type="hidden" name="kind" value="remedial">
<label>Mulai (WIB)<input type="datetime-local" name="start_time" required></label><label>Selesai (WIB)<input type="datetime-local" name="end_time" required></label><button class="exam-button primary">Buat remedial</button></form>
</details></td></tr>
@empty <tr><td colspan="5">Belum ada nilai final di bawah KKM.</td></tr> @endforelse
</tbody></table></div>
<h2>Jadwal dan hasil remedial</h2>
<div class="exam-grid" style="margin-top:20px">
@forelse($remedials as $quiz)
<article class="exam-card exam-body"><span class="exam-chip">REMEDIAL</span><h2>{{ $quiz->title }}</h2><p class="exam-muted">{{ $quiz->start_time?->format('d M Y H:i') }} – {{ $quiz->end_time?->format('d M Y H:i') }} WIB</p><div class="exam-actions"><a class="exam-button" href="{{ route('cbt.monitor',$quiz->id) }}">Monitoring</a><a class="exam-button green" href="{{ route('cbt.results',$quiz->id) }}">Hasil remedial</a></div></article>
@empty <p class="exam-muted">Belum ada jadwal remedial yang dibuat.</p> @endforelse
</div></div>
@endsection
