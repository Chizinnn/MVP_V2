<?php

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * TC-57 -> TC-60: Role-based staff access control.
 * Function under test: staffCan() in includes/AdminFunction.php.
 *
 * $permissions maps [section => can_edit], e.g. ['call_centre' => true].
 */
final class StaffAccessTest extends TestCase
{
    #[TestDox('TC-57: Staff can open a function allowed by their role')]
    public function testTC57(): void
    {
        $permissions = ['call_centre' => true];
        $this->assertTrue(staffCan($permissions, 'call_centre'));
    }

    #[TestDox('TC-58: Call Centre staff cannot open Staff Management')]
    public function testTC58(): void
    {
        $permissions = ['dashboard' => false, 'call_centre' => true];
        $this->assertFalse(staffCan($permissions, 'staff'));
    }

    #[TestDox('TC-59: View-only permission cannot perform edit actions')]
    public function testTC59(): void
    {
        $permissions = ['dashboard' => false]; // chỉ được xem, không được sửa
        $this->assertFalse(staffCan($permissions, 'dashboard', true));
    }

    #[TestDox('TC-60: Staff land on the page that matches their role')]
    public function testTC60(): void
    {
        $this->assertSame('call-centre.php', staffHomeUrl('call_centre'));
        $this->assertSame('admin.php', staffHomeUrl('admin'));
    }
}
