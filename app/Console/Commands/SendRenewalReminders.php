<?php

namespace App\Console\Commands;

use App\Mail\NoticeMail;
use App\Models\Member;
use App\Support\Notifier;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Emails approved members whose membership is about to expire or has lapsed.
 *
 * Each member gets at most one reminder per threshold per expiry date. If a
 * run is missed, the next run catches up with the most relevant reminder only
 * (e.g. 5 days before expiry sends the 7-day reminder, not the 30-day one too).
 */
class SendRenewalReminders extends Command
{
    protected $signature = 'members:remind {--dry-run : List who would be emailed without sending}';

    protected $description = 'Send membership renewal reminders before and after expiry';

    public function handle(): int
    {
        if (! Notifier::enabled('renewal_reminders_enabled')) {
            $this->info('Renewal reminders are switched off in settings.');
            return self::SUCCESS;
        }

        $before = $this->days('renewal_reminder_days_before', '30,7');
        $after  = $this->days('renewal_reminder_days_after', '1,30');
        $today  = Carbon::today();
        $sent   = 0;

        $members = Member::approved()->whereNotNull('membership_expires_at')
            ->whereDate('membership_expires_at', '<=', $today->copy()->addDays(max($before ?: [0])))
            ->whereDate('membership_expires_at', '>=', $today->copy()->subDays(max($after ?: [0]) + 14))
            ->get();

        foreach ($members as $member) {
            $expires  = $member->membership_expires_at->copy()->startOfDay();
            $daysLeft = (int) $today->diffInDays($expires, false);

            if ($daysLeft >= 0) {
                $due = collect($before)->filter(fn ($d) => $daysLeft <= $d)->min();
                $kind = $due !== null ? "before_{$due}" : null;
            } else {
                $due = collect($after)->filter(fn ($d) => -$daysLeft >= $d)->max();
                $kind = $due !== null ? "after_{$due}" : null;
            }

            if (! $kind || $this->alreadySent($member, $kind)) {
                continue;
            }

            if ($this->option('dry-run')) {
                $this->line("Would send {$kind} to {$member->email} (expires {$expires->toDateString()})");
                continue;
            }

            if (Notifier::send($member->email, $this->mail($member, $daysLeft))) {
                DB::table('membership_reminders')->insert([
                    'member_id' => $member->id, 'kind' => $kind,
                    'expires_on' => $expires->toDateString(), 'sent_at' => now(),
                ]);
                $sent++;
            }
        }

        $this->info("Sent {$sent} renewal reminder(s).");
        return self::SUCCESS;
    }

    private function alreadySent(Member $member, string $kind): bool
    {
        return DB::table('membership_reminders')
            ->where('member_id', $member->id)->where('kind', $kind)
            ->whereDate('expires_on', $member->membership_expires_at->toDateString())
            ->exists();
    }

    /** @return array<int,int> */
    private function days(string $key, string $default): array
    {
        return collect(explode(',', setting($key, $default)))
            ->map(fn ($d) => (int) trim($d))->filter(fn ($d) => $d > 0)->unique()->values()->all();
    }

    private function mail(Member $member, int $daysLeft): NoticeMail
    {
        $date = $member->membership_expires_at->format('d F Y');
        $fee  = Member::feeCurrency() . ' ' . number_format($member->annualFee(), 2);

        if ($daysLeft >= 0) {
            $subject = $daysLeft === 0 ? 'Your HIASWANA membership expires today' : "Your HIASWANA membership expires in {$daysLeft} day" . ($daysLeft === 1 ? '' : 's');
            $lead = "Your membership ({$member->membership_number}) is valid until {$date}. Renew now to stay in good standing, keep your voting rights at General Meetings and continue receiving member benefits.";
        } else {
            $subject = 'Your HIASWANA membership has expired';
            $lead = "Your membership ({$member->membership_number}) expired on {$date}. Renew to restore your good standing and voting rights.";
        }

        return new NoticeMail(
            subjectLine: $subject,
            greeting: "Dear {$member->name},",
            paragraphs: [
                $lead,
                "The annual fee for {$member->category} members is {$fee}. You can pay online or by bank transfer using the details on our membership page. Please use your membership number as the payment reference.",
                'If you have already paid, thank you. You can reply to this email with your proof of payment.',
            ],
            facts: ['Membership number' => (string) $member->membership_number, 'Expiry date' => $date, 'Renewal fee' => $fee],
            button: ['Renew my membership', url('/membership') . '#payment'],
            kind: 'renewal_reminder',
        );
    }
}
