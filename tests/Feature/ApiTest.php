<?php

namespace Tests\Feature;

use App\Models\FoundItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function token(string $who): string
    {
        $user = $this->staff($who);
        $user->update(['password' => 'KataSandiUji1']);
        $token = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'KataSandiUji1'])->assertOk()->json('data.token');
        $this->app['auth']->forgetGuards();

        return $token;
    }

    public function test_alur_penuh_lewat_api(): void
    {
        $found = $this->postJson('/api/v1/found-items', $this->foundPayload())->assertCreated()->json('data');
        $h = ['Authorization' => 'Bearer '.$this->token('satpam.ft')];
        $this->patchJson("/api/v1/staff/found-items/{$found['code']}/receive", ['token' => $found['drop_off_token'], 'storage_rack' => 'B2'], $h)->assertOk()->assertJsonPath('data.status', 'AVAILABLE');
        $this->getJson('/api/v1/found-items?per_page=5')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonMissingPath('data.0.hidden_attributes');
        $lost = $this->postJson('/api/v1/lost-reports', $this->lostPayload())->assertCreated()->json('data');
        $this->getJson("/api/v1/lost-reports/{$lost['code']}")->assertForbidden();
        $this->getJson("/api/v1/lost-reports/{$lost['code']}", ['X-Ticket-Token' => $lost['access_token']])->assertOk()->assertJsonPath('data.candidates.0.item.code', $found['code']);
        $claim = $this->postJson('/api/v1/claims', ['found_item' => $found['code'], 'claimant_name' => 'Uji', 'claimant_contact' => '081234567890', 'claimed_attributes' => 'foto dua anak kecil'])->assertCreated()->json('data');
        $this->getJson("/api/v1/staff/claims/{$claim['code']}", $h)->assertOk()->assertJsonPath('data.stored_attributes', 'Ada foto dua anak kecil');
        $this->postJson("/api/v1/staff/claims/{$claim['code']}/verify", ['decision' => 'terima'], $h)->assertOk();
        $this->post("/api/v1/staff/claims/{$claim['code']}/handover", ['photo' => $this->photo()], $h + ['Accept' => 'application/json'])->assertCreated()->assertJsonStructure(['data' => ['receipt_hash']]);
        $this->assertSame('RETURNED', FoundItem::sole()->status);
    }

    public function test_kode_status_dan_hak_akses_api(): void
    {
        $this->postJson('/api/v1/found-items', [])->assertUnprocessable();
        $this->getJson('/api/v1/staff/claims')->assertUnauthorized();
        $this->getJson('/api/v1/found-items/TIDAKADA')->assertNotFound();
        $h = ['Authorization' => 'Bearer '.$this->token('satpam.ft')];
        $this->getJson('/api/v1/admin/audit-logs', $h)->assertForbidden();
        $this->postJson('/api/v1/auth/logout', [], $h)->assertOk();
        $this->app['auth']->forgetGuards();
        $this->getJson('/api/v1/staff/claims', $h)->assertUnauthorized();
    }
}
