<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\SupplierResource\Pages\ManageSuppliers;
use App\Models\Supplier;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Override;

final class SupplierResource extends Resource
{
    protected static ?string $model = Supplier::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 7;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('filament/resources/supplier.fields.name.label'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('filament/resources/supplier.fields.email.label'))
                    ->email()
                    ->maxLength(255)
                    ->nullable(),
                TextInput::make('address')
                    ->label(__('filament/resources/supplier.fields.address.label'))
                    ->maxLength(255),
                TextInput::make('city')
                    ->label(__('filament/resources/supplier.fields.city.label'))
                    ->maxLength(100),
                TextInput::make('postal_code')
                    ->label(__('filament/resources/supplier.fields.postal_code.label'))
                    ->maxLength(20),
                TextInput::make('province')
                    ->label(__('filament/resources/supplier.fields.province.label'))
                    ->maxLength(2),
                TextInput::make('country')
                    ->label(__('filament/resources/supplier.fields.country.label'))
                    ->maxLength(100)
                    ->default('Italia'),
                Textarea::make('description')
                    ->label(__('filament/resources/supplier.fields.description.label'))
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament/resources/supplier.fields.name.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('filament/resources/supplier.fields.email.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('filament/resources/supplier.fields.city.label'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('filament/resources/supplier.fields.created_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('filament/resources/supplier.fields.updated_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label(__('filament/resources/supplier.fields.deleted_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    RestoreAction::make(),
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    RestoreBulkAction::make(),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    #[Override]
    public static function getPages(): array
    {
        return [
            'index' => ManageSuppliers::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('filament/resources/supplier.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/resources/supplier.plural_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/resources/supplier.navigation_label');
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email'];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
