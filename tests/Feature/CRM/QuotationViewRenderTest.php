<?php

declare(strict_types=1);

use App\Filament\Resources\QuotationResource;
use App\Filament\Resources\QuotationResource\Pages\ViewQuotation;
use App\Models\Company;
use App\Models\Quotation;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

mutates(QuotationResource::class, ViewQuotation::class, Quotation::class);

test('view page renders a quotation with attachments', function (): void {
    Storage::fake('public');

    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;
    $company = Company::factory()->create(['team_id' => $team->getKey()]);
    $quotation = Quotation::factory()->create([
        'team_id' => $team->getKey(),
        'company_id' => $company->getKey(),
    ]);

    $quotation->addMedia(UploadedFile::fake()->image('foto.png'))->toMediaCollection('attachments');
    $quotation->addMedia(UploadedFile::fake()->image('esecutivo.png'))->toMediaCollection('esecutivo');
    $quotation->addMedia(UploadedFile::fake()->image('storico.png'))->toMediaCollection('storico');

    $this->actingAs($user);
    Filament::setTenant($team);

    Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('doc. sopralluogo')
        ->assertSee('Esecutivo')
        ->assertSee('Storico')
        ->assertSee('foto.png')
        ->assertSee('Added on')
        ->assertDontSee('sections.sopralluogo.title')
        ->assertDontSee('sections.esecutivo.title');
});

test('view page shows storico versions first and orders files by name', function (): void {
    Storage::fake('public');

    $user = User::factory()->withTeam()->create();
    $team = $user->currentTeam;
    $company = Company::factory()->create(['team_id' => $team->getKey()]);
    $quotation = Quotation::factory()->create([
        'team_id' => $team->getKey(),
        'company_id' => $company->getKey(),
    ]);

    $quotation->addMedia(UploadedFile::fake()->image('zeta.png'))
        ->withCustomProperties([Quotation::ESECUTIVO_VERSION_PROPERTY => 3])
        ->toMediaCollection('storico');
    $quotation->addMedia(UploadedFile::fake()->image('alfa.png'))
        ->withCustomProperties([Quotation::ESECUTIVO_VERSION_PROPERTY => 1])
        ->toMediaCollection('storico');
    $quotation->addMedia(UploadedFile::fake()->image('Beta.png'))
        ->withCustomProperties([Quotation::ESECUTIVO_VERSION_PROPERTY => 2])
        ->toMediaCollection('storico');

    $this->actingAs($user);
    Filament::setTenant($team);

    $livewire = Livewire::test(ViewQuotation::class, ['record' => $quotation->getRouteKey()])
        ->assertSuccessful()
        ->assertSee('Version');

    $visibleText = strip_tags($livewire->html());

    expect($visibleText)->toMatch('/v\.1.*alfa\.png.*v\.2.*Beta\.png.*v\.3.*zeta\.png/s');
});
