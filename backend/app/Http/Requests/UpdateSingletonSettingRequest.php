<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSingletonSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ((string) $this->route('type') !== 'contact-settings') {
            return;
        }

        $normalized = [];

        foreach (['instagram_url', 'facebook_url', 'youtube_url', 'tiktok_url'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '' && ! preg_match('/^https?:\/\//i', $trimmed)) {
                    $trimmed = 'https://'.$trimmed;
                }
                $normalized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        $embed = $this->input('google_maps_embed');
        if (is_string($embed)) {
            $trimmed = trim($embed);
            $normalized['google_maps_embed'] = $trimmed === '' ? null : $trimmed;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = (string) $this->route('type');

        return match ($type) {
            'contact-settings' => [
                'address' => ['nullable', 'string', 'max:500'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
                'whatsapp' => ['nullable', 'string', 'max:50'],
                'instagram_url' => ['nullable', 'url', 'max:255'],
                'facebook_url' => ['nullable', 'url', 'max:255'],
                'youtube_url' => ['nullable', 'url', 'max:255'],
                'tiktok_url' => ['nullable', 'url', 'max:255'],
                'google_maps_embed' => [
                    'nullable',
                    'string',
                    'max:2048',
                    'regex:/^https:\/\/(www\.google\.com\/maps\/embed|maps\.google\.com\/maps\?.*output=embed)/i',
                ],
                'operational_hours' => ['nullable', 'string', 'max:255'],
            ],
            'site-settings' => [
                'site_name' => ['sometimes', 'required', 'string', 'max:255'],
                'logo' => ['nullable', 'string', 'max:2048'],
                'favicon' => ['nullable', 'string', 'max:2048'],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:1000'],
                'meta_keywords' => ['nullable', 'string', 'max:500'],
                'primary_color' => ['nullable', 'string', 'max:50'],
                'maintenance_mode' => ['nullable', 'boolean'],
            ],
            'about' => [
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['sometimes', 'required', 'string'],
                'vision' => ['nullable', 'string'],
                'mission' => ['nullable', 'array'],
                'values' => ['nullable', 'array'],
                'image' => ['nullable', 'string', 'max:2048'],
                'legal_info' => ['nullable', 'string'],
                'organization_structure' => ['nullable', 'array'],
            ],
            'donation-settings' => [
                'title' => ['sometimes', 'required', 'string', 'max:255'],
                'description' => ['nullable', 'string'],
                'collected_amount' => ['nullable', 'integer', 'min:0'],
                'target_amount' => ['nullable', 'integer', 'min:0'],
                'bank_name' => ['nullable', 'string', 'max:100'],
                'bank_account_number' => ['nullable', 'string', 'max:100'],
                'bank_account_holder' => ['nullable', 'string', 'max:255'],
                'qris_image' => ['nullable', 'string', 'max:2048'],
                'whatsapp_number' => ['nullable', 'string', 'max:50'],
                'payment_instruction' => ['nullable', 'string'],
                'suggested_amounts' => ['nullable', 'array'],
            ],
            'footer-settings' => [
                'description' => ['nullable', 'string'],
                'copyright_text' => ['nullable', 'string', 'max:255'],
                'quick_links' => ['nullable', 'array'],
                'social_links' => ['nullable', 'array'],
            ],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_name.required' => 'Nama website wajib diisi dan tidak boleh kosong.',
            'title.required' => 'Judul wajib diisi dan tidak boleh kosong.',
            'description.required' => 'Deskripsi singkat wajib diisi dan tidak boleh kosong.',
            'email.email' => 'Format alamat email tidak valid.',
            'instagram_url.url' => 'Tautan Instagram tidak valid (contoh: https://instagram.com/yayasan.gsu).',
            'facebook_url.url' => 'Tautan Facebook tidak valid (contoh: https://facebook.com/yayasangsu).',
            'youtube_url.url' => 'Tautan YouTube tidak valid (contoh: https://youtube.com/@yayasangsu).',
            'tiktok_url.url' => 'Tautan TikTok tidak valid (contoh: https://tiktok.com/@gerakansedekahumat).',
            'google_maps_embed.regex' => 'Tautan peta harus berasal dari fitur Sematkan Peta Google Maps (berawalan https://www.google.com/maps/embed).',
            'collected_amount.integer' => 'Dana terkumpul harus berupa angka bulat.',
            'target_amount.integer' => 'Target dana harus berupa angka bulat.',
        ];
    }
}
