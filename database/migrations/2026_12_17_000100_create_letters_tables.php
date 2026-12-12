<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->boolean('for_members')->default(true); // needs a member to fill in placeholders
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('letters', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->nullable()->unique(); // set when issued: HIA/LTR/2026/001
            $table->unsignedSmallInteger('year')->nullable();
            $table->unsignedInteger('sequence')->nullable();
            $table->string('status', 12)->default('draft'); // draft, issued, void
            $table->foreignId('letter_template_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained()->nullOnDelete();
            $table->date('letter_date');
            $table->string('recipient_name');
            $table->text('recipient_address')->nullable();   // title, organisation, address lines
            $table->string('recipient_email')->nullable();
            $table->string('salutation')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->string('closing', 60)->default('Yours sincerely,');
            $table->string('signatory_name')->nullable();
            $table->string('signatory_title')->nullable();
            $table->string('cc')->nullable();
            $table->string('verification_token', 40)->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('issued_at')->nullable();
            $table->unsignedInteger('download_count')->default(0);
            $table->timestamp('last_downloaded_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->string('emailed_to')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->string('void_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'letter_date']);
        });

        $now = now();
        $templates = [
            [
                'name' => 'Letter of good standing',
                'description' => 'Confirms membership and that fees are paid up.',
                'subject' => 'Letter of Good Standing: {name}',
                'body' => "This letter serves to confirm that {name} is a registered {category} member of the Health Informatics Association of Botswana (HIASWANA), membership number {membership_number}.\n\n{first_name} has been a member since {member_since}. Their membership is currently {standing}, with the current membership period valid until {valid_until}.\n\nShould you require any further information, please do not hesitate to contact the Secretariat.",
                'for_members' => true,
            ],
            [
                'name' => 'Letter of recommendation',
                'description' => 'Supports a member applying for a job, study or programme.',
                'subject' => 'Letter of Recommendation: {name}',
                'body' => "It is my pleasure to recommend {name}, a {category} member of the Health Informatics Association of Botswana (membership number {membership_number}) since {member_since}.\n\n[Describe the member's contribution to the Association and the field of health informatics.]\n\nWe are confident that {first_name} will be a valuable addition to your [organisation / programme], and we recommend them without reservation.",
                'for_members' => true,
            ],
            [
                'name' => 'Introduction letter',
                'description' => 'Introduces a member representing HIASWANA.',
                'subject' => 'Introduction: {name}',
                'body' => "This letter serves to introduce {name} ({membership_number}), a member of the Health Informatics Association of Botswana.\n\n{first_name} has been authorised to [state the purpose, e.g. represent the Association at / collect information for] on behalf of HIASWANA.\n\nWe would be grateful for any assistance you are able to provide.",
                'for_members' => true,
            ],
            [
                'name' => 'Invitation letter',
                'description' => 'Invites a guest, speaker or partner to an event.',
                'subject' => 'Invitation: [event name]',
                'body' => "On behalf of the Health Informatics Association of Botswana, I am pleased to invite you to [event name], taking place on [date] at [venue].\n\n[Describe the event and the role you would like the recipient to play.]\n\nKindly confirm your attendance by [date]. We look forward to your participation.",
                'for_members' => false,
            ],
            [
                'name' => 'Acknowledgement letter',
                'description' => 'Thanks a partner, sponsor or donor.',
                'subject' => 'Acknowledgement and Thanks',
                'body' => "On behalf of the Health Informatics Association of Botswana, I would like to sincerely thank you for [describe the support or contribution].\n\nYour support helps us advance digital health and health informatics in Botswana.\n\nWe look forward to continued collaboration.",
                'for_members' => false,
            ],
            [
                'name' => 'Blank letter',
                'description' => 'Start from an empty letter on the letterhead.',
                'subject' => '',
                'body' => '',
                'for_members' => false,
            ],
        ];
        foreach ($templates as $i => $t) {
            DB::table('letter_templates')->insert($t + ['is_active' => true, 'sort_order' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('letters');
        Schema::dropIfExists('letter_templates');
    }
};
