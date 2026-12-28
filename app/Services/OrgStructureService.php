<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class OrgStructureService
{
    /** @var array<string, int> */
    public const LEVEL_RANK = [
        'executive' => 1,
        'general_management' => 2,
        'department_management' => 3,
        'centre_management' => 4,
        'supervision' => 5,
        'staff' => 6,
    ];

    /**
     * Build a cycle-safe live organization tree from users, departments, positions, and centres.
     *
     * @return array{
     *     roots: array<int, array<string, mixed>>,
     *     flat: Collection<int, array<string, mixed>>,
     *     summary: array<string, int>
     * }
     */
    public function buildTree(?int $departmentId = null, ?int $centreId = null, bool $includeInactive = false): array
    {
        $locale = app()->getLocale();
        $sw = $locale === 'sw';

        $allUsers = User::query()
            ->with(['department', 'position', 'manager', 'centres', 'roles'])
            ->when(! $includeInactive, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();

        $filteredUsers = $allUsers->filter(function (User $u) use ($departmentId, $centreId): bool {
            if ($departmentId !== null && (int) $u->department_id !== $departmentId) {
                return false;
            }
            if ($centreId !== null && ! $u->isGlobalRole() && ! $u->centres->contains('id', $centreId)) {
                return false;
            }

            return true;
        })->values();

        $nodes = [];
        foreach ($filteredUsers as $u) {
            $level = (string) ($u->position?->hierarchy_level ?: $this->inferHierarchyLevel($u));
            $rank = self::LEVEL_RANK[$level] ?? 6;
            $roleValue = $u->roleEnum()->value;

            $nodes[$u->id] = [
                'id' => (int) $u->id,
                'name' => (string) $u->name,
                'email' => (string) $u->email,
                'phone' => (string) ($u->phone ?? ''),
                'role_key' => $roleValue,
                'role_label' => $u->roleLabel($locale),
                'is_active' => (bool) $u->is_active,
                'is_global' => $u->isGlobalRole(),
                'department_id' => $u->department_id ? (int) $u->department_id : null,
                'department_name' => (string) ($u->department?->name ?? ($sw ? 'Hakuna Idara' : 'Unassigned Dept')),
                'department_code' => (string) ($u->department?->code ?? '—'),
                'position_id' => $u->position_id ? (int) $u->position_id : null,
                'position_title' => (string) ($u->position?->title ?? $u->roleLabel($locale)),
                'hierarchy_level' => $level,
                'hierarchy_rank' => $rank,
                'level_label' => $this->levelLabel($level, $sw),
                'reports_to_user_id' => $u->reports_to_user_id ? (int) $u->reports_to_user_id : null,
                'manager_name' => (string) ($u->manager?->name ?? ''),
                'centres' => $u->centres->map(fn ($c) => [
                    'id' => (int) $c->id,
                    'code' => (string) $c->code,
                    'name' => (string) $c->name,
                ])->values()->all(),
                'children' => [],
                'direct_reports_count' => 0,
                'total_subordinates_count' => 0,
                'depth' => 0,
            ];
        }

        // Group children by reports_to_user_id (only when manager is in current visible set and not self)
        $childrenByParent = [];
        $rootIds = [];
        foreach ($nodes as $id => $node) {
            $parentId = $node['reports_to_user_id'];
            if ($parentId !== null && $parentId !== $id && isset($nodes[$parentId])) {
                $childrenByParent[$parentId][] = $id;
            } else {
                $rootIds[] = $id;
            }
        }

        // Sort roots and children cleanly by hierarchy_rank then name
        $sortIds = function (array $ids) use ($nodes): array {
            usort($ids, static function (int $a, int $b) use ($nodes): int {
                $rankCmp = $nodes[$a]['hierarchy_rank'] <=> $nodes[$b]['hierarchy_rank'];

                return $rankCmp !== 0 ? $rankCmp : strcasecmp($nodes[$a]['name'], $nodes[$b]['name']);
            });

            return $ids;
        };

        $rootIds = $sortIds($rootIds);
        foreach ($childrenByParent as $pid => $cids) {
            $childrenByParent[$pid] = $sortIds($cids);
        }

        // Cycle-safe recursive tree assembly
        $placed = [];
        $maxDepth = 0;

        $buildSubtree = function (int $id, int $depth, array $ancestors) use (&$buildSubtree, &$nodes, $childrenByParent, &$placed, &$maxDepth): array {
            $placed[$id] = true;
            $maxDepth = max($maxDepth, $depth + 1);
            $node = $nodes[$id];
            $node['depth'] = $depth;

            $children = [];
            $totalSubs = 0;
            foreach ($childrenByParent[$id] ?? [] as $childId) {
                if (in_array($childId, $ancestors, true) || isset($placed[$childId])) {
                    continue;
                }
                $childTree = $buildSubtree($childId, $depth + 1, [...$ancestors, $id]);
                $children[] = $childTree;
                $totalSubs += 1 + $childTree['total_subordinates_count'];
            }

            $node['children'] = $children;
            $node['direct_reports_count'] = count($children);
            $node['total_subordinates_count'] = $totalSubs;

            return $node;
        };

        $roots = [];
        foreach ($rootIds as $rid) {
            if (! isset($placed[$rid])) {
                $roots[] = $buildSubtree($rid, 0, []);
            }
        }

        // Safety net: if any cycle disconnected a cluster from roots, surface them as roots too
        foreach ($sortIds(array_keys($nodes)) as $id) {
            if (! isset($placed[$id])) {
                $roots[] = $buildSubtree($id, 0, []);
            }
        }

        // Flat list sorted by rank then name for tabular reporting directory
        $flat = collect($nodes)
            ->map(function (array $n) use ($childrenByParent): array {
                $n['direct_reports_count'] = count($childrenByParent[$n['id']] ?? []);

                return $n;
            })
            ->sortBy([
                ['hierarchy_rank', 'asc'],
                ['name', 'asc'],
            ])
            ->values();

        $departmentsUsed = $flat->pluck('department_id')->filter()->unique()->count();
        $unlinkedCount = $flat->filter(fn (array $n) => $n['reports_to_user_id'] === null && $n['hierarchy_level'] !== 'executive')->count();

        return [
            'roots' => $roots,
            'flat' => $flat,
            'summary' => [
                'total_staff' => $flat->count(),
                'departments_count' => $departmentsUsed,
                'depth_levels' => $maxDepth,
                'roots_count' => count($roots),
                'unlinked_count' => $unlinkedCount,
            ],
        ];
    }

    /**
     * Detect whether assigning `$proposedManagerId` as manager of `$userId` would form a reporting cycle.
     */
    public function wouldCreateCycle(int $userId, ?int $proposedManagerId): bool
    {
        if ($proposedManagerId === null) {
            return false;
        }
        if ($proposedManagerId === $userId) {
            return true;
        }

        $parents = User::pluck('reports_to_user_id', 'id')->all();
        $visited = [$userId => true];
        $cursor = $proposedManagerId;

        while ($cursor !== null) {
            $cursorInt = (int) $cursor;
            if (isset($visited[$cursorInt])) {
                return true;
            }
            $visited[$cursorInt] = true;
            $cursor = $parents[$cursorInt] ?? null;
        }

        return false;
    }

    private function inferHierarchyLevel(User $user): string
    {
        return match ($user->roleEnum()->value) {
            'top_director' => 'executive',
            'manager', 'assistant_manager' => 'general_management',
            'program_manager', 'accountant' => 'department_management',
            'head_supervisor' => 'centre_management',
            'assistant_supervisor' => 'supervision',
            default => 'staff',
        };
    }

    private function levelLabel(string $level, bool $sw): string
    {
        return match ($level) {
            'executive' => $sw ? 'Uongozi Mkuu' : 'Executive',
            'general_management' => $sw ? 'Menejimenti Kuu' : 'General Management',
            'department_management' => $sw ? 'Mkuu wa Idara' : 'Dept Management',
            'centre_management' => $sw ? 'Usimamizi wa Kituo' : 'Centre Management',
            'supervision' => $sw ? 'Msimamizi' : 'Supervision',
            default => $sw ? 'Mtumishi' : 'Staff',
        };
    }
}
