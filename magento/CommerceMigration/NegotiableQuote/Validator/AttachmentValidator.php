<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Validator;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\Config;
use Magento\Framework\Filesystem\Io\File as Io;

/**
 * Which files may be attached to a message.
 */
class AttachmentValidator
{
    public const MOST_FILES = 10;

    /** @var Config */
    private Config $config;

    /** @var Io */
    private Io $io;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Io $io
     */
    public function __construct(
        Config $config,
        Io $io
    ) {
        $this->config = $config;
        $this->io = $io;
    }

    /**
     * Refuse the whole set when one file is not allowed.
     *
     * @param array<int,array{name:string,content:string}> $files
     * @return void
     * @throws QuoteException
     */
    public function assertAllowed(array $files): void
    {
        if (count($files) > self::MOST_FILES) {
            throw new QuoteException(__('Attach at most %1 files.', self::MOST_FILES));
        }

        foreach ($files as $file) {
            $this->assertFile($file['name'], strlen($file['content']));
        }
    }

    /**
     * Assert file.
     *
     * @param string $name
     * @param int $size
     * @return void
     * @throws QuoteException
     */
    private function assertFile(string $name, int $size): void
    {
        $extension = strtolower((string) ($this->io->getPathInfo($name)['extension'] ?? ''));
        if (!in_array($extension, $this->config->fileFormats(), true)) {
            throw new QuoteException(__('%1 is not a kind of file that may be attached.', $name));
        }

        if ($size === 0) {
            throw new QuoteException(__('%1 is empty or could not be uploaded.', $name));
        }

        $limit = $this->config->maximumFileSize();
        if ($limit <= 0) {
            return;
        }

        if ($size <= $limit * 1048576) {
            return;
        }

        throw new QuoteException(__('%1 is larger than %2 MB.', $name, $limit));
    }
}
