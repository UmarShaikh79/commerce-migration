<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Apply\ApplyPatchService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate apply: puts the patches you approve on a new branch.
 */
class ApplyCommand extends Command
{
    private ApplyPatchService $applyPatches;

    public function __construct(ApplyPatchService $applyPatches)
    {
        parent::__construct('apply');
        $this->applyPatches = $applyPatches;
    }

    protected function configure(): void
    {
        $this->setDescription('Put approved patches on a new branch of the project. The current branch is not changed.');
        $this->addArgument('project', InputArgument::REQUIRED, 'A git copy of the project.');
        $this->addArgument('patches', InputArgument::REQUIRED, 'The patches folder of a code run.');
        $only = 'Apply only patches whose name holds this. Repeat for more.';
        $this->addOption('only', null, InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY, $only, []);
        $this->addOption('branch', null, InputOption::VALUE_REQUIRED, 'Name of the new branch.');
        $this->addOption('compile', null, InputOption::VALUE_NONE, 'Run setup:di:compile on the result.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $branch = (string) $input->getOption('branch');
        try {
            $passed = $this->applyPatches->execute(
                (string) $input->getArgument('project'),
                (string) $input->getArgument('patches'),
                (array) $input->getOption('only'),
                $branch === '' ? 'migration/patches-' . date('Ymd-His') : $branch,
                (bool) $input->getOption('compile'),
                fn (string $line) => $output->writeln($line)
            );
        } catch (PatchException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        return $passed ? Command::SUCCESS : Command::FAILURE;
    }
}
