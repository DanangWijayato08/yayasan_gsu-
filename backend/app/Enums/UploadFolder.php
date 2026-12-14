<?php

namespace App\Enums;

enum UploadFolder: string
{
    case Logos = 'logos';
    case Hero = 'hero';
    case Programs = 'programs';
    case Galleries = 'galleries';
    case Donation = 'donation';
    case About = 'about';
    case Qris = 'qris';
    case Uploads = 'uploads';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function requiresLossless(): bool
    {
        return $this === self::Qris || $this === self::Logos;
    }
}
