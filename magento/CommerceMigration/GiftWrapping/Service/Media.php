<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Service;

use CommerceMigration\GiftWrapping\Exception\WrappingException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Wrapping pictures, kept where Commerce keeps them.
 */
class Media
{
    private const FOLDER = 'wrapping';

    /** @var UploaderFactory */
    private UploaderFactory $uploaders;

    /** @var Filesystem */
    private Filesystem $filesystem;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param UploaderFactory $uploaders
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $stores
     */
    public function __construct(UploaderFactory $uploaders, Filesystem $filesystem, StoreManagerInterface $stores)
    {
        $this->uploaders = $uploaders;
        $this->filesystem = $filesystem;
        $this->stores = $stores;
    }

    /**
     * Stores an uploaded picture and gives its name.
     *
     * @param string $fileId
     * @return string
     * @throws WrappingException
     */
    public function upload(string $fileId): string
    {
        try {
            $uploader = $this->uploaders->create(['fileId' => $fileId]);
            $uploader->setAllowedExtensions(['jpg', 'jpeg', 'gif', 'png']);
            $uploader->setAllowRenameFiles(true);
            $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
            $result = $uploader->save($media->getAbsolutePath(self::FOLDER));
        } catch (\Exception $exception) {
            throw new WrappingException(__('The image was not saved: %1', $exception->getMessage()));
        }

        return (string) $result['file'];
    }

    /**
     * Address of a picture.
     *
     * @param string $image
     * @return string
     */
    public function url(string $image): string
    {
        if ($image === '') {
            return '';
        }

        return $this->stores->getStore()->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) . self::FOLDER . '/' . $image;
    }
}
