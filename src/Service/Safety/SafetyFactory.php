<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

use CommerceMigration\Mapper\Safety\SettingEntryMapper;
use Symfony\Component\Yaml\Yaml;

/**
 * Puts the safety rules together.
 */
class SafetyFactory
{
    public function create(string $toolDir): SafetyService
    {
        $config = Yaml::parseFile($toolDir . '/config/safety.yaml');

        $address = new OutsideAddress();

        return new SafetyService(new ProjectConfiguration(new SettingEntryMapper()), new SecretReader(), [
            new EmailRule(),
            new PaymentRule($config['offline_payment_methods']),
            new ScriptRule($address, $config['library_hosts']),
            new EndpointRule($address, $config['switched_off'], $config['replacements']),
            new UrlRule(),
            new TestCheckoutRule($config['test_checkout']),
        ], new TableSecretRule(
            $config['secret_columns'],
            $config['destination_columns'],
            $config['sign_in_tables']
        ), new OutsideCallScanner());
    }
}
