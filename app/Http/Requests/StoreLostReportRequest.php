<?php

namespace App\Http\Requests;

use App\Services\MatchingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class StoreLostReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:60'],
            'color' => ['required', Rule::in(Arr::flatten(MatchingService::COLORS))],
            'description' => ['nullable', 'string', 'max:1000'],
            'last_location_id' => ['required', 'exists:locations,id'],
            'lost_at' => ['required', 'date', 'before_or_equal:now', 'after:-1 year'],
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_info' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact_info.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'lost_at.before_or_equal' => 'Waktu hilang tidak boleh di masa depan.',
        ];
    }

    public function attributes(): array
    {
        return ['title' => 'nama barang', 'category_id' => 'kategori', 'color' => 'warna', 'last_location_id' => 'lokasi terakhir', 'lost_at' => 'waktu hilang', 'contact_name' => 'nama', 'contact_info' => 'nomor WhatsApp'];
    }

    public function payload(): array
    {
        return Arr::except($this->validated(), ['website']);
    }
}
