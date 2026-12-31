<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Index;

use CommerceMigration\RequisitionList\Mapper\QuickOrderMapper;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\CartService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Filesystem\Driver\File;

/**
 * Puts typed or uploaded SKUs in the cart.
 */
class Add extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Model\Config */
    private Config $config;

    /** @var \CommerceMigration\RequisitionList\Mapper\QuickOrderMapper */
    private QuickOrderMapper $mapper;

    /** @var \CommerceMigration\RequisitionList\Service\CartService */
    private CartService $cart;

    /** @var \Magento\Framework\Filesystem\Driver\File */
    private File $files;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Config $config
     * @param QuickOrderMapper $mapper
     * @param CartService $cart
     * @param File $files
     */
    public function __construct(
        Context $context,
        Config $config,
        QuickOrderMapper $mapper,
        CartService $cart,
        File $files
    ) {
        parent::__construct($context);
        $this->config = $config;
        $this->mapper = $mapper;
        $this->cart = $cart;
        $this->files = $files;
    }

    /** The largest file taken. */
    private const MAX_BYTES = 262144;

    /**
     * @inheritdoc
     */
    public function execute()
    {
        if (!$this->config->isQuickOrderEnabled()) {
            throw new NotFoundException(__('Page not found.'));
        }

        $lines = $this->mapper->map((string) $this->getRequest()->getParam('lines') . "\n" . $this->uploaded());
        if ($lines === []) {
            $this->messageManager->addErrorMessage((string) __('Enter at least one SKU.'));

            return $this->back('quickorder');
        }

        $result = $this->cart->add($lines);
        foreach ($result['errors'] as $error) {
            $this->messageManager->addErrorMessage($error);
        }

        if ($result['added'] === 0) {
            return $this->back('quickorder');
        }

        $this->messageManager->addSuccessMessage((string) __('%1 item(s) added to your cart.', $result['added']));

        return $this->back('checkout/cart');
    }

    /**
     * The text of an uploaded CSV file, empty without one.
     *
     * @return string
     */
    private function uploaded(): string
    {
        $file = (array) $this->getRequest()->getFiles('file');
        $path = (string) ($file['tmp_name'] ?? '');
        if ($path === '') {
            return '';
        }

        $isCsv = str_ends_with(strtolower((string) ($file['name'] ?? '')), '.csv');
        $isSmall = (int) ($file['size'] ?? 0) <= self::MAX_BYTES;
        if (!$isCsv) {
            $this->messageManager->addErrorMessage((string) __('Upload a CSV file of at most 256 KB.'));

            return '';
        }

        if (!$isSmall) {
            $this->messageManager->addErrorMessage((string) __('Upload a CSV file of at most 256 KB.'));

            return '';
        }

        return $this->files->fileGetContents($path);
    }

    /**
     * Go to a page.
     *
     * @param string $path
     * @return \Magento\Framework\Controller\ResultInterface
     */
    private function back(string $path)
    {
        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath($path);
    }
}
