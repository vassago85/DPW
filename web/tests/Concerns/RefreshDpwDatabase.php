<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Drop-in replacement for RefreshDatabase that migrates through the
 * dpw_owner connection (dpw_app has no CREATE on the public schema)
 * and transacts on the dpw_app runtime connection so tests exercise
 * the restricted role.
 *
 * Why a trait, not an override in TestCase: Pest generates a subclass
 * that `uses(RefreshDatabase::class)`. The trait's own method lives
 * directly on that generated class and therefore shadows any override
 * declared higher up in the class hierarchy. Pushing the override
 * into a sibling trait that the test uses explicitly wins because the
 * generated class only has one `migrateFreshUsing` to resolve from.
 */
trait RefreshDpwDatabase
{
    use RefreshDatabase {
        migrateFreshUsing as protected baseMigrateFreshUsing;
        connectionsToTransact as protected baseConnectionsToTransact;
    }

    protected function migrateFreshUsing()
    {
        return array_merge(
            $this->baseMigrateFreshUsing(),
            ['--database' => 'pgsql_owner']
        );
    }

    protected function connectionsToTransact()
    {
        return ['pgsql'];
    }
}
