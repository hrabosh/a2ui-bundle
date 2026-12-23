<?php

declare(strict_types=1);

namespace Hrabosh\A2uiBundle\Tests\Integration;

use Hrabosh\A2uiBundle\AI\BudgetExceeded;
use Hrabosh\A2uiBundle\AI\GenerationBudget;
use Hrabosh\A2uiBundle\View\ViewContext;
use Hrabosh\A2uiBundle\View\ViewContextProviderInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class GenerationBudgetTest extends TestCase
{
    public function testReservationReconciliationAndTenantCeiling(): void
    {
        $dir = sys_get_temp_dir() . '/budget-' . bin2hex(random_bytes(6));
        $provider = $this->createStub(ViewContextProviderInterface::class);
        $alice = new ViewContext('north', 'alice');
        $bob = new ViewContext('north', 'bob');
        $provider->method('current')->willReturn($alice, $alice, $bob, $alice);
        $factory = new RateLimiterFactory(['id' => 'ai', 'policy' => 'no_limit'], new InMemoryStorage());
        $budget = new GenerationBudget($provider, $factory, $factory, $dir, 15, 16, 5, 5, 1);
        $complete = $budget->reserve(2);
        try {
            $budget->reserve(2);
            self::fail('Concurrent request');
        } catch (BudgetExceeded) {
        }
        $complete(2, 1);
        $complete(0, 0);
        $budget->reserve(1)(null, null);
        try {
            $this->expectException(BudgetExceeded::class);
            $budget->reserve(1);
        } finally {
            foreach (glob($dir . '/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($dir);
        }
    }
}
