<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreClaimRequest;
use App\Http\Requests\StoreFoundItemRequest;
use App\Http\Requests\StoreLostReportRequest;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Models\LostReport;
use App\Services\ClaimService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicApiController extends Controller
{
    /** Bentuk publik: daftar putih kolom, jadi kolom rahasia baru tidak ikut bocor. */
    public static function item(FoundItem $i): array
    {
        return [
            'code' => $i->code,
            'title' => $i->title,
            'description' => $i->description,
            'brand' => $i->brand,
            'color' => $i->color,
            'category' => $i->category->name,
            'location' => $i->location->label(),
            'found_at' => $i->found_at->toIso8601String(),
            'status' => $i->status,
            'drop_point' => $i->dropPoint->name,
            'photo_url' => $i->photoUrl(),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'integer'], 'faculty' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:'.implode(',', FoundItem::PUBLIC_STATUSES)], 'from' => ['nullable', 'date'], 'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);
        $page = FoundItem::public()->filter($f)->with(['category', 'location.faculty', 'dropPoint', 'photos'])->latest('found_at')->paginate($f['per_page'] ?? 12);

        return response()->json([
            'data' => collect($page->items())->map(self::item(...)),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function show(FoundItem $item): JsonResponse
    {
        abort_unless(in_array($item->status, FoundItem::PUBLIC_STATUSES, true), 404);

        return response()->json(['data' => self::item($item)]);
    }

    public function dropPoints(): JsonResponse
    {
        return response()->json(['data' => DropPoint::where('is_active', true)->orderBy('id')->get(['id', 'name', 'type'])]);
    }

    public function storeFound(StoreFoundItemRequest $request, ReportService $reports): JsonResponse
    {
        $item = $reports->createFound($request->payload(), $request->file('photo'));

        return response()->json(['data' => ['code' => $item->code, 'drop_off_token' => $item->drop_off_token, 'status' => $item->status, 'drop_point' => $item->dropPoint->name]], 201);
    }

    public function storeLost(StoreLostReportRequest $request, ReportService $reports): JsonResponse
    {
        [$report, $token] = $reports->createLost($request->payload());

        return response()->json(['data' => ['code' => $report->code, 'access_token' => $token, 'status' => $report->status]], 201);
    }

    public function lostStatus(Request $request, LostReport $report): JsonResponse
    {
        abort_unless($report->tokenMatches($request->header('X-Ticket-Token')), 403, 'Kode atau token tidak cocok.');
        $matches = $report->matches()->whereIn('status', ['SUGGESTED', 'CONFIRMED'])->with(['foundItem.category', 'foundItem.location.faculty', 'foundItem.dropPoint', 'foundItem.photos'])->orderByDesc('score')->get();

        return response()->json(['data' => [
            'code' => $report->code,
            'title' => $report->title,
            'status' => $report->status,
            'candidates' => $matches->map(fn ($m) => ['score' => $m->score, 'status' => $m->status, 'item' => self::item($m->foundItem)]),
        ]]);
    }

    public function storeClaim(StoreClaimRequest $request, ClaimService $claims): JsonResponse
    {
        $item = FoundItem::public()->where('code', $request->input('found_item'))->firstOrFail();
        $report = LostReport::where('code', $request->input('lost_code'))->first();
        [$claim, $token] = $claims->submit($item, $request->payload(), $report?->tokenMatches($request->input('lost_token')) ? $report : null);

        return response()->json(['data' => ['code' => $claim->code, 'access_token' => $token, 'status' => $claim->status, 'drop_point' => $item->dropPoint->name]], 201);
    }
}
