<?php

namespace Tests\Feature;

use App\Mail\ComposedMail;
use App\Mail\NoticeMail;
use App\Models\EmailLog;
use App\Models\Member;
use App\Models\Setting;
use App\Models\User;
use App\Support\MailConfig;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SecurityAndEmailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['is_admin' => true, 'email' => 'admin@example.com', 'password' => 'Password123']);
    }

    private function withTwoFactor(User $user): string
    {
        $secret = Totp::generateSecret();
        $user->addTwoFactorDevice('My phone', $secret);

        return $secret;
    }

    private function currentCode(string $secret): string
    {
        return Totp::code($secret, intdiv(time(), 30));
    }

    // ── Sign-in, 2FA and password reset ─────────────────────────────────────

    public function test_login_without_two_factor_records_last_login(): void
    {
        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotNull($this->admin->fresh()->last_login_at);
    }

    public function test_login_with_two_factor_needs_a_valid_code_and_codes_cannot_be_replayed(): void
    {
        $secret = $this->withTwoFactor($this->admin);

        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertRedirect(route('admin.two-factor'));
        $this->assertGuest();

        $this->post(route('admin.two-factor.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->currentCode($secret);
        $this->post(route('admin.two-factor.verify'), ['code' => $code])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);

        // The same code cannot be used for a second sign-in.
        $this->post(route('admin.logout'));
        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123']);
        $this->post(route('admin.two-factor.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_once(): void
    {
        $this->withTwoFactor($this->admin);
        $codes = $this->admin->regenerateRecoveryCodes();

        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123']);
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => $codes[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
        $this->assertCount(7, $this->admin->fresh()->two_factor_recovery_codes);

        $this->post(route('admin.logout'));
        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123']);
        $this->post(route('admin.two-factor.verify'), ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_deactivated_admin_cannot_sign_in_and_is_signed_out(): void
    {
        $this->admin->update(['is_active' => false]);
        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_password_reset_by_email(): void
    {
        Mail::fake();

        // Unknown addresses get the same answer, so accounts cannot be discovered.
        $this->post(route('admin.password.email'), ['email' => 'nobody@example.com'])->assertSessionHas('status');
        Mail::assertNothingSent();

        $this->post(route('admin.password.email'), ['email' => 'admin@example.com'])->assertSessionHas('status');
        $url = null;
        Mail::assertSent(NoticeMail::class, function (NoticeMail $m) use (&$url) {
            $url = $m->button[1] ?? null;
            return $m->hasTo('admin@example.com') && $m->kind === 'password_reset';
        });
        $this->assertNotNull($url);
        preg_match('#reset-password/([^?]+)#', $url, $mt);
        $token = $mt[1];

        $this->get($url)->assertOk()->assertSee('New password');

        $this->post(route('admin.password.update'), [
            'token' => $token, 'email' => 'admin@example.com', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('admin.password.update'), [
            'token' => $token, 'email' => 'admin@example.com', 'password' => 'NewSecret2026', 'password_confirmation' => 'NewSecret2026',
        ])->assertRedirect(route('admin.login'));

        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'NewSecret2026'])
            ->assertRedirect(route('admin.dashboard'));
    }

    // ── My account ──────────────────────────────────────────────────────────

    public function test_admin_can_turn_on_two_factor_from_my_account(): void
    {
        $this->actingAs($this->admin)->get(route('admin.account'))->assertOk()->assertSee('Setup key');
        $secret = session('2fa_setup_secret');
        $this->assertNotEmpty($secret);

        $this->post(route('admin.account.2fa.enable'), ['code' => '123456'])->assertSessionHasErrors('code');
        $this->post(route('admin.account.2fa.enable'), ['code' => $this->currentCode($secret)])
            ->assertSessionHas('recovery_codes');

        $user = $this->admin->fresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertSame($secret, $user->twoFactorDevices()->first()->secret);
        $this->assertCount(8, $user->two_factor_recovery_codes);
        // The secret is encrypted in the database.
        $this->assertStringNotContainsString($secret, (string) \DB::table('two_factor_devices')->where('user_id', $user->id)->value('secret'));

        $this->get(route('admin.account'))->assertOk()->assertSee('Recovery codes left');
    }

    public function test_admin_can_add_and_remove_more_devices(): void
    {
        Cache::flush();
        $phone = $this->withTwoFactor($this->admin);
        $this->admin->regenerateRecoveryCodes();
        $this->actingAs($this->admin->fresh());

        $this->get(route('admin.account'))->assertOk()->assertSee('Linked devices')->assertSee('My phone')->assertSee('Add another device');
        $tablet = session('2fa_setup_secret');

        // Adding another device needs the password and a code from the new device.
        $this->post(route('admin.account.2fa.enable'), ['code' => $this->currentCode($tablet), 'device_name' => 'iPad', 'password' => 'wrong'])
            ->assertSessionHasErrors('password');
        $this->post(route('admin.account.2fa.enable'), ['code' => $this->currentCode($phone), 'device_name' => 'iPad', 'password' => 'Password123'])
            ->assertSessionHasErrors('code'); // code from the old phone does not link the new one
        $this->post(route('admin.account.2fa.enable'), ['code' => $this->currentCode($tablet), 'device_name' => 'iPad', 'password' => 'Password123'])
            ->assertSessionHasNoErrors()->assertSessionMissing('recovery_codes');
        $this->assertSame(['My phone', 'iPad'], $this->admin->twoFactorDevices()->pluck('name')->all());
        $this->assertCount(8, $this->admin->fresh()->two_factor_recovery_codes); // recovery codes kept

        // Either device signs in.
        $this->assertSame('iPad', $this->admin->fresh()->verifyTwoFactorCode($this->currentCode($tablet))?->name);
        Cache::flush(); // allow the same time step again
        $this->assertSame('My phone', $this->admin->fresh()->verifyTwoFactorCode($this->currentCode($phone))?->name);
        $this->assertNotNull($this->admin->twoFactorDevices()->where('name', 'My phone')->value('last_used_at'));

        // Remove the lost phone: its codes stop working, the iPad still works.
        $lost = $this->admin->twoFactorDevices()->where('name', 'My phone')->first();
        $this->delete(route('admin.account.2fa.devices.destroy', $lost), ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->delete(route('admin.account.2fa.devices.destroy', $lost), ['password' => 'Password123'])->assertSessionHasNoErrors();
        Cache::flush();
        $this->assertNull($this->admin->fresh()->verifyTwoFactorCode($this->currentCode($phone)));
        $this->assertTrue($this->admin->fresh()->hasTwoFactor());

        // Another admin's device cannot be removed.
        $other = User::factory()->create(['is_admin' => true]);
        $this->withTwoFactor($other);
        $this->delete(route('admin.account.2fa.devices.destroy', $other->twoFactorDevices()->first()), ['password' => 'Password123'])->assertNotFound();

        // Removing the last device turns two-factor off, unless it is required.
        Setting::updateOrCreate(['key' => 'require_2fa'], ['value' => '1', 'group' => 'security', 'type' => 'checkbox', 'label' => 'x']);
        Cache::forget('site_settings');
        $ipad = $this->admin->twoFactorDevices()->first();
        $this->delete(route('admin.account.2fa.devices.destroy', $ipad), ['password' => 'Password123'])->assertSessionHasErrors('password');
        Setting::where('key', 'require_2fa')->update(['value' => '0']);
        Cache::forget('site_settings');
        $this->delete(route('admin.account.2fa.devices.destroy', $ipad), ['password' => 'Password123'])->assertSessionHasNoErrors();
        $this->assertFalse($this->admin->fresh()->hasTwoFactor());

        $this->get(route('admin.users.index'))->assertOk()->assertSee('1 device');
    }

    public function test_sign_in_accepts_a_code_from_any_linked_device(): void
    {
        $this->withTwoFactor($this->admin);
        $second = Totp::generateSecret();
        $this->admin->addTwoFactorDevice('Work phone', $second);

        $this->post(route('admin.login.post'), ['email' => 'admin@example.com', 'password' => 'Password123'])->assertRedirect(route('admin.two-factor'));
        $this->post(route('admin.two-factor.verify'), ['code' => $this->currentCode($second)])->assertRedirect();
        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_existing_two_factor_moves_to_the_device_list(): void
    {
        $secret = Totp::generateSecret();
        \DB::table('users')->where('id', $this->admin->id)->update(['two_factor_secret' => encrypt($secret, false), 'two_factor_confirmed_at' => now()]);
        \DB::table('two_factor_devices')->delete();
        $migration = require database_path('migrations/2026_12_18_000100_create_two_factor_devices.php');
        \Schema::drop('two_factor_devices');
        $migration->up();

        $user = $this->admin->fresh();
        $this->assertTrue($user->hasTwoFactor());
        $this->assertSame('Authenticator app', $user->twoFactorDevices()->first()->name);
        $this->assertSame($secret, $user->twoFactorDevices()->first()->secret);
        $this->assertNull($user->two_factor_secret);
    }

    public function test_change_password_needs_current_password(): void
    {
        $this->actingAs($this->admin);
        $this->put(route('admin.account.password'), ['current_password' => 'wrong', 'password' => 'Another2026x', 'password_confirmation' => 'Another2026x'])
            ->assertSessionHasErrors('current_password');
        $this->put(route('admin.account.password'), ['current_password' => 'Password123', 'password' => 'Another2026x', 'password_confirmation' => 'Another2026x'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(\Hash::check('Another2026x', $this->admin->fresh()->password));
    }

    public function test_required_two_factor_sends_admins_to_set_it_up(): void
    {
        Setting::updateOrCreate(['key' => 'require_2fa'], ['value' => '1', 'group' => 'security', 'type' => 'checkbox', 'label' => 'x']);
        Cache::forget('site_settings');

        $this->actingAs($this->admin)->get(route('admin.dashboard'))->assertRedirect(route('admin.account'));
        $this->get(route('admin.account'))->assertOk();

        $this->withTwoFactor($this->admin);
        $this->actingAs($this->admin->fresh())->get(route('admin.dashboard'))->assertOk();
    }

    // ── User management ─────────────────────────────────────────────────────

    public function test_user_management(): void
    {
        Mail::fake();
        $this->actingAs($this->admin);

        $this->get(route('admin.users.index'))->assertOk()->assertSee('admin@example.com')->assertSee('Add administrator');

        // New admin without a password is emailed a link to choose one.
        $this->post(route('admin.users.store'), ['name' => 'Kago', 'email' => 'kago@example.com'])->assertSessionHasNoErrors();
        $kago = User::where('email', 'kago@example.com')->firstOrFail();
        $this->assertTrue($kago->is_admin);
        Mail::assertSent(NoticeMail::class, fn ($m) => $m->hasTo('kago@example.com') && $m->kind === 'password_reset');

        // Cannot lock yourself out.
        $this->post(route('admin.users.toggle', $this->admin))->assertSessionHasErrors('user');
        $this->delete(route('admin.users.destroy', $this->admin))->assertSessionHasErrors('user');

        $this->post(route('admin.users.toggle', $kago))->assertSessionHasNoErrors();
        $this->assertFalse($kago->fresh()->is_active);

        // Turning on "require 2FA" needs your own 2FA first.
        $this->post(route('admin.users.security'), ['require_2fa' => 1])->assertSessionHasErrors('user');

        $this->withTwoFactor($kago);
        $this->post(route('admin.users.reset-2fa', $kago))->assertSessionHasNoErrors();
        $this->assertFalse($kago->fresh()->hasTwoFactor());

        $this->delete(route('admin.users.destroy', $kago))->assertSessionHasNoErrors();
        $this->assertModelMissing($kago);
    }

    // ── Email connection and compose ────────────────────────────────────────

    public function test_email_settings_store_password_encrypted_and_apply_smtp(): void
    {
        $this->actingAs($this->admin)->get(route('admin.email.settings'))->assertOk()->assertSee('Not connected');

        $this->put(route('admin.email.settings.update'), [
            'mail_enabled' => '1', 'mail_host' => 'smtp.hostinger.com', 'mail_port' => 465, 'mail_encryption' => 'ssl',
            'mail_username' => 'info@hiaswana.org.bw', 'mail_password' => 'S3cret-pass', 'mail_from_address' => 'info@hiaswana.org.bw',
            'mail_from_name' => 'HIASWANA',
        ])->assertSessionHasNoErrors();

        $stored = Setting::where('key', 'mail_password')->value('value');
        $this->assertNotSame('S3cret-pass', $stored);
        $this->assertSame('S3cret-pass', Crypt::decryptString($stored));
        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.hostinger.com', config('mail.mailers.smtp.host'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('S3cret-pass', config('mail.mailers.smtp.password'));
        $this->assertSame('info@hiaswana.org.bw', config('mail.from.address'));

        // The password is never sent back to the browser; a blank box keeps it.
        $this->get(route('admin.email.settings'))->assertOk()->assertDontSee('S3cret-pass')->assertSee('Connected');
        $this->put(route('admin.email.settings.update'), [
            'mail_enabled' => '1', 'mail_host' => 'smtp.hostinger.com', 'mail_port' => 465, 'mail_encryption' => 'ssl',
            'mail_username' => 'info@hiaswana.org.bw', 'mail_password' => '', 'mail_from_address' => 'info@hiaswana.org.bw',
        ]);
        $this->assertSame('S3cret-pass', MailConfig::password());

        // Switching it off restores the .env mailer.
        $this->put(route('admin.email.settings.update'), ['mail_enabled' => '0', 'mail_encryption' => 'tls']);
        $this->assertSame('array', config('mail.default'));
    }

    public function test_generic_settings_form_cannot_overwrite_mail_settings(): void
    {
        Setting::updateOrCreate(['key' => 'mail_host'], ['value' => 'smtp.good.com', 'group' => 'mail', 'type' => 'text', 'label' => 'x']);
        $this->actingAs($this->admin)->put(route('admin.settings.update', 'general'), ['mail_host' => 'evil.example.com']);
        $this->assertSame('smtp.good.com', Setting::where('key', 'mail_host')->value('value'));
    }

    public function test_failed_test_email_is_explained_and_logged(): void
    {
        $this->actingAs($this->admin)->put(route('admin.email.settings.update'), [
            'mail_enabled' => '1', 'mail_host' => '127.0.0.1', 'mail_port' => 1, 'mail_encryption' => 'none',
            'mail_from_address' => 'info@hiaswana.org.bw',
        ])->assertSessionHasNoErrors();

        $this->post(route('admin.email.settings.test'), ['test_to' => 'me@example.com'])
            ->assertSessionHas('error', fn ($e) => str_contains($e, 'Could not reach the server'));
        $this->assertDatabaseHas('email_logs', ['status' => 'failed', 'source' => 'test', 'recipients' => 'me@example.com']);

        $this->get(route('admin.email.index', ['status' => 'failed']))->assertOk()->assertSee('Why this email failed');
    }

    public function test_compose_sends_one_copy_each_and_logs_them(): void
    {
        $member = Member::create(['name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional', 'status' => 'approved']);
        $this->actingAs($this->admin)->get(route('admin.email.create', ['member' => $member->id]))->assertOk()->assertSee('neo@example.com');

        $this->post(route('admin.email.send'), [
            'to' => ['neo@example.com', 'Other@Example.com, bad-address'],
            'subject' => 'Hello', 'body' => "Dear {name},\n\nSee attached.", 'reply_to_me' => 1,
        ])->assertSessionHasErrors();

        $this->post(route('admin.email.send'), [
            'to' => ['neo@example.com', 'Other@Example.com'],
            'subject' => 'Hello', 'body' => "Dear {name},\n\nSee attached.", 'reply_to_me' => 1,
            'attachments' => [UploadedFile::fake()->createWithContent('agenda.pdf', '%PDF-1.4 test')],
        ])->assertRedirect(route('admin.email.index'))->assertSessionHas('success');

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $this->assertCount(2, $sent);
        $first = $sent[0]->getOriginalMessage();
        $this->assertSame('neo@example.com', $first->getTo()[0]->getAddress());
        $this->assertCount(1, $first->getTo());
        $this->assertSame('admin@example.com', $first->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('Dear Neo', $first->getHtmlBody());
        $this->assertStringContainsString('Dear colleague', $sent[1]->getOriginalMessage()->getHtmlBody());
        $this->assertSame('agenda.pdf', $first->getAttachments()[0]->getFilename());

        $this->assertSame(2, EmailLog::where('source', 'compose')->where('status', 'sent')->count());
        $this->assertSame($this->admin->id, EmailLog::first()->user_id);
    }

    public function test_email_member_popup_returns_to_member_page(): void
    {
        $member = Member::create(['name' => 'Neo', 'surname' => 'Kgosi', 'email' => 'neo@example.com', 'category' => 'Professional', 'status' => 'pending']);
        $page = route('admin.members.show', $member);
        $this->actingAs($this->admin)->get($page)->assertOk()->assertSee('emailMemberModal')->assertSee('data-confirm=', false);

        $this->post(route('admin.email.send'), ['to' => ['neo@example.com'], 'subject' => 'Hi', 'body' => 'Hello {name}', 'return_to' => $page])
            ->assertRedirect($page);
        // Off-site return addresses are ignored.
        $this->post(route('admin.email.send'), ['to' => ['neo@example.com'], 'subject' => 'Hi', 'body' => 'x', 'return_to' => 'https://evil.example.com/admin'])
            ->assertRedirect(route('admin.email.index'));
    }

    public function test_automatic_emails_appear_in_sent_log(): void
    {
        \App\Support\Notifier::send('x@example.com', new NoticeMail('Auto notice', null, ['Body'], kind: 'approved'));
        $this->assertDatabaseHas('email_logs', ['recipients' => 'x@example.com', 'subject' => 'Auto notice', 'status' => 'sent', 'source' => 'approved']);
    }
}
