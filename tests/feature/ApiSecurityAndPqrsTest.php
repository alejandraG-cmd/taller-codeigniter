<?php

namespace Tests\Feature;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ApiSecurityAndPqrsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $testDb;

    protected function setUp(): void
    {
        parent::setUp();

        $this->testDb = \Config\Database::connect('tests');
        $this->createSchema();
        $this->seedData();
    }

    protected function tearDown(): void
    {
        $tables = [
            'pqrs_response',
            'pqrs',
            'pqrs_status',
            'pqrs_type',
            'module_role_user',
            'permission',
            'module',
            'user_role',
            'profile',
            'user',
            'document_type',
            'role',
            'user_status',
        ];

        $this->testDb->query('PRAGMA foreign_keys = OFF');
        foreach ($tables as $table) {
            $t = $this->testDb->prefixTable($table);
            $this->testDb->query("DROP TABLE IF EXISTS \"{$t}\"");
        }
        $this->testDb->query('PRAGMA foreign_keys = ON');

        parent::tearDown();
    }

    private function createSchema(): void
    {
        $p = fn (string $table): string => $this->testDb->prefixTable($table);

        $this->testDb->query('PRAGMA foreign_keys = ON');

        $this->testDb->query("CREATE TABLE \"{$p('user_status')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('role')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('document_type')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('user')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(50) NOT NULL UNIQUE,
            email VARCHAR(100) UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            status_id INTEGER NOT NULL,
            last_login DATETIME,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (status_id) REFERENCES \"{$p('user_status')}\"(id)
        )");

        $this->testDb->query("CREATE TABLE \"{$p('profile')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL UNIQUE,
            first_name VARCHAR(50) NOT NULL,
            last_name VARCHAR(50) NOT NULL,
            address VARCHAR(255),
            phone VARCHAR(20),
            document_type_id INTEGER NOT NULL,
            document_number VARCHAR(50) NOT NULL UNIQUE,
            photo_url VARCHAR(255),
            birth_date DATE,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES \"{$p('user')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (document_type_id) REFERENCES \"{$p('document_type')}\"(id)
        )");

        $this->testDb->query("CREATE TABLE \"{$p('user_role')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            role_id INTEGER NOT NULL,
            status_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES \"{$p('user')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (role_id) REFERENCES \"{$p('role')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (status_id) REFERENCES \"{$p('user_status')}\"(id)
        )");

        $this->testDb->query("CREATE TABLE \"{$p('module')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            route VARCHAR(100) NOT NULL UNIQUE,
            icon VARCHAR(50),
            description VARCHAR(255),
            is_active INTEGER DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('permission')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('module_role_user')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            module_id INTEGER NOT NULL,
            role_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            permission_id INTEGER NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (module_id) REFERENCES \"{$p('module')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (role_id) REFERENCES \"{$p('role')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES \"{$p('user')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (permission_id) REFERENCES \"{$p('permission')}\"(id) ON DELETE CASCADE
        )");

        $this->testDb->query("CREATE TABLE \"{$p('pqrs_type')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('pqrs_status')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(50) NOT NULL UNIQUE,
            description VARCHAR(255),
            color VARCHAR(20),
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $this->testDb->query("CREATE TABLE \"{$p('pqrs')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tracking_number VARCHAR(30) NOT NULL UNIQUE,
            user_id INTEGER NOT NULL,
            pqrs_type_id INTEGER NOT NULL,
            pqrs_status_id INTEGER NOT NULL DEFAULT 1,
            assigned_to INTEGER,
            subject VARCHAR(150) NOT NULL,
            description TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES \"{$p('user')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (pqrs_type_id) REFERENCES \"{$p('pqrs_type')}\"(id),
            FOREIGN KEY (pqrs_status_id) REFERENCES \"{$p('pqrs_status')}\"(id),
            FOREIGN KEY (assigned_to) REFERENCES \"{$p('user')}\"(id) ON DELETE SET NULL
        )");

        $this->testDb->query("CREATE TABLE \"{$p('pqrs_response')}\" (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            pqrs_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (pqrs_id) REFERENCES \"{$p('pqrs')}\"(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES \"{$p('user')}\"(id) ON DELETE CASCADE
        )");
    }

    private function seedData(): void
    {
        $this->testDb->table('user_status')->insertBatch([
            ['id' => 1, 'name' => 'active', 'description' => 'Usuario activo'],
            ['id' => 2, 'name' => 'inactive', 'description' => 'Usuario inactivo'],
            ['id' => 3, 'name' => 'suspended', 'description' => 'Usuario suspendido'],
        ]);

        $this->testDb->table('role')->insertBatch([
            ['id' => 1, 'name' => 'admin', 'description' => 'Administrador del Sistema', 'is_active' => 1],
            ['id' => 2, 'name' => 'user', 'description' => 'Usuario Regular', 'is_active' => 1],
        ]);

        $this->testDb->table('document_type')->insertBatch([
            ['id' => 1, 'name' => 'CC', 'description' => 'Cédula de ciudadanía'],
            ['id' => 2, 'name' => 'TI', 'description' => 'Tarjeta de identidad'],
        ]);

        $this->testDb->table('user')->insert([
            'id'            => 1,
            'username'      => 'admin',
            'email'         => 'admin@pqrs.com',
            'password_hash' => password_hash('admin123', PASSWORD_DEFAULT),
            'status_id'     => 1,
        ]);

        $this->testDb->table('user_role')->insert([
            'user_id'   => 1,
            'role_id'   => 1,
            'status_id' => 1,
        ]);

        $this->testDb->table('module')->insertBatch([
            ['id' => 1, 'name' => 'Dashboard', 'route' => '#dashboard', 'icon' => 'bi-speedometer2', 'is_active' => 1],
            ['id' => 2, 'name' => 'Usuarios', 'route' => '#user', 'icon' => 'bi-people', 'is_active' => 1],
            ['id' => 3, 'name' => 'Roles', 'route' => '#role', 'icon' => 'bi-people-fill', 'is_active' => 1],
            ['id' => 5, 'name' => 'PQRS', 'route' => '#pqrs', 'icon' => 'bi-envelope-paper', 'is_active' => 1],
        ]);

        $this->testDb->table('permission')->insertBatch([
            ['id' => 1, 'name' => 'view', 'description' => 'Ver el módulo'],
            ['id' => 2, 'name' => 'create', 'description' => 'Crear registros'],
            ['id' => 3, 'name' => 'edit', 'description' => 'Editar registros'],
            ['id' => 4, 'name' => 'delete', 'description' => 'Eliminar registros'],
        ]);

        $this->testDb->table('module_role_user')->insertBatch([
            ['module_id' => 1, 'role_id' => 1, 'user_id' => 1, 'permission_id' => 1],
            ['module_id' => 2, 'role_id' => 1, 'user_id' => 1, 'permission_id' => 1],
            ['module_id' => 2, 'role_id' => 1, 'user_id' => 1, 'permission_id' => 2],
            ['module_id' => 5, 'role_id' => 1, 'user_id' => 1, 'permission_id' => 1],
        ]);

        $this->testDb->table('pqrs_type')->insertBatch([
            ['id' => 1, 'name' => 'Petición', 'description' => 'Solicitud'],
            ['id' => 2, 'name' => 'Queja', 'description' => 'Inconformidad'],
        ]);

        $this->testDb->table('pqrs_status')->insertBatch([
            ['id' => 1, 'name' => 'Radicada', 'color' => 'secondary'],
            ['id' => 2, 'name' => 'En Proceso', 'color' => 'warning'],
            ['id' => 3, 'name' => 'Resuelta', 'color' => 'success'],
        ]);
    }

    private function loginAs(string $username, string $password): string
    {
        $res = $this->withBodyFormat('json')->post('/api/auth/login', [
            'username' => $username,
            'password' => $password,
        ]);
        $res->assertStatus(200);
        $json = json_decode($res->getJSON(), true);
        return $json['token'];
    }

    public function testAuthFlowAndSecurityProtection(): void
    {
        // Unauthenticated requests return 401
        $this->get('/api/roles')->assertStatus(401);
        $this->get('/api/auth/me')->assertStatus(401);
        $this->get('/api/auth/permissions')->assertStatus(401);

        // Invalid credentials return 401
        $this->withBodyFormat('json')->post('/api/auth/login', [
            'username' => 'admin',
            'password' => 'wrong',
        ])->assertStatus(401);

        // Valid login
        $token = $this->loginAs('admin', 'admin123');
        $this->assertCount(3, explode('.', $token));

        // Me & Permissions endpoints
        $meRes = $this->withHeaders(['Authorization' => 'Bearer ' . $token])->get('/api/auth/me');
        $meRes->assertStatus(200);
        $meJson = json_decode($meRes->getJSON(), true);
        $this->assertSame('admin', $meJson['user']['username']);

        $permRes = $this->withHeaders(['Authorization' => 'Bearer ' . $token])->get('/api/auth/permissions');
        $permRes->assertStatus(200);
        $permJson = json_decode($permRes->getJSON(), true);
        $this->assertNotEmpty($permJson['data']);
    }

    public function testRolesPermissionsAndModulesCrud(): void
    {
        $token   = $this->loginAs('admin', 'admin123');
        $headers = ['Authorization' => 'Bearer ' . $token];

        // Roles CRUD
        $createRole = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/roles', [
            'name'        => 'auditor',
            'description' => 'Rol de auditoría',
        ]);
        $createRole->assertStatus(201);
        $roleId = json_decode($createRole->getJSON(), true)['data']['id'];

        $this->withHeaders($headers)->withBodyFormat('json')->post('/api/roles', ['name' => 'auditor'])->assertStatus(409);
        $this->withHeaders($headers)->get("/api/roles/{$roleId}")->assertStatus(200);
        $this->withHeaders($headers)->withBodyFormat('json')->put("/api/roles/{$roleId}", ['description' => 'Actualizado'])->assertStatus(200);
        $this->withHeaders($headers)->delete("/api/roles/{$roleId}")->assertStatus(200);

        $deletedRole = $this->testDb->table('role')->where('id', $roleId)->get()->getRowArray();
        $this->assertSame(0, (int) $deletedRole['is_active']);

        // Permissions CRUD (physical delete)
        $createPerm = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/permissions', [
            'name'        => 'export',
            'description' => 'Exportar',
        ]);
        $createPerm->assertStatus(201);
        $permId = json_decode($createPerm->getJSON(), true)['data']['id'];

        $this->withHeaders($headers)->withBodyFormat('json')->put("/api/permissions/{$permId}", ['description' => 'Exportar Excel'])->assertStatus(200);
        $this->withHeaders($headers)->delete("/api/permissions/{$permId}")->assertStatus(200);
        $this->withHeaders($headers)->get("/api/permissions/{$permId}")->assertStatus(404);

        // Modules CRUD (soft delete)
        $createMod = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/modules', [
            'name'  => 'Reportes',
            'route' => '#reports',
            'icon'  => 'bi-file-earmark',
        ]);
        $createMod->assertStatus(201);
        $modId = json_decode($createMod->getJSON(), true)['data']['id'];

        $this->withHeaders($headers)->withBodyFormat('json')->post('/api/modules', ['name' => 'Otro', 'route' => '#reports'])->assertStatus(409);
        $this->withHeaders($headers)->delete("/api/modules/{$modId}")->assertStatus(200);
        $deletedMod = $this->testDb->table('module')->where('id', $modId)->get()->getRowArray();
        $this->assertSame(0, (int) $deletedMod['is_active']);
    }

    public function testUsersAndPermissionAssignmentAndPqrsFlow(): void
    {
        $token   = $this->loginAs('admin', 'admin123');
        $headers = ['Authorization' => 'Bearer ' . $token];

        // Create user + profile + role
        $createUser = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/users', [
            'username'         => 'juan',
            'email'            => 'juan@pqrs.com',
            'password'         => 'juan123',
            'status_id'        => 1,
            'role_ids'         => [2],
            'first_name'       => 'Juan',
            'last_name'        => 'Pérez',
            'document_type_id' => 1,
            'document_number'  => '12345678',
        ]);
        $createUser->assertStatus(201);
        $juanId = (int) json_decode($createUser->getJSON(), true)['data']['id'];

        // Duplicate document_number -> 409
        $this->withHeaders($headers)->withBodyFormat('json')->post('/api/users', [
            'username'         => 'maria',
            'email'            => 'maria@pqrs.com',
            'password'         => 'maria123',
            'status_id'        => 1,
            'role_ids'         => [2],
            'first_name'       => 'Maria',
            'last_name'        => 'Gómez',
            'document_type_id' => 1,
            'document_number'  => '12345678',
        ])->assertStatus(409);

        // Assign permissions (Phase 5)
        $assignRes = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/permissions/assign', [
            'user_id'        => $juanId,
            'role_id'        => 2,
            'module_id'      => 5,
            'permission_ids' => [1, 2],
        ]);
        $assignRes->assertStatus(201);
        $assignData = json_decode($assignRes->getJSON(), true)['data'];
        $this->assertSame(2, $assignData['inserted']);

        // Re-assign same permissions skips duplicates
        $reassignRes = $this->withHeaders($headers)->withBodyFormat('json')->post('/api/permissions/assign', [
            'user_id'        => $juanId,
            'role_id'        => 2,
            'module_id'      => 5,
            'permission_ids' => [1, 2],
        ]);
        $reassignRes->assertStatus(201);
        $this->assertSame(2, json_decode($reassignRes->getJSON(), true)['data']['skipped']);

        // Get user permissions
        $userPermsRes = $this->withHeaders($headers)->get("/api/permissions/user/{$juanId}");
        $userPermsRes->assertStatus(200);
        $userPerms = json_decode($userPermsRes->getJSON(), true)['data'];
        $this->assertCount(1, $userPerms);
        $this->assertSame('PQRS', $userPerms[0]['module_name']);

        // Revoke permission
        $this->withHeaders($headers)->withBodyFormat('json')->delete('/api/permissions/revoke', [
            'user_id'       => $juanId,
            'role_id'       => 2,
            'module_id'     => 5,
            'permission_id' => 2,
        ])->assertStatus(200);

        // Login as juan and create PQRS
        $juanToken   = $this->loginAs('juan', 'juan123');
        $juanHeaders = ['Authorization' => 'Bearer ' . $juanToken];

        $createPqrs = $this->withHeaders($juanHeaders)->withBodyFormat('json')->post('/api/pqrs', [
            'pqrs_type_id' => 1,
            'subject'      => 'Consulta de certificado',
            'description'  => 'Requiero información sobre mi trámite.',
        ]);
        $createPqrs->assertStatus(201);
        $pqrsData = json_decode($createPqrs->getJSON(), true)['data'];
        $pqrsId   = (int) $pqrsData['id'];
        $this->assertStringStartsWith('PQRS-', $pqrsData['tracking_number']);

        // Admin updates status & responds
        $this->withHeaders($headers)->withBodyFormat('json')->put("/api/pqrs/{$pqrsId}/status", [
            'pqrs_status_id' => 2,
            'assigned_to'    => 1,
        ])->assertStatus(200);

        $this->withHeaders($headers)->withBodyFormat('json')->post("/api/pqrs/{$pqrsId}/responses", [
            'message' => 'Estamos revisando tu solicitud.',
        ])->assertStatus(201);

        $detail = $this->withHeaders($juanHeaders)->get("/api/pqrs/{$pqrsId}");
        $detail->assertStatus(200);
        $detailJson = json_decode($detail->getJSON(), true)['data'];
        $this->assertSame('En Proceso', $detailJson['status_name']);
        $this->assertCount(1, $detailJson['responses']);

        // Deactivate juan -> login returns 403
        $this->withHeaders($headers)->delete("/api/users/{$juanId}")->assertStatus(200);
        $this->withBodyFormat('json')->post('/api/auth/login', [
            'username' => 'juan',
            'password' => 'juan123',
        ])->assertStatus(403);
    }
}
