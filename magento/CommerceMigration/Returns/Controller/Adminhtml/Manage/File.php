<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Manage;

use CommerceMigration\Returns\Model\ResourceModel\Attributes;
use CommerceMigration\Returns\Service\Uploads;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;

/**
 * Sends a picture or paper that came with a return.
 */
class File extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::magento_rma';

    /** @var Attributes */
    private Attributes $attributes;

    /** @var Uploads */
    private Uploads $uploads;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Attributes $attributes
     * @param Uploads $uploads
     */
    public function __construct(
        Context $context,
        Attributes $attributes,
        Uploads $uploads
    ) {
        parent::__construct($context);
        $this->attributes = $attributes;
        $this->uploads = $uploads;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        $request = $this->getRequest();
        $itemId = (int) $request->getParam('item_id');
        $path = $this->attributes->values($itemId)[(string) $request->getParam('code')] ?? '';
        $content = $path === '' ? null : $this->uploads->read($path);
        /** @var \Magento\Framework\Controller\Result\Raw $result */
        $result = $this->resultFactory->create(ResultFactory::TYPE_RAW);
        if ($content === null) {
            return $result->setHttpResponseCode(404)->setContents('');
        }

        $result->setHeader('Content-Type', 'application/octet-stream');
        $name = substr($path, (int) strrpos($path, '/') + 1);
        $result->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"');

        return $result->setContents($content);
    }
}
