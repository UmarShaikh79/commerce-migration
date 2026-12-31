<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Test\Unit\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Service\AttemptLimiter;
use CommerceMigration\GiftCard\Service\CodeAttemptGuard;
use CommerceMigration\GiftCard\Service\Visitor;
use PHPUnit\Framework\TestCase;

class CodeAttemptGuardTest extends TestCase
{
    public function testAWrongCodeIsCounted(): void
    {
        $limiter = $this->createMock(AttemptLimiter::class);
        $limiter->expects(self::once())->method('fail');

        $this->expectException(BalanceException::class);
        $this->guard($limiter)->run(static function (): void {
            throw new BalanceException(__('wrong'));
        });
    }

    public function testABlockedVisitorIsNotLetThrough(): void
    {
        $limiter = $this->createMock(AttemptLimiter::class);
        $limiter->method('isBlocked')->willReturn(true);

        $this->expectException(BalanceException::class);
        $this->guard($limiter)->run(static fn () => self::fail('The code was tried.'));
    }

    private function guard(AttemptLimiter $limiter): CodeAttemptGuard
    {
        $visitor = $this->createStub(Visitor::class);
        $visitor->method('identify')->willReturn(['127.0.0.1']);

        return new CodeAttemptGuard($limiter, $visitor);
    }
}
