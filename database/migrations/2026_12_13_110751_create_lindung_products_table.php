<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lindung_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('lindung_categories')->restrictOnDelete();
            $table->string('name', 200);
            $table->string('slug', 200)->unique();
            $table->string('operator_name', 200);
            $table->string('product_code', 100)->nullable();
            $table->longText('description')->nullable();
            $table->json('benefits')->nullable();
            $table->json('exclusions')->nullable();
            $table->json('eligibility')->nullable();
            $table->text('contribution_information')->nullable();
            $table->string('approval_status', 30)->default('draft')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['category_id', 'approval_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lindung_products');
    }
};
