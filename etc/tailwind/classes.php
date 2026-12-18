<?php

/*
 * Checks the Tailwind classes of the admin context: each class must have its canonical form,
 * such as `wrap-break-word` and not `break-words`. The Tailwind binary of the project gives the
 * canonical form, with the theme of the admin. An editor shows the same warnings.
 *
 * php etc/tailwind/classes.php        lists each class that has another canonical form
 * php etc/tailwind/classes.php --fix  writes the canonical form in the files
 *
 * The check looks at each class alone. It does not join two classes, such as `w-4 h-4` to
 * `size-4`.
 */

const SOURCES = 'context/admin/src';
const CSS = 'context/admin/assets/styles/app.css';
// A class ends at a space, at a quote or at a bracket of a tag.
const TOKEN = '/[^\s"\'`<>]+/';

$root = dirname(__DIR__, 2);
$fix = in_array('--fix', $argv, true);

$binaries = glob($root.'/var/tailwind/v*/tailwindcss-*') ?: [];

if ([] === $binaries) {
    fwrite(\STDERR, "The Tailwind binary is not in var/tailwind. Run \"make console c=tailwind:build\" first.\n");

    exit(2);
}

// The binary of the newest version.
usort($binaries, static fn (string $a, string $b): int => version_compare(basename(dirname($b)), basename(dirname($a))));
$binary = $binaries[0];

/** @var array<string, string> $files the text of each source file */
$files = [];
$tokens = [];

foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.SOURCES, FilesystemIterator::SKIP_DOTS)) as $file) {
    if (!$file instanceof SplFileInfo || !in_array($file->getExtension(), ['phem', 'php'], true)) {
        continue;
    }

    $text = (string) file_get_contents($file->getPathname());
    $files[$file->getPathname()] = $text;
    preg_match_all(TOKEN, $text, $matches);

    foreach ($matches[0] as $token) {
        // A class has letters of ASCII only, and it is not long.
        if (strlen($token) <= 120 && 1 === preg_match('/^[!-~]*[a-z][!-~]*$/', $token)) {
            $tokens[$token] = true;
        }
    }
}

$tokens = array_keys($tokens);

// The binary reads one class on each line and writes its canonical form on the same line.
$input = tempnam(sys_get_temp_dir(), 'classes');
file_put_contents($input, implode("\n", $tokens)."\n");
$process = proc_open(
    [$binary, 'canonicalize', '--stream', '--css', $root.'/'.CSS],
    [['file', $input, 'r'], ['pipe', 'w'], ['pipe', 'w']],
    $pipes,
    $root,
);

if (!is_resource($process)) {
    fwrite(\STDERR, "The Tailwind binary did not start.\n");

    exit(2);
}

$output = (string) stream_get_contents($pipes[1]);
$errors = (string) stream_get_contents($pipes[2]);
$status = proc_close($process);
unlink($input);
$canonical = explode("\n", rtrim($output, "\n"));

if (0 !== $status || count($canonical) !== count($tokens)) {
    fwrite(\STDERR, "The Tailwind binary gave no canonical classes.\n".$errors);

    exit(2);
}

/** @var array<string, string> $changes the canonical form of each class that has another form */
$changes = array_filter(array_combine($tokens, $canonical), static fn (string $class, string $token): bool => $class !== $token, \ARRAY_FILTER_USE_BOTH);
$found = 0;

foreach ($files as $path => $text) {
    foreach (explode("\n", $text) as $number => $line) {
        preg_match_all(TOKEN, $line, $matches);

        foreach ($matches[0] as $token) {
            if (isset($changes[$token])) {
                ++$found;
                printf("%s:%d  %s -> %s\n", substr($path, strlen($root) + 1), $number + 1, $token, $changes[$token]);
            }
        }
    }

    if ($fix) {
        $fixed = (string) preg_replace_callback(TOKEN, static fn (array $match): string => $changes[$match[0]] ?? $match[0], $text);

        if ($fixed !== $text) {
            file_put_contents($path, $fixed);
        }
    }
}

if (0 === $found) {
    printf("classes: checked %d file(s): each class has its canonical form\n", count($files));

    exit(0);
}

printf("classes: %d class(es) %s\n", $found, $fix ? 'changed to the canonical form' : 'have another canonical form: run "make classes a=--fix"');

exit($fix ? 0 : 1);
