<?php

namespace App\Enums;

enum ComplaintStatus: string
{
    case NEW = 'NEW';
    case IN_PROGRESS = 'IN_PROGRESS';
    case CLOSED = 'CLOSED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'Новая',
            self::IN_PROGRESS => 'В работе',
            self::CLOSED => 'Закрыта',
            self::REJECTED => 'Отклонена',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::NEW => 'red',
            self::IN_PROGRESS => 'orange',
            self::CLOSED => 'green',
            self::REJECTED => 'gray',
        };
    }

    public function tailwind(): string
    {
        return match ($this) {
            self::NEW => 'bg-red-100 text-red-700',
            self::IN_PROGRESS => 'bg-orange-100 text-orange-700',
            self::CLOSED => 'bg-green-100 text-green-700',
            self::REJECTED => 'bg-gray-200 text-gray-700',
        };
    }
}
