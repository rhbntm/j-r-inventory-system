<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ActivityResource\Pages;
use Spatie\Activitylog\Models\Activity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Illuminate\Database\Eloquent\Builder;

class ActivityResource extends Resource
{
    protected static ?string $model = Activity::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    
    protected static ?string $navigationGroup = 'System';
    
    protected static ?int $navigationSort = 99;
    
    protected static ?string $navigationLabel = 'Activity Log';
    
    protected static ?string $modelLabel = 'Activity';
    
    protected static ?string $pluralModelLabel = 'Activities';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Activity Details')
                    ->schema([
                        Forms\Components\TextInput::make('description')
                            ->label('Description')
                            ->disabled()
                            ->columnSpanFull(),
                        
                        Forms\Components\TextInput::make('subject_type')
                            ->label('Subject Type')
                            ->disabled()
                            ->formatStateUsing(fn ($state) => class_basename($state)),
                        
                        Forms\Components\TextInput::make('subject_id')
                            ->label('Subject ID')
                            ->disabled(),
                        
                        Forms\Components\TextInput::make('causer.name')
                            ->label('User')
                            ->disabled()
                            ->default('System'),
                        
                        Forms\Components\TextInput::make('event')
                            ->label('Event')
                            ->disabled(),
                        
                        Forms\Components\DateTimePicker::make('created_at')
                            ->label('Created At')
                            ->disabled(),
                    ])
                    ->columns(2),
                
                Forms\Components\Section::make('Changes')
                    ->schema([
                        Forms\Components\Textarea::make('properties')
                            ->label('Properties (JSON)')
                            ->disabled()
                            ->rows(10)
                            ->formatStateUsing(fn ($state) => json_encode($state, JSON_PRETTY_PRINT))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('M d, Y H:i:s')
                    ->sortable()
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('description')
                    ->label('Activity')
                    ->searchable()
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->description),
                
                Tables\Columns\TextColumn::make('subject_type')
                    ->label('Subject')
                    ->formatStateUsing(fn ($state) => class_basename($state))
                    ->badge()
                    ->color('info')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('subject_id')
                    ->label('ID')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('causer.name')
                    ->label('User')
                    ->default('System')
                    ->searchable(),
                
                Tables\Columns\TextColumn::make('event')
                    ->label('Event')
                    ->badge()
                    ->colors([
                        'success' => 'created',
                        'warning' => 'updated',
                        'danger' => 'deleted',
                    ]),
            ])
            ->filters([
                SelectFilter::make('event')
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                    ]),
                
                SelectFilter::make('subject_type')
                    ->label('Model Type')
                    ->options([
                        'App\\Models\\Product' => 'Product',
                        'App\\Models\\SalesOrder' => 'Sales Order',
                        'App\\Models\\StockMovement' => 'Stock Movement',
                        'App\\Models\\Reservation' => 'Reservation',
                    ]),
                
                Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('until')
                            ->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([
                // No bulk actions for activity log
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListActivities::route('/'),
            'view' => Pages\ViewActivity::route('/{record}'),
        ];
    }
    
    public static function canCreate(): bool
    {
        return false; // Activity logs are created automatically
    }
    
    public static function canEdit($record): bool
    {
        return false; // Activity logs cannot be edited
    }
    
    public static function canDelete($record): bool
    {
        return false; // Activity logs cannot be deleted
    }
}
