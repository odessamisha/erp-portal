<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Illuminate\Contracts\Support\Htmlable;

enum MonthName:string implements HasLabel
{
    case JAN = 'Январь';
    case FEB = 'Февраль';
    case MAR = 'Mar';
    case APR = 'Apr';
    case MAY = 'May';
    case JUN = 'Jun';
    case JUL = 'Jul';
    case AUG = 'Aug';
    case SEP = 'Sep';
    case OCT = 'Oct';
    case NOV = 'Nov';
    case DEC = 'Dec';
    //
    public function getLabel(): string|Htmlable|null
    {
        // TODO: Implement getLabel() method.
        return match ($this) {
            self::JAN => 'Январь',
            self::FEB => 'Февраль',
            self::MAR => 'Март',
            self::APR => 'Апрель',
            self::MAY => 'Май',
            self::JUN => 'Июнь',
            self::JUL => 'Июль',
            self::AUG => 'Август',
            self::SEP => 'Сентябрь',
            self::OCT => 'Октябрь',
            self::NOV => 'Ноябрь',
            self::DEC => 'Декабрь',
        };
    }
    
    public function getUkrLabel(): string|Htmlable|null
    {
        // TODO: Implement getLabel() method.
        return match ($this) {
            self::JAN => 'Січень',
            self::FEB => 'Лютий',
            self::MAR => 'Березень',
            self::APR => 'Квітень',
            self::MAY => 'Травень',
            self::JUN => 'Червень',
            self::JUL => 'Липень',
            self::AUG => 'Серпень',
            self::SEP => 'Вересень',
            self::OCT => 'Жовтень',
            self::NOV => 'Листопад',
            self::DEC => 'Грудень',
        };
    }

    
}
