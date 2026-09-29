<?php
declare(strict_types=1);

namespace MonkeysLegion\Vite;

use MonkeysLegion\Template\Renderer;

/**
 * Registers the @vite directive with the template engine.
 *
 * Usage in templates:
 *   @vite(['resources/js/app.tsx'])
 *   @vite(['resources/js/app.tsx', 'resources/css/app.css'])
 *
 * In dev mode: injects Vite client + module scripts from dev server.
 * In production: injects hashed CSS + JS from manifest.
 */
final class ViteDirective
{
    public function __construct(
        private readonly ViteService $vite,
        private readonly Renderer $renderer,
    ) {}

    /**
     * Register the @vite directive as a template pre-processor.
     *
     * This method registers a callback that the Renderer can call
     * when it encounters @vite() in templates.
     */
    public function register(): void
    {
        // Register via the Renderer's macro/callback system if available
        // For now, we use a static approach since the template engine
        // processes directives via regex in the Parser.
        //
        // The @vite directive is handled by replacing @vite([...])
        // with the actual HTML tags at render time.
        //
        // We register a global filter that the template engine can use.
        if (method_exists($this->renderer, 'registerDirective')) {
            $this->renderer->registerDirective('vite', fn(string $args) => $this->render($args));
        }
    }

    /**
     * Process the @vite directive arguments and return HTML tags.
     *
     * @param string $args The raw argument string from @vite(...)
     * @return string HTML tags
     */
    public function render(string $args): string
    {
        // Parse the argument string: ['resources/js/app.tsx'] or ['resources/js/app.tsx', 'resources/css/app.css']
        $entries = $this->parseArgs($args);

        if ($entries === []) {
            return '';
        }

        return $this->vite->tags($entries);
    }

    /**
     * Parse the @vite directive arguments.
     *
     * @param string $args Raw argument string
     * @return list<string> Entry point names
     */
    private function parseArgs(string $args): array
    {
        // Remove brackets and quotes, split by comma
        $cleaned = trim($args, "[] \t\n\r");

        if ($cleaned === '') {
            return [];
        }

        // Split by comma, trim quotes from each entry
        $parts = explode(',', $cleaned);
        $entries = [];

        foreach ($parts as $part) {
            $part = trim($part, " \t\"'");
            if ($part !== '') {
                $entries[] = $part;
            }
        }

        return $entries;
    }
}
