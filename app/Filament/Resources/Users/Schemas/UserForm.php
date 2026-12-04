<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('User Information')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Full Name')
                            ->placeholder('Enter your full name')
                            ->maxLength(255)
                            ->required(),

                        TextInput::make('role')
                            ->required()
                            ->numeric()
                            ->default(0),

                        TextInput::make('email')
                            ->label('Email address')
                            ->placeholder('user@example.com')
                            ->email()
                            ->maxLength(255)
                            ->unique(User::class,'email', ignoreRecord: true)
                            ->required(),
                        
                        TextInput::make('password')
                            ->label('Password')
                            ->password()
                            ->revealable()
                            ->required(fn(string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->dehydrateStateUsing(fn(string $state): string => Hash::make($state))
                            ->dehydrated(fn(?string $state): bool => filled($state))
                            ->helperText(fn(string $operation): string => $operation === 'edit' ? 'Leave empty to keep the current password.' : '')
                            ->columnSpanFull(),
                    ]),
                ]);    
    }
}
