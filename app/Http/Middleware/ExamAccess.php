<?php
namespace App\Http\Middleware;
use App\Models\{Quiz, QuizAttempt};
use Illuminate\Support\Facades\DB;
class ExamAccess {
 public function handle($request, \Closure $next) {
  $user=$request->user(); $name=$request->route()->getName();
  $id=$request->route('quizId') ?? $request->route('id');
  if($request->route('attemptId')) $id=QuizAttempt::findOrFail($request->route('attemptId'))->quiz_id;
  $quiz=$id ? Quiz::findOrFail($id) : null;
  if($user->isGuru()) {
   abort_if(in_array($name,['cbt.publish','cbt.create','cbt.store','cbt.destroy','cbt.followup','cbt.monitor.settings','cbt.workflow.schedule','cbt.workflow.supervisors']),403);
   if($quiz) {
    $owner=$quiz->classSubject?->teacher_id === $user->teacher?->id && $user->teacher !== null;
    $monitor=$name==='cbt.monitor' && DB::table('exam_supervisors')->where('quiz_id',$quiz->id)->where('teacher_id',$user->teacher?->id ?? 0)->exists();
    abort_unless($owner || $monitor,403);
    if(str_contains($name,'questions.') || $name==='cbt.show') abort_unless($quiz->is_question_bank,403,'Kelola soal melalui bank soal mapel.');
   }
  }
  if($quiz && str_contains($name,'questions.') && !$quiz->is_question_bank) abort_if($quiz->attempts()->exists(),422,'Soal ujian yang sudah dikerjakan tidak dapat diubah.');
  return $next($request);
 }
}
