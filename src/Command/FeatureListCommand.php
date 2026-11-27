<?php

namespace RiderSquare\FeatureFlagBundle\Command;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'feature:list', description: 'Liste les feature flags et leur statut')]
final class FeatureListCommand
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument('Scope à afficher (défaut : all)')] ?string $scope = null,
    ): int {
        $scopes = $this->features->scopes();

        if (null === $scope) {
            $scope = $input->isInteractive() && \count($scopes) > 1
                ? $io->choice('Select a scope', $scopes, FeatureManager::DEFAULT_SCOPE)
                : FeatureManager::DEFAULT_SCOPE;
        }

        $flags = $this->features->all($scope);

        if ([] === $flags) {
            $io->warning('Aucun feature flag défini.');

            return Command::SUCCESS;
        }

        $io->writeln(sprintf('<info>Features for scope: %s</info>', $scope));

        $rows = [];
        foreach ($flags as $name => $flag) {
            $rows[] = [
                $name,
                (new \ReflectionClass($flag['class']))->getShortName(),
                $flag['enabled']
                    ? '<fg=green>✓ active</>'
                    : '<fg=red>✗ inactive</>',
            ];
        }

        $io->table(['Feature Name', 'Class', 'Status'], $rows);

        return Command::SUCCESS;
    }
}
