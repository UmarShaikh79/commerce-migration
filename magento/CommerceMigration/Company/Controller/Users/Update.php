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
use Psr\Log\LoggerInterface;

/**
 * Changes a user.
 */
class Update extends AbstractAccountAction implements HttpPostActionInterface
{
    /** @var UserService */
    private UserService $users;

    /** @var UserInputMapper */
    private UserInputMapper $mapper;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param LoggerInterface $logger
     * @param UserService $users
     * @param UserInputMapper $mapper
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        LoggerInterface $logger,
        UserService $users,
        UserInputMapper $mapper
    ) {
        parent::__construct($context, $customerSession, $logger);
        $this->users = $users;
        $this->mapper = $mapper;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $post = (array) $this->getRequest()->getParams();
            // An unticked box is not posted.
            $post['active'] = empty($post['active']) ? '0' : '1';
            $userId = (int) ($post['user_id'] ?? 0);
            $this->users->update($this->customerId(), $userId, $this->mapper->map($post));

            return (string) __('The user was saved.');
        }, 'company/users/index');
    }
}
