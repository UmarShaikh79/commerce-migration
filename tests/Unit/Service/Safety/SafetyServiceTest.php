<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Mapper\Safety\SettingEntryMapper;
use CommerceMigration\ResourceModel\Safety\SafetyResource;
use CommerceMigration\Service\Safety\SafetyFactory;
use PHPUnit\Framework\TestCase;

/**
 * The service changes the database and env.php, records what was there, and blocks a cutover afterwards.
 */
class SafetyServiceTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/safety-' . bin2hex(random_bytes(6));
        mkdir($this->project . '/app/etc', 0700, true);
        mkdir($this->project . '/vendor/acme/pay/etc', 0700, true);
        file_put_contents(
            $this->project . '/vendor/acme/pay/etc/config.xml',
            '<config><default><payment><acme><active>1</active></acme></payment></default></config>'
        );
        $this->write('config.php', ['system' => ['default' => ['erp' => ['api' => ['url' => 'https://erp.example.com']]]]]);
        $this->write('env.php', ['crypt' => ['key' => 'k']]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->project));
    }

    public function testChangesDatabaseAndProjectAndRecordsThem(): void
    {
        $saved = [];
        $resource = $this->createMock(SafetyResource::class);
        $row = ['scope' => 'default', 'scope_id' => '0', 'path' => 'system/smtp/disable', 'value' => '0'];
        $resource->method('entries')->willReturn([(new SettingEntryMapper())->map($row)]);
        $resource->method('integrationEndpoints')->willReturn([]);
        $resource->method('textColumns')->willReturn(['acme_feed' => ['server', 'password']]);
        $resource->method('filled')->willReturnCallback(static fn (string $table, string $column): array => [
            ['key' => ['id' => '1'], 'value' => $column === 'password' ? '0:3:c2VjcmV0' : 'ftp.example.com'],
        ]);
        $resource->expects(self::exactly(2))->method('emptyValue');
        $resource->method('save')->willReturnCallback(function ($entry, string $value) use (&$saved): void {
            $saved[$entry->getPath()] = $value;
        });
        $resource->expects(self::once())->method('markSecured');

        $this->service()->secure($resource, $this->project, 'http://localhost', $this->project . '/run', fn () => null);

        self::assertSame('1', $saved['system/smtp/disable']);
        self::assertSame('0', $saved['payment/acme/active']);
        self::assertSame('http://localhost/', $saved['web/unsecure/base_url']);
        $environment = require $this->project . '/app/etc/env.php';
        self::assertSame(0, $environment['cron']['enabled']);
        self::assertFalse($environment['cron_consumers_runner']['cron_run']);
        self::assertSame('', $environment['system']['default']['erp']['api']['url']);
        self::assertSame('k', $environment['crypt']['key']);
        self::assertStringContainsString(
            'https:\/\/erp.example.com',
            (string) file_get_contents($this->project . '/run/safety-changes.jsonl')
        );

        $this->expectException(UpgradeException::class);
        $this->service()->assertNeverSecured($this->createMock(SafetyResource::class), $this->project);
    }

    public function testBaseUrlMustBeAnAddress(): void
    {
        $this->expectException(UpgradeException::class);
        $this->service()->secure(
            $this->createMock(SafetyResource::class),
            $this->project,
            'localhost',
            $this->project . '/run',
            fn () => null
        );
    }

    private function service(): \CommerceMigration\Service\Safety\SafetyService
    {
        return (new SafetyFactory())->create(__DIR__ . '/../../../..');
    }

    private function write(string $file, array $values): void
    {
        file_put_contents($this->project . '/app/etc/' . $file, '<?php return ' . var_export($values, true) . ';');
    }
}
