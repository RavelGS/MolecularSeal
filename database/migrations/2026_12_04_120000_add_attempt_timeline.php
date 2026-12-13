<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attempts', function (Blueprint $table): void {
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->string('timing_source', 12)->default('server');
        });
        Schema::table('attempt_answers', function (Blueprint $table): void {
            $table->dateTime('answered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attempt_answers', fn (Blueprint $table) => $table->dropColumn('answered_at'));
        Schema::table('attempts', fn (Blueprint $table) => $table->dropColumn(['started_at', 'finished_at', 'timing_source']));
    }
};
