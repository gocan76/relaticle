<?php

declare(strict_types=1);

use App\Models\Quotation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Exceptions\FileUnacceptableForCollection;

mutates(Quotation::class);

test('quotation stores attachments in the attachments collection', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->image('foto.png'))
        ->toMediaCollection('attachments');

    $media = $quotation->getMedia('attachments');

    expect($media)->toHaveCount(1)
        ->and($media->first()->collection_name)->toBe('attachments')
        ->and($media->first()->file_name)->toBe('foto.png')
        ->and($media->first()->mime_type)->toBe('image/png');

    Storage::disk('public')->assertExists("{$media->first()->getKey()}/{$media->first()->file_name}");
});

test('quotation accepts pdf attachments', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $media = $quotation
        ->addMediaFromString("%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF")
        ->usingFileName('offerta.pdf')
        ->toMediaCollection('attachments');

    expect($media->mime_type)->toBe('application/pdf')
        ->and($quotation->getMedia('attachments'))->toHaveCount(1);
});

test('quotation rejects attachments with a disallowed mime type', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->create('nota.txt', 1, 'text/plain'))
        ->toMediaCollection('attachments');
})->throws(FileUnacceptableForCollection::class);

test('quotation stores documents in the esecutivo collection', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->image('esecutivo.png'))
        ->toMediaCollection('esecutivo');

    $media = $quotation->getMedia('esecutivo');

    expect($media)->toHaveCount(1)
        ->and($media->first()->collection_name)->toBe('esecutivo')
        ->and($media->first()->file_name)->toBe('esecutivo.png');
});

test('quotation rejects esecutivo documents with a disallowed mime type', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->create('nota.txt', 1, 'text/plain'))
        ->toMediaCollection('esecutivo');
})->throws(FileUnacceptableForCollection::class);

test('quotation stores documents in the storico collection', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->image('storico.png'))
        ->toMediaCollection('storico');

    $media = $quotation->getMedia('storico');

    expect($media)->toHaveCount(1)
        ->and($media->first()->collection_name)->toBe('storico')
        ->and($media->first()->file_name)->toBe('storico.png');
});

test('quotation rejects storico documents with a disallowed mime type', function (): void {
    Storage::fake('public');

    $quotation = Quotation::factory()->create();

    $quotation
        ->addMedia(UploadedFile::fake()->create('nota.txt', 1, 'text/plain'))
        ->toMediaCollection('storico');
})->throws(FileUnacceptableForCollection::class);
