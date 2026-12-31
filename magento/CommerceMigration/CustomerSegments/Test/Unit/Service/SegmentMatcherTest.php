<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Test\Unit\Service;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\Condition\Root;
use CommerceMigration\CustomerSegments\Model\Condition\RootFactory;
use CommerceMigration\CustomerSegments\Service\SegmentMatcher;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * Whether a segment fits.
 */
class SegmentMatcherTest extends TestCase
{
    /**
     * @return void
     */
    public function testApplyToAndUnreadableSegments(): void
    {
        $root = $this->createMock(Root::class);
        $root->method('__call')->willReturnSelf();
        $root->method('loadArray')->willThrowException(new \InvalidArgumentException('unknown'));
        $factory = $this->createMock(RootFactory::class);
        $factory->method('create')->willReturn($root);
        $matcher = new SegmentMatcher($factory, new Json(), $this->createMock(LoggerInterface::class));
        $segment = ['segment_id' => 1, 'apply_to' => 2, 'conditions_serialized' => '{}'];

        self::assertFalse($matcher->fits($segment, new Subject(5, 1, [1])));
        self::assertFalse($matcher->fits(['apply_to' => 0] + $segment, new Subject(5, 1, [1])));
        self::assertTrue($matcher->isOpen($segment));
        self::assertFalse($matcher->isOpen(['apply_to' => 1] + $segment));
    }
}
