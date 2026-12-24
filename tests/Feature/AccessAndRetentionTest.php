<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\RetentionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

class AccessAndRetentionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    #[Group('antarmuka')]
    public function test_matriks_hak_akses(): void
    {
        $rules = ['/petugas' => ['satpam.ft', 'admin'], '/petugas/klaim' => ['satpam.ft', 'admin'], '/pantau' => ['pimpinan', 'admin'], '/admin/retensi' => ['admin'], '/admin/akun' => ['admin'], '/admin/data' => ['admin'], '/admin/audit' => ['admin']];
        foreach ($rules as $url => $allowed) {
            auth()->logout();
            $this->get($url)->assertRedirect('/masuk');
            foreach (['satpam.ft', 'pimpinan', 'admin'] as $who) {
                $this->actingAs($this->staff($who))->get($url)->assertStatus(in_array($who, $allowed) ? 200 : 403);
            }
        }
        $this->assertTrue(AuditLog::where('action', 'akses.ditolak')->exists());
    }

    public function test_login_logout_dan_akun_nonaktif(): void
    {
        $user = $this->staff('satpam.ft');
        $user->update(['password' => 'KataSandiUji1']);
        $this->post('/masuk', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/masuk', ['email' => $user->email, 'password' => 'KataSandiUji1'])->assertRedirect('/petugas');
        $this->post('/keluar')->assertRedirect('/');
        $user->update(['is_active' => false]);
        $this->post('/masuk', ['email' => $user->email, 'password' => 'KataSandiUji1'])->assertSessionHasErrors('email');
        $this->actingAs($user)->get('/petugas')->assertForbidden();
        $this->assertStringStartsWith('$2y$', DB::table('users')->where('id', $user->id)->value('password'));
    }

    public function test_percobaan_login_dibatasi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', ['email' => 'admin@lostfound.test', 'password' => 'salah']);
        }
        $this->post('/masuk', ['email' => 'admin@lostfound.test', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_tugas_harian_retensi_dan_pelepasan(): void
    {
        $this->post('/lapor/temuan', $this->foundPayload(['title' => 'Tidak diantar']));
        $item = $this->availableItem();
        $this->actingAs($this->staff('admin'))->post("/admin/retensi/{$item->code}", ['method' => 'dihibahkan'])->assertSessionHasErrors('method');
        $this->travel(4)->days();
        $this->artisan('lostfound:harian')->assertSuccessful();
        $this->assertDatabaseHas('found_items', ['title' => 'Tidak diantar', 'status' => 'CANCELLED']);
        $this->assertSame('AVAILABLE', $item->fresh()->status);
        $this->travel(87)->days();
        $this->artisan('lostfound:harian');
        $this->assertSame('EXPIRED', $item->fresh()->status);
        $this->actingAs($this->staff('admin'))->post("/admin/retensi/{$item->code}", ['method' => 'dihibahkan'])->assertSessionHasNoErrors();
        $this->assertSame('DISPOSED', $item->fresh()->status);
        $this->assertDatabaseHas('disposals', ['found_item_id' => $item->id, 'method' => 'dihibahkan']);
    }

    public function test_masa_simpan_per_kategori_dan_recovery_rate(): void
    {
        $this->actingAs($this->staff('admin'))->patch('/admin/data/kategori/'.$this->category('Dompet'), ['retention_days' => 30])->assertSessionHasNoErrors();
        auth()->logout();
        $a = $this->availableItem();
        $this->availableItem();
        $this->assertEqualsWithDelta(30, now()->diffInDays($a->expires_at), 0.01);
        $a->update(['status' => 'RETURNED']);
        $this->assertSame(50.0, app(RetentionService::class)->stats()['recovery_rate']);
    }

    #[Group('antarmuka')]
    public function test_admin_membuat_akun_dan_qr(): void
    {
        $data = ['name' => 'Satpam Baru', 'email' => 'baru@lostfound.test', 'role' => 'satpam', 'password' => 'Sandi12345'];
        $this->actingAs($this->staff('admin'))->post('/admin/akun', $data)->assertSessionHasErrors('drop_point_id');
        $this->post('/admin/akun', $data + ['drop_point_id' => $this->pos()])->assertSessionHasNoErrors();
        $this->assertTrue(User::where('email', 'baru@lostfound.test')->exists());
        $this->get('/admin/data/pos/'.$this->pos().'/qr')->assertOk()->assertSee('<svg', false);
    }
}
