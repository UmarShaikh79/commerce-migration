<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\ViewModel;

use CommerceMigration\Returns\Data\Attribute;
use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Model\Status;
use CommerceMigration\Returns\Service\Access;
use CommerceMigration\Returns\Service\HandlingService;
use CommerceMigration\Returns\Service\ItemValues;
use CommerceMigration\Returns\Service\ReturnAddress;
use CommerceMigration\Returns\Service\ReturnableItems;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Sales\Api\Data\OrderInterface;

/**
 * What the return pages of the storefront show.
 */
class Pages implements ArgumentInterface
{
    /** @var Access */
    private Access $access;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var Config */
    private Config $config;

    /** @var Returns */
    private Returns $returns;

    /** @var ReturnableItems */
    private ReturnableItems $returnable;

    /** @var ItemValues */
    private ItemValues $values;

    /** @var HandlingService */
    private HandlingService $handling;

    /** @var ReturnAddress */
    private ReturnAddress $address;

    /** @var Status */
    private Status $status;

    /**
     * Constructor.
     *
     * @param Access $access
     * @param RequestInterface $request
     * @param Config $config
     * @param Returns $returns
     * @param ReturnableItems $returnable
     * @param ItemValues $values
     * @param HandlingService $handling
     * @param ReturnAddress $address
     * @param Status $status
     */
    public function __construct(
        Access $access,
        RequestInterface $request,
        Config $config,
        Returns $returns,
        ReturnableItems $returnable,
        ItemValues $values,
        HandlingService $handling,
        ReturnAddress $address,
        Status $status
    ) {
        $this->access = $access;
        $this->request = $request;
        $this->config = $config;
        $this->returns = $returns;
        $this->returnable = $returnable;
        $this->values = $values;
        $this->handling = $handling;
        $this->address = $address;
        $this->status = $status;
    }

    /**
     * The visitor's returns.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturns(): array
    {
        return $this->access->listed();
    }

    /**
     * The return in the address.
     *
     * @return Rma|null
     */
    public function getReturn(): ?Rma
    {
        return $this->access->rma((int) $this->request->getParam('id'));
    }

    /**
     * The order in the address.
     *
     * @return OrderInterface|null
     */
    public function getOrder(): ?OrderInterface
    {
        return $this->access->order((int) $this->request->getParam('order_id'));
    }

    /**
     * What can be returned of the order in the address.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturnable(): array
    {
        $order = $this->getOrder();
        if ($order === null) {
            return [];
        }

        if (!$this->config->isEnabled((int) $order->getStoreId())) {
            return [];
        }

        return $this->returnable->of($order);
    }

    /**
     * The fields to fill in per line.
     *
     * @return array<string, Attribute>
     */
    public function getFields(): array
    {
        return $this->values->fields();
    }

    /**
     * The lines of a return.
     *
     * @param Rma $rma
     * @return RmaItem[]
     */
    public function getItems(Rma $rma): array
    {
        return $this->returns->items($rma->id);
    }

    /**
     * What was filled in for a line.
     *
     * @param RmaItem $item
     * @return array<string, array{label: string, text: string, file: bool}>
     */
    public function getValues(RmaItem $item): array
    {
        return $this->values->shown($item->id);
    }

    /**
     * The history the customer may see.
     *
     * @param Rma $rma
     * @return array<int, array<string, mixed>>
     */
    public function getComments(Rma $rma): array
    {
        return $this->returns->comments($rma->id, true);
    }

    /**
     * The parcels of a return.
     *
     * @param Rma $rma
     * @return Track[]
     */
    public function getTracks(Rma $rma): array
    {
        return $this->returns->tracks($rma->id);
    }

    /**
     * The carriers a parcel can be sent with, when a number may be added.
     *
     * @param Rma $rma
     * @return array<string, string>
     */
    public function getCarriers(Rma $rma): array
    {
        return $this->handling->acceptsTracking($rma) ? $this->config->carriers($rma->storeId) : [];
    }

    /**
     * Where to send the goods; shown once something is authorised.
     *
     * @param Rma $rma
     * @return string[]
     */
    public function getReturnAddress(Rma $rma): array
    {
        $waiting = [Status::AUTHORIZED, Status::PARTIALLY_AUTHORIZED];

        return in_array($rma->status, $waiting, true) ? $this->address->lines($rma->storeId) : [];
    }

    /**
     * Whether the customer can still write.
     *
     * @param Rma $rma
     * @return bool
     */
    public function isOpen(Rma $rma): bool
    {
        return $this->status->isOpen($rma->status);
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
}
