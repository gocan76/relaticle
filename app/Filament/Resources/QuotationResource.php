<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Actions\Quotation\SendQuotation;
use App\Actions\Quotation\StoreEsecutivoMedia;
use App\Actions\Quotation\UpdateQuotation;
use App\Enums\QuotationArea;
use App\Enums\QuotationItemUnit;
use App\Enums\QuotationStatus;
use App\Filament\Resources\QuotationResource\Pages\ListQuotations;
use App\Filament\Resources\QuotationResource\Pages\ViewQuotation;
use App\Models\Quotation;
use App\Models\User;
use App\Services\EasyfattXmlExporter;
use Barryvdh\DomPDF\Facade\Pdf;
use Closure;
use DateTimeInterface;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use League\Flysystem\UnableToCheckFileExistence;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class QuotationResource extends Resource
{
    protected static ?string $model = Quotation::class;

    protected static ?string $recordTitleAttribute = 'number';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-currency-euro';

    protected static ?int $navigationSort = 21;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                Section::make(__('filament/resources/quotation.sections.header.title'))
                    ->schema([
                        TextInput::make('number')
                            ->label(__('filament/resources/quotation.fields.number.label'))
                            ->disabled()
                            ->visible(fn (?Quotation $record): bool => $record !== null),
                        Select::make('company_id')
                            ->label(__('filament/resources/quotation.fields.company.label'))
                            ->relationship('company', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        Select::make('status')
                            ->label(__('filament/resources/quotation.fields.status.label'))
                            ->options(QuotationStatus::class)
                            ->default(QuotationStatus::Draft)
                            ->required(),
                        Select::make('payment_name')
                            ->label(__('filament/resources/quotation.fields.payment_name.label'))
                            ->options([
                                Quotation::PAYMENT_METHOD_DEPOSIT_50 => Quotation::PAYMENT_METHOD_DEPOSIT_50,
                                'Bonifico bancario' => 'Bonifico bancario',
                                'Contanti' => 'Contanti',
                                'Rimessa diretta' => 'Rimessa diretta',
                                'Ricevuta bancaria' => 'Ricevuta bancaria',
                                'Assegno' => 'Assegno',
                                'Carta di credito' => 'Carta di credito',
                                'Bollettino postale' => 'Bollettino postale',
                                'RID' => 'RID',
                            ])
                            ->searchable()
                            ->nullable(),
                        DatePicker::make('issued_at')
                            ->label(__('filament/resources/quotation.fields.issued_at.label')),
                        DatePicker::make('valid_until')
                            ->label(__('filament/resources/quotation.fields.valid_until.label')),
                        Textarea::make('notes')
                            ->label(__('filament/resources/quotation.fields.notes.label'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),

                Section::make(__('filament/resources/quotation.sections.fornitura.title'))
                    ->schema([
                        self::fornituraRepeater(),
                    ])
                    ->collapsible(),
            ])
                ->columnSpanFull(),

            Section::make(__('filament/resources/quotation.sections.areas.title'))
                ->schema(self::areaFields())
                ->columns(2)
                ->collapsible()
                ->columnSpanFull(),

            Grid::make(3)->schema([
                Section::make(__('filament/resources/quotation.sections.sopralluogo.title'))
                    ->schema([
                        self::mediaUploadField('attachments'),
                    ])
                    ->collapsible(),
                Section::make(__('filament/resources/quotation.sections.esecutivo.title'))
                    ->schema([
                        self::mediaUploadField('esecutivo'),
                    ])
                    ->collapsible(),
                Section::make(__('filament/resources/quotation.sections.storico.title'))
                    ->schema([
                        self::mediaUploadField('storico'),
                    ])
                    ->collapsible(),
            ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')
                    ->label(__('filament/resources/quotation.fields.number.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('company.name')
                    ->label(__('filament/resources/quotation.fields.company.label'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('filament/resources/quotation.fields.status.label'))
                    ->badge()
                    ->color(fn (QuotationStatus $state): string => $state->getColor()),
                TextColumn::make('total_amount')
                    ->label(__('filament/resources/quotation.fields.total.label'))
                    ->numeric(2),
                TextColumn::make('issued_at')
                    ->label(__('filament/resources/quotation.fields.issued_at.label'))
                    ->date()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label(__('filament/resources/quotation.fields.created_at.label'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('filament/resources/quotation.fields.status.label'))
                    ->options(QuotationStatus::class),
            ])
            ->recordActions([
                self::previewAction(),
                self::exportEasyfattAction(),
                ActionGroup::make([
                    ViewAction::make(),
                    self::editAction(),
                    self::sendAction(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::exportEasyfattBulkAction(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function editAction(): EditAction
    {
        return EditAction::make()
            ->modalWidth(Width::SevenExtraLarge)
            ->requiresConfirmation(fn (Component $livewire): bool => (bool) data_get($livewire, 'confirmEsecutivoOverwrite', false))
            ->modalDescription(fn (Component $livewire): ?string => (bool) data_get($livewire, 'confirmEsecutivoOverwrite', false)
                ? (string) __('filament/resources/quotation.actions.edit.overwrite_description')
                : null)
            ->beforeFormValidated(function (Action $action, Component $livewire, Quotation $record): void {
                if (! self::hasDuplicateEsecutivoFiles($record, data_get($livewire, 'mountedActions.0.data.esecutivo', []))) {
                    data_set($livewire, 'confirmEsecutivoOverwrite', false);

                    return;
                }

                if (data_get($livewire, 'confirmEsecutivoOverwrite', false)) {
                    return;
                }

                data_set($livewire, 'confirmEsecutivoOverwrite', true);
                $action->halt();
            })
            ->using(function (Quotation $record, array $data, Component $livewire): Quotation {
                /** @var User $user */
                $user = auth()->user();

                $quotation = resolve(UpdateQuotation::class)->execute($user, $record, $data);

                data_set($livewire, 'confirmEsecutivoOverwrite', false);

                return $quotation;
            });
    }

    public static function sendAction(): Action
    {
        return Action::make('send')
            ->label(__('filament/resources/quotation.actions.send.label'))
            ->icon('heroicon-o-paper-airplane')
            ->color('primary')
            ->visible(fn (Quotation $record): bool => $record->status === QuotationStatus::Draft)
            ->modalHeading(__('filament/resources/quotation.actions.send.confirm_heading'))
            ->modalDescription(fn (Quotation $record): string => __('filament/resources/quotation.actions.send.confirm_description', [
                'company' => optional($record->company)->name ?? '',
            ]))
            ->modalSubmitActionLabel(__('filament/resources/quotation.actions.send.label'))
            ->form([
                Textarea::make('message')
                    ->label(__('filament/resources/quotation.actions.send.message_label'))
                    ->default(__('filament/resources/quotation.actions.send.message_default'))
                    ->required()
                    ->autofocus()
                    ->rows(6)
                    ->columnSpanFull(),
                TagsInput::make('cc')
                    ->label(__('filament/resources/quotation.actions.send.cc_label'))
                    ->placeholder(__('filament/resources/quotation.actions.send.cc_placeholder'))
                    ->rules(['array'])
                    ->columnSpanFull(),
                TagsInput::make('bcc')
                    ->label(__('filament/resources/quotation.actions.send.bcc_label'))
                    ->placeholder(__('filament/resources/quotation.actions.send.bcc_placeholder'))
                    ->rules(['array'])
                    ->columnSpanFull(),
            ])
            ->successNotificationTitle(__('filament/resources/quotation.actions.send.success'))
            ->action(function (Quotation $record, array $data): void {
                /** @var User $user */
                $user = auth()->user();

                resolve(SendQuotation::class)->execute(
                    $user,
                    $record,
                    $data['message'],
                    $data['cc'] ?? [],
                    $data['bcc'] ?? [],
                );
            });
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')
            ->label(__('filament/resources/quotation.actions.preview.label'))
            ->icon('heroicon-o-eye')
            ->tooltip(__('filament/resources/quotation.actions.preview.label'))
            ->action(function (Quotation $record): StreamedResponse {
                /** @var User $user */
                $user = auth()->user();

                abort_unless($user->can('view', $record), 403);

                $pdf = Pdf::loadView('pdf.quotation', [
                    'quotation' => $record->loadMissing(['company', 'team']),
                    'areas' => QuotationArea::cases(),
                ])->output();

                return response()->streamDownload(
                    function () use ($pdf): void {
                        echo $pdf;
                    },
                    'quotation-'.$record->number.'.pdf',
                    ['Content-Type' => 'application/pdf'],
                    'inline',
                );
            });
    }

    public static function exportEasyfattAction(): Action
    {
        return Action::make('exportEasyfatt')
            ->label(__('filament/resources/quotation.actions.export_easyfatt.label'))
            ->icon('heroicon-o-arrow-down-tray')
            ->color('success')
            ->tooltip(__('filament/resources/quotation.actions.export_easyfatt.label'))
            ->action(function (Quotation $record): StreamedResponse {
                $xml = resolve(EasyfattXmlExporter::class)->generate(collect([$record]));

                return response()->streamDownload(
                    function () use ($xml): void {
                        echo $xml;
                    },
                    self::exportFilename($record),
                    ['Content-Type' => 'application/xml; charset=UTF-8'],
                );
            });
    }

    public static function exportEasyfattBulkAction(): BulkAction
    {
        return BulkAction::make('exportEasyfatt')
            ->label(__('filament/resources/quotation.actions.export_easyfatt.label'))
            ->icon('heroicon-o-arrow-down-tray')
            ->action(function (Collection $records): StreamedResponse {
                $xml = resolve(EasyfattXmlExporter::class)->generate($records);

                return response()->streamDownload(
                    function () use ($xml): void {
                        echo $xml;
                    },
                    'easyfatt-'.now()->format('Ymd-His').'.xml',
                    ['Content-Type' => 'application/xml; charset=UTF-8'],
                );
            });
    }

    private static function exportFilename(Quotation $record): string
    {
        $number = $record->getAttribute('number');

        return 'preventivo-'.Str::slug(is_string($number) && $number !== '' ? $number : (string) $record->getKey()).'.xml';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuotations::route('/'),
            'view' => ViewQuotation::route('/{record}'),
        ];
    }

    public static function getModelLabel(): string
    {
        return __('filament/resources/quotation.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/resources/quotation.plural_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/resources/quotation.navigation_label');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('company');
    }

    private static function mediaUploadField(string $collection): SpatieMediaLibraryFileUpload
    {
        $field = SpatieMediaLibraryFileUpload::make($collection)
            ->collection($collection)
            ->hiddenLabel()
            ->multiple()
            ->panelLayout('list')
            ->reorderable()
            ->openable()
            ->downloadable()
            ->acceptedFileTypes([
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
            ])
            ->maxSize(10240)
            ->columnSpanFull()
            ->getUploadedFileUsing(static function (SpatieMediaLibraryFileUpload $component, string $file): ?array {
                $record = $component->getRecord();

                if (! $record instanceof Model) {
                    return null;
                }

                $media = $record->getRelationValue('media')->firstWhere('uuid', $file);

                if (! $media instanceof Media) {
                    return null;
                }

                $url = null;

                if ($component->getVisibility() === 'private') {
                    $conversion = $component->getConversion();

                    try {
                        $url = $media->getTemporaryUrl(
                            now()->addMinutes(config('filament.temporary_file_url_expiry_minutes', 30))->endOfHour(),
                            (filled($conversion) && $media->hasGeneratedConversion($conversion)) ? $conversion : '',
                        );
                    } catch (Throwable $exception) {
                        // This driver does not support creating temporary URLs.
                    }
                }

                if ($component->getConversion() && $media->hasGeneratedConversion($component->getConversion())) {
                    $url ??= $media->getUrl($component->getConversion());
                }

                $url ??= $media->getUrl();

                $name = Str::limit(self::mediaDisplayName($media), 50, '…');

                if (($createdAt = $media->getAttributeValue('created_at')) instanceof DateTimeInterface) {
                    $name .= "\n".$createdAt->format('d/m/Y H:i');
                }

                if ($component->getCollection() === 'storico') {
                    $version = self::mediaVersion($media);

                    if ($version !== null) {
                        $name = $version."\n".$name;
                    }
                }

                return [
                    'name' => $name,
                    'size' => $media->getAttributeValue('size'),
                    'type' => $media->getAttributeValue('mime_type'),
                    'url' => Str::sanitizeUrl($url),
                ];
            });

        if ($collection === 'esecutivo') {
            $field
                ->saveUploadedFileUsing(self::overwriteEsecutivoFile())
                ->saveRelationshipsUsing(static function (SpatieMediaLibraryFileUpload $component): void {
                    $component->saveUploadedFiles();
                    $component->deleteAbandonedFiles();
                });
        }

        if ($collection === 'storico') {
            $field
                ->loadStateFromRelationshipsUsing(static function (SpatieMediaLibraryFileUpload $component, HasMedia $record): void {
                    /** @var Model&HasMedia $record */
                    $media = $record->load('media')->getMedia('storico')
                        ->sortBy(
                            static fn (Media $media): string => mb_strtolower(self::mediaDisplayName($media)),
                            SORT_NATURAL,
                        )
                        ->values()
                        ->mapWithKeys(static fn (Media $media): array => [
                            (string) $media->getAttributeValue('uuid') => (string) $media->getAttributeValue('uuid'),
                        ])
                        ->all();

                    $component->rawState($media);
                })
                ->saveRelationshipsUsing(static function (SpatieMediaLibraryFileUpload $component): void {
                    $record = $component->getRecord();

                    if ($record instanceof Quotation) {
                        $oldUuids = array_keys((array) $component->getOldRawState());
                        $newlyArchivedMedia = $record->getMedia('storico')
                            ->whereNotIn('uuid', $oldUuids)
                            ->filter(static fn (Media $media): bool => is_int($media->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY)))
                            ->mapWithKeys(static function (Media $media): array {
                                $uuid = (string) $media->getAttributeValue('uuid');

                                return [$uuid => $uuid];
                            })
                            ->all();

                        $component->rawState([
                            ...(array) $component->getRawState(),
                            ...$newlyArchivedMedia,
                        ]);
                    }

                    $component->deleteAbandonedFiles();
                    $component->saveUploadedFiles();
                });
        }

        return $field;
    }

    public static function mediaDisplayName(Media $media): string
    {
        $name = (string) ($media->getAttributeValue('name') ?: $media->getAttributeValue('file_name'));
        $extension = pathinfo((string) $media->getAttributeValue('file_name'), PATHINFO_EXTENSION);

        if ($extension !== '' && ! str_ends_with($name, ".{$extension}")) {
            $name .= ".{$extension}";
        }

        return $name;
    }

    public static function mediaVersion(Media $media): ?string
    {
        $version = $media->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY);

        return is_int($version) && $version > 0 ? "v.{$version}" : null;
    }

    private static function hasDuplicateEsecutivoFiles(Quotation $record, mixed $state): bool
    {
        $incomingNames = collect((array) $state)
            ->filter(static fn (mixed $file): bool => $file instanceof TemporaryUploadedFile)
            ->map(static fn (TemporaryUploadedFile $file): string => mb_strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)))
            ->filter()
            ->unique();

        if ($incomingNames->isEmpty()) {
            return false;
        }

        return $record->getMedia('esecutivo')
            ->pluck('name')
            ->map(static fn (mixed $name): string => mb_strtolower((string) $name))
            ->filter()
            ->intersect($incomingNames)
            ->isNotEmpty();
    }

    private static function overwriteEsecutivoFile(): Closure
    {
        return static function (SpatieMediaLibraryFileUpload $component, TemporaryUploadedFile $file, ?Model $record): ?string {
            if (! $record instanceof Quotation) {
                return $component->getUploadedFileNameForStorage($file);
            }

            try {
                if (! $file->exists()) {
                    return null;
                }
            } catch (UnableToCheckFileExistence) {
                return null;
            }

            $media = resolve(StoreEsecutivoMedia::class)->execute(
                $record,
                $file,
                $component->getCollection() ?? 'default',
                $component->getUploadedFileNameForStorage($file),
                $component->getMediaName($file) ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                $component->getConversionsDisk() ?? '',
                $component->getCustomHeaders(),
                $component->getCustomProperties($file),
                $component->getManipulations(),
                $component->hasResponsiveImages(),
                $component->getProperties(),
                $component->getDiskName(),
            );

            return $media->getAttributeValue('uuid');
        };
    }

    private static function fornituraRepeater(): Repeater
    {
        return Repeater::make('fornitura_items')
            ->hiddenLabel()
            ->schema([
                TextInput::make('description')
                    ->label(__('filament/resources/quotation.fields.fornitura.description'))
                    ->required()
                    ->columnSpanFull(),
                Select::make('unit')
                    ->label(__('filament/resources/quotation.fields.fornitura.unit'))
                    ->options(QuotationItemUnit::class)
                    ->required()
                    ->live(),
                TextInput::make('quantity')
                    ->label(fn (Get $get): string => match ($get('unit')) {
                        QuotationItemUnit::Meter => __('filament/resources/quotation.fields.fornitura.quantity_per_meter'),
                        QuotationItemUnit::SquareMeter => __('filament/resources/quotation.fields.fornitura.quantity_per_square_meter'),
                        default => __('filament/resources/quotation.fields.fornitura.quantity'),
                    })
                    ->required(),
                TextInput::make('unit_price')
                    ->label(fn (Get $get): string => match ($get('unit')) {
                        QuotationItemUnit::Meter => __('filament/resources/quotation.fields.fornitura.price_per_meter'),
                        QuotationItemUnit::SquareMeter => __('filament/resources/quotation.fields.fornitura.price_per_square_meter'),
                        default => __('filament/resources/quotation.fields.fornitura.unit_price'),
                    })
                    ->numeric()
                    ->prefix('€')
                    ->required(),
            ])
            ->columns(3)
            ->addActionLabel(__('filament/resources/quotation.actions.add_fornitura_item'))
            ->reorderable()
            ->collapsible();
    }

    /**
     * @return array<int, TextInput>
     */
    private static function areaFields(): array
    {
        return collect(QuotationArea::cases())
            ->map(fn (QuotationArea $area): TextInput => TextInput::make($area->column())
                ->label($area->getLabel())
                ->numeric()
                ->prefix('€')
                ->default(0)
            )
            ->all();
    }
}
