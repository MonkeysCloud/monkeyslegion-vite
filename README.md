# MonKeysLegion Vite

Vite asset pipeline integration for the MonKeysLegion framework — manifest parser, `@vite` directive, and dev mode detection.

## Features

- **Manifest parser** — reads `manifest.json` from Vite build output
- **`@vite` directive** — use `@vite(['resources/js/app.ts'])` in templates
- **Dev mode detection** — automatically serves from Vite dev server in development
- **Route exporter** — exports named routes as TypeScript for frontend use
- **Hot module replacement** — automatic HMR in development mode
- **Asset versioning** — cache-busting with content-hashed filenames

## Installation

```bash
composer require monkeyscloud/monkeyslegion-vite
```

## Usage

### In Templates

```php
{{-- Load CSS and JS entry points --}}
@vite(['resources/css/app.css', 'resources/js/app.ts'])
```

### Development Mode

When `APP_ENV=local`, assets are served from the Vite dev server (`http://localhost:5173`). In production, assets are resolved from the built manifest.

### Configuration

```hocon
# config/app.mlc
vite {
    dev_server = "http://localhost:5173"
    build_path = "public/build"
    manifest   = "manifest.json"
}
```

### Route Exporter

```bash
php bin/ml route:js
```

Exports named routes as TypeScript types for type-safe frontend navigation.

## License

MIT © MonKeysCloud
