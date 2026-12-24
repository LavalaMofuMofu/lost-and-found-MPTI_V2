<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Models\User;
use App\Services\RetentionService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(RetentionService $retention): View
    {
        return view('staff.monitor', ['stats' => $retention->stats(), 'expiring' => $retention->expiring()]);
    }

    public function retention(RetentionService $retention): View
    {
        return view('staff.retention', ['items' => $retention->expiring()]);
    }

    public function dispose(Request $request, FoundItem $item, RetentionService $retention): RedirectResponse
    {
        $data = $request->validate(['method' => ['required', 'in:dimusnahkan,dihibahkan'], 'notes' => ['nullable', 'string', 'max:500']]);
        $retention->dispose($item, $data['method'], $data['notes'] ?? null, $request->user());

        return back()->with('ok', "{$item->title} dicatat {$data['method']}.");
    }

    public function users(): View
    {
        return view('staff.users', ['users' => User::with('dropPoint')->orderBy('id')->get(), 'posList' => DropPoint::orderBy('id')->get()]);
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'role' => ['required', Rule::in(User::ROLES)],
            'drop_point_id' => ['required_if:role,satpam', 'nullable', 'exists:drop_points,id'],
            'password' => ['required', Password::min(10)->letters()->numbers()],
        ], ['drop_point_id.required_if' => 'Satpam harus punya pos tugas.'], ['password' => 'kata sandi', 'name' => 'nama']);
        $user = User::create([...$data, 'drop_point_id' => $data['role'] === 'satpam' ? $data['drop_point_id'] : null]);
        AuditLog::record('akun.dibuat', $user);

        return back()->with('ok', "Akun {$user->name} dibuat.");
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Akun sendiri tidak bisa dinonaktifkan.');
        $user->update(['is_active' => ! $user->is_active]);
        if (! $user->is_active) {
            $user->tokens()->delete();
        }
        AuditLog::record($user->is_active ? 'akun.diaktifkan' : 'akun.dinonaktifkan', $user);

        return back()->with('ok', $user->is_active ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }

    public function master(): View
    {
        return view('staff.master', ['categories' => Category::orderBy('id')->get(), 'posList' => DropPoint::orderBy('id')->get()]);
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate(['retention_days' => ['required', 'integer', 'between:7,365']], [], ['retention_days' => 'masa simpan']);
        $category->update($data);
        AuditLog::record('retensi.diubah', $category);

        return back()->with('ok', "Masa simpan {$category->name} menjadi {$category->retention_days} hari. Berlaku untuk barang yang diterima setelah ini.");
    }

    public function qr(DropPoint $dropPoint): View
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle(320, 1), new SvgImageBackEnd));
        $url = route('pos.show', $dropPoint->qr_token);

        return view('staff.qr', ['pos' => $dropPoint, 'url' => $url, 'svg' => preg_replace('/<\?xml.*?\?>/', '', $writer->writeString($url))]);
    }

    public function audit(): View
    {
        return view('staff.audit', ['logs' => AuditLog::with('user')->latest('id')->paginate(30)]);
    }
}
