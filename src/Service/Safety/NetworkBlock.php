<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * Runs a process of a test copy so that it can reach this machine and nothing else. A module that sends mail or
 * calls a server on its own is stopped by the system, whatever its code does. It needs macOS.
 */
class NetworkBlock
{
    private const TOOL = '/usr/bin/sandbox-exec';

    private const PROFILE = '(version 1)(allow default)(deny network-outbound)'
        . '(allow network-outbound (remote ip "localhost:*"))(allow network-outbound (remote unix-socket))';

    private EnvironmentAddresses $addresses;

    private string $tool;

    public function __construct(EnvironmentAddresses $addresses, string $tool = self::TOOL)
    {
        $this->addresses = $addresses;
        $this->tool = $tool;
    }

    /**
     * @param string $projectDir The test project.
     * @return string Why the project cannot be cut off, or nothing when it can.
     */
    public function problem(string $projectDir): string
    {
        if (!is_executable($this->tool)) {
            return 'this system has no sandbox-exec; block outgoing connections with its firewall';
        }

        $environment = require $projectDir . '/app/etc/env.php';
        $away = $this->addresses->outside((array) $environment, [], false);
        if ($away !== []) {
            return 'env.php uses servers that are not on this machine: ' . implode('; ', $away);
        }

        return '';
    }

    /**
     * @param string[] $command
     * @return string[] The command, run with the block around it.
     */
    public function wrap(array $command): array
    {
        return [$this->tool, '-p', self::PROFILE, ...$command];
    }
}
