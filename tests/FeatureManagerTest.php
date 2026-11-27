<?php

namespace RiderSquare\FeatureFlagBundle\Tests;

use RiderSquare\FeatureFlagBundle\FeatureManager;
use RiderSquare\FeatureFlagBundle\Tests\Fixtures\TestFeature;
use PHPUnit\Framework\TestCase;

final class FeatureManagerTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir().'/features_'.uniqid().'.json';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    private function manager(): FeatureManager
    {
        return new FeatureManager($this->file, [new TestFeature()]);
    }

    public function testUsesClassDefaultWhenNothingIsStored(): void
    {
        self::assertFalse($this->manager()->isEnabled('test-feature'));
    }

    public function testSetPersistsAcrossInstances(): void
    {
        $this->manager()->set('test-feature', true);

        self::assertTrue($this->manager()->isEnabled('test-feature'));
    }

    public function testScopeFallsBackToAll(): void
    {
        $manager = $this->manager();
        $manager->set('test-feature', true);

        self::assertTrue($manager->isEnabled('test-feature', 'user:42'));
    }

    public function testScopeOverridesAll(): void
    {
        $manager = $this->manager();
        $manager->set('test-feature', true);
        $manager->set('test-feature', false, 'user:42');

        self::assertTrue($manager->isEnabled('test-feature'));
        self::assertFalse($manager->isEnabled('test-feature', 'user:42'));
    }

    public function testScopesListsAllFirst(): void
    {
        $manager = $this->manager();
        $manager->set('test-feature', true, 'user:2');
        $manager->set('test-feature', true, 'team:1');

        self::assertSame(['all', 'team:1', 'user:2'], $manager->scopes());
    }

    public function testUnknownFeatureThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->manager()->isEnabled('does-not-exist');
    }

    public function testForgetRemovesStateInEveryScope(): void
    {
        $manager = $this->manager();
        $manager->set('test-feature', true);
        $manager->set('test-feature', true, 'user:42');

        $manager->forget('test-feature');

        self::assertFalse($manager->isEnabled('test-feature'));
        self::assertSame(['all'], $manager->scopes());
    }

    public function testPruneRemovesOrphansOnly(): void
    {
        file_put_contents($this->file, json_encode([
            'all' => ['test-feature' => true, 'old-flag' => true],
            'user:1' => ['old-flag' => false],
        ]));

        $manager = $this->manager();

        self::assertSame(2, $manager->prune());
        self::assertSame([], $manager->orphans());
        self::assertTrue($manager->isEnabled('test-feature'));
    }

    public function testResetReloadsStateFromDisk(): void
    {
        $manager = $this->manager();
        self::assertFalse($manager->isEnabled('test-feature')); // charge le cache

        file_put_contents($this->file, json_encode(['all' => ['test-feature' => true]]));
        self::assertFalse($manager->isEnabled('test-feature')); // toujours en cache

        $manager->reset();
        self::assertTrue($manager->isEnabled('test-feature'));
    }
}
