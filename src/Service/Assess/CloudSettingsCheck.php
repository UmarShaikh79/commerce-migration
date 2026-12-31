<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;

/**
 * Commerce Cloud can set store settings through variables of its own files. Another host does not read them,
 * so each is listed; only the names are read into the report.
 */
class CloudSettingsCheck
{
    private const RULE = 'settings.cloud.export';

    private const FILES = ['.magento.app.yaml', '.magento.env.yaml'];

    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $root The Commerce project.
     * @return AssessFinding[] One for each setting named by a variable.
     */
    public function execute(string $root): array
    {
        $findings = [];
        foreach (self::FILES as $name) {
            if (!is_file($root . '/' . $name)) {
                continue;
            }

            preg_match_all('/\bCONFIG__[A-Z0-9_]+/', (string) file_get_contents($root . '/' . $name), $matches);
            foreach (array_unique($matches[0]) as $variable) {
                $findings[$variable] = $this->findingFactory->create(self::RULE, $variable, 'set in ' . $name);
            }
        }

        return array_values($findings);
    }
}
