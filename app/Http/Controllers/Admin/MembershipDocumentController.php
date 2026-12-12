<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\MembershipDocumentsMail;
use App\Models\Letter;
use App\Models\Member;
use App\Support\Branding;
use App\Support\Qr;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class MembershipDocumentController extends Controller
{
    /** Full membership register as a PDF, honouring the list page's filters. */
    public function listPdf(Request $request)
    {
        $search   = $request->get('search');
        $category = $request->get('category');
        $standing = $request->get('standing');

        $query = Member::approved()->orderBy('membership_number');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('surname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%")
                  ->orWhere('organization', 'like', "%{$search}%");
            });
        }
        if ($category) {
            $query->where('category', $category);
        }
        if ($standing === 'active') {
            $query->inGoodStanding();
        } elseif ($standing === 'expired') {
            $query->audience('expired');
        }

        $members     = $query->get();
        $activeCount = $members->filter->isMembershipActive()->count();
        $filterLabel = collect([
            $category,
            $standing === 'active' ? 'In good standing' : ($standing === 'expired' ? 'Expired / unpaid' : null),
            $search ? "Search: {$search}" : null,
        ])->filter()->implode(', ');

        return Pdf::loadView('pdf.membership-list', [
            'members'     => $members,
            'activeCount' => $activeCount,
            'filterLabel' => $filterLabel,
            'logo'        => Branding::logoDataUri(),
        ])->setPaper('a4', 'landscape')
          ->download('hiaswana-membership-list-' . now()->format('Y-m-d') . '.pdf');
    }

    public function card(Request $request, Member $member)
    {
        $this->ensureApproved($member);
        $pdf = static::cardPdf($member);

        return $request->boolean('inline')
            ? $pdf->stream($this->filename($member, 'card'))
            : $pdf->download($this->filename($member, 'card'));
    }

    public function letter(Request $request, Member $member)
    {
        $this->ensureApproved($member);
        $letter = Letter::confirmationFor($member);
        $letter->recordDownload();
        $pdf = static::letterPdf($member, $letter);

        return $request->boolean('inline')
            ? $pdf->stream($this->filename($member, 'confirmation-letter'))
            : $pdf->download($this->filename($member, 'confirmation-letter'));
    }

    public function send(Member $member)
    {
        $this->ensureApproved($member);
        $letter = Letter::confirmationFor($member);
        Mail::to($member->email)->send(new MembershipDocumentsMail($member));
        $letter->recordEmail($member->email);

        return back()->with('success', "Membership card and confirmation letter emailed to {$member->email}.");
    }

    public static function cardPdf(Member $member)
    {
        return Pdf::loadView('pdf.card', [
            'member' => $member,
            'logo'   => Branding::logoDataUri(),
            'qr'     => Qr::dataUri($member->verificationUrl()),
        ])->setPaper([0, 0, 242.65, 153.07]); // 85.6mm x 54mm (ID-1 card)
    }

    /** The confirmation letter. Each one is recorded in the letter register (see Letter::confirmationFor). */
    public static function letterPdf(Member $member, ?Letter $letter = null)
    {
        return Pdf::loadView('pdf.letter', static::letterData($member, $letter ?? Letter::confirmationFor($member)))->setPaper('a4');
    }

    public static function letterData(Member $member, Letter $letter): array
    {
        return [
            'member' => $member,
            'letter' => $letter,
            'logo'   => Branding::logoDataUri(),
            'qr'     => Qr::dataUri($member->verificationUrl(), 4),
            'signature' => $letter->signatureDataUri(),
        ];
    }

    private function filename(Member $member, string $doc): string
    {
        return 'hiaswana-' . $doc . '-' . $member->fileSafeNumber() . '.pdf';
    }

    private function ensureApproved(Member $member): void
    {
        abort_unless($member->status === 'approved' && $member->membership_number, 422,
            'Documents are only available for approved members with a membership number.');
    }
}
