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
