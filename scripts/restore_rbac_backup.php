<?php

/**
 * SHMS Standalone RBAC Snapshot Restore Utility
 *
 * Restores `permissions`, `roles`, `role_permission`, and `user_role` from a
 * verified JSON RBAC backup snapshot inside a single database transaction.
 * Supports both canonical table snapshots (`role_permission` / `user_role`)
 * and joined slug snapshots (`role_permissions` / `user_roles`).
 *
 * Usage:
 *   php scripts/restore_rbac_backup.php --file="<path-to-backup.json>" --dry-run
 *   php scripts/restore_rbac_backup.php --file="<path-to-backup.json>" --apply
 *
 * Safety:
 *   - Defaults to --dry-run (always rolls back transaction; zero DB writes persisted).
 *   - Requires explicit --apply flag to commit changes.
 *   - Verifies JSON integrity and row-count parity before committing.
 */

declare(strict_types=1);

$options = getopt('', ['file:', 'dry-run', 'apply', 'help']);

if (isset($options['help']) || empty($options['file'])) {
    echo "SHMS Standalone RBAC Restore Utility\n";
    echo "Usage:\n";
    echo "  php scripts/restore_rbac_backup.php --file=\"<backup.json>\" --dry-run\n";
    echo "  php scripts/restore_rbac_backup.php --file=\"<backup.json>\" --apply\n";
    exit(isset($options['help']) ? 0 : 1);
}

$apply = isset($options['apply']) && ! isset($options['dry-run']);
$backupPath = (string) $options['file'];

if (! is_file($backupPath) || ! is_readable($backupPath)) {
    fwrite(STDERR, "ERROR: Backup file not found or unreadable: {$backupPath}\n");
    exit(2);
}

$raw = file_get_contents($backupPath);
$data = json_decode((string) $raw, true);
if (! is_array($data)) {
    fwrite(STDERR, "ERROR: Backup file is not valid JSON.\n");
    exit(3);
}

$rpRows = $data['role_permission'] ?? ($data['role_permissions'] ?? null);
$urRows = $data['user_role'] ?? ($data['user_roles'] ?? null);
$permRows = isset($data['permissions']) && is_array($data['permissions']) ? $data['permissions'] : null;
$roleRows = isset($data['roles']) && is_array($data['roles']) ? $data['roles'] : null;

if (! is_array($rpRows) || ! is_array($urRows)) {
    fwrite(STDERR, "ERROR: Backup JSON missing required role-permission or user-role arrays.\n");
    exit(4);
}

$sha256 = hash_file('sha256', $backupPath);
$rootDir = dirname(__DIR__);
if (! is_file($rootDir.'/vendor/autoload.php')) {
    $rootDir = getcwd() ?: $rootDir;
}

require $rootDir.'/vendor/autoload.php';
$app = require $rootDir.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$db = Illuminate\Support\Facades\DB::connection();
$dbName = $db->getDatabaseName();

echo "=== SHMS RBAC RESTORE UTILITY ===\n";
echo 'Mode:       '.($apply ? 'APPLY (WILL COMMIT)' : 'DRY-RUN (WILL ROLLBACK)')."\n";
echo "Database:   {$dbName}\n";
echo "Backup:     {$backupPath}\n";
echo "SHA-256:    {$sha256}\n";
echo 'Exported:   '.($data['exported_at'] ?? 'unknown')."\n";
echo sprintf(
    "Snapshot:   permissions=%s, roles=%s, role_permission=%d, user_role=%d\n",
    $permRows !== null ? (string) count($permRows) : '(use existing)',
    $roleRows !== null ? (string) count($roleRows) : '(use existing)',
    count($rpRows),
    count($urRows)
);

$db->beginTransaction();

