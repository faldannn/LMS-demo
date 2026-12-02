<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  Schema::table('quizzes', function(Blueprint $t) { $t->boolean('is_question_bank')->default(false)->index(); });
  Schema::create('exam_supervisors', function(Blueprint $t) {
   $t->id(); $t->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
   $t->foreignId('teacher_id')->constrained('teachers')->cascadeOnDelete(); $t->unique(['quiz_id','teacher_id']);
  });
 }
 public function down(): void { Schema::dropIfExists('exam_supervisors'); Schema::table('quizzes', fn(Blueprint $t) => $t->dropColumn('is_question_bank')); }
};
