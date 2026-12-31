<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Cron;

use CommerceMigration\CustomerSegments\Service\RefreshService;

/**
 * Nightly, so that conditions on dates stay true.
 */
class Recalculate
{
    /** @var RefreshService */
    private RefreshService $refresh;

    /**
     * Constructor.
     *
     * @param RefreshService $refresh
     */
    public function __construct(RefreshService $refresh)
    {
        $this->refresh = $refresh;
    }

    /**
     * Run.
     *
     * @return void
     */
    public function execute()
    {
        $this->refresh->refreshAll();
    }
}
