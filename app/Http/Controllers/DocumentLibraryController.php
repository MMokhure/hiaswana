<?php

namespace App\Http\Controllers;

use App\Models\Document;

class DocumentLibraryController extends Controller
{
    public function index()
    {
        $groups = Document::public()->orderByDesc('document_date')->orderByDesc('id')->get()
            ->groupBy('category')
            ->sortBy(fn ($docs, $cat) => array_search($cat, array_keys(Document::CATEGORIES), true));

        return view('documents', compact('groups'));
    }

    public function download(Document $document)
    {
        abort_unless($document->visibility === 'public', 404);
        return $document->download();
    }
}
