@extends('layouts.app')
@section('title',$title)
@section('content')
<div class="p-6 space-y-6">
<h1 class="text-2xl font-bold">{{ $title }}</h1>
@if($section==='schedule')
<section class="bg-white rounded-2xl border p-5 space-y-4"><h2 class="text-lg font-bold">Buat jadwal dari bank soal</h2>
<p class="text-slate-600">Pilih soal yang sudah disiapkan guru. Jadwal berlaku untuk kelas pada mapel yang dipilih. Waktu menggunakan WIB.</p>
<form method="POST" action="{{ route('cbt.workflow.schedule') }}" class="grid md:grid-cols-2 gap-4">@csrf
<label>Bank soal<select name="bank_id" class="block w-full rounded-lg border p-3" required><option value="">Pilih bank soal</option>@foreach($banks as $bank)<option value="{{ $bank->id }}" @selected(old('bank_id')==$bank->id)>{{ $bank->classSubject?->subject?->name }} · {{ $bank->classSubject?->class?->name }} · {{ $bank->title }}</option>@endforeach</select></label>
<label>Nama ujian<input class="block w-full rounded-lg border p-3" name="title" value="{{ old('title') }}" required maxlength="200"></label>
<label>Mulai (WIB)<input class="block w-full rounded-lg border p-3" name="start_time" type="datetime-local" value="{{ old('start_time') }}" required></label>
<label>Selesai (WIB)<input class="block w-full rounded-lg border p-3" name="end_time" type="datetime-local" value="{{ old('end_time') }}" required></label>
<label>Durasi (menit)<input class="block w-full rounded-lg border p-3" name="duration" type="number" value="{{ old('duration',60) }}" min="5" max="300" required></label>
<label>KKM<input class="block w-full rounded-lg border p-3" name="pass_score" type="number" value="{{ old('pass_score',75) }}" min="0" max="100" required></label>
<button class="bg-indigo-700 text-white rounded-lg p-3">Terbitkan jadwal</button>
</form></section>
@endif
<div class="grid lg:grid-cols-2 gap-4">
@forelse($quizzes as $quiz)
<article class="bg-white rounded-2xl border p-5 space-y-3">
<p class="text-indigo-700 font-semibold">{{ $quiz->classSubject?->subject?->name }} · {{ $quiz->classSubject?->class?->name }}</p>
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
@else
<p class="text-sm text-slate-600">{{ $quiz->attempts_count }} peserta · Soal diambil dari bank saat jadwal dibuat.</p>
@endif
</article>
@empty <p class="bg-white p-6 rounded-xl">Belum ada jadwal ujian{{ auth()->user()->isGuru() ? ' yang ditugaskan kepada Anda' : '' }}.</p> @endforelse
</div></div>
@endsection
