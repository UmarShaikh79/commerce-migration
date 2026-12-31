<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller;

use CommerceMigration\Returns\Model\Config;
use CommerceMigration\Returns\Service\Access;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Sales\Helper\Guest;
use Psr\Log\LoggerInterface;

/**
 * What every storefront return action needs.
 */
class ActionContext
{
    /** @var RequestInterface */
    public RequestInterface $request;

    /** @var ResultFactory */
    public ResultFactory $results;

    /** @var ManagerInterface */
    public ManagerInterface $messages;

    /** @var Guest */
    public Guest $guest;

    /** @var Config */
    public Config $config;

    /** @var Access */
    public Access $access;

    /** @var LoggerInterface */
    public LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param ResultFactory $results
     * @param ManagerInterface $messages
     * @param Guest $guest
     * @param Config $config
     * @param Access $access
     * @param LoggerInterface $logger
     */
    public function __construct(
        RequestInterface $request,
        ResultFactory $results,
        ManagerInterface $messages,
        Guest $guest,
        Config $config,
        Access $access,
        LoggerInterface $logger
    ) {
        $this->request = $request;
        $this->results = $results;
        $this->messages = $messages;
        $this->guest = $guest;
        $this->config = $config;
        $this->access = $access;
        $this->logger = $logger;
    }
}
