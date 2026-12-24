<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\FoundItem;
use App\Models\ItemMatch;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $mine = fn ($q) => $user->isAdmin() ? $q : $q->where('drop_point_id', $user->drop_point_id);
        $weekStart = now()->startOfWeek();
        $perDay = $mine(FoundItem::query())->where('received_at', '>=', $weekStart)->pluck('received_at')->countBy(fn ($d) => $d->format('Y-m-d'));

        return view('staff.dashboard', [
            'pending' => $mine(FoundItem::where('status', 'PENDING_DROP_OFF'))->count(),
            'stored' => $mine(FoundItem::whereIn('status', FoundItem::PUBLIC_STATUSES))->count(),
            'matches' => ItemMatch::active()->where('status', 'SUGGESTED')->whereHas('foundItem', $mine)->count(),
            'claims' => Claim::with('foundItem')->whereIn('status', ['CLAIM_SUBMITTED', 'VERIFIED_READY_FOR_HANDOVER'])
                ->whereHas('foundItem', $mine)->oldest()->get(),
            'week' => collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i))
                ->map(fn ($d) => ['label' => $d->translatedFormat('D'), 'n' => $perDay[$d->format('Y-m-d')] ?? 0]),
        ]);
    }
}
