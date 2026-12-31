<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Controller\Ajax;

use CommerceMigration\DynamicBlocks\Mapper\SelectionMapper;
use CommerceMigration\DynamicBlocks\Service\BlockSelector;
use CommerceMigration\DynamicBlocks\Service\VisitorReader;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Gives a page the blocks of one place, for the visitor asking.
 */
class Load implements HttpGetActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var JsonFactory */
    private JsonFactory $results;

    /** @var SelectionMapper */
    private SelectionMapper $mapper;

    /** @var VisitorReader */
    private VisitorReader $visitors;

    /** @var BlockSelector */
    private BlockSelector $selector;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param JsonFactory $results
     * @param SelectionMapper $mapper
     * @param VisitorReader $visitors
     * @param BlockSelector $selector
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        RequestInterface $request,
        JsonFactory $results,
        SelectionMapper $mapper,
        VisitorReader $visitors,
        BlockSelector $selector,
        StoreManagerInterface $stores
    ) {
        $this->request = $request;
        $this->results = $results;
        $this->mapper = $mapper;
        $this->visitors = $visitors;
        $this->selector = $selector;
        $this->stores = $stores;
    }

    /**
     * @inheritdoc
     */
    public function execute(): Json
    {
        $result = $this->results->create();
        $result->setHeader('Cache-Control', 'no-store, private', true);
        if (!$this->request->isXmlHttpRequest()) {
            return $result->setHttpResponseCode(400)->setData([]);
        }

        $storeId = (int) $this->stores->getStore()->getId();
        $selection = $this->mapper->map($this->request->getParams(), $storeId);

        return $result->setData($this->selector->select($selection, $this->visitors->read()));
    }
}
