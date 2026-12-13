<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_catalog_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_key', 80)->unique();
            $table->foreignId('book_version_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('published_revision_id')->nullable();
            $table->timestamps();
        });
        Schema::create('public_catalog_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('case_id')->constrained('public_catalog_cases')->restrictOnDelete();
            $table->foreignId('book_version_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('revision');
            $table->char('content_hash', 64);
            $table->json('payload');
            $table->timestamp('published_at');
            $table->timestamps();
            $table->unique(['case_id', 'revision']);
            $table->unique(['case_id', 'id']);
        });
        Schema::table('public_catalog_cases', function (Blueprint $table) {
            $table->foreign(['id', 'published_revision_id'])
                ->references(['case_id', 'id'])->on('public_catalog_revisions');
        });
    }

    public function down(): void
    {
        Schema::table('public_catalog_cases', function (Blueprint $table) {
            $table->dropForeign(['id', 'published_revision_id']);
        });
        Schema::dropIfExists('public_catalog_revisions');
        Schema::dropIfExists('public_catalog_cases');
    }
};
