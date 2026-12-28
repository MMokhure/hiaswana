<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** How people can take part in a meeting, and the AGM of 22 January 2027. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->string('participation', 20)->nullable()->after('venue'); // in_person, online, hybrid
        });

        $existing = DB::table('meetings')->where('type', 'agm')->whereDate('starts_at', '2027-01-22');
        if ($existing->exists()) {
            // Someone already entered it: keep their details, just add these.
            $existing->update(['participation' => 'hybrid', 'show_on_site' => true]);

            return;
        }

        DB::table('meetings')->insert([
            'title'         => 'HIASWANA Annual General Meeting 2027',
            'type'          => 'agm',
            'participation' => 'hybrid',
            'starts_at'     => '2027-01-22 00:00:00', // midnight = time to be confirmed
            'status'        => 'open',
            'show_on_site'  => true,
            'created_at'    => now(),
            'updated_at'    => now(),
        ]);
    }

    public function down(): void
    {
        // The AGM itself stays: by now it may hold invitations and votes.
        Schema::table('meetings', fn (Blueprint $table) => $table->dropColumn('participation'));
    }
};
