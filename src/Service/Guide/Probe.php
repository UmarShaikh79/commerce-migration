<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

use CommerceMigration\Exception\ProbeException;
use CommerceMigration\ResourceModel\Guide\StateResource;
use CommerceMigration\ResourceModel\ReaderFactory;
use CommerceMigration\Service\DatabaseConfigLoader;

/**
 * Looks at the real databases and folders of each step.
 */
class Probe implements ProbeInterface
{
    private ReaderFactory $readers;

    private DatabaseConfigLoader $configLoader;

    public function __construct(ReaderFactory $readers, DatabaseConfigLoader $configLoader)
    {
        $this->readers = $readers;
        $this->configLoader = $configLoader;
    }

    public function look(string $step, array $settings, string $runDir): array
    {
        if ($step === 'assess') {
            return $this->project($this->folder($settings, 'project'));
        }

        if ($step === 'code') {
            return $this->patches($this->folder($settings, 'project'), $runDir . '/code');
        }

        $file = in_array($step, ['upgrade', 'verify-store'], true) ? 'new' : 'copy';
        try {
            $database = new StateResource($this->readers->createWriter(
                $this->configLoader->load((string) ($settings[$file] ?? ''))
            ));

            return $this->database($step, $settings, $database);
        } catch (\RuntimeException $exception) {
            throw new ProbeException("the $file database could not be read");
        }
    }

    private function database(string $step, array $settings, StateResource $database): array
    {
        if ($database->tableCount() === 0) {
            return ['tables' => 'none'];
        }

        $seen = ['structure' => $database->shape(), 'tables with rows' => $database->filledTables()];
        if ($step === 'upgrade' || $step === 'verify-store') {
            $seen['module versions'] = $database->moduleVersions();
            $seen['our modules'] = $this->modules($this->folder($settings, 'target'));
        }

        if ($step === 'verify-store') {
            $seen['invalid indexers'] = (string) $database->invalidIndexers();
        }

        return $seen;
    }

    private function folder(array $settings, string $key): string
    {
        $folder = rtrim((string) ($settings[$key] ?? ''), '/');
        if ($folder === '' || !is_dir($folder)) {
            throw new ProbeException("the $key folder is not there");
        }

        return $folder;
    }

    private function modules(string $target): string
    {
        $folders = glob($target . '/app/code/CommerceMigration/*', GLOB_ONLYDIR) ?: [];

        return implode(',', array_map('basename', $folders));
    }

    private function project(string $folder): array
    {
        $seen = [];
        foreach (['composer.lock', 'app/etc/config.php'] as $file) {
            $seen[$file] = is_file("$folder/$file") ? (string) hash_file('sha256', "$folder/$file") : 'none';
        }

        $code = [];
        if (is_dir("$folder/app/code")) {
            $directory = new \RecursiveDirectoryIterator("$folder/app/code", \FilesystemIterator::SKIP_DOTS);
            foreach (new \RecursiveIteratorIterator($directory) as $file) {
                $code[] = $file->getPathname() . ' ' . $file->getSize() . ' ' . $file->getMTime();
            }
        }

        sort($code);
        $seen['custom code'] = hash('sha256', implode("\n", $code));

        return $seen;
    }

    /**
     * Which proposed patches are in the project now: those that would apply backwards.
     */
    private function patches(string $project, string $output): array
    {
        $applied = [];
        foreach (glob($output . '/{,*/}patches/*.patch', GLOB_BRACE) ?: [] as $patch) {
            $command = ['git', '-C', $project, 'apply', '--reverse', '--check', $patch];
            $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
            stream_get_contents($pipes[1]);
            stream_get_contents($pipes[2]);
            if (proc_close($process) === 0) {
                $applied[] = basename($patch);
            }
        }

        return ['patches applied' => implode(',', $applied) ?: 'none'];
    }
}
