<?php
declare(strict_types=1);
use App\Libraries\Authorization;
use PHPUnit\Framework\TestCase;
final class AuthorizationRoleHierarchyTest extends TestCase
{
    public function test_parent_role_inherits_child_permissions(): void
    {
        self::assertSame(['admin','operator'], Authorization::expandRoleCodes(['admin'], ['operator'=>'admin','admin'=>null]));
        self::assertSame(['operator'], Authorization::expandRoleCodes(['operator'], ['operator'=>'admin','admin'=>null]));
    }
    public function test_multiple_roles_are_combined_without_duplicates(): void
    {
        self::assertSame(['admin','auditor','operator'], Authorization::expandRoleCodes(['admin','auditor'], ['operator'=>'admin','admin'=>null,'auditor'=>'admin']));
    }
    public function test_cycle_does_not_loop_forever(): void
    {
        self::assertSame(['a','b'], Authorization::expandRoleCodes(['a'], ['a'=>'b','b'=>'a']));
    }
    public function test_empty_role_is_ignored(): void
    {
        self::assertSame([], Authorization::expandRoleCodes([''], []));
    }
}
