<?php

namespace App\Filament\Resources\PayLoads\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayLoadsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                
                TextColumn::make('provider.name')
                    ->label('Постащик услуг')
                    ->sortable()
                    ->searchable(),
                
                    TextColumn::make('name')
                    ->label('Дата импорта')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('qty')
                    ->label('Кол-во')
                    ->numeric()
                    ->sortable(),
                
                TextColumn::make('suma')
                    ->label('Общая сумма')
                    ->money('UAH')
                    ->sortable(),
                
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name','desc')
            ->filters([
                //
            ])
            ->recordActions([
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
