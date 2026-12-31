<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Block\Adminhtml;

use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The list of balances and the change form.
 */
class Balances extends Template
{
    /** @var \CommerceMigration\StoreCredit\Model\ResourceModel\Balance */
    private Balance $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Balance $resource
     * @param array $data
     */
    public function __construct(Context $context, Balance $resource, array $data = [])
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
