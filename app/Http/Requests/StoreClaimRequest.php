<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;

class StoreClaimRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'found_item' => ['sometimes', 'required', 'string'], // hanya dipakai API
            'claimant_name' => ['required', 'string', 'max:100'],
            'claimant_contact' => ['required', 'string', 'regex:/^(\+?62|0)8[0-9]{7,12}$/'],
            'claimed_attributes' => ['required', 'string', 'min:10', 'max:1000'],
            'lost_code' => ['nullable', 'string', 'max:16'],
            'lost_token' => ['nullable', 'string', 'max:16'],
            'website' => ['prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'claimant_contact.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890.',
            'claimed_attributes.required' => 'Sebutkan ciri rahasia barang sebagai bukti kepemilikan.',
            'claimed_attributes.min' => 'Ciri rahasia terlalu singkat. Tulis minimal 10 karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['claimant_name' => 'nama', 'claimant_contact' => 'nomor WhatsApp'];
    }

    public function payload(): array
    {
        return Arr::only($this->validated(), ['claimant_name', 'claimant_contact', 'claimed_attributes']);
    }
}
