<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Block\Adminhtml;

use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries as Store;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Types;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * What the admin's list shows.
 */
class Registries extends Template
{
    /** @var Store */
    private Store $registries;

    /** @var Types */
    private Types $types;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Store $registries
     * @param Types $types
     * @param CustomerRepositoryInterface $customers
     * @param array $data
     */
    public function __construct(
        Context $context,
        Store $registries,
        Types $types,
        CustomerRepositoryInterface $customers,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registries = $registries;
        $this->types = $types;
        $this->customers = $customers;
    }

    /**
     * The newest registries.
     *
     * @return Registry[]
     */
    public function getRegistries(): array
    {
        return $this->registries->all();
    }

    /**
     * The types.
     *
     * @return array<int, Type>
     */
    public function getTypes(): array
    {
        return $this->types->all();
    }

    /**
     * Who owns a registry.
     *
     * @param Registry $registry
     * @return string
     */
    public function getOwner(Registry $registry): string
    {
        try {
            return (string) $this->customers->getById($registry->customerId)->getEmail();
        } catch (NoSuchEntityException $exception) {
            return (string) $registry->customerId;
        }
    }
}
