<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Services\ClaimService;
use App\Services\PhotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

class ClaimController extends Controller
{
    public function __construct(private ClaimService $claims) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('staff.claims', [
            'claims' => Claim::with('foundItem.photos')
                ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('foundItem', fn ($i) => $i->where('drop_point_id', $user->drop_point_id)))
                ->latest('id')->paginate(15),
        ]);
    }

    public function show(Request $request, Claim $claim): View
    {
        $this->ensurePost($request, $claim);
        $claim->load(['foundItem.photos', 'foundItem.dropPoint', 'foundItem.category', 'verifier', 'handover']);

        return view('staff.claim', [
            'claim' => $claim,
            'similarity' => $this->claims->similarity($claim),
            'first' => $this->claims->isFirstInLine($claim),
        ]);
    }

    public function verify(Request $request, Claim $claim): RedirectResponse
    {
        $this->ensurePost($request, $claim);
        $data = $request->validate(
            ['decision' => ['required', 'in:terima,tolak'], 'note' => ['required_if:decision,tolak', 'nullable', 'string', 'max:500']],
            ['note.required_if' => 'Tulis alasan penolakan supaya pengklaim tahu.'],
        );
        $this->claims->verify($claim, $data['decision'] === 'terima', $data['note'] ?? null, $request->user());

        return redirect()->route('staff.claim', $claim)->with('ok', $data['decision'] === 'terima' ? 'Klaim disetujui. Lanjutkan ke foto serah-terima.' : 'Klaim ditolak.');
    }

    public function cancel(Request $request, Claim $claim): RedirectResponse
    {
        $this->ensurePost($request, $claim);
        $data = $request->validate(['note' => ['required', 'string', 'max:500']], [], ['note' => 'alasan']);
        $this->claims->cancel($claim, $data['note'], $request->user());

        return redirect()->route('staff.claim', $claim)->with('ok', 'Klaim dibatalkan.');
    }

    public function handover(Request $request, Claim $claim): RedirectResponse
    {
        $this->ensurePost($request, $claim);
        $data = $request->validate(
            ['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'], 'notes' => ['nullable', 'string', 'max:500']],
            ['photo.required' => 'Foto pengambil wajib ada sebelum barang diserahkan.'],
        );
        $this->claims->handover($claim, $request->file('photo'), $data['notes'] ?? null, $request->user());

        return redirect()->route('staff.claim.receipt', $claim);
    }

    public function receipt(Request $request, Claim $claim, PhotoService $photos): View
    {
        $this->ensurePost($request, $claim);
        $claim->load(['foundItem.dropPoint', 'foundItem.category', 'handover.officer']);
        $handover = $claim->handover ?? abort(404);
        $handover->setRelation('claim', $claim);

        return view('staff.receipt', [
            'claim' => $claim,
            'handover' => $handover,
            'intact' => $this->claims->receiptIsIntact($handover),
            'photoUrl' => $photos->hasClaimantPhoto($handover->claimant_photo_path)
                ? URL::temporarySignedRoute('staff.claim.photo', now()->addMinutes(5), $claim) : null,
        ]);
    }

    public function photo(Request $request, Claim $claim, PhotoService $photos): Response
    {
        $this->ensurePost($request, $claim);
        $handover = $claim->handover ?? abort(404);
        abort_unless($photos->hasClaimantPhoto($handover->claimant_photo_path), 404);
        AuditLog::record('foto_pengambil.dilihat', $handover);

        return response($photos->readClaimantPhoto($handover->claimant_photo_path), 200, [
            'Content-Type' => 'image/jpeg', 'Cache-Control' => 'private, no-store',
        ]);
    }

    private function ensurePost(Request $request, Claim $claim): void
    {
        if (! $request->user()->canProcess($claim->foundItem)) {
            AuditLog::record('akses.ditolak', $claim);
            abort(403, 'Barang ini berada di pos lain.');
        }
    }
}
