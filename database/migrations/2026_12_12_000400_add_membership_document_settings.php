<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $settings = [
        ['key' => 'doc_org_name',        'label' => 'Organisation Name (letterhead)', 'value' => 'Health Informatics Association of Botswana (HIASWANA)', 'type' => 'text', 'sort_order' => 1],
        ['key' => 'doc_org_address',     'label' => 'Letterhead Address',             'value' => "P.O. Box 0000\nGaborone, Botswana", 'type' => 'textarea', 'sort_order' => 2],
        ['key' => 'doc_signatory_name',  'label' => 'Signatory Name',                 'value' => 'The Secretary General', 'type' => 'text', 'sort_order' => 3],
        ['key' => 'doc_signatory_title', 'label' => 'Signatory Title',                'value' => 'Secretary General, HIASWANA', 'type' => 'text', 'sort_order' => 4],
        ['key' => 'doc_letter_body',     'label' => 'Confirmation Letter Body',       'value' => 'We are pleased to confirm that you are a registered member of the Health Informatics Association of Botswana. As a member you are entitled to participate in the activities of the Association, attend and vote at General Meetings (subject to your membership category and the Constitution), and access member resources and events.', 'type' => 'textarea', 'sort_order' => 5],
        ['key' => 'doc_card_footer',     'label' => 'Membership Card Footer',         'value' => 'This card remains the property of HIASWANA. Scan the QR code to verify.', 'type' => 'text', 'sort_order' => 6],
        ['key' => 'mail_signoff',        'label' => 'Email Sign-off',                 'value' => "Kind regards,\nHIASWANA Secretariat", 'type' => 'textarea', 'sort_order' => 7],
    ];

    public function up(): void
    {
        foreach ($this->settings as $setting) {
            DB::table('settings')->updateOrInsert(['key' => $setting['key']], $setting + ['group' => 'documents']);
        }
        Cache::forget('site_settings'); // settings are cached forever; make the new keys visible
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', array_column($this->settings, 'key'))->delete();
        Cache::forget('site_settings');
    }
};
