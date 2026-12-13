<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_reference', 50)->unique();
            $table->foreignId('lead_id')->constrained('lindung_leads')->restrictOnDelete();
            $table->foreignId('customer_id')->constrained('lindung_customers')->restrictOnDelete();
            $table->foreignId('consultant_id')->constrained('lindung_consultants')->restrictOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('lindung_products')->nullOnDelete();
            $table->string('plan_name', 200)->nullable();
            $table->string('operator_reference', 150)->nullable();
            $table->string('status', 40)->default('draft')->index();
            $table->dateTime('submitted_at')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->timestamps();

            $table->index(['consultant_id', 'status']);
            $table->index('lead_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_applications');
    }
};
