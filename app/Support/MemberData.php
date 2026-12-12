<?php

namespace App\Support;

use App\Models\Donation;
use App\Models\Member;
use App\Models\OnlinePayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Data-subject requests: export everything held on one member, or
 * anonymise them while keeping the financial records the law requires.
 */
class MemberData
{
    /** Builds a ZIP (data.json, README.txt and uploaded files). Returns its temporary path. */
    public static function export(Member $member): string
    {
        $member->load('payments');
        $disk = Storage::disk('public');

        $data = [
            'exported_at'  => now()->toIso8601String(),
            'organisation' => setting('doc_org_name', 'Health Informatics Association of Botswana (HIASWANA)'),
            'member'       => $member->makeVisible($member->getHidden())->attributesToArray(),
            'payments'     => $member->payments->map->attributesToArray()->all(),
            'donations'    => Donation::where('member_id', $member->id)
                ->orWhere(fn ($q) => $member->email ? $q->where('donor_email', $member->email) : $q->whereRaw('1 = 0'))
                ->get()->map->attributesToArray()->all(),
            'online_payments' => OnlinePayment::where('member_id', $member->id)
                ->orWhere(fn ($q) => $member->email ? $q->where('payer_email', $member->email) : $q->whereRaw('1 = 0'))
                ->get()->map(fn ($o) => collect($o->attributesToArray())->except('gateway_data')->all())->all(),
            'meeting_invitations' => DB::table('meeting_invitations')
                ->join('meetings', 'meetings.id', '=', 'meeting_invitations.meeting_id')
                ->where('meeting_invitations.member_id', $member->id)
                ->select('meetings.title as meeting', 'meetings.starts_at', 'meeting_invitations.*')
                ->get()->map(fn ($r) => collect((array) $r)->except(['token'])->all())->all(),
            'renewal_reminders_sent' => DB::table('membership_reminders')->where('member_id', $member->id)
                ->get(['kind', 'expires_on', 'sent_at'])->map(fn ($r) => (array) $r)->all(),
        ];
        foreach (self::extraSources($member) as $key => $rows) {
            $data[$key] = $rows;
        }

        $path = tempnam(sys_get_temp_dir(), 'member-export-');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('data.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('README.txt', implode("\n", [
            'Personal data held by ' . $data['organisation'],
            'About: ' . $member->full_name . ($member->membership_number ? ' (' . $member->membership_number . ')' : ''),
            'Exported: ' . now()->format('d F Y H:i'),
            '',
            'data.json  - every record held about you: application, membership, payments,',
            '             donations, online payments, meeting invitations and reminders.',
            'files/     - documents you uploaded (e.g. proof of payment).',
            '',
            'To correct or delete your data contact ' . setting('contact_email', 'info@hiaswana.co.bw') . '.',
        ]));
        foreach (self::files($member) as $file) {
            if ($disk->exists($file)) {
                $zip->addFromString('files/' . basename($file), $disk->get($file));
            }
        }
        $zip->close();

        return $path;
    }

    /** Uploaded files that belong to the member (application and payment proofs). */
    public static function files(Member $member): array
    {
        return collect([$member->payment_proof])
            ->merge($member->payments()->pluck('payment_proof'))
            ->filter()->unique()->values()->all();
    }

    public static function deleteFiles(array $paths): void
    {
        if ($paths) {
            Storage::disk('public')->delete($paths);
        }
    }

    /**
     * Removes personal data but keeps the member row, payments and receipts
     * (financial records). The member drops out of all member lists.
     */
    public static function anonymise(Member $member): void
    {
        $files = self::files($member);

        DB::transaction(function () use ($member) {
            $member->payments()->update(['payment_proof' => null, 'reference' => null, 'notes' => null]);
            Donation::where('member_id', $member->id)->update([
                'donor_name' => 'Former member', 'donor_email' => null, 'donor_phone' => null, 'organisation' => null, 'notes' => null,
            ]);
            OnlinePayment::where('member_id', $member->id)->update([
                'payer_name' => 'Former member', 'payer_email' => 'anonymised@invalid.invalid', 'gateway_data' => null,
            ]);
            DB::table('membership_reminders')->where('member_id', $member->id)->delete();

            $member->forceFill([
                'name'                  => 'Former member',
                'surname'               => null,
                'identification_number' => null,
                'nationality'           => null,
                'residential_address'   => null,
                'postal_address'        => null,
                'email'                 => "anonymised-{$member->id}@invalid.invalid",
                'phone'                 => null,
                'organization'          => null,
                'motivation'            => null,
                'notes'                 => null,
                'payment_proof'         => null,
                'consent_ip'            => null,
                'verification_token'    => Str::random(40),
                'status'                => 'withdrawn',
                'anonymised_at'         => now(),
            ])->save();
        });

        self::deleteFiles($files);
    }

    /** Hook for later modules (e.g. voting, proxies) to add their records. */
    protected static function extraSources(Member $member): array
    {
        $out = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('proxies')) {
            $out['proxies'] = DB::table('proxies')->where('grantor_member_id', $member->id)
                ->orWhere('holder_member_id', $member->id)->get()->map(fn ($r) => (array) $r)->all();
        }
        if (\Illuminate\Support\Facades\Schema::hasTable('ballot_voters')) {
            // Only the fact of voting is stored against a member; the vote itself is anonymous.
            $out['ballots_voted_in'] = DB::table('ballot_voters')->join('ballots', 'ballots.id', '=', 'ballot_voters.ballot_id')
                ->where('ballot_voters.member_id', $member->id)->get(['ballots.title', 'ballot_voters.created_at as voted_at'])
                ->map(fn ($r) => (array) $r)->all();
        }

        return $out;
    }
}
