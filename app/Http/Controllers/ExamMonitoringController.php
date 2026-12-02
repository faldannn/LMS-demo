<?php

namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExamMonitoringController extends Controller
{
    public function index(Request $request, int $id)
    {
        $quiz = Quiz::with('classSubject')->findOrFail($id);
        $user = auth()->user();
        // Access checked by ExamAccess middleware, including assigned supervisors.
        $attempts = $quiz->attempts()->with('student')->get()->keyBy('student_id');
        $events = DB::table('exam_events')->whereIn('quiz_attempt_id', $attempts->pluck('id'))->orderByDesc('id')->get()->groupBy('quiz_attempt_id');
        $students = \App\Models\Student::with('class')->whereIn('class_id',$quiz->all_target_classes->pluck('id'));
        if($quiz->parent_quiz_id) $students->whereIn('id',DB::table('exam_admissions')->where('quiz_id',$id)->select('student_id'));
        $rows=$students->orderBy('name')->get()->map(function($student) use($attempts,$events) {
         $attempt=$attempts->get($student->id); $violations=$events->get($attempt?->id,collect());
         $status=!$attempt ? 'pending' : ($attempt->isOngoing() ? 'ongoing' : 'completed');
         return compact('student','attempt','violations','status');
        });
        $counts=['all'=>$rows->count(),'pending'=>$rows->where('status','pending')->count(),'ongoing'=>$rows->where('status','ongoing')->count(),'completed'=>$rows->where('status','completed')->count(),'violations'=>$rows->filter(fn($r)=>$r['violations']->isNotEmpty())->count()];
        $filter=$request->query('filter','all');
        if($filter==='violations') $rows=$rows->filter(fn($r)=>$r['violations']->isNotEmpty());
        elseif(in_array($filter,['pending','ongoing','completed'])) $rows=$rows->where('status',$filter);
        return view('cbt.monitor',compact('quiz','rows','counts','filter'));

    }

    public function followup(Request $request, int $id)
    {
        $quiz = Quiz::with(['questions.options', 'classSubject'])->findOrFail($id);
        abort_if(auth()->user()->isGuru() && $quiz->classSubject?->teacher_id !== auth()->user()->teacher?->id, 403);
        $data = $request->validate([
            'student_id' => 'required|exists:students,id',
            'kind' => 'required|in:makeup,remedial',
            'start_time' => 'required|date|after_or_equal:now',
            'end_time' => 'required|date|after:start_time',
        ]);
        $student = \App\Models\Student::findOrFail($data['student_id']);
        abort_unless($quiz->all_target_classes->contains('id', $student->class_id), 422);
        $previous = $quiz->attempts()->where('student_id', $student->id)->latest('id')->first();
        if ($data['kind'] === 'remedial') {
            abort_unless($previous && $previous->isCompleted() && !$previous->needs_grading && $previous->score < $quiz->pass_score, 422, 'Remedial hanya untuk nilai final di bawah KKM.');
        } else {
            abort_if($previous !== null, 422, 'Siswa sudah memiliki pengerjaan ujian. Gunakan remedial bila memenuhi syarat.');
        }
        $copy = DB::transaction(function () use ($quiz, $data) {
            $copy = $quiz->replicate(['uuid']);
            $copy->title = ($data['kind'] === 'remedial' ? 'Remedial — ' : 'Susulan — ') . $quiz->title;
            $copy->parent_quiz_id = $quiz->id;
            $copy->exam_kind = $data['kind'];
            $copy->start_time = $data['start_time'];
            $copy->end_time = $data['end_time'];
            $copy->is_published = true;
            $copy->save();
            $copy->targetClasses()->sync($quiz->all_target_classes->pluck('id'));
            foreach(DB::table('exam_supervisors')->where('quiz_id',$quiz->id)->get() as $supervisor) DB::table('exam_supervisors')->insert(['quiz_id'=>$copy->id,'teacher_id'=>$supervisor->teacher_id]);
            foreach ($quiz->questions as $question) {
                $newQuestion = $question->replicate();
                $newQuestion->quiz_id = $copy->id;
                $newQuestion->save();
                foreach ($question->options as $option) {
                    $newOption = $option->replicate();
                    $newOption->question_id = $newQuestion->id;
                    $newOption->save();
                }
            }
            DB::table('exam_admissions')->insert(['quiz_id' => $copy->id, 'student_id' => $data['student_id']]);
            return $copy;
        });
        return redirect()->route('cbt.monitor', $copy->id)->with('success', 'Ujian lanjutan dibuat. Nilai ujian awal tetap tersedia.');
    }

    public function settings(Request $request, int $id)
    {
        abort_if(auth()->user()->isGuru(), 403);
        $quiz = Quiz::findOrFail($id);
        $data = $request->validate(['violation_limit' => 'required|integer|min:1|max:100', 'student_id' => 'nullable|exists:students,id']);
        DB::table('quizzes')->where('id', $id)->update(['violation_limit' => $data['violation_limit']]);
        if (!empty($data['student_id'])) {
            $student = \App\Models\Student::findOrFail($data['student_id']);
            abort_unless($quiz->targetClasses()->where('classes.id', $student->class_id)->exists()
                || $quiz->classSubject?->class_id === $student->class_id, 422);
            DB::table('exam_admissions')->insertOrIgnore(['quiz_id' => $id, 'student_id' => $student->id]);
        }
        return back()->with('success', 'Pengaturan ujian disimpan.');
    }

    public function event(Request $request, int $id)
    {
        $data = $request->validate([
            'event_id' => 'required|uuid',
            'type' => 'required|in:heartbeat,hidden,fullscreen_exit',
        ]);
        return DB::transaction(function () use ($request, $id, $data) {
        $attempt = QuizAttempt::lockForUpdate()->findOrFail($id);
        abort_unless($attempt->student_id === auth()->user()->student?->id, 403);
        abort_unless($attempt->isOngoing(), 409);
        DB::table('quiz_attempts')->where('id', $id)->update([
            'ip_address' => $request->ip(),
            'device' => mb_substr($request->userAgent() ?? 'Tidak diketahui', 0, 500),
            'last_seen_at' => now(),
        ]);
        if ($data['type'] !== 'heartbeat') {
            DB::table('exam_events')->insertOrIgnore([
                'quiz_attempt_id' => $id,
                'event_id' => $data['event_id'],
                'type' => $data['type'],
                'created_at' => now(),
            ]);
        }
        $count = DB::table('exam_events')->where('quiz_attempt_id', $id)->count();
        if ($count >= $attempt->quiz->violation_limit) {
            app(\App\Services\CbtService::class)->finishAttempt($attempt);
        }
        return response()->json(['success' => true, 'violations' => $count, 'finished' => $attempt->fresh()->isCompleted()]);
        });
    }
}
