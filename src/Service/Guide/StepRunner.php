<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Guide;

/**
 * The command line of each step, built from the paths the run was set up with.
 */
class StepRunner
{
    private const APPROVALS = ['--approve-removals', '--approve-drops', '--approve-classes'];

    /**
     * @return array<string, string|bool> Arguments of the step's command.
     */
    public function arguments(string $step, array $settings, string $runDir): array
    {
        $status = $runDir . '/status.yaml';
        $value = static fn (string $key): string => (string) ($settings[$key] ?? '');
        $all = [
            'assess' => ['project' => $value('project'), '--output' => "$runDir/assess"],
            'code' => ['project' => $value('project'), '--output' => "$runDir/code", '--target' => $value('target')],
            'copy' => [
                '--source' => $value('source'),
                '--copy' => $value('copy'),
                '--mysql-path' => $value('mysql_path'),
                '--status' => $status,
                '--output' => "$runDir/copy",
            ],
            'convert' => [
                '--copy' => $value('copy'),
                '--open-source' => $value('target'),
                '--definitions' => $value('definitions'),
                '--status' => $status,
                '--output' => "$runDir/convert",
            ],
            'upgrade' => [
                '--from' => $value('copy'),
                '--to' => $value('new'),
                '--project' => $value('target'),
                '--mysql-path' => $value('mysql_path'),
                '--base-url' => $value('address'),
                '--status' => $status,
            ],
            'components' => ['--from' => $value('copy'), '--accept' => $value('accept'), '--status' => $status],
            'verify-store' => [
                '--from' => $value('copy'),
                '--to' => $value('new'),
                '--project' => $value('target'),
                '--original' => $value('source'),
                '--old-project' => $value('project'),
                '--accept' => $value('accept'),
                '--status' => $status,
            ],
        ];

        return array_filter($all[$step], static fn (string $argument): bool => $argument !== '');
    }

    /**
     * @param string $printed What the step printed.
     * @param array $arguments What it ran with.
     * @return string The approval the step asked for and did not have, or nothing.
     */
    public function approvalAsked(string $printed, array $arguments): string
    {
        foreach (self::APPROVALS as $approval) {
            if (str_contains($printed, $approval) && !isset($arguments[$approval])) {
                return $approval;
            }
        }

        return '';
    }
}
