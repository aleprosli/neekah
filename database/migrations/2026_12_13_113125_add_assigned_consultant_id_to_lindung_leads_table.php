<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lindung_leads', function (Blueprint $table) {
            $table->foreignId('assigned_consultant_id')->nullable()->after('priority')->constrained('lindung_consultants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('lindung_leads', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assigned_consultant_id');
        });
    }
};
