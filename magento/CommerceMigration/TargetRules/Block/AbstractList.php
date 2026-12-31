<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block;

use CommerceMigration\TargetRules\Model\Config;
use CommerceMigration\TargetRules\Service\RuleProducts;
use CommerceMigration\TargetRules\Service\Rotation;
use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\DataObject\IdentityInterface;

/**
 * A product list made of hand picked products and products offered by rules.
 */
abstract class AbstractList extends AbstractProduct implements IdentityInterface
{
    /** @var Config */
    protected Config $config;

    /** @var RuleProducts */
    protected RuleProducts $ruleProducts;

    /** @var Rotation */
    protected Rotation $rotation;

    /** @var Visibility */
    protected Visibility $visibility;

    /** @var CollectionFactory */
    private CollectionFactory $collections;

    /** @var \Magento\Catalog\Model\Product[]|null */
    protected ?array $items = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param RuleProducts $ruleProducts
     * @param Rotation $rotation
     * @param Visibility $visibility
     * @param CollectionFactory $collections
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        RuleProducts $ruleProducts,
        Rotation $rotation,
        Visibility $visibility,
        CollectionFactory $collections,
        array $data = []
    ) {
        $this->config = $config;
        $this->ruleProducts = $ruleProducts;
        $this->rotation = $rotation;
        $this->visibility = $visibility;
        $this->collections = $collections;
        parent::__construct($context, $data);
    }

    /**
     * Which list this is.
     *
     * @return int
     */
    abstract public function getProductListType(): int;

    /**
     * The products of the list, by id.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    abstract public function getItemCollection();

    /**
     * How many products are shown.
     *
     * @return int
     */
    abstract public function getPositionLimit(): int;

    /**
     * The products, as the template asks for them.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    public function getAllItems()
    {
        return $this->getItemCollection();
    }

    /**
     * The products.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    public function getItems()
    {
        return $this->getItemCollection();
    }

    /**
     * Whether there is anything to show.
     *
     * @return bool
     */
    public function hasItems(): bool
    {
        return count($this->getItemCollection()) > 0;
    }

    /**
     * How many products there are.
     *
     * @return int
     */
    public function getItemCount(): int
    {
        return count($this->getItemCollection());
    }

    /**
     * Whether the order changes from view to view.
     *
     * @return bool
     */
    public function isShuffled(): bool
    {
        return $this->config->isShuffled($this->getProductListType());
    }

    /**
     * Asked by the template for the rotation mode.
     *
     * @return Config
     */
    public function getRotation(): Config
    {
        return $this->config;
    }

    /**
     * Cache tags of the products shown.
     *
     * @return string[]
     */
    public function getIdentities()
    {
        $identities = [];
        foreach ($this->getItemCollection() as $item) {
            $identities[] = $item->getIdentities();
        }

        return $identities === [] ? [] : array_merge(...$identities);
    }

    /**
     * Rule products in their order, loaded with what a list shows.
     *
     * @param int[] $priorities id => priority
     * @param int $limit
     * @return \Magento\Catalog\Model\Product[]
     */
    protected function load(array $priorities, int $limit): array
    {
        $priorities = $this->rotation->reorder(
            $priorities,
            $this->config->rotation($this->getProductListType()),
            $limit
        );
        if ($priorities === []) {
            return [];
        }

        $collection = $this->collections->create();
        $collection->addFieldToFilter('entity_id', ['in' => array_keys($priorities)]);
        $this->_addProductAttributesAndPrices($collection);
        $collection->setFlag('do_not_use_category_id', true)
            ->setVisibility($this->visibility->getVisibleInCatalogIds());

        $loaded = [];
        foreach ($collection as $product) {
            $product->setPriority($priorities[$product->getId()]);
            $loaded[(int) $product->getId()] = $product;
        }

        $items = [];
        foreach (array_keys($priorities) as $id) {
            if (isset($loaded[$id])) {
                $items[$id] = $loaded[$id];
            }
        }

        return $items;
    }

    /**
     * Cut a list to what can be shown. A shuffled list keeps every product: the page picks from them.
     *
     * @param array $items
     * @return array
     */
    protected function cut(array $items): array
    {
        $length = $this->isShuffled() ? Config::MAX_PRODUCTS : $this->getPositionLimit();

        return array_slice($items, 0, $length, true);
    }
}
