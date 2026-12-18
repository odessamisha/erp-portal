<?php

namespace App\Filament\Resources\PayLoads\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PayLoadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('provider_id')
                    ->required()
                    ->numeric(),
                TextInput::make('qty')
                    ->required()
                    ->numeric()
                    ->default(1),
                TextInput::make('suma')
                    ->required()
                    ->numeric()
                    ->default(1),
            ]);
    }
}
