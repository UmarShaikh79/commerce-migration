<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service;

use CommerceMigration\ScheduledContent\Exception\ChangeException;
use CommerceMigration\ScheduledContent\Service\Target\TargetInterface;

/**
 * The kinds of thing that can be scheduled, by code.
 */
class Targets
{
    /** @var array<string, TargetInterface> */
    private array $targets;

    /**
     * Constructor.
     *
     * @param array<string,TargetInterface> $targets
     */
    public function __construct(array $targets = [])
    {
        $this->targets = $targets;
    }

    /**
     * Every kind.
     *
     * @return array<string, TargetInterface>
     */
    public function all(): array
    {
        return $this->targets;
    }

    /**
     * One kind.
     *
     * @param string $code
     * @return TargetInterface
     * @throws ChangeException
     */
    public function get(string $code): TargetInterface
    {
        if (!isset($this->targets[$code])) {
            throw new ChangeException(__('Unknown kind of change.'));
        }

        return $this->targets[$code];
    }
}
