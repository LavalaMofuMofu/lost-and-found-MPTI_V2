<?php

namespace Tests;

use App\Models\Category;
use App\Models\DropPoint;
use App\Models\FoundItem;
use App\Models\Location;
use App\Models\LostReport;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    protected string $seeder = DatabaseSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');
    }

    protected function staff(string $name): User
    {
        return User::where('email', "{$name}@lostfound.test")->firstOrFail();
    }

    protected function category(string $name): int
    {
        return Category::where('name', $name)->value('id');
    }

    protected function location(string $name): int
    {
        return Location::where('name', $name)->value('id');
    }

    protected function pos(string $name = 'Pos FT'): int
    {
        return DropPoint::where('name', $name)->value('id');
    }

    protected function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('barang.jpg', 800, 600);
    }

    protected function foundPayload(array $over = []): array
    {
        return [
            'title' => 'Dompet kulit cokelat', 'category_id' => $this->category('Dompet'), 'color' => 'cokelat',
            'description' => 'Dompet lipat jahitan putih', 'hidden_attributes' => 'Ada foto dua anak kecil',
            'location_id' => $this->location('Kantin FT'), 'found_at' => now()->subHours(2)->format('Y-m-d\TH:i'),
            'drop_point_id' => $this->pos(), 'finder_contact' => '081299990001', 'photo' => $this->photo(), ...$over,
        ];
    }

    protected function lostPayload(array $over = []): array
    {
        return [
            'title' => 'Dompet cokelat', 'category_id' => $this->category('Dompet'), 'color' => 'cokelat',
            'description' => 'Dompet lipat kulit', 'last_location_id' => $this->location('Gedung FT'),
            'lost_at' => now()->subHours(8)->format('Y-m-d\TH:i'), 'contact_name' => 'Pemilik Uji', 'contact_info' => '081234567892', ...$over,
        ];
    }

    protected function availableItem(array $over = []): FoundItem
    {
        $this->post('/lapor/temuan', $this->foundPayload($over))->assertSessionHasNoErrors();
        $item = FoundItem::latest('id')->first();
        $officer = $this->staff($item->drop_point_id === $this->pos('Pos Rektorat') ? 'satpam.rektorat' : 'satpam.ft');
        $this->actingAs($officer)->patch("/petugas/barang/{$item->code}/terima", ['token' => $item->drop_off_token, 'storage_rack' => 'A1'])->assertSessionHasNoErrors();
        auth()->logout();

        return $item->fresh();
    }

    protected function lostReport(array $over = []): LostReport
    {
        $this->post('/lapor/hilang', $this->lostPayload($over))->assertSessionHasNoErrors();

        return LostReport::latest('id')->first();
    }
}
