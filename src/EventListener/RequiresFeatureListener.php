<?php

namespace RiderSquare\FeatureFlagBundle\EventListener;

use RiderSquare\FeatureFlagBundle\Attribute\RequiresFeature;
use RiderSquare\FeatureFlagBundle\FeatureManager;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::CONTROLLER)]
final class RequiresFeatureListener
{
    public function __construct(private readonly FeatureManager $features)
    {
    }

    public function __invoke(ControllerEvent $event): void
    {
        /** @var RequiresFeature[] $requirements */
        $requirements = $event->getAttributes()[RequiresFeature::class] ?? [];

        foreach ($requirements as $requirement) {
            if (!$this->features->isEnabled($requirement->name, $requirement->scope)) {
                throw new NotFoundHttpException(sprintf('Feature "%s" désactivée.', $requirement->name));
            }
        }
    }
}
