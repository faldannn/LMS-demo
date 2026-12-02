@extends('layouts.app')
@section('title',$title)
@include('cbt.ui')
@section('page-title',$title)
@section('content')
<div class="exam-page">
<h1 class="text-2xl font-bold">{{ $title }}</h1>
@if($section==='schedule')
<details class="exam-card exam-body" style="margin-bottom:24px"><summary class="exam-button">Tambah jadwal ujian</summary><h2 class="text-lg font-bold">Buat jadwal dari bank soal</h2>
<p class="text-slate-600">Pilih soal yang sudah disiapkan guru. Jadwal berlaku untuk kelas pada mapel yang dipilih. Waktu menggunakan WIB.</p>
<form method="POST" action="{{ route('cbt.workflow.schedule') }}" class="exam-form">@csrf
<label>Bank soal<select name="bank_id" class="block w-full rounded-lg border p-3" required><option value="">Pilih bank soal</option>@foreach($banks as $bank)<option value="{{ $bank->id }}" @selected(old('bank_id')==$bank->id)>{{ $bank->classSubject?->subject?->name }} · {{ $bank->classSubject?->class?->name }} · {{ $bank->title }}</option>@endforeach</select></label>
<label>Nama ujian<input class="block w-full rounded-lg border p-3" name="title" value="{{ old('title') }}" required maxlength="200"></label>
<label>Mulai (WIB)<input class="block w-full rounded-lg border p-3" name="start_time" type="datetime-local" value="{{ old('start_time') }}" required></label>
<label>Selesai (WIB)<input class="block w-full rounded-lg border p-3" name="end_time" type="datetime-local" value="{{ old('end_time') }}" required></label>
<label>Durasi (menit)<input class="block w-full rounded-lg border p-3" name="duration" type="number" value="{{ old('duration',60) }}" min="5" max="300" required></label>
<label>KKM<input class="block w-full rounded-lg border p-3" name="pass_score" type="number" value="{{ old('pass_score',75) }}" min="0" max="100" required></label>
<label>Toleransi terlambat (menit)<input name="late_tolerance" type="number" value="{{ old('late_tolerance',15) }}" min="0" max="180" required></label>
<label>Tempat pelaksanaan<input name="exam_location" value="{{ old('exam_location','Di sekolah') }}" maxlength="200"></label>
<label>Pengawas (opsional)<select name="teacher_id"><option value="">Tanpa pengawas</option>@foreach($teachers as $teacher)<option value="{{ $teacher->id }}">{{ $teacher->user?->name ?? $teacher->name }}</option>@endforeach</select></label>
<label>Status<select name="publication"><option value="draft">Simpan draf</option><option value="published">Terbitkan</option></select></label>
<button class="exam-button">Simpan jadwal</button>
</form></details>
@endif
@forelse($quizzes->groupBy(fn($q)=>$q->classSubject?->subject?->name ?? 'Mapel lainnya') as $subjectName=>$subjectQuizzes)
<section style="margin:24px 0"><header class="exam-head" style="border-radius:20px 20px 0 0"><h2>{{ $subjectName }}</h2><p>{{ $subjectQuizzes->count() }} jadwal ujian</p></header><div class="exam-grid" style="padding:20px;background:#f5f4ff;border-radius:0 0 20px 20px">
@foreach($subjectQuizzes as $quiz)
<article class="exam-card exam-body">
<p class="exam-head">{{ $quiz->classSubject?->subject?->name }} · {{ $quiz->classSubject?->class?->name }}</p>
<h2 class="text-xl font-bold">{{ $quiz->title }}</h2>
<p>{{ $quiz->start_time?->format('d M Y H:i') ?? 'Belum dijadwalkan' }} — {{ $quiz->end_time?->format('d M Y H:i') ?? 'Tanpa batas akhir' }} WIB</p>
<p class="text-slate-600">{{ $quiz->duration }} menit · {{ $quiz->questions_count }} soal · KKM {{ $quiz->pass_score }} · {{ $quiz->is_published ? 'Terbit' : 'Draf' }}</p>
@if($section==='monitoring')
<p>{{ $quiz->attempts_count }} siswa pernah memulai</p><a class="inline-block bg-indigo-700 text-white px-4 py-3 rounded-lg" href="{{ route('cbt.monitor',$quiz->id) }}">Pantau peserta dan pelanggaran</a>
@elseif($section==='grades')
<a class="inline-block bg-indigo-700 text-white px-4 py-3 rounded-lg" href="{{ route('cbt.results',$quiz->id) }}">Lihat rekap dan koreksi nilai</a>
@elseif($section==='supervisors')
<form method="POST" action="{{ route('cbt.workflow.supervisors',$quiz->id) }}" class="space-y-3">@csrf
<fieldset><legend class="font-semibold mb-2">Pengawas untuk {{ $quiz->title }}</legend>
@foreach($teachers as $teacher)
<label class="flex gap-2 items-center py-2"><input type="checkbox" name="teachers[]" value="{{ $teacher->id }}" @checked($assignments->get($quiz->id,collect())->contains('teacher_id',$teacher->id))>{{ $teacher->user?->name ?? $teacher->name }}</label>
@endforeach</fieldset><button class="bg-indigo-700 text-white px-4 py-3 rounded-lg">Simpan pengawas</button></form>
@elseif($section==='schedule' || $section==='remedial')
<p>Tempat: {{ $quiz->exam_location ?? 'Belum diatur' }} · Toleransi {{ $quiz->late_tolerance }} menit</p>
@if(!$quiz->is_published)<form method="POST" action="{{ route('cbt.publish',$quiz->id) }}">@csrf<button class="exam-button">Terbitkan draf</button></form>@endif
<details><summary class="exam-button">Jadwalkan susulan / remedial</summary>@include('cbt.followup')</details>
<p class="text-sm text-slate-600">{{ $quiz->attempts_count }} peserta · Soal diambil dari bank saat jadwal dibuat.</p>
@endif
</article>
@endforeach
</div></section>
@empty <p class="bg-white p-6 rounded-xl">Belum ada jadwal ujian{{ auth()->user()->isGuru() ? ' yang ditugaskan kepada Anda' : '' }}.</p> @endforelse
</div>
@endsection
