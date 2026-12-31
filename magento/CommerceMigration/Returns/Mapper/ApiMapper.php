<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Mapper;

use CommerceMigration\Returns\Api\Data\ReturnCommentInterface;
use CommerceMigration\Returns\Api\Data\ReturnCommentInterfaceFactory;
use CommerceMigration\Returns\Api\Data\ReturnInterface;
use CommerceMigration\Returns\Api\Data\ReturnInterfaceFactory;
use CommerceMigration\Returns\Api\Data\ReturnItemInterface;
use CommerceMigration\Returns\Api\Data\ReturnItemInterfaceFactory;
use CommerceMigration\Returns\Api\Data\ReturnSearchResultsInterface;
use CommerceMigration\Returns\Api\Data\ReturnSearchResultsInterfaceFactory;
use CommerceMigration\Returns\Api\Data\ReturnTrackInterface;
use CommerceMigration\Returns\Api\Data\ReturnTrackInterfaceFactory;
use CommerceMigration\Returns\Data\Rma;
use CommerceMigration\Returns\Data\RmaItem;
use CommerceMigration\Returns\Data\Track;
use CommerceMigration\Returns\Model\ResourceModel\Attributes;
use CommerceMigration\Returns\Model\ResourceModel\Returns;
use Magento\Framework\Api\SearchCriteriaInterface;

/**
 * Turns stored returns into what the API shows.
 */
class ApiMapper
{
    /** @var ReturnInterfaceFactory */
    private ReturnInterfaceFactory $returnFactory;

    /** @var ReturnItemInterfaceFactory */
    private ReturnItemInterfaceFactory $itemFactory;

    /** @var ReturnCommentInterfaceFactory */
    private ReturnCommentInterfaceFactory $commentFactory;

    /** @var ReturnTrackInterfaceFactory */
    private ReturnTrackInterfaceFactory $trackFactory;

    /** @var ReturnSearchResultsInterfaceFactory */
    private ReturnSearchResultsInterfaceFactory $resultsFactory;

    /** @var Returns */
    private Returns $returns;

    /** @var Attributes */
    private Attributes $attributes;

    /**
     * Constructor.
     *
     * @param ReturnInterfaceFactory $returnFactory
     * @param ReturnItemInterfaceFactory $itemFactory
     * @param ReturnCommentInterfaceFactory $commentFactory
     * @param ReturnTrackInterfaceFactory $trackFactory
     * @param ReturnSearchResultsInterfaceFactory $resultsFactory
     * @param Returns $returns
     * @param Attributes $attributes
     */
    public function __construct(
        ReturnInterfaceFactory $returnFactory,
        ReturnItemInterfaceFactory $itemFactory,
        ReturnCommentInterfaceFactory $commentFactory,
        ReturnTrackInterfaceFactory $trackFactory,
        ReturnSearchResultsInterfaceFactory $resultsFactory,
        Returns $returns,
        Attributes $attributes
    ) {
        $this->returnFactory = $returnFactory;
        $this->itemFactory = $itemFactory;
        $this->commentFactory = $commentFactory;
        $this->trackFactory = $trackFactory;
        $this->resultsFactory = $resultsFactory;
        $this->returns = $returns;
        $this->attributes = $attributes;
    }

    /**
     * A return with its lines, history and parcels.
     *
     * @param Rma $rma
     * @return ReturnInterface
     */
    public function rma(Rma $rma): ReturnInterface
    {
        return $this->returnFactory->create()
            ->setEntityId($rma->id)
            ->setIncrementId($rma->incrementId)
            ->setOrderId($rma->orderId)
            ->setOrderIncrementId($rma->orderIncrementId)
            ->setStoreId($rma->storeId)
            ->setCustomerId($rma->customerId)
            ->setDateRequested($rma->dateRequested)
            ->setCustomerCustomEmail($rma->customEmail)
            ->setStatus($rma->status)
            ->setItems(array_map([$this, 'item'], $this->returns->items($rma->id)))
            ->setComments(array_map([$this, 'comment'], $this->returns->comments($rma->id, false)))
            ->setTracks(array_map([$this, 'track'], $this->returns->tracks($rma->id)));
    }

    /**
     * A line.
     *
     * @param RmaItem $line
     * @return ReturnItemInterface
     */
    public function item(RmaItem $line): ReturnItemInterface
    {
        $values = $this->attributes->values($line->id);

        $shown = $this->itemFactory->create()
            ->setEntityId($line->id)
            ->setRmaEntityId($line->rmaId)
            ->setOrderItemId($line->orderItemId)
            ->setQtyRequested($line->qtyRequested)
            ->setReason((string) ($values['reason'] ?? ''))
            ->setCondition((string) ($values['condition'] ?? ''))
            ->setResolution((string) ($values['resolution'] ?? ''))
            ->setStatus($line->status);
        // Quantities of stages not reached yet stay empty, so a line can be sent back as it was read.
        if ($line->qtyAuthorized !== null) {
            $shown->setQtyAuthorized($line->qtyAuthorized);
        }

        if ($line->qtyReturned !== null) {
            $shown->setQtyReturned($line->qtyReturned);
        }

        if ($line->qtyApproved !== null) {
            $shown->setQtyApproved($line->qtyApproved);
        }

        return $shown;
    }

    /**
     * A history entry.
     *
     * @param array<string,mixed> $row
     * @return ReturnCommentInterface
     */
    public function comment(array $row): ReturnCommentInterface
    {
        return $this->commentFactory->create()
            ->setEntityId((int) $row['entity_id'])
            ->setRmaEntityId((int) $row['rma_entity_id'])
            ->setComment((string) $row['comment'])
            ->setCreatedAt((string) $row['created_at'])
            ->setStatus((string) $row['status'])
            ->setAdmin((bool) $row['is_admin'])
            ->setCustomerNotified((bool) $row['is_customer_notified'])
            ->setVisibleOnFront((bool) $row['is_visible_on_front']);
    }

    /**
     * A parcel.
     *
     * @param Track $track
     * @return ReturnTrackInterface
     */
    public function track(Track $track): ReturnTrackInterface
    {
        return $this->trackFactory->create()
            ->setEntityId($track->id)
            ->setRmaEntityId($track->rmaId)
            ->setTrackNumber($track->number)
            ->setCarrierTitle($track->carrierTitle)
            ->setCarrierCode($track->carrierCode);
    }

    /**
     * A page of returns.
     *
     * @param SearchCriteriaInterface $criteria
     * @param array{rmas:Rma[],total:int} $found
     * @return ReturnSearchResultsInterface
     */
    public function results(SearchCriteriaInterface $criteria, array $found): ReturnSearchResultsInterface
    {
        $results = $this->resultsFactory->create();
        $results->setSearchCriteria($criteria);
        $results->setItems(array_map([$this, 'rma'], $found['rmas']));
        $results->setTotalCount($found['total']);

        return $results;
    }
}
