<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Verify;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Verify\VerifyReaderInterface;

/**
 * One layer of verification. It reads both sides and changes neither.
 */
interface CopyCheckInterface
{
    /**
     * @param VerifyReaderInterface $source
     * @param VerifyReaderInterface $copy
     * @param string[] $accepted Keys that may be non-unique in the copy, as table.index.
     * @return CheckResult
     */
    public function execute(VerifyReaderInterface $source, VerifyReaderInterface $copy, array $accepted): CheckResult;
}
