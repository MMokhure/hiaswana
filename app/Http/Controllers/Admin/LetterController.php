<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NoticeMail;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\Member;
use App\Support\Notifier;
use Illuminate\Http\Request;

class LetterController extends Controller
{
    /** Register of every letter written in the portal. */
    public function index(Request $request)
    {
        $letters = Letter::with(['member', 'creator', 'issuer', 'template'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->template, fn ($q, $t) => $t === Letter::KIND_CONFIRMATION
                ? $q->where('kind', Letter::KIND_CONFIRMATION)
                : $q->where('letter_template_id', $t))
            ->when($request->year, fn ($q, $y) => $q->whereYear('letter_date', $y))
            ->when($request->q, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('reference', 'like', "%{$term}%")
                ->orWhere('recipient_name', 'like', "%{$term}%")
                ->orWhere('subject', 'like', "%{$term}%")))
            ->orderByRaw("case when status = 'draft' then 0 else 1 end")
            ->latest('letter_date')->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.letters.index', [
            'letters'   => $letters,
            'templates' => LetterTemplate::orderBy('sort_order')->get(['id', 'name']),
            'years'     => Letter::selectRaw('distinct year')->whereNotNull('year')->orderByDesc('year')->pluck('year'),
            'counts'    => [
                'issued' => Letter::where('status', 'issued')->whereYear('letter_date', now()->year)->count(),
                'drafts' => Letter::where('status', 'draft')->count(),
                'void'   => Letter::where('status', 'void')->count(),
                'emailed' => Letter::whereNotNull('emailed_at')->whereYear('letter_date', now()->year)->count(),
                'confirmations' => Letter::where('kind', Letter::KIND_CONFIRMATION)->where('status', 'issued')->whereYear('letter_date', now()->year)->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        $template = $request->template ? LetterTemplate::find($request->template) : null;
        $member = $request->member ? Member::find($request->member) : null;

        $letter = new Letter([
            'letter_template_id' => $template?->id,
            'member_id'          => $member?->id,
            'letter_date'        => now(),
            'recipient_name'     => $member?->full_name ?? '',
            'recipient_address'  => Letter::defaultRecipientAddress($member),
            'recipient_email'    => $member?->email,
            'salutation'         => Letter::defaultSalutation($member),
            'subject'            => $template?->subject ?? '',
            'body'               => $template?->body ?? '',
            'closing'            => 'Yours sincerely,',
            'signatory_name'     => setting('doc_signatory_name', 'The Secretary General'),
            'signatory_title'    => setting('doc_signatory_title', 'Secretary General, HIASWANA'),
        ]);

        return $this->form($letter);
    }

    public function store(Request $request)
    {
        $letter = new Letter($this->validated($request) + ['created_by' => $request->user()->id]);
        $letter->save();

        return $this->afterSave($request, $letter);
    }

    public function show(Letter $letter)
    {
        $letter->load(['member', 'creator', 'issuer', 'voider', 'template']);

        return view('admin.letters.show', ['letter' => $letter]);
    }

    public function edit(Letter $letter)
    {
        abort_unless($letter->isDraft(), 403, 'Issued letters cannot be changed. Duplicate it to write a new version.');

        return $this->form($letter);
    }

    public function update(Request $request, Letter $letter)
    {
        abort_unless($letter->isDraft(), 403);
        $letter->update($this->validated($request));

        return $this->afterSave($request, $letter);
    }

    /** Preview the letter as typed, without saving. */
    public function preview(Request $request)
    {
        $letter = new Letter($this->validated($request, preview: true));
        $letter->id = 0;

        return $letter->pdf(preview: true)->stream('preview.pdf');
    }

    public function issue(Request $request, Letter $letter)
    {
        abort_unless($letter->isDraft(), 403);
        if ($missing = $letter->unfilledPlaceholders()) {
            return redirect()->route('admin.letters.edit', $letter)
                ->with('error', 'Saved as a draft. Before issuing, choose a member or remove these placeholders: ' . implode(', ', $missing));
        }
        $letter->issue($request->user()->id);

        return redirect()->route('admin.letters.show', $letter)->with('success', "Letter issued with reference {$letter->reference}.");
    }

    public function pdf(Request $request, Letter $letter)
    {
        // Web-page version for the preview on the letter's own page (works on phones too).
        if ($request->boolean('html')) {
            $request->attributes->set('allow_same_origin_frame', true);

            return response($letter->screenHtml());
        }

        // The preview shown on the letter's own page is not counted.
        if (! $letter->isDraft() && ! $request->boolean('view')) {
            $letter->recordDownload();
        }
        $pdf = $letter->pdf();

        return $request->boolean('inline') ? $pdf->stream($letter->fileName()) : $pdf->download($letter->fileName());
    }

    public function email(Request $request, Letter $letter)
    {
        abort_unless($letter->isIssued(), 403, 'Only issued letters can be emailed.');
        $data = $request->validate([
            'to'      => ['required', 'email'],
            'message' => ['nullable', 'string', 'max:3000'],
        ]);

        $sent = Notifier::send($data['to'], new NoticeMail(
            subjectLine: "{$letter->subject} ({$letter->reference})",
            greeting: $letter->salutation ?: 'Dear Sir/Madam,',
            paragraphs: array_filter([
                $data['message'] ?: 'Please find attached a letter from the Health Informatics Association of Botswana.',
                "Reference: {$letter->reference}. You can confirm the letter is genuine with the QR code printed on it.",
            ]),
            pdfs: [$letter->fileName() => fn () => $letter->pdf()->output()],
            kind: 'letter',
        ));

        if (! $sent) {
            return back()->with('error', 'The letter could not be emailed. Check Email → Sent log for the reason.');
        }
        $letter->recordEmail($data['to']);

        return back()->with('success', "Letter {$letter->reference} emailed to {$data['to']}.");
    }

    public function void(Request $request, Letter $letter)
    {
        abort_unless($letter->isIssued(), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $letter->void($request->user()->id, $data['reason']);

        return back()->with('success', "Letter {$letter->reference} is now void. Anyone checking it online will see that it was withdrawn.");
    }

    public function duplicate(Request $request, Letter $letter)
    {
        abort_if($letter->isConfirmation(), 403, 'Confirmation letters are produced from the member\'s page.');
        $copy = $letter->replicate([
            'reference', 'year', 'sequence', 'status', 'verification_token', 'issued_by', 'issued_at', 'download_count',
            'last_downloaded_at', 'emailed_at', 'emailed_to', 'voided_by', 'voided_at', 'void_reason',
        ]);
        $copy->letter_date = now();
        $copy->created_by = $request->user()->id;
        $copy->save();

        return redirect()->route('admin.letters.edit', $copy)->with('success', 'A new draft was made from ' . ($letter->reference ?? 'the draft') . '. Edit it and issue when ready.');
    }

    public function destroy(Letter $letter)
    {
        abort_unless($letter->isDraft(), 403, 'Issued letters are kept on record. Void it instead.');
        $letter->delete();

        return redirect()->route('admin.letters.index')->with('success', 'Draft deleted.');
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    private function form(Letter $letter)
    {
        return view('admin.letters.form', [
            'letter'    => $letter,
            'templates' => LetterTemplate::active()->get(),
            'members'   => Member::whereIn('status', ['approved', 'pending'])->orderBy('name')
                ->get(['id', 'name', 'surname', 'email', 'membership_number', 'organization', 'postal_address', 'residential_address', 'status']),
        ]);
    }

    private function validated(Request $request, bool $preview = false): array
    {
        $data = $request->validate([
            'letter_template_id' => ['nullable', 'exists:letter_templates,id'],
            'member_id'          => ['nullable', 'exists:members,id'],
            'letter_date'        => ['required', 'date'],
            'recipient_name'     => [$preview ? 'nullable' : 'required', 'string', 'max:255'],
            'recipient_address'  => ['nullable', 'string', 'max:1000'],
            'recipient_email'    => ['nullable', 'email', 'max:255'],
            'salutation'         => ['nullable', 'string', 'max:255'],
            'subject'            => [$preview ? 'nullable' : 'required', 'string', 'max:255'],
            'body'               => [$preview ? 'nullable' : 'required', 'string', 'max:20000'],
            'closing'            => ['nullable', 'string', 'max:60'],
            'signatory_name'     => ['nullable', 'string', 'max:255'],
            'signatory_title'    => ['nullable', 'string', 'max:255'],
            'cc'                 => ['nullable', 'string', 'max:255'],
        ]);
        $data['body'] = \App\Support\RichText::isHtml($data['body'] ?? '') ? \App\Support\RichText::clean($data['body']) : ($data['body'] ?? '');
        if (! $preview && \App\Support\RichText::isEmpty($data['body'])) {
            throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Write the text of the letter.']);
        }
        $data['recipient_name'] = $data['recipient_name'] ?? '';
        $data['subject'] = $data['subject'] ?? '';
        $data['body'] = $data['body'] ?? '';
        $data['closing'] = $data['closing'] ?: 'Yours sincerely,';

        return $data;
    }

    private function afterSave(Request $request, Letter $letter)
    {
        if ($request->input('action') === 'issue') {
            return $this->issue($request, $letter->fresh());
        }

        return redirect()->route('admin.letters.show', $letter)->with('success', 'Draft saved. Issue it when it is ready to send.');
    }
}
