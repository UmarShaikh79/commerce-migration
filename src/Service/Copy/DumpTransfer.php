<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Copy;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\VerifyException;

/**
 * Streams mysqldump of the source into mysql on the copy. Passwords go in private files, never on a command line.
 */
class DumpTransfer
{
    private const DUMP_OPTIONS = [
        '--single-transaction',
        '--quick',
        '--hex-blob',
        '--triggers',
        '--routines',
        '--events',
        '--no-tablespaces',
        '--set-gtid-purged=OFF',
        '--default-character-set=utf8mb4',
    ];

    /** @var \CommerceMigration\Service\Copy\DumpFilter */
    private DumpFilter $filter;

    public function __construct(DumpFilter $filter)
    {
        $this->filter = $filter;
    }

    /**
     * @param DatabaseConfig $source
     * @param DatabaseConfig $copy
     * @param string[] $accepted
     * @param string $toolPath Folder of mysqldump and mysql, or empty to use PATH.
     * @param bool $skipBinlog
     * @return void
     * @throws VerifyException
     */
    public function execute(
        DatabaseConfig $source,
        DatabaseConfig $copy,
        array $accepted,
        string $toolPath,
        bool $skipBinlog
    ): void {
        $sourceFile = $this->optionFile($source);
        $copyFile = $this->optionFile($copy);
        $errors = (string) tempnam(sys_get_temp_dir(), 'copy-errors-');
        try {
            $dumpCommand = array_merge(
                [$this->program($toolPath, 'mysqldump'), '--defaults-extra-file=' . $sourceFile],
                self::DUMP_OPTIONS,
                [(string) $source->getDatabase()]
            );
            $loadCommand = [
                $this->program($toolPath, 'mysql'),
                '--defaults-extra-file=' . $copyFile,
                '--default-character-set=utf8mb4',
            ];
            $loadCommand[] = '--init-command=' . $this->session($skipBinlog);

            $loadCommand[] = (string) $copy->getDatabase();
            $this->pipe($dumpCommand, $loadCommand, $accepted, $errors);
        } finally {
            unlink($sourceFile);
            unlink($copyFile);
            unlink($errors);
        }
    }

    /**
     * MySQL 8.4 refuses a foreign key onto a column that is not unique. A source may hold such keys, and a copy
     * has to hold what the source holds. Older servers skip the comment.
     */
    private function session(bool $skipBinlog): string
    {
        $first = $skipBinlog ? 'sql_log_bin=0' : 'foreign_key_checks=0';

        return 'SET SESSION ' . $first . ' /*!80400 , SESSION restrict_fk_on_non_standard_key=OFF */';
    }

    private function pipe(array $dumpCommand, array $loadCommand, array $accepted, string $errors): void
    {
        $dump = proc_open($dumpCommand, [1 => ['pipe', 'w'], 2 => ['file', $errors, 'a']], $from);
        $load = proc_open($loadCommand, [0 => ['pipe', 'r'], 2 => ['file', $errors, 'a']], $to);
        if (!is_resource($dump) || !is_resource($load)) {
            throw new VerifyException('Could not start mysqldump or mysql.');
        }

        $written = true;
        while (($line = fgets($from[1])) !== false) {
            $out = $this->filter->filter($line, $accepted);
            if (@fwrite($to[0], $out) !== strlen($out)) {
                $written = false;
                break;
            }
        }

        fclose($from[1]);
        fclose($to[0]);
        $dumpStatus = proc_close($dump);
        $loadStatus = proc_close($load);
        if ($written && $dumpStatus === 0 && $loadStatus === 0) {
            return;
        }

        $message = trim(substr((string) file_get_contents($errors), 0, 600));
        // MySQL quotes the offending values in some errors.
        $message = (string) preg_replace("/Duplicate entry '.*?' for key/", 'Duplicate entry for key', $message);
        if ($message === '') {
            $message = 'mysqldump or mysql ended with an error and said nothing.';
        }

        throw new VerifyException('The copy stopped part way: ' . $message);
    }

    private function program(string $toolPath, string $name): string
    {
        return $toolPath === '' ? $name : rtrim($toolPath, '/') . '/' . $name;
    }

    private function optionFile(DatabaseConfig $config): string
    {
        $file = (string) tempnam(sys_get_temp_dir(), 'copy-');
        $quote = fn (string $value): string => '"' . addcslashes($value, '\\"') . '"';
        $lines = ['[client]', 'user=' . $quote((string) $config->getUser())];
        $lines[] = 'password=' . $quote((string) $config->getPassword());
        if ($config->getSocket() !== '') {
            $lines[] = 'socket=' . $quote((string) $config->getSocket());
        } else {
            $lines[] = 'protocol=TCP';
            $lines[] = 'host=' . $config->getHost();
            $lines[] = 'port=' . $config->getPort();
        }

        file_put_contents($file, implode("\n", $lines) . "\n");

        return $file;
    }
}
