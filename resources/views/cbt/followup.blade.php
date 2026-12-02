    <form method="POST" action="{{ route('cbt.followup', $quiz->id) }}" class="exam-form">
        @csrf
        <h2>{{ ($followupKind ?? '')==='remedial' ? 'Jadwalkan remedial' : 'Jadwalkan susulan' }}</h2>
        <label>Siswa <select name="student_id" required class="border p-2">
        @foreach(\App\Models\Student::whereIn('class_id', $quiz->all_target_classes->pluck('id'))->orderBy('name')->get() as $student)
            <option value="{{ $student->id }}">{{ $student->name }}</option>
        @endforeach
        </select></label>
        @if(isset($followupKind))<input type="hidden" name="kind" value="{{ $followupKind }}">@else<label>Jenis <select name="kind" class="border p-2"><option value="makeup">Susulan</option><option value="remedial">Remedial</option></select></label>@endif
        <label>Mulai (WIB) <input type="datetime-local" name="start_time" required class="border p-2"></label>
        <label>Selesai (WIB) <input type="datetime-local" name="end_time" required class="border p-2"></label>
        <button class="bg-blue-600 text-white p-2 rounded">Buat ujian</button>
    </form>
