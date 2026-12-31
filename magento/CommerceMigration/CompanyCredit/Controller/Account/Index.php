<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Controller\Account;

use CommerceMigration\CompanyCredit\Service\CompanyResolver;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NotFoundException;

/**
 * The company's credit, for members who may see it.
 */
class Index extends Action implements HttpGetActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\CompanyCredit\Service\CompanyResolver */
    private CompanyResolver $resolver;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param CompanyResolver $resolver
     */
    public function __construct(Context $context, Session $customerSession, CompanyResolver $resolver)
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->resolver = $resolver;
    }

    /**
     * Dispatch the index.
     *
     * @param RequestInterface $request
     * @return \Magento\Framework\App\ResponseInterface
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
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $customerId = (int) $this->customerSession->getCustomerId();
        if ($this->resolver->companyFor($customerId, 'Magento_Company::credit') === 0) {
            throw new NotFoundException(__('Page not found.'));
        }

        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Company Credit'));

        return $page;
    }
}
