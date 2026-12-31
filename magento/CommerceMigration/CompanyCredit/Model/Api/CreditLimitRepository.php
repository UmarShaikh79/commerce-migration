<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Model\Api;

use CommerceMigration\CompanyCredit\Api\CreditLimitRepositoryInterface;
use CommerceMigration\CompanyCredit\Data\Api\CreditLimitSearchResults;
use CommerceMigration\CompanyCredit\Data\LimitChange;
use CommerceMigration\CompanyCredit\Mapper\ApiMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit;
use CommerceMigration\CompanyCredit\Service\ExchangeRate;
use CommerceMigration\CompanyCredit\Service\LimitService;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Reads and changes accounts over the API.
 */
class CreditLimitRepository implements CreditLimitRepositoryInterface
{
    /** @var Credit */
    private Credit $resource;

    /** @var ApiMapper */
    private ApiMapper $mapper;

    /** @var LimitService */
    private LimitService $limits;

    /** @var ExchangeRate */
    private ExchangeRate $rates;

    /**
     * Constructor.
     *
     * @param Credit $resource
     * @param ApiMapper $mapper
     * @param LimitService $limits
     * @param ExchangeRate $rates
     */
    public function __construct(
        Credit $resource,
        ApiMapper $mapper,
        LimitService $limits,
        ExchangeRate $rates
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
        $this->limits = $limits;
        $this->rates = $rates;
    }

    /**
     * @inheritdoc
     */
    public function get($creditId)
    {
        $row = $this->resource->account((int) $creditId);
        if ($row === []) {
            throw new NoSuchEntityException(__('The company credit does not exist.'));
        }

        return $this->mapper->limit($row);
    }

    /**
     * @inheritdoc
     */
    public function save(\CommerceMigration\CompanyCredit\Api\Data\CreditLimitInterface $creditLimit)
    {
        $before = $this->get((int) $creditLimit->getId());
        $companyId = (int) $before->getCompanyId();
        if ($creditLimit->getCompanyId() !== null) {
            if ($creditLimit->getCompanyId() !== $companyId) {
                throw new InputException(__('The company does not match the credit account.'));
            }
        }

        // Without a rate of its own, a change of currency takes the store's.
        $currency = (string) $creditLimit->getCurrencyCode();
        $rate = $this->rate((float) $creditLimit->getCurrencyRate(), (string) $before->getCurrencyCode(), $currency);

        $this->limits->change($companyId, new LimitChange(
            $creditLimit->getCreditLimit(),
            $creditLimit->getExceedLimit() ?? (bool) $before->getExceedLimit(),
            $currency,
            $rate,
            (string) $creditLimit->getCreditComment()
        ));

        return $this->get((int) $creditLimit->getId());
    }

    /**
     * @inheritdoc
     */
    public function getList(\Magento\Framework\Api\SearchCriteriaInterface $searchCriteria)
    {
        $found = $this->resource->search(false, $searchCriteria);
        $results = new CreditLimitSearchResults();
        $results->setSearchCriteria($searchCriteria);
        $results->setItems(array_map([$this->mapper, 'limit'], $found['items']));
        $results->setTotalCount($found['total']);

        return $results;
    }

    /**
     * The given rate, or the store's when the currency changes without one.
     *
     * @param float $given
     * @param string $from
     * @param string $to
     * @return float
     */
    private function rate(float $given, string $from, string $to): float
    {
        if ($given > 0) {
            return $given;
        }

        if ($to === '') {
            return $given;
        }

        if ($to === $from) {
            return $given;
        }

        return $this->rates->find($from, $to);
    }
}
