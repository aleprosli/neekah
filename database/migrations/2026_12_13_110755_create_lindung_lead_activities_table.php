<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained('lindung_leads')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('activity_type', 100);
            $table->text('description')->nullable();
            $table->timestamp('activity_at');
            $table->timestamp('created_at')->nullable();

            $table->index(['lead_id', 'activity_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_lead_activities');
    }
};
