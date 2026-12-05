<?php

declare(strict_types=1);

/*
 * The Pelican Hub scans every PHP file in the repository and blocks a version
 * that calls file-writing or process functions. On 2026-12-06 it rejected
 * copy(), file_put_contents() and mkdir(). This guard keeps such calls out so
 * a Hub submission is not blocked again. Reading files is allowed.
 */

const HUB_BANNED_FUNCTIONS = [
    // Writing or moving files
    'copy', 'file_put_contents', 'fwrite', 'fputs', 'mkdir', 'rmdir', 'rename',
    'unlink', 'touch', 'chmod', 'chown', 'symlink', 'link', 'tempnam', 'tmpfile',
    'move_uploaded_file',
    // Running processes
    'exec', 'shell_exec', 'system', 'passthru', 'proc_open', 'popen',
];

/**
 * @return list<string> "path:line name()" for every banned global function call
 */
function hubBannedCallsIn(string $path, string $root): array
{
    $tokens = array_values(array_filter(
        PhpToken::tokenize((string) file_get_contents($path)),
        fn (PhpToken $token) => ! $token->is([T_WHITESPACE, T_COMMENT, T_DOC_COMMENT]),
    ));

    $hits = [];

    foreach ($tokens as $i => $token) {
        if (! $token->is([T_STRING, T_NAME_FULLY_QUALIFIED])) {
            continue;
        }

        $name = strtolower(ltrim($token->text, '\\'));
        $next = $tokens[$i + 1] ?? null;
        $previous = $tokens[$i - 1] ?? null;

        $isGlobalCall = in_array($name, HUB_BANNED_FUNCTIONS, true)
            && $next?->text === '('
            && ! $previous?->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW]);

        if ($isGlobalCall) {
            $hits[] = str_replace('\\', '/', substr($path, strlen($root) + 1)) . ":{$token->line} {$name}()";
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
