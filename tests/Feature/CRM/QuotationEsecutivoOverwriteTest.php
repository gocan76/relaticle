<?php

declare(strict_types=1);

use App\Actions\Quotation\StoreEsecutivoMedia;
use App\Filament\Resources\QuotationResource;
use App\Filament\Resources\QuotationResource\Pages\ViewQuotation;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

mutates(StoreEsecutivoMedia::class, QuotationResource::class, Quotation::class);

test('esecutivo upload saves a new file when no duplicate exists', function (): void {
    Storage::fake('public');

    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;
    $company = Company::factory()->create(['team_id' => $team->getKey()]);
    $quotation = Quotation::factory()->create([
        'team_id' => $team->getKey(),
        'company_id' => $company->getKey(),
    ]);

    $this->actingAs($user);
    Filament::setTenant($team);

    $upload = UploadedFile::fake()->createWithContent('documento.pdf', $pdfContent);

    Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->mountAction('edit')
        ->set('mountedActions.0.data.esecutivo', [$upload])
        ->callMountedAction();

    $media = $quotation->fresh()->getMedia('esecutivo');

    expect($media)->toHaveCount(1)
        ->and($media->first()->name)->toBe('documento');
});

test('esecutivo upload asks for confirmation and archives each replaced version', function (): void {
    Storage::fake('public');

    $pdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF";

    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;
    $company = Company::factory()->create(['team_id' => $team->getKey()]);
    $quotation = Quotation::factory()->create([
        'team_id' => $team->getKey(),
        'company_id' => $company->getKey(),
    ]);

    $existing = $quotation
        ->addMedia(UploadedFile::fake()->createWithContent('documento.pdf', $pdfContent))
        ->usingName('documento')
        ->toMediaCollection('esecutivo');

    $this->actingAs($user);
    Filament::setTenant($team);

    $firstUpload = UploadedFile::fake()->createWithContent('documento.pdf', $pdfContent."\n% first replacement");

    $livewire = Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->mountAction('edit')
        ->set('mountedActions.0.data.esecutivo', [$firstUpload]);

    $livewire->callMountedAction()
        ->assertActionMounted('edit')
        ->assertMountedActionModalSee('A file with the same name already exists in Esecutivo. Do you want to overwrite it?');

    $livewire->callMountedAction();

    $firstCurrent = $quotation->fresh()->getMedia('esecutivo')->sole();
    $firstArchived = $quotation->fresh()->getMedia('storico')->sole();

    expect($firstCurrent->name)->toBe('documento')
        ->and($firstCurrent->getKey())->not->toBe($existing->getKey())
        ->and($firstArchived->getKey())->toBe($existing->getKey())
        ->and($firstArchived->collection_name)->toBe('storico')
        ->and($firstArchived->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY))->toBe(1);

    $secondUpload = UploadedFile::fake()->createWithContent('documento.pdf', $pdfContent."\n% second replacement");

    $secondLivewire = Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->mountAction('edit')
        ->set('mountedActions.0.data.esecutivo', [$secondUpload]);

    $secondLivewire->callMountedAction()
        ->assertActionMounted('edit')
        ->assertMountedActionModalSee('A file with the same name already exists in Esecutivo. Do you want to overwrite it?');

    $secondLivewire->callMountedAction();

    $currentMedia = $quotation->fresh()->getMedia('esecutivo');
    $archivedMedia = $quotation->fresh()->getMedia('storico')
        ->sortBy(fn (Media $media): int => (int) $media->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY))
        ->values();
    $latest = $currentMedia->sole();

    expect($currentMedia)->toHaveCount(1)
        ->and($latest->name)->toBe('documento')
        ->and($latest->getKey())->not->toBe($firstCurrent->getKey())
        ->and($archivedMedia)->toHaveCount(2)
        ->and($archivedMedia->pluck('id')->all())->toBe([$existing->getKey(), $firstCurrent->getKey()])
        ->and($archivedMedia->map(fn (Media $media): mixed => $media->getCustomProperty(Quotation::ESECUTIVO_VERSION_PROPERTY))->all())->toBe([1, 2]);

    Storage::disk('public')->assertExists("{$existing->getKey()}/{$existing->file_name}");
    Storage::disk('public')->assertExists("{$firstCurrent->getKey()}/{$firstCurrent->file_name}");
});

test('storico files explicitly removed from the edit form are still deleted', function (): void {
    Storage::fake('public');

    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;
    $company = Company::factory()->create(['team_id' => $team->getKey()]);
    $quotation = Quotation::factory()->create([
        'team_id' => $team->getKey(),
        'company_id' => $company->getKey(),
    ]);
    $historical = $quotation
        ->addMedia(UploadedFile::fake()->image('storico.png'))
        ->toMediaCollection('storico');

    $this->actingAs($user);
    Filament::setTenant($team);

    Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->mountAction('edit')
        ->set('mountedActions.0.data.storico', [])
        ->callMountedAction();

    expect($quotation->fresh()->getMedia('storico'))->toBeEmpty();

    Storage::disk('public')->assertMissing("{$historical->getKey()}/{$historical->file_name}");
});
