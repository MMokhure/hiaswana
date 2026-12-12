<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\ComposedMail;
use App\Models\EmailLog;
use App\Models\Member;
use App\Models\Setting;
use App\Support\MailConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

class EmailController extends Controller
{
    public const MAX_RECIPIENTS = 50;

    /** Sent log. */
    public function index(Request $request)
    {
        $logs = EmailLog::with('user')
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w->where('recipients', 'like', "%{$term}%")->orWhere('subject', 'like', "%{$term}%")))
            ->latest('created_at')->latest('id')
            ->paginate(30)->withQueryString();

        return view('admin.email.index', [
            'logs'      => $logs,
            'connected' => MailConfig::connected(),
            'transport' => MailConfig::describe(),
            'failed30'  => EmailLog::where('status', 'failed')->where('created_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    public function create(Request $request)
    {
        $preset = [];
        if ($request->member && ($m = Member::find($request->member))) {
            $preset[] = $m->email;
        }
        foreach ((array) $request->input('to', []) as $e) {
            if (filter_var($e, FILTER_VALIDATE_EMAIL)) {
                $preset[] = $e;
            }
        }

        return view('admin.email.create', [
            'preset'    => array_values(array_unique($preset)),
            'members'   => Member::whereNotNull('email')->where('email', '!=', '')->orderBy('name')->get(['id', 'name', 'surname', 'email', 'membership_number', 'status']),
            'connected' => MailConfig::connected(),
            'transport' => MailConfig::describe(),
            'max'       => self::MAX_RECIPIENTS,
        ]);
    }

    public function send(Request $request)
    {
        $request->merge(['to' => collect((array) $request->input('to'))
            ->flatMap(fn ($v) => preg_split('/[\s,;]+/', (string) $v))
            ->map(fn ($e) => strtolower(trim($e)))->filter()->unique()->values()->all()]);

        $data = $request->validate([
            'to'            => ['required', 'array', 'min:1', 'max:' . self::MAX_RECIPIENTS],
            'to.*'          => ['email'],
            'subject'       => ['required', 'string', 'max:200'],
            'body'          => ['required', 'string', 'max:20000'],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240', 'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,jpg,jpeg,png'],
            'reply_to_me'   => ['nullable', 'boolean'],
        ], [
            'to.required' => 'Add at least one recipient.',
            'to.max'      => 'You can send to at most ' . self::MAX_RECIPIENTS . ' people at once. Use Broadcasts for larger groups.',
            'to.*.email'  => ':input is not a valid email address.',
        ]);

        $files = collect($request->file('attachments', []))->map(fn ($f) => [
            'name' => $f->getClientOriginalName(),
            'data' => file_get_contents($f->getRealPath()),
            'mime' => $f->getMimeType(),
        ])->all();

        $user = $request->user();
        $members = Member::whereIn('email', $data['to'])->get()->keyBy(fn ($m) => strtolower($m->email));
        $sent = 0;
        $failed = [];

        // One email per person, so recipients never see each other's addresses.
        foreach ($data['to'] as $email) {
            $name = optional($members->get($email))->name;
            $body = str_replace('{name}', $name ?: 'colleague', $data['body']);
            try {
                Mail::to($email)->send(new ComposedMail(
                    $data['subject'], $body, $files,
                    $request->boolean('reply_to_me') ? $user->email : null, $user->name,
                ));
                $sent++;
            } catch (\Throwable $e) {
                $failed[] = $email;
                EmailLog::record($email, $data['subject'], 'failed', 'compose', $e->getMessage());
            }
        }

        if ($failed && ! $sent) {
            return back()->withInput()->withErrors(['to' => 'The email could not be sent. ' . (MailConfig::connected() ? 'Check the Sent log for the error.' : 'Email is not connected yet: set it up under Email Settings.')]);
        }

        $msg = $sent === 1 ? 'Email sent.' : "Email sent to {$sent} recipients.";
        if ($failed) {
            $msg .= ' Failed for: ' . implode(', ', $failed) . '.';
        }
        if (! MailConfig::connected()) {
            $msg .= ' Note: email is not connected, so it was only written to the log.';
        }

        $back = $request->input('return_to');

        return ($back && str_starts_with($back, url('/admin')) ? redirect($back) : redirect()->route('admin.email.index'))
            ->with($failed ? 'error' : 'success', $msg);
    }

    // ── Connection settings ─────────────────────────────────────────────────

    public function settings()
    {
        return view('admin.email.settings', [
            's'           => fn (string $k, string $d = '') => setting($k, $d),
            'hasPassword' => setting('mail_password') !== '',
            'passwordOk'  => setting('mail_password') === '' || MailConfig::password() !== null,
            'transport'   => MailConfig::describe(),
            'connected'   => MailConfig::connected(),
            'lastTest'    => EmailLog::where('source', 'test')->latest('id')->first(),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'mail_enabled'      => ['nullable', 'boolean'],
            'mail_host'         => ['required_if:mail_enabled,1', 'nullable', 'string', 'max:255', 'regex:/^[A-Za-z0-9.\-]+$/'],
            'mail_port'         => ['required_if:mail_enabled,1', 'nullable', 'integer', 'between:1,65535'],
            'mail_encryption'   => ['required', 'in:tls,ssl,none'],
            'mail_username'     => ['nullable', 'string', 'max:255'],
            'mail_password'     => ['nullable', 'string', 'max:255'],
            'clear_password'    => ['nullable', 'boolean'],
            'mail_from_address' => ['required_if:mail_enabled,1', 'nullable', 'email', 'max:255'],
            'mail_from_name'    => ['nullable', 'string', 'max:100'],
        ], ['mail_host.regex' => 'Enter just the server name, for example smtp.hostinger.com.']);

        $values = [
            'mail_enabled'      => $request->boolean('mail_enabled') ? '1' : '0',
            'mail_host'         => trim((string) ($data['mail_host'] ?? '')),
            'mail_port'         => (string) ($data['mail_port'] ?? ''),
            'mail_encryption'   => $data['mail_encryption'],
            'mail_username'     => trim((string) ($data['mail_username'] ?? '')),
            'mail_from_address' => (string) ($data['mail_from_address'] ?? ''),
            'mail_from_name'    => (string) ($data['mail_from_name'] ?? ''),
        ];
        // The password is stored encrypted with APP_KEY and never shown again.
        // A blank box keeps the current one.
        if ($request->boolean('clear_password')) {
            $values['mail_password'] = '';
        } elseif (filled($data['mail_password'] ?? null)) {
            $values['mail_password'] = Crypt::encryptString($data['mail_password']);
        }

        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value, 'group' => 'mail', 'label' => $key, 'type' => 'text']);
        }
        Setting::flush();
        MailConfig::reload();

        return redirect()->route('admin.email.settings')->with('success', $values['mail_enabled'] === '1'
            ? 'Email settings saved. Send a test email to check the connection.'
            : 'Email settings saved. The portal connection is off, so the .env mail settings are used.');
    }

    public function test(Request $request)
    {
        $data = $request->validate(['test_to' => ['required', 'email']]);

        try {
            $mail = new ComposedMail(
                'HIASWANA portal: test email',
                "This is a test email from the HIASWANA admin portal.\n\nIf you can read this, the email connection works.\n\nSent through: " . MailConfig::describe() . "\nSent by: " . $request->user()->name . ' at ' . now()->format('d M Y H:i'),
            );
            $mail->logSource = 'test';
            Mail::to($data['test_to'])->send($mail);
        } catch (\Throwable $e) {
            EmailLog::record($data['test_to'], 'HIASWANA portal: test email', 'failed', 'test', $e->getMessage());

            return back()->withInput()->with('error', 'The test email failed: ' . self::explain($e->getMessage()));
        }

        if (! MailConfig::connected()) {
            return back()->with('error', 'Email is not connected, so the test message was only written to the log. Fill in the SMTP details above and switch the connection on.');
        }

        return back()->with('success', "Test email sent to {$data['test_to']}. If it does not arrive within a few minutes, check the spam folder.");
    }

    /** Turn common SMTP errors into advice. */
    public static function explain(string $error): string
    {
        $hint = match (true) {
            str_contains($error, '535') || stripos($error, 'authentication') !== false || stripos($error, 'Username and Password not accepted') !== false
                => 'The username or password was not accepted. For Gmail or Microsoft 365, use an app password.',
            stripos($error, 'Connection could not be established') !== false || stripos($error, 'timed out') !== false || stripos($error, 'getaddrinfo') !== false
                => 'Could not reach the server. Check the host and port, and the encryption (465 uses SSL, 587 uses TLS).',
            stripos($error, 'certificate') !== false || stripos($error, 'SSL') !== false || stripos($error, 'TLS') !== false
                => 'A secure connection could not be made. Try the other encryption option for this port.',
            stripos($error, 'sender') !== false || str_contains($error, '553') || str_contains($error, '550')
                => 'The server refused the sender. The From address usually must be the same mailbox as the username.',
            default => null,
        };

        return trim(($hint ? $hint . ' ' : '') . 'Server said: ' . mb_substr($error, 0, 300));
    }
}
