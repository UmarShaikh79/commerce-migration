<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Command;

use CommerceMigration\Exception\PatchException;
use CommerceMigration\Service\Security\PatchCheckService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/migrate security <store> --patches=<folder>
 */
class SecurityCommand extends Command
{
    /** @var \CommerceMigration\Service\Security\PatchCheckService */
    private PatchCheckService $patchCheck;

    public function __construct(PatchCheckService $patchCheck)
    {
        parent::__construct('security');
        $this->patchCheck = $patchCheck;
    }

    protected function configure(): void
    {
        $this->setDescription('Check that the new store has every security patch in a folder, and apply the missing.');
        $this->addArgument('store', InputArgument::REQUIRED, 'The new store, after composer install.');
        $this->addOption('patches', null, InputOption::VALUE_REQUIRED, 'Folder with the published *.patch files.');
        $this->addOption('apply', null, InputOption::VALUE_NONE, 'Apply what is missing.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $results = $this->patchCheck->execute(
                (string) $input->getArgument('store'),
                (string) $input->getOption('patches'),
                (bool) $input->getOption('apply')
            );
        } catch (PatchException $exception) {
            $output->writeln('<error>' . $exception->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $open = 0;
        foreach ($results as $result) {
            $output->writeln(sprintf('%-14s %s', $result->getState(), $result->getName()));
            if ($result->getReason() !== '') {
                $output->writeln('               ' . $result->getReason());
            }

            $open += $result->isSettled() ? 0 : 1;
        }

        if ($open > 0) {
            $output->writeln('<error>' . $open . ' patch(es) not in the store. It must not go live.</error>');

            return Command::FAILURE;
        }

        $output->writeln('Every supplied patch is in the store. Run this again after each composer install.');

        return Command::SUCCESS;
    }
}
