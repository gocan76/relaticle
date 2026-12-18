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

        $replacedMedia = $quotation->getMedia($collection)
            ->filter(static fn (Media $media): bool => mb_strtolower((string) $media->getAttributeValue('name')) === $incomingName);

        $storedMedia = $quotation->addMediaFromString((string) $file->get())
            ->addCustomHeaders([...['ContentType' => $file->getMimeType()], ...$customHeaders])
            ->usingFileName($fileName)
            ->usingName($name)
            ->storingConversionsOnDisk($conversionsDisk)
            ->withCustomProperties($customProperties)
            ->withManipulations($manipulations)
            ->withResponsiveImagesIf($responsiveImages)
            ->withProperties($properties)
            ->toMediaCollection($collection, $diskName);

        $nextVersion = $this->nextVersion($quotation, $incomingName);

        foreach ($replacedMedia as $media) {
            $media->setCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY, $nextVersion);
            $media->setAttribute('collection_name', 'storico');
            $media->save();

            $nextVersion++;
        }

        return $storedMedia;
    }

    private function nextVersion(Quotation $quotation, string $incomingName): int
    {
        $latestVersion = 0;

        foreach ($quotation->getMedia('storico') as $media) {
            if (mb_strtolower((string) $media->getAttributeValue('name')) !== $incomingName) {
                continue;
            }

            $version = $media->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY);

            if (is_int($version)) {
                $latestVersion = max($latestVersion, $version);
            }
        }

        return $latestVersion + 1;
    }
}
