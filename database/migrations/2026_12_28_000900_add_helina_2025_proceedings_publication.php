<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private string $title = 'HELINA 2025 Conference Proceedings';

    public function up(): void
    {
        if (DB::table('publications')->where('title', $this->title)->exists()) {
            return;
        }
        DB::table('publications')->insert([
            'title' => $this->title,
            'description' => 'Proceedings of the Pan-African Health Informatics Conference (HELINA 2025), held 26–28 August 2025 in Gaborone, Botswana, and co-hosted by HIASWANA. Theme: "Building Sustainable and Resilient Client Centered Health Informatics in Africa". 58 accepted abstracts.',
            'author' => 'HELINA (Pan African Health Informatics Association)',
            'year' => '2025',
            'type' => 'PDF',
            'file_url' => '/assets/docs/HELINA_2025_Proceedings.pdf',
            'status' => 'published',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('publications')->where('title', $this->title)->delete();
    }
};
