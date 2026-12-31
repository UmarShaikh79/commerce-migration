<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Data;

/**
 * Who is being matched: a customer, or a visitor known by their session.
 */
class Subject
{
    /** @var int */
    private int $customerId;

    /** @var int */
    private int $websiteId;

    /** @var array */
    private array $storeIds;

    /** @var int */
    private int $visitorId;

    /** @var int */
    private int $quoteId;

    /**
     * Constructor.
     *
     * @param int $customerId
     * @param int $websiteId
     * @param int[] $storeIds
     * @param int $visitorId
     * @param int $quoteId
     */
    public function __construct(int $customerId, int $websiteId, array $storeIds, int $visitorId = 0, int $quoteId = 0)
    {
        $this->customerId = $customerId;
        $this->websiteId = $websiteId;
        $this->storeIds = $storeIds ?: [0];
        $this->visitorId = $visitorId;
        $this->quoteId = $quoteId;
    }

    /**
     * Customer id, 0 for a visitor.
     *
     * @return int
     */
    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    /**
     * Website being matched.
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return $this->websiteId;
    }

    /**
     * Store views of the website.
     *
     * @return int[]
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }

    /**
     * Visitor id of a guest.
     *
     * @return int
     */
    public function getVisitorId(): int
    {
        return $this->visitorId;
    }

    /**
     * Cart of a guest.
     *
     * @return int
     */
    public function getQuoteId(): int
    {
        return $this->quoteId;
    }
}
