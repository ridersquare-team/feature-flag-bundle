<?php

namespace RiderSquare\FeatureFlagBundle;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Toute classe qui implémente cette interface est enregistrée automatiquement
 * comme feature flag (tag "feature_flag.feature").
 */
#[AutoconfigureTag('feature_flag.feature')]
interface FeatureInterface
{
    public function name(): string;

    /** Valeur tant que le flag n'a jamais été modifié par la commande. */
    public function default(): bool;
}
