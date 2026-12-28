<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('headline')->nullable();
            $table->text('description')->nullable();
            $table->date('announced_on')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->string('image')->nullable();
            $table->string('status')->default('published');
            $table->timestamps();
        });

        // Facts from Boitekanelo College's own announcement, linked below.
        DB::table('partners')->insert([
            'name'         => 'Boitekanelo College',
            'headline'     => 'Memorandum of Understanding on health informatics education, research and digital health',
            'description'  => 'HIASWANA and Boitekanelo College will work together on curriculum development, Continuing Professional Development (CPD), short courses, workshops, conferences and research projects.',
            'announced_on' => '2026-07-30',
            'link_url'     => 'https://www.boitekanelo.ac.bw/happening-at-bc/bc-and-hiaswana-sign-mou-to-advance-health-informatics-and-digital-health-in-botswana',
            'status'       => 'published',
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
    }
};
