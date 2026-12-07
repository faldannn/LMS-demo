<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->string('device', 500)->nullable();
            $table->timestamp('last_seen_at')->nullable();
        });
        Schema::table('quizzes', function (Blueprint $table) {
            $table->unsignedInteger('violation_limit')->default(3);
            $table->unsignedBigInteger('parent_quiz_id')->nullable();
            $table->string('exam_kind', 20)->default('regular');
        });
        Schema::create('exam_admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->unique(['quiz_id', 'student_id']);
        });
        Schema::create('exam_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_attempt_id')->constrained()->cascadeOnDelete();
            $table->uuid('event_id')->unique();
            $table->string('type', 40);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('exam_events');
        Schema::dropIfExists('exam_admissions');
        Schema::table('quizzes', fn (Blueprint $table) => $table->dropColumn(['violation_limit', 'parent_quiz_id', 'exam_kind']));
        Schema::table('quiz_attempts', fn (Blueprint $table) => $table->dropColumn(['device', 'last_seen_at']));
    }
};
