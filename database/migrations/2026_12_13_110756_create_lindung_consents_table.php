<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_consents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('lindung_customers')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('lindung_leads')->nullOnDelete();
            $table->string('consent_type', 100);
            $table->string('consent_version', 50);
            $table->string('consent_text_hash', 255);
            $table->string('locale', 5);
            $table->boolean('accepted');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('accepted_at');

            $table->index(['customer_id', 'consent_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_consents');
    }
};
