<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->date('end_date')->nullable()->after('event_date');
            $table->string('theme')->nullable()->after('description');
            $table->string('link_url', 500)->nullable()->after('location');
            $table->boolean('show_on_home')->default(false)->after('status');
        });
        Schema::table('meetings', function (Blueprint $table) {
            // Off by default: meeting details are only public when an admin says so.
            $table->boolean('show_on_site')->default(false)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['end_date', 'theme', 'link_url', 'show_on_home']));
        Schema::table('meetings', fn (Blueprint $table) => $table->dropColumn('show_on_site'));
    }
};
