<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

/**
 * Lets the quote services change the lines of a cart that is otherwise locked.
 */
class QuoteEditLock
{
    /** @var int */
    private int $depth = 0;

    /**
     * Run something with the lock open.
     *
     * @param callable $action
     * @return mixed
     */
    public function unlocked(callable $action)
    {
        $this->depth++;
        try {
            return $action();
        } finally {
            $this->depth--;
        }
    }

    /**
     * Tells whether it is open.
     *
     * @return bool
     */
    public function isOpen(): bool
    {
        return $this->depth > 0;
    }
}
