<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages;

use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource;
use SolutionForest\AiKit\Services\ApiKeyService;

final class CreateApiKey extends CreateRecord
{
    protected static string $resource = ApiKeyResource::class;

    /** The plaintext token, available only for this request. */
    private ?string $plainToken = null;

    /**
     * Create through the service so the token is generated and hashed in one
     * place (shared with the CLI and the middleware).
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $all = (bool) ($data['allow_all_collections'] ?? true);

        ['key' => $key, 'token' => $token] = app(ApiKeyService::class)->create(
            (string) $data['name'],
            $all ? [] : (array) ($data['collections'] ?? []),
            filled($data['expires_at'] ?? null) ? CarbonImmutable::parse($data['expires_at']) : null,
        );

        $this->plainToken = $token;

        return $key;
    }

    /**
     * Show the token once. It is not stored in plaintext, so this notification
     * is the only chance the user gets to copy it.
     */
    protected function getCreatedNotification(): ?Notification
    {
        $notification = Notification::make()
            ->success()
            ->title('API key created')
            ->persistent();

        return $this->plainToken === null
            ? $notification
            : $notification->body("Copy this token now — it will not be shown again:\n\n{$this->plainToken}");
    }
}
