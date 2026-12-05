<?php

declare(strict_types=1);

/*
 * The Pelican Hub scans the raw text of every PHP file in the repository and
 * blocks a version where a file-writing or process function name is followed
 * by an opening parenthesis, even inside a comment. On 2026-12-06 it rejected
 * the copy, file_put_contents and mkdir calls, and then this file's own comment
 * because it quoted them. This guard runs the same kind of scan so a Hub
 * submission is not blocked again. Reading files is allowed.
 */

const HUB_BANNED_FUNCTIONS = [
    // Writing or moving files. "touch" is left out: the Hub accepted the
    // Eloquent model touch method that ListDocuments and the tests call.
    'copy', 'file_put_contents', 'fwrite', 'fputs', 'mkdir', 'rmdir', 'rename',
    'unlink', 'chmod', 'chown', 'symlink', 'link', 'tempnam', 'tmpfile',
    'move_uploaded_file',
    // Running processes
    'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen',
];

/**
 * The Hub matches raw text, not parsed code: a banned name followed by an
 * opening parenthesis counts even inside a comment or a string.
 *
 * @return list<string> "path:line name()" for every match
 */
function hubBannedCallsIn(string $path, string $root): array
{
    $pattern = '/\b(' . implode('|', array_map('preg_quote', HUB_BANNED_FUNCTIONS)) . ')\s*\(/i';
    $relative = str_replace('\\', '/', substr($path, strlen($root) + 1));
    $hits = [];

    foreach (explode("\n", (string) file_get_contents($path)) as $index => $line) {
        preg_match_all($pattern, $line, $matches);

        foreach ($matches[1] as $name) {
            $hits[] = $relative . ':' . ($index + 1) . ' ' . strtolower($name) . '()';
        }
    }

    return $hits;
}

it('contains no file-writing or process calls the Pelican Hub would reject', function () {
    $root = (string) realpath(__DIR__ . '/../..');
    $skip = ['vendor', 'node_modules', '.git', '.repoql', 'build'];

    $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        fn (SplFileInfo $file) => ! ($file->isDir() && in_array($file->getFilename(), $skip, true)),
    ));

    $hits = [];

    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            array_push($hits, ...hubBannedCallsIn($file->getPathname(), $root));
        }
    }

    expect($hits)->toBe([]);
});
