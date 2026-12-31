<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use Magento\Framework\App\Cache\TypeListInterface;

/**
 * Drops cached pages and blocks after the tree changes, so menus and addresses are current.
 */
class TreeCache
{
    /** @var TypeListInterface */
    private TypeListInterface $types;

    /**
     * Constructor.
     *
     * @param TypeListInterface $types
     */
    public function __construct(TypeListInterface $types)
    {
        $this->types = $types;
    }

    /**
     * Cleans what shows the tree.
     *
     * @return void
     */
    public function clean(): void
    {
        $this->types->cleanType('block_html');
        $this->types->cleanType('full_page');
    }
}
