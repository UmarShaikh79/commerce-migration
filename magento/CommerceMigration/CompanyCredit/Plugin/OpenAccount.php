<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Plugin;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Api\Data\CompanyInterface;
use CommerceMigration\CompanyCredit\Service\CreditService;
use Psr\Log\LoggerInterface;

/**
 * Gives every saved company a credit account, as Commerce does when a company is made.
 */
class OpenAccount
{
    /** @var CreditService */
    private CreditService $credits;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param CreditService $credits
     * @param LoggerInterface $logger
     */
    public function __construct(CreditService $credits, LoggerInterface $logger)
    {
        $this->credits = $credits;
        $this->logger = $logger;
    }

    /**
     * After a company is saved.
     *
     * @param CompanyRepositoryInterface $subject
     * @param mixed $result
     * @param CompanyInterface $company
     * @return mixed
     */
    public function afterSave(CompanyRepositoryInterface $subject, $result, CompanyInterface $company)
    {
        try {
            $this->credits->ensureAccount((int) $company->getId());
        } catch (\Exception $exception) {
            $this->logger->error('Company credit account not opened.', ['exception' => $exception]);
        }

        return $result;
    }
}
