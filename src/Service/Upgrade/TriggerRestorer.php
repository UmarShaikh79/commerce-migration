<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Upgrade\TriggerResource;

/**
 * commerce.dependency.trigger: conversion drops the change-log triggers, and a reindex does not bring them back.
 */
class TriggerRestorer
{
    /**
     * @param TriggerResource $resource
     * @param callable $magento Runs one bin/magento command, given as its arguments.
     * @param string[] $tableless Views that watch no table, so no trigger is expected for them.
     * @return CheckResult
     */
    public function execute(TriggerResource $resource, callable $magento, array $tableless = []): CheckResult
    {
        $indexers = $resource->scheduledIndexers();
        if ($indexers !== []) {
            // Switching the mode off and on again is how Magento creates them.
            $magento(['indexer:set-mode', 'realtime', ...$indexers]);
            $magento(['indexer:set-mode', 'schedule', ...$indexers]);
        }

        $statements = implode("\n", $resource->triggerStatements());
        $failures = [];
        foreach (array_diff($indexers, $tableless) as $indexer) {
            if (!str_contains($statements, $indexer . '_cl')) {
                $failures[] = $indexer . ': updates on schedule and has no trigger';
            }
        }

        $result = new CheckResult();
        $result->setName('Triggers');
        $result->setSummary(count($indexers) . ' scheduled indexers');
        $result->setFailures($failures);

        return $result;
    }
}
