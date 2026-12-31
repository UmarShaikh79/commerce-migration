<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Index;

use CommerceMigration\GiftRegistry\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * The products of a registry.
 */
class Items implements HttpGetActionInterface
{
    /** @var Session */
    private Session $session;

    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Session $session
     * @param ResultFactory $results
     * @param Config $config
     */
    public function __construct(Session $session, ResultFactory $results, Config $config)
    {
        $this->session = $session;
        $this->results = $results;
        $this->config = $config;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        if (!$this->config->isEnabled()) {
            return $this->results->create(ResultFactory::TYPE_FORWARD)->forward('noroute');
        }

        if (!$this->session->isLoggedIn()) {
            return $this->results->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account/login');
        }

        $page = $this->results->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Gift Registry Items'));

        return $page;
    }
}
