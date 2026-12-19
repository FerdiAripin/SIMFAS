<?php

namespace App\Http\Controllers\Sarpras;

use App\Http\Controllers\Controller;
use App\Models\InventoryCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryCategoryController extends Controller
{
    public function index(): View
    {
        $categories = InventoryCategory::withCount('items')->orderBy('name')->get();

        return view('sarpras.inventory.categories.index', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:inventory_categories,name'],
        ]);

        InventoryCategory::create($data);

        return redirect()
            ->route('sarpras.inventory-categories.index')
            ->with('status', 'Kategori berhasil ditambahkan.');
    }

    public function destroy(InventoryCategory $inventory_category): RedirectResponse
    {
        if ($inventory_category->items()->exists()) {
            return redirect()
                ->route('sarpras.inventory-categories.index')
                ->with('error', 'Kategori masih dipakai oleh barang inventaris.');
        }

        $inventory_category->delete();

        return redirect()
            ->route('sarpras.inventory-categories.index')
            ->with('status', 'Kategori berhasil dihapus.');
    }
}
