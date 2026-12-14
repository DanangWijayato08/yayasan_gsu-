<?php

namespace App\Enums;

enum ContactStatus: string
{
    case Unread = 'unread';
    case Read = 'read';
    case Archived = 'archived';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
