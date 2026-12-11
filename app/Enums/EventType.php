<?php

namespace App\Enums;

use BackedEnum;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;
use Illuminate\Contracts\Support\Htmlable;


enum EventType: string implements HasColor, HasIcon, HasLabel
{
    case CALL = 'call';
    case TECHNICAL = 'tech';
    case BILLING = 'billing';
    case OTHER = 'other';

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::CALL => 'success',
            self::TECHNICAL => 'warning',
            self::OTHER => 'gray',
            self::BILLING => 'info'
        };
    }


    public function getLabel(): string|Htmlable|null
    {
       return match ($this) {
            self::CALL => 'Звонок',
            self::TECHNICAL => 'Технические изменения',
            self::BILLING => 'Биллинг',
            self::OTHER => 'Другое',
        };

    }

    public function getIcon(): string|Htmlable|null
    {
        return match ($this) {
            self::CALL => 'heroicon-o-phone',
            self::TECHNICAL => 'heroicon-o-wrench-screwdriver',
            self::BILLING => 'heroicon-o-banknotes',
            self::OTHER => 'heroicon-o-ellipsis-horizontal',
        };
    }


}
