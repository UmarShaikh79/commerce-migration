<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Setup;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Framework\Setup\InstallDataInterface;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;

/**
 * Moves quote attachments out of pub/media, where the web server may hand them to anyone.
 *
 * Runs on every setup:upgrade, so files copied into the store later are moved too.
 */
class RecurringData implements InstallDataInterface
{
    private const FOLDER = 'negotiable_quotes_attachment';

    private const DEPTH = 5;

    /** @var Filesystem */
    private Filesystem $filesystem;

    /**
     * Constructor.
     *
     * @param Filesystem $filesystem
     */
    public function __construct(Filesystem $filesystem)
    {
        $this->filesystem = $filesystem;
    }

    /**
     * A file already in var is left where it is, so nothing is overwritten.
     *
     * @param ModuleDataSetupInterface $setup
     * @param ModuleContextInterface $context
     * @return void
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function install(ModuleDataSetupInterface $setup, ModuleContextInterface $context)
    {
        $media = $this->filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        if (!$media->isDirectory(self::FOLDER)) {
            return;
        }

        $private = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        foreach ($this->files($media) as $path) {
            if ($private->isExist($path)) {
                continue;
            }

            $media->renameFile($path, $path, $private);
        }
    }

    /**
     * Commerce nests files a few folders deep. A wildcard skips the .htaccess, which Magento refuses to read.
     *
     * @param ReadInterface $media
     * @return string[]
     */
    private function files(ReadInterface $media): array
    {
        $files = [];
        $pattern = '*';
        for ($depth = 0; $depth < self::DEPTH; $depth++) {
            $files[] = array_filter($media->search($pattern, self::FOLDER), [$media, 'isFile']);
            $pattern .= '/*';
        }

        return array_merge([], ...$files);
    }
}
