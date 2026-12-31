<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\StatusPool;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * The columns that change with a company's status.
 */
class StatusService
{
    public const REJECTED = 2;

    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statusPool;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $resource;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param StatusPool $statusPool
     * @param CompanyResource $resource
     * @param DateTime $dateTime
     */
    public function __construct(
        StatusPool $statusPool,
        CompanyResource $resource,
        DateTime $dateTime
    ) {
        $this->statusPool = $statusPool;
        $this->resource = $resource;
        $this->dateTime = $dateTime;
    }

    /**
     * Values to store when a company moves to this status.
     *
     * @param int $status
     * @return array<string, mixed>
     * @throws LocalizedException
     */
    public function values(int $status): array
    {
        if (!$this->statusPool->isKnown($status)) {
            throw new LocalizedException(__('The company status is not known.'));
        }

        if ($status === self::REJECTED) {
            return ['status' => $status, 'rejected_at' => $this->dateTime->gmtDate()];
        }

        return ['status' => $status, 'rejected_at' => null, 'reject_reason' => null];
    }

    /**
     * Change many.
     *
     * @param int[] $companyIds
     * @param int $status
     * @return int How many companies.
     * @throws LocalizedException
     */
    public function changeMany(array $companyIds, int $status): int
    {
        $values = $this->values($status);
        $this->resource->updateMany($companyIds, $values);

        return count($companyIds);
    }
}
