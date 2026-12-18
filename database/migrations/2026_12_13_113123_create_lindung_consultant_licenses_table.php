<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_consultant_licenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained('lindung_consultants')->cascadeOnDelete();
            $table->string('operator_name', 200);
            $table->string('registration_number', 100);
            $table->string('qualification_type', 100);
            $table->date('valid_from');
            $table->date('valid_until')->nullable();
            $table->string('verification_status', 30)->default('pending');
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['consultant_id', 'verification_status'], 'lindung_licenses_consultant_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_consultant_licenses');
    }
};
