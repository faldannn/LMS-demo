@extends('layouts.app')
@section('title', 'Monitoring Ujian')
@section('content')
<div class="p-6 space-y-5">
    <h1 class="text-2xl font-bold">Monitoring {{ $quiz->title }}</h1>
    <p>{{ $attempts->filter(fn ($a) => $a->isOngoing())->count() }} mengerjakan · {{ $attempts->filter(fn ($a) => $a->isCompleted())->count() }} selesai</p>
    <p>Data diperbarui dengan memuat ulang halaman. Aktivitas perangkat dilaporkan oleh browser peserta.</p>
    <button type="button" onclick="location.reload()" class="bg-blue-600 text-white rounded-lg p-3">Perbarui</button>
    @unless(auth()->user()->isGuru())
    <form method="POST" action="{{ route('cbt.monitor.settings', $quiz->id) }}" class="space-y-3">
        @csrf
        <label class="block">Batas pelanggaran sebelum ujian diselesaikan otomatis
            <input class="border rounded p-2" type="number" name="violation_limit" min="1" max="100" value="{{ $quiz->violation_limit }}" required>
        </label>
        <label class="block">Izinkan siswa terlambat
            <select name="student_id" class="border rounded p-2">
                <option value="">Pilih siswa (opsional)</option>
                @foreach(\App\Models\Student::whereIn('class_id', $quiz->all_target_classes->pluck('id'))->orderBy('name')->get() as $student)
                    <option value="{{ $student->id }}">{{ $student->name }} — {{ $student->nis }}</option>
                @endforeach
            </select>
        </label>
        <button class="rounded bg-blue-600 text-white p-2">Simpan pengaturan</button>
    </form>
    @endunless
    <form method="POST" action="{{ route('cbt.followup', $quiz->id) }}" class="space-y-3 border rounded p-4">
        @csrf
        <h2 class="font-bold">Jadwalkan susulan / remedial</h2>
        <label>Siswa <select name="student_id" required class="border p-2">
        @foreach(\App\Models\Student::whereIn('class_id', $quiz->all_target_classes->pluck('id'))->orderBy('name')->get() as $student)
            <option value="{{ $student->id }}">{{ $student->name }}</option>
        @endforeach
        </select></label>
        <label>Jenis <select name="kind" class="border p-2"><option value="makeup">Susulan</option><option value="remedial">Remedial</option></select></label>
        <label>Mulai (WIB) <input type="datetime-local" name="start_time" required class="border p-2"></label>
        <label>Selesai (WIB) <input type="datetime-local" name="end_time" required class="border p-2"></label>
        <button class="bg-blue-600 text-white p-2 rounded">Buat ujian</button>
    </form>
    <div class="overflow-x-auto">
    <table class="w-full text-sm bg-white">
        <thead><tr><th class="p-3 text-left">Siswa</th><th>Status</th><th>Perangkat</th><th>Aktivitas terakhir</th><th>Pelanggaran terdeteksi</th></tr></thead>
        <tbody>
        @forelse($attempts as $attempt)
        <tr class="border-t">
            <td class="p-3">{{ $attempt->student?->name }}</td>
            <td>{{ $attempt->isCompleted() ? 'Selesai' : ($attempt->isOngoing() ? 'Mengerjakan' : 'Waktu habis') }}</td>
            <td class="p-3 max-w-xs break-words">{{ $attempt->device ?? 'Belum terlapor' }}</td>
            <td>{{ $attempt->last_seen_at ?? 'Belum terlapor' }}</td>
            <td class="p-3">
                @foreach($events->get($attempt->id, collect()) as $event)
                <p>{{ $event->type === 'hidden' ? 'Halaman ditinggalkan' : 'Keluar fullscreen' }} · {{ $event->created_at }}</p>
                @endforeach
            </td>
        </tr>
        @empty
        <tr><td colspan="5" class="p-4">Belum ada peserta mulai ujian.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection
