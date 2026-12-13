<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_leads', function (Blueprint $table) {
            $table->id();
            $table->string('lead_reference', 50)->unique();
            $table->foreignId('customer_id')->constrained('lindung_customers')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('lindung_categories')->restrictOnDelete();
            $table->string('source', 100)->index();
            $table->string('budget_range', 100)->nullable();
            $table->text('enquiry_purpose')->nullable();
            $table->string('preferred_contact_time', 100)->nullable();
            $table->string('status', 40)->default('new')->index();
            $table->string('priority', 20)->default('normal');
            $table->string('utm_source', 100)->nullable();
            $table->string('utm_medium', 100)->nullable();
            $table->string('utm_campaign', 150)->nullable();
            $table->string('utm_content', 150)->nullable();
            $table->string('landing_page', 255)->nullable();
            $table->string('referrer_url', 255)->nullable();
            $table->timestamp('submitted_at')->index();
            $table->timestamps();

            $table->index('category_id');
            $table->index(['customer_id', 'category_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_leads');
    }
};
