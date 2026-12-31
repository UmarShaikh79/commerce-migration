<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Custom;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\Edition;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\ProjectFiles;

/**
 * Looks in app/code and app/design for staging keys and Commerce references.
 */
class CustomCodeAssessor
{
    private const EXTENSIONS = ['php', 'phtml', 'xml', 'json', 'graphqls'];
    private const KEY_PATTERN = '#\brow_id\b|\b[gs]etRowId\b|\bupdated_in\b#';
    private const REFERENCE_PATTERN = '#\bMagento(?:_|\\\\{1,2})([A-Za-z0-9]+)|magento/module-([a-z0-9-]+)#';

    /** Commerce features the tool has a component for. A module belongs to one when its name starts so. */
    private const FEATURES = [
        'AdminGws', 'AdvancedSalesRule', 'B2b', 'Banner', 'CatalogEvent', 'CatalogPermissions',
        'Company', 'CustomAttributeManagement', 'CustomerBalance', 'CustomerCustomAttributes', 'CustomerSegment',
        'GiftCard', 'GiftRegistry', 'GiftWrapping', 'Invitation', 'Logging', 'MultipleWishlist', 'NegotiableQuote',
        'PurchaseOrder', 'Reminder', 'RequisitionList', 'Reward', 'Rma', 'SalesArchive', 'ScheduledImportExport',
        'SharedCatalog', 'Support', 'TargetRule', 'VersionsCms', 'VisualMerchandiser',
    ];

