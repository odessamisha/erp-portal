<?php

namespace App\Filament\Resources\Clients\RelationManagers;

use App\Enums\MonthName;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use App\Models\OperationAuto;
use App\Models\Operation;
use App\Filament\Resources\Operations\OperationResource;

class OperationsRelationManager extends RelationManager
{
    protected static string $relationship = 'operations';
    protected static ?string $title ='Просмотр операций';
    public static function getTabComponent(Model $ownerRecord, string $pageClass): Tab
    {
        return Tab::make('Список операций')
            ->badge($ownerRecord->operations()->count())
            ->badgeColor('info')
            ->badgeTooltip('Кол-во операций клиента')
            ->icon('heroicon-m-calculator');
    }

    

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('operation_type')
                    ->label('Тип операции')
                    ->options(['payroll' => 'Payroll', 'incoming' => 'Incoming'])
                    ->required(),
                //TextInput::make(''),    
                
                TextInput::make('total')
                    ->label('Сумма операции')
                    ->required()
                    ->numeric()
                    ->default(0),

                Select::make('period_year')
                    ->label('Год начисления')
                    ->required()
                    ->options(
                        array_combine(
                            range(date('Y'), date('Y') + 10),
                            range(date('Y'), date('Y') + 10)
                        )
                    ),
                    
                Select::make('period_month')
                    ->label('Месяц операции')
                    ->options(MonthName::class)
                    ->required(),
                
                    Textarea::make('note')
                    ->label('Содержание операции')
                    ->columnSpanFull(),
                
                    TextInput::make('attachment')
                    ->label('Приложение'),
                
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            //->recordUrl(
            //            fn (Operation $record): string => OperationResource::getUrl('view', ['record' => $record])
            //        )
            ->columns([
                TextColumn::make('operation_flow')
                    ->label('Тип операции')
                    
                    ->searchable()
                    ->badge(),
                
                    TextColumn::make('operation_period')
                    ->label('Период')
                    ->state(fn ($record) => "{$record->period_month->getLabel()} {$record->period_year}")
                    ->searchable(['period_month', 'period_year']),
                
                TextColumn::make('operation_autos_count')
                    ->numeric()
                    ->label('Кол-во машин')
                    ->badge()
                    ->counts(['operation_autos' => fn (Builder $query) => $query,])
                   ,
                
                TextColumn::make('total')
                    ->label('Сумма операции')
                    ->money('uah')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Содержание')
                    ->wrap()
                    ->limit(10)
                    ->lineClamp(3)
                    ->formatStateUsing(fn (string $state): ?HtmlString => new HtmlString($state))
                    ->tooltip(function (TextColumn $column): ?HtmlString {
                        $state = $column->getState();
                        if (strlen($state) <= $column->getCharacterLimit()) {
                            return null;
                        }
                        return new HtmlString($state); // показує повний текст у тултіпі, якщо він обрізаний
                    })    
                    ->searchable(),

                    
                    TextColumn::make('operation_ts')
                    ->label('Дата операции')
                    ->dateTime('d.m.Y H:i:s')
                    ->sortable(),
            ])       
            ->filters([
                //
            ])
            ->headerActions([
               // CreateAction::make(),
              //  AssociateAction::make(),
              //Action::make('custom_action')->label('Custom action'),
            ])
            ->recordActions([
                //EditAction::make(),
                //ViewAction::make(),
               // DeleteAction::make(),
                Action::make('OperationDetail')
                    ->label('Детали операции')
                    ->modal()
                    ->modalSubmitAction(false)
                    ->modalCancelAction(fn() => null)
                    ->modalHeading(fn (Operation $record) => "Позиции операции #{$record->id}")
                    //->modalContent(fn($record) => view('operationViewAutos', ['record' => $record]))
                    ->modalContent(fn (Operation $record) => view('filament.modals.operation-autos', [
                        'operation' => $record,
                    ]))
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    } 
}
