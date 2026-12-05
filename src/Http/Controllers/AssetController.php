<?php

declare(strict_types=1);

namespace Starter\ServerDocumentation\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the plugin's CSS and the bundled highlight.js fallback straight from
 * the plugin folder. The Pelican Hub rejects plugins that write files, so the
 * assets are not copied into public/.
 */
class AssetController
{
    /** @var array<string, array{path: string, type: string}> */
    private const ASSETS = [
        'document-content.css' => ['path' => 'resources/css/document-content.css', 'type' => 'text/css; charset=UTF-8'],
        'highlight.min.js' => ['path' => 'resources/js/highlight.min.js', 'type' => 'text/javascript; charset=UTF-8'],
        'highlight-github-dark.min.css' => ['path' => 'resources/js/highlight-github-dark.min.css', 'type' => 'text/css; charset=UTF-8'],
    ];

    public function __invoke(string $asset): BinaryFileResponse
    {
        abort_unless(isset(self::ASSETS[$asset]), 404);

        return response()->file(self::path($asset), [
            'Content-Type' => self::ASSETS[$asset]['type'],
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    /**
     * URL of an asset, versioned by the file's modification time so a plugin
     * update busts the year-long browser cache.
     */
    public static function url(string $asset): string
    {
        return route('server-documentation.asset', [
            'asset' => $asset,
            'v' => filemtime(self::path($asset)),
        ]);
    }

    private static function path(string $asset): string
    {
        return dirname(__DIR__, 3) . '/' . self::ASSETS[$asset]['path'];
    }
}
