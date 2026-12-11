<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages\CreateApiKey;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages\EditApiKey;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages\ListApiKeys;
use SolutionForest\AiKit\Models\ApiKey;
use SolutionForest\AiKit\Models\Collection;
use SolutionForest\AiKit\Services\ApiKeyService;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('registers the API keys resource on the panel', function (): void {
    expect(Filament::getPanel('admin')->getResources())->toContain(ApiKeyResource::class);
});

it('creates a key through the panel and shows the token once', function (): void {
    Collection::create(['name' => 'Handbook', 'slug' => 'handbook']);

    Livewire::test(CreateApiKey::class)
        ->fillForm([
            'name' => 'Acme client',
            'allow_all_collections' => false,
            'collections' => ['handbook'],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $key = ApiKey::sole();

    expect($key->name)->toBe('Acme client')
        ->and($key->allowedCollections())->toBe(['handbook'])
        ->and($key->key_hash)->toHaveLength(64)
        ->and($key->prefix)->toStartWith('aik_')
        ->and($key->isActive())->toBeTrue();

    Notification::assertNotified('API key created');
});

it('revokes a key from the table action', function (): void {
    ['key' => $key] = app(ApiKeyService::class)->create('Old client');

    Livewire::test(ListApiKeys::class)
        ->callTableAction('revoke', $key)
        ->assertHasNoTableActionErrors();

    expect($key->fresh()->isRevoked())->toBeTrue();
});

it('rotates a key from the table action and keeps it usable', function (): void {
    ['key' => $key, 'token' => $oldToken] = app(ApiKeyService::class)->create('Rotating client');

    Livewire::test(ListApiKeys::class)
        ->callTableAction('rotate', $key)
        ->assertHasNoTableActionErrors();

    $key->refresh();

    expect($key->isActive())->toBeTrue()
        ->and(app(ApiKeyService::class)->find($oldToken))->toBeNull()
        ->and(app(ApiKeyService::class)->findById($key->id))->not->toBeNull();

    Notification::assertNotified('New API key token');
});

it('hides the rotate and revoke actions on revoked keys', function (): void {
    ['key' => $key] = app(ApiKeyService::class)->create('Revoked client');
    app(ApiKeyService::class)->revoke($key);

    Livewire::test(ListApiKeys::class)
        ->assertTableActionHidden('revoke', $key)
        ->assertTableActionHidden('rotate', $key)
        // Deleting is only offered once the key is revoked.
        ->assertTableActionVisible('delete', $key);
});

it('only offers delete on revoked keys', function (): void {
    ['key' => $key] = app(ApiKeyService::class)->create('Active client');

    Livewire::test(ListApiKeys::class)
        ->assertTableActionHidden('delete', $key);
});

it('creates an unrestricted key by default', function (): void {
    Livewire::test(CreateApiKey::class)
        ->fillForm([
            'name' => 'All bases',
            'allow_all_collections' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(ApiKey::sole()->collections)->toBeNull();
});

it('requires a collection when the key is scoped', function (): void {
    Livewire::test(CreateApiKey::class)
        ->fillForm([
            'name' => 'Scoped',
            'allow_all_collections' => false,
            'collections' => [],
        ])
        ->call('create')
        ->assertHasFormErrors(['collections' => 'required']);

    expect(ApiKey::count())->toBe(0);
});

it('switches a scoped key to every knowledge base when editing', function (): void {
    Collection::create(['name' => 'Handbook', 'slug' => 'handbook']);

    ['key' => $key] = app(ApiKeyService::class)->create('Scoped', ['handbook']);

    Livewire::test(EditApiKey::class, ['record' => $key->getRouteKey()])
        ->assertFormSet([
            'allow_all_collections' => false,
            'collections' => ['handbook'],
        ])
        ->fillForm(['allow_all_collections' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($key->fresh()->collections)->toBeNull();
});

it('treats a legacy empty list as unrestricted when editing', function (): void {
    ['key' => $key] = app(ApiKeyService::class)->create('Legacy');
    $key->forceFill(['collections' => []])->save();

    Livewire::test(EditApiKey::class, ['record' => $key->getRouteKey()])
        ->assertFormSet(['allow_all_collections' => true]);
});

it('allows key management when no gate is defined', function (): void {
    expect(ApiKeyResource::canViewAny())->toBeTrue()
        ->and(ApiKeyResource::canCreate())->toBeTrue();
});

it('honours the manage-ai-kit-api-keys gate', function (): void {
    $user = new class extends \Illuminate\Foundation\Auth\User {};
    $user->forceFill(['id' => 1]);

    $this->actingAs($user);

    Gate::define(ApiKeyResource::ABILITY, fn (): bool => false);

    expect(ApiKeyResource::canViewAny())->toBeFalse()
        ->and(ApiKeyResource::canCreate())->toBeFalse();

    Gate::define(ApiKeyResource::ABILITY, fn (): bool => true);

    expect(ApiKeyResource::canViewAny())->toBeTrue()
        ->and(ApiKeyResource::canCreate())->toBeTrue();
});
