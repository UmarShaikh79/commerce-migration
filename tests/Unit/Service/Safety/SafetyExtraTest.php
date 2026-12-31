<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;
use CommerceMigration\Data\Safety\SettingEntry;
use CommerceMigration\Service\Safety\OutsideCallScanner;
use CommerceMigration\Service\Safety\TableSecretRule;
use CommerceMigration\Service\Safety\TestCheckoutRule;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Logins in module tables, the methods of a test order and modules that call out.
 */
class SafetyExtraTest extends TestCase
{
    public function testLoginsAndTheirServerAreFoundAndSignInTablesAreNot(): void
    {
        $config = Yaml::parseFile(__DIR__ . '/../../../../config/safety.yaml');
        $rule = new TableSecretRule(
            $config['secret_columns'],
            $config['destination_columns'],
            $config['sign_in_tables']
        );

        $places = $rule->places([
            'acme_export_destination' => ['name', 'hostname', 'username', 'password'],
            'acme_blog_post' => ['title', 'url_key', 'secret'],
            'admin_user' => ['password'],
            'acme_store_list' => ['server'],
        ]);

        self::assertSame(
            [
                'acme_export_destination.password',
                'acme_export_destination.hostname',
                'acme_blog_post.secret',
            ],
            array_map(static fn (array $place): string => $place['table'] . '.' . $place['column'], $places)
        );
    }

    public function testACheckoutMethodIsSwitchedOnOnlyWhenNoneIs(): void
    {
        $rule = new TestCheckoutRule(['payment' => ['payment/checkmo/active' => 1, 'payment/bank/active' => 0]]);

        self::assertSame([], $rule->changes([], new SafetyContext()));
        self::assertSame([], $rule->changes(
            [$this->entry('payment/checkmo/active', '0'), $this->entry('payment/bank/active', '1')],
            new SafetyContext()
        ));
        $changes = $rule->changes([$this->entry('payment/checkmo/active', '0')], new SafetyContext());
        self::assertSame('1', $changes[0]->getValue());
    }

    public function testModulesThatCallOutAreNamed(): void
    {
        $project = sys_get_temp_dir() . '/calls-' . bin2hex(random_bytes(6));
        mkdir($project . '/app/code/Acme/Erp/etc', 0700, true);
        mkdir($project . '/app/code/Acme/Quiet/etc', 0700, true);
        file_put_contents($project . '/app/code/Acme/Erp/etc/module.xml', '<config/>');
        file_put_contents($project . '/app/code/Acme/Quiet/etc/module.xml', '<config/>');
        file_put_contents($project . '/app/code/Acme/Erp/Sync.php', '<?php $c = curl_init($url); mail($to, $s, $b);');
        file_put_contents($project . '/app/code/Acme/Quiet/Model.php', '<?php $this->mail($x); Foo::mail($y);');

        $lines = (new OutsideCallScanner())->scan($project);
        exec('rm -rf ' . escapeshellarg($project));

        self::assertSame(['app/code/Acme/Erp: sends mail by itself, calls web addresses'], $lines);
    }

    private function entry(string $path, string $value): SettingEntry
    {
        $entry = new SettingEntry();

        return $entry->setScope('default')->setScopeKey('0')->setPath($path)->setValue($value)->setLocked(false);
    }
}
