<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People who sign letters, each with an uploaded signature.
        Schema::create('letter_signatories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->string('signature_path')->nullable();
            $table->boolean('is_default')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Each letter keeps its own copy of the signature, so later changes never alter an issued letter.
        Schema::table('letters', function (Blueprint $table) {
            $table->foreignId('letter_signatory_id')->nullable()->after('signatory_title')->constrained('letter_signatories')->nullOnDelete();
            $table->string('signature_path')->nullable()->after('letter_signatory_id');
        });
    }

    public function down(): void
    {
        Schema::table('letters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('letter_signatory_id');
            $table->dropColumn('signature_path');
        });
        Schema::dropIfExists('letter_signatories');
    }
};
