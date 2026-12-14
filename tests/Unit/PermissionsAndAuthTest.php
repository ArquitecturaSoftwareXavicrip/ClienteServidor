<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class PermissionsAndAuthTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    public function testOnlyThreeApprovedRolesAreValid(): void
    {
        self::assertSame(['admin', 'employee', 'instructor'], Permissions::allRoles());
        self::assertTrue(Permissions::isValidRole('admin'));
        self::assertTrue(Permissions::isValidRole('employee'));
        self::assertTrue(Permissions::isValidRole('instructor'));
        self::assertFalse(Permissions::isValidRole('member'));
        self::assertFalse(Permissions::isValidRole('superadmin'));
    }

    public function testRolePermissionMatrixEnforcesSeparation(): void
    {
        // Admin tiene control completo incluyendo usuarios e instructores
        self::assertTrue(Permissions::can('admin', 'user', 'index'));
        self::assertTrue(Permissions::can('admin', 'user', 'store'));
        self::assertTrue(Permissions::can('admin', 'instructor', 'deactivate'));
        self::assertTrue(Permissions::can('admin', 'payment', 'store'));

        // Employee gestiona miembros y pagos, pero NO usuarios ni alta/baja de instructores ni CRUD de clases
        self::assertTrue(Permissions::can('employee', 'member', 'store'));
        self::assertTrue(Permissions::can('employee', 'payment', 'store'));
        self::assertTrue(Permissions::can('employee', 'instructor', 'index'));
        self::assertFalse(Permissions::can('employee', 'user', 'index'));
        self::assertFalse(Permissions::can('employee', 'instructor', 'create'));
        self::assertFalse(Permissions::can('employee', 'class', 'store'));

        // Instructor gestiona clases y consulta miembros/instructores, pero NO pagos ni usuarios
        self::assertTrue(Permissions::can('instructor', 'class', 'store'));
        self::assertTrue(Permissions::can('instructor', 'member', 'index'));
        self::assertFalse(Permissions::can('instructor', 'member', 'delete'));
        self::assertFalse(Permissions::can('instructor', 'payment', 'index'));
        self::assertFalse(Permissions::can('instructor', 'payment', 'store'));
        self::assertFalse(Permissions::can('instructor', 'user', 'index'));
    }

    public function testAuthSessionLoginAndLogout(): void
    {
        self::assertFalse(Auth::check());

        Auth::loginUser([
            'id' => 7,
            'full_name' => 'Ana Admin',
            'email' => 'admin@gimnasio.local',
            'role' => Permissions::ROLE_ADMIN,
        ]);

        self::assertTrue(Auth::check());
        self::assertSame(7, Auth::id());
        self::assertSame('admin', Auth::role());
        self::assertTrue(Auth::can('user', 'index'));

        Auth::logout();
        self::assertFalse(Auth::check());
        self::assertNull(Auth::user());
    }
}
