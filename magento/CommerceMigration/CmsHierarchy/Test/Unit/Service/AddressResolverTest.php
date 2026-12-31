<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Test\Unit\Service;

use CommerceMigration\CmsHierarchy\Data\Address;
use CommerceMigration\CmsHierarchy\Model\ResourceModel\Nodes;
use CommerceMigration\CmsHierarchy\Service\AddressResolver;
use CommerceMigration\CmsHierarchy\Service\ScopeTree;
use PHPUnit\Framework\TestCase;

class AddressResolverTest extends TestCase
{
    public function testANodeOpensItsPage(): void
    {
        $address = $this->resolver(false)->resolve('node-2', 1);

        $this->assertSame([Address::OPEN, 'two'], [$address->action, $address->target]);
    }

    public function testAFolderLeadsToItsFirstChild(): void
    {
        $address = $this->resolver(false)->resolve('node-1', 1);

        $this->assertSame([Address::REDIRECT, 'node-2'], [$address->action, $address->target]);
    }

    public function testAPageOnlyInTheTreeMovesToItsNode(): void
    {
        $address = $this->resolver(true)->resolve('two', 1);

        $this->assertSame([Address::REDIRECT, 'node-2'], [$address->action, $address->target]);
    }

    public function testAPageOnlyInTheTreeButInNoNodeIsHidden(): void
    {
        $this->assertSame(Address::HIDE, $this->resolver(true)->resolve('gone', 1)->action);
    }

    public function testOtherAddressesPassOn(): void
    {
        $this->assertSame(Address::PASS, $this->resolver(false)->resolve('other', 1)->action);
    }

    private function resolver(bool $treeOnly): AddressResolver
    {
        $nodes = $this->createMock(Nodes::class);
        $nodes->method('isTreeOnlyPage')->willReturn($treeOnly);
        $trees = $this->createMock(ScopeTree::class);
        $trees->method('forStore')->willReturn([
            1 => TreeFixture::node(1, '1'),
            3 => TreeFixture::node(3, '1/3', 1, ['page_id' => 8, 'page_active' => 1, 'page_identifier' => 'three']),
            2 => TreeFixture::node(2, '1/2', 0, ['page_id' => 7, 'page_active' => 1, 'page_identifier' => 'two']),
        ]);

        return new AddressResolver($nodes, $trees);
    }
}
