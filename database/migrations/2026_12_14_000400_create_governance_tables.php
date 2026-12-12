<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('committee_members', function (Blueprint $table) {
            $table->date('term_start')->nullable()->after('role');
            $table->date('term_end')->nullable()->after('term_start');
        });

        Schema::table('meetings', function (Blueprint $table) {
            $table->text('agenda')->nullable();
            $table->longText('minutes')->nullable();
            $table->string('minutes_status', 20)->default('none'); // none, draft, approved
            $table->timestamp('minutes_approved_at')->nullable();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category', 40);          // constitution, minutes, financial, policy, report, other
            $table->text('description')->nullable();
            $table->date('document_date')->nullable();
            $table->string('visibility', 20)->default('internal'); // public, members, internal
            $table->string('file_path');              // on the private "local" disk
            $table->string('original_name');
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('meeting_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['visibility', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['agenda', 'minutes', 'minutes_status', 'minutes_approved_at']);
        });
        Schema::table('committee_members', function (Blueprint $table) {
            $table->dropColumn(['term_start', 'term_end']);
        });
    }
};
