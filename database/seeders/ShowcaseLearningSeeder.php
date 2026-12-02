<?php

namespace Database\Seeders;

use App\Models\{Assignment, AssignmentSubmission, AssignmentGrade, ClassSubject, Student, User, Quiz, Question, QuestionOption, QuizAttempt};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ShowcaseLearningSeeder extends Seeder
{
    public function run(): void
    {
        $subject = ClassSubject::with('teacher')->firstOrFail();
        foreach (['Alya Demo', 'Bima Demo', 'Cahya Demo'] as $index => $name) {
            $nis = 'DEMO' . (9101 + $index);
            $user = User::firstOrCreate(['username' => $nis], [
                'name' => $name, 'password' => Hash::make('DemoSiswa123!'), 'role' => 'siswa', 'status' => true,
            ]);
            $student = Student::firstOrCreate(['nis' => $nis], [
                'name' => $name, 'gender' => 'T', 'class_id' => $subject->class_id, 'user_id' => $user->id, 'status' => true,
            ]);
            $assignment = Assignment::firstOrCreate(['title' => 'Demo — Latihan Persamaan Linear', 'class_subject_id' => $subject->id], [
                'description' => 'Selesaikan 2x + 4 = 12 dan jelaskan langkah pengerjaannya.',
                'type' => 'individu', 'max_score' => 100, 'due_date' => now()->addWeek(), 'is_published' => true, 'published_at' => now(),
            ]);
            $submission = AssignmentSubmission::firstOrCreate(['assignment_id' => $assignment->id, 'student_id' => $student->id], [
                'content' => '2x = 8, sehingga x = 4.', 'submitted_at' => now(), 'is_late' => false,
            ]);
            AssignmentGrade::firstOrCreate(['assignment_submission_id' => $submission->id], [
                'teacher_id' => $subject->teacher_id, 'score' => 85 + $index * 5, 'feedback' => 'Contoh penilaian tugas demo.',
            ]);
            $quiz = Quiz::firstOrCreate(['title' => 'Demo — Ujian Berbobot & KKM', 'class_subject_id' => $subject->id], [
                'description' => 'Contoh ujian demo dengan bobot soal 40 dan 60. KKM 75.',
                'duration' => 30, 'pass_score' => 75, 'is_published' => true, 'show_results' => true,
            ]);
            foreach ([40, 60] as $number => $weight) {
                $question = Question::firstOrCreate(['quiz_id' => $quiz->id, 'order_number' => $number + 1], [
                    'question_text' => $number === 0 ? 'Hasil 2 + 2 adalah?' : 'Hasil 5 × 2 adalah?',
                    'type' => 'multiple_choice', 'points' => $weight, 'is_active' => true,
                ]);
                foreach ([$number === 0 ? '4' : '10', '12'] as $option => $value) {
                    QuestionOption::firstOrCreate(['question_id' => $question->id, 'order_number' => $option + 1], [
                        'option_text' => $value, 'is_correct' => $option === 0,
                    ]);
                }
            }
            if ($index < 2) {
                QuizAttempt::firstOrCreate(['quiz_id' => $quiz->id, 'student_id' => $student->id], [
                    'start_time' => now()->subHour(), 'end_time' => now()->subMinutes(30), 'expires_at' => now()->subMinutes(30),
                    'score' => $index === 0 ? 60 : 100, 'earned_points' => $index === 0 ? 60 : 100,
                    'total_points' => 100, 'status' => 'completed', 'needs_grading' => false,
                ]);
            }
        }
    }
}
