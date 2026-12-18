<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The basics a consultant needs to suggest a plan: age, smoking, where
     * they live and their income band. Nullable, because a resubmission keeps
     * what was given before and earlier requests had none of it.
     */
    public function up(): void
    {
        Schema::table('lindung_customers', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->after('email');
            $table->string('smoker_status', 20)->nullable()->after('date_of_birth');
            $table->string('state', 50)->nullable()->after('smoker_status');
            $table->string('monthly_income', 30)->nullable()->after('state');
        });
    }

    public function down(): void
    {
        Schema::table('lindung_customers', function (Blueprint $table) {
            $table->dropColumn(['date_of_birth', 'smoker_status', 'state', 'monthly_income']);
        });
    }
};
