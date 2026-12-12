<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->string('verification_token', 40)->nullable()->unique()->after('membership_number');
        });

        DB::table('members')->whereNull('verification_token')->orderBy('id')->each(function ($row) {
            DB::table('members')->where('id', $row->id)->update(['verification_token' => Str::random(32)]);
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['verification_token']);
            $table->dropColumn('verification_token');
        });
    }
};
