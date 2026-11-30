<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web\Landlord;

use App\Enums\Tenant\PermissionCategory;
use App\Enums\Tenant\PermissionKey;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Read-only catalogue of every permission the app defines, so system admins
 * can see what each tenant role can be given. Permissions are defined in code
 * ({@see PermissionKey}), so this page lists the enum rather than any one
 * tenant's database rows.
 */
class PermissionsController extends Controller
{
    public function index(): View
    {
        /** @var array<int, array{category: PermissionCategory, permissions: array<int, PermissionKey>}> $groups */
        $groups = [];

        foreach (PermissionCategory::cases() as $category) {
            $permissions = array_values(array_filter(
                PermissionKey::cases(),
                static fn(PermissionKey $permission): bool => $permission->category() === $category,
            ));

            if ($permissions !== []) {
                $groups[] = ['category' => $category, 'permissions' => $permissions];
            }
        }

        return view('landlord.permissions.index', [
            'groups' => $groups,
            'totalPermissions' => count(PermissionKey::cases()),
        ]);
    }
}
