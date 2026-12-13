<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name', 200);
            $table->string('phone', 30)->index();
            $table->string('email', 150)->nullable();
            $table->string('marital_status', 50)->nullable();
            $table->timestamps();

            $table->index(['phone', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_customers');
    }
};
