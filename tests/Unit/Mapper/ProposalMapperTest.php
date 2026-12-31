<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Mapper;

use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Mapper\ProposalMapper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProposalMapperTest extends TestCase
{
    public function testMapsValidReply(): void
    {
        $mapper = new ProposalMapper();
        $proposal = $mapper->map('{"status":"patch","reason":"r","new_code":"x"}');

        $this->assertSame('x', $proposal->getNewCode());
    }

    public function testAcceptsFencedReply(): void
    {
        $json = "```json\n{\"status\":\"patch\",\"reason\":\"r\",\"new_code\":\"x\"}\n```";

        $mapper = new ProposalMapper();

        $this->assertSame('x', $mapper->map($json)->getNewCode());
    }

    #[DataProvider('badReplies')]
    public function testRejectsReplyOutsideTheContract(string $json): void
    {
        $mapper = new ProposalMapper();
        $this->expectException(BoundaryException::class);

        $mapper->map($json);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badReplies(): array
    {
        return [
            'prose' => ['Sure, here is the code'],
            'extra field' => ['{"status":"patch","reason":"r","new_code":"x","file":"app/etc/env.php"}'],
            'missing field' => ['{"status":"patch","reason":"r"}'],
            'unknown status' => ['{"status":"run","reason":"r","new_code":"x"}'],
            'wrong type' => ['{"status":"patch","reason":"r","new_code":["x"]}'],
        ];
    }
}
