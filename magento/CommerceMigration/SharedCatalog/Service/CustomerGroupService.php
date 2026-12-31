<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Service;

use CommerceMigration\SharedCatalog\Exception\CatalogException;
use Magento\Customer\Api\Data\GroupInterfaceFactory;
use Magento\Customer\Api\GroupRepositoryInterface;
use Magento\Framework\App\Config\ReinitableConfigInterface;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Exception\State\InvalidTransitionException;
use Magento\Tax\Api\TaxClassRepositoryInterface;

/**
 * The customer group behind a catalog. It carries the catalog's name and tax class.
 */
class CustomerGroupService
{
    /** @var GroupRepositoryInterface */
    private GroupRepositoryInterface $groups;

    /** @var GroupInterfaceFactory */
    private GroupInterfaceFactory $factory;

    /** @var TaxClassRepositoryInterface */
    private TaxClassRepositoryInterface $taxClasses;

    /** @var WriterInterface */
    private WriterInterface $writer;

    /** @var ReinitableConfigInterface */
    private ReinitableConfigInterface $settings;

    /**
     * Constructor.
     *
     * @param GroupRepositoryInterface $groups
     * @param GroupInterfaceFactory $factory
     * @param TaxClassRepositoryInterface $taxClasses
     * @param WriterInterface $writer
     * @param ReinitableConfigInterface $settings
     */
    public function __construct(
        GroupRepositoryInterface $groups,
        GroupInterfaceFactory $factory,
        TaxClassRepositoryInterface $taxClasses,
        WriterInterface $writer,
        ReinitableConfigInterface $settings
    ) {
        $this->groups = $groups;
        $this->factory = $factory;
        $this->taxClasses = $taxClasses;
        $this->writer = $writer;
        $this->settings = $settings;
    }

    private const DEFAULT_GROUP = 'customer/create_account/default_group';

    /**
     * Create the customer group service.
     *
     * @param string $name
     * @param int $taxClassId
     * @return int The new group's id.
     * @throws CatalogException
     */
    public function create(string $name, int $taxClassId): int
    {
        $group = $this->factory->create();
        $group->setCode($name);
        $group->setTaxClassId($taxClassId);
        try {
            return (int) $this->groups->save($group)->getId();
        } catch (InvalidTransitionException $exception) {
            throw new CatalogException(
                __('A customer group with this name already exists. Enter a different name.'),
                $exception
            );
        }
    }

    /**
     * Renames the group and changes its tax class where they differ.
     *
     * @param int $groupId
     * @param string $name
     * @param int|null $taxClassId
     * @return void
     */
    public function update(int $groupId, string $name, ?int $taxClassId): void
    {
        $group = $this->groups->getById($groupId);
        $taxClassId = $taxClassId ?: (int) $group->getTaxClassId();
        if ($group->getCode() === $name) {
            if ((int) $group->getTaxClassId() === $taxClassId) {
                return;
            }
        }
        $group->setCode($name);
        $group->setTaxClassId($taxClassId);
        $this->groups->save($group);
    }

    /**
     * Code the customer group service.
     *
     * @param int $groupId
     * @return string
     */
    public function code(int $groupId): string
    {
        return (string) $this->groups->getById($groupId)->getCode();
    }

    /**
     * Tax class of.
     *
     * @param int $groupId
     * @return int
     */
    public function taxClassOf(int $groupId): int
    {
        return (int) $this->groups->getById($groupId)->getTaxClassId();
    }

    /**
     * New customers join the public catalog's group.
     *
     * @param int $groupId
     * @return void
     */
    public function makeDefault(int $groupId): void
    {
        $this->writer->save(self::DEFAULT_GROUP, $groupId);
        $this->settings->reinit();
    }

    /**
     * Assert customer tax class.
     *
     * @param int $taxClassId
     * @return void
     * @throws CatalogException
     */
    public function assertCustomerTaxClass(int $taxClassId): void
    {
        if ($taxClassId <= 0) {
            throw new CatalogException(__('Choose a customer tax class.'));
        }

        if ($this->taxClasses->get($taxClassId)->getClassType() !== 'CUSTOMER') {
            throw new CatalogException(__('Choose a customer tax class.'));
        }
    }
}
