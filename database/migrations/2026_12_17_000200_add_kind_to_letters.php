<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            // custom: written in Letters; membership_confirmation: the standard confirmation letter
            $table->string('kind', 30)->default('custom')->after('status');
            $table->date('valid_until')->nullable()->after('kind'); // membership period the confirmation covers
            $table->index(['member_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropIndex(['member_id', 'kind']);
            $table->dropColumn(['kind', 'valid_until']);
        });
    }
};
