@extends('layouts.app')
@section('title','Kelola Soal per Mata Pelajaran')
@include('cbt.ui')
@section('page-title','Kelola Bank Soal')
@section('content')
<div class="exam-page">
<h1 class="text-2xl font-bold">Kelola Soal</h1>
<p class="text-slate-600">Mapel dari data akademik tampil otomatis. Guru menyiapkan bank soal, kemudian admin menerbitkan jadwal ujian.</p>
<div class="exam-grid">
@forelse($subjects as $cs)
<article class="exam-card">
<header class="exam-head"><p class="text-sm">{{ $cs->class?->name }}</p><h2 class="text-xl font-bold">{{ $cs->subject?->name }}</h2><p>{{ $cs->teacher?->user?->name ?? 'Guru belum ditetapkan' }}</p></header>
<div class="exam-body">
@forelse($banks->get($cs->id, collect()) as $bank)
<a class="block p-3 border rounded-xl text-indigo-800 font-semibold" href="{{ route('cbt.show',$bank->id) }}">{{ $bank->title }} <span class="block text-sm text-slate-600">{{ $bank->questions_count }} soal · Kelola soal →</span></a>
@empty <p class="text-slate-500">Belum ada bank soal. Tambahkan paket pertama.</p> @endforelse
<form method="POST" action="{{ route('cbt.banks.store',$cs->id) }}" class="space-y-2">@csrf
<label for="bank-{{ $cs->id }}" class="block text-sm font-semibold">Nama paket soal</label>
<input id="bank-{{ $cs->id }}" name="title" required maxlength="180" placeholder="Contoh: PAI semester 1" class="w-full border rounded-lg p-3">
<button class="bg-indigo-700 text-white px-4 py-3 rounded-lg">Tambah bank soal</button></form>
</div></article>
@empty <p>Belum ada mapel yang ditugaskan. Atur kelas, mata pelajaran, dan guru di data akademik.</p> @endforelse
</div></div>
@endsection
