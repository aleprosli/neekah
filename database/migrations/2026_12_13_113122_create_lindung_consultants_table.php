<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_consultants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('consultant_code', 50)->unique();
            $table->string('full_name', 200);
            $table->string('phone', 30);
            $table->string('email', 150);
            $table->string('appointment_status', 30)->default('pending')->index();
            $table->date('appointed_at')->nullable();
            $table->date('suspended_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_consultants');
    }
};
