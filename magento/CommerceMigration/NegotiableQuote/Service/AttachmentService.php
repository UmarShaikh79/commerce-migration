<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Exception\QuoteException;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Validator\AttachmentValidator;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Io\File as Io;
use Magento\Framework\Math\Random;

/**
 * The files sent with messages, in the media folder Commerce uses.
 */
class AttachmentService
{
    public const FOLDER = 'negotiable_quotes_attachment';

    /** @var Filesystem */
    private Filesystem $filesystem;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var AttachmentValidator */
    private AttachmentValidator $validator;

    /** @var Random */
    private Random $random;

    /** @var Io */
    private Io $io;

    /**
     * Constructor.
     *
     * @param Filesystem $filesystem
     * @param Quotes $quotes
     * @param AttachmentValidator $validator
     * @param Random $random
     * @param Io $io
     */
    public function __construct(
        Filesystem $filesystem,
        Quotes $quotes,
        AttachmentValidator $validator,
        Random $random,
        Io $io
    ) {
        $this->filesystem = $filesystem;
        $this->quotes = $quotes;
        $this->validator = $validator;
        $this->random = $random;
        $this->io = $io;
    }

    /**
     * Assert allowed.
     *
     * @param array<int,array{name:string,content:string}> $files
     * @return void
     * @throws QuoteException
     */
    public function assertAllowed(array $files): void
    {
        $this->validator->assertAllowed($files);
    }

    /**
     * Write the files of one message and record them.
     *
     * @param int $commentId
     * @param array<int,array{name:string,content:string}> $files
     * @return void
     */
    public function store(int $commentId, array $files): void
    {
        if ($files === []) {
            return;
        }

        $private = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
        foreach ($files as $file) {
            $name = $this->safeName($file['name']);
            $path = '/' . $this->random->getRandomString(16) . '/' . $name;
            $private->writeFile(self::FOLDER . $path, $file['content']);
            $this->quotes->addAttachment([
                'comment_id' => $commentId,
                'file_name' => $name,
                'file_path' => $path,
                'file_type' => substr((string) ($this->io->getPathInfo($name)['extension'] ?? ''), 0, 32),
            ]);
        }
    }

    /**
     * The content of one recorded file.
     *
     * @param array<string,mixed> $attachment A row of the attachment table.
     * @return string
     * @throws QuoteException
     */
    public function content(array $attachment): string
    {
        $path = self::FOLDER . '/' . ltrim((string) $attachment['file_path'], '/');
        if (str_contains($path, '..')) {
            throw new QuoteException(__('The file is not there.'));
        }

        // Media is where Commerce kept them; a file not moved yet is still served from there.
        foreach ([DirectoryList::VAR_DIR, DirectoryList::MEDIA] as $code) {
            $folder = $this->filesystem->getDirectoryRead($code);
            if ($folder->isFile($path)) {
                return $folder->readFile($path);
            }
        }

        throw new QuoteException(__('The file is not there.'));
    }

    /**
     * A file name without folders or odd characters.
     *
     * @param string $name
     * @return string
     */
    private function safeName(string $name): string
    {
        $base = (string) ($this->io->getPathInfo($name)['basename'] ?? '');
        $name = (string) preg_replace('/[^A-Za-z0-9._-]+/', '_', $base);

        return ltrim(substr($name, -120), '.');
    }
}
