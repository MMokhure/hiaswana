<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_proxies')->default(2); // proxies one member may hold
        });

        Schema::create('ballots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('kind', 20);                       // motion, election
            $table->unsignedTinyInteger('seats')->default(1);  // elections: positions to fill
            $table->string('threshold', 20)->default('simple'); // motions: simple, two_thirds
            $table->string('status', 20)->default('draft');    // draft, open, closed
            $table->boolean('allow_online')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ballot_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ballot_id')->constrained()->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('manual_votes')->default(0); // counted in the room (hands / paper)
        });

        // Secret ballot: a vote row has no member, no timestamp and a random id.
        // All choices of one voter share a random ballot_key, nothing more.
        Schema::create('ballot_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('ballot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ballot_option_id')->constrained()->cascadeOnDelete();
            $table->uuid('ballot_key');
            $table->index('ballot_id');
        });

        // Who has voted (to stop double voting), kept apart from what they voted.
        Schema::create('ballot_voters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ballot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('cast_by_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('via', 20); // online, proxy
            $table->timestamp('created_at')->nullable();
            $table->unique(['ballot_id', 'member_id']);
        });

        Schema::create('proxies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grantor_member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('holder_member_id')->constrained('members')->cascadeOnDelete();
            $table->text('instructions')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['meeting_id', 'grantor_member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxies');
        Schema::dropIfExists('ballot_voters');
        Schema::dropIfExists('ballot_votes');
        Schema::dropIfExists('ballot_options');
        Schema::dropIfExists('ballots');
        Schema::table('meetings', fn (Blueprint $table) => $table->dropColumn('max_proxies'));
    }
};
