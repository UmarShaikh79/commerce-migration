<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Block;

use CommerceMigration\CmsHierarchy\Data\Pager as PagerData;
use CommerceMigration\CmsHierarchy\Model\Config;
use CommerceMigration\CmsHierarchy\Service\CurrentNode;
use CommerceMigration\CmsHierarchy\Service\PagerBuilder;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use Magento\Framework\View\Element\Template\Context;

/**
 * The page links below a page of the tree.
 */
class Pager extends TreeBlock
{
    /** @var PagerBuilder */
    private PagerBuilder $builder;

    /** @var PagerData|null */
    private ?PagerData $pager = null;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param CurrentNode $current
     * @param ScopeTree $trees
     * @param PagerBuilder $builder
     * @param array<mixed> $data
     */
    public function __construct(
        Context $context,
        Config $config,
        CurrentNode $current,
        ScopeTree $trees,
        PagerBuilder $builder,
        array $data = []
    ) {
        parent::__construct($context, $config, $current, $trees, $data);
        $this->builder = $builder;
    }

    /**
     * The links.
     *
     * @return PagerData|null
     */
    public function getPager(): ?PagerData
    {
        return $this->pager;
    }

    /**
     * Prints nothing when the tree asks for no page links here.
     *
     * @return string
     */
    protected function _toHtml()
    {
        $current = $this->current->get();
        $this->pager = $current === null ? null : $this->builder->build($current, $this->getTree());

        return $this->pager === null ? '' : parent::_toHtml();
    }
}
