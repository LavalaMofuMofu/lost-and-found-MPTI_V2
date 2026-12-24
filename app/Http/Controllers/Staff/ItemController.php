<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $pos = $request->has('pos') ? (int) $request->query('pos') : (int) $user->drop_point_id;
        $search = mb_substr((string) $request->query('q'), 0, 100);

        return view('staff.items', [
            'items' => FoundItem::with(['category', 'dropPoint', 'photos'])
                ->when($pos, fn ($q) => $q->where('drop_point_id', $pos))
                ->filter(['q' => $search])->latest('id')->paginate(15)->withQueryString(),
            'posList' => DropPoint::orderBy('id')->get(),
            'pos' => $pos,
            'search' => $search,
        ]);
    }

    public function findToken(Request $request): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'string', 'max:12']]);
        $item = FoundItem::where('drop_off_token', preg_replace('/\D/', '', $data['token']))->first();
        if (! $item) {
            throw ValidationException::withMessages(['token' => 'Token drop-off tidak ditemukan.']);
        }
        if (! $request->user()->canProcess($item)) {
            AuditLog::record('akses.ditolak', $item);
            throw ValidationException::withMessages(['token' => "Barang ini ditujukan ke {$item->dropPoint->name}."]);
        }
        $request->session()->put("token.{$item->id}", $item->drop_off_token);

        return redirect()->route('staff.item', $item);
    }

    public function show(Request $request, FoundItem $item): View
    {
        return view('staff.item', [
            'item' => $item->load(['category', 'location.faculty', 'dropPoint', 'photos', 'receiver', 'claims']),
            'canProcess' => $request->user()->canProcess($item),
            'token' => $request->session()->get("token.{$item->id}"),
        ]);
    }

    public function receive(Request $request, FoundItem $item, ReportService $reports): RedirectResponse
    {
        $this->ensurePost($request, $item);
        $data = $request->validate(['token' => ['required', 'digits:6'], 'storage_rack' => ['required', 'string', 'max:30']], [], ['storage_rack' => 'nomor rak']);
        $reports->receive($item, $data['token'], $data['storage_rack'], $request->user());

        return redirect()->route('staff.item', $item)->with('ok', 'Barang diterima dan sudah tampil di katalog.');
    }

    public function reject(Request $request, FoundItem $item, ReportService $reports): RedirectResponse
    {
        $this->ensurePost($request, $item);
        $reports->rejectReport($item, $request->user());

        return redirect()->route('staff.item', $item)->with('ok', 'Laporan dibatalkan.');
    }

    private function ensurePost(Request $request, FoundItem $item): void
    {
        if (! $request->user()->canProcess($item)) {
            AuditLog::record('akses.ditolak', $item);
            abort(403, 'Barang ini berada di pos lain.');
        }
    }
}
