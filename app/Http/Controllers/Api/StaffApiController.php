<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Claim;
use App\Models\FoundItem;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class StaffApiController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! $user->is_active || ! Hash::check($data['password'], $user->password)) {
            AuditLog::record('login.gagal', $user);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi salah.']);
        }
        AuditLog::record('login.berhasil', $user, $user->id);

        return response()->json(['data' => ['token' => $user->createToken('api', ['*'], now()->addHours(12))->plainTextToken, 'role' => $user->role]]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['data' => ['message' => 'Sudah keluar.']]);
    }

    public function receive(Request $request, FoundItem $item, ReportService $reports): JsonResponse
    {
        $this->ensurePost($request, $item);
        $data = $request->validate(['token' => ['required', 'digits:6'], 'storage_rack' => ['required', 'string', 'max:30']]);
        $item = $reports->receive($item, $data['token'], $data['storage_rack'], $request->user());

        return response()->json(['data' => ['code' => $item->code, 'status' => $item->status, 'storage_rack' => $item->storage_rack]]);
    }

    public function claims(Request $request): JsonResponse
    {
        $user = $request->user();
        $page = Claim::with('foundItem')->when(! $user->isAdmin(), fn ($q) => $q->whereHas('foundItem', fn ($i) => $i->where('drop_point_id', $user->drop_point_id)))->latest('id')->paginate(20);

        return response()->json([
            'data' => collect($page->items())->map(fn (Claim $c) => ['code' => $c->code, 'item' => $c->foundItem->title, 'claimant' => $c->claimant_name, 'status' => $c->status]),
            'meta' => ['page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
        ]);
    }

    public function claim(Request $request, Claim $claim, ClaimService $claims): JsonResponse
    {
        $this->ensurePost($request, $claim->foundItem);

        return response()->json(['data' => [
            'code' => $claim->code,
            'status' => $claim->status,
            'claimant' => $claim->claimant_name,
            'claimed_attributes' => $claim->claimed_attributes,
            'stored_attributes' => $claim->foundItem->hidden_attributes,
            'similarity' => $claims->similarity($claim),
        ]]);
    }

    public function verify(Request $request, Claim $claim, ClaimService $claims): JsonResponse
    {
        $this->ensurePost($request, $claim->foundItem);
        $data = $request->validate(['decision' => ['required', 'in:terima,tolak'], 'note' => ['required_if:decision,tolak', 'nullable', 'string', 'max:500']]);
        $claim = $claims->verify($claim, $data['decision'] === 'terima', $data['note'] ?? null, $request->user());

        return response()->json(['data' => ['code' => $claim->code, 'status' => $claim->status]]);
    }

    public function handover(Request $request, Claim $claim, ClaimService $claims): JsonResponse
    {
        $this->ensurePost($request, $claim->foundItem);
        $data = $request->validate(['photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'], 'notes' => ['nullable', 'string', 'max:500']]);
        $h = $claims->handover($claim, $request->file('photo'), $data['notes'] ?? null, $request->user());

        return response()->json(['data' => ['claim' => $claim->code, 'receipt_hash' => $h->receipt_hash, 'handed_at' => $h->handed_at->toIso8601String()]], 201);
    }

    private function ensurePost(Request $request, FoundItem $item): void
    {
        if (! $request->user()->canProcess($item)) {
            AuditLog::record('akses.ditolak', $item);
            abort(403, 'Barang ini berada di pos lain.');
        }
    }
}
