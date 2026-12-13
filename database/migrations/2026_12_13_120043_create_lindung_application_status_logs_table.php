<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every move of an application, and whether it was confirmed with the
     * takaful operator or is only the agency's own progress note.
     */
    public function up(): void
    {
        Schema::create('lindung_application_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('lindung_applications')->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->boolean('operator_confirmed')->default(false);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('changed_at');

            $table->index(['application_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_application_status_logs');
    }
};
