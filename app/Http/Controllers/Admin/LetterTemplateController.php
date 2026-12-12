<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterTemplate;
use Illuminate\Http\Request;

class LetterTemplateController extends Controller
{
    public function index()
    {
        return view('admin.letters.templates', [
            'templates'    => LetterTemplate::withCount('letters')->orderBy('sort_order')->orderBy('name')->get(),
            'placeholders' => Letter::PLACEHOLDERS,
        ]);
    }

    public function store(Request $request)
    {
        LetterTemplate::create($this->validated($request) + ['sort_order' => (int) LetterTemplate::max('sort_order') + 1]);

        return back()->with('success', 'Template added.');
    }

    public function update(Request $request, LetterTemplate $template)
    {
        $template->update($this->validated($request));

        return back()->with('success', 'Template saved.');
    }

    public function destroy(LetterTemplate $template)
    {
        $template->delete(); // letters keep their text; their template link is cleared

        return back()->with('success', 'Template deleted. Letters already written from it are not affected.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'subject'     => ['nullable', 'string', 'max:255'],
            'body'        => ['nullable', 'string', 'max:20000'],
        ]);

        $body = $data['body'] ?? '';

        return array_merge($data, [
            'subject'     => $data['subject'] ?? '',
            'body'        => \App\Support\RichText::isHtml($body) ? \App\Support\RichText::clean($body) : $body,
            'for_members' => $request->boolean('for_members'),
            'is_active'   => $request->boolean('is_active'),
        ]);
    }
}
