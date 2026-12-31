<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Handover;

use CommerceMigration\Data\Handover\Excerpt;
use CommerceMigration\Service\Ai\SecretRedactor;

/**
 * The code of the old store that names or tests one company status. Code finds it; the model does not browse.
 */
class StatusExcerpts
{
    private const FOLDERS = ['app/code', 'vendor'];
    private const AROUND = 6;
    private const MAX_CHARACTERS = 14000;
    private const MAX_FILE_BYTES = 500000;

    private SecretRedactor $redactor;

    private StatusDeclarations $declarations;

    public function __construct(SecretRedactor $redactor, StatusDeclarations $declarations)
    {
        $this->redactor = $redactor;
        $this->declarations = $declarations;
    }

    /**
     * @param string $source The old project.
     * @param int $status
     * @return Excerpt[] Where the status is declared first, then where it is used, as far as they fit.
     */
    public function execute(string $source, int $status): array
    {
        $files = $this->companyFiles($source);
        $names = [];
        $declared = [];
        foreach ($files as $path) {
            foreach ($this->lines($source, $path) as $number => $line) {
                if (!$this->declarations->declares($path, $line, $status)) {
                    continue;
                }

                $declared[$path][] = $number;
                $names[] = $this->declarations->constantName($line, $status);
            }
        }

        if ($declared === []) {
            return [];
        }

        $uses = [];
        $usage = $this->declarations->usage(array_filter($names));
        foreach ($files as $path) {
            $found = array_keys(preg_grep($usage, $this->lines($source, $path)));
            if ($found !== []) {
                $uses[$path] = $found;
            }
        }

        return $this->fit($source, $declared, $uses);
    }

    private function fit(string $source, array $declared, array $uses): array
    {
        $excerpts = [];
        $length = 0;
        foreach ([$declared, $uses] as $group) {
            foreach ($group as $path => $numbers) {
                $excerpt = $this->excerpt($source, (string) $path, $numbers);
                $size = strlen(implode("\n", $excerpt->getLines()));
                if ($length + $size > self::MAX_CHARACTERS) {
                    continue;
                }

                $length += $size;
                $excerpts[] = $excerpt;
            }
        }

        return $excerpts;
    }

    private function excerpt(string $source, string $path, array $numbers): Excerpt
    {
        $lines = $this->lines($source, $path);
        $kept = [];
        foreach ($numbers as $number) {
            for ($at = $number - self::AROUND; $at <= $number + self::AROUND; $at++) {
                if (isset($lines[$at])) {
                    $kept[$at] = $lines[$at];
                }
            }
        }

        ksort($kept);

        return (new Excerpt())->setFile($path)->setLines($kept);
    }

    /**
     * @return string[] The lines of a file by line number, with secrets masked.
     */
    private function lines(string $source, string $path): array
    {
        $text = (string) file_get_contents($source . '/' . $path);
        $masked = explode("\n", $this->redactor->redact($text));
        if (count($masked) !== substr_count($text, "\n") + 1) {
            return [];
        }

        $lines = [];
        foreach ($masked as $index => $line) {
            $lines[$index + 1] = rtrim(mb_scrub($line, 'UTF-8'));
        }

        return $lines;
    }

    /**
     * Everything of the store in app/code, and company modules of other vendors.
     */
    private function companyFiles(string $source): array
    {
        $found = [];
        foreach (self::FOLDERS as $folder) {
            $start = rtrim($source, '/') . '/' . $folder;
            if (!is_dir($start)) {
                continue;
            }

            $directory = new \RecursiveDirectoryIterator($start, \FilesystemIterator::SKIP_DOTS);
            foreach (new \RecursiveIteratorIterator($directory) as $file) {
                $path = substr($file->getPathname(), strlen(rtrim($source, '/')) + 1);
                if (!$this->isWanted($file, $path)) {
                    continue;
                }

                $found[] = $path;
            }
        }

        sort($found);

        return $found;
    }

    private function isWanted(\SplFileInfo $file, string $path): bool
    {
        if ($file->isLink()) {
            return false;
        }

        if ($file->getExtension() !== 'php') {
            return false;
        }

        if (stripos($path, 'company') === false) {
            return false;
        }

        if (str_contains($path, '/Test/')) {
            return false;
        }

        return $file->getSize() <= self::MAX_FILE_BYTES;
    }
}
