<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Filament\Resources\InstallerResource\Pages\ManageInstallers;
use App\Models\Installer;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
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

final class InstallerResource extends Resource
{
    protected static ?string $model = Installer::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('filament/resources/installer.fields.name.label'))
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label(__('filament/resources/installer.fields.type.label'))
                    ->options([
                        'persona_fisica' => 'Individual',
                        'ditta_individuale' => 'Sole proprietorship',
                        'societa' => 'Company',
                    ])
                    ->nullable(),
                TextInput::make('partita_iva')
                    ->label(__('filament/resources/installer.fields.partita_iva.label'))
                    ->maxLength(64),
                TextInput::make('codice_fiscale')
                    ->label(__('filament/resources/installer.fields.codice_fiscale.label'))
                    ->maxLength(32),
                TextInput::make('pec')
                    ->label(__('filament/resources/installer.fields.pec.label'))
                    ->maxLength(255),
                TextInput::make('address')
                    ->label(__('filament/resources/installer.fields.address.label'))
                    ->maxLength(255),
                TextInput::make('city')
                    ->label(__('filament/resources/installer.fields.city.label'))
                    ->maxLength(100),
                TextInput::make('postal_code')
                    ->label(__('filament/resources/installer.fields.postal_code.label'))
                    ->maxLength(20),
                TextInput::make('province')
                    ->label(__('filament/resources/installer.fields.province.label'))
                    ->maxLength(2),
                TextInput::make('country')
                    ->label(__('filament/resources/installer.fields.country.label'))
                    ->maxLength(100)
                    ->default('Italia'),
                TextInput::make('website')
                    ->label(__('filament/resources/installer.fields.website.label'))
                    ->url()
                    ->maxLength(255),
                TextInput::make('phone_secondary')
                    ->label(__('filament/resources/installer.fields.phone_secondary.label'))
                    ->maxLength(50),
                TextInput::make('contact_name')
                    ->label(__('filament/resources/installer.fields.contact_name.label'))
                    ->maxLength(255),
                TextInput::make('contact_phone')
                    ->label(__('filament/resources/installer.fields.contact_phone.label'))
                    ->maxLength(50),
                TextInput::make('contact_email')
                    ->label(__('filament/resources/installer.fields.contact_email.label'))
                    ->email()
                    ->maxLength(255),
                TextInput::make('iban')
                    ->label(__('filament/resources/installer.fields.iban.label'))
                    ->maxLength(64),
                TextInput::make('payment_terms')
                    ->label(__('filament/resources/installer.fields.payment_terms.label'))
                    ->maxLength(255),
                TextInput::make('hourly_rate')
                    ->label(__('filament/resources/installer.fields.hourly_rate.label'))
                    ->numeric(),
                TextInput::make('rea')
                    ->label(__('filament/resources/installer.fields.rea.label'))
                    ->maxLength(50),
                TagsInput::make('zones')
                    ->label(__('filament/resources/installer.fields.zones.label')),
                TextInput::make('radius_km')
                    ->label(__('filament/resources/installer.fields.radius_km.label'))
                    ->numeric()
                    ->minValue(0),
                TextInput::make('capacity_per_week')
                    ->label(__('filament/resources/installer.fields.capacity_per_week.label'))
                    ->numeric()
                    ->minValue(0),
                TagsInput::make('specializations')
                    ->label(__('filament/resources/installer.fields.specializations.label')),
                TagsInput::make('certifications')
                    ->label(__('filament/resources/installer.fields.certifications.label')),
                DatePicker::make('insurance_expires_at')
                    ->label(__('filament/resources/installer.fields.insurance_expires_at.label')),
                DatePicker::make('durc_expires_at')
                    ->label(__('filament/resources/installer.fields.durc_expires_at.label')),
                Select::make('status')
                    ->label(__('filament/resources/installer.fields.status.label'))
                    ->options([
                        'attivo' => 'Active',
                        'inattivo' => 'Inactive',
                        'sospeso' => 'Suspended',
                    ])
                    ->nullable(),
                Select::make('rating')
                    ->label(__('filament/resources/installer.fields.rating.label'))
                    ->options([
                        1 => '1',
                        2 => '2',
                        3 => '3',
                        4 => '4',
                        5 => '5',
                    ])
                    ->nullable(),
                FileUpload::make('documents')
                    ->label(__('filament/resources/installer.fields.documents.label'))
                    ->disk('public')
                    ->directory('installer-documents')
                    ->multiple()
                    ->reorderable()
                    ->acceptedFileTypes([
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'text/plain',
                        'image/png',
                        'image/jpeg',
                        'image/webp',
                        'application/zip',
                    ])
                    ->maxSize(20480)
                    ->storeFileNamesIn('document_file_names')
                    ->columnSpanFull(),
                Textarea::make('internal_notes')
                    ->label(__('filament/resources/installer.fields.internal_notes.label'))
                    ->columnSpanFull(),
                Textarea::make('availability')
                    ->label(__('filament/resources/installer.fields.availability.label'))
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('filament/resources/installer.fields.name.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('email')
                    ->label(__('filament/resources/installer.fields.email.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('filament/resources/installer.fields.phone.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('city')
                    ->label(__('filament/resources/installer.fields.city.label'))
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label(__('filament/resources/installer.fields.status.label'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'attivo' => 'success',
                        'sospeso' => 'warning',
                        'inattivo' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('filament/resources/installer.fields.created_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label(__('filament/resources/installer.fields.updated_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->label(__('filament/resources/installer.fields.deleted_at.label'))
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
            'index' => ManageInstallers::route('/'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('filament/resources/installer.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/resources/installer.plural_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/resources/installer.navigation_label');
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
