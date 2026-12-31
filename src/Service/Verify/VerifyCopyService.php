<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * Runs every layer, so one method missing something does not pass the copy.
 */
class VerifyCopyService
{
    /** @var \CommerceMigration\Service\Verify\CopyCheckInterface[] */
    private array $checks;

    public function __construct(array $checks)
    {
        $this->checks = $checks;
    }

    /**
     * @param VerifyReaderInterface $source
     * @param VerifyReaderInterface $copy
     * @param string[] $accepted Keys as table.index.
     * @param callable $progress Told each layer as it finishes.
     * @return CheckResult[]
     * @throws VerifyException
     */
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted, callable $progress): array
    {
        if ($source->identity() === $copy->identity()) {
            throw new VerifyException('Source and copy are the same database.');
        }

        foreach ($accepted as $key) {
            if (!str_contains($key, '.')) {
                throw new VerifyException('An accepted key is written as table.index: ' . $key);
            }
        }

        $results = [];
        foreach ($this->checks as $check) {
            $result = $check->execute($source, $copy, $accepted);
            $progress($result);
            $results[] = $result;
        }

        return $results;
    }
}
