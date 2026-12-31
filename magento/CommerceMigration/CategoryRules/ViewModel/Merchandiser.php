<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\ViewModel;

use CommerceMigration\CategoryRules\Model\ResourceModel\Rules;
use CommerceMigration\CategoryRules\Model\Sorter;
use CommerceMigration\CategoryRules\Service\MerchandiserService;
use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the merchandiser screen shows.
 */
class Merchandiser implements ArgumentInterface
{
    public const PER_PAGE = 100;

    private MerchandiserService $service;

    private Rules $rules;

    private CollectionFactory $categories;

    private RequestInterface $request;

    public function __construct(
        MerchandiserService $service,
        Rules $rules,
        CollectionFactory $categories,
        RequestInterface $request
    ) {
        $this->service = $service;
        $this->rules = $rules;
        $this->categories = $categories;
        $this->request = $request;
    }

    public function getCategoryId(): int
    {
        return (int) $this->request->getParam('category');
    }

    public function getSearch(): string
    {
        return (string) $this->request->getParam('search');
    }

    public function getPage(): int
    {
        return max(1, (int) $this->request->getParam('page'));
    }

    /**
     * @return array Category names by number, set in by their level.
     */
    public function getCategories(): array
    {
        $collection = $this->categories->create();
        $collection->addAttributeToSelect('name')->addFieldToFilter('level', ['gt' => 0])->setOrder('path', 'ASC');
        $names = [];
        foreach ($collection as $category) {
            $indent = str_repeat('- ', max(0, (int) $category->getLevel() - 1));
            $names[(int) $category->getId()] = $indent . $category->getName();
        }

        return $names;
    }

    public function getProducts(): array
    {
        return $this->getCategoryId() < 2 ? [] : $this->service->products($this->getCategoryId());
    }

    public function getFound(): array
    {
        return $this->service->search($this->getSearch());
    }

    public function getSortOrders(): array
    {
        return Sorter::ORDERS;
    }

    /**
     * @return bool Whether a rule fills this category every night.
     */
    public function hasRule(): bool
    {
        foreach ($this->rules->all(true) as $rule) {
            if ((int) $rule['category_id'] === $this->getCategoryId()) {
                return true;
            }
        }

        return false;
    }
}
