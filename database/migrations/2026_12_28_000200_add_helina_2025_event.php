<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Puts the HELINA 2025 conference on the home page. Facts from helina.africa/helina-2025. */
return new class extends Migration
{
    public function up(): void
    {
        $existing = DB::table('events')->where('title', 'like', '%HELINA 2025%');
        if ($existing->exists()) {
            // Someone already wrote it up: keep their text, just show it.
            $existing->update(['show_on_home' => true]);

            return;
        }

        DB::table('events')->insert([
            'title'        => 'HELINA 2025 Scientific Conference',
            'theme'        => 'Building Sustainable and Resilient Client-Centered Health Informatics Systems for Health Equity in Africa',
            'description'  => 'HIASWANA worked with HELINA, the Pan African Health Informatics Association, to host its scientific conference in Botswana. Delegates from across Africa and beyond spent two days on AI in health, interoperability, telemedicine and health informatics education.',
            'category'     => 'conference',
            'event_date'   => '2025-08-28',
            'end_date'     => '2025-08-29',
            'location'     => 'Royal Aria Convention Centre, Gaborone',
            'link_url'     => 'https://helina.africa/helina-2025/',
            'image'        => 'assets/img/P1.jpg',
            'status'       => 'published',
            'show_on_home' => true,
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('events')->where('title', 'HELINA 2025 Scientific Conference')->where('image', 'assets/img/P1.jpg')->delete();
    }
};
