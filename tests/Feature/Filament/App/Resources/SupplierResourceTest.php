<?php

declare(strict_types=1);

use App\Filament\Resources\SupplierResource;
use App\Filament\Resources\SupplierResource\Pages\ManageSuppliers;
use App\Models\Supplier;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

mutates(SupplierResource::class);

beforeEach(function () {
    $this->user = User::factory()->withTeam()->create();
    $this->actingAs($this->user);
    $this->team = $this->user->currentTeam;
    Filament::setTenant($this->team);
});

it('can render the index page', function (): void {
    livewire(ManageSuppliers::class)
        ->assertOk();
});

it('exposes the expected table columns', function (): void {
    $table = livewire(ManageSuppliers::class);

    foreach (['name', 'email', 'city', 'created_at', 'updated_at', 'deleted_at'] as $column) {
        $table->assertTableColumnExists($column);
    }

    foreach (['name', 'email', 'city'] as $column) {
        $table->assertTableColumnVisible($column);
    }
});

it('can create a supplier', function (): void {
    livewire(ManageSuppliers::class)
        ->callAction('create', data: [
            'name' => 'Forniture Edili SRL',
            'email' => 'info@forniture-edili.it',
            'address' => 'Via Roma 1',
            'city' => 'Milano',
            'postal_code' => '20100',
            'province' => 'MI',
            'country' => 'Italia',
            'description' => 'Materiale edile e serramenti',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas(Supplier::class, [
        'name' => 'Forniture Edili SRL',
        'city' => 'Milano',
        'team_id' => $this->team->id,
    ]);
});

it('can edit a supplier', function (): void {
    $record = Supplier::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageSuppliers::class)
        ->callAction(TestAction::make('edit')->table($record), data: [
            'name' => 'Forniture Aggiornate',
        ])
        ->assertHasNoActionErrors();

    expect($record->refresh()->name)->toBe('Forniture Aggiornate');
});

it('can delete a supplier', function (): void {
    $record = Supplier::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageSuppliers::class)
        ->callAction(TestAction::make('delete')->table($record));

    $this->assertSoftDeleted($record);
});

it('validates name is required on create', function (): void {
    livewire(ManageSuppliers::class)
        ->callAction('create', data: [
            'name' => null,
        ])
        ->assertHasActionErrors(['name' => 'required']);
});

it('sets creator_id and team_id when creating a supplier', function (): void {
    livewire(ManageSuppliers::class)
        ->callAction('create', data: [
            'name' => 'Nuovo Fornitore',
        ])
        ->assertHasNoActionErrors();

    $supplier = Supplier::query()->where('name', 'Nuovo Fornitore')->first();

    expect($supplier->creator_id)->toBe($this->user->id)
        ->and($supplier->team_id)->toBe($this->team->id);
});

it('authorizes team member to view and update own team supplier', function (): void {
    $record = Supplier::factory()->recycle([$this->user, $this->team])->create();

    expect($this->user->can('view', $record))->toBeTrue()
        ->and($this->user->can('update', $record))->toBeTrue()
        ->and($this->user->can('delete', $record))->toBeTrue();
});

it('denies non-team-member from viewing another team supplier', function (): void {
    $otherUser = User::factory()->withTeam()->create();
    $otherTeam = $otherUser->currentTeam;

    $this->actingAs($otherUser);
    $record = Supplier::factory()->for($otherTeam)->create();
    $this->actingAs($this->user);

    expect($this->user->can('view', $record))->toBeFalse()
        ->and($this->user->can('update', $record))->toBeFalse()
        ->and($this->user->can('delete', $record))->toBeFalse();
});
