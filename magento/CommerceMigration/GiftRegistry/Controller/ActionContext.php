<?php
/**
 * @package CommerceMigration_GiftRegistry
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftRegistry\Controller;

use CommerceMigration\GiftRegistry\Model\Config;
use Magento\Customer\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface;

/**
 * The services every owner action needs.
 */
class ActionContext
{
    /** @var RequestInterface */
    public RequestInterface $request;

    /** @var Session */
    public Session $session;

    /** @var ResultFactory */
    public ResultFactory $results;

    /** @var ManagerInterface */
    public ManagerInterface $messages;

    /** @var Config */
    public Config $config;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param Session $session
     * @param ResultFactory $results
     * @param ManagerInterface $messages
     * @param Config $config
     */
    public function __construct(
        RequestInterface $request,
        Session $session,
        ResultFactory $results,
        ManagerInterface $messages,
        Config $config
    ) {
        $this->request = $request;
        $this->session = $session;
        $this->results = $results;
        $this->messages = $messages;
        $this->config = $config;
    }
}
