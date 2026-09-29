<?php
declare(strict_types=1);

namespace MonkeysLegion\Vite\Tests\Unit;

use MonkeysLegion\Vite\ViteManifest;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the Vite manifest parser.
 */
final class ViteManifestTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . '/ml-vite-test-' . uniqid();
        @mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $files = glob($this->tempDir . '/*') ?: [];
        foreach ($files as $file) {
            @unlink($file);
        }
        @rmdir($this->tempDir);
        parent::tearDown();
    }

    #[Test]
    public function loads_manifest_from_file(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        file_put_contents($manifestPath, json_encode([
            'resources/js/app.tsx' => [
                'file' => 'assets/app-abc123.js',
                'src' => 'resources/js/app.tsx',
                'css' => ['assets/app-def456.css'],
            ],
        ]));

        $manifest = new ViteManifest($manifestPath);
        $manifest->load();

        self::assertTrue($manifest->has('resources/js/app.tsx'));
        self::assertSame('assets/app-abc123.js', $manifest->getAsset('resources/js/app.tsx'));
        self::assertSame(['assets/app-def456.css'], $manifest->getCss('resources/js/app.tsx'));
    }

    #[Test]
    public function returns_null_for_missing_entry(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        file_put_contents($manifestPath, json_encode([]));

        $manifest = new ViteManifest($manifestPath);
        $manifest->load();

        self::assertFalse($manifest->has('nonexistent.tsx'));
        self::assertNull($manifest->getAsset('nonexistent.tsx'));
    }

    #[Test]
    public function handles_missing_manifest_file_gracefully(): void
    {
        $manifest = new ViteManifest($this->tempDir . '/nonexistent.json');
        $manifest->load();

        self::assertFalse($manifest->has('anything'));
        self::assertNull($manifest->getAsset('anything'));
    }

    #[Test]
    public function returns_empty_css_for_entry_without_css(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        file_put_contents($manifestPath, json_encode([
            'resources/js/app.tsx' => [
                'file' => 'assets/app-abc123.js',
            ],
        ]));

        $manifest = new ViteManifest($manifestPath);
        $manifest->load();

        self::assertSame([], $manifest->getCss('resources/js/app.tsx'));
    }

    #[Test]
    public function returns_imports_for_code_split_entry(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        file_put_contents($manifestPath, json_encode([
            'resources/js/app.tsx' => [
                'file' => 'assets/app-abc123.js',
                'imports' => ['vendor-react.js'],
            ],
            'vendor-react.js' => [
                'file' => 'assets/vendor-react-def.js',
                'css' => ['assets/vendor-react.css'],
            ],
        ]));

        $manifest = new ViteManifest($manifestPath);
        $manifest->load();

        self::assertSame(['vendor-react.js'], $manifest->getImports('resources/js/app.tsx'));
    }

    #[Test]
    public function version_returns_md5_of_manifest(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        $content = json_encode(['app.tsx' => ['file' => 'app.js']]);
        file_put_contents($manifestPath, $content);

        $manifest = new ViteManifest($manifestPath);

        self::assertSame(md5($content), $manifest->version());
    }

    #[Test]
    public function version_returns_empty_string_for_missing_file(): void
    {
        $manifest = new ViteManifest($this->tempDir . '/nonexistent.json');

        self::assertSame('', $manifest->version());
    }

    #[Test]
    public function all_returns_all_entries(): void
    {
        $manifestPath = $this->tempDir . '/manifest.json';
        $data = [
            'app.tsx' => ['file' => 'app.js'],
            'admin.tsx' => ['file' => 'admin.js'],
        ];
        file_put_contents($manifestPath, json_encode($data));

        $manifest = new ViteManifest($manifestPath);
        $manifest->load();

        self::assertCount(2, $manifest->all());
    }
}
