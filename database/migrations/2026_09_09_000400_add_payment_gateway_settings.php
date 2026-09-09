<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $settings = [
            ['group' => 'payment', 'key' => 'payment_gateway_enabled',      'label' => 'Enable Online Payment Link',   'value' => '1',                                          'type' => 'checkbox', 'sort_order' => 1],
            ['group' => 'payment', 'key' => 'payment_gateway_name',        'label' => 'Gateway Display Name',          'value' => 'PayGate PayLink',                            'type' => 'text',     'sort_order' => 2],
            ['group' => 'payment', 'key' => 'payment_gateway_link',        'label' => 'Payment Link URL',              'value' => 'https://paylink.paygate.co.za/?p1=7Y5THIA',  'type' => 'url',      'sort_order' => 3],
            ['group' => 'payment', 'key' => 'payment_gateway_instructions','label' => 'Payer Instructions',            'value' => 'You will be asked for a Reference Number (use your Full Name + Phone Number), your Email Address, and the Amount (BWP) before completing payment.', 'type' => 'textarea', 'sort_order' => 4],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->updateOrInsert(['key' => $setting['key']], $setting);
        }
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('key', [
            'payment_gateway_enabled',
            'payment_gateway_name',
            'payment_gateway_link',
            'payment_gateway_instructions',
        ])->delete();
    }
};
