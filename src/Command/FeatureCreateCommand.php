<?php

namespace RiderSquare\FeatureFlagBundle\Command;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Filesystem\Filesystem;

#[AsCommand(name: 'feature:create', description: 'Crée un nouveau feature flag (génère sa classe)')]
final class FeatureCreateCommand
{
    public function __construct(
        private readonly FeatureManager $features,
        private readonly string $directory,
        private readonly string $namespace,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Nom du flag, ex. fleet:charge-policy')] string $name,
        #[Option('Activé par défaut')] bool $enabled = false,
    ): int {
        if (!preg_match('/^[a-z0-9]+(?:[:_-][a-z0-9]+)*$/', $name)) {
            $io->error('Nom invalide : utilisez des minuscules, chiffres et séparateurs ":", "-" ou "_".');

            return Command::INVALID;
        }

        if (isset($this->features->all()[$name])) {
            $io->error(sprintf('La feature "%s" existe déjà.', $name));

            return Command::FAILURE;
        }

        $class = $this->className($name);
        $path = sprintf('%s/%s.php', $this->directory, $class);

        if (is_file($path)) {
            $io->error(sprintf('Le fichier %s existe déjà.', $path));

            return Command::FAILURE;
        }

        (new Filesystem())->dumpFile($path, $this->render($class, $name, $enabled));

        $io->success(sprintf('Feature "%s" créée : %s', $name, $path));
        $io->note('En prod, lancez "php bin/console cache:clear" pour qu\'elle soit détectée.');

        return Command::SUCCESS;
    }

    /** fleet:charge-policy => FleetChargePolicyFeature */
    private function className(string $name): string
    {
        $words = preg_split('/[^a-z0-9]+/i', $name, -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_map('ucfirst', $words)).'Feature';
    }

    private function render(string $class, string $name, bool $enabled): string
    {
        $default = $enabled ? 'true' : 'false';

        return <<<PHP
        <?php

        namespace {$this->namespace};

        use RiderSquare\FeatureFlagBundle\FeatureInterface;

        final class {$class} implements FeatureInterface
        {
            public function name(): string
            {
                return '{$name}';
            }

            public function default(): bool
            {
                return {$default};
            }
        }

        PHP;
    }
}
