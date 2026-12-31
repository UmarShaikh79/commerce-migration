<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Block;

use CommerceMigration\TargetRules\Model\Config;
use CommerceMigration\TargetRules\Model\Rule;
use CommerceMigration\TargetRules\Service\Rotation;
use CommerceMigration\TargetRules\Service\RuleProducts;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Model\Product\LinkFactory;
use Magento\Catalog\Model\Product\Visibility;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Checkout\Model\Session as CheckoutSession;

/**
 * Cross-sells under the cart: those of the product added last first, then those of the rest of the cart.
 */
class Crosssell extends AbstractList
{
    /** @var CheckoutSession */
    private CheckoutSession $checkoutSession;

    /** @var LinkFactory */
    private LinkFactory $links;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param RuleProducts $ruleProducts
     * @param Rotation $rotation
     * @param Visibility $visibility
     * @param CollectionFactory $collections
     * @param CheckoutSession $checkoutSession
     * @param LinkFactory $links
     * @param array $data
     */
    public function __construct(
        Context $context,
        Config $config,
        RuleProducts $ruleProducts,
        Rotation $rotation,
        Visibility $visibility,
        CollectionFactory $collections,
        CheckoutSession $checkoutSession,
        LinkFactory $links,
        array $data = []
    ) {
        $this->checkoutSession = $checkoutSession;
        $this->links = $links;
        parent::__construct($context, $config, $ruleProducts, $rotation, $visibility, $collections, $data);
    }

    /**
     * Which list this is.
     *
     * @return int
     */
    public function getProductListType(): int
    {
        return Rule::CROSSSELL;
    }

    /**
     * How many products are shown.
     *
     * @return int
     */
    public function getPositionLimit(): int
    {
        return $this->config->limit(Rule::CROSSSELL);
    }

    /**
     * The products of the list, by id.
     *
     * @return \Magento\Catalog\Model\Product[]
     */
    public function getItemCollection()
    {
        if ($this->items !== null) {
            return $this->items;
        }

        $cart = $this->cartProductIds();
        // Read once: the next view of the cart starts from the whole cart again.
        $last = (int) $this->checkoutSession->getLastAddedProductId(true);
        $items = $last ? $this->cut($this->collect([$last], [$last], $cart)) : [];
        if ($cart !== []) {
            if (count($items) < $this->getPositionLimit()) {
                $items = $this->cut($items + $this->cut($this->collect($cart, $cart, $cart)));
            }
        }

        return $this->items = $items;
    }

    /**
     * Hand picked and rule products of the given cart products.
     *
     * @param int[] $linked Products whose hand picked cross-sells are taken
     * @param int[] $ruled Products whose rules are used
     * @param int[] $cart
     * @return \Magento\Catalog\Model\Product[]
     */
    private function collect(array $linked, array $ruled, array $cart): array
    {
        $behaviour = $this->config->behaviour(Rule::CROSSSELL);
        $items = $behaviour === Config::RULES_ONLY ? [] : $this->selected($linked, $cart);
        if ($behaviour === Config::SELECTED_ONLY) {
            return $items;
        }

        $limit = $this->getPositionLimit();
        $priorities = [];
        $excluded = array_merge(array_keys($items), $cart);
        foreach ($ruled as $productId) {
            foreach ($this->ruleProducts->find($productId, Rule::CROSSSELL, $limit, $excluded) as $id => $priority) {
                $priorities[$id] = max($priority, $priorities[$id] ?? $priority);
            }
        }

        return $items + $this->load($priorities, $limit - count($items));
    }

    /**
     * Hand picked cross-sells by id.
     *
     * @param int[] $linked
     * @param int[] $cart
     * @return \Magento\Catalog\Model\Product[]
     */
    private function selected(array $linked, array $cart): array
    {
        $collection = $this->links->create()->useCrossSellLinks()->getProductCollection()
            ->setStoreId($this->_storeManager->getStore()->getId())
            ->setPageSize($this->getPositionLimit())
            ->setGroupBy();
        $this->_addProductAttributesAndPrices($collection);
        $collection->setVisibility($this->visibility->getVisibleInSiteIds());
        $collection->addProductFilter($linked);
        $collection->addExcludeProductFilter($cart);

        $items = [];
        foreach ($collection as $item) {
            $items[(int) $item->getId()] = $item;
        }

        return $items;
    }

    /**
     * The products in the cart.
     *
     * @return int[]
     */
    private function cartProductIds(): array
    {
        $ids = [];
        foreach ($this->checkoutSession->getQuote()->getAllItems() as $item) {
            $ids[(int) $item->getProduct()->getId()] = (int) $item->getProduct()->getId();
        }

        return array_values($ids);
    }
}
