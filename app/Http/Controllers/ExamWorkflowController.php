<?php
namespace App\Http\Controllers;
use App\Models\{Quiz, ClassSubject, Teacher};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ExamWorkflowController extends Controller {
 public function subjects(Request $request) {
  $query = ClassSubject::with(['subject','class','teacher.user']);
  if(auth()->user()->isGuru()) $query->where('teacher_id', auth()->user()->teacher?->id ?? 0);
  $subjects = $query->get();
  $selected=$request->filled('mapel') ? $subjects->firstWhere('id',(int)$request->query('mapel')) : null;
  abort_if($request->filled('mapel') && !$selected,403);
  $banks = Quiz::where('is_question_bank',true)->whereIn('class_subject_id',$subjects->pluck('id'))->withCount('questions')->get()->groupBy('class_subject_id');
  return view('cbt.subjects',compact('subjects','banks','selected'));
 }
 public function bank(Request $request, ClassSubject $classSubject) {
  abort_if(auth()->user()->isGuru() && $classSubject->teacher_id !== auth()->user()->teacher?->id,403);
  $data=$request->validate(['title'=>'required|string|max:180']);
  $quiz=Quiz::create(['class_subject_id'=>$classSubject->id,'title'=>$data['title'],'duration'=>60,'pass_score'=>75,'is_published'=>false]);
  $quiz->is_question_bank=true; $quiz->save();
  return redirect()->route('cbt.show',$quiz->id);
 }
 public function listing(Request $request) {
  $section=$request->route('section') ?? 'schedule';
  $titles=['schedule'=>'Jadwal Ujian','monitoring'=>'Monitoring Ujian','supervisors'=>'Kelola Pengawas','grades'=>'Rekap Nilai','remedial'=>'Remedial','external'=>'Pengawas Luar'];
  abort_unless(isset($titles[$section]),404);
  $query=Quiz::where('is_question_bank',false)->with(['classSubject.subject','classSubject.class'])->withCount(['questions','attempts','attempts as completed_count'=>fn($q)=>$q->whereIn('status',['completed','timed_out']),'attempts as grading_count'=>fn($q)=>$q->where('needs_grading',true)]);
  if(auth()->user()->isGuru()) {
   abort_unless($section==='monitoring',403);
   $query->whereIn('id',DB::table('exam_supervisors')->where('teacher_id',auth()->user()->teacher?->id ?? 0)->select('quiz_id'));
  }
  if($section==='remedial') {
   $candidates=\App\Models\QuizAttempt::with(['student.class','quiz.classSubject.subject'])
    ->whereIn('status',['completed','timed_out'])->where('needs_grading',false)->whereNotNull('score')
    ->whereHas('quiz',fn($q)=>$q->where('is_question_bank',false))
    ->whereColumn('score','<',DB::raw('(select pass_score from quizzes where quizzes.id = quiz_attempts.quiz_id)'))
    ->orderByDesc('id')->get();
   $remedials=Quiz::where('exam_kind','remedial')->where('is_question_bank',false)->with('classSubject.subject')->withCount('attempts')->latest()->get();
   return view('cbt.remedial',compact('candidates','remedials'));
  }
  if($section==='external' || $section==='supervisors') {
   $external=$section==='external';
   $teachers=Teacher::with('user')->whereHas('user',fn($q)=>$q->where('external_supervisor',$external))->orderBy('name')->get();
   $quizzes=Quiz::where('is_question_bank',false)->with('classSubject.subject')->orderByDesc('start_time')->get();
   $assignments=DB::table('exam_supervisors')->get()->groupBy('teacher_id');
   return view('cbt.supervisors',compact('teachers','quizzes','assignments','external'));
  }
  $quizzes=$query->orderByDesc('start_time')->get();
  $banks=Quiz::where('is_question_bank',true)->has('questions')->with('classSubject.subject','classSubject.class')->get();
  $teachers=Teacher::with('user')->get();
  $classes=\App\Models\Classes::orderBy('grade')->orderBy('name')->get();
  $assignments=$section==='supervisors' ? DB::table('exam_supervisors')->get()->groupBy('quiz_id') : collect();
  $title=$titles[$section];
  return view('cbt.workflow',compact('quizzes','banks','section','title','teachers','classes','assignments'));
 }
 public function schedule(Request $request) {
  abort_if(auth()->user()->isGuru(),403);
  $data=$request->validate(['late_tolerance'=>'required|integer|min:0|max:180','exam_location'=>'nullable|string|max:200','teacher_id'=>'nullable|exists:teachers,id','publication'=>'required|in:draft,published','bank_id'=>'required|integer','title'=>'required|string|max:200','start_time'=>'required|date','end_time'=>'required|date|after:start_time','duration'=>'required|integer|min:5|max:300','pass_score'=>'required|numeric|min:0|max:100']);
  $bank=Quiz::where('is_question_bank',true)->with('questions.options')->findOrFail($data['bank_id']);
  abort_unless($bank->questions->isNotEmpty(),422,'Bank soal masih kosong.');
  DB::transaction(function() use($bank,$data) {
   $quiz=$bank->replicate(['uuid']); $quiz->fill(collect($data)->only(['title','start_time','end_time','duration','pass_score'])->all());
   $quiz->is_question_bank=false; $quiz->is_published=$data['publication']==='published'; $quiz->late_tolerance=$data['late_tolerance']; $quiz->exam_location=$data['exam_location'] ?? null; $quiz->save();
   if(!empty($data['teacher_id'])) DB::table('exam_supervisors')->insert(['quiz_id'=>$quiz->id,'teacher_id'=>$data['teacher_id']]);
   $quiz->targetClasses()->sync([$bank->classSubject->class_id]);
   foreach($bank->questions as $question) {
    $copy=$question->replicate(); $copy->quiz_id=$quiz->id; $copy->save();
    foreach($question->options as $option) { $opt=$option->replicate(); $opt->question_id=$copy->id; $opt->save(); }
   }
  });
  return back()->with('success','Jadwal disimpan untuk kelas mapel. Salinan soal ujian tersimpan.');
 }
 public function updateSchedule(Request $request, int $id) {
  abort_if(auth()->user()->isGuru(),403);
  $quiz=Quiz::where('is_question_bank',false)->findOrFail($id);
  $data=$request->validate([
   'title'=>'required|string|max:200',
   'start_time'=>'required|date',
   'end_time'=>'required|date|after:start_time',
   'duration'=>'required|integer|min:5|max:300',
   'pass_score'=>'required|numeric|min:0|max:100',
   'late_tolerance'=>'required|integer|min:0|max:180',
   'exam_location'=>'nullable|string|max:200',
   'publication'=>'required|in:draft,published',
   'teacher_id'=>'nullable|exists:teachers,id',
   'class_ids'=>'nullable|array',
   'class_ids.*'=>'integer|exists:classes,id',
  ]);
  DB::transaction(function() use($quiz,$data,$request) {
   $quiz->fill(collect($data)->only(['title','start_time','end_time','duration','pass_score','late_tolerance','exam_location'])->all());
   $quiz->is_published=$data['publication']==='published';
   $quiz->save();
   if($request->has('class_ids')) {
    $quiz->targetClasses()->sync($data['class_ids'] ?? []);
   }
   if($request->has('teacher_id')) {
    DB::table('exam_supervisors')->where('quiz_id',$quiz->id)->delete();
    if(!empty($data['teacher_id'])) DB::table('exam_supervisors')->insert(['quiz_id'=>$quiz->id,'teacher_id'=>$data['teacher_id']]);
   }
  });
  return back()->with('success','Jadwal ujian berhasil diperbarui.');
 }
 public function destroySchedule(int $id) {
  abort_if(auth()->user()->isGuru(),403);
  $quiz=Quiz::where('is_question_bank',false)->findOrFail($id);
  DB::transaction(function() use($quiz) {
   DB::table('exam_supervisors')->where('quiz_id',$quiz->id)->delete();
   $quiz->delete();
  });
  return back()->with('success','Jadwal ujian berhasil dihapus.');
 }
 public function externalAccount(Request $request) {
  abort_unless(auth()->user()->isKepalaSekolah(),403);
  $data=$request->validate(['name'=>'required|string|max:150','username'=>'required|alpha_dash|max:80|unique:users,username','phone'=>'nullable|string|max:30']);
  $password=\Illuminate\Support\Str::password(14);
  DB::transaction(function() use($data,$password) {
   $user=\App\Models\User::create(['name'=>$data['name'],'username'=>$data['username'],'password'=>\Illuminate\Support\Facades\Hash::make($password),'role'=>'guru','status'=>true]);
   $user->external_supervisor=true; $user->save();
   Teacher::create(['user_id'=>$user->id,'name'=>$data['name'],'phone'=>$data['phone'] ?? null,'status'=>true]);
  });
  return back()->with('success','Akun dibuat. Login: '.$data['username'].' | Password awal: '.$password);
 }
 public function assignSupervisor(Request $request, int $teacherId) {
  abort_unless(auth()->user()->isKepalaSekolah(),403);
  Teacher::findOrFail($teacherId);
  $data=$request->validate(['quizzes'=>'nullable|array','quizzes.*'=>'integer|distinct|exists:quizzes,id']);
  $ids=$data['quizzes'] ?? [];
  abort_if(Quiz::whereIn('id',$ids)->where('is_question_bank',true)->exists(),422);
  DB::transaction(function() use($teacherId,$ids) {
   DB::table('exam_supervisors')->where('teacher_id',$teacherId)->delete();
   foreach($ids as $id) DB::table('exam_supervisors')->insert(['quiz_id'=>$id,'teacher_id'=>$teacherId]);
  });
  return back()->with('success','Penugasan pengawas disimpan.');
 }
 public function publish(int $id) {
  abort_if(auth()->user()->isGuru(),403);
  $quiz=Quiz::where('is_question_bank',false)->findOrFail($id);
  abort_unless($quiz->questions()->exists() && $quiz->start_time && $quiz->end_time,422,'Lengkapi soal dan waktu ujian.');
  $quiz->is_published=true; $quiz->save(); return back()->with('success','Jadwal diterbitkan.');
 }
 public function supervisors(Request $request, int $id) {
  abort_if(auth()->user()->isGuru(),403);
  Quiz::where('is_question_bank',false)->findOrFail($id);
  $data=$request->validate(['teachers'=>'nullable|array','teachers.*'=>'integer|distinct|exists:teachers,id']);
  DB::transaction(function() use($id,$data) {
   DB::table('exam_supervisors')->where('quiz_id',$id)->delete();
   foreach($data['teachers'] ?? [] as $teacher) DB::table('exam_supervisors')->insert(['quiz_id'=>$id,'teacher_id'=>$teacher]);
  });
  return back()->with('success','Penugasan pengawas disimpan.');
 }
}
