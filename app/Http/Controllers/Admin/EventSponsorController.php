<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSponsor;
use Illuminate\Http\Request;

class EventSponsorController extends Controller
{
    public function store(Request $request, Event $event)
    {
        $data = $request->validateWithBag('sponsor', [
            'name'  => ['required', 'string', 'max:255'],
            'level' => ['required', 'in:' . implode(',', array_keys(EventSponsor::LEVELS))],
            'logo'  => ['required', 'image', 'max:2048'],
        ]);
        $data['logo'] = $request->file('logo')->store('sponsors', 'public');
        $event->sponsors()->create($data);

        return redirect()->to(route('admin.events.edit', $event) . '#sponsors')->with('success', 'Sponsor added.');
    }

    public function destroy(Event $event, EventSponsor $sponsor)
    {
        $sponsor->delete();

        return redirect()->to(route('admin.events.edit', $event) . '#sponsors')->with('success', 'Sponsor removed.');
    }
}
