<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classroom_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete();
            $table->string('name', 100);
            $table->timestamps();
        });

        Schema::table('attempts', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreignId('classroom_guest_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['assignment_id', 'classroom_guest_id', 'ordinal'], 'attempts_guest_ordinal_unique');
        });
    }

    public function down(): void
    {
        if (DB::table('attempts')->whereNotNull('classroom_guest_id')->exists()) {
            throw new RuntimeException('Rollback would remove the identity of existing guest attempts.');
        }
        DB::table('personal_access_tokens')->where('tokenable_type', (new \App\Models\ClassroomGuest)->getMorphClass())->delete();

        Schema::table('attempts', function (Blueprint $table): void {
            $table->dropUnique('attempts_guest_ordinal_unique');
            $table->dropConstrainedForeignId('classroom_guest_id');
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
        Schema::dropIfExists('classroom_guests');
    }
};
