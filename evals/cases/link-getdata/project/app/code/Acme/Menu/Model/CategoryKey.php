<?php
namespace Acme\Menu\Model;

class CategoryKey
{
    /**
     * @param \Magento\Catalog\Model\Category $category
     */
    public function read($category)
    {
        return $category->getData('row_id');
    }
}
