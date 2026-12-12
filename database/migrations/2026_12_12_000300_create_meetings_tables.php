<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('type', 20)->default('agm'); // agm, sgm, general, workshop
            $table->text('description')->nullable();
            $table->string('venue')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('rsvp_deadline')->nullable();
            $table->string('status', 20)->default('open'); // draft, open, closed
            $table->timestamps();
        });

        Schema::create('meeting_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('token', 40)->unique();
            $table->timestamp('invited_at')->nullable();
            $table->string('rsvp_status', 20)->default('pending'); // pending, attending, declined
            $table->timestamp('rsvp_at')->nullable();
            $table->string('rsvp_note', 500)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->foreignId('checked_in_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['meeting_id', 'member_id']);
            $table->index(['meeting_id', 'rsvp_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_invitations');
        Schema::dropIfExists('meetings');
    }
};
