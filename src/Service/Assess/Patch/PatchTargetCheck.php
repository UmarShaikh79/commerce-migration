<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Assess\Patch;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Service\Assess\FindingFactory;

/**
 * Tries each hotfix file against the Open Source project, without changing it.
 */
class PatchTargetCheck
{
    private FindingFactory $findingFactory;

    public function __construct(FindingFactory $findingFactory)
    {
        $this->findingFactory = $findingFactory;
    }

    /**
     * @param string $root The Commerce project.
     * @param string $target The Open Source project.
     * @param AssessFinding[] $findings
     * @return AssessFinding[]
     */
    public function execute(string $root, string $target, array $findings): array
    {
        $found = [];
        foreach ($findings as $finding) {
            $subject = (string) $finding->getSubject();
            if ($finding->getRuleId() !== 'dependencies.hotfix.drop' || !is_file($root . '/' . $subject)) {
                continue;
            }

            $patch = $root . '/' . $subject;
            // Its fix can be taken back out of the target, so the target has it.
            if ($this->applies($target, $patch, ['--reverse'])) {
                $found[] = $this->findingFactory->create('security.patch.included', $subject, 'already in the target');
                continue;
            }

            $applies = $this->applies($target, $patch, []);
            $found[] = $applies
                ? $this->findingFactory->create('security.patch.needed', $subject, 'applies; the target lacks it')
                : $this->findingFactory->create('dependencies.patch.check', $subject, 'does not apply to the target');
        }

        return $found;
    }

    private function applies(string $target, string $patch, array $options): bool
    {
        $command = ['git', 'apply', '--check', ...$options, $patch];
        // Inside a larger repository git would skip the files and call that success.
        $environment = getenv();
        $environment['GIT_CEILING_DIRECTORIES'] = dirname((string) realpath($target));
        $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $target, $environment);
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);

        return proc_close($process) === 0;
    }
}
