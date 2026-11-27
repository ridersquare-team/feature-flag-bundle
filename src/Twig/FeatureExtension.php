<?php

namespace RiderSquare\FeatureFlagBundle\Twig;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class FeatureExtension extends AbstractExtension
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('feature_enabled', $this->features->isEnabled(...)),
        ];
    }
}
