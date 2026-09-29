<?php
declare(strict_types=1);

namespace MonkeysLegion\Vite;

/**
 * Vite service — dev mode detection, asset URL generation, script/style tag rendering.
 *
 * In dev mode: serves assets from the Vite dev server (http://localhost:5173).
 * In production: serves hashed assets from the build manifest.
 */
final class ViteService
{
    private ?ViteManifest $manifest = null;

    /** Dev server URL (default Vite port 5173) */
    private readonly string $devServerUrl;

    /** Build output directory relative to public/ */
    private readonly string $buildDir;

    public function __construct(
        private readonly string $publicPath,
        private readonly bool $isDevMode = false,
        ?string $devServerUrl = null,
        string $buildDir = 'assets/build',
    ) {
        $this->devServerUrl = $devServerUrl ?? 'http://localhost:5173';
        $this->buildDir = $buildDir;
    }

    /**
     * Check if we're in Vite dev mode (HMR).
     *
     * Dev mode is active when:
     * 1. APP_ENV is 'dev' (or explicitly enabled)
     * 2. The Vite dev server hot file exists, OR
     * 3. The dev server is reachable
     */
    public function isDevMode(): bool
    {
        return $this->isDevMode;
    }

    /**
     * Get the Vite manifest.
     */
    public function getManifest(): ViteManifest
    {
        if ($this->manifest === null) {
            $this->manifest = new ViteManifest($this->publicPath . '/' . $this->buildDir . '/manifest.json');
        }

        return $this->manifest;
    }

    /**
     * Generate the asset URL for a given entry.
     *
     * @param string $entry The source entry name (e.g., 'resources/js/app.tsx')
     * @return string The full asset URL
     */
    public function asset(string $entry): string
    {
        if ($this->isDevMode) {
            return $this->devServerUrl . '/' . $entry;
        }

        $asset = $this->getManifest()->getAsset($entry);
        if ($asset === null) {
            return '/' . $entry; // Fallback
        }

        return '/' . $this->buildDir . '/' . $asset;
    }

    /**
     * Generate script and style tags for the given entry points.
     *
     * @param list<string> $entries Entry point names (e.g., ['resources/js/app.tsx'])
     * @return string HTML tags
     */
    public function tags(array $entries): string
    {
        if ($this->isDevMode) {
            return $this->devTags($entries);
        }

        return $this->buildTags($entries);
    }

    /**
     * Generate tags for dev mode (Vite client + module scripts).
     *
     * @param list<string> $entries
     * @return string
     */
    private function devTags(array $entries): string
    {
        $html = '<script type="module" src="' . $this->devServerUrl . '/@vite/client"></script>' . "\n";

        foreach ($entries as $entry) {
            $html .= '<script type="module" src="' . $this->devServerUrl . '/' . $entry . '"></script>' . "\n";
        }

        return $html;
    }

    /**
     * Generate tags for production (hashed assets from manifest).
     *
     * @param list<string> $entries
     * @return string
     */
    private function buildTags(array $entries): string
    {
        $html = '';
        $processedCss = [];

        foreach ($entries as $entry) {
            // Script tag
            $asset = $this->getManifest()->getAsset($entry);
            if ($asset !== null) {
                $html .= '<script type="module" src="/' . $this->buildDir . '/' . $asset . '"></script>' . "\n";
            }

            // CSS tags
            $cssFiles = $this->getManifest()->getCss($entry);
            foreach ($cssFiles as $css) {
                if (!in_array($css, $processedCss, true)) {
                    $html .= '<link rel="stylesheet" href="/' . $this->buildDir . '/' . $css . '">' . "\n";
                    $processedCss[] = $css;
                }
            }

            // Recursively process imported chunks
            $imports = $this->getManifest()->getImports($entry);
            foreach ($imports as $import) {
                $importCss = $this->getManifest()->getCss($import);
                foreach ($importCss as $css) {
                    if (!in_array($css, $processedCss, true)) {
                        $html .= '<link rel="stylesheet" href="/' . $this->buildDir . '/' . $css . '">' . "\n";
                        $processedCss[] = $css;
                    }
                }
            }
        }

        return $html;
    }

    /**
     * Get the asset version hash (for Inertia).
     */
    public function version(): string
    {
        return $this->getManifest()->version();
    }
}
