<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use Magento\Framework\Exception\LocalizedException;

/**
 * Runs something that takes a code from outside, and counts the wrong codes of a visitor.
 */
class CodeAttemptGuard
{
    /** @var AttemptLimiter */
    private AttemptLimiter $limiter;

    /** @var Visitor */
    private Visitor $visitor;

    /**
     * Constructor.
     *
     * @param AttemptLimiter $limiter
     * @param Visitor $visitor
     */
    public function __construct(AttemptLimiter $limiter, Visitor $visitor)
    {
        $this->limiter = $limiter;
        $this->visitor = $visitor;
    }

    /**
     * Run the code attempt guard.
     *
     * @param callable $action
     * @return mixed What the action returns.
     * @throws LocalizedException
     */
    public function run(callable $action)
    {
        $visitor = $this->visitor->identify();
        if ($this->limiter->isBlocked($visitor)) {
            throw new BalanceException(__('Too many wrong codes. Try again later.'));
        }

        try {
            return $action();
        } catch (LocalizedException $exception) {
            $this->limiter->fail($visitor);
            throw $exception;
        }
    }
}
