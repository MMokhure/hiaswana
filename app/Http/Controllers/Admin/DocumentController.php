<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Meeting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    private const MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,odt,ods,txt,csv,jpg,jpeg,png';

    public function index(Request $request)
    {
        $q = Document::with('meeting', 'uploader')->orderByDesc('document_date')->orderByDesc('id');
        if ($c = $request->get('category')) {
            $q->where('category', $c);
        }
        if ($v = $request->get('visibility')) {
            $q->where('visibility', $v);
        }
        if ($s = $request->get('search')) {
            $q->where(fn ($w) => $w->where('title', 'like', "%{$s}%")->orWhere('description', 'like', "%{$s}%"));
        }

        return view('admin.documents.index', ['documents' => $q->paginate(30)->withQueryString()]);
    }

    public function create(Request $request)
    {
        return view('admin.documents.form', [
            'document' => new Document(['visibility' => 'internal', 'category' => $request->get('category', 'other'), 'document_date' => today(), 'meeting_id' => $request->get('meeting_id')]),
            'meetings' => Meeting::latest('starts_at')->get(['id', 'title', 'starts_at']),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, true);
        $file = $request->file('file');

        Document::create($data + [
            'file_path'     => $file->store('documents', 'local'),
            'original_name' => $file->getClientOriginalName(),
            'mime_type'     => $file->getMimeType(),
            'size'          => $file->getSize(),
            'uploaded_by'   => $request->user()?->id,
        ]);

        return redirect()->route('admin.documents.index')->with('success', 'Document uploaded.');
    }

    public function edit(Document $document)
    {
        return view('admin.documents.form', [
            'document' => $document,
            'meetings' => Meeting::latest('starts_at')->get(['id', 'title', 'starts_at']),
        ]);
    }

    public function update(Request $request, Document $document)
    {
        $data = $this->validated($request, false);

        if ($file = $request->file('file')) {
            $old = $document->file_path;
            $data += [
                'file_path'     => $file->store('documents', 'local'),
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ];
            Storage::disk('local')->delete($old);
        }
        $document->update($data);

        return redirect()->route('admin.documents.index')->with('success', 'Document updated.');
    }

    public function destroy(Document $document)
    {
        $document->delete();
        return redirect()->route('admin.documents.index')->with('success', 'Document deleted.');
    }

    public function download(Document $document)
    {
        return $document->download();
    }

    private function validated(Request $request, bool $fileRequired): array
    {
        return $request->validate([
            'title'         => ['required', 'string', 'max:255'],
            'category'      => ['required', 'in:' . implode(',', array_keys(Document::CATEGORIES))],
            'description'   => ['nullable', 'string', 'max:2000'],
            'document_date' => ['nullable', 'date'],
            'visibility'    => ['required', 'in:' . implode(',', array_keys(Document::VISIBILITY))],
            'meeting_id'    => ['nullable', 'exists:meetings,id'],
            'file'          => [$fileRequired ? 'required' : 'nullable', 'file', 'mimes:' . self::MIMES, 'max:20480'],
        ]);
    }
}
