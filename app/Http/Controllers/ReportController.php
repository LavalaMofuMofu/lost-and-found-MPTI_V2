<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\StoreFoundItemRequest;
use App\Http\Requests\StoreLostReportRequest;
use App\Models\Category;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Models\Location;
use App\Models\LostReport;
use App\Services\ClaimService;
use App\Services\MatchingService;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function found(Request $request): View
    {
        return view('public.found', $this->options() + [
            'pos' => DropPoint::where('is_active', true)->orderBy('id')->get(),
            'selectedPos' => DropPoint::where('qr_token', (string) $request->query('pos'))->value('id'),
        ]);
    }

    public function lost(): View
    {
        return view('public.lost', $this->options());
    }

    public function storeFound(StoreFoundItemRequest $request): RedirectResponse
    {
        $item = $this->reports->createFound($request->payload(), $request->file('photo'));

        return redirect()->route('report.done')->with('done', [
            'type' => 'found', 'code' => $item->code, 'token' => $item->drop_off_token, 'pos' => $item->dropPoint->name,
        ]);
    }

    public function storeLost(StoreLostReportRequest $request): RedirectResponse
    {
        [$report, $token] = $this->reports->createLost($request->payload());
        TicketController::remember($request, $report->code);

        return redirect()->route('report.done')->with('done', [
            'type' => 'lost', 'code' => $report->code, 'token' => $token, 'candidates' => $report->matches()->active()->count(),
        ]);
    }

    public function storeClaim(StoreClaimRequest $request, FoundItem $item, ClaimService $claims): RedirectResponse
    {
        abort_unless(in_array($item->status, FoundItem::PUBLIC_STATUSES, true), 404);
        // Laporan hilang yang tiketnya sedang dibuka di sesi ini ikut ditautkan ke klaim.
        $report = LostReport::whereIn('code', $request->session()->get('tickets', []))
            ->whereHas('matches', fn ($q) => $q->where('found_item_id', $item->id))->latest('id')->first();
        [$claim, $token] = $claims->submit($item, $request->payload(), $report);
        TicketController::remember($request, $claim->code);

        return redirect()->route('report.done')->with('done', [
            'type' => 'claim', 'code' => $claim->code, 'token' => $token, 'pos' => $item->dropPoint->name,
        ]);
    }

    public function done(Request $request): View|RedirectResponse
    {
        $done = $request->session()->get('done');
        if (! $done) {
            return redirect()->route('ticket');
        }
        $request->session()->keep('done'); // muat ulang halaman tidak menghilangkan token

        return view('public.done', ['done' => $done]);
    }

    private function options(): array
    {
        return [
            'categories' => Category::orderBy('id')->get(),
            'colors' => Arr::flatten(MatchingService::COLORS),
            'locations' => Location::with('faculty')->get()->groupBy(fn ($l) => $l->faculty?->name ?? 'Fasilitas bersama'),
        ];
    }
}
