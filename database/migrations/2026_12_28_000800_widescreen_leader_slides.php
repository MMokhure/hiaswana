<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Lets each slide say which part of its photo matters, and swaps the two leader posters for widescreen portraits. */
return new class extends Migration
{
    /** Poster => [its original subtitle, name to show now that it is not printed on the photo, new photo] */
    private const LEADERS = [
        'assets/img/c2.jpg' => ['Bringing together clinicians, technologists, academics, and policymakers to strengthen health information systems.', 'Dr. Benson Ncube (PhD), Vice President', 'assets/img/slide-benson-ncube.jpg'],
        'assets/img/c3.jpg' => ['Connect with professionals shaping the future of digital health across Botswana and the region.', 'Dr. Kabelo Leonard Mauco (PhD), Secretary General', 'assets/img/slide-kabelo-mauco.jpg'],
    ];

    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->string('focus', 10)->nullable()->after('image_path'); // left, right; empty = centre
        });

        // Slides whose text an admin has changed keep their poster, so no name gets lost.
        foreach (self::LEADERS as $poster => [$subtitle, $name, $photo]) {
            DB::table('slides')->where('image_path', $poster)->where('subtitle', $subtitle)
                ->update(['image_path' => $photo, 'subtitle' => $name, 'focus' => 'right']);
        }
    }

    public function down(): void
    {
        foreach (self::LEADERS as $poster => [$subtitle, $name, $photo]) {
            DB::table('slides')->where('image_path', $photo)->where('subtitle', $name)
                ->update(['image_path' => $poster, 'subtitle' => $subtitle]);
        }
        Schema::table('slides', fn (Blueprint $table) => $table->dropColumn('focus'));
    }
};
