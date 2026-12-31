<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Data\HistoryEntry;
use CommerceMigration\CompanyCredit\Mapper\HistoryMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;

/**
 * The history of a company's credit, one page at a time.
 */
class HistoryList
{
    /** @var CreditService */
    private CreditService $credits;

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var HistoryMapper */
    private HistoryMapper $mapper;

    /**
     * Constructor.
     *
     * @param CreditService $credits
     * @param CreditResource $resource
     * @param HistoryMapper $mapper
     */
    public function __construct(CreditService $credits, CreditResource $resource, HistoryMapper $mapper)
    {
        $this->credits = $credits;
        $this->resource = $resource;
        $this->mapper = $mapper;
    }

    /**
     * A page of entries, newest first.
     *
     * @param int $companyId
     * @param int $page
     * @param int $size
     * @param array $filters Column => value.
     * @return HistoryEntry[]
     */
    public function page(int $companyId, int $page = 1, int $size = 20, array $filters = []): array
    {
        $creditId = $this->credits->get($companyId)->getId();
        if ($creditId === 0) {
            return [];
        }

        $rows = $this->resource->history($creditId, $size, max(1, $page), $filters);

        return array_map(fn (array $row): HistoryEntry => $this->mapper->map($row), $rows);
    }

    /**
     * How many entries there are.
     *
     * @param int $companyId
     * @param array $filters
     * @return int
     */
    public function count(int $companyId, array $filters = []): int
    {
        $creditId = $this->credits->get($companyId)->getId();

        return $creditId === 0 ? 0 : $this->resource->countHistory($creditId, $filters);
    }
}
