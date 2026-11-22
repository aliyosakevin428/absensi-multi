<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Models\EventType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class EventController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // dd(Event::get()->toArray());
        $this->pass('index event');

        $query = Event::with('event_types');

        if (!$this->user->hasAnyRole(['Admin', 'Superadmin'])) {
            $query->where('is_active', 1);
        }

        $query->orderByDesc('waktu_kegiatan')
              ->orderByDesc('id');

        return Inertia::render('event/index', [
            'eventses' => $query->paginate(10)->withQueryString(),
            'event_types' => EventType::get(),
            'permissions' => [
                'canAdd' => $this->user->can('create event'),
                'canShow' => $this->user->can('show event'),
                'canUpdate' => $this->user->can('update event'),
                'canDelete' => $this->user->can('delete event'),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEventRequest $request)
    {
        // dd($request->all());
        $this->pass('create event');
        $data = $request->validated();

        $data['radius_m'] = $data['radius_m'] ?? 100;

        $data['qr_token'] = Str::random(32);
        $data['is_active'] = false;

        Event::create($data);

        return redirect()->route('event.index')
            ->with('success', 'Event created successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Event $event)
    {
        $this->pass('show event');
        $event->load(['attendances']);

        return Inertia::render('event/show', [
            'event' => $event,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Event $event)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEventRequest $request, Event $event)
    {
        $this->pass('update event');

        $data = $request->validated();
        $data['radius_m'] = $data['radius_m'] ?? 100;

        $event->update($data);

        return redirect()->route('event.index')
            ->with('success', 'Event updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Event $event)
    {
        $this->pass('delete event');

        $event->delete();

        return redirect()->route('event.index')
            ->with('success', 'Event deleted successfully');
    }

    public function toggle(Request $request, Event $event)
    {
        $this->pass('update event');
    
        // hanya admin & superadmin
        if (! $request->user()->hasAnyRole(['Admin', 'Superadmin'])) {
            abort(403, 'Tidak punya akses');
        }
    
        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);
    
        $active = (bool) $validated['is_active'];
    
        DB::transaction(function () use ($event, $active) {
            if ($active && empty($event->qr_token)) {
                $event->qr_token = Str::random(32);
            }
    
            $event->is_active = $active;
            $event->save();
    
            $attendances = $event->attendances()->where('status', '!=', 'Dibatalkan');
    
            if ($active) {
                $attendances->whereIn('status', ['Rencana', 'Sudah Terlaksana'])
                    ->update(['status' => 'Sedang Berlangsung']);
            } else {
                $attendances->where('status', 'Sedang Berlangsung')
                    ->update(['status' => 'Sudah Terlaksana']);
            }
        });
    
        return back()->with('success', $active ? 'Absensi dibuka.' : 'Absensi ditutup.');
    }

    public function regenerateQr(Event $event)
    {
        $event->update([
            'qr_token' => Str::random(32)
        ]);

        return back()->with('success', 'QR Code berhasil diperbarui');
    }

}
