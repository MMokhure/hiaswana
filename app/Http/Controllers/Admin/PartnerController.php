<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PartnerController extends Controller
{
    public function index()
    {
        return view('admin.partners.index', ['partners' => Partner::orderByDesc('announced_on')->paginate(15)]);
    }

    public function create()
    {
        return view('admin.partners.form', ['partner' => new Partner(['status' => 'published'])]);
    }

    public function store(Request $request)
    {
        Partner::create($this->validated($request, new Partner()));

        return redirect()->route('admin.partners.index')->with('success', 'Partner added.');
    }

    public function edit(Partner $partner)
    {
        return view('admin.partners.form', compact('partner'));
    }

    public function update(Request $request, Partner $partner)
    {
        $partner->update($this->validated($request, $partner));

        return redirect()->route('admin.partners.index')->with('success', 'Partner updated.');
    }

    public function destroy(Partner $partner)
    {
        $this->deleteImage($partner);
        $partner->delete();

        return redirect()->route('admin.partners.index')->with('success', 'Partner deleted.');
    }

    private function validated(Request $request, Partner $partner): array
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'headline'     => ['nullable', 'string', 'max:255'],
            'description'  => ['nullable', 'string', 'max:2000'],
            'announced_on' => ['nullable', 'date'],
            'link_url'     => ['nullable', 'url:http,https', 'max:500'],
            'image'        => ['nullable', 'image', 'max:2048'],
            'status'       => ['required', 'in:draft,published'],
        ]);
        unset($data['image']);

        if ($request->hasFile('image')) {
            $this->deleteImage($partner);
            $data['image'] = $request->file('image')->store('partners', 'public');
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($partner);
            $data['image'] = null;
        }

        return $data;
    }

    private function deleteImage(Partner $partner): void
    {
        if ($partner->image) {
            Storage::disk('public')->delete($partner->image);
        }
    }
}
