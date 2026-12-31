<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Service;

use CommerceMigration\RequisitionList\Data\Line;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Mapper\OptionsMapper;
use CommerceMigration\RequisitionList\Model\ResourceModel\Lists;
use CommerceMigration\RequisitionList\Validator\ListValidator;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Keeps a customer's lists. Every method takes the customer, and touches only that customer's lists.
 */
class ListService
{
    /** @var \CommerceMigration\RequisitionList\Model\ResourceModel\Lists */
    private Lists $lists;

    /** @var \CommerceMigration\RequisitionList\Validator\ListValidator */
    private ListValidator $validator;

    /** @var \CommerceMigration\RequisitionList\Mapper\OptionsMapper */
    private OptionsMapper $mapper;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Lists $lists
     * @param ListValidator $validator
     * @param OptionsMapper $mapper
     * @param StoreManagerInterface $storeManager
     * @param Config $config
     */
    public function __construct(
        Lists $lists,
        ListValidator $validator,
        OptionsMapper $mapper,
        StoreManagerInterface $storeManager,
        Config $config
    ) {
        $this->config = $config;
        $this->lists = $lists;
        $this->validator = $validator;
        $this->mapper = $mapper;
        $this->storeManager = $storeManager;
    }

    /**
     * Add or rename a list.
     *
     * @param int $customerId
     * @param int $listId Zero for a new list.
     * @param string $name
     * @param string $description
     * @return int
     * @throws ListException
     */
    public function save(int $customerId, int $listId, string $name, string $description): int
    {
        $name = trim($name);
        $description = trim($description);
        $this->validator->validate($name, $description);
        if ($listId === 0) {
            $this->assertRoomForAnother($customerId);

            return $this->lists->insert($customerId, $name, $description);
        }

        $this->get($customerId, $listId);
        $this->lists->update($listId, ['name' => $name, 'description' => $description]);

        return $listId;
    }

    /**
     * The list, when it is the customer's.
     *
     * @param int $customerId
     * @param int $listId
     * @return array<string, mixed>
     * @throws ListException
     */
    public function get(int $customerId, int $listId): array
    {
        $list = $this->lists->find($listId, $customerId);
        if ($list === []) {
            throw new ListException(__('The requisition list was not found.'));
        }

        return $list;
    }

    /**
     * Remove a list.
     *
     * @param int $customerId
     * @param int $listId
     * @return void
     * @throws ListException
     */
    public function delete(int $customerId, int $listId): void
    {
        $this->get($customerId, $listId);
        $this->lists->delete($listId);
    }

    /**
     * Add a product. The same product with the same choices adds to the quantity already there.
     *
     * @param int $customerId
     * @param int $listId
     * @param int $productId
     * @param Line $line
     * @return void
     * @throws ListException
     */
    public function addItem(int $customerId, int $listId, int $productId, Line $line): void
    {
        $this->get($customerId, $listId);
        $this->validator->validateQty($line->getQty());
        foreach ($this->lists->items($listId) as $item) {
            if (!$this->isSame($item, $line)) {
                continue;
            }

            $qty = (float) $item['qty'] + $line->getQty();
            $this->lists->updateQty($listId, (int) $item['item_id'], $qty);
            $this->lists->update($listId);

            return;
        }

        $this->lists->insertItem([
            'requisition_list_id' => $listId,
            'sku' => $line->getSku(),
            'store_id' => (int) $this->storeManager->getStore()->getId(),
            'added_at' => gmdate('Y-m-d H:i:s'),
            'qty' => $line->getQty(),
            'options' => $this->mapper->toText($productId, $line->getQty(), $line->getBuyRequest()),
        ]);
        $this->lists->update($listId);
    }

    /**
     * Change quantities. A quantity of zero removes the item.
     *
     * @param int $customerId
     * @param int $listId
     * @param array<int|string,mixed> $quantities Item id to quantity.
     * @return void
     * @throws ListException
     */
    public function updateItems(int $customerId, int $listId, array $quantities = []): void
    {
        $this->get($customerId, $listId);
        foreach ($quantities as $itemId => $qty) {
            $this->updateItem($listId, (int) $itemId, (float) $qty);
        }

        $this->lists->update($listId);
    }

    /**
     * Remove an item.
     *
     * @param int $customerId
     * @param int $listId
     * @param int $itemId
     * @return void
     * @throws ListException
     */
    public function removeItem(int $customerId, int $listId, int $itemId): void
    {
        $this->get($customerId, $listId);
        $this->lists->deleteItem($listId, $itemId);
        $this->lists->update($listId);
    }

    /**
     * The stored items of a list as lines, keyed by item id.
     *
     * @param int $customerId
     * @param int $listId
     * @return Line[]
     * @throws ListException
     */
    public function lines(int $customerId, int $listId): array
    {
        $this->get($customerId, $listId);
        $lines = [];
        foreach ($this->lists->items($listId) as $item) {
            $choices = $this->mapper->fromText((string) $item['options']);
            $line = new Line((string) $item['sku'], (float) $item['qty'], $choices);
            $lines[(int) $item['item_id']] = $line;
        }

        return $lines;
    }

    /**
     * Set or remove one item.
     *
     * @param int $listId
     * @param int $itemId
     * @param float $qty
     * @return void
     * @throws ListException
     */
    private function updateItem(int $listId, int $itemId, float $qty): void
    {
        if ($qty === 0.0) {
            $this->lists->deleteItem($listId, $itemId);

            return;
        }

        $this->validator->validateQty($qty);
        $this->lists->updateQty($listId, $itemId, $qty);
    }

    /**
     * Whether a stored item holds the same product and choices.
     *
     * @param array<string,mixed> $item
     * @param Line $line
     * @return bool
     */
    private function isSame(array $item, Line $line): bool
    {
        if (strcasecmp((string) $item['sku'], $line->getSku()) !== 0) {
            return false;
        }

        return $this->mapper->fromText((string) $item['options']) == $line->getBuyRequest();
    }

    /**
     * Assert room for another.
     *
     * @param int $customerId
     * @return void
     * @throws ListException
     */
    private function assertRoomForAnother(int $customerId): void
    {
        $maximum = $this->config->maximumLists();
        if ($maximum <= 0) {
            return;
        }

        if (count($this->lists->ofCustomer($customerId)) < $maximum) {
            return;
        }

        throw new ListException(__('You can have at most %1 requisition lists.', $maximum));
    }

    /**
     * Give an item new choices and a new quantity.
     *
     * @param int $customerId
     * @param int $listId
     * @param int $itemId
     * @param int $productId
     * @param Line $line
     * @return void
     * @throws ListException
     */
    public function replaceItem(int $customerId, int $listId, int $itemId, int $productId, Line $line): void
    {
        $this->get($customerId, $listId);
        $this->validator->validateQty($line->getQty());
        $this->lists->updateItem($listId, $itemId, [
            'sku' => $line->getSku(),
            'qty' => $line->getQty(),
            'options' => $this->mapper->toText($productId, $line->getQty(), $line->getBuyRequest()),
        ]);
        $this->lists->update($listId);
    }

    /**
     * One item of the customer's list, as a line.
     *
     * @param int $customerId
     * @param int $listId
     * @param int $itemId
     * @return Line
     * @throws ListException
     */
    public function line(int $customerId, int $listId, int $itemId): Line
    {
        $lines = $this->lines($customerId, $listId);
        if (!isset($lines[$itemId])) {
            throw new ListException(__('The item was not found.'));
        }

        return $lines[$itemId];
    }
}
