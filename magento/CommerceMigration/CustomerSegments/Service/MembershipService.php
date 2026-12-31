<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Service;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Membership;
use Magento\Customer\Model\Config\Share;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\Visitor;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Records who is in which segment, and tells the store who the current visitor is.
 */
class MembershipService
{
    private const SESSION_KEY = 'commerce_segment_ids';

    /** @var Membership */
    private Membership $membership;

    /** @var SegmentMatcher */
    private SegmentMatcher $matcher;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Session */
    private Session $session;

    /** @var Visitor */
    private Visitor $visitor;

    /** @var Share */
    private Share $share;

    /**
     * Constructor.
     *
     * @param Membership $membership
     * @param SegmentMatcher $matcher
     * @param StoreManagerInterface $storeManager
     * @param Session $session
     * @param Visitor $visitor
     * @param Share $share
     */
    public function __construct(
        Membership $membership,
        SegmentMatcher $matcher,
        StoreManagerInterface $storeManager,
        Session $session,
        Visitor $visitor,
        Share $share
    ) {
        $this->membership = $membership;
        $this->matcher = $matcher;
        $this->storeManager = $storeManager;
        $this->session = $session;
        $this->visitor = $visitor;
        $this->share = $share;
    }

    /**
     * Segments of the person looking at the store.
     *
     * @return int[]
     */
    public function current(): array
    {
        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();

        return $this->idsFor((int) $this->session->getCustomerId(), $websiteId);
    }

    /**
     * Keep a list of segments in the session, for a request that no longer knows who is looking.
     *
     * @param int $websiteId
     * @param int[] $ids
     * @return void
     */
    public function remember(int $websiteId, array $ids): void
    {
        $known = (array) $this->session->getData(self::SESSION_KEY);
        $known[$websiteId] = array_values(array_unique($ids));
        $this->session->setData(self::SESSION_KEY, $known);
    }

    /**
     * Segments of a customer, or of the current visitor for customer 0.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return int[]
     */
    public function idsFor(int $customerId, int $websiteId): array
    {
        if ($customerId) {
            return $this->membership->of($customerId, $websiteId);
        }

        $known = (array) $this->session->getData(self::SESSION_KEY);
        if (isset($known[$websiteId])) {
            return array_values($known[$websiteId]);
        }

        $open = [];
        foreach ($this->membership->active($websiteId) as $segment) {
            if ($this->matcher->isOpen($segment)) {
                $open[] = (int) $segment['segment_id'];
            }
        }

        return $open;
    }

    /**
     * Something happened that segments may listen to.
     *
     * @param string $event
     * @param int $customerId 0 for the current visitor.
     * @return void
     */
    public function onEvent(string $event, int $customerId): void
    {
        $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();
        $segments = $this->membership->active($websiteId, $event);
        if ($segments) {
            $this->apply($segments, $customerId, $websiteId);
        }
    }

    /**
     * The customer's own record changed: every website they can use is looked at.
     *
     * @param string $event
     * @param int $customerId
     * @return void
     */
    public function onCustomerEvent(string $event, int $customerId): void
    {
        foreach ($this->websitesOf($customerId) as $websiteId) {
            $segments = $this->membership->active($websiteId, $event);
            if ($segments) {
                $this->apply($segments, $customerId, $websiteId);
            }
        }
    }

    /**
     * Match everyone against one segment again.
     *
     * @param array $segment Row of the segment table.
     * @param int[] $websiteIds
     * @return int Number of customers found.
     */
    public function refresh(array $segment, array $websiteIds): int
    {
        $segmentId = (int) $segment['segment_id'];
        if (!(int) $segment['is_active']) {
            $this->membership->clear($segmentId);

            return 0;
        }

        if ((int) $segment['apply_to'] === 2) {
            $this->membership->clear($segmentId);

            return 0;
        }

        // Members stay in place while the others are looked at, so nobody drops out for the length of a run.
        $this->membership->keepWebsites($segmentId, array_map('intval', $websiteIds));

        foreach ($websiteIds as $websiteId) {
            $afterId = 0;
            $scope = $this->share->isWebsiteScope() ? (int) $websiteId : null;
            while ($ids = $this->membership->customerIds($scope, $afterId)) {
                foreach ($ids as $customerId) {
                    $this->record($segment, $this->subject($customerId, (int) $websiteId));
                }

                $afterId = end($ids);
            }
        }

        return $this->membership->count($segmentId);
    }

    /**
     * Record the answer of each segment.
     *
     * @param array $segments
     * @param int $customerId
     * @param int $websiteId
     * @return void
     */
    private function apply(array $segments, int $customerId, int $websiteId): void
    {
        $subject = $this->subject($customerId, $websiteId);
        if ($customerId) {
            foreach ($segments as $segment) {
                $this->record($segment, $subject);
            }

            return;
        }

        $ids = $this->idsFor(0, $websiteId);
        foreach ($segments as $segment) {
            if ((int) $segment['apply_to'] === 1) {
                continue;
            }

            $id = (int) $segment['segment_id'];
            $ids = array_diff($ids, [$id]);
            if ($this->matcher->fits($segment, $subject)) {
                $ids[] = $id;
            }
        }

        $this->remember($websiteId, $ids);
    }

    /**
     * Put a customer in or out of a segment, as the conditions say.
     *
     * @param array $segment
     * @param Subject $subject
     * @return void
     */
    private function record(array $segment, Subject $subject): void
    {
        $id = (int) $segment['segment_id'];
        if ($this->matcher->fits($segment, $subject)) {
            $this->membership->add($id, $subject->getCustomerId(), $subject->getWebsiteId());

            return;
        }

        $this->membership->remove($id, $subject->getCustomerId(), $subject->getWebsiteId());
    }

    /**
     * Describe who is matched.
     *
     * @param int $customerId
     * @param int $websiteId
     * @return Subject
     */
    private function subject(int $customerId, int $websiteId): Subject
    {
        $storeIds = array_map('intval', $this->storeManager->getWebsite($websiteId)->getStoreIds());
        if ($customerId) {
            return new Subject($customerId, $websiteId, array_values($storeIds));
        }

        return new Subject(
            0,
            $websiteId,
            array_values($storeIds),
            (int) $this->visitor->getId(),
            (int) $this->visitor->getQuoteId()
        );
    }

    /**
     * Websites whose segments a customer can be in.
     *
     * @param int $customerId
     * @return int[]
     */
    private function websitesOf(int $customerId): array
    {
        if ($this->share->isWebsiteScope()) {
            $websiteId = $this->membership->websiteOf($customerId);

            return $websiteId ? [$websiteId] : [];
        }

        return array_keys($this->storeManager->getWebsites());
    }
}
