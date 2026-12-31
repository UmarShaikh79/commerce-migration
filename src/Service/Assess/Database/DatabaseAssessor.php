<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Database;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Data\Assess\DatabaseAssessment;
use CommerceMigration\Data\Assess\UsageItem;
use CommerceMigration\Data\Assess\VersionCounts;
use CommerceMigration\Mapper\Assess\UsageItemMapper;
use CommerceMigration\ResourceModel\Assess\DatabaseReaderInterface;
use CommerceMigration\Service\Assess\FindingFactory;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads staged content, Commerce data and the methods in use. Changes nothing.
 */
class DatabaseAssessor
{
    private const ROW_LIMIT = 100000;

    /** Open Source tables whose row_id is their own key and has nothing to do with staging. */
    private const OWN_ROW_ID = ['paypal_settlement_report_row'];

    private const STAGED = [
        'catalog_product_entity' => 'entity_id',
        'catalog_category_entity' => 'entity_id',
        'cms_page' => 'page_id',
        'cms_block' => 'block_id',
        'salesrule' => 'rule_id',
        'catalogrule' => 'rule_id',
    ];

    /** @var \CommerceMigration\Service\Assess\FindingFactory */
    private FindingFactory $findingFactory;

    /** @var \CommerceMigration\Mapper\Assess\UsageItemMapper */
    private UsageItemMapper $usageMapper;

    /** @var string */
    private string $componentsFile;

    public function __construct(FindingFactory $findingFactory, UsageItemMapper $usageMapper, string $componentsFile)
    {
        $this->findingFactory = $findingFactory;
        $this->usageMapper = $usageMapper;
        $this->componentsFile = $componentsFile;
    }

    /**
     * @param DatabaseReaderInterface $reader
     * @param int $now Unix time that decides which version is live.
     * @return DatabaseAssessment
     */
    public function execute(DatabaseReaderInterface $reader, int $now): DatabaseAssessment
    {
        $tables = $reader->tables();
        $findings = array_merge(
            $this->stagedFindings($reader, $now),
            $this->unknownRowIdFindings($reader),
            $this->duplicateKeyFindings($reader)
        );
        $usage = array_merge(
            [$this->size($reader)],
            $this->componentUsage($reader, $tables),
            $reader->paymentMethods(),
            $this->enabled($reader, 'payment', 'Payment methods switched on'),
            $reader->shippingCarriers(),
            $this->enabled($reader, 'carriers', 'Carriers switched on')
        );

        $assessment = new DatabaseAssessment();
        $assessment->setFindings($findings);
        $assessment->setUsage($usage);

        return $assessment;
    }

    /**
     * @return AssessFinding[]
     */
    private function stagedFindings(DatabaseReaderInterface $reader, int $now): array
    {
        $findings = [];
        $staged = array_intersect_key(self::STAGED, array_flip($reader->rowIdTables()));
        foreach ($staged as $table => $idColumn) {
            $counts = $reader->versionCounts($table, $idColumn, $now);
            $findings = array_merge($findings, $this->tableFindings($table, $counts));
        }

        return $findings;
    }

    /**
     * @return AssessFinding[]
     */
    private function tableFindings(string $table, VersionCounts $counts): array
    {
        $rekey = sprintf(
            '%d rows, %d ids, %d rows where row_id differs from the id',
            $counts->getRows(),
            $counts->getIds(),
            $counts->getMismatched()
        );
        $findings = [$this->findingFactory->create('database.row_id.rekey', $table, $rekey)];

        $checks = [
            'database.versions.remove' => [$counts->getNotLive(), 'rows that are not live now'],
            'commerce.versions.multiple' => [$counts->getMultipleLive(), 'ids with more than one live version'],
            'commerce.versions.none_live' => [$counts->getNoneLive(), 'ids with no live version'],
            'commerce.versions.future' => [$counts->getFuture(), 'versions that start later'],
        ];
        foreach ($checks as $rule => [$count, $meaning]) {
            if ($count === 0) {
                continue;
            }

            $findings[] = $this->findingFactory->create($rule, $table, $count . ' ' . $meaning);
        }

        return $findings;
    }

    /**
     * A row_id table is known when it is staged itself or keyed to a staged table.
     *
     * @return AssessFinding[]
     */
    private function unknownRowIdFindings(DatabaseReaderInterface $reader): array
    {
        $staged = array_keys(self::STAGED);
        $known = array_merge($staged, self::OWN_ROW_ID, $reader->rowIdChildren($staged));
        $findings = [];
        foreach (array_diff($reader->rowIdTables(), $known) as $table) {
            $findings[] = $this->findingFactory->create('database.preflight.unknown_row_id', $table);
        }

        return $findings;
    }

    /**
     * A restored or damaged database can hold rows its unique keys forbid, and a copy or upgrade stops on them.
     *
     * @return AssessFinding[]
     */
    private function duplicateKeyFindings(DatabaseReaderInterface $reader): array
    {
        $findings = [];
        foreach ($reader->uniqueKeys() as $key) {
            $count = $reader->duplicateCount($key);
            if ($count->getKeys() === 0) {
                continue;
            }

            $detail = sprintf(
                '%s: %d duplicated keys, %d extra rows',
                $key->getName(),
                $count->getKeys(),
                $count->getExtraRows()
            );
            $findings[] = $this->findingFactory->create('database.preflight.duplicate_key', $key->getTable(), $detail);
        }

        return $findings;
    }

    private function size(DatabaseReaderInterface $reader): UsageItem
    {
        $gigabytes = $reader->sizeInBytes() / 1024 ** 3;
        $value = sprintf('%.1f GB; conversion needs about %.1f GB free (estimate)', $gigabytes, $gigabytes * 3);

        return $this->item('Size', 'Database', $value);
    }

    /**
     * @param string[] $tables
     * @return UsageItem[] Component tables that hold rows.
     */
    private function componentUsage(DatabaseReaderInterface $reader, array $tables): array
    {
        $items = [];
        $components = Yaml::parseFile($this->componentsFile)['components'];
        foreach ($components as $component) {
            $blocker = $component['go_live_blocker'] ? ' (blocks go-live if in use)' : '';
            $section = 'Commerce data: ' . $component['id'] . $blocker;
            foreach ($this->matching($tables, $component['tables']) as $table) {
                $rows = $reader->countRows($table, self::ROW_LIMIT);
                if ($rows === 0) {
                    continue;
                }

                $value = $rows > self::ROW_LIMIT ? 'more than ' . self::ROW_LIMIT : (string) $rows;
                $items[] = $this->item($section, $table, $value);
            }
        }

        return $items;
    }

    /**
     * @param string[] $tables
     * @param string[] $patterns
     * @return string[]
     */
    private function matching(array $tables, array $patterns): array
    {
        $matches = [];
        foreach ($patterns as $pattern) {
            $found = array_filter($tables, fn (string $table): bool => fnmatch($pattern, $table));
            $matches = array_merge($matches, $found);
        }

        return array_values(array_unique($matches));
    }

    /**
     * @return UsageItem[]
     */
    private function enabled(DatabaseReaderInterface $reader, string $section, string $title): array
    {
        $items = [];
        foreach ($reader->enabledCodes($section) as $code) {
            $items[] = $this->item($title, $code, 'on');
        }

        return $items;
    }

    private function item(string $section, string $name, string $value): UsageItem
    {
        return $this->usageMapper->map(['section' => $section, 'name' => $name, 'value' => $value]);
    }
}
