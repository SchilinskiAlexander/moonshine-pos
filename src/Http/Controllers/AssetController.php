<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Http\Controllers;

use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Liefert CSS und JS der Kasse als eigene Dateien aus (kein Inline-Code),
 * damit die Seite unter einer strengen Content-Security-Policy läuft.
 */
final class AssetController extends Controller
{
    private const array FILES = [
        'pos.css' => 'text/css; charset=utf-8',
        'pos.js' => 'text/javascript; charset=utf-8',
    ];

    public function __invoke(string $file): BinaryFileResponse
    {
        abort_unless(isset(self::FILES[$file]), 404);

        return response()->file(self::path($file), [
            'Content-Type' => self::FILES[$file],
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }

    public static function path(string $file): string
    {
        return \dirname(__DIR__, 3).'/resources/assets/'.$file;
    }

    /**
     * Version für den Cache-Parameter: ändert sich mit jeder Dateiänderung.
     */
    public static function version(): string
    {
        return substr(md5(implode('|', array_map(
            static fn (string $file): string => (string) @filemtime(self::path($file)),
            array_keys(self::FILES),
        ))), 0, 10);
    }
}
