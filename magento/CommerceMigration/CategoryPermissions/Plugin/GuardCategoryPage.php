<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Catalog\Controller\Category\View;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\UrlInterface;

/**
 * Sends a visitor away from a category they may not see.
 */
class GuardCategoryPage
{
    /** @var \CommerceMigration\CategoryPermissions\Service\AccessService */
    private AccessService $access;

    /** @var \CommerceMigration\CategoryPermissions\Model\Config */
    private Config $config;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Framework\Controller\ResultFactory */
    private ResultFactory $resultFactory;

    /** @var \Magento\Framework\UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param AccessService $access
     * @param Config $config
     * @param RequestInterface $request
     * @param ResultFactory $resultFactory
     * @param UrlInterface $url
     */
    public function __construct(
        AccessService $access,
        Config $config,
        RequestInterface $request,
        ResultFactory $resultFactory,
        UrlInterface $url
    ) {
        $this->access = $access;
        $this->config = $config;
        $this->request = $request;
        $this->resultFactory = $resultFactory;
        $this->url = $url;
    }

    /**
     * Show the category only when allowed.
     *
     * @param View $subject
     * @param callable $proceed
     * @return mixed
     */
    public function aroundExecute(View $subject, callable $proceed)
    {
        if ($this->access->category((int) $this->request->getParam('id'))->canView()) {
            return $proceed();
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setUrl($this->url->getUrl('', ['_direct' => $this->config->landingPage()]));
    }
}
