<?php

namespace App\Http\Requests;

use App\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->route('program') === null) {
            $this->merge([
                'target_amount' => $this->input('target_amount', 0) ?? 0,
                'collected_amount' => $this->input('collected_amount', 0) ?? 0,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Program|null $program */
        $program = $this->route('program');
        $presence = $program ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('programs', 'slug')->ignore($program?->id)],
            'category' => [...$presence, 'string', 'max:100'],
            'short_description' => ['nullable', 'string'],
            'description' => [...$presence, 'string'],
            'image' => ['nullable', 'string', 'max:2048'],
            'target_amount' => ['nullable', 'integer', 'min:0'],
            'collected_amount' => ['nullable', 'integer', 'min:0'],
            'beneficiaries_count' => ['nullable', 'integer', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Nama program wajib diisi.',
            'slug.unique' => 'Tautan halaman (slug) sudah digunakan program lain. Ubah slug atau kosongkan agar dibuat otomatis.',
            'category.required' => 'Kategori program wajib diisi.',
            'description.required' => 'Deskripsi lengkap program wajib diisi.',
        ];
    }
}
