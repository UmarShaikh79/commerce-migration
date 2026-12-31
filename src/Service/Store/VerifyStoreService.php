<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Store;

use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\ResourceModel\Store\StoreDatabase;

/**
 * Checks the upgraded store as a whole. Optional inputs add checks; without them a layer is left out.
 */
class VerifyStoreService
{
    private ContentClassReader $contentClassReader;

    private ProjectClassFinder $classFinder;

    private ExtensionReader $extensionReader;

    private PageFetcher $pageFetcher;

    public function __construct(
        ContentClassReader $contentClassReader,
        ProjectClassFinder $classFinder,
        ExtensionReader $extensionReader,
        PageFetcher $pageFetcher
    ) {
        $this->contentClassReader = $contentClassReader;
        $this->classFinder = $classFinder;
        $this->extensionReader = $extensionReader;
        $this->pageFetcher = $pageFetcher;
    }

    /**
     * @param StoreDatabase $upgraded
     * @param string $project The Open Source project.
     * @param StoreDatabase|null $original The old store's database.
     * @param string $oldProject The old store's code, or empty.
     * @param string $url Local address of the upgraded store, or empty.
     * @return CheckResult[]
     */
    public function execute(
        StoreDatabase $upgraded,
        string $project,
        ?StoreDatabase $original,
        string $oldProject,
        string $url
    ): array {
        $results = [
            $this->result('Indexers', 'no indexer worse than before', $this->indexers($upgraded, $original)),
            $this->result(AcceptedGaps::CLASSES, 'classes named by attributes and content', $this->classes(
                $upgraded,
                $project
            )),
        ];
        if ($original !== null) {
            $results[] = $this->result('Prices', 'price index rows per website', $this->prices($original, $upgraded));
        }

        if ($oldProject !== '') {
            $results[] = $this->result(AcceptedGaps::EXTENSIONS, 'every extension of the old store', $this->extensions(
                $oldProject,
                $project
            ));
        }

        if ($url !== '') {
            $results[] = $this->result('Pages', 'home, a category and a product open', $this->pages($upgraded, $url));
        }

        return $results;
    }

    private function indexers(StoreDatabase $upgraded, ?StoreDatabase $original): array
    {
        $before = $original === null ? [] : $original->invalidIndexers();
        $worse = array_values(array_diff($upgraded->invalidIndexers(), $before));

        return array_map(static fn (string $id): string => $id . ' is not valid', $worse);
    }

    private function classes(StoreDatabase $upgraded, string $project): array
    {
        $named = array_merge(
            $upgraded->attributeClasses(),
            $this->contentClassReader->execute($upgraded->contentWithBlocks())
        );
        $missing = $this->classFinder->missing($project, array_values(array_unique($named)));

        return array_map(static fn (string $class): string => $class . AcceptedGaps::CLASS_GONE, $missing);
    }

    private function prices(StoreDatabase $original, StoreDatabase $upgraded): array
    {
        $before = $original->priceRows();
        $after = $upgraded->priceRows();
        $failures = [];
        foreach (array_keys($before + $after) as $website) {
            $expected = (int) ($before[$website] ?? 0);
            $found = (int) ($after[$website] ?? 0);
            if ($expected !== $found) {
                $failures[] = "website $website had $expected price rows and has $found";
            }
        }

        return $failures;
    }

    private function extensions(string $oldProject, string $project): array
    {
        $missing = array_diff(
            $this->extensionReader->execute($oldProject),
            $this->extensionReader->execute($project)
        );

        return array_values(array_map(static fn (string $name): string => $name . AcceptedGaps::EXTENSION_GONE, $missing));
    }

    private function pages(StoreDatabase $upgraded, string $url): array
    {
        $this->pageFetcher->assertLocal($url);
        $failures = [];
        foreach ($upgraded->samplePaths() as $path) {
            $problem = $this->pageFetcher->problem(rtrim($url, '/') . '/' . $path);
            if ($problem !== '') {
                $failures[] = '/' . $path . ' ' . $problem;
            }
        }

        return $failures;
    }

    private function result(string $name, string $summary, array $failures): CheckResult
    {
        $result = new CheckResult();

        return $result->setName($name)->setSummary($summary)->setFailures($failures);
    }
}
