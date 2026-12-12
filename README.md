# ai-kit-filament

![PHP](https://img.shields.io/badge/PHP-8.5+-777BB4?logo=php&logoColor=white)
![Laravel](https://img.shields.io/badge/Laravel-12%20|%2013-FF2D20?logo=laravel&logoColor=white)
![Filament](https://img.shields.io/badge/Filament-v5-FDAE4B?logo=laravel&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

**The Filament admin panel for the ai-kit suite** — manage knowledge bases and documents, ingest files and URLs, review conversations with token usage, demo the chat in a Playground, and watch usage on an analytics dashboard.

> Guía de desarrollo (objetivos, stack, estructura, estado y relación con la suite): [DEVELOPMENT.md](DEVELOPMENT.md)

<p align="center">
  <img src="art/dashboard.png" alt="AI Kit dashboard: stats + token usage chart" width="820">
</p>

## Why this package?

Give your team (or clients) a no-code way to run the whole RAG pipeline: create
knowledge bases, upload PDFs/Word/Excel or add URLs, watch documents get indexed,
inspect the actual chunks, replay conversations with token usage, demo the chat
live, and track cost — all inside your existing Filament panel. One `->plugin()`
call, no controllers or Blade to write.

## Requirements

- PHP **8.5+**, Laravel **12 or 13**
- **Filament v5** (Livewire 4)
- `freddymx/ai-kit-core` and `freddymx/ai-kit-ui-livewire`

## Install

```bash
composer require freddymx/ai-kit-filament
```

Register the plugin on your panel:

```php
use SolutionForest\AiKit\Filament\AiKitPlugin;

public function panel(Panel $panel): Panel
{
    return $panel
        // ...
        ->plugin(AiKitPlugin::make());
}
```

Everything appears under an **AI Kit** navigation group.

## Migrating from `solution-forest/ai-kit-filament`

Up to 0.2 this package was `solution-forest/ai-kit-filament`; from 0.3 it is
`freddymx/ai-kit-filament`. The PHP namespace `SolutionForest\AiKit\` and the
`AiKitPlugin` class are unchanged.

```bash
composer remove solution-forest/ai-kit-filament solution-forest/ai-kit-ui-livewire solution-forest/ai-kit-core
composer require freddymx/ai-kit-filament:^0.6
```

The new package pulls `freddymx/ai-kit-core:^0.6` and
`freddymx/ai-kit-ui-livewire:^0.6` transitively. The old `solution-forest/*`
packages remain on Packagist at v0.2.x.

## What you get

### Collections + Documents (inline)

A **Collections** resource. Open a collection to manage its **Documents** inline (relation manager):

- **Upload** — pdf, txt, md, html, **Word (.docx)**, **Excel (.xlsx)**
- **Add from URL** — fetch + ingest a web page
- **View chunks** — inspect the embedded passages of any document
- **Re-index** / **Delete**
- status badge (pending / processing / indexed / failed) + chunk count

<p align="center">
  <img src="art/collection-documents.png" alt="Collection edit page with inline documents relation manager" width="820">
</p>

### Conversations with token usage

A log viewer of every conversation. The list shows **total tokens (in / out)** per conversation; open one to see the message thread with **per-message input/output tokens**. Conversations can also be **deleted** — via the row action or bulk selection, both with confirmation — which removes their messages as well. Deletion respects your panel's authorization (the resource grants it globally by default).

<p align="center">
  <img src="art/conversation.png" alt="Conversation detail with per-message token usage" width="820">
</p>

### Playground

A demo page: chat live against a knowledge base using the same Livewire component your app embeds. The knowledge-base selector is **part of that component** (`ck-*`, matching the chat's styling), not a separate control in the page — enable it with `:collection-selector="true"`. Switching bases resets the conversation. Ideal for client demos.

<p align="center">
  <img src="art/playground.png" alt="Playground page with the Livewire chat's knowledge-base selector and chat" width="820">
</p>

### Analytics dashboard

A dedicated **Dashboard** page (under AI Kit, not the panel's default dashboard): documents indexed, chunks, conversations this week, **tokens (30d)**, **estimated cost (30d)**, and a **prompt vs. completion tokens-per-day** chart. A **Kit versions** table at the bottom lists the installed ai-kit packages and the runtime (PHP, Laravel, Filament), read from Composer's runtime API.

### AI settings

Open **AI Kit → AI Settings** in your panel (route `/admin/ai-settings` in the
default setup). The page edits the single `ai_kit_settings` row owned by the
core's `AiProviderResolver` — the same values the ingestion, chat, retrieval and
agents use. With `AI_KIT_TENANCY=true` the page edits the active tenant's row;
your panel must call `AiKit::setTenant($id)` (or `withTenant()`) before rendering
it, otherwise saving shows a warning instead of writing.

- **Chat** — `chat_provider` + `chat_model`. The provider list includes `local`
  (the OpenAI-compatible sentinel) and the hosted providers supported by the AI
  SDK.
- **Embeddings** — `embeddings_provider`, `embeddings_model` and
  `embeddings_dimensions` (vector size; keep it in sync with your vector column).
- **Local provider** — shown only when either provider is `local`: `local_driver`
  (`openai-compatible` or `ollama`), `local_url` (required in that case),
  `local_key` (stored encrypted; the field shows a masked value and **Leave
  blank to keep the current key**), `local_chat_model`,
  `local_embeddings_model` and `local_embeddings_dimensions`. This is what you
  point at Ollama, LM Studio, llama.cpp or vLLM.
  The server's model catalogue is fetched automatically when you pick `local`,
  change the driver, or leave the `local_url` field (`/v1/models` for
  `openai-compatible`, `/api/tags` for Ollama), turning the model fields into
  searchable selects. If the server is unreachable or returns no models, the
  fields become plain text inputs so you can type the id yourself; the refresh
  button next to `local_url` reloads the catalogue.
- **Effective value origins** — a live table showing, per key, whether the value
  comes from the **database** or from **env**, plus the effective value (the key
  stays masked).
- **Kit versions** — a collapsed section listing the installed `ai-kit-core`,
  `ai-kit-ui-livewire` and `ai-kit-filament` versions (plus PHP, Laravel and
  Filament), read from Composer's runtime API. Path/development installs show
  `dev-main` with the short commit; released installs show their tag.

**Precedence:** the database is the source of truth — a non-null value in
`ai_kit_settings` always wins over `config/ai-kit.php` (and therefore over
`.env`). A blank/unset field keeps using the existing value. **Save** upserts
the single row and immediately re-applies it to `config('ai-kit.*')` and the
SDK's `ai.providers.local` in the same request (direct `Ai::text()` /
`Ai::embeddings()` calls see it too); **Reset to .env** (with confirmation)
deletes the row and re-applies the `.env` values just as immediately.

### API keys

**AI Kit → API Keys** manages the credentials for the key-authenticated RAG API
(`POST {prefix}/v1/ask|search|ask/stream`). Create a key and either allow **every
knowledge base** or scope it to specific collections, with an optional expiry.
The plaintext token is shown **once**, in a persistent notification on
create/rotate — only its hash is stored, so copy it then. Row actions: **Rotate**
(new token, the old one dies immediately; active keys only) and **Revoke**
(requests start failing with 401). **Delete** is offered only on revoked keys so
the audit trail is not lost by accident. The table shows the token prefix,
allowed collections, status, and last use.

The resource is registered only while `ai-kit.features.api` is on — keys are
useless without the API. Full guide (endpoints, scoping, limits, errors, curl):
[`ai-kit-core/docs/api-keys.md`](https://github.com/freddymx/ai-kit-core/blob/main/docs/api-keys.md).
The same operations are available headless:
`php artisan ai-kit:key {list|new|show|rotate|revoke|delete}`. Keys live in the
core's `ai_kit_api_keys` table, so run `php artisan migrate` after upgrading
(the migration ships with `freddymx/ai-kit-core`).

**Authorization:** panel access is the boundary by default. Define the
`manage-ai-kit-api-keys` gate to restrict who can list, create, rotate or revoke
keys:

```php
// AuthServiceProvider::boot()
Gate::define('manage-ai-kit-api-keys', fn (User $user): bool => $user->isAdmin());
```

Model policies for `SolutionForest\AiKit\Models\ApiKey` keep working on top:
the resource only adds the gate check.

## Optional features

Toggle in `config/ai-kit.php` (or `.env`):

```php
'features' => [
    'dashboard'   => env('AI_KIT_DASHBOARD', true),    // register the Dashboard page
    'token_usage' => env('AI_KIT_TOKEN_USAGE', true),  // token columns, per-message tokens, dashboard token stats + chart + cost
    'settings'    => env('AI_KIT_SETTINGS', true),     // register the AI Settings page
    'api'         => env('AI_KIT_API', false),         // key-authenticated RAG API + API Keys resource
],
```

- `dashboard=false` → the Dashboard page + route are not registered.
- `token_usage=false` → all token/cost UI is hidden (conversation column, per-message tokens, dashboard token stats and chart).
- `settings=false` → the AI Settings page + route are not registered. This flag
  only gates the Filament page: the core resolver keeps working with `.env`
  values (or any overrides already saved in the database).
- `api=false` → the API Keys resource + the `{prefix}/v1` endpoints are not
  registered (the core commands `ai-kit:key` keep working).

### Cost estimates

Cost = logged tokens × `config('ai-kit.pricing')` ($ per 1M input / output, per model), based on the active chat model. Add a rate entry for the model you use:

```php
'pricing' => [
    'google/gemini-2.5-flash' => ['input' => 0.30, 'output' => 2.50],
    // unlisted models → 'default' (0)
],
```

## The ai-kit suite

| Package | Purpose |
| --- | --- |
| [freddymx/ai-kit-core](https://github.com/freddymx/ai-kit-core) | Ingestion, retrieval, agents + CLI, HTTP API, MCP |
| [freddymx/ai-kit-ui-livewire](https://github.com/freddymx/ai-kit-ui-livewire) | Livewire 4 chat component |
| **freddymx/ai-kit-filament** (this) | Filament v5 admin panel |

The panel is one of **four faces** over the same core — everything here is also
scriptable via the CLI, callable over the HTTP API, or exposed to AI agents via
MCP (all in `ai-kit-core`).

## Upgrading from ai-kit 0.2

This package is part of the **0.3 breaking release** of the ai-kit suite: PHP
**8.5+**, Filament **^5.12.1**, Pest **5**, `ai-kit-core` and
`ai-kit-ui-livewire` at `^0.3`, and `dev-main` aliased to `0.3.x-dev`. Upgrade
the whole suite in lockstep.

The Laravel AI SDK v1 schema replaced `user_id` with `participant_type` /
`participant_id`; the Conversations resource was updated accordingly. Per-message
tokens now come from `input_tokens` / `output_tokens`, with legacy
`prompt_tokens` / `completion_tokens` rows still counted. Publish and run core's
AI SDK backfill migration on existing databases before deploying — see the
[core upgrade notes](https://github.com/freddymx/ai-kit-core#upgrading-from-ai-kit-02-ai-sdk-0x--1x).

## Continuous integration

`.github/workflows/tests.yml` runs the suite on a GitHub **release** (and manual
dispatch) — not on every push. `composer.json` declares local **path**
repositories at `../ai-kit-core` and `../ai-kit-ui-livewire` so cross-package
changes can be tested together, so CI clones both siblings first. The packages
themselves are published on Packagist as `freddymx/ai-kit-*`; the clone steps are
only about the local path repos and can be dropped together with them.

## Author

Created and maintained by **Alfredo Pineda** (<freddy@canariasnetworks.com>).
Originally published under the [SolutionForest](https://www.solutionforest.com)
organization; from 0.3 on, published in the `freddymx` Packagist namespace.

## License

MIT © [SolutionForest](https://www.solutionforest.com), Alfredo Pineda
