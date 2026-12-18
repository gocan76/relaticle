<?php

declare(strict_types=1);

namespace App\Filament\Resources\QuotationResource\Pages;

use App\Enums\QuotationArea;
use App\Enums\QuotationStatus;
use App\Filament\Concerns\ConfirmsEsecutivoOverwrite;
use App\Filament\Resources\QuotationResource;
use App\Models\Quotation;
use Filament\Actions\DeleteAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class ViewQuotation extends ViewRecord
{
    use ConfirmsEsecutivoOverwrite;

    /** @var class-string<QuotationResource> */
    protected static string $resource = QuotationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            QuotationResource::editAction()
                ->icon('heroicon-o-pencil-square')
                ->label(__('filament/resources/quotation.pages.view.actions.edit.label')),
            QuotationResource::sendAction(),
            DeleteAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Grid::make(2)->schema([
                Section::make(__('filament/resources/quotation.sections.header.title'))
                    ->schema([
                        TextEntry::make('number')
                            ->label(__('filament/resources/quotation.fields.number.label')),
                        TextEntry::make('company.name')
                            ->label(__('filament/resources/quotation.fields.company.label')),
                        TextEntry::make('status')
                            ->label(__('filament/resources/quotation.fields.status.label'))
                            ->badge()
                            ->color(fn (QuotationStatus $state): string => $state->getColor()),
                        TextEntry::make('issued_at')
                            ->label(__('filament/resources/quotation.fields.issued_at.label'))
                            ->date(),
                        TextEntry::make('valid_until')
                            ->label(__('filament/resources/quotation.fields.valid_until.label'))
                            ->date(),
                        TextEntry::make('notes')
                            ->label(__('filament/resources/quotation.fields.notes.label'))
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->collapsible(),

                Section::make(__('filament/resources/quotation.sections.fornitura.title'))
                    ->schema([
                        RepeatableEntry::make('fornitura_items')
                            ->state(fn (Quotation $record): array => $record->fornitura_items_with_totals)
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('description')
                                    ->hiddenLabel(),
                                TextEntry::make('unit_label')
                                    ->hiddenLabel(),
                                TextEntry::make('quantity')
                                    ->hiddenLabel(),
                                TextEntry::make('unit_price')
                                    ->hiddenLabel()
                                    ->numeric(2),
                                TextEntry::make('line_total')
                                    ->hiddenLabel()
                                    ->numeric(2),
                            ])
                            ->table([
                                TableColumn::make(__('filament/resources/quotation.fields.fornitura.description')),
                                TableColumn::make(__('filament/resources/quotation.fields.fornitura.unit')),
                                TableColumn::make(__('filament/resources/quotation.fields.fornitura.quantity')),
                                TableColumn::make(__('filament/resources/quotation.fields.fornitura.unit_price')),
                                TableColumn::make(__('filament/resources/quotation.fields.total.label')),
                            ]),
                    ])
                    ->collapsible(),
            ])
                ->columnSpanFull(),

            Section::make(__('filament/resources/quotation.sections.areas.title'))
                ->schema([
                    ...collect(QuotationArea::cases())
                        ->map(fn (QuotationArea $area): TextEntry => TextEntry::make($area->column())
                            ->label($area->getLabel())
                            ->numeric(2))
                        ->all(),
                    TextEntry::make('subtotal_amount')
                        ->label(__('filament/resources/quotation.fields.subtotal.label'))
                        ->numeric(2),
                    TextEntry::make('iva_amount')
                        ->label(__('filament/resources/quotation.fields.iva.label'))
                        ->numeric(2),
                    TextEntry::make('total_amount')
                        ->label(__('filament/resources/quotation.fields.total.label'))
                        ->numeric(2)
                        ->weight('bold'),
                ])
                ->columns(2)
                ->collapsible()
                ->columnSpanFull(),

            Grid::make(3)->schema([
                Section::make(__('filament/resources/quotation.sections.sopralluogo.title'))
                    ->schema([
                        self::mediaEntry('attachments'),
                    ])
                    ->collapsible(),
                Section::make(__('filament/resources/quotation.sections.esecutivo.title'))
                    ->schema([
                        self::mediaEntry('esecutivo'),
                    ])
                    ->collapsible(),
                Section::make(__('filament/resources/quotation.sections.storico.title'))
                    ->schema([
                        self::mediaEntry('storico'),
                    ])
                    ->collapsible(),
            ])
                ->columnSpanFull(),
        ]);
    }

    private static function mediaEntry(string $collection): RepeatableEntry
    {
        return RepeatableEntry::make($collection)
            ->state(fn (Quotation $record): array => $record->getMedia($collection)
                ->sortBy(
                    static fn (Media $media): string => mb_strtolower(QuotationResource::mediaDisplayName($media)),
                    SORT_NATURAL,
                )
                ->values()
                ->map(fn (Media $media): array => [
                    'version' => QuotationResource::mediaVersion($media),
                    'name' => QuotationResource::mediaDisplayName($media),
                    'size' => $media->human_readable_size,
                    'url' => $media->getUrl(),
                    'created_at' => $media->getAttributeValue('created_at'),
                ])
                ->all())
            ->hiddenLabel()
            ->schema([
                ...($collection === 'storico' ? [
                    TextEntry::make('version')
                        ->label(__('filament/resources/quotation.fields.attachments.version'))
                        ->visible(fn (?string $state): bool => filled($state)),
                ] : []),
                TextEntry::make('name')
                    ->label(__('filament/resources/quotation.fields.attachments.name'))
                    ->url(fn ($get): ?string => $get('url'))
                    ->openUrlInNewTab(),
                TextEntry::make('created_at')
                    ->label(__('filament/resources/quotation.fields.attachments.created_at'))
                    ->dateTime('d/m/Y H:i'),
                TextEntry::make('size')
                    ->label(__('filament/resources/quotation.fields.attachments.size')),
            ]);
    }
}
