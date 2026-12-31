<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Adminhtml;

use CommerceMigration\RewardPoints\Model\ResourceModel\Points as PointsResource;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The list of balances and the change form.
 */
class Points extends Template
{
    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private PointsResource $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param PointsResource $resource
     * @param array $data
     */
    public function __construct(Context $context, PointsResource $resource, array $data = [])
    {
        parent::__construct($context, $data);
        $this->resource = $resource;
    }

    /**
     * Get the balances.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getBalances(): array
    {
        return $this->resource->overview();
    }

    /**
     * Get the exchange rates.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRates(): array
    {
        return $this->resource->rates();
    }

    /**
     * Get website names by id.
     *
     * @return array<int, string>
     */
    public function getWebsiteNames(): array
    {
        $names = [];
        foreach ($this->_storeManager->getWebsites() as $website) {
            $names[(int) $website->getId()] = (string) $website->getName();
        }

        return $names;
    }
}
