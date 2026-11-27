<?php

namespace RiderSquare\FeatureFlagBundle\Attribute;

use RiderSquare\FeatureFlagBundle\FeatureManager;

/**
 * Protège un contrôleur ou une action : 404 si le flag est désactivé.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
final class RequiresFeature
{
    public function __construct(
        public readonly string $name,
        public readonly string $scope = FeatureManager::DEFAULT_SCOPE,
    ) {
    }
}
