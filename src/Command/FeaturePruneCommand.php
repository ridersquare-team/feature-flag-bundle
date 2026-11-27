<?php

namespace RiderSquare\FeatureFlagBundle\Command;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'feature:prune', description: 'Supprime l\'état des flags dont la classe n\'existe plus')]
final class FeaturePruneCommand
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option('Affiche les entrées orphelines sans rien supprimer')] bool $dryRun = false,
        #[Option('Ne pas demander de confirmation', shortcut: 'f')] bool $force = false,
    ): int {
        $orphans = $this->features->orphans();

        if ([] === $orphans) {
            $io->success('Aucune entrée orpheline.');

            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($orphans as $scope => $names) {
            foreach ($names as $name) {
                $rows[] = [$scope, $name];
            }
        }

        $io->table(['Scope', 'Flag orphelin'], $rows);

        if ($dryRun) {
            $io->note(sprintf('%d entrée(s) seraient supprimées (--dry-run).', \count($rows)));

            return Command::SUCCESS;
        }

        if (!$force && !$io->confirm(sprintf('Supprimer ces %d entrée(s) ?', \count($rows)), false)) {
            $io->writeln('Annulé.');

            return Command::SUCCESS;
        }

        $count = $this->features->prune();

        $io->success(sprintf('%d entrée(s) orpheline(s) supprimée(s).', $count));

        return Command::SUCCESS;
    }
}
