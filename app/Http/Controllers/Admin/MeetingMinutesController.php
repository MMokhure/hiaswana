<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Meeting;
use App\Support\Branding;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MeetingMinutesController extends Controller
{
    public function edit(Meeting $meeting)
    {
        $template = $meeting->minutes ?? $this->template($meeting);

        return view('admin.meetings.minutes', compact('meeting', 'template'));
    }

    public function update(Request $request, Meeting $meeting)
    {
        $data = $request->validate([
            'minutes' => ['required', 'string', 'max:200000'],
            'approve' => ['nullable', 'boolean'],
        ]);

        $approve = $request->boolean('approve');
        $meeting->update([
            'minutes'             => $data['minutes'],
            'minutes_status'      => $approve ? 'approved' : 'draft',
            'minutes_approved_at' => $approve ? ($meeting->minutes_approved_at ?? now()) : null,
        ]);

        return redirect()->route('admin.meetings.minutes.edit', $meeting)
            ->with('success', $approve ? 'Minutes saved and marked as approved.' : 'Draft minutes saved.');
    }

    public function agendaPdf(Meeting $meeting)
    {
        return Pdf::loadView('pdf.agenda', ['meeting' => $meeting, 'logo' => Branding::logoDataUri()])
            ->setPaper('a4')->stream('agenda-' . Str::slug($meeting->title) . '.pdf');
    }

    public function pdf(Meeting $meeting)
    {
        abort_if(blank($meeting->minutes), 404);
        return self::minutesPdf($meeting)->stream('minutes-' . Str::slug($meeting->title) . '.pdf');
    }

    /** Saves the minutes PDF to the document library. */
    public function publish(Request $request, Meeting $meeting)
    {
        abort_unless($meeting->minutes_status === 'approved', 422, 'Approve the minutes before publishing them.');
        $data = $request->validate(['visibility' => ['required', 'in:' . implode(',', array_keys(Document::VISIBILITY))]]);

        $bytes = self::minutesPdf($meeting)->output();
        $path = 'documents/' . Str::uuid() . '.pdf';
        Storage::disk('local')->put($path, $bytes);

        $existing = $meeting->documents()->where('category', 'minutes')->first();
        $old = $existing?->file_path;
        Document::updateOrCreate(['id' => $existing?->id], [
            'title'         => 'Minutes: ' . $meeting->title,
            'category'      => 'minutes',
            'description'   => $meeting->typeLabel() . ' held on ' . $meeting->starts_at->format('d F Y') . '.',
            'document_date' => $meeting->starts_at->toDateString(),
            'visibility'    => $data['visibility'],
            'file_path'     => $path,
            'original_name' => 'minutes-' . Str::slug($meeting->title) . '.pdf',
            'mime_type'     => 'application/pdf',
            'size'          => strlen($bytes),
            'meeting_id'    => $meeting->id,
            'uploaded_by'   => $request->user()?->id,
        ]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('success', 'Minutes published to the document library' . ($data['visibility'] === 'public' ? ' and the public Documents page.' : ' (internal).'));
    }

    public static function minutesPdf(Meeting $meeting)
    {
        $present = $meeting->invitations()->with('member')->whereNotNull('checked_in_at')->get()
            ->sortBy(fn ($i) => $i->member?->surname . ' ' . $i->member?->name);
        $apologies = $meeting->invitations()->with('member')->where('rsvp_status', 'declined')->whereNull('checked_in_at')->get();
        $ballots = method_exists($meeting, 'ballots') ? $meeting->ballots()->where('status', 'closed')->with('options')->get() : collect();

        return Pdf::loadView('pdf.minutes', [
            'meeting'   => $meeting,
            'present'   => $present,
            'apologies' => $apologies,
            'ballots'   => $ballots,
            'logo'      => Branding::logoDataUri(),
        ])->setPaper('a4');
    }

    private function template(Meeting $meeting): string
    {
        $lines = [];
        foreach ($meeting->agendaItems() ?: ['Opening', 'Matters discussed', 'Closing'] as $n => $item) {
            $lines[] = ($n + 1) . '. ' . strtoupper($item);
            $lines[] = '';
            $lines[] = '';
        }
        $lines[] = 'The meeting closed at __:__.';

        return implode("\n", $lines);
    }
}
