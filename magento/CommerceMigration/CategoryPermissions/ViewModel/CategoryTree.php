<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\ViewModel;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * The category tree as a list of choices.
 */
class CategoryTree implements ArgumentInterface
{
    /** @var \Magento\Catalog\Model\ResourceModel\Category\CollectionFactory */
    private CollectionFactory $categories;

    /**
     * Constructor.
     *
     * @param CollectionFactory $categories
     */
    public function __construct(
        CollectionFactory $categories
    ) {
        $this->categories = $categories;
    }

    /**
     * Get options.
     *
     * @return array<int, string> Indented name per category id, in tree order.
     */
    public function getOptions(): array
    {
        $collection = $this->categories->create();
        $collection->addAttributeToSelect('name')->addFieldToFilter('level', ['gteq' => 1])->setOrder('path', 'ASC');

        $options = [];
        foreach ($collection as $category) {
            $indent = str_repeat('- ', max(0, (int) $category->getLevel() - 1));
            $options[(int) $category->getId()] = $indent . $category->getName() . ' (' . $category->getId() . ')';
        }

        return $options;
    }
}
