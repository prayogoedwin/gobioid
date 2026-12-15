<?php

namespace App\Enums;

enum EpisodeStatus: string
{
    case Draft = 'draft';
    case Submitted = 'submitted';
    case Revision = 'revision';
    case Scheduled = 'scheduled';
    case Published = 'published';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Submitted => 'Menunggu review',
            self::Revision => 'Revisi',
            self::Scheduled => 'Terjadwal',
            self::Published => 'Terbit',
            self::Rejected => 'Ditolak',
        };
    }
}
