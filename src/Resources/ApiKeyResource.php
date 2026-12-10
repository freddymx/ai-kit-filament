<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use SolutionForest\AiKit\Filament\Resources\ApiKeyResource\Pages;
use SolutionForest\AiKit\Models\ApiKey;
use SolutionForest\AiKit\Services\ApiKeyService;
use SolutionForest\AiKit\Services\CollectionService;

/**
 * Manage the API keys that authenticate clients of the RAG HTTP API, scoped to
 * one or more knowledge bases.
 *
 * Tokens are only ever shown once (on create/rotate) — the panel stores and
 * displays the hash prefix, never the plaintext.
 */
final class ApiKeyResource extends Resource
{
    protected static ?string $model = ApiKey::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'AI Kit';

    protected static ?string $navigationLabel = 'API Keys';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(255)
                ->helperText('A label to recognise the client that uses this key.'),

            Select::make('collections')
                ->label('Allowed knowledge bases')
                ->multiple()
                ->options(fn (): array => app(CollectionService::class)->all()->pluck('name', 'slug')->all())
                ->helperText('Leave empty to allow every knowledge base. A key can only query the collections selected here.'),

            DateTimePicker::make('expires_at')
                ->label('Expires at')
                ->helperText('Leave empty for a key that never expires.'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('prefix')->label('Token prefix')->badge()->color('gray'),
                TextColumn::make('collections')
                    ->label('Knowledge bases')
                    ->formatStateUsing(fn ($state): string => blank($state) ? 'All' : implode(', ', (array) $state))
                    ->wrap(),
                TextColumn::make('status')
                    ->badge()
                    ->state(fn (ApiKey $record): string => $record->status())
                    ->color(fn (ApiKey $record): string => match ($record->status()) {
                        'active' => 'success',
                        'expired' => 'warning',
                        default => 'danger',
                    }),
                TextColumn::make('last_used_at')->label('Last used')->since()->placeholder('Never'),
                TextColumn::make('expires_at')->label('Expires')->since()->placeholder('Never'),
                TextColumn::make('created_at')->label('Created')->dateTime()->since()->sortable()->toggleable(),
            ])
            ->recordActions([
                self::rotateAction(),
                self::revokeAction(),
                DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc')
            ->emptyStateHeading('No API keys yet')
            ->emptyStateDescription('Create a key to let a client query the knowledge bases over the HTTP API.');
    }

    private static function rotateAction(): Action
    {
        return Action::make('rotate')
            ->label('Rotate')
            ->icon('heroicon-o-arrow-path')
            ->color('warning')
            ->requiresConfirmation()
            ->modalHeading('Rotate this API key?')
            ->modalDescription('The current token stops working immediately. Copy the new token from the notification — it will not be shown again.')
            ->action(function (ApiKey $record): void {
                ['token' => $token] = app(ApiKeyService::class)->rotate($record);

                Notification::make()
                    ->success()
                    ->title('New API key token')
                    ->body("Copy it now — it will not be shown again:\n\n{$token}")
                    ->persistent()
                    ->send();
            });
    }

    private static function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label('Revoke')
            ->icon('heroicon-o-no-symbol')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Revoke this API key?')
            ->modalDescription('Requests using this token will start failing with 401 immediately.')
            ->visible(fn (ApiKey $record): bool => ! $record->isRevoked())
            ->action(function (ApiKey $record): void {
                app(ApiKeyService::class)->revoke($record);
            })
            ->successNotificationTitle('API key revoked.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListApiKeys::route('/'),
            'create' => Pages\CreateApiKey::route('/create'),
            'edit' => Pages\EditApiKey::route('/{record}/edit'),
        ];
    }
}
