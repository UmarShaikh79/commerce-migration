<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Block\Adminhtml;

use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Attributes;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;
use CommerceMigration\Returns\Service\ItemValues;
use CommerceMigration\Returns\Service\ReturnAddress;
use CommerceMigration\Returns\Service\ReturnableItems;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * What the admin's return pages show.
 */
class Screen extends Template
{
    /** @var Returns */
    private Returns $returns;

    /** @var Attributes */
    private Attributes $attributes;

    /** @var ItemValues */
    private ItemValues $values;

    /** @var ReturnableItems */
    private ReturnableItems $returnable;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /** @var SearchCriteriaBuilder */
    private SearchCriteriaBuilder $criteria;

    /** @var Config */
    private Config $config;

    /** @var ReturnAddress */
    private ReturnAddress $address;

    /** @var Status */
    private Status $status;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Returns $returns
     * @param Attributes $attributes
     * @param ItemValues $values
     * @param ReturnableItems $returnable
     * @param OrderRepositoryInterface $orders
     * @param SearchCriteriaBuilder $criteria
     * @param Config $config
     * @param ReturnAddress $address
     * @param Status $status
     */
    public function __construct(
        Context $context,
        Returns $returns,
        Attributes $attributes,
        ItemValues $values,
        ReturnableItems $returnable,
        OrderRepositoryInterface $orders,
        SearchCriteriaBuilder $criteria,
        Config $config,
        ReturnAddress $address,
        Status $status
    ) {
        parent::__construct($context);
        $this->returns = $returns;
        $this->attributes = $attributes;
        $this->values = $values;
        $this->returnable = $returnable;
        $this->orders = $orders;
        $this->criteria = $criteria;
        $this->config = $config;
        $this->address = $address;
        $this->status = $status;
    }

    /**
     * The returns, narrowed by what was searched for.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturns(): array
    {
        $where = [];
        foreach (['status', 'increment_id', 'order_increment_id', 'order_id'] as $column) {
            $value = (string) $this->getRequest()->getParam($column);
            if ($value !== '') {
                $where[$column] = $value;
            }
        }

        return $this->returns->listed($where);
    }

    /**
     * Every status a return can have.
     *
     * @return string[]
     */
    public function getStatuses(): array
    {
        return Status::ALL;
    }

    /**
     * The return in the address.
     *
     * @return Rma|null
     */
    public function getRma(): ?Rma
    {
        return $this->returns->find((int) $this->getRequest()->getParam('id'));
    }

    /**
     * The lines of a return.
     *
     * @param Rma $rma
     * @return \CommerceMigration\Returns\Data\RmaItem[]
     */
    public function getItems(Rma $rma): array
    {
        return $this->returns->items($rma->id);
    }

    /**
     * What was filled in for a line.
     *
     * @param int $itemId
     * @return array<string, array{label: string, text: string, file: bool}>
     */
    public function getValues(int $itemId): array
    {
        return $this->values->shown($itemId);
    }

    /**
     * The whole history.
     *
     * @param Rma $rma
     * @return array<int, array<string, mixed>>
     */
    public function getComments(Rma $rma): array
    {
        return $this->returns->comments($rma->id, false);
    }

    /**
     * The parcels.
     *
     * @param Rma $rma
     * @return \CommerceMigration\Returns\Data\Track[]
     */
    public function getTracks(Rma $rma): array
    {
        return $this->returns->tracks($rma->id);
    }

    /**
     * Carriers the store can choose from.
     *
     * @param Rma $rma
     * @return array<string, string>
     */
    public function getCarriers(Rma $rma): array
    {
        return $this->config->carriers($rma->storeId) + ['custom' => (string) __('Other')];
    }

    /**
     * Where the goods are to be sent.
     *
     * @param Rma $rma
     * @return string[]
     */
    public function getReturnAddress(Rma $rma): array
    {
        return $this->address->lines($rma->storeId);
    }

    /**
     * The order a new return is for, chosen by id or by number.
     *
     * @return OrderInterface|null
     */
    public function getOrder(): ?OrderInterface
    {
        $orderId = (int) $this->getRequest()->getParam('order_id');
        if ($orderId !== 0) {
            try {
                return $this->orders->get($orderId);
            } catch (NoSuchEntityException $exception) {
                return null;
            }
        }

        $number = trim((string) $this->getRequest()->getParam('order_number'));
        if ($number === '') {
            return null;
        }

        $found = $this->orders->getList($this->criteria->addFilter('increment_id', $number)->create())->getItems();

        return $found ? reset($found) : null;
    }

    /**
     * What of an order can be returned.
     *
     * @param OrderInterface $order
     * @return array<int, array<string, mixed>>
     */
    public function getReturnable(OrderInterface $order): array
    {
        return $this->returnable->of($order);
    }

    /**
     * The fields to fill in per line.
     *
     * @return array<string, \CommerceMigration\Returns\Data\Attribute>
     */
    public function getFields(): array
    {
        return $this->values->fields();
    }

    /**
     * All fields, hidden ones too.
     *
     * @return array<string, \CommerceMigration\Returns\Data\Attribute>
     */
    public function getAllFields(): array
    {
        return $this->attributes->all();
    }

    /**
     * What a status is called.
     *
     * @param string $status
     * @return string
     */
    public function getStatusLabel(string $status): string
    {
        return $this->status->label($status);
    }

    /**
     * Whether the return can still be changed.
     *
     * @param Rma $rma
     * @return bool
     */
    public function isOpen(Rma $rma): bool
    {
        return $this->status->isOpen($rma->status);
    }
}
