<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Sku;

use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Model\ResourceModel\SkuSearch;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * SKU suggestions for the quick order page.
 */
class Suggest implements HttpGetActionInterface
{
    private const SHORTEST = 2;

    /** @var Config */
    private Config $config;

    /** @var SkuSearch */
    private SkuSearch $search;

    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var JsonFactory */
    private JsonFactory $results;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param SkuSearch $search
     * @param RequestInterface $request
     * @param JsonFactory $results
     */
    public function __construct(
        Config $config,
        SkuSearch $search,
        RequestInterface $request,
        JsonFactory $results
    ) {
        $this->config = $config;
        $this->search = $search;
        $this->request = $request;
        $this->results = $results;
    }

    /**
     * Handle the request.
     *
     * @return Json
     */
    public function execute(): Json
    {
        $term = trim((string) $this->request->getParam('q'));
        $search = $this->config->isQuickOrderEnabled() && mb_strlen($term) >= self::SHORTEST;

        return $this->results->create()->setData($search ? $this->search->find($term) : []);
    }
}
