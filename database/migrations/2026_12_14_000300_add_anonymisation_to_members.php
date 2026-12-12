<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // Widened from enum so a member can be 'withdrawn' (anonymised on request).
            $table->string('status', 20)->default('pending')->change();
            $table->timestamp('anonymised_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropColumn('anonymised_at');
        });
    }
};
