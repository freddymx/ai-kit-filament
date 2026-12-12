<?php

declare(strict_types=1);

use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use SolutionForest\AiKit\Filament\Pages\AiSettingsPage;
use SolutionForest\AiKit\Filament\Pages\AnalyticsDashboard;
use SolutionForest\AiKit\Filament\Support\KitVersions;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

it('reports the installed kit versions', function (): void {
    $versions = KitVersions::all();
    $byName = collect($versions)->keyBy('name');

    expect($byName->keys()->all())
        ->toContain('ai-kit-core', 'ai-kit-ui-livewire', 'ai-kit-filament', 'PHP', 'Laravel', 'Filament');

    foreach ($versions as $row) {
        expect($row['version'])->not->toBe('');
    }

    expect($byName['ai-kit-core']['version'])->not->toBe('not installed')
        ->and($byName['ai-kit-ui-livewire']['version'])->not->toBe('not installed')
        ->and($byName['ai-kit-filament']['version'])->not->toBe('not installed');
});

it('renders the versions on the AI settings page', function (): void {
    Livewire::test(AiSettingsPage::class)
        ->assertSee('Kit versions')
        ->assertSee('ai-kit-core');
});

it('renders the versions on the analytics dashboard', function (): void {
    Livewire::test(AnalyticsDashboard::class)
        ->assertSee('Kit versions')
        ->assertSee('ai-kit-core');
});
