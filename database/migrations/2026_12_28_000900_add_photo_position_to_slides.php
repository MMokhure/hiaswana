<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Replaces "keep left/right in view" with the exact position and zoom an admin sets by dragging the photo. */
return new class extends Migration
{
    private const FOCUS = ['left' => 16, 'right' => 82];

    public function up(): void
    {
        Schema::table('slides', function (Blueprint $table) {
            $table->unsignedSmallInteger('position_x')->default(50); // 0 = left edge, 100 = right edge
            $table->unsignedSmallInteger('position_y')->default(0);  // 0 = top edge, 100 = bottom edge
            $table->unsignedSmallInteger('zoom')->default(100);      // percent
        });
        foreach (self::FOCUS as $side => $x) {
            DB::table('slides')->where('focus', $side)->update(['position_x' => $x]);
        }
        Schema::table('slides', fn (Blueprint $table) => $table->dropColumn('focus'));
    }

    public function down(): void
    {
        Schema::table('slides', fn (Blueprint $table) => $table->string('focus', 10)->nullable());
        DB::table('slides')->where('position_x', '<', 35)->update(['focus' => 'left']);
        DB::table('slides')->where('position_x', '>', 65)->update(['focus' => 'right']);
        Schema::table('slides', fn (Blueprint $table) => $table->dropColumn(['position_x', 'position_y', 'zoom']));
    }
};
