<?php
declare(strict_types=1);

namespace MonkeysLegion\Vite;

/**
 * Parses Vite's build manifest.json and maps entry names to hashed assets.
 *
 * Manifest format (Vite 5+):
 * {
 *   "resources/js/app.tsx": {
 *     "file": "assets/app-abc123.js",
 *     "src": "resources/js/app.tsx",
 *     "css": ["assets/app-def456.css"]
 *   }
 * }
 */
final class ViteManifest
{
    /** @var array<string, array{file: string, src?: string, css?: list<string>, imports?: list<string>}> */
    private array $entries;

    private bool $loaded = false;

    public function __construct(
        private readonly string $manifestPath,
    ) {}

    /**
     * Load and parse the manifest file.
     *
     * @throws \RuntimeException If the manifest cannot be parsed.
     */
    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        if (!is_file($this->manifestPath)) {
            $this->entries = [];
            $this->loaded = true;
            return;
        }

        $content = file_get_contents($this->manifestPath);
        if ($content === false) {
            $this->entries = [];
            $this->loaded = true;
            return;
        }

        $decoded = json_decode($content, true);
        if (!is_array($decoded)) {
            throw new \RuntimeException("Invalid Vite manifest at {$this->manifestPath}");
        }

        $this->entries = $decoded;
        $this->loaded = true;
    }

    /**
     * Get the hashed file path for an entry.
     *
     * @param string $entry The source entry name (e.g., 'resources/js/app.tsx')
     * @return string|null The hashed file path (e.g., 'assets/app-abc123.js')
     */
    public function getAsset(string $entry): ?string
    {
        $this->load();

        return $this->entries[$entry]['file'] ?? null;
    }

    /**
     * Get the CSS files associated with an entry.
     *
     * @param string $entry
     * @return list<string>
     */
    public function getCss(string $entry): array
    {
        $this->load();

        return $this->entries[$entry]['css'] ?? [];
    }

    /**
     * Get the imported (code-split) chunks for an entry.
     *
     * @param string $entry
     * @return list<string>
     */
    public function getImports(string $entry): array
    {
        $this->load();

        return $this->entries[$entry]['imports'] ?? [];
    }

    /**
     * Check if the manifest has an entry.
     */
    public function has(string $entry): bool
    {
        $this->load();

        return isset($this->entries[$entry]);
    }

    /**
     * Get all entries.
     *
     * @return array<string, array{file: string, src?: string, css?: list<string>, imports?: list<string>}>
     */
    public function all(): array
    {
        $this->load();

        return $this->entries;
    }

    /**
     * Get the manifest file modification time (for version hashing).
     */
    public function version(): string
    {
        if (!is_file($this->manifestPath)) {
            return '';
        }

        $hash = md5_file($this->manifestPath);
        return is_string($hash) ? $hash : '';
    }
}
