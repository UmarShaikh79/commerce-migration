<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Setup\Patch\Data;

use CommerceMigration\RewardPoints\Service\NotificationService;
use Magento\Customer\Model\Customer;
use Magento\Customer\Setup\CustomerSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * The customer's email choices. A migrated store already has them, with its customers' answers.
 */
class AddNotificationAttributes implements DataPatchInterface
{
    /** @var \Magento\Framework\Setup\ModuleDataSetupInterface */
    private ModuleDataSetupInterface $moduleDataSetup;

    /** @var \Magento\Customer\Setup\CustomerSetupFactory */
    private CustomerSetupFactory $customerSetupFactory;

    /**
     * Constructor.
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CustomerSetupFactory $customerSetupFactory
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        CustomerSetupFactory $customerSetupFactory
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->customerSetupFactory = $customerSetupFactory;
    }

    /**
     * @inheritdoc
     */
    public function apply()
    {
        $setup = $this->customerSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $codes = [NotificationService::UPDATE_ATTRIBUTE, NotificationService::WARNING_ATTRIBUTE];
        foreach ($codes as $code) {
            if ($setup->getAttributeId(Customer::ENTITY, $code)) {
                continue;
            }

            $setup->addAttribute(Customer::ENTITY, $code, [
                'type' => 'int',
                'input' => 'text',
                'required' => false,
                'visible' => false,
                'system' => true,
                'user_defined' => false,
                'position' => 100,
            ]);
        }

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases()
    {
        return [];
    }
}
