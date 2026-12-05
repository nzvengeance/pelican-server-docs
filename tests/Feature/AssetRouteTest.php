<?php

declare(strict_types=1);

use Starter\ServerDocumentation\Http\Controllers\AssetController;

describe('plugin asset route', function () {
    it('serves the document stylesheet from the plugin folder', function () {
        $response = $this->get(route('server-documentation.asset', ['asset' => 'document-content.css']));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/css; charset=UTF-8');
        expect($response->baseResponse->getFile()->getRealPath())
            ->toBe(realpath(__DIR__ . '/../../resources/css/document-content.css'));
    });

    it('serves the bundled highlight.js fallback files', function (string $asset, string $contentType) {
        $this->get(route('server-documentation.asset', ['asset' => $asset]))
            ->assertOk()
            ->assertHeader('Content-Type', $contentType);
    })->with([
        ['highlight.min.js', 'text/javascript; charset=UTF-8'],
        ['highlight-github-dark.min.css', 'text/css; charset=UTF-8'],
    ]);

    it('lets browsers cache the files for a year', function () {
        $response = $this->get(route('server-documentation.asset', ['asset' => 'document-content.css']));

        expect($response->headers->getCacheControlDirective('public'))->toBeTrue();
        expect($response->headers->getCacheControlDirective('max-age'))->toBe('31536000');
    });

    it('returns 404 for anything outside the allow-list', function (string $path) {
        $this->get('/server-documentation/assets/' . $path)->assertNotFound();
    })->with([
        'plugin manifest' => 'plugin.json',
        'unknown file' => 'missing.css',
        'path traversal' => '..%2Fplugin.json',
        'nested path' => 'css/document-content.css',
    ]);

    it('builds cache-busted URLs that point at the route', function () {
        $url = AssetController::url('document-content.css');

        expect($url)->toStartWith(route('server-documentation.asset', ['asset' => 'document-content.css']) . '?v=');
    });
});
