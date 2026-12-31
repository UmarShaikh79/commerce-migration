<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Block\Adminhtml;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use CommerceMigration\CustomerAttributes\Model\ResourceModel\AttributeList;
use CommerceMigration\CustomerAttributes\Service\AttributeService;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Eav\Model\ResourceModel\Entity\Attribute\Option\CollectionFactory as OptionCollectionFactory;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Customer\Model\Attribute;

/**
 * The list of custom attributes and the form of one.
 */
class Attributes extends Template
{
    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var OptionCollectionFactory */
    private OptionCollectionFactory $options;

    /** @var \CommerceMigration\CustomerAttributes\Model\ResourceModel\AttributeList */
    private AttributeList $list;

    /** @var \CommerceMigration\CustomerAttributes\Service\AttributeService */
    private AttributeService $service;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param AttributeList $list
     * @param AttributeService $service
     * @param StoreManagerInterface $stores
     * @param OptionCollectionFactory $options
     * @param array $data
     */
    public function __construct(
        Context $context,
        AttributeList $list,
        AttributeService $service,
        StoreManagerInterface $stores,
        OptionCollectionFactory $options,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->list = $list;
        $this->service = $service;
        $this->stores = $stores;
        $this->options = $options;
    }

    /**
     * Every custom attribute.
     *
     * @return array
     */
    public function getAttributes(): array
    {
        return $this->list->all();
    }

    /**
     * The attribute being edited, null for a new one.
     *
     * @return Attribute|null
     */
    public function getAttribute(): ?Attribute
    {
        $attributeId = (int) $this->getRequest()->getParam('attribute_id');
        if ($attributeId === 0) {
            return null;
        }

        $attribute = $this->service->load($attributeId);
        if ($this->getWebsiteId() !== 0) {
            $attribute->setWebsite($this->getWebsiteId());
            $attribute->load($attributeId);
        }

        return $attribute;
    }

    /**
     * The website whose values are edited, 0 for all.
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return (int) $this->getRequest()->getParam('website');
    }

    /**
     * Website names by id.
     *
     * @return array<int, string>
     */
    public function getWebsiteNames(): array
    {
        $names = [];
        foreach ($this->stores->getWebsites() as $website) {
            $names[(int) $website->getId()] = (string) $website->getName();
        }

        return $names;
    }

    /**
     * Store view names by id.
     *
     * @return array<int, string>
     */
    public function getStoreNames(): array
    {
        $names = [];
        foreach ($this->stores->getStores() as $store) {
            $names[(int) $store->getId()] = (string) $store->getName();
        }

        return $names;
    }

    /**
     * The value shown for a setting that may differ by website.
     *
     * @param Attribute $attribute
     * @param string $key
     * @return mixed
     */
    public function scoped(Attribute $attribute, string $key)
    {
        $own = $this->getWebsiteId() === 0 ? null : $attribute->getData('scope_' . $key);

        return $own ?? $attribute->getData($key);
    }

    /**
     * Options in their order, with the label of every store view.
     *
     * @param Attribute $attribute
     * @return array<int, array{labels: array<int, string>, order: int}>
     */
    public function getOptionRows(Attribute $attribute): array
    {
        $rows = [];
        foreach (array_merge([0], array_keys($this->getStoreNames())) as $storeId) {
            $options = clone $this->options->create();
            $options->setPositionOrder('asc')->setAttributeFilter((int) $attribute->getId())
                ->setStoreFilter($storeId, false)->load();
            foreach ($options as $option) {
                $id = (int) $option->getId();
                $rows[$id]['order'] = (int) $option->getSortOrder();
                $rows[$id]['labels'][$storeId] = (string) $option->getValue();
            }
        }

        uasort($rows, static fn (array $one, array $other): int => $one['order'] <=> $other['order']);

        return $rows;
    }

    /**
     * The entity: customer or customer_address.
     *
     * @return string
     */
    public function getEntity(): string
    {
        $attribute = $this->getAttribute();
        if ($attribute !== null) {
            return (string) $attribute->getEntityType()->getEntityTypeCode();
        }

        $address = $this->getRequest()->getParam('entity') === AttributeTypes::ADDRESS;

        return $address ? AttributeTypes::ADDRESS : AttributeTypes::CUSTOMER;
    }
}
