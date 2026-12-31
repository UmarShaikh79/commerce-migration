<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Account;

use CommerceMigration\Company\Model\Config;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The company registration form.
 */
class Create implements HttpGetActionInterface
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
    public function __construct(
        ResultFactory $results,
        Config $config
    ) {
        $this->results = $results;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        if (!$this->config->isRegistrationAllowed()) {
            return $this->results->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account');
        }

        return $this->results->create(ResultFactory::TYPE_PAGE);
    }
}
