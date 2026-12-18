<?php

namespace App\Filament\Resources\PayLoads;

use App\Filament\Resources\PayLoads\Pages\ListPayLoads;
use App\Filament\Resources\PayLoads\Tables\PayLoadsTable;
use App\Models\PayLoad;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Override;
use UnitEnum;

class PayLoadResource extends Resource
{
    protected static ?string $model = PayLoad::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';
    protected static string | UnitEnum | null $navigationGroup = 'Основные Операции';
    protected static ?int $navigationSort = 3;

    protected static ?string $pluralModelLabel = 'Протокол Импортов';



    public static function table(Table $table): Table
    {
        return PayLoadsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayLoads::route('/'),
        ];
    }
}
