<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Data\QuoteEdit;
use CommerceMigration\NegotiableQuote\Data\Terms;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\App\RequestInterface;

/**
 * Reads a posted quote form into data objects.
 */
class EditMapper
{
    /** @var File */
    private File $driver;

    /**
     * Constructor.
     *
     * @param File $driver
     */
    public function __construct(
        File $driver
    ) {
        $this->driver = $driver;
    }

    /**
     * Edit the edit mapper.
     *
     * @param RequestInterface $request
     * @return QuoteEdit
     */
    public function edit(RequestInterface $request): QuoteEdit
    {
        $quantities = [];
        foreach ((array) $request->getParam('qty', []) as $itemId => $qty) {
            $quantities[(int) $itemId] = (float) $qty;
        }

        return new QuoteEdit(
            $quantities,
            array_map('intval', (array) $request->getParam('remove', [])),
            trim((string) $request->getParam('sku')),
            (float) $request->getParam('sku_qty'),
            trim((string) $request->getParam('comment')),
            $this->files($request),
            (int) $request->getParam('address_id')
        );
    }

    /**
     * Terms the edit mapper.
     *
     * @param RequestInterface $request
     * @return Terms
     */
    public function terms(RequestInterface $request): Terms
    {
        $shipping = trim((string) $request->getParam('shipping'));
        $type = (int) $request->getParam('type');

        return new Terms(
            trim((string) $request->getParam('value')) === '' ? 0 : $type,
            (float) $request->getParam('value'),
            trim((string) $request->getParam('expires')),
            $shipping === '' ? null : (float) $shipping
        );
    }

    /**
     * The uploaded files, as name and content.
     *
     * @param RequestInterface $request
     * @return array<int, array{name: string, content: string}>
     */
    private function files(RequestInterface $request): array
    {
        $posted = $request->getFiles('files');
        $files = [];
        foreach ($posted ? (array) $posted : [] as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            // only a file PHP itself received is read
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            $read = $file['error'] === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name']);
            $files[] = [
                'name' => (string) $file['name'],
                'content' => $read ? $this->driver->fileGetContents($file['tmp_name']) : '',
            ];
        }

        return $files;
    }
}
