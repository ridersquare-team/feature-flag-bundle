<?php

namespace RiderSquare\FeatureFlagBundle;

use Symfony\Component\Filesystem\Filesystem;
use Symfony\Contracts\Service\ResetInterface;

final class FeatureManager implements ResetInterface
{
    public const DEFAULT_SCOPE = 'all';

    /** @var array<string, FeatureInterface> */
    private array $features = [];

    /** @var array<string, array<string, bool>>|null */
    private ?array $stored = null;

    /** @param iterable<FeatureInterface> $features */
    public function __construct(
        private readonly string $file,
        iterable $features,
    ) {
        foreach ($features as $feature) {
            $this->features[$feature->name()] = $feature;
        }
    }

    public function isEnabled(string $name, string $scope = self::DEFAULT_SCOPE): bool
    {
        $feature = $this->get($name);
        $stored = $this->stored();

        return $stored[$scope][$name]
            ?? $stored[self::DEFAULT_SCOPE][$name]
            ?? $feature->default();
    }

    public function set(string $name, bool $enabled, string $scope = self::DEFAULT_SCOPE): void
    {
        $this->get($name); // lève une exception si le flag est inconnu

        $stored = $this->stored();
        $stored[$scope][$name] = $enabled;

        $this->write($stored);
    }

    /** @return array<string, array{class: class-string, enabled: bool}> */
    public function all(string $scope = self::DEFAULT_SCOPE): array
    {
        $result = [];

        foreach ($this->features as $name => $feature) {
            $result[$name] = [
                'class' => $feature::class,
                'enabled' => $this->isEnabled($name, $scope),
            ];
        }

        ksort($result);

        return $result;
    }

    /** @return string[] Scopes connus, "all" toujours en premier */
    public function scopes(): array
    {
        $scopes = array_diff(array_keys($this->stored()), [self::DEFAULT_SCOPE]);
        sort($scopes);

        return [self::DEFAULT_SCOPE, ...$scopes];
    }

    /** Supprime l'état stocké d'un flag, dans tous les scopes. */
    public function forget(string $name): void
    {
        $stored = $this->stored();

        foreach ($stored as $scope => $flags) {
            unset($stored[$scope][$name]);

            if ([] === $stored[$scope] && self::DEFAULT_SCOPE !== $scope) {
                unset($stored[$scope]);
            }
        }

        $this->write($stored);
    }

    /**
     * Entrées stockées qui ne correspondent à aucune feature connue.
     *
     * @return array<string, string[]> scope => noms de flags orphelins
     */
    public function orphans(): array
    {
        $orphans = [];

        foreach ($this->stored() as $scope => $flags) {
            $unknown = array_values(array_diff(array_keys($flags), array_keys($this->features)));

            if ([] !== $unknown) {
                $orphans[$scope] = $unknown;
            }
        }

        return $orphans;
    }

    /** @return int Nombre d'entrées supprimées */
    public function prune(): int
    {
        $stored = $this->stored();
        $count = 0;

        foreach ($stored as $scope => $flags) {
            foreach (array_keys($flags) as $name) {
                if (!isset($this->features[$name])) {
                    unset($stored[$scope][$name]);
                    ++$count;
                }
            }

            if ([] === $stored[$scope] && self::DEFAULT_SCOPE !== $scope) {
                unset($stored[$scope]);
            }
        }

        if ($count > 0) {
            $this->write($stored);
        }

        return $count;
    }

    /** Vide le cache mémoire (appelé automatiquement par Symfony entre deux requêtes). */
    public function reset(): void
    {
        $this->stored = null;
    }

    private function get(string $name): FeatureInterface
    {
        return $this->features[$name]
            ?? throw new \InvalidArgumentException(sprintf('Feature "%s" inconnue.', $name));
    }

    /** @return array<string, array<string, bool>> */
    private function stored(): array
    {
        return $this->stored ??= $this->load();
    }

    /** @return array<string, array<string, bool>> */
    private function load(): array
    {
        return is_file($this->file)
            ? json_decode(file_get_contents($this->file), true, 512, JSON_THROW_ON_ERROR)
            : [];
    }

    /** @param array<string, array<string, bool>> $stored */
    private function write(array $stored): void
    {
        (new Filesystem())->dumpFile(
            $this->file,
            json_encode($stored, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR),
        );

        $this->stored = $stored;
    }
}
