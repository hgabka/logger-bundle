<?php

namespace Hgabka\LoggerBundle\Command;

use Hgabka\LoggerBundle\Helper\LogPurger;
use Hgabka\UtilsBundle\Attribute\AsCronJob;
use LogicException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'hgabka:logger:purge', description: 'Deletes the log rows older than the configured retention time')]
#[AsCronJob(schedule: '40 3 * * *', description: 'hgabka_logger.cron.purge', title: 'hgabka_logger.cron.purge_title')]
class PurgeLogsCommand extends Command
{
    public function __construct(private readonly LogPurger $purger)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only count the rows that would be deleted');
    }

    /**
     * @throws LogicException
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->purger->isConfigured()) {
            $output->writeln('No retention time is configured (hgabka_logger.retention), nothing is deleted.');

            return self::SUCCESS;
        }

        $dryRun = (bool) $input->getOption('dry-run');

        foreach ($this->purger->purge($dryRun) as $log => $count) {
            $output->writeln(sprintf('%s: %d %s', $log, $count, $dryRun ? 'would be deleted' : 'deleted'));
        }

        return self::SUCCESS;
    }
}
