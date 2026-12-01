<?php

declare(strict_types=1);

use App\Filament\Resources\InstallerResource;
use App\Filament\Resources\InstallerResource\Pages\ManageInstallers;
use App\Models\Installer;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

mutates(InstallerResource::class);

beforeEach(function () {
    $this->user = User::factory()->withTeam()->create();
    $this->actingAs($this->user);
    $this->team = $this->user->currentTeam;
    Filament::setTenant($this->team);
});

it('can render the index page', function (): void {
    livewire(ManageInstallers::class)
        ->assertOk();
});

it('exposes the expected table columns', function (): void {
    $table = livewire(ManageInstallers::class);

    foreach (['name', 'email', 'phone', 'created_at', 'updated_at', 'deleted_at'] as $column) {
        $table->assertTableColumnExists($column);
    }

    foreach (['name', 'email', 'phone'] as $column) {
        $table->assertTableColumnVisible($column);
    }
});

it('can create an installer', function (): void {
    livewire(ManageInstallers::class)
        ->callAction('create', data: [
            'name' => 'Rossi Impianti',
            'email' => 'info@rossi-impianti.it',
            'phone' => '+39 333 1234567',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas(Installer::class, [
        'name' => 'Rossi Impianti',
        'team_id' => $this->team->id,
    ]);
});

it('can edit an installer', function (): void {
    $record = Installer::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageInstallers::class)
        ->callAction(TestAction::make('edit')->table($record), data: [
            'name' => 'Impianti Aggiornati',
        ])
        ->assertHasNoActionErrors();

    expect($record->refresh()->name)->toBe('Impianti Aggiornati');
});

it('can delete an installer', function (): void {
    $record = Installer::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageInstallers::class)
        ->callAction(TestAction::make('delete')->table($record));

    $this->assertSoftDeleted($record);
});

it('validates name is required on create', function (): void {
    livewire(ManageInstallers::class)
        ->callAction('create', data: [
            'name' => null,
        ])
        ->assertHasActionErrors(['name' => 'required']);
});

it('sets creator_id and team_id when creating an installer', function (): void {
    livewire(ManageInstallers::class)
        ->callAction('create', data: [
            'name' => 'Nuovo Installatore',
        ])
        ->assertHasNoActionErrors();

    $installer = Installer::query()->where('name', 'Nuovo Installatore')->first();

    expect($installer->creator_id)->toBe($this->user->id)
        ->and($installer->team_id)->toBe($this->team->id);
});

it('authorizes team member to view and update own team installer', function (): void {
    $record = Installer::factory()->recycle([$this->user, $this->team])->create();

    expect($this->user->can('view', $record))->toBeTrue()
        ->and($this->user->can('update', $record))->toBeTrue()
        ->and($this->user->can('delete', $record))->toBeTrue();
});

it('denies non-team-member from viewing another team installer', function (): void {
    $otherUser = User::factory()->withTeam()->create();
    $otherTeam = $otherUser->currentTeam;

    $this->actingAs($otherUser);
    $record = Installer::factory()->for($otherTeam)->create();
    $this->actingAs($this->user);

    expect($this->user->can('view', $record))->toBeFalse()
        ->and($this->user->can('update', $record))->toBeFalse()
        ->and($this->user->can('delete', $record))->toBeFalse();
});
