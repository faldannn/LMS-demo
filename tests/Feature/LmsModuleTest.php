<?php

namespace Tests\Feature;

use App\Models\AcademicCalendarEvent;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\Classes;
use App\Models\ClassSubject;
use App\Models\DiscussionThread;
use App\Models\Material;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LmsModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $guruUser;
    private User $siswaUser;
    private Teacher $teacher;
    private Classes $class;
    private ClassSubject $classSubject;
    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $year = AcademicYear::create(['year' => '2025/2026', 'is_active' => true]);
        $this->guruUser = User::factory()->guru()->create(['status' => true]);
        $this->teacher = Teacher::create([
            'name' => 'Guru LMS',
            'user_id' => $this->guruUser->id,
            'status' => true,
        ]);
        $this->class = Classes::create([
            'name' => 'X IPA 1',
            'grade' => 10,
            'academic_year_id' => $year->id,
        ]);
        $subject = Subject::create(['name' => 'Matematika', 'code' => 'MTK', 'status' => true]);
        $this->classSubject = ClassSubject::create([
            'class_id' => $this->class->id,
            'subject_id' => $subject->id,
            'teacher_id' => $this->teacher->id,
            'academic_year_id' => $year->id,
        ]);

        $this->siswaUser = User::factory()->siswa()->create(['status' => true]);
        $this->student = Student::create([
            'nis' => '2025099',
            'name' => 'Siswa LMS',
            'gender' => 'L',
            'class_id' => $this->class->id,
            'user_id' => $this->siswaUser->id,
            'status' => true,
        ]);
    }

    public function test_guru_can_upload_pdf_material_via_storage(): void
    {
        $file = UploadedFile::fake()->create('materi.pdf', 100, 'application/pdf');

        $this->actingAs($this->guruUser)
            ->post(route('materials.store', $this->classSubject), [
                'title' => 'Bab 1 Aljabar',
                'type' => 'pdf',
                'topic' => 'Bab 1',
                'file' => $file,
                'is_published' => '1',
            ])
            ->assertRedirect(route('materials.index', $this->classSubject));

        $material = Material::first();
        $this->assertNotNull($material);
        $this->assertSame('pdf', $material->type);
        Storage::disk('public')->assertExists($material->file_path);
    }

    public function test_student_can_view_and_download_published_material(): void
    {
        $path = 'materials/test.pdf';
        Storage::disk('public')->put($path, 'pdf-content');

        $material = Material::create([
            'class_subject_id' => $this->classSubject->id,
            'created_by' => $this->guruUser->id,
            'title' => 'Materi PDF',
            'type' => 'pdf',
            'file_path' => $path,
            'file_name' => 'test.pdf',
            'file_size' => 100,
            'mime_type' => 'application/pdf',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($this->siswaUser)
            ->get(route('materials.show', $material))
            ->assertOk()
            ->assertSee('Materi PDF');

        $this->actingAs($this->siswaUser)
            ->get(route('materials.download', $material))
            ->assertOk();
    }

    public function test_guru_can_create_youtube_material(): void
    {
        $this->actingAs($this->guruUser)
            ->post(route('materials.store', $this->classSubject), [
                'title' => 'Video YouTube',
                'type' => 'youtube',
                'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_published' => '1',
            ])
            ->assertRedirect();

        $material = Material::first();
        $this->assertSame('youtube', $material->type);
        $this->assertSame('dQw4w9WgXcQ', $material->youtube_id);
    }

    public function test_guru_cannot_upload_a_video_larger_than_the_shared_hosting_limit(): void
    {
        $file = UploadedFile::fake()->create('rekaman-ujian.mp4', 102401, 'video/mp4');

        $this->actingAs($this->guruUser)
            ->from(route('materials.create', $this->classSubject))
            ->post(route('materials.store', $this->classSubject), [
                'title' => 'Rekaman pembelajaran',
                'type' => 'video',
                'file' => $file,
                'is_published' => '1',
            ])
            ->assertRedirect(route('materials.create', $this->classSubject))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('materials', 0);
    }

    public function test_student_can_comment_on_material(): void
    {
        $material = Material::create([
            'class_subject_id' => $this->classSubject->id,
            'title' => 'Materi',
            'type' => 'link',
            'url' => 'https://example.com',
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($this->siswaUser)
            ->post(route('comments.store', ['material', $material->id]), [
                'body' => 'Pertanyaan tentang materi ini',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'body' => 'Pertanyaan tentang materi ini',
            'user_id' => $this->siswaUser->id,
        ]);
    }

    public function test_discussion_thread_can_be_created_and_replied(): void
    {
        $this->actingAs($this->siswaUser)
            ->post(route('discussions.store', $this->classSubject), [
                'title' => 'Diskusi Bab 1',
                'body' => 'Ada yang bingung?',
            ])
            ->assertRedirect();

        $thread = DiscussionThread::first();
        $this->assertNotNull($thread);

        $this->actingAs($this->guruUser)
            ->post(route('discussions.reply', $thread), [
                'body' => 'Silakan tanyakan di sini',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('comments', [
            'commentable_type' => DiscussionThread::class,
            'commentable_id' => $thread->id,
            'body' => 'Silakan tanyakan di sini',
        ]);
    }

    public function test_staff_can_create_academic_calendar_event(): void
    {
        $this->actingAs($this->guruUser)
            ->post(route('academic-calendar.store'), [
                'title' => 'Ujian Tengah Semester',
                'category' => 'ujian',
                'start_date' => now()->addWeek()->toDateString(),
                'is_public' => '1',
            ])
            ->assertRedirect(route('academic-calendar.index'));

        $this->assertDatabaseHas('academic_calendar_events', [
            'title' => 'Ujian Tengah Semester',
            'category' => 'ujian',
        ]);
    }

    public function test_student_can_view_academic_calendar(): void
    {
        AcademicCalendarEvent::create([
            'title' => 'Libur Nasional',
            'category' => 'libur',
            'start_date' => now()->startOfMonth(),
            'created_by' => $this->guruUser->id,
            'is_public' => true,
        ]);

        $this->actingAs($this->siswaUser)
            ->get(route('academic-calendar.index'))
            ->assertOk()
            ->assertSee('Libur Nasional');
    }

    public function test_assignment_deadline_is_visible_to_student(): void
    {
        $due = now()->addDays(3);
        Assignment::create([
            'class_subject_id' => $this->classSubject->id,
            'title' => 'Tugas 1',
            'description' => 'Kerjakan soal',
            'type' => 'individu',
            'due_date' => $due,
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->actingAs($this->siswaUser)
            ->get(route('student.assignments.index'))
            ->assertOk()
            ->assertSee('Tugas 1');
    }

    public function test_student_cannot_export_school_attendance_data(): void
    {
        $this->actingAs($this->siswaUser)
            ->get(route('attendance.export.students.excel'))
            ->assertForbidden();

        $this->actingAs($this->siswaUser)
            ->get(route('attendance.export.teachers.excel'))
            ->assertForbidden();
    }

    public function test_guru_can_only_export_students_from_an_assigned_class(): void
    {
        $otherClass = Classes::create([
            'name' => 'X IPA 2',
            'grade' => 10,
            'academic_year_id' => $this->class->academic_year_id,
        ]);

        $this->actingAs($this->guruUser)
            ->get(route('attendance.export.students.excel', ['class_id' => $this->class->id]))
            ->assertOk();

        $this->actingAs($this->guruUser)
            ->get(route('attendance.export.students.excel'))
            ->assertForbidden();

        $this->actingAs($this->guruUser)
            ->get(route('attendance.export.students.excel', ['class_id' => $otherClass->id]))
            ->assertForbidden();

        $this->actingAs($this->guruUser)
            ->get(route('attendance.export.teachers.excel'))
            ->assertForbidden();
    }

    public function test_student_cannot_access_another_class_announcement_by_url(): void
    {
        $otherClass = Classes::create([
            'name' => 'X IPA 2',
            'grade' => 10,
            'academic_year_id' => $this->class->academic_year_id,
        ]);
        $otherStudentUser = User::factory()->siswa()->create(['status' => true]);

        $announcement = Announcement::create([
            'title' => 'Khusus X IPA 2',
            'content' => 'Informasi untuk kelas lain.',
            'type' => 'kelas',
            'class_id' => $otherClass->id,
            'created_by' => $this->guruUser->id,
            'is_published' => true,
            'published_at' => now(),
        ]);

        Student::create([
            'nis' => '2025100',
            'name' => 'Siswa Kelas Lain',
            'gender' => 'P',
            'class_id' => $otherClass->id,
            'user_id' => $otherStudentUser->id,
            'status' => true,
        ]);

        $this->actingAs($this->siswaUser)
            ->get(route('announcements.show', $announcement))
            ->assertForbidden();

        $this->actingAs($this->siswaUser)
            ->get(route('announcements.download', $announcement))
            ->assertForbidden();

        $this->actingAs($this->siswaUser)
            ->post(route('comments.store', ['announcement', $announcement->id]), [
                'body' => 'Saya mencoba membuka pengumuman kelas lain.',
            ])
            ->assertForbidden();

        $this->actingAs($otherStudentUser)
            ->get(route('announcements.show', $announcement))
            ->assertOk()
            ->assertSee('Khusus X IPA 2');
    }
    public function test_exam_bank_and_role_navigation(): void
    {
        $this->actingAs($this->guruUser)->get(route('cbt.subjects'))->assertOk()->assertSee('Matematika');
        $this->post(route('cbt.banks.store', $this->classSubject), ['title'=>'Paket latihan'])->assertRedirect();
        $bank = \App\Models\Quiz::where('title','Paket latihan')->firstOrFail();
        $this->assertTrue((bool) $bank->is_question_bank);
        $this->get(route('cbt.show',$bank))->assertOk();
        $this->get(route('cbt.subjects',['mapel'=>$this->classSubject->id]))->assertOk()->assertSee('Paket latihan');
        $this->get(route('cbt.create'))->assertForbidden();
        $this->post(route('cbt.workflow.schedule'),[])->assertForbidden();
        $this->actingAs($this->siswaUser)->get(route('cbt.student.index'))->assertOk()->assertDontSee('Paket latihan');
        foreach(['materials','assignments','attendance'] as $section) {
            $this->get(route('student.class-subjects.section',[$this->classSubject,$section]))->assertOk();
        }
    }
 public function test_admin_draft_schedule_copies_bank_and_can_publish(): void {
 $admin=User::factory()->create(['role'=>'admin','status'=>true]);
 $bank=\App\Models\Quiz::create(['class_subject_id'=>$this->classSubject->id,'title'=>'Bank PAI','duration'=>60,'pass_score'=>75]);
 $bank->is_question_bank=true; $bank->save();
 \App\Models\Question::create(['quiz_id'=>$bank->id,'question_text'=>'Contoh soal','type'=>'essay','points'=>10,'order_number'=>1,'is_active'=>true]);
 $this->actingAs($admin)->post(route('cbt.workflow.schedule'),['bank_id'=>$bank->id,'title'=>'Jadwal PAI','start_time'=>now()->addDay()->format('Y-m-d H:i:s'),'end_time'=>now()->addDay()->addHours(2)->format('Y-m-d H:i:s'),'duration'=>60,'pass_score'=>75,'late_tolerance'=>15,'exam_location'=>'Sekolah','publication'=>'draft'])->assertRedirect();
 $quiz=\App\Models\Quiz::where('title','Jadwal PAI')->firstOrFail();
 $this->assertFalse($quiz->is_published); $this->assertEquals(15,$quiz->late_tolerance); $this->assertEquals(1,$quiz->questions()->count());
 $this->post(route('cbt.publish',$quiz))->assertRedirect(); $this->assertTrue($quiz->fresh()->is_published);
 foreach(['schedule','monitoring','remedial','supervisors'] as $section) $this->get(route('cbt.workflow',$section))->assertOk();
 $this->get(route('cbt.monitor',$quiz))->assertOk()->assertSee('Belum mengerjakan')->assertSee($this->student->name);
 }
 public function test_remedial_page_only_lists_final_scores_below_kkm(): void {
 $admin=User::factory()->create(['role'=>'admin','status'=>true]);
 $quiz=\App\Models\Quiz::create(['class_subject_id'=>$this->classSubject->id,'title'=>'Ujian perbaikan tes','duration'=>60,'pass_score'=>75]);
 $attempt=\App\Models\QuizAttempt::create(['quiz_id'=>$quiz->id,'student_id'=>$this->student->id,'start_time'=>now(),'status'=>'completed','score'=>60,'needs_grading'=>false]);
 $this->actingAs($admin)->get(route('cbt.workflow','remedial'))->assertOk()->assertSee($this->student->name)->assertSee('Jadwalkan remedial');
 $this->get(route('cbt.workflow','schedule'))->assertOk()->assertDontSee('Jadwalkan remedial')->assertDontSee('summary class="exam-button amber">Remedial',false);
 $attempt->update(['needs_grading'=>true]);
 $this->get(route('cbt.workflow','remedial'))->assertOk()->assertDontSee($this->student->name)->assertSee('Belum ada nilai final');
 $attempt->update(['needs_grading'=>false,'score'=>80]);
 $this->get(route('cbt.workflow','remedial'))->assertOk()->assertDontSee($this->student->name);
 }
 public function test_monitoring_requires_assignment_and_external_account_is_restricted(): void {
 $admin=User::factory()->create(['role'=>'admin','status'=>true]);
 $quiz=\App\Models\Quiz::create(['class_subject_id'=>$this->classSubject->id,'title'=>'Ujian akses','duration'=>60,'pass_score'=>75]);
 $this->actingAs($this->guruUser)->get(route('cbt.monitor',$quiz))->assertForbidden();
 $this->actingAs($admin)->post(route('cbt.supervisor.assign',$this->teacher),['quizzes'=>[$quiz->id]])->assertRedirect();
 $this->actingAs($this->guruUser)->get(route('cbt.monitor',$quiz))->assertOk();
 $this->get(route('cbt.workflow','monitoring'))->assertSee('Ujian akses');
 $this->actingAs($admin)->post(route('cbt.external.store'),['name'=>'Pengawas luar tes','username'=>'LUAR-TEST'])->assertRedirect();
 $external=User::where('username','LUAR-TEST')->firstOrFail();
 $this->assertTrue((bool)$external->external_supervisor);
 $this->post(route('cbt.supervisor.assign',$external->teacher),['quizzes'=>[$quiz->id]])->assertRedirect();
 $this->actingAs($external)->get(route('cbt.monitor',$quiz))->assertOk();
 $this->get(route('cbt.subjects'))->assertForbidden();
 $this->get(route('attendance.barcode-center'))->assertForbidden();
 $this->actingAs($admin)->post(route('cbt.supervisor.assign',$this->teacher),[])->assertRedirect();
 $this->actingAs($this->guruUser)->get(route('cbt.monitor',$quiz))->assertForbidden();
 }
 public function test_barcode_center_defaults_to_all_classes_and_scanner_resolves_student(): void {
 $admin=User::factory()->create(['role'=>'admin','status'=>true]);
 $this->actingAs($admin)->get(route('attendance.barcode-center'))->assertOk()->assertSee($this->student->name)->assertViewHas('selectedClassId',null);
 $this->actingAs($this->guruUser)->postJson(route('attendance.scan-student-qr'),['qr_code'=>'LMS-'.$this->student->nis])->assertOk()->assertJsonPath('student.id',$this->student->id);
 $this->postJson(route('attendance.scan-student-qr'),['qr_code'=>'NOT-A-STUDENT'])->assertNotFound();
 }
}
