<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Service;

use CommerceMigration\DynamicBlocks\Data\Block;
use CommerceMigration\DynamicBlocks\Data\Selection;
use CommerceMigration\DynamicBlocks\Data\Visitor;
use CommerceMigration\DynamicBlocks\Model\Config;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use Magento\Cms\Model\Template\FilterProvider;

/**
 * Decides which blocks a place in a page shows. Rotation is left to the browser.
 */
class BlockSelector
{
    /** @var Banners */
    private Banners $banners;

    /** @var ProductRules */
    private ProductRules $productRules;

    /** @var FilterProvider */
    private FilterProvider $filters;

    /**
     * Constructor.
     *
     * @param Banners $banners
     * @param ProductRules $productRules
     * @param FilterProvider $filters
     */
    public function __construct(Banners $banners, ProductRules $productRules, FilterProvider $filters)
    {
        $this->banners = $banners;
        $this->productRules = $productRules;
        $this->filters = $filters;
    }

    /**
     * The blocks, in the order to show them.
     *
     * @param Selection $selection
     * @param Visitor $visitor
     * @return Block[]
     */
    public function select(Selection $selection, Visitor $visitor): array
    {
        if ($selection->mode === Config::MODE_FIXED) {
            if ($selection->ids === []) {
                return [];
            }
        }

        $ids = $this->allowed($selection, $visitor);
        if ($selection->ids !== []) {
            $ids = array_values(array_intersect($selection->ids, $ids));
        }

        return $this->blocks($ids, $selection, $visitor->segmentIds);
    }

    /**
     * Content of the given banners, filtered and limited to segments and types.
     *
     * @param int[] $ids
     * @param Selection $selection
     * @param int[] $segmentIds
     * @return Block[]
     */
    public function blocks(array $ids, Selection $selection, array $segmentIds): array
    {
        $contents = $this->banners->visibleContents($ids, $selection->storeId, $segmentIds);
        $types = $selection->types === [] ? [] : $this->banners->types(array_keys($contents));
        $filter = $this->filters->getPageFilter()->setStoreId($selection->storeId);

        $blocks = [];
        foreach ($ids as $id) {
            if (!isset($contents[$id])) {
                continue;
            }

            if (isset($types[$id])) {
                if (!array_intersect($selection->types, $types[$id])) {
                    continue;
                }
            }

            $blocks[] = new Block($id, (string) $filter->filter($contents[$id]));
        }

        return $blocks;
    }

    /**
     * Banners the mode allows this visitor.
     *
     * @param Selection $selection
     * @param Visitor $visitor
     * @return int[]
     */
    private function allowed(Selection $selection, Visitor $visitor): array
    {
        if ($selection->mode === Config::MODE_CART_RULE) {
            return $this->banners->idsForCartRules($visitor->cartRuleIds);
        }

        if ($selection->mode === Config::MODE_CATALOG_RULE) {
            return $this->catalogRuleIds($selection, $visitor);
        }

        if ($selection->mode !== Config::MODE_FIXED) {
            return [];
        }

        return array_values(array_unique(array_merge(
            $this->banners->idsWithoutRules(),
            $this->catalogRuleIds($selection, $visitor),
            $this->banners->idsForCartRules($visitor->cartRuleIds)
        )));
    }

    /**
     * Banners of catalog rules, on a product page only of the rules that price the product.
     *
     * @param Selection $selection
     * @param Visitor $visitor
     * @return int[]
     */
    private function catalogRuleIds(Selection $selection, Visitor $visitor): array
    {
        $ids = $this->banners->idsForCatalogRules($visitor->websiteId, $visitor->customerGroupId);
        if ($selection->productId === 0) {
            return $ids;
        }

        if ($ids === []) {
            return $ids;
        }

        $ruleIds = $this->productRules->get($selection->productId, $selection->storeId, $visitor);

        return array_values(array_intersect($ids, $this->banners->idsOfCatalogRules($ruleIds)));
    }
}
