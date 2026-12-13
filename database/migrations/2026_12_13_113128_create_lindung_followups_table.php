<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('lindung_leads')->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained('lindung_consultants')->restrictOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->dateTime('due_at')->index();
            $table->string('status', 30)->default('pending');
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['consultant_id', 'status', 'due_at']);
            $table->index('lead_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_followups');
    }
};
