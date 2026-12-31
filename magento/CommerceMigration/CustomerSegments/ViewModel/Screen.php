<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\ViewModel;

use CommerceMigration\CustomerSegments\Model\ResourceModel\AttributeFlags;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Membership;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Segment as SegmentResource;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * What the admin screens show.
 */
class Screen implements ArgumentInterface
{
    public const PAGE_SIZE = 50;

    /** @var SegmentResource */
    private SegmentResource $segments;

    /** @var Membership */
    private Membership $membership;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var AttributeFlags */
    private AttributeFlags $flags;

    /**
     * Constructor.
     *
     * @param SegmentResource $segments
     * @param Membership $membership
     * @param RequestInterface $request
     * @param StoreManagerInterface $storeManager
     * @param AttributeFlags $flags
     */
    public function __construct(
        SegmentResource $segments,
        Membership $membership,
        RequestInterface $request,
        StoreManagerInterface $storeManager,
        AttributeFlags $flags
    ) {
        $this->segments = $segments;
        $this->membership = $membership;
        $this->request = $request;
        $this->storeManager = $storeManager;
        $this->flags = $flags;
    }

    /**
     * Attributes segments can be told to use.
     *
     * @return array
     */
    public function getAttributes(): array
    {
        return $this->flags->all();
    }

    /**
     * Every segment with its number of customers.
     *
     * @return array
     */
    public function getSegments(): array
    {
        return $this->segments->all();
    }

    /**
     * The segment being looked at.
     *
     * @return int
     */
    public function getSegmentId(): int
    {
        return (int) $this->request->getParam('id');
    }

    /**
     * Page of the customer list.
     *
     * @return int
     */
    public function getPage(): int
    {
        return max(1, (int) $this->request->getParam('page'));
    }

    /**
     * Rows of the customer list.
     *
     * @return int
     */
    public function getRowCount(): int
    {
        return $this->membership->count($this->getSegmentId());
    }

    /**
     * Customers on this page.
     *
     * @return array
     */
    public function getCustomers(): array
    {
        return $this->membership->customers(
            $this->getSegmentId(),
            self::PAGE_SIZE,
            ($this->getPage() - 1) * self::PAGE_SIZE
        );
    }

    /**
     * Name of a website.
     *
     * @param int $websiteId
     * @return string
     */
    public function getWebsiteName(int $websiteId): string
    {
        $websites = $this->storeManager->getWebsites();

        return isset($websites[$websiteId]) ? (string) $websites[$websiteId]->getName() : (string) $websiteId;
    }

    /**
     * Label of who a segment applies to.
     *
     * @param int $appliesTo
     * @return \Magento\Framework\Phrase
     */
    public function getAppliesToLabel(int $appliesTo)
    {
        $labels = [__('Visitors and Registered Customers'), __('Registered Customers'), __('Visitors')];

        return $labels[$appliesTo] ?? $labels[0];
    }
}
