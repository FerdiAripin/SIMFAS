<?php

namespace App\Http\Controllers;

use App\Models\InventoryItem;
use App\Models\Room;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        $rooms = Room::where('status', 'active')->orderBy('name')->limit(12)->get();
        $items = InventoryItem::with('category')->where('status', 'active')->orderBy('name')->limit(12)->get();

        return view('landing', compact('rooms', 'items'));
    }
}
