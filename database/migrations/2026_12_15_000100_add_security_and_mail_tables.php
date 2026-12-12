<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->text('two_factor_secret')->nullable();          // encrypted
            $table->text('two_factor_recovery_codes')->nullable();  // encrypted JSON of hashes
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('last_login_ip', 45)->nullable();
        });

        Schema::create('email_logs', function (Blueprint $table) {
            $table->id();
            $table->text('recipients');
            $table->string('subject')->nullable();
            $table->string('status', 20); // sent, failed
            $table->text('error')->nullable();
            $table->string('source', 60)->nullable(); // compose, notification, broadcast…
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->index('created_at');
        });

        // SMTP connection and security settings. Not shown on the generic settings
        // screens: they have their own pages (Email Settings, Users).
        $rows = [
            ['mail_enabled', 'Send through SMTP', '0'],
            ['mail_host', 'SMTP host', ''],
            ['mail_port', 'SMTP port', '587'],
            ['mail_encryption', 'Encryption', 'tls'],
            ['mail_username', 'SMTP username', ''],
            ['mail_password', 'SMTP password (encrypted)', ''],
            ['mail_from_address', 'From address', ''],
            ['mail_from_name', 'From name', 'HIASWANA'],
        ];
        foreach ($rows as $i => [$key, $label, $value]) {
            DB::table('settings')->updateOrInsert(['key' => $key], [
                'group' => 'mail', 'label' => $label, 'value' => $value, 'type' => 'text', 'sort_order' => $i,
            ]);
        }
        DB::table('settings')->updateOrInsert(['key' => 'require_2fa'], [
            'group' => 'security', 'label' => 'Require two-factor authentication for all admins', 'value' => '0', 'type' => 'checkbox', 'sort_order' => 0,
        ]);
        Cache::forget('site_settings');
    }

    public function down(): void
    {
        DB::table('settings')->whereIn('group', ['mail', 'security'])->delete();
        Cache::forget('site_settings');
        Schema::dropIfExists('email_logs');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_active', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'last_login_at', 'last_login_ip']);
        });
    }
};
