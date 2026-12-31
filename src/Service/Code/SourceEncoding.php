<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Code;

use CommerceMigration\Exception\PatchException;

/**
 * The model reads and writes UTF-8. A file in another encoding is shown to it as UTF-8 and the answer is
 * turned back, so the file keeps its own bytes.
 */
class SourceEncoding
{
    // Gives every byte a character, so turning back returns the same bytes.
    private const BYTES = 'ISO-8859-1';

    /**
     * @param string $source A file of the project.
     * @return string The file as UTF-8.
     */
    public function read(string $source): string
    {
        if (mb_check_encoding($source, 'UTF-8')) {
            return $source;
        }

        return mb_convert_encoding($source, 'UTF-8', self::BYTES);
    }

    /**
     * @param string $code Lines written by the model.
     * @param string $source The file they go into, as it is on disk.
     * @return string The lines in the encoding of the file.
     * @throws PatchException
     */
    public function write(string $code, string $source): string
    {
        if (mb_check_encoding($source, 'UTF-8')) {
            return $code;
        }

        if (preg_match('/[^\x{0}-\x{FF}]/u', $code) === 1) {
            throw new PatchException('The change holds characters the file\'s encoding cannot take.');
        }

        return mb_convert_encoding($code, self::BYTES, 'UTF-8');
    }
}
