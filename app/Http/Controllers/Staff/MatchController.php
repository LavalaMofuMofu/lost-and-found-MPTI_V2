<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ItemMatch;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('staff.matches', [
            'matches' => ItemMatch::with(['lostReport', 'foundItem.photos'])->active()->where('status', 'SUGGESTED')
                ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('foundItem', fn ($i) => $i->where('drop_point_id', $user->drop_point_id)))
                ->orderByDesc('score')->paginate(15),
        ]);
    }

    public function show(Request $request, ItemMatch $match): View
    {
        $match->load(['lostReport.location.faculty', 'foundItem.location.faculty', 'foundItem.photos', 'foundItem.dropPoint']);
        abort_unless($request->user()->canProcess($match->foundItem), 403, 'Barang ini berada di pos lain.');

        return view('staff.match', ['match' => $match]);
    }

    public function review(Request $request, ItemMatch $match, ReportService $reports): RedirectResponse
    {
        abort_unless($request->user()->canProcess($match->foundItem), 403, 'Barang ini berada di pos lain.');
        $data = $request->validate(['decision' => ['required', 'in:cocok,tidak'], 'note' => ['nullable', 'string', 'max:500']]);
        $reports->reviewMatch($match, $data['decision'] === 'cocok', $data['note'] ?? null, $request->user());

        return redirect()->route('staff.matches')->with('ok', $data['decision'] === 'cocok' ? 'Pasangan ditandai cocok.' : 'Pasangan ditandai tidak cocok.');
    }
}
