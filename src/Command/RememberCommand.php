<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\BoundaryException;
use CommerceMigration\Service\Code\FailureMemory;
use CommerceMigration\Service\Code\MemoryLocator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate remember: a person confirms the changes they read and merged, so later runs may use them again.
 */
class RememberCommand extends Command
{
    private MemoryLocator $locator;

    public function __construct(MemoryLocator $locator)
    {
        parent::__construct('remember');
        $this->locator = $locator;
    }

    protected function configure(): void
    {
        $this->setDescription('Confirm the merged changes of a project, so a later "code" run can use them again.');
        $this->addArgument('project', InputArgument::REQUIRED, 'The project, with the changes you accept merged.');
        $this->addOption('memory', null, InputOption::VALUE_REQUIRED, 'The memory file, if "code" was given one.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $root = realpath((string) $input->getArgument('project'));
        if (!is_dir((string) $root)) {
            $output->writeln('<error>No such project folder.</error>');

            return Command::FAILURE;
        }

        try {
            $path = $this->locator->locate($root, (string) $input->getOption('memory'));
            $confirmed = (new FailureMemory($path))->confirm($root);
        } catch (BoundaryException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $output->writeln('Confirmed ' . $confirmed . ' changes. Files you changed by hand are not counted.');
        $output->writeln('Memory file: ' . $path . (is_file($path) ? '' : ' (there is none yet)'));

        return Command::SUCCESS;
    }
}
