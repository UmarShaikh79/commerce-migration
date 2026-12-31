<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Model;

use CommerceMigration\RequisitionList\Api\MyListsInterface;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Model\ResourceModel\Lists;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\SkuService;

/**
 * The API side of requisition lists.
 */
class MyLists implements MyListsInterface
{
    /** @var \CommerceMigration\RequisitionList\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\RequisitionList\Model\ResourceModel\Lists */
    private Lists $tables;

    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \CommerceMigration\RequisitionList\Service\SkuService */
    private SkuService $skus;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Lists $tables
     * @param ListService $lists
     * @param SkuService $skus
     */
    public function __construct(
        Config $config,
        Lists $tables,
        ListService $lists,
        SkuService $skus
    ) {
        $this->config = $config;
        $this->tables = $tables;
        $this->lists = $lists;
        $this->skus = $skus;
    }

    /**
     * @inheritdoc
     */
    public function getLists(int $customerId): array
    {
        $this->requireEnabled();
        $lists = [];
        foreach ($this->tables->ofCustomer($customerId) as $list) {
            $lists[] = [
                'id' => (int) $list['entity_id'],
                'name' => (string) $list['name'],
                'description' => (string) $list['description'],
                'items_count' => (int) $list['items'],
            ];
        }

        return $lists;
    }

    /**
     * @inheritdoc
     */
    public function create(int $customerId, string $name, string $description = ''): int
    {
        $this->requireEnabled();

        return $this->lists->save($customerId, 0, $name, $description);
    }

    /**
     * @inheritdoc
     */
    public function addSku(int $customerId, int $listId, string $sku, float $qty): bool
    {
        $this->requireEnabled();
        $this->skus->add($customerId, $listId, $sku, $qty);

        return true;
    }

    /**
     * Require enabled.
     *
     * @return void
     * @throws ListException
     */
    private function requireEnabled(): void
    {
        if (!$this->config->isListEnabled()) {
            throw new ListException(__('Requisition lists are switched off.'));
        }
    }
}
