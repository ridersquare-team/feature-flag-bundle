<?php

namespace RiderSquare\FeatureFlagBundle\Tests\Fixtures;

use RiderSquare\FeatureFlagBundle\FeatureInterface;

final class TestFeature implements FeatureInterface
{
    public function name(): string
    {
        return 'test-feature';
    }

    public function default(): bool
    {
        return false;
    }
}
