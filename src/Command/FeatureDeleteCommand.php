<?php

namespace RiderSquare\FeatureFlagBundle\Command;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(name: 'feature:delete', description: 'Supprime un feature flag (classe et état)')]
final class FeatureDeleteCommand
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly string $directory,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Nom du flag')] string $name,
        #[Option('Ne pas demander de confirmation', shortcut: 'f')] bool $force = false,
    ): int {
        $flag = $this->features->all()[$name] ?? null;

        if (null === $flag) {
            $io->error(sprintf('Feature "%s" inconnue.', $name));

            return Command::FAILURE;
        }

        $file = (new \ReflectionClass($flag['class']))->getFileName();
        $root = realpath($this->directory);

        // Sécurité : on ne supprime que des fichiers situés dans le dossier des features
        if (false === $file || false === $root || !str_starts_with($file, $root.\DIRECTORY_SEPARATOR)) {
            $io->error(sprintf('La classe de cette feature est hors de "%s" : suppression refusée.', $this->directory));

            return Command::FAILURE;
        }

        if (!$force && !$io->confirm(sprintf('Supprimer "%s" (%s) ?', $name, basename($file)), false)) {
            $io->writeln('Annulé.');

            return Command::SUCCESS;
        }

        $this->features->forget($name);
        (new Filesystem())->remove($file);

        $io->success(sprintf('Feature "%s" supprimée.', $name));
        $io->warning(sprintf(
            'Cherchez les usages restants (ex. grep -rn "%s" src/ templates/) : isEnabled() lèvera une exception pour un flag inconnu.',
            $name,
        ));
        $io->note('Lancez "php bin/console cache:clear" pour mettre à jour le conteneur.');

        return Command::SUCCESS;
    }
}
