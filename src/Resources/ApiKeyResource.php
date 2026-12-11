<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Resources;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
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
 *
 * Authorization: panel access is the boundary by default. Define the
 * `manage-ai-kit-api-keys` gate (e.g. `fn (User $user) => $user->isAdmin()`)
 * to restrict who can list, create, rotate or revoke keys.
 */
final class ApiKeyResource extends Resource
{
    /** Optional gate that restricts API key management. */
    public const ABILITY = 'manage-ai-kit-api-keys';

    protected static ?string $model = ApiKey::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-key';

    protected static string | \UnitEnum | null $navigationGroup = 'AI Kit';

    protected static ?string $navigationLabel = 'API Keys';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canViewAny(): bool
    {
        return static::canManage() && parent::canViewAny();
    }

    public static function canView(Model $record): bool
    {
        return static::canManage() && parent::canView($record);
    }

    public static function canCreate(): bool
    {
        return static::canManage() && parent::canCreate();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canManage() && parent::canEdit($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManage() && parent::canDelete($record);
    }

    public static function canDeleteAny(): bool
    {
        return static::canManage() && parent::canDeleteAny();
    }

    /**
     * Allow key management unless the app defines the gate and denies it. The
     * parent checks keep any model policy you add in place.
     */
    private static function canManage(): bool
    {
        if (! Gate::has(self::ABILITY)) {
            return true;
        }

        // Resolve against the panel's authenticated user, not the default
        // guard (they can differ in multi-guard panels).
        return Gate::forUser(Filament::auth()->user())->allows(self::ABILITY);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->required()
                ->maxLength(255)
                ->helperText('A label to recognise the client that uses this key.'),

            Toggle::make('allow_all_collections')
                ->label('Allow every knowledge base')
                ->helperText('Turn off to scope the key to the collections you select below.')
                ->default(true)
                ->live(),

            Select::make('collections')
                ->label('Allowed knowledge bases')
                ->multiple()
                ->options(fn (): array => app(CollectionService::class)->all()->pluck('name', 'slug')->all())
                ->required(fn (Get $get): bool => ! $get('allow_all_collections'))
                ->visible(fn (Get $get): bool => ! $get('allow_all_collections'))
                ->helperText('The key can only query the collections selected here.'),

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
                // Only revoked keys can be deleted: deleting an active key
                // destroys the audit trail, so revoke first.
                DeleteAction::make()
                    ->visible(fn (ApiKey $record): bool => $record->isRevoked())
                    ->modalDescription('This removes the key and its history. Revoke keys first if you want to keep the audit trail.'),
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
            ->visible(fn (ApiKey $record): bool => ! $record->isRevoked())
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
