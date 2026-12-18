<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_lead_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('lindung_leads')->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained('lindung_consultants')->restrictOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('unassigned_at')->nullable();
            $table->string('assignment_status', 30)->default('pending');

            $table->index('lead_id');
            $table->index(['consultant_id', 'assignment_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_lead_assignments');
    }
};
