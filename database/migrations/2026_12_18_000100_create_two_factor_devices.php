<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Each authenticator (phone, tablet, password manager) has its own secret,
        // so one can be removed without affecting the others.
        Schema::create('two_factor_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->text('secret'); // encrypted
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        // Existing set-ups become the first device (the secret is copied still encrypted).
        foreach (DB::table('users')->whereNotNull('two_factor_secret')->whereNotNull('two_factor_confirmed_at')->get() as $u) {
            DB::table('two_factor_devices')->insert([
                'user_id' => $u->id, 'name' => 'Authenticator app', 'secret' => $u->two_factor_secret,
                'created_at' => $u->two_factor_confirmed_at, 'updated_at' => now(),
            ]);
            DB::table('users')->where('id', $u->id)->update(['two_factor_secret' => null]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('two_factor_devices')->orderBy('id')->get()->unique('user_id') as $d) {
            DB::table('users')->where('id', $d->user_id)->update(['two_factor_secret' => $d->secret]);
        }
        Schema::dropIfExists('two_factor_devices');
    }
};
