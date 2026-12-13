<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_consultations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('lindung_leads')->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained('lindung_consultants')->restrictOnDelete();
            $table->dateTime('scheduled_at');
            $table->string('consultation_type', 30);
            $table->string('status', 30)->default('scheduled');
            $table->string('meeting_link')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['consultant_id', 'status', 'scheduled_at']);
            $table->index('lead_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_consultations');
    }
};
