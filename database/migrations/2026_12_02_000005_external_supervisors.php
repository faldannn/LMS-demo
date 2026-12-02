<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void { Schema::table('users',fn(Blueprint $t)=>$t->boolean('external_supervisor')->default(false)); }
 public function down(): void { Schema::table('users',fn(Blueprint $t)=>$t->dropColumn('external_supervisor')); }
};