<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller\Search;

use CommerceMigration\GiftRegistry\Model\Config;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * The search results.
 */
class Results implements HttpGetActionInterface
{
    /** @var ResultFactory */
    private ResultFactory $results;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param ResultFactory $results
     * @param Config $config
     */
    public function __construct(ResultFactory $results, Config $config)
    {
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

        $page = $this->results->create(ResultFactory::TYPE_PAGE);
        $page->getConfig()->getTitle()->set(__('Gift Registry Search'));

        return $page;
    }
}
