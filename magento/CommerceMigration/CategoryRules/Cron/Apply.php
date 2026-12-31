<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Cron;

use CommerceMigration\CategoryRules\Service\ApplyService;

/**
 * Applies the rules every night.
 */
class Apply
{
    /** @var \CommerceMigration\CategoryRules\Service\ApplyService */
    private ApplyService $rules;

    /**
     * Constructor.
     *
     * @param ApplyService $rules
     */
    public function __construct(
        ApplyService $rules
    ) {
        $this->rules = $rules;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->rules->run();
    }
}
