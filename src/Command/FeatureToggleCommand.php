<?php

namespace RiderSquare\FeatureFlagBundle\Command;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'feature:toggle', description: 'Active ou désactive un feature flag')]
final class FeatureToggleCommand
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Nom du flag')] string $name,
        #[Argument('on ou off')] string $state,
        #[Option('Scope concerné')] string $scope = FeatureManager::DEFAULT_SCOPE,
    ): int {
        if (!\in_array($state, ['on', 'off'], true)) {
            $io->error('Le second argument doit être "on" ou "off".');

            return Command::INVALID;
        }

        try {
            $this->features->set($name, 'on' === $state, $scope);
        } catch (\InvalidArgumentException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(sprintf('[%s] %s => %s', $scope, $name, strtoupper($state)));

        return Command::SUCCESS;
    }
}
