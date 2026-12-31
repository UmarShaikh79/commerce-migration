<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Service;

use CommerceMigration\CustomerSegments\Model\ResourceModel\Segment as SegmentResource;
use CommerceMigration\CustomerSegments\Model\SegmentFactory;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Works out the members of segments again, for one segment or all of them.
 */
class RefreshService
{
    /** @var SegmentFactory */
    private SegmentFactory $segmentFactory;

    /** @var SegmentResource */
    private SegmentResource $resource;

    /** @var MembershipService */
    private MembershipService $membership;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param SegmentFactory $segmentFactory
     * @param SegmentResource $resource
     * @param MembershipService $membership
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        SegmentFactory $segmentFactory,
        SegmentResource $resource,
        MembershipService $membership,
        StoreManagerInterface $storeManager,
        LoggerInterface $logger
    ) {
        $this->segmentFactory = $segmentFactory;
        $this->resource = $resource;
        $this->membership = $membership;
        $this->storeManager = $storeManager;
        $this->logger = $logger;
    }

    /**
     * One segment.
     *
     * @param int $segmentId
     * @return int Number of customers in it.
     */
    public function refresh(int $segmentId): int
    {
        $segment = $this->segmentFactory->create();
        $this->resource->load($segment, $segmentId);
        if (!$segment->getId()) {
            return 0;
        }

        $websites = array_intersect(
            array_map('intval', (array) $segment->getData('website_ids')),
            array_keys($this->storeManager->getWebsites())
        );

        return $this->membership->refresh($segment->getData(), array_values($websites));
    }

    /**
     * Every segment. One that fails does not stop the others.
     *
     * @return int Number of segments done.
     */
    public function refreshAll(): int
    {
        $done = 0;
        foreach ($this->resource->all() as $segment) {
            try {
                $this->refresh((int) $segment['segment_id']);
                $done++;
            } catch (\Exception $exception) {
                $this->logger->error(
                    'Segment ' . $segment['segment_id'] . ' not refreshed.',
                    ['exception' => $exception]
                );
            }
        }

        return $done;
    }
}
