<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\User\Model\ResourceModel\User\CollectionFactory;

/**
 * Admin users.
 */
class SalesRepresentative implements OptionSourceInterface
{
    /** @var \Magento\User\Model\ResourceModel\User\CollectionFactory */
    private CollectionFactory $collectionFactory;

    /**
     * Constructor.
     *
     * @param CollectionFactory $collectionFactory
     */
    public function __construct(
        CollectionFactory $collectionFactory
    ) {
        $this->collectionFactory = $collectionFactory;
    }

    /**
     * @inheritdoc
     */
    public function toOptionArray()
    {
        $options = [['value' => '', 'label' => __('-- None --')]];
        foreach ($this->collectionFactory->create() as $user) {
            $name = trim($user->getFirstName() . ' ' . $user->getLastName());
            $options[] = ['value' => (string) $user->getId(), 'label' => $name ?: $user->getUserName()];
        }

        return $options;
    }
}
