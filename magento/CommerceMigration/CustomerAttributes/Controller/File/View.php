<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Controller\File;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\NotFoundException;
use Magento\Framework\Filesystem;

/**
 * Gives a signed in customer the file they uploaded to one of their attributes.
 */
class View implements HttpGetActionInterface
{
    /** @var RequestInterface */
    private RequestInterface $request;

    /** @var Session */
    private Session $session;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var AddressRepositoryInterface */
    private AddressRepositoryInterface $addresses;

    /** @var FileFactory */
    private FileFactory $files;

    /** @var Filesystem */
    private Filesystem $filesystem;

    /**
     * Constructor.
     *
     * @param RequestInterface $request
     * @param Session $session
     * @param CustomerRepositoryInterface $customers
     * @param AddressRepositoryInterface $addresses
     * @param FileFactory $files
     * @param Filesystem $filesystem
     */
    public function __construct(
        RequestInterface $request,
        Session $session,
        CustomerRepositoryInterface $customers,
        AddressRepositoryInterface $addresses,
        FileFactory $files,
        Filesystem $filesystem
    ) {
        $this->request = $request;
        $this->session = $session;
        $this->customers = $customers;
        $this->addresses = $addresses;
        $this->files = $files;
        $this->filesystem = $filesystem;
    }

    /**
     * Send the file of the signed in customer. Only their own records are read.
     *
     * @return \Magento\Framework\App\ResponseInterface
     * @throws NotFoundException
     */
    public function execute()
    {
        $entity = $this->request->getParam('entity') === AttributeTypes::ADDRESS
            ? AttributeTypes::ADDRESS
            : AttributeTypes::CUSTOMER;
        $record = $this->record($entity);
        $attribute = $record ? $record->getCustomAttribute((string) $this->request->getParam('code')) : null;
        $value = $attribute ? (string) $attribute->getValue() : '';
        $path = $entity . '/' . ltrim($value, '/');
        $media = $this->filesystem->getDirectoryRead(DirectoryList::MEDIA);
        if ($value === '') {
            throw new NotFoundException(__('The file does not exist.'));
        }

        if (strpos($value, '..') !== false) {
            throw new NotFoundException(__('The file does not exist.'));
        }

        if (!$media->isFile($path)) {
            throw new NotFoundException(__('The file does not exist.'));
        }

        return $this->files->create(
            // phpcs:ignore Magento2.Functions.DiscouragedFunction
            basename($value),
            ['type' => 'filename', 'value' => $path],
            DirectoryList::MEDIA
        );
    }

    /**
     * The customer or one of their addresses.
     *
     * @param string $entity
     * @return object|null
     */
    private function record(string $entity): ?object
    {
        $customerId = (int) $this->session->getCustomerId();
        if ($customerId === 0) {
            return null;
        }

        if ($entity === AttributeTypes::CUSTOMER) {
            return $this->customers->getById($customerId);
        }

        try {
            $address = $this->addresses->getById((int) $this->request->getParam('id'));
        } catch (NoSuchEntityException $exception) {
            return null;
        }

        return (int) $address->getCustomerId() === $customerId ? $address : null;
    }
}
