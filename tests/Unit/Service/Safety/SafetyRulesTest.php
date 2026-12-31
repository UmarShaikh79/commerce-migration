<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Safety;

use CommerceMigration\Data\Safety\SafetyContext;
use CommerceMigration\Mapper\Safety\SettingEntryMapper;
use CommerceMigration\Service\Safety\EmailRule;
use CommerceMigration\Service\Safety\EndpointRule;
use CommerceMigration\Service\Safety\OutsideAddress;
use CommerceMigration\Service\Safety\PaymentRule;
use CommerceMigration\Service\Safety\SafetyRuleInterface;
use CommerceMigration\Service\Safety\ScriptRule;
use CommerceMigration\Service\Safety\UrlRule;
use PHPUnit\Framework\TestCase;

/**
 * Each safety rule changes what reaches outside, and nothing else.
 */
class SafetyRulesTest extends TestCase
{
    public function testEmailIsOffInEveryScopeAndAddedWhenMissing(): void
    {
        self::assertSame(
            ['websites 1 system/smtp/disable=1', 'default 0 system/smtp/disable=1'],
            $this->changes(new EmailRule(), [['websites', '1', 'system/smtp/disable', '0']])
        );
        self::assertSame([], $this->changes(new EmailRule(), [['default', '0', 'system/smtp/disable', '1']]));
    }

    public function testOnlyOfflinePaymentsStayOn(): void
    {
        $rule = new PaymentRule(['checkmo']);
        $changes = $this->changes($rule, [['default', '0', 'payment/gateway/active', '1']], ['gateway', 'checkmo']);

        self::assertSame(['default 0 payment/gateway/active=0'], $changes);
    }

    public function testOutsideAddressesAreClearedAndLocalOnesKept(): void
    {
        $rule = new EndpointRule(new OutsideAddress(), [], ['^catalog/search/\\w+_server_hostname$' => 'localhost']);
        $changes = $this->changes($rule, [
            ['default', '0', 'erp/general/api_url', 'https://erp.example.com/v1'],
            ['default', '0', 'crm/ftp/host', 'ftp.example.com'],
            ['default', '0', 'catalog/search/opensearch_server_hostname', 'search.example.com'],
            ['default', '0', 'design/head/includes', '<script src="https://cdn.example.com/a.js"></script>'],
            ['default', '0', 'local/service/url', 'http://127.0.0.1:9000/'],
            ['default', '0', 'local/service/host', 'search.test'],
            ['default', '0', 'some/list/server', '2'],
            ['default', '0', 'general/store_information/name', 'Shop'],
            ['default', '0', 'web/unsecure/base_url', 'https://shop.example.com/'],
        ]);

        self::assertSame([
            'default 0 erp/general/api_url=',
            'default 0 crm/ftp/host=',
            'default 0 catalog/search/opensearch_server_hostname=localhost',
        ], $changes);
    }

    public function testTextWithALinkIsListedAndNotCleared(): void
    {
        $entry = (new SettingEntryMapper())->map([
            'scope' => 'default',
            'scope_id' => '0',
            'path' => 'design/head/includes',
            'value' => '<a href="https://partner.example.com/">Partner</a>',
        ]);

        self::assertSame(['design/head/includes'], (new EndpointRule(new OutsideAddress(), [], []))->leftAlone([$entry]));
    }

    public function testOnlyScriptsThatReachOutsideAreRemoved(): void
    {
        $library = '<script src="https://code.jquery.com/jquery.js"></script>';
        $own = '<script>window.shop = 1; // start</script>';
        $tracker = '<script>s.src="//tags.example.com/t.js";</script><script src="https://chat.example.com/w.js" />';
        $link = '<a href="https://partner.example.com/">Partner</a>';
        $rule = new ScriptRule(new OutsideAddress(), ['code.jquery.com']);

        self::assertSame(
            ['default 0 design/head/includes=' . $library . $own . $link],
            $this->changes($rule, [['default', '0', 'design/head/includes', $library . $tracker . $own . $link]])
        );
    }

    public function testAnEncryptedAddressIsFoundByItsReadableForm(): void
    {
        $row = ['scope' => 'default', 'scope_id' => '0', 'path' => 'erp/general/url', 'value' => '0:3:c2VjcmV0'];
        $entry = (new SettingEntryMapper())->map($row);
        $entry->setPlain('https://erp.example.com/v1');
        $changes = (new EndpointRule(new OutsideAddress(), [], []))->changes([$entry], new SafetyContext());

        self::assertCount(1, $changes);
        self::assertSame('', $changes[0]->getValue());
    }

    public function testEveryBaseUrlBecomesTheTestOne(): void
    {
        $changes = $this->changes(new UrlRule(), [
            ['stores', '2', 'web/secure/base_url', 'https://shop.example.com/'],
            ['default', '0', 'web/cookie/cookie_domain', '.example.com'],
            ['default', '0', 'web/unsecure/base_media_url', 'https://cdn.example.com/media/'],
        ]);

        self::assertContains('stores 2 web/secure/base_url=http://localhost/', $changes);
        self::assertContains('default 0 web/secure/base_url=http://localhost/', $changes);
        self::assertContains('default 0 web/cookie/cookie_domain=', $changes);
        self::assertContains('default 0 web/unsecure/base_media_url=', $changes);
        self::assertContains('default 0 admin/url/use_custom=0', $changes);
    }

    /**
     * @return string[] "scope key path=value" for each change.
     */
    private function changes(SafetyRuleInterface $rule, array $rows, array $codes = []): array
    {
        $mapper = new SettingEntryMapper();
        $entries = [];
        foreach ($rows as [$scope, $key, $path, $value]) {
            $entries[] = $mapper->map(['scope' => $scope, 'scope_id' => $key, 'path' => $path, 'value' => $value]);
        }

        $context = new SafetyContext();
        $context->setBaseUrl('http://localhost/')->setPaymentCodes($codes);

        return array_map(
            static fn ($change): string => $change->getEntry()->getScope() . ' ' . $change->getEntry()->getScopeKey()
                . ' ' . $change->getEntry()->getPath() . '=' . $change->getValue(),
            $rule->changes($entries, $context)
        );
    }
}
