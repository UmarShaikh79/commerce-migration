<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model;

use CommerceMigration\Returns\Api\Data\ReturnCommentInterface;
use CommerceMigration\Returns\Api\Data\ReturnInterface;
use CommerceMigration\Returns\Api\Data\ReturnTrackInterface;
use CommerceMigration\Returns\Api\ReturnManagementInterface;
use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Mapper\ApiMapper;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use CommerceMigration\Returns\Service\HandlingService;
use CommerceMigration\Returns\Service\RequestService;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * The returns API.
 */
class ReturnManagement implements ReturnManagementInterface
{
    /** @var Returns */
    private Returns $returns;

    /** @var ApiMapper */
    private ApiMapper $mapper;

    /** @var RequestService */
    private RequestService $requests;

    /** @var HandlingService */
    private HandlingService $handling;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /**
     * Constructor.
     *
     * @param Returns $returns
     * @param ApiMapper $mapper
     * @param RequestService $requests
     * @param HandlingService $handling
     * @param OrderRepositoryInterface $orders
     */
    public function __construct(
        Returns $returns,
        ApiMapper $mapper,
        RequestService $requests,
        HandlingService $handling,
        OrderRepositoryInterface $orders
    ) {
        $this->returns = $returns;
        $this->mapper = $mapper;
        $this->requests = $requests;
        $this->handling = $handling;
        $this->orders = $orders;
    }

    /**
     * @inheritDoc
     */
    public function get(int $id)
    {
        return $this->mapper->rma($this->find($id));
    }

    /**
     * @inheritDoc
     */
    public function search(SearchCriteriaInterface $searchCriteria)
    {
        return $this->mapper->results($searchCriteria, $this->returns->search($searchCriteria));
    }

    /**
     * @inheritDoc
     */
    public function save(ReturnInterface $rmaDataObject, int $id = 0)
    {
        $id = $id ?: (int) $rmaDataObject->getEntityId();
        if ($id !== 0) {
            $lines = [];
            foreach ((array) $rmaDataObject->getItems() as $item) {
                $lines[(int) $item->getEntityId()] = [
                    'status' => $item->getStatus(),
                    'qty_authorized' => $item->getQtyAuthorized(),
                    'qty_returned' => $item->getQtyReturned(),
                    'qty_approved' => $item->getQtyApproved(),
                ];
            }

            return $this->mapper->rma($this->handling->update($id, $lines));
        }

        $lines = [];
        foreach ((array) $rmaDataObject->getItems() as $item) {
            $lines[(int) $item->getOrderItemId()] = [
                'qty' => $item->getQtyRequested(),
                'reason' => $item->getReason(),
                'condition' => $item->getCondition(),
                'resolution' => $item->getResolution(),
            ];
        }

        $rma = $this->requests->create(
            $this->orders->get((int) $rmaDataObject->getOrderId()),
            $lines,
            '',
            (string) $rmaDataObject->getCustomerCustomEmail(),
            true
        );

        return $this->mapper->rma($rma);
    }

    /**
     * @inheritDoc
     */
    public function delete(int $id)
    {
        $this->returns->delete($this->find($id)->id);

        return true;
    }

    /**
     * @inheritDoc
     */
    public function addComment(int $id, ReturnCommentInterface $data)
    {
        $this->handling->comment(
            $id,
            (string) $data->getComment(),
            (bool) $data->getVisibleOnFront(),
            (bool) $data->getCustomerNotified()
        );

        return true;
    }

    /**
     * @inheritDoc
     */
    public function comments(int $id): array
    {
        $rows = $this->returns->comments($this->find($id)->id, false);

        return array_map([$this->mapper, 'comment'], $rows);
    }

    /**
     * @inheritDoc
     */
    public function tracks(int $id): array
    {
        return array_map([$this->mapper, 'track'], $this->returns->tracks($this->find($id)->id));
    }

    /**
     * @inheritDoc
     */
    public function addTrack(int $id, ReturnTrackInterface $track)
    {
        $this->handling->addTrack(
            $this->find($id),
            (string) $track->getCarrierCode(),
            (string) $track->getTrackNumber(),
            true
        );

        return true;
    }

    /**
     * @inheritDoc
     */
    public function removeTrack(int $id, int $trackId)
    {
        $this->returns->deleteTrack($this->find($id)->id, $trackId, true);

        return true;
    }

    /**
     * The return, which has to exist.
     *
     * @param int $id
     * @return Rma
     * @throws NoSuchEntityException
     */
    private function find(int $id): Rma
    {
        $rma = $this->returns->find($id);
        if ($rma === null) {
            throw new NoSuchEntityException(__('The return does not exist.'));
        }

        return $rma;
    }
}
