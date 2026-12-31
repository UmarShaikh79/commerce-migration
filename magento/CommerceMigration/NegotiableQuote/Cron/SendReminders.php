<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Cron;

use CommerceMigration\NegotiableQuote\Service\ExpirationService;

/**
 * Once a day, quotes about to end.
 */
class SendReminders
{
    /** @var ExpirationService */
    private ExpirationService $expiration;

    /**
     * Constructor.
     *
     * @param ExpirationService $expiration
     */
    public function __construct(
        ExpirationService $expiration
    ) {
        $this->expiration = $expiration;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        $this->expiration->remind();
    }
}
