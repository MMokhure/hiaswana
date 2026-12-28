<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Sponsors with logos on events. HELINA 2025 and the Boitekanelo MOU now live fully on this site. */
return new class extends Migration
{
    private const HELINA_TEXT = 'HIASWANA worked with HELINA, the Pan African Health Informatics Association, to host its scientific conference in Botswana. Delegates from across Africa and beyond spent two days on AI in health, interoperability, telemedicine and health informatics education.';

    private const MOU_TEXT = 'HIASWANA and Boitekanelo College will work together on curriculum development, Continuing Professional Development (CPD), short courses, workshops, conferences and research projects.';

    public function up(): void
    {
        Schema::create('event_sponsors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('level', 20)->default('sponsor');
            $table->string('logo')->nullable();
            $table->timestamps();
        });

        $helina = DB::table('events')->where('title', 'like', '%HELINA 2025%')->orderBy('id')->first();
        if ($helina) {
            $changes = ['link_url' => null];
            if ($helina->description === self::HELINA_TEXT) {
                $changes['description'] = self::HELINA_TEXT . "\n\n" . 'The conference closed a full week of activities. From 25 August, developers and implementers trained on health data standards at Africa on FHIR, while digital health leaders from across the continent met in workshops and a leaders forum.';
            }
            DB::table('events')->where('id', $helina->id)->update($changes);

            foreach ([
                ['MEDITECH', 'platinum', 'meditech'],
                ['Diagnofirm Medical Laboratories', 'bronze', 'diagnofirm'],
                ['Bofedile Tech Services', 'bronze', 'bofedile-tech-services'],
                ['Ministry of Health, Botswana', 'partner', 'ministry-of-health'],
                ['University of Botswana', 'partner', 'university-of-botswana'],
                ['HELINA', 'partner', 'helina'],
            ] as [$name, $level, $file]) {
                DB::table('event_sponsors')->insert([
                    'event_id' => $helina->id, 'name' => $name, 'level' => $level,
                    'logo' => "assets/img/sponsors/{$file}.png", 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        $mou = DB::table('partners')->where('name', 'Boitekanelo College');
        (clone $mou)->update(['link_url' => null]);
        (clone $mou)->whereNull('image')->update(['image' => 'assets/img/mou-boitekanelo-college.jpg']);
        (clone $mou)->where('description', self::MOU_TEXT)->update([
            'description' => self::MOU_TEXT . "\n\n" . 'The partnership will also explore health information systems, interoperability, artificial intelligence, cybersecurity and data governance, and open up new opportunities for students and practising professionals.',
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('event_sponsors');
        DB::table('partners')->where('image', 'assets/img/mou-boitekanelo-college.jpg')->update(['image' => null]);
    }
};
