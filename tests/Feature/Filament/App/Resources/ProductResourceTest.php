<?php

declare(strict_types=1);

use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Pages\ManageProducts;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;

mutates(ProductResource::class);

beforeEach(function () {
    $this->user = User::factory()->withTeam()->create();
    $this->actingAs($this->user);
    $this->team = $this->user->currentTeam;
    Filament::setTenant($this->team);
});

it('can render the index page', function (): void {
    livewire(ManageProducts::class)
        ->assertOk();
});

it('exposes the expected table columns', function (): void {
    $table = livewire(ManageProducts::class);

    foreach (['name', 'supplier.name', 'description', 'created_at', 'updated_at', 'deleted_at'] as $column) {
        $table->assertTableColumnExists($column);
    }

    foreach (['name', 'supplier.name'] as $column) {
        $table->assertTableColumnVisible($column);
    }
});

it('can create a product', function (): void {
    $supplier = Supplier::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageProducts::class)
        ->callAction('create', data: [
            'name' => 'Pannello Solare 400W',
            'supplier_id' => $supplier->id,
            'description' => 'Pannello monocristallino',
        ])
        ->assertHasNoActionErrors();

    $this->assertDatabaseHas(Product::class, [
        'name' => 'Pannello Solare 400W',
        'supplier_id' => $supplier->id,
        'team_id' => $this->team->id,
    ]);
});

it('can edit a product', function (): void {
    $record = Product::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageProducts::class)
        ->callAction(TestAction::make('edit')->table($record), data: [
            'name' => 'Pannello Aggiornato',
        ])
        ->assertHasNoActionErrors();

    expect($record->refresh()->name)->toBe('Pannello Aggiornato');
});

it('can delete a product', function (): void {
    $record = Product::factory()->recycle([$this->user, $this->team])->create();

    livewire(ManageProducts::class)
        ->callAction(TestAction::make('delete')->table($record));

    $this->assertSoftDeleted($record);
});

it('validates name is required on create', function (): void {
    livewire(ManageProducts::class)
        ->callAction('create', data: [
            'name' => null,
        ])
        ->assertHasActionErrors(['name' => 'required']);
});

it('sets creator_id and team_id when creating a product', function (): void {
    livewire(ManageProducts::class)
        ->callAction('create', data: [
            'name' => 'Nuovo Prodotto',
        ])
        ->assertHasNoActionErrors();

    $product = Product::query()->where('name', 'Nuovo Prodotto')->first();

    expect($product->creator_id)->toBe($this->user->id)
        ->and($product->team_id)->toBe($this->team->id);
});

it('authorizes team member to view and update own team product', function (): void {
    $record = Product::factory()->recycle([$this->user, $this->team])->create();

    expect($this->user->can('view', $record))->toBeTrue()
        ->and($this->user->can('update', $record))->toBeTrue()
        ->and($this->user->can('delete', $record))->toBeTrue();
});

it('denies non-team-member from viewing another team product', function (): void {
    $otherUser = User::factory()->withTeam()->create();
    $otherTeam = $otherUser->currentTeam;

    $this->actingAs($otherUser);
    $record = Product::factory()->for($otherTeam)->create();
    $this->actingAs($this->user);

    expect($this->user->can('view', $record))->toBeFalse()
        ->and($this->user->can('update', $record))->toBeFalse()
        ->and($this->user->can('delete', $record))->toBeFalse();
});
