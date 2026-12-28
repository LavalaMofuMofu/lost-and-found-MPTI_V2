<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DropPoint;
use App\Services\MatchingService;
use App\Services\RetentionService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuideController extends Controller
{
    public function index(Request $request): View
    {
        $allowedTabs = ['temuan', 'hilang', 'klaim', 'petugas'];
        $defaultTab = auth()->check() ? 'petugas' : 'temuan';
        $tab = in_array($request->query('tab'), $allowedTabs, true) ? $request->query('tab') : $defaultTab;

        return view('public.guide', [
            'initialTab' => $tab,
            'dropPoints' => DropPoint::where('is_active', true)->orderBy('id')->get(),
            'categories' => Category::orderBy('id')->get(),
            'dropOffDays' => RetentionService::DROP_OFF_DAYS,
            'photoDays' => (int) config('lostfound.claimant_photo_days', 365),
            'weights' => MatchingService::WEIGHTS,
            'threshold' => (int) round(MatchingService::THRESHOLD * 100),
            'maxCandidates' => MatchingService::MAX_CANDIDATES,
        ]);
    }
}
