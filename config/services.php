<?php

use RiderSquare\FeatureFlagBundle\Command\FeatureCreateCommand;
use RiderSquare\FeatureFlagBundle\Command\FeatureDeleteCommand;
use RiderSquare\FeatureFlagBundle\Command\FeatureListCommand;
use RiderSquare\FeatureFlagBundle\Command\FeaturePruneCommand;
use RiderSquare\FeatureFlagBundle\Command\FeatureToggleCommand;
use RiderSquare\FeatureFlagBundle\EventListener\RequiresFeatureListener;
use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services->set(FeatureManager::class)
        ->arg('$file', param('feature_flag.storage_file'))
        ->arg('$features', tagged_iterator('feature_flag.feature'));

    $services->set(RequiresFeatureListener::class);

    $services->set(FeatureListCommand::class);
    $services->set(FeatureToggleCommand::class);
    $services->set(FeaturePruneCommand::class);

    $services->set(FeatureCreateCommand::class)
        ->arg('$directory', param('feature_flag.features_directory'))
        ->arg('$namespace', param('feature_flag.features_namespace'));

    $services->set(FeatureDeleteCommand::class)
        ->arg('$directory', param('feature_flag.features_directory'));
};
