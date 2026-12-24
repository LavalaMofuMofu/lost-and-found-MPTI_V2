<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DropPoint;
use App\Models\Faculty;
use App\Models\FoundItem;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'faculty' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', FoundItem::PUBLIC_STATUSES)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);
        $counts = FoundItem::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('public.catalog', [
            'items' => FoundItem::public()->filter($filters)->with(['category', 'location.faculty', 'photos'])->latest('found_at')->paginate(12)->withQueryString(),
            'filters' => array_filter($filters),
            'categories' => Category::orderBy('id')->get(),
            'faculties' => Faculty::orderBy('name')->get(),
            'waiting' => ($counts['AVAILABLE'] ?? 0) + ($counts['MATCHED'] ?? 0),
            'claimed' => $counts['CLAIMED'] ?? 0,
            'returned' => $counts['RETURNED'] ?? 0,
        ]);
    }

    public function show(FoundItem $item): View
    {
        abort_unless(in_array($item->status, FoundItem::PUBLIC_STATUSES, true), 404);

        return view('public.item', ['item' => $item->load(['category', 'location.faculty', 'dropPoint', 'photos'])]);
    }

    public function claim(FoundItem $item): View
    {
        abort_unless(in_array($item->status, FoundItem::PUBLIC_STATUSES, true), 404);

        return view('public.claim', ['item' => $item->load(['category', 'location.faculty', 'dropPoint', 'photos'])]);
    }

    /** Halaman tujuan QR code di setiap pos. */
    public function dropPoint(string $token): View
    {
        return view('public.pos', ['pos' => DropPoint::where('qr_token', $token)->where('is_active', true)->firstOrFail()]);
    }
}
