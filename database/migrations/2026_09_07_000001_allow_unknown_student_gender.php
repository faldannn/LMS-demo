<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration {
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('students', function (Blueprint $table) {
                $table->string('gender')->default('T')->change();
            });
            return;
        }
        DB::statement("ALTER TABLE students MODIFY gender ENUM('L', 'P', 'T') NOT NULL DEFAULT 'T'");
    }

    public function down(): void
    {
        if (DB::table('students')->whereNotIn('gender', ['L', 'P'])->exists()) {
            throw new RuntimeException('Resolve unknown student genders before rolling back.');
        }
        if (DB::getDriverName() === 'sqlite') {
            return;
        }
        DB::statement("ALTER TABLE students MODIFY gender ENUM('L', 'P') NOT NULL");
    }
};
