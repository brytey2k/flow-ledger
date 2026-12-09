<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\Tenant\PermissionKey;
use App\Navigation\NavIcon;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Translation\Translator;

/**
 * Writes the server-side data the React app is built with into resources/js/generated (git-ignored):
 *
 * - `lang/{locale}.json`: every translation group the pages use, flattened to `group.key` => line, with English filled
 *   in wherever the locale lacks a key (as Laravel's fallback locale does on the server).
 * - `permissions.ts`: the tenant permission names that the shared `auth.can` prop is keyed by.
 * - `nav-icons.ts`: the icon names the sidebar menus use (App\Navigation\NavIcon).
 *
 * The Vite build runs it (vite.config.js), and again whenever a file in lang/ changes while `npm run dev` runs.
 */
class ExportFrontendData extends Command
{
    /**
     * Groups only the server uses: emails, flash and password-broker messages and validation messages (the server
     * sends them translated), and the marketing page, which stays Blade.
     *
     * @var list<string>
     */
    public const array SERVER_ONLY_GROUPS = ['flash', 'landing', 'notifications', 'passwords', 'validation'];

    /** The language every other one falls back to, as config/app.php's fallback_locale. */
    private const string FALLBACK_LOCALE = 'en';

    /** @var string */
    protected $signature = 'app:export-frontend-data
                            {--path= : The folder to write to (default: resources/js/generated)}';

    /** @var string */
    protected $description = 'Export translations and permission names for the React frontend';

    public function handle(Filesystem $files, Translator $translator): int
    {
        $pathOption = $this->option('path');
        $path = is_string($pathOption) && $pathOption !== '' ? $pathOption : resource_path('js/generated');
        $fallback = self::FALLBACK_LOCALE;
        $groups = $this->groups($files, $fallback);
        $fallbackLines = $this->lines($translator, $fallback, $groups);
        $locales = self::locales();

        foreach ($locales as $locale) {
            $lines = $locale === $fallback
                ? $fallbackLines
                : array_merge($fallbackLines, $this->lines($translator, $locale, $groups));

            ksort($lines);

            $this->write(
                $files,
                "{$path}/lang/{$locale}.json",
                json_encode($lines, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n",
            );
        }

        $this->write($files, "{$path}/permissions.ts", $this->typeModule(
            'TenantPermission',
            'App\\Enums\\Tenant\\PermissionKey',
            array_map(static fn(PermissionKey $permission): string => lcfirst($permission->name), PermissionKey::cases()),
        ));
        $this->write($files, "{$path}/nav-icons.ts", $this->typeModule(
            'NavIconName',
            'App\\Navigation\\NavIcon',
            array_map(static fn(NavIcon $icon): string => $icon->value, NavIcon::cases()),
        ));

        $this->components->info(sprintf('Exported %d translation groups in %d locales to %s.', count($groups), count($locales), $path));

        return self::SUCCESS;
    }

    /**
     * The translation groups: the PHP files in the fallback locale's folder, less the server-only ones.
     *
     * @param Filesystem $files
     * @param string $fallback
     *
     * @return list<string>
     */
    private function groups(Filesystem $files, string $fallback): array
    {
        $groups = [];

        foreach ($files->files(lang_path($fallback)) as $file) {
            $group = $file->getFilenameWithoutExtension();

            if ($file->getExtension() === 'php' && ! in_array($group, self::SERVER_ONLY_GROUPS, true)) {
                $groups[] = $group;
            }
        }

        sort($groups);

        return $groups;
    }

    /**
     * @param Translator $translator
     * @param string $locale
     * @param list<string> $groups
     *
     * @return array<string, string>
     */
    private function lines(Translator $translator, string $locale, array $groups): array
    {
        $lines = [];

        foreach ($groups as $group) {
            $loaded = $translator->getLoader()->load($locale, $group);

            foreach (Arr::dot($loaded, "{$group}.") as $key => $line) {
                if (is_string($line)) {
                    $lines[(string) $key] = $line;
                }
            }
        }

        return $lines;
    }

    /**
     * The languages the app offers (config/locales.php).
     *
     * @return list<string>
     */
    private static function locales(): array
    {
        return array_map(strval(...), array_keys(config()->array('locales.supported', [])));
    }

    /**
     * A TypeScript module exporting a union of string literals.
     *
     * @param string $type
     * @param string $source the PHP enum the names come from
     * @param list<string> $names
     */
    private function typeModule(string $type, string $source, array $names): string
    {
        $lines = array_map(static fn(string $name): string => "    | '{$name}'", $names);

        return "// Generated by `php artisan app:export-frontend-data` from {$source}. Do not edit.\n\n"
            . "export type {$type} =\n" . implode("\n", $lines) . ";\n";
    }

    /**
     * Writes only when the content changed, so `npm run dev` does not reload the page for nothing.
     *
     * @param Filesystem $files
     * @param string $file
     * @param string $contents
     */
    private function write(Filesystem $files, string $file, string $contents): void
    {
        if ($files->exists($file) && $files->get($file) === $contents) {
            return;
        }

        $files->ensureDirectoryExists(dirname($file));
        $files->put($file, $contents);
    }
}
