<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The websites of a permission row.
 */
class Websites implements OptionSourceInterface
{
    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        StoreManagerInterface $stores
    ) {
        $this->stores = $stores;
    }

    /**
     * @inheritDoc
     */
    public function toOptionArray()
    {
        $options = [['value' => '-1', 'label' => __('All Websites')]];
        foreach ($this->stores->getWebsites() as $website) {
            $options[] = ['value' => (string) $website->getId(), 'label' => $website->getName()];
        }

        return $options;
    }
}
