<?php

declare(strict_types=1);

use App\Filament\Resources\QuotationResource\Pages\ViewQuotation;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

mutates(Quotation::class);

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

test('esecutivo upload asks for confirmation and overwrites an existing file with the same name', function (): void {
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

    $upload = UploadedFile::fake()->createWithContent('documento.pdf', $pdfContent);

    $livewire = Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->mountAction('edit')
        ->set('mountedActions.0.data.esecutivo', [$upload]);

    $livewire->callMountedAction()
        ->assertActionMounted('edit')
        ->assertMountedActionModalSee('A file with the same name already exists in Esecutivo. Do you want to overwrite it?');

    $livewire->callMountedAction();

    $media = $quotation->fresh()->getMedia('esecutivo');

    expect($media)->toHaveCount(1)
        ->and($media->first()->name)->toBe('documento')
        ->and($media->first()->getKey())->not->toBe($existing->getKey());
});
