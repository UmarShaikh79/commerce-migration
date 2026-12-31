<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\ViewModel;

use CommerceMigration\GiftRegistry\Data\Item;
use CommerceMigration\GiftRegistry\Data\Registry;
use CommerceMigration\GiftRegistry\Data\SearchCriteria;
use CommerceMigration\GiftRegistry\Data\Type;
use CommerceMigration\GiftRegistry\Model\ResourceModel\Registries;
use CommerceMigration\GiftRegistry\Service\ItemService;
use CommerceMigration\GiftRegistry\Service\RegistryService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the search and the shared page show.
 */
class Visitor implements ArgumentInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var Registries */
    private Registries $store;

    /** @var RegistryService */
    private RegistryService $registries;

    /** @var ItemService */
    private ItemService $items;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param Registries $store
     * @param RegistryService $registries
     * @param ItemService $items
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        RequestInterface $request,
        Registries $store,
        RegistryService $registries,
        ItemService $items,
        StoreManagerInterface $stores
    ) {
        $this->request = $request;
        $this->store = $store;
        $this->registries = $registries;
        $this->items = $items;
        $this->stores = $stores;
    }

    /**
     * The registry of the shared link.
     *
     * @return Registry|null
     */
    public function getRegistry(): ?Registry
    {
        $registry = $this->store->findByKey((string) $this->request->getParam('id'));

        return $registry !== null && $registry->active ? $registry : null;
    }

    /**
     * The wished products that are still sold, with their names and addresses.
     *
     * @param Registry $registry
     * @return array<int, array{item: Item, name: string, url: string, salable: bool}>
     */
    public function getLines(Registry $registry): array
    {
        $lines = [];
        foreach ($this->items->all($registry) as $item) {
            $product = $this->items->product($item);
            if ($product !== null) {
                $lines[] = [
                    'item' => $item,
                    'name' => (string) $product->getName(),
                    'url' => (string) $product->getProductUrl(),
                    'salable' => (bool) $product->isSalable(),
                ];
            }
        }

        return $lines;
    }

    /**
     * The types, for the search form and names.
     *
     * @return array<int, Type>
     */
    public function getTypes(): array
    {
        return $this->registries->types();
    }

    /**
     * What was searched for.
     *
     * @return SearchCriteria
     */
    public function getCriteria(): SearchCriteria
    {
        $criteria = new SearchCriteria();
        $criteria->firstname = trim((string) $this->request->getParam('firstname'));
        $criteria->lastname = trim((string) $this->request->getParam('lastname'));
        $criteria->email = trim((string) $this->request->getParam('email'));
        $criteria->key = trim((string) $this->request->getParam('registry_key'));
        $criteria->typeId = (int) $this->request->getParam('type_id');

        return $criteria;
    }

    /**
     * The registries that match the search.
     *
     * Like Commerce, a search is by the whole name (two letters of each at least), by email or by
     * registry number, so the list cannot be read through.
     *
     * @return Registry[]|null Null when the search says too little.
     */
    public function getResults(): ?array
    {
        $criteria = $this->getCriteria();
        $named = mb_strlen($criteria->firstname) >= 2 && mb_strlen($criteria->lastname) >= 2;
        if ($this->saysTooLittle($criteria, $named)) {
            return null;
        }

        return $this->store->search($criteria, (int) $this->stores->getStore()->getWebsiteId());
    }

    /**
     * A search needs the whole name, an email or a registry number.
     *
     * @param SearchCriteria $criteria
     * @param bool $named
     * @return bool
     */
    private function saysTooLittle(SearchCriteria $criteria, bool $named): bool
    {
        if ($named) {
            return false;
        }

        if ($criteria->email !== '') {
            return false;
        }

        return $criteria->key === '';
    }
}
