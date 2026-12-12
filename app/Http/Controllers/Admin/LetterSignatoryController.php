<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LetterSignatory;
use App\Support\SignatureImage;
use Illuminate\Http\Request;

/** The people who sign letters, each with their signature. */
class LetterSignatoryController extends Controller
{
    public function index()
    {
        return view('admin.letters.signatories', [
            'signatories' => LetterSignatory::withCount('letters')->orderByDesc('is_default')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $signatory = LetterSignatory::create($this->validated($request) + ['updated_by' => $request->user()->id]);
        $this->saveImage($request, $signatory);
        if ($request->boolean('is_default') || LetterSignatory::count() === 1) {
            $signatory->makeDefault();
        }

        return back()->with('success', "{$signatory->name} added.");
    }

    public function update(Request $request, LetterSignatory $signatory)
    {
        $signatory->update($this->validated($request) + ['updated_by' => $request->user()->id]);
        if ($request->boolean('remove_signature') && ! $request->hasFile('signature')) {
            \Illuminate\Support\Facades\Storage::disk('local')->delete((string) $signatory->signature_path);
            $signatory->update(['signature_path' => null]);
        }
        $this->saveImage($request, $signatory);
        if ($request->boolean('is_default')) {
            $signatory->makeDefault();
        }

        return back()->with('success', "{$signatory->name} saved. Letters already written keep the signature they were signed with.");
    }

    public function destroy(LetterSignatory $signatory)
    {
        $signatory->delete();

        return back()->with('success', "{$signatory->name} removed. Letters already signed keep their signature.");
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'title'     => ['nullable', 'string', 'max:255'],
            'signature' => ['nullable', ...SignatureImage::RULES],
        ]);

        return ['name' => $data['name'], 'title' => $data['title'] ?? null];
    }

    private function saveImage(Request $request, LetterSignatory $signatory): void
    {
        if ($request->hasFile('signature')) {
            $signatory->replaceSignature(SignatureImage::process($request->file('signature')));
        }
    }
}
