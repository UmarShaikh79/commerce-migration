<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Assess\DatabaseConfig;
use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Service\Safety\NetworkBlock;

/**
 * An installed Magento Open Source project: what database it uses, and running its console.
 */
class MagentoProject
{
    /** @var string */
    private string $directory = '';

    /** @var string */
    private string $php;

    private ?NetworkBlock $block = null;

    /**
     * @param string $php The PHP that runs Magento.
     */
    public function __construct(string $php)
    {
        $this->php = $php;
    }

    /**
     * Refuse any project that is not set to use exactly the database being upgraded.
     *
     * @param string $directory
     * @param DatabaseConfig $target
     * @return void
     * @throws UpgradeException
     */
    public function open(string $directory, DatabaseConfig $target): void
    {
        $this->directory = rtrim($directory, '/');
        $environment = $this->directory . '/app/etc/env.php';
        if (!is_file($this->directory . '/bin/magento') || !is_file($environment)) {
            throw new UpgradeException('--project needs bin/magento and app/etc/env.php.');
        }

        $settings = require $environment;
        $connection = $settings['db']['connection']['default'] ?? [];
        $host = $target->getSocket() === '' ? $target->getHost() . ':' . $target->getPort() : $target->getSocket();
        if (($connection['dbname'] ?? '') !== $target->getDatabase() || ($connection['host'] ?? '') !== $host) {
            throw new UpgradeException('The project\'s env.php does not point at the database of --to.');
        }
    }

    /**
     * Cuts the commands of a test copy off from other machines, where that can be done.
     *
     * @param NetworkBlock $block
     * @param callable $say
     */
    public function cutOff(NetworkBlock $block, callable $say): void
    {
        $problem = $block->problem($this->directory);
        if ($problem !== '') {
            $say('Outside connections are not blocked: ' . $problem . '.');

            return;
        }

        $this->block = $block;
        $say('bin/magento runs with connections to other machines blocked.');
    }

    /**
     * Copies the tool's compatibility modules into the project and enables them.
     *
     * @param string $modulesDir Holds Vendor/Module folders.
     * @param string[] $modules The Vendor/Module folders this project needs.
     * @param string $logFile
     * @return void
     * @throws UpgradeException
     */
    public function addModules(string $modulesDir, array $modules, string $logFile): void
    {
        $names = [];
        foreach ($modules as $module) {
            $this->copy($modulesDir . '/' . $module, $this->directory . '/app/code/' . $module);
            $names[] = str_replace('/', '_', $module);
        }

        if ($names !== []) {
            $this->run(['module:enable', ...$names], $logFile);
        }
    }

    private function copy(string $from, string $to): void
    {
        $directory = new \RecursiveDirectoryIterator($from, \FilesystemIterator::SKIP_DOTS);
        $files = new \RecursiveIteratorIterator($directory);
        foreach ($files as $file) {
            $target = $to . substr($file->getPathname(), strlen($from));
            if (!is_dir(dirname($target))) {
                mkdir(dirname($target), 0755, true);
            }

            copy($file->getPathname(), $target);
        }
    }

    /**
     * @param string[] $arguments For bin/magento.
     * @param string $logFile Receives everything it prints.
     * @return void
     * @throws UpgradeException
     */
    public function run(array $arguments, string $logFile): void
    {
        $command = [$this->php, '-d', 'memory_limit=-1', $this->directory . '/bin/magento', ...$arguments, '--no-interaction'];
        // Mail handed to the system's mail program would leave from a process outside this one.
        if ($this->block !== null) {
            array_splice($command, 1, 0, ['-d', 'sendmail_path=/usr/bin/true']);
            $command = $this->block->wrap($command);
        }

        $output = ['file', $logFile, 'a'];
        $process = proc_open($command, [1 => $output, 2 => $output], $pipes, $this->directory);
        if (!is_resource($process) || proc_close($process) !== 0) {
            throw new UpgradeException('bin/magento ' . $arguments[0] . ' failed. See ' . $logFile);
        }
    }

    /**
     * What setup:upgrade says it would do, without doing it.
     *
     * @param string $logFile
     * @return string
     * @throws UpgradeException
     */
    public function dryRun(string $logFile): string
    {
        $planned = $this->directory . '/var/log/dry-run-installation.log';
        if (is_file($planned)) {
            unlink($planned);
        }

        $this->run(['setup:upgrade', '--dry-run=1'], $logFile);

        return is_file($planned) ? (string) file_get_contents($planned) : '';
    }
}
