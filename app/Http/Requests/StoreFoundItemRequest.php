<?php

namespace App\Http\Requests;

use App\Models\Category;
use App\Services\MatchingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class StoreFoundItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:60'],
            'color' => ['required', Rule::in(Arr::flatten(MatchingService::COLORS))],
            'description' => ['nullable', 'string', 'max:1000'],
            'location_id' => ['required', 'exists:locations,id'],
            'found_at' => ['required', 'date', 'before_or_equal:now', 'after:-1 year'],
            'drop_point_id' => ['required', Rule::exists('drop_points', 'id')->where('is_active', true)],
            'hidden_attributes' => [Rule::requiredIf(fn () => (bool) Category::find((int) $this->input('category_id'))?->is_valuable), 'nullable', 'string', 'max:1000'],
            'finder_name' => ['nullable', 'string', 'max:100'],
            'finder_contact' => ['nullable', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:15360'],
            'website' => ['prohibited'], // honeypot: manusia tidak melihat kolom ini
        ];
    }

    public function messages(): array
    {
        return [
            'photo.required' => 'Foto barang, nama barang, dan pos satpam tujuan wajib diisi.',
            'photo.mimes' => 'Format berkas tidak didukung, silakan gunakan foto JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 15 MB.',
            'hidden_attributes.required' => 'Ciri rahasia wajib diisi untuk barang berharga.',
            'finder_contact.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'found_at.before_or_equal' => 'Waktu ditemukan tidak boleh di masa depan.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'nama barang', 'category_id' => 'kategori', 'color' => 'warna', 'location_id' => 'lokasi', 'found_at' => 'waktu ditemukan', 'drop_point_id' => 'pos satpam tujuan'];
    }

    public function payload(): array
    {
        return Arr::except($this->validated(), ['photo', 'website']);
    }
}