try {
    $db->table('role_permission')->delete();
    $db->table('user_role')->delete();

    if ($permRows !== null) {
        $snapshotPermIds = array_map(fn ($r) => (int) $r['id'], $permRows);
        $db->table('permissions')->whereNotIn('id', $snapshotPermIds)->delete();
        foreach ($permRows as $perm) {
            $db->table('permissions')->updateOrInsert(
                ['id' => (int) $perm['id']],
                [
                    'slug' => $perm['slug'],
                    'name' => $perm['name'],
                    'module' => $perm['module'],
                    'description' => $perm['description'] ?? null,
                    'created_at' => $perm['created_at'] ?? now(),
                    'updated_at' => $perm['updated_at'] ?? now(),
                ]
            );
        }
    }

    if ($roleRows !== null) {
        $snapshotRoleIds = array_map(fn ($r) => (int) $r['id'], $roleRows);
        $db->table('roles')->whereNotIn('id', $snapshotRoleIds)->delete();
        foreach ($roleRows as $role) {
            $db->table('roles')->updateOrInsert(
                ['id' => (int) $role['id']],
                [
                    'slug' => $role['slug'],
                    'name' => $role['name'],
                    'tier_group' => $role['tier_group'],
                    'scope_mode' => $role['scope_mode'],
                    'is_system' => (bool) ($role['is_system'] ?? false),
                    'description' => $role['description'] ?? null,
                    'is_active' => (bool) ($role['is_active'] ?? true),
                    'created_at' => $role['created_at'] ?? now(),
                    'updated_at' => $role['updated_at'] ?? now(),
                ]
            );
        }
    }

    $roleIdBySlug = $db->table('roles')->pluck('id', 'slug')->all();
    $permIdBySlug = $db->table('permissions')->pluck('id', 'slug')->all();

    $rpInsert = [];
    foreach ($rpRows as $rp) {
        $rid = isset($rp['role_id']) ? (int) $rp['role_id'] : (int) ($roleIdBySlug[$rp['role_slug'] ?? ''] ?? 0);
        $pid = isset($rp['permission_id'])
            ? (int) $rp['permission_id']
            : (isset($rp['perm_id']) ? (int) $rp['perm_id'] : (int) ($permIdBySlug[$rp['perm_slug'] ?? ''] ?? 0));
        if ($rid <= 0 || $pid <= 0) {
            throw new RuntimeException('Unresolvable role_permission row: '.json_encode($rp));
        }
        $rpInsert[] = ['role_id' => $rid, 'permission_id' => $pid];
    }
    if (! empty($rpInsert)) {
        $db->table('role_permission')->insert($rpInsert);
    }

    $urInsert = [];
    foreach ($urRows as $ur) {
        $rid = isset($ur['role_id']) ? (int) $ur['role_id'] : (int) ($roleIdBySlug[$ur['role_slug'] ?? ''] ?? 0);
        $uid = (int) ($ur['user_id'] ?? 0);
        if ($uid <= 0 || $rid <= 0) {
            throw new RuntimeException('Unresolvable user_role row: '.json_encode($ur));
        }
        $row = [
            'user_id' => $uid,
            'role_id' => $rid,
            'centre_id' => isset($ur['centre_id']) ? (int) $ur['centre_id'] : null,
            'is_primary' => (bool) ($ur['is_primary'] ?? false),
            'assigned_by' => isset($ur['assigned_by']) ? (int) $ur['assigned_by'] : null,
            'created_at' => $ur['created_at'] ?? now(),
            'updated_at' => $ur['updated_at'] ?? now(),
        ];
        if (isset($ur['id'])) {
            $row['id'] = (int) $ur['id'];
        }
        $urInsert[] = $row;
    }
    if (! empty($urInsert)) {
        $db->table('user_role')->insert($urInsert);
    }

    $afterPerms = $db->table('permissions')->count();
    $afterRoles = $db->table('roles')->count();
    $afterRp = $db->table('role_permission')->count();
    $afterUr = $db->table('user_role')->count();

    echo sprintf(
        "Verified:   permissions=%d, roles=%d, role_permission=%d, user_role=%d\n",
        $afterPerms,
        $afterRoles,
        $afterRp,
        $afterUr
    );

    if (
        ($permRows !== null && $afterPerms !== count($permRows))
        || ($roleRows !== null && $afterRoles !== count($roleRows))
        || $afterRp !== count($rpRows)
        || $afterUr !== count($urRows)
    ) {
        throw new RuntimeException('Post-restore row count mismatch.');
    }

    if ($apply) {
        $db->commit();
        echo "STATUS:     COMMITTED SUCCESSFULLY.\n";
    } else {
        $db->rollBack();
        echo "STATUS:     DRY-RUN PASSED (ROLLED BACK — ZERO DATABASE CHANGES).\n";
    }
} catch (Throwable $e) {
    $db->rollBack();
    fwrite(STDERR, 'ERROR: Restore aborted and rolled back: '.$e->getMessage()."\n");
    exit(5);
}
