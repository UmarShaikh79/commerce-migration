<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Service;

use CommerceMigration\Returns\Exception\ReturnException;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Filesystem;
use Magento\MediaStorage\Model\File\UploaderFactory;

/**
 * Pictures and papers sent with a return, served to the admin only. New ones are kept under var/, outside
 * the web root; files of a converted store are read from media, where Commerce kept them.
 */
class Uploads
{
    private const FOLDER = 'rma_item';

    private const ALLOWED = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

    private const MAX_BYTES = 5242880;

    /** @var UploaderFactory */
    private UploaderFactory $uploaders;

    /** @var Filesystem */
    private Filesystem $filesystem;

    /** @var RequestInterface */
    private RequestInterface $request;

    /**
     * Constructor.
     *
     * @param UploaderFactory $uploaders
     * @param Filesystem $filesystem
     * @param RequestInterface $request
     */
    public function __construct(UploaderFactory $uploaders, Filesystem $filesystem, RequestInterface $request)
    {
        $this->uploaders = $uploaders;
        $this->filesystem = $filesystem;
        $this->request = $request;
    }

    /**
     * Keeps the file of a line's field, under a name nobody can guess.
     *
     * @param string $code
     * @param int|string $line
     * @return string The stored path, empty when no file was sent.
     * @throws ReturnException
     */
    public function store(string $code, $line): string
    {
        $key = $code . '_' . $line;
        $file = $this->request->getFiles($key);
        if (empty($file['name'])) {
            return '';
        }

        $parts = explode('.', (string) $file['name']);
        $extension = count($parts) > 1 ? strtolower((string) end($parts)) : '';
        if (!in_array($extension, self::ALLOWED, true)) {
            throw new ReturnException(__('Send a JPG, PNG, GIF or PDF of at most 5 MB.'));
        }

        if ((int) $file['size'] > self::MAX_BYTES) {
            throw new ReturnException(__('Send a JPG, PNG, GIF or PDF of at most 5 MB.'));
        }

        $private = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);

        $uploader = $this->uploaders->create(['fileId' => $key]);
        $uploader->setAllowedExtensions(self::ALLOWED);
        $uploader->setAllowRenameFiles(true);
        $saved = $uploader->save(
            $private->getAbsolutePath(self::FOLDER),
            bin2hex(random_bytes(16)) . '.' . $extension
        );

        return '/' . ltrim((string) $saved['file'], '/');
    }

    /**
     * The content of a stored file.
     *
     * @param string $path
     * @return string|null
     */
    public function read(string $path): ?string
    {
        if (strpos($path, '..') !== false) {
            return null;
        }

        $full = self::FOLDER . '/' . ltrim($path, '/');
        foreach ([DirectoryList::VAR_DIR, DirectoryList::MEDIA] as $code) {
            $folder = $this->filesystem->getDirectoryRead($code);
            if ($folder->isFile($full)) {
                return $folder->readFile($full);
            }
        }

        return null;
    }
}
