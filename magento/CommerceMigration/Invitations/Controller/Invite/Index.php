<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Controller\Invite;

use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The invitations of the customer.
 */
class Index implements HttpGetActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /** @var \Magento\Framework\Controller\ResultFactory */
    private ResultFactory $results;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ResultFactory $results
     */
    public function __construct(
        Session $session,
        ResultFactory $results
    ) {
        $this->session = $session;
        $this->results = $results;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        if (!$this->session->isLoggedIn()) {
            return $this->results->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account/login');
        }

        return $this->results->create(ResultFactory::TYPE_PAGE);
    }
}
