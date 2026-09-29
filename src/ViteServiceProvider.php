<?php
declare(strict_types=1);

namespace MonkeysLegion\Vite;

use MonkeysLegion\DI\Container;
use MonkeysLegion\DI\ServiceProviderInterface;
use MonkeysLegion\Template\Renderer;

/**
 * Registers Vite services in the DI container.
 */
final class ViteServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        // ViteService (singleton)
        $container->singleton(ViteService::class, function (Container $c): ViteService {
            $basePath = defined('ML_BASE_PATH') ? ML_BASE_PATH : getcwd();

            // Dev mode detection: check for hot file or APP_ENV=dev
            $hotFile = $basePath . '/public/hot';
            $isDevMode = is_file($hotFile);

            // Also check APP_ENV
            if (!$isDevMode && getenv('APP_ENV') === 'dev') {
                // In dev, check if Vite dev server is likely running
                // by checking for node_modules/.vite directory
                $isDevMode = is_dir($basePath . '/node_modules/.vite');
            }

            $devServerUrl = 'http://localhost:5173';
            if (is_file($hotFile)) {
                $hotContent = @file_get_contents($hotFile);
                if (is_string($hotContent) && trim($hotContent) !== '') {
                    $devServerUrl = trim($hotContent);
                }
            }

            return new ViteService(
                publicPath: $basePath . '/public',
                isDevMode: $isDevMode,
                devServerUrl: $devServerUrl,
            );
        });

        // ViteDirective (transient)
        $container->set(ViteDirective::class, function (Container $c): ViteDirective {
            return new ViteDirective(
                $c->get(ViteService::class),
                $c->get(Renderer::class),
            );
        });

        // Register the @vite directive after boot
        $container->afterBoot(function (Container $c): void {
            if ($c->has(Renderer::class) && $c->has(ViteService::class)) {
                $directive = $c->get(ViteDirective::class);
                $directive->register();
            }
        });
    }
}
