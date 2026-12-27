<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Short log of bot submissions turned away (kept 90 days).
        Schema::create('blocked_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('form', 40);
            $table->string('reason', 40);
            $table->string('ip', 45)->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_submissions');
    }
};
