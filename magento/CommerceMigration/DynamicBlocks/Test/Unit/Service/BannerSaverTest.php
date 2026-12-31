<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Test\Unit\Service;

use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use CommerceMigration\DynamicBlocks\Service\BannerSaver;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Validator\HTML\WYSIWYGValidatorInterface;
use PHPUnit\Framework\TestCase;

class BannerSaverTest extends TestCase
{
    public function testNameIsRequired(): void
    {
        $this->expectException(LocalizedException::class);

        $this->saver($this->createMock(Banners::class))->save(['name' => '  ']);
    }

    public function testBlockCannotShowItself(): void
    {
        $banners = $this->createMock(Banners::class);
        $banners->method('row')->willReturn(['banner_id' => 3]);
        $this->expectException(LocalizedException::class);

        $this->saver($banners)->save(['banner_id' => 3, 'name' => 'a', 'content' => 'x banner_ids="1,3"']);
    }

    public function testUseDefaultRemovesTheStoreContent(): void
    {
        $banners = $this->createMock(Banners::class);
        $banners->method('row')->willReturn(['banner_id' => 3]);
        $banners->method('saveRow')->willReturn(3);
        $banners->expects($this->once())->method('saveContent')->with(3, 2, '');

        $data = ['banner_id' => 3, 'name' => 'a', 'store_id' => 2, 'use_default' => '1', 'content' => 'kept'];
        $this->saver($banners)->save($data);
    }

    public function testUnknownTypesAreNotStored(): void
    {
        $banners = $this->createMock(Banners::class);
        $banners->expects($this->once())->method('saveRow')
            ->with(0, ['name' => 'a', 'is_enabled' => 1, 'types' => 'footer'])
            ->willReturn(7);

        $data = ['name' => 'a', 'is_enabled' => '1', 'types' => ['footer', 'x']];

        $this->assertSame(7, $this->saver($banners)->save($data));
    }

    private function saver(Banners $banners): BannerSaver
    {
        return new BannerSaver($banners, $this->createMock(WYSIWYGValidatorInterface::class));
    }
}