    /** @var \CommerceMigration\Service\Assess\ProjectFiles */
    private ProjectFiles $files;

    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    public function __construct(ProjectFiles $files, FindingFactory $findingFactory)
    {
        $this->files = $files;
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $root
     * @param Edition $edition
     * @return AssessFinding[]
     */
    public function execute(string $root, Edition $edition): array
    {
        $keys = [];
        $used = [];
        $declared = [];
        foreach ($this->files->list($root, 'app/code') as $path) {
            if (!$this->isScanned($path)) {
                continue;
            }

            $module = implode('/', array_slice(explode('/', $path), 2, 2));
            foreach ($this->lines($root, $path) as $index => $line) {
                $location = $path . ':' . ($index + 1);
                $this->collectKey($keys, $module, $path, $location, $line);
                $names = $this->commerceNames($line, $edition);
                if ($names === []) {
                    continue;
                }

                if ($this->isDeclaration($path)) {
                    $this->collect($declared, $module, $names, $location);
                    continue;
                }

                $this->collect($used, $module, $names, $location);
            }
        }

        $unused = array_diff_key($declared, $used);

        return array_merge(
            $this->keyFindings($keys),
            $this->usageFindings($used),
            $this->findings('custom.dependency.unused', $unused),
            $this->portFindings($root),
            $this->findings('custom.theme.override', $this->themeOverrides($root, $edition))
        );
    }

    /**
     * Own payment methods, shipping carriers and web API routes: the parts a person must try on the new store.
     *
     * @return AssessFinding[]
     */
    private function portFindings(string $root): array
    {
        $found = [];
        foreach ($this->files->list($root, 'app/code') as $path) {
            if (preg_match('#^app/code/([^/]+/[^/]+)/etc/(config|webapi)\.xml$#', $path, $part) !== 1) {
                continue;
            }

            $xml = simplexml_load_string($this->files->read($root, $path), \SimpleXMLElement::class, LIBXML_NOERROR);
            if ($xml === false) {
                continue;
            }

            [, $module, $file] = $part;
            if ($file === 'webapi') {
                $this->collectPort($found, 'integration.custom.port', $module, $xml->xpath('//route/@url'), $path);
                continue;
            }

            $methods = $xml->xpath('/config/default/payment/*[model]');
            $this->collectPort($found, 'payment.custom.port', $module, $methods, $path);
            $carriers = $xml->xpath('/config/default/carriers/*[model]');
            $this->collectPort($found, 'shipping.custom.port', $module, $carriers, $path);
        }

        return $this->keyFindings($found);
    }

    /**
     * @param array $found Rule => module => names and locations.
     * @param \SimpleXMLElement[]|false|null $nodes Route addresses, or the settings of each method.
     */
    private function collectPort(array &$found, string $rule, string $module, $nodes, string $path): void
    {
        foreach ($nodes ?: [] as $node) {
            $name = $rule === 'integration.custom.port' ? (string) $node : $node->getName();
            $found[$rule][$module]['names'][] = $name;
            $found[$rule][$module]['locations'] = [$path];
        }
    }

    private function isScanned(string $path): bool
    {
        if (str_contains($path, '/Test/')) {
            return false;
        }

        return in_array(pathinfo($path, PATHINFO_EXTENSION), self::EXTENSIONS, true);
    }

    /**
     * @return string[]
     */
    private function lines(string $root, string $path): array
    {
        return explode("\n", $this->files->read($root, $path));
    }

    private function isDeclaration(string $path): bool
    {
        if (str_ends_with($path, '/etc/module.xml')) {
            return true;
        }

        return str_ends_with($path, '/composer.json');
    }

    /**
     * @return string[] Commerce and B2B module names on this line.
     */
    private function commerceNames(string $line, Edition $edition): array
    {
        preg_match_all(self::REFERENCE_PATTERN, $line, $matches, PREG_SET_ORDER);
        $names = [];
        foreach ($matches as $match) {
            $names[] = isset($match[2]) ? str_replace('-', '', ucwords($match[2], '-')) : $match[1];
        }

        return array_values(array_intersect($names, $edition->getCommerceModules()));
    }

    private function collectKey(array &$keys, string $module, string $path, string $location, string $line): void
    {
        if (preg_match(self::KEY_PATTERN, $line) !== 1) {
            return;
        }

        $rule = $this->keyRule($path);
        $keys[$rule][$module]['locations'][] = $location;
        $keys[$rule][$module]['names'] ??= [];
    }

    private function keyRule(string $path): string
    {
        if (str_ends_with($path, '/etc/db_schema.xml')) {
            return 'custom.schema.reference';
        }

        if (str_contains($path, '/Setup/')) {
            return 'custom.setup.patch';
        }

        return 'custom.key.link_field';
    }

    /**
     * @param array $found Module => names and locations.
     * @param string $module
     * @param string[] $names
     * @param string $location
     */
    private function collect(array &$found, string $module, array $names, string $location): void
    {
        $known = $found[$module]['names'] ?? [];
        $found[$module]['names'] = array_values(array_unique(array_merge($known, $names)));
        $found[$module]['locations'][] = $location;
    }

    /**
     * @return AssessFinding[]
     */
    private function keyFindings(array $keys): array
    {
        $findings = [];
        foreach ($keys as $rule => $modules) {
            $findings = array_merge($findings, $this->findings($rule, $modules));
        }

        return $findings;
    }

    /**
     * A module gets a rule for each kind of feature it names: staging, one with a component, or unknown.
     *
     * @return AssessFinding[]
     */
    private function usageFindings(array $used): array
    {
        $byRule = ['custom.staging' => [], 'custom.module.disable' => [], 'custom.unknown' => []];
        foreach ($used as $module => $entry) {
            foreach ($entry['names'] as $name) {
                $rule = $this->usageRule($name);
                $byRule[$rule][$module]['names'][] = $name;
                $byRule[$rule][$module]['locations'] = $entry['locations'];
            }
        }

        $findings = [];
        foreach ($byRule as $rule => $modules) {
            $findings = array_merge($findings, $this->findings($rule, $modules));
        }

        return $findings;
    }

    private function usageRule(string $name): string
    {
        if (str_ends_with($name, 'Staging')) {
            return 'custom.staging';
        }

        foreach (self::FEATURES as $feature) {
            if (str_starts_with($name, $feature)) {
                return 'custom.module.disable';
            }
        }

        return 'custom.unknown';
    }

    /**
     * @return AssessFinding[]
     */
    private function findings(string $rule, array $modules): array
    {
        $findings = [];
        foreach ($modules as $module => $entry) {
            $names = $entry['names'];
            sort($names);
            $detail = implode(', ', $names);
            $findings[] = $this->findingFactory->create($rule, (string) $module, $detail, $entry['locations']);
        }

        return $findings;
    }

    /**
     * @return array Theme => names and locations.
     */
    private function themeOverrides(string $root, Edition $edition): array
    {
        $themes = [];
        foreach ($this->files->list($root, 'app/design') as $path) {
            if (preg_match('#^app/design/[^/]+/([^/]+/[^/]+)/Magento_([A-Za-z0-9]+)/#', $path, $match) !== 1) {
                continue;
            }

            if (!in_array($match[2], $edition->getCommerceModules(), true)) {
                continue;
            }

            $this->collect($themes, $match[1], [$match[2]], $path);
        }

        return $themes;
    }
}
