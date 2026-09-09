<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            ['group' => 'pages', 'key' => 'membership_fee_currency', 'label' => 'Membership Fee Currency', 'value' => 'BWP', 'type' => 'text', 'sort_order' => 81],
            ['group' => 'pages', 'key' => 'membership_fee_professional', 'label' => 'Professional Annual Fee', 'value' => '500', 'type' => 'text', 'sort_order' => 82],
            ['group' => 'pages', 'key' => 'membership_fee_student', 'label' => 'Student Annual Fee', 'value' => '150', 'type' => 'text', 'sort_order' => 83],
            ['group' => 'pages', 'key' => 'membership_fee_associate', 'label' => 'Associate Annual Fee', 'value' => '300', 'type' => 'text', 'sort_order' => 84],
            ['group' => 'pages', 'key' => 'membership_fee_institutional', 'label' => 'Institutional Annual Fee', 'value' => '2000', 'type' => 'text', 'sort_order' => 85],
            ['group' => 'pages', 'key' => 'membership_period_years', 'label' => 'Membership Period (years)', 'value' => '1', 'type' => 'text', 'sort_order' => 86],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(['key' => $setting['key']], $setting);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'membership_fee_currency',
            'membership_fee_professional',
            'membership_fee_student',
            'membership_fee_associate',
            'membership_fee_institutional',
            'membership_period_years',
        ])->delete();
    }
};
