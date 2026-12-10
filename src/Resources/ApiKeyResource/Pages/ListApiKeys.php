<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource;

final class ListApiKeys extends ListRecords
{
    protected static string $resource = ApiKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
