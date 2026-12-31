<?php
/**
 * @package CommerceMigration_CatalogEvents
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CatalogEvents\Service;

use CommerceMigration\CatalogEvents\Exception\EventException;
use CommerceMigration\CatalogEvents\Model\ResourceModel\Events;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\UrlInterface;
use Magento\MediaStorage\Model\File\UploaderFactory;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Event pictures, kept where Commerce keeps them.
 */
class EventImage
{
    private const FOLDER = 'enterprise/catalogevent';

    private const TYPES = ['jpg', 'jpeg', 'gif', 'png'];

    /** @var Events */
    private Events $events;

    /** @var UploaderFactory */
    private UploaderFactory $uploaders;

    /** @var Filesystem */
    private Filesystem $filesystem;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /**
     * Constructor.
     *
     * @param Events $events
     * @param UploaderFactory $uploaders
     * @param Filesystem $filesystem
     * @param StoreManagerInterface $stores
     */
    public function __construct(
        Events $events,
        UploaderFactory $uploaders,
        Filesystem $filesystem,
        StoreManagerInterface $stores
    ) {
        $this->events = $events;
        $this->uploaders = $uploaders;
        $this->filesystem = $filesystem;
        $this->stores = $stores;
    }

    /**
     * Stores an uploaded picture for a store view.
     *
     * @param string $fileId Name of the upload field.
     * @param int $eventId
     * @param int $storeId
     * @return void
     * @throws EventException
     */
    public function upload(string $fileId, int $eventId, int $storeId): void
    {
        try {
            $uploader = $this->uploaders->create(['fileId' => $fileId]);
            $uploader->setAllowedExtensions(self::TYPES);
            $uploader->setAllowRenameFiles(true);
            $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
            $result = $uploader->save($media->getAbsolutePath(self::FOLDER));
        } catch (\Exception $exception) {
            throw new EventException(__('The image was not saved: %1', $exception->getMessage()));
        }

        $this->events->setImage($eventId, $storeId, (string) $result['file']);
    }

    /**
     * Takes the picture of a store view away.
     *
     * @param int $eventId
     * @param int $storeId
     * @return void
     */
    public function remove(int $eventId, int $storeId): void
    {
        $this->events->setImage($eventId, $storeId, '');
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
