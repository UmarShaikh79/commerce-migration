<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Plugin;

use CommerceMigration\CustomerSegments\Service\MembershipService;
use Magento\Framework\View\LayoutInterface;
use Magento\PageCache\Model\DepersonalizeChecker;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A page that is cached forgets who is looking; the segments must survive, as the page is cached per segment.
 */
class KeepSegments
{
    /** @var DepersonalizeChecker */
    private DepersonalizeChecker $checker;

    /** @var MembershipService */
    private MembershipService $membership;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var int[] */
    private array $ids = [];

    /**
     * Constructor.
     *
     * @param DepersonalizeChecker $checker
     * @param MembershipService $membership
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        DepersonalizeChecker $checker,
        MembershipService $membership,
        StoreManagerInterface $storeManager
    ) {
        $this->checker = $checker;
        $this->membership = $membership;
        $this->storeManager = $storeManager;
    }

    /**
     * Note them while the visitor is still known.
     *
     * @param LayoutInterface $subject
     * @return void
     */
    public function beforeGenerateXml(LayoutInterface $subject)
    {
        if ($this->checker->checkIfDepersonalize($subject)) {
            $this->ids = $this->membership->current();
        }
    }

    /**
     * Put them back once the session has been emptied.
     *
     * @param LayoutInterface $subject
     * @return void
     */
    public function afterGenerateElements(LayoutInterface $subject)
    {
        if ($this->checker->checkIfDepersonalize($subject)) {
            $this->membership->remember((int) $this->storeManager->getStore()->getWebsiteId(), $this->ids);
        }
    }
}
