<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Database;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\UsageItem;
use CommerceMigration\Service\Assess\FindingFactory;

/**
 * payment.missing and shipping.missing: a method the store has switched on and the new project cannot offer.
 */
class MissingMethodCheck
{
    private const SECTIONS = [
        'Payment methods switched on' => ['payment', 'payment.missing'],
        'Carriers switched on' => ['carriers', 'shipping.missing'],
    ];

    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $target The Open Source project with the vendor packages meant to go with it.
     * @param UsageItem[] $usage
     * @return AssessFinding[]
     */
    public function execute(string $target, array $usage): array
    {
        $findings = [];
        $declared = [];
        foreach ($usage as $item) {
            [$section, $rule] = self::SECTIONS[$item->getSection()] ?? ['', ''];
            if ($section === '') {
                continue;
            }

            $declared[$section] ??= $this->declared($target, $section);
            $code = (string) $item->getName();
            if (!isset($declared[$section][$code])) {
                $findings[] = $this->findingFactory->create($rule, $code, 'switched on, and no module declares it');
            }
        }

        return $findings;
    }

    private function declared(string $target, string $section): array
    {
        $codes = [];
        $files = array_merge(
            glob($target . '/app/code/*/*/etc/config.xml') ?: [],
            glob($target . '/vendor/*/*/etc/config.xml') ?: [],
            glob($target . '/vendor/*/*/src/etc/config.xml') ?: []
        );
        foreach ($files as $file) {
            $xml = simplexml_load_string((string) file_get_contents($file));
            foreach ($xml === false ? [] : ($xml->xpath('/config/default/' . $section . '/*') ?: []) as $method) {
                $codes[$method->getName()] = true;
            }
        }

        return $codes;
    }
}
