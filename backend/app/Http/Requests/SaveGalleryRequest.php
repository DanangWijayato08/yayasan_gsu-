<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isUpdate = $this->route('gallery') !== null;
        $presence = $isUpdate ? ['sometimes', 'required'] : ['required'];

        return [
            'title' => [...$presence, 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'image' => [...$presence, 'string', 'max:2048'],
            'category' => ['nullable', 'string', 'max:100'],
            'activity_date' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul foto kegiatan wajib diisi.',
            'image.required' => 'Foto dokumentasi wajib diunggah atau diisi tautannya.',
            'activity_date.date' => 'Format tanggal kegiatan tidak valid.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizedData(): array
    {
        $data = $this->validated();

        if (array_key_exists('active', $data)) {
            $data['is_active'] = $data['active'];
            unset($data['active']);
        }

        return $data;
    }
}
