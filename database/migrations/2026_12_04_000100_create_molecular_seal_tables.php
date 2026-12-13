<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 16)->default('student');
        });
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained('users')->restrictOnDelete();
            $table->string('name', 80);
            $table->string('code', 20)->unique();
            $table->timestamps();
        });
        Schema::create('class_memberships', function (Blueprint $table) {
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['class_id', 'user_id']);
        });
        Schema::create('book_versions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('title', 120);
            $table->string('status', 16);
            $table->boolean('assignable')->default(true);
            $table->json('catalog')->nullable();
            $table->timestamps();
        });
        Schema::create('book_pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_version_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('number');
            $table->string('title', 180);
            $table->string('image_path');
            $table->unsignedInteger('width');
            $table->unsignedInteger('height');
            $table->json('frame');
            $table->json('links');
            $table->timestamps();
            $table->unique(['book_version_id', 'number']);
        });
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->foreignId('book_version_id')->constrained()->restrictOnDelete();
            $table->string('name', 120);
            $table->string('case_id', 12);
            $table->date('due_on')->nullable();
            $table->unsignedTinyInteger('max_attempts')->default(1);
            $table->boolean('show_discussion')->default(true);
            $table->timestamps();
        });
        Schema::create('attempts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('assignment_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('ordinal');
            $table->unsignedTinyInteger('score')->nullable();
            $table->string('ending', 8)->nullable();
            $table->unsignedSmallInteger('ending_page')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'user_id', 'ordinal']);
        });
        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('attempt_id')->constrained()->cascadeOnDelete();
            $table->string('quiz_id', 16);
            $table->char('choice');
            $table->boolean('is_correct')->nullable();
            $table->timestamps();
            $table->unique(['attempt_id', 'quiz_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('book_pages');
        Schema::dropIfExists('book_versions');
        Schema::dropIfExists('class_memberships');
        Schema::dropIfExists('classes');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
