<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages;

use Filament\Resources\Pages\EditRecord;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource;

final class EditApiKey extends EditRecord
{
    protected static string $resource = ApiKeyResource::class;

    /**
     * The "all collections" toggle is virtual: a null collection list means
     * unrestricted, so hydrate the toggle from it.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        // null (unrestricted) and a legacy empty list both mean "every base".
        $data['allow_all_collections'] = blank($data['collections'] ?? null);

        return $data;
    }

    /**
     * Map the toggle back to a null (unrestricted) or a concrete list.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $all = (bool) ($data['allow_all_collections'] ?? false);

        unset($data['allow_all_collections']);

        $data['collections'] = $all ? null : (array) ($data['collections'] ?? []);

        return $data;
    }
}
