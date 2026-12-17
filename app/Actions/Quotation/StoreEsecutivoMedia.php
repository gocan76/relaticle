<?php

declare(strict_types=1);

namespace App\Actions\Quotation;

use App\Models\Quotation;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final readonly class StoreEsecutivoMedia
{
    /**
     * @param  array<string, mixed>  $customHeaders
     * @param  array<string, mixed>  $customProperties
     * @param  array<string, array<string, string>>  $manipulations
     * @param  array<string, mixed>  $properties
     */
    public function execute(
        Quotation $quotation,
        TemporaryUploadedFile $file,
        string $collection,
        string $fileName,
        string $name,
        string $conversionsDisk,
        array $customHeaders,
        array $customProperties,
        array $manipulations,
        bool $responsiveImages,
        array $properties,
        string $diskName,
    ): Media {
        $incomingName = mb_strtolower(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME));

        $quotation->getMedia($collection)
            ->filter(static fn (Media $media): bool => mb_strtolower((string) $media->getAttributeValue('name')) === $incomingName)
            ->each(static function (Media $media): void {
                $media->delete();
            });

        return $quotation->addMediaFromString((string) $file->get())
            ->addCustomHeaders([...['ContentType' => $file->getMimeType()], ...$customHeaders])
            ->usingFileName($fileName)
            ->usingName($name)
            ->storingConversionsOnDisk($conversionsDisk)
            ->withCustomProperties($customProperties)
            ->withManipulations($manipulations)
            ->withResponsiveImagesIf($responsiveImages)
            ->withProperties($properties)
            ->toMediaCollection($collection, $diskName);
    }
}
