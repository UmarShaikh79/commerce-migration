<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Ai;

use CommerceMigration\Data\ModelReply;

/**
 * Text in, text out. A model client has no tools and no access to files.
 */
interface ModelClientInterface
{
    /**
     * @param array<string, mixed> $schema
     */
    public function complete(string $model, string $system, string $user, array $schema): ModelReply;
}
