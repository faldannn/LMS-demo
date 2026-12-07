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
<div class="exam-toolbar">
@foreach(['all'=>'Semua','live'=>'Live','published'=>'Terbit','finished'=>'Selesai','draft'=>'Draf'] as $key=>$label)
<button type="button" class="exam-button" data-exam-filter="{{ $key }}">{{ $label }}</button>
@endforeach
<label for="exam-search" class="exam-label" style="align-self:center">Cari ujian</label><input id="exam-search" class="exam-search" style="margin:0;width:250px" type="search" placeholder="Cari mapel, judul, kelas…">
</div>
@if($section==='grades')<div class="exam-stats"><div class="exam-stat"><strong>{{ $quizzes->count() }}</strong>Total ujian</div><div class="exam-stat"><strong>{{ $quizzes->sum('grading_count') }}</strong>Perlu koreksi</div></div>@endif
<div class="exam-grid">
@forelse($quizzes as $quiz)
@php $state=!$quiz->is_published ? 'draft' : (($quiz->end_time && now()->gt($quiz->end_time)) ? 'finished' : (($quiz->start_time && now()->gte($quiz->start_time)) ? 'live' : 'published')); @endphp
<article class="exam-card" data-exam-card data-state="{{ $state }}" data-search="{{ strtolower($quiz->title.' '.$quiz->classSubject?->subject?->name.' '.$quiz->classSubject?->class?->name) }}" style="display:flex;flex-direction:column;height:100%">
@if($section==='grades')
<div class="exam-grade"><div class="exam-icon" style="background:#5035ff">{{ mb_substr($quiz->classSubject?->subject?->name ?? 'U',0,1) }}</div><h2>{{ $quiz->classSubject?->subject?->name }} · {{ $quiz->classSubject?->class?->name }}</h2><p class="exam-muted">{{ $quiz->title }}</p><span class="exam-chip">{{ $quiz->grading_count }} perlu koreksi</span><div class="exam-grade-footer"><span>{{ $quiz->completed_count }} siswa selesai</span><a href="{{ route('cbt.results',$quiz->id) }}" class="exam-button">NILAI →</a></div></div>
@else
<header class="exam-head"><div style="display:flex;justify-content:space-between;gap:10px"><span class="exam-chip">#ID-{{ $quiz->id }}</span><span class="exam-chip">{{ ['draft'=>'DRAF','finished'=>'SELESAI','live'=>'LIVE','published'=>'TERBIT'][$state] }}</span></div><h2>{{ $quiz->classSubject?->subject?->name }}</h2><p>{{ $quiz->title }}</p><div class="exam-time"><i class="bi bi-clock" aria-hidden="true"></i> {{ $quiz->start_time?->format('d M Y, H:i') ?? 'Belum dijadwalkan' }} – {{ $quiz->end_time?->format('H:i') ?? '—' }} WIB</div></header>
<div class="exam-body" style="display:flex;flex-direction:column;flex:1"><div><p class="exam-label">TARGET KELAS</p>@foreach($quiz->all_target_classes as $target)<span class="exam-chip green">{{ $target->name }}</span> @endforeach</div>
<div class="exam-meta"><div><span class="exam-label">DURASI</span><strong>{{ $quiz->duration }} menit</strong></div><div><span class="exam-label">LOKASI</span><strong>{{ $quiz->exam_location ?? 'Belum diatur' }}</strong></div></div>
<div class="exam-bank-stat"><div><span class="exam-label">SOAL TAMPIL</span><strong>{{ $quiz->questions_count }}</strong></div><div><span class="exam-label">KKM</span><strong>{{ $quiz->pass_score }}</strong></div></div>
@if($section==='supervisors')
<form method="POST" action="{{ route('cbt.workflow.supervisors',$quiz->id) }}" style="margin-top:auto">@csrf<fieldset><legend class="exam-label">Pilih pengawas</legend>@foreach($teachers as $teacher)<label style="display:flex;gap:10px;padding:8px 0"><input type="checkbox" name="teachers[]" value="{{ $teacher->id }}" @checked($assignments->get($quiz->id,collect())->contains('teacher_id',$teacher->id))>{{ $teacher->user?->name ?? $teacher->name }}</label>@endforeach</fieldset><button class="exam-button primary">Simpan pengawas</button></form>
@else
<div style="margin-top:auto">
<a class="exam-button primary" href="{{ route('cbt.monitor',$quiz->id) }}">MONITORING PESERTA →</a>
@unless(auth()->user()->isGuru())
<a class="exam-button" href="{{ route('cbt.subjects',['mapel'=>$quiz->class_subject_id]) }}">KELOLA SOAL (BANK)</a>
<div class="exam-actions" style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:10px">
<a class="exam-button green" style="justify-content:center;width:100%" href="{{ route('cbt.results',$quiz->id) }}">Hasil</a>
<details><summary class="exam-button" style="justify-content:center;width:100%">Susulan</summary>@include('cbt.followup',['followupKind'=>'makeup'])</details>
@if($section==='schedule')
<button type="button" class="exam-button" style="justify-content:center;width:100%" data-bs-toggle="modal" data-bs-target="#editScheduleModal-{{ $quiz->id }}"><i class="bi bi-pencil-square me-1"></i>Edit</button>
<form method="POST" action="{{ route('cbt.workflow.schedule.destroy',$quiz->id) }}" onsubmit="return confirm('Hapus jadwal ujian {{ addslashes($quiz->title) }}?')" style="margin:0">@csrf @method('DELETE')<button class="exam-button" style="justify-content:center;width:100%;color:#dc2626;border-color:#fecaca;background:#fef2f2"><i class="bi bi-trash me-1"></i>Hapus</button></form>
@endif
@if(!$quiz->is_published)<form method="POST" action="{{ route('cbt.publish',$quiz->id) }}" style="grid-column:1/-1;margin:0">@csrf<button class="exam-button primary" style="justify-content:center;width:100%">Terbitkan Jadwal</button></form>@endif
</div>
@endunless
</div>
@endif
</div>
@endif
</article>
@empty <p>Belum ada jadwal ujian.</p> @endforelse
</div>
@if($section==='schedule' && !auth()->user()->isGuru())
@foreach($quizzes as $quiz)
<div class="modal fade" id="editScheduleModal-{{ $quiz->id }}" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-lg modal-dialog-centered">
  <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
   <form method="POST" action="{{ route('cbt.workflow.schedule.update',$quiz->id) }}">
    @csrf @method('PUT')
    <div class="modal-header bg-light border-bottom px-4 py-3">
     <div>
      <h5 class="modal-title fw-bold mb-0">Edit Jadwal Ujian</h5>
      <small class="text-muted">{{ $quiz->classSubject?->subject?->name }} · #ID-{{ $quiz->id }}</small>
     </div>
     <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body p-4">
     <div class="row g-3">
      <div class="col-12">
       <label class="form-label fw-semibold small text-uppercase text-muted">Nama Ujian</label>
       <input type="text" class="form-control" name="title" value="{{ $quiz->title }}" required maxlength="200">
      </div>
      <div class="col-md-6">
       <label class="form-label fw-semibold small text-uppercase text-muted">Mulai (WIB)</label>
       <input type="datetime-local" class="form-control" name="start_time" value="{{ $quiz->start_time?->format('Y-m-d\TH:i') }}" required>
      </div>
      <div class="col-md-6">
       <label class="form-label fw-semibold small text-uppercase text-muted">Selesai (WIB)</label>
       <input type="datetime-local" class="form-control" name="end_time" value="{{ $quiz->end_time?->format('Y-m-d\TH:i') }}" required>
      </div>
      <div class="col-md-4">
       <label class="form-label fw-semibold small text-uppercase text-muted">Durasi (menit)</label>
       <input type="number" class="form-control" name="duration" value="{{ $quiz->duration }}" min="5" max="300" required>
      </div>
      <div class="col-md-4">
       <label class="form-label fw-semibold small text-uppercase text-muted">KKM</label>
       <input type="number" class="form-control" name="pass_score" value="{{ $quiz->pass_score }}" min="0" max="100" required>
      </div>
      <div class="col-md-4">
       <label class="form-label fw-semibold small text-uppercase text-muted">Toleransi Terlambat (menit)</label>
       <input type="number" class="form-control" name="late_tolerance" value="{{ $quiz->late_tolerance ?? 15 }}" min="0" max="180" required>
      </div>
      <div class="col-md-6">
       <label class="form-label fw-semibold small text-uppercase text-muted">Tempat Pelaksanaan</label>
       <input type="text" class="form-control" name="exam_location" value="{{ $quiz->exam_location ?? 'Di sekolah' }}" maxlength="200">
      </div>
      <div class="col-md-6">
       <label class="form-label fw-semibold small text-uppercase text-muted">Status</label>
       <select class="form-select" name="publication">
        <option value="draft" @selected(!$quiz->is_published)>Draf</option>
        <option value="published" @selected($quiz->is_published)>Terbitkan</option>
       </select>
      </div>
      <div class="col-12">
       <label class="form-label fw-semibold small text-uppercase text-muted">Target Kelas</label>
       <div class="border rounded-3 p-3 bg-light" style="max-height:160px;overflow-y:auto">
        <div class="row g-2">
         @foreach($classes as $cls)
         <div class="col-6 col-md-4">
          <label class="form-check-label d-flex align-items-center gap-2 small" style="cursor:pointer">
           <input class="form-check-input mt-0" type="checkbox" name="class_ids[]" value="{{ $cls->id }}" @checked($quiz->all_target_classes->contains('id',$cls->id))>
           <span>{{ $cls->name }}</span>
          </label>
         </div>
         @endforeach
        </div>
       </div>
      </div>
     </div>
    </div>
    <div class="modal-footer bg-light border-top px-4 py-3">
     <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
     <button type="submit" class="btn btn-primary px-4"><i class="bi bi-save me-1"></i> Simpan Perubahan</button>
    </div>
   </form>
  </div>
 </div>
</div>
@endforeach
@endif
</div>
@endsection
@push('scripts')
<script>
(()=>{let filter='all';const search=document.getElementById('exam-search');function apply(){const q=search.value.toLocaleLowerCase();document.querySelectorAll('[data-exam-card]').forEach(card=>card.hidden=!((filter==='all'||card.dataset.state===filter)&&card.dataset.search.includes(q)));}search.addEventListener('input',apply);document.querySelectorAll('[data-exam-filter]').forEach(button=>button.addEventListener('click',()=>{filter=button.dataset.examFilter;document.querySelectorAll('[data-exam-filter]').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));apply();}));})();
</script>
@endpush
