<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('quizzes',function(Blueprint $t){ $t->unsignedInteger('late_tolerance')->default(0); $t->string('exam_location')->nullable(); }); Schema::table('quiz_attempts',fn(Blueprint $t)=>$t->string('ip_address',45)->nullable()); }
 public function down(): void { Schema::table('quizzes',fn(Blueprint $t)=>$t->dropColumn(['late_tolerance','exam_location'])); Schema::table('quiz_attempts',fn(Blueprint $t)=>$t->dropColumn('ip_address')); }
};