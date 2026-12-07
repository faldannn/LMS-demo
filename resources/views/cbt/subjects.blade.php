@extends('layouts.app')
@section('title','Bank Soal')
@section('page-title','Bank Soal')
@include('cbt.ui')
@section('content')
<div class="exam-page">
<header class="exam-hero"><div class="exam-icon"><i class="bi bi-book" aria-hidden="true"></i></div><div><span class="exam-chip">BANK SOAL</span><h1 style="margin-top:12px">{{ $selected?->subject?->name ?? 'Daftar Mapel' }}</h1><p class="exam-muted">{{ $selected ? $selected->class?->name : 'Pilih mata pelajaran untuk mengelola atau mengisi bank soal.' }}</p></div></header>
@if($selected)
<a class="exam-button" href="{{ route('cbt.subjects') }}">← Kembali ke Bank</a>
<div class="exam-grid" style="margin-top:24px">
@forelse($banks->get($selected->id,collect()) as $bank)
<article class="exam-card exam-body"><span class="exam-chip">{{ $bank->questions_count }} BUTIR SOAL</span><h2>{{ $bank->title }}</h2><a class="exam-button primary" href="{{ route('cbt.show',$bank->id) }}">Buka bank soal →</a></article>
@empty <p>Belum ada paket soal pada mapel ini.</p> @endforelse
</div>
<details class="exam-card exam-body" style="margin-top:24px" @if($banks->get($selected->id,collect())->isEmpty()) open @endif><summary class="exam-button primary">+ Tambah paket soal</summary>
<form method="POST" action="{{ route('cbt.banks.store',$selected->id) }}" class="exam-form">@csrf<label for="bank-title">Nama paket soal</label><input id="bank-title" name="title" required maxlength="180" placeholder="Contoh: PAI semester 1"><button class="exam-button primary">Buat paket soal</button></form></details>
@else
<label for="subject-search" class="exam-label">Cari mata pelajaran</label><br><input id="subject-search" type="search" class="exam-search" placeholder="Cari mata pelajaran, kelas atau kode…">
<div class="exam-grid">
@forelse($subjects as $cs)
<article class="exam-card exam-body" data-subject-card data-search="{{ strtolower($cs->subject?->name.' '.$cs->subject?->code.' '.$cs->class?->name) }}">
<div style="display:flex;justify-content:space-between;align-items:center"><div class="exam-icon"><i class="bi bi-book" aria-hidden="true"></i></div><div style="text-align:right"><strong style="font-size:32px">{{ $banks->get($cs->id,collect())->sum('questions_count') }}</strong><p class="exam-label">BUTIR SOAL</p></div></div>
<h2 style="text-transform:uppercase;margin-top:10px">{{ $cs->subject?->name }}</h2><div><span class="exam-chip">{{ $cs->subject?->code }}</span> <span class="exam-chip">{{ $cs->class?->name }}</span></div><p class="exam-muted">{{ $cs->teacher?->user?->name ?? 'Guru belum ditetapkan' }}</p>
<a class="exam-button" href="{{ route('cbt.subjects',['mapel'=>$cs->id]) }}">BUKA BANK SOAL →</a></article>
@empty <p>Belum ada mapel yang ditugaskan.</p> @endforelse
</div>
@endif
</div>
@endsection
@push('scripts')
<script>document.getElementById('subject-search')?.addEventListener('input',function(){const q=this.value.toLocaleLowerCase();document.querySelectorAll('[data-subject-card]').forEach(card=>card.hidden=!card.dataset.search.includes(q));});</script>
@endpush
