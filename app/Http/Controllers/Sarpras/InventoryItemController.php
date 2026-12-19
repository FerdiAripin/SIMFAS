<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InventoryItemController extends Controller
{
    public function index(Request $request): View
    {
        $items = InventoryItem::query()
            ->with(['category', 'officers'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $keyword = $request->string('q')->toString();

                $query->where(function ($sub) use ($keyword) {
                    $sub->where('name', 'like', "%{$keyword}%")
                        ->orWhere('code', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('category'), fn($query) => $query->where('inventory_category_id', $request->integer('category')))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $categories = InventoryCategory::orderBy('name')->get();

        return view('sarpras.inventory.items.index', compact('items', 'categories'));
    }

    public function create(): View
    {
        return view('sarpras.inventory.items.create', $this->formData());
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $item = InventoryItem::create($this->attributes($request, $data) + [
                'available_stock' => $data['total_stock'],
                'photo' => $request->hasFile('photo') ? $request->file('photo')->store('inventory', 'public') : null,
            ]);

            $this->syncOfficers($item, $data);
        });

        return redirect()
            ->route('sarpras.inventory-items.index')
            ->with('status', 'Barang inventaris berhasil ditambahkan.');
    }

    public function edit(InventoryItem $inventory_item): View
    {
        $inventory_item->load('officers');

        return view('sarpras.inventory.items.edit', $this->formData() + ['item' => $inventory_item]);
    }

    public function update(Request $request, InventoryItem $inventory_item): RedirectResponse
    {
        $data = $this->validated($request, $inventory_item);

        $borrowed = $inventory_item->total_stock - $inventory_item->available_stock;

        if ($data['total_stock'] < $borrowed) {
            return back()
                ->withInput()
                ->withErrors(['total_stock' => "Stok total tidak boleh lebih kecil dari jumlah yang sedang dipinjam ({$borrowed})."]);
        }

        DB::transaction(function () use ($request, $data, $inventory_item, $borrowed) {
            $attributes = $this->attributes($request, $data) + [
                'available_stock' => $data['total_stock'] - $borrowed,
            ];

            if ($request->hasFile('photo')) {
                if ($inventory_item->photo) {
                    Storage::disk('public')->delete($inventory_item->photo);
                }
                $attributes['photo'] = $request->file('photo')->store('inventory', 'public');
            }

            $inventory_item->update($attributes);
            $this->syncOfficers($inventory_item, $data);
        });

        return redirect()
            ->route('sarpras.inventory-items.index')
            ->with('status', 'Barang inventaris berhasil diperbarui.');
    }

    public function destroy(InventoryItem $inventory_item): RedirectResponse
    {
        $inventory_item->delete();

        return redirect()
            ->route('sarpras.inventory-items.index')
            ->with('status', 'Barang inventaris berhasil dihapus.');
    }

    private function validated(Request $request, ?InventoryItem $item = null): array
    {
        return $request->validate([
            'inventory_category_id' => ['nullable', Rule::exists('inventory_categories', 'id')],
            'code' => ['required', 'string', 'max:30', Rule::unique('inventory_items', 'code')->ignore($item?->id)],
            'name' => ['required', 'string', 'max:255'],
            'unit' => ['required', 'string', 'max:20'],
            'total_stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(InventoryItem::STATUS_LABELS))],
            'photo' => ['nullable', 'image', 'max:2048'],
            'officers' => ['nullable', 'array'],
            'officers.*' => ['integer'],
        ]);
    }

    private function attributes(Request $request, array $data): array
    {
        return Arr::only($data, [
            'inventory_category_id',
            'code',
            'name',
            'unit',
            'total_stock',
            'description',
            'status',
        ]) + [
            'is_high_value' => $request->boolean('is_high_value'),
            'requires_admin_approval' => $request->boolean('requires_admin_approval'),
        ];
    }

    private function syncOfficers(InventoryItem $item, array $data): void
    {
        $officerIds = User::role('petugas_inventaris')
            ->whereIn('id', $data['officers'] ?? [])
            ->pluck('id')
            ->all();

        $item->officers()->sync($officerIds);
    }

    private function formData(): array
    {
        return [
            'categories' => InventoryCategory::orderBy('name')->get(),
            'officers' => User::role('petugas_inventaris')->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
