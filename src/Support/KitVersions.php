<?php

declare(strict_types=1);

namespace SolutionForest\AiKit\Filament\Support;

use Composer\InstalledVersions;
use Throwable;

/**
 * Versions of the ai-kit components (and the runtime around them) actually
 * installed in the host application, read from Composer's runtime API.
 *
 * Path/development installs report "dev-main"; the short commit is appended so
 * they are distinguishable. Released installs report their tag (e.g. v0.6.0).
 */
final class KitVersions
{
    /**
     * @return list<array{name: string, package: string|null, version: string}>
     */
    public static function all(): array
    {
        return [
            self::package('ai-kit-core', 'freddymx/ai-kit-core'),
            self::package('ai-kit-ui-livewire', 'freddymx/ai-kit-ui-livewire'),
            self::package('ai-kit-filament', 'freddymx/ai-kit-filament'),
            ['name' => 'PHP', 'package' => null, 'version' => PHP_VERSION],
            ['name' => 'Laravel', 'package' => null, 'version' => app()->version()],
            self::package('Filament', 'filament/filament'),
        ];
    }

    public static function version(string $package): ?string
    {
        if (! class_exists(InstalledVersions::class)) {
            return null;
        }

        try {
            if (! InstalledVersions::isInstalled($package)) {
                return null;
            }

            $version = InstalledVersions::getPrettyVersion($package);

            if ($version === null) {
                return null;
            }

            $reference = InstalledVersions::getReference($package);

            if (str_starts_with($version, 'dev-') && is_string($reference) && $reference !== '') {
                return $version . ' (' . substr($reference, 0, 7) . ')';
            }

            return $version;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array{name: string, package: string, version: string}
     */
    private static function package(string $label, string $package): array
    {
        return [
            'name' => $label,
            'package' => $package,
            'version' => self::version($package) ?? 'not installed',
        ];
    }
}
