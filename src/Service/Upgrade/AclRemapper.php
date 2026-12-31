<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\AclResource;

/**
 * Open Source does not know the permissions of Commerce modules, so a limited role would lose the screens of
 * the features that are replaced. Each gets the permission of the replacement; the Commerce rows stay.
 */
class AclRemapper
{
    /** @var array<string, string[]> */
    private array $map;

    /**
     * @param array<string, string[]> $map Our permissions, by Commerce permission.
     */
    public function __construct(array $map)
    {
        $this->map = $map;
    }

    /**
     * @param AclResource $resource The upgraded database.
     * @param string[] $installed Paths of the replacement modules the project holds.
     * @param string $report File for the permissions that have no replacement.
     * @param callable $say
     */
    public function execute(AclResource $resource, array $installed, string $report, callable $say): void
    {
        $modules = array_map(static fn (string $path): string => str_replace('/', '_', $path), $installed);
        $sources = [];
        foreach ($this->map as $commerce => $targets) {
            foreach ($targets as $target) {
                if (!in_array(strstr($target, '::', true), $modules, true)) {
                    continue;
                }

                $sources[$target][] = $commerce;
            }
        }

        $added = 0;
        foreach ($sources as $target => $commerce) {
            $added += $resource->grant($target, $commerce);
        }

        if ($added > 0) {
            $say($added . ' role permissions added for the replacement modules.');
        }

        $this->listUnmapped($resource, $report, $say);
    }

    private function listUnmapped(AclResource $resource, string $report, callable $say): void
    {
        $known = array_unique(array_map(
            static fn (string $commerce): string => (string) strstr($commerce, '::', true),
            array_keys($this->map)
        ));
        $left = array_values(array_diff($resource->allowed(array_values($known)), array_keys($this->map)));
        if ($left === []) {
            return;
        }

        file_put_contents($report, implode("\n", $left) . "\n");
        $say(count($left) . ' Commerce permissions have no replacement. See ' . basename($report) . '.');
    }
}
