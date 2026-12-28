<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Who to email about the AGM of 22 January 2027. Contacts already entered by an admin are kept. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('meetings')->where('type', 'agm')->whereDate('starts_at', '2027-01-22')->whereNull('contacts')->update([
            'contacts' => "Fioana Kesalefa; rorisang.kgwarae@gmail.com\nOgone Ganetsang; ogoneganetsang@gmail.com",
        ]);
    }

    public function down(): void
    {
        // Contacts can be changed under Meetings & AGM.
    }
};
