<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Contact details printed on the letterhead (from the official HIASWANA letterhead).
        foreach ([
            ['key' => 'doc_email', 'label' => 'Letterhead Email', 'value' => 'hiaswana@gmail.com', 'type' => 'email', 'sort_order' => 2],
            ['key' => 'doc_phone', 'label' => 'Letterhead Phone', 'value' => '+267 71786953', 'type' => 'tel', 'sort_order' => 2],
        ] as $s) {
            if (! DB::table('settings')->where('key', $s['key'])->exists()) {
                DB::table('settings')->insert($s + ['group' => 'documents', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
        // Replace the placeholder address only; an address someone already typed in is kept.
        DB::table('settings')->where('key', 'doc_org_address')
            ->where(fn ($q) => $q->whereNull('value')->orWhere('value', '')->orWhere('value', 'like', 'P.O. Box 0000%'))
            ->update(['value' => "P O Box 423 AAD, POSO HOUSE\nGaborone, Botswana"]);

        if (! DB::table('letter_templates')->where('name', 'AGM invitation')->exists()) {
            DB::table('letter_templates')->insert([
                'name' => 'AGM invitation',
                'description' => 'Invites members to the Annual General Meeting.',
                'subject' => 'Invitation to the Annual General Meeting (AGM)',
                'body' => '<p class="ql-align-justify">On behalf of the leadership of the Health Informatics Association of Botswana (HIASWANA), we are pleased to invite you to the Association’s upcoming <strong>Annual General Meeting (AGM)</strong> scheduled as follows:</p>'
                    . '<ul><li><strong>Date:</strong> [day, date]</li><li><strong>Venue:</strong> [venue, or To be confirmed]</li><li><strong>Participation:</strong> Hybrid – physical and virtual attendance.</li></ul>'
                    . '<p class="ql-align-justify">The AGM will provide an important opportunity for members to come together to review the Association’s activities and progress, consider key matters relating to its governance and strategic direction, and deliberate on priorities for the year ahead.</p>'
                    . '<p class="ql-align-justify">Your participation and contribution are important to the continued growth and sustainability of HIASWANA. We therefore encourage all members to make every effort to attend.</p>'
                    . '<h4>Registration and Attendance Confirmation</h4>'
                    . '<p class="ql-align-justify">A registration link will be shared with members in [month] to facilitate confirmation of attendance for both physical and virtual participation. Members are kindly requested to complete the registration process once the link is circulated.</p>'
                    . '<p>For any further enquiries or clarification, please contact:</p>'
                    . '<p><strong>[Contact person]</strong><br>Email: [email address]</p>'
                    . '<p class="ql-align-justify">We look forward to your participation and to engaging with you as we continue advancing health informatics practice, research, education and innovation in Botswana.</p>',
                'for_members' => false,
                'is_active' => true,
                'sort_order' => (int) DB::table('letter_templates')->max('sort_order') + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', ['doc_email', 'doc_phone'])->delete();
        DB::table('letter_templates')->where('name', 'AGM invitation')->delete();
        Cache::forget('site_settings');
    }
};
