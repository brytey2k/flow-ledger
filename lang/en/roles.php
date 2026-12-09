<?php

declare(strict_types=1);

return [
    'title' => 'Roles Management',
    'subtitle' => 'Manage roles and their permissions',
    'add_new' => 'Add New Role',
    'all' => 'All Roles',
    'count' => '{1} :count Role|[0,*] :count Roles',
    'users_count' => '{1} :count user|[0,*] :count users',
    'permissions_count' => '{1} :count permission|[0,*] :count permissions',
    'search_placeholder' => 'Search roles…',
    'create_title' => 'Create Role',
    'create_subtitle' => 'Add a new role to your system',
    'clone_title' => 'Clone Role',
    'clone_subtitle' => 'Create a new role with all :count permission(s) of :name',
    'clone_default_name' => 'Copy of :name',
    'edit_title' => 'Edit Role',
    'edit_subtitle' => 'Update role information',
    'back' => 'Back to Roles',
    'details_card' => 'Role Details',

    'fields' => [
        'name' => 'Role Name',
        'name_hint' => 'Enter a descriptive name for this role.',
        'name_placeholder' => 'e.g. Administrator',
        'clone_name_hint' => 'Choose a unique name. The new role starts with exactly the same permissions. Users are not copied.',
        'guard' => 'Guard Name',
        'guard_hint' => 'The authentication guard for this role (default: web).',
    ],

    'buttons' => [
        'create' => 'Create Role',
        'update' => 'Update Role',
        'add' => 'Add Role',
        'delete' => 'Delete',
        'manage_perms' => 'Manage Permissions',
        'clone' => 'Clone Role',
    ],

    'permissions' => [
        'title' => 'Manage Role Permissions',
        'subtitle' => 'Assign permissions to :role role',
        'back' => 'Back to Edit Role',
        'card' => 'Role Permissions',
        'description' => 'Select the permissions that should be assigned to this role. All users with this role will inherit these permissions.',
        'select_all' => 'Select All Permissions',
        'none' => 'No permissions available in the system.',
        'update' => 'Update Permissions',
    ],

    'columns' => [
        'users' => 'Users',
        'permissions' => 'Permissions',
    ],

    'empty' => [
        'heading' => 'No roles found',
        'subtext' => 'Get started by creating your first role',
    ],

    'confirm_delete' => 'Are you sure you want to delete this role?',
];
