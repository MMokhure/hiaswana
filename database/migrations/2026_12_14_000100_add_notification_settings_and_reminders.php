<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $settings = [
        ['key' => 'notify_admin_emails',          'label' => 'Admin notification emails (comma separated; blank = contact email)', 'value' => '', 'type' => 'text', 'sort_order' => 1],
        ['key' => 'email_application_received',   'label' => 'Email applicants when their application is received', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 2],
        ['key' => 'email_admin_new_application',  'label' => 'Email admins about new applications', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 3],
        ['key' => 'email_admin_new_payment',      'label' => 'Email admins about new payments and proofs', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 4],
        ['key' => 'email_on_approval',            'label' => 'Email welcome pack (card + letter) on approval', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 5],
        ['key' => 'email_on_rejection',           'label' => 'Email applicants when an application is rejected', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 6],
        ['key' => 'email_payment_receipt',        'label' => 'Email a PDF receipt when a payment is verified', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 7],
        ['key' => 'renewal_reminders_enabled',    'label' => 'Send automatic renewal reminders', 'value' => '1', 'type' => 'checkbox', 'sort_order' => 8],
        ['key' => 'renewal_reminder_days_before', 'label' => 'Remind this many days before expiry (comma separated)', 'value' => '30,7', 'type' => 'text', 'sort_order' => 9],
        ['key' => 'renewal_reminder_days_after',  'label' => 'Remind this many days after expiry (comma separated)', 'value' => '1,30', 'type' => 'text', 'sort_order' => 10],
    ];

    public function up(): void
    {
        foreach ($this->settings as $setting) {
            DB::table('settings')->updateOrInsert(['key' => $setting['key']], $setting + ['group' => 'notifications']);
        }
        Cache::forget('site_settings');

        Schema::create('membership_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20);          // before_30, after_1, ...
            $table->date('expires_on');          // the expiry date the reminder was about
            $table->timestamp('sent_at');
            $table->unique(['member_id', 'kind', 'expires_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_reminders');
        DB::table('settings')->whereIn('key', array_column($this->settings, 'key'))->delete();
        Cache::forget('site_settings');
    }
};
