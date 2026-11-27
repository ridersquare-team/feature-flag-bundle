<?php

namespace RiderSquare\FeatureFlagBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Twig\Extension\AbstractExtension;

final class FeatureFlagBundle extends AbstractBundle
{
    /** Clé de configuration : config/packages/feature_flag.yaml */
    protected string $extensionAlias = 'feature_flag';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('storage_file')
                    ->info('Fichier JSON où est stocké l\'état des flags.')
                    ->defaultValue('%kernel.project_dir%/var/features.json')
                ->end()
                ->scalarNode('features_directory')
                    ->info('Dossier où feature:create génère les classes de flags.')
                    ->defaultValue('%kernel.project_dir%/src/Feature')
                ->end()
                ->scalarNode('features_namespace')
                    ->info('Namespace des classes générées par feature:create.')
                    ->defaultValue('App\\Feature')
                ->end()
            ->end();
    }

    /** @param array<string, mixed> $config */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('feature_flag.storage_file', $config['storage_file'])
            ->set('feature_flag.features_directory', $config['features_directory'])
            ->set('feature_flag.features_namespace', $config['features_namespace']);

        $container->import('../config/services.php');

        // La fonction Twig n'est enregistrée que si Twig est installé
        if (class_exists(AbstractExtension::class)) {
            $container->import('../config/twig.php');
        }
    }
}
