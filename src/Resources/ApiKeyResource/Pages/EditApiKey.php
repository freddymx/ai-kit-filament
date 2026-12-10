<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages;

use Filament\Resources\Pages\EditRecord;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource;

final class EditApiKey extends EditRecord
{
    protected static string $resource = ApiKeyResource::class;
}
