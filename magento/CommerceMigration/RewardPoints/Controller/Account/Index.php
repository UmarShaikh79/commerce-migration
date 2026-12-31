<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Controller\Account;

use CommerceMigration\RewardPoints\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NotFoundException;

/**
 * The customer's reward points and its history.
 */
class Index extends Action implements HttpGetActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\RewardPoints\Model\Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     */
    public function __construct(Context $context, Session $customerSession, Config $config)
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function dispatch(RequestInterface $request)
    {
        if (!$this->customerSession->authenticate()) {
            $this->_actionFlag->set('', self::FLAG_NO_DISPATCH, true);
        }

        return parent::dispatch($request);
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        if (!$this->config->isEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Reward Points'));

        return $page;
    }
}
