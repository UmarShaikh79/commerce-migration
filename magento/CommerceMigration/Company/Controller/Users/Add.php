<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Users;

use CommerceMigration\Company\Controller\AbstractAccountAction;
use CommerceMigration\Company\Mapper\UserInputMapper;
use CommerceMigration\Company\Service\UserService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Creates or invites a user.
 */
class Add extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var UserService */
    private UserService $users;

    /** @var UserInputMapper */
    private UserInputMapper $mapper;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     * @param UserService $users
     * @param UserInputMapper $mapper
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger,
        UserService $users,
        UserInputMapper $mapper,
        StoreManagerInterface $storeManager
    ) {
        parent::__construct($context, $customerSession, $logger);
        $this->users = $users;
        $this->mapper = $mapper;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $input = $this->mapper->map((array) $this->getRequest()->getParams());
            $websiteId = (int) $this->storeManager->getStore()->getWebsiteId();

            return $this->users->add($this->customerId(), $input, $websiteId);
        }, 'company/users/index');
    }
}
