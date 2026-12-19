<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request): View
    {
        $rooms = Room::query()
            ->with('officers')
            ->withCount('checklistItems')
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('code', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('sarpras.rooms.index', compact('rooms'));
    }

    public function create(): View
    {
        return view('sarpras.rooms.create', ['officers' => $this->officers()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $room = Room::create(Arr::only($data, ['code', 'name', 'location', 'capacity', 'description', 'status']) + [
                'photo' => $request->hasFile('photo') ? $request->file('photo')->store('rooms', 'public') : null,
            ]);

            $this->syncRelations($room, $data);
        });

        return redirect()
            ->route('sarpras.rooms.index')
            ->with('status', 'Ruangan berhasil ditambahkan.');
    }

    public function edit(Room $room): View
    {
        $room->load(['checklistItems', 'officers']);

        return view('sarpras.rooms.edit', [
            'room' => $room,
            'officers' => $this->officers(),
        ]);
    }

    public function update(Request $request, Room $room): RedirectResponse
    {
        $data = $this->validated($request, $room);

        DB::transaction(function () use ($request, $data, $room) {
            $attributes = Arr::only($data, ['code', 'name', 'location', 'capacity', 'description', 'status']);

            if ($request->hasFile('photo')) {
                if ($room->photo) {
                    Storage::disk('public')->delete($room->photo);
                }
                $attributes['photo'] = $request->file('photo')->store('rooms', 'public');
            }

            $room->update($attributes);
            $this->syncRelations($room, $data);
        });

        return redirect()
            ->route('sarpras.rooms.index')
            ->with('status', 'Ruangan berhasil diperbarui.');
    }

    public function destroy(Room $room): RedirectResponse
    {
        $room->delete();

        return redirect()
            ->route('sarpras.rooms.index')
            ->with('status', 'Ruangan berhasil dihapus.');
    }

    private function validated(Request $request, ?Room $room = null): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('rooms', 'code')->ignore($room?->id)],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(Room::STATUS_LABELS))],
            'photo' => ['nullable', 'image', 'max:2048'],
            'checklist' => ['nullable', 'string', 'max:2000'],
            'officers' => ['nullable', 'array'],
            'officers.*' => ['integer'],
        ]);
    }

    private function syncRelations(Room $room, array $data): void
    {
        $officerIds = User::role('petugas_ruangan')
            ->whereIn('id', $data['officers'] ?? [])
            ->pluck('id')
            ->all();

        $room->officers()->sync($officerIds);

        $names = collect(preg_split('/\r\n|\r|\n/', (string) ($data['checklist'] ?? '')))
            ->map(fn($name) => trim($name))
            ->filter()
            ->unique()
            ->values();

        $room->checklistItems()->whereNotIn('name', $names->all())->delete();

        $existing = $room->checklistItems()->pluck('name');

        foreach ($names->diff($existing) as $name) {
            $room->checklistItems()->create(['name' => $name]);
        }
    }

    private function officers()
    {
        return User::role('petugas_ruangan')->where('is_active', true)->orderBy('name')->get();
    }
}
