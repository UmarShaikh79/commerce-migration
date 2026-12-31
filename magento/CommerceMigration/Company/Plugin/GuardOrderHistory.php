<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Service\OrderVisibility;
use Magento\Customer\Model\Session;
use Magento\Framework\Controller\ResultFactory;
use Magento\Sales\Controller\Order\History;

/**
 * No order list without the right to view orders.
 */
class GuardOrderHistory
{
    /** @var OrderVisibility */
    private OrderVisibility $visibility;

    /** @var Session */
    private Session $session;

    /** @var ResultFactory */
    private ResultFactory $results;

    /**
     * Constructor.
     *
     * @param OrderVisibility $visibility
     * @param Session $session
     * @param ResultFactory $results
     */
    public function __construct(
        OrderVisibility $visibility,
        Session $session,
        ResultFactory $results
    ) {
        $this->visibility = $visibility;
        $this->session = $session;
        $this->results = $results;
    }

    /**
     * Runs after execute().
     *
     * @param History $subject
     * @param mixed $result
     * @return mixed
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterExecute(History $subject, $result)
    {
        if ($this->visibility->canViewOwn((int) $this->session->getCustomerId())) {
            return $result;
        }

        return $this->results->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account');
    }
}
