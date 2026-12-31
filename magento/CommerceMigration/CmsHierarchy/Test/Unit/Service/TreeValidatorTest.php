<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Test\Unit\Service;

use CommerceMigration\CmsHierarchy\Data\Draft;
use CommerceMigration\CmsHierarchy\Exception\NodeException;
use CommerceMigration\CmsHierarchy\Service\TreeValidator;
use Magento\Backend\Model\Validator\UrlKey\CompositeUrlKey;
use PHPUnit\Framework\TestCase;

class TreeValidatorTest extends TestCase
{
    private const PAGES = [5 => ['title' => 'Five', 'identifier' => 'five']];

    public function testParentsComeFirstAndAddressesFollowThePath(): void
    {
        $arranged = $this->validator()->arrange(
            [$this->draft('_2', '_1', 5), $this->draft('_1', '', null, 'guide')],
            self::PAGES
        );

        $this->assertSame(['guide', 'guide/five'], array_column($arranged, 'url'));
        $this->assertSame([1, 2], array_column($arranged, 'level'));
    }

    public function testTwoNodesCannotShareAnAddress(): void
    {
        $this->expectException(NodeException::class);

        $this->validator()->arrange([$this->draft('_1', '', 5), $this->draft('_2', '', null, 'five')], self::PAGES);
    }

    public function testANodeWithoutAParentInTheTreeIsRefused(): void
    {
        $this->expectException(NodeException::class);

        $this->validator()->arrange([$this->draft('_2', '_9', 5)], self::PAGES);
    }

    public function testAFolderNeedsATitleAndAUrlKey(): void
    {
        $this->expectException(NodeException::class);

        $this->validator()->arrange([$this->draft('_1', '', null)], self::PAGES);
    }

    private function validator(): TreeValidator
    {
        $keys = $this->createMock(CompositeUrlKey::class);
        $keys->method('validate')->willReturn([]);

        return new TreeValidator($keys);
    }

    private function draft(string $key, string $parent, ?int $pageId, string $identifier = ''): Draft
    {
        $draft = new Draft();
        $draft->key = $key;
        $draft->parentKey = $parent;
        $draft->pageId = $pageId;
        $draft->identifier = $identifier;
        $draft->label = $identifier;

        return $draft;
    }
}
