<?php

declare(strict_types=1);

return [
    'title' => 'Users Management',
    'subtitle' => 'Manage users and their roles',
    'add_new' => 'Add New User',
    'all' => 'All Users',
    'count' => '{1} :count User|[0,*] :count Users',
    'search_placeholder' => 'Search user names or email…',
    'linked_staff' => 'Linked Staff Profile',
    'no_staff' => 'No staff profile linked.',
    'placeholders' => [
        'first_name' => 'e.g. John',
        'last_name' => 'e.g. Doe',
        'email' => 'e.g. john@example.com',
    ],
    'create_title' => 'Create User',
    'create_subtitle' => 'Add a new user to your system',
    'edit_title' => 'Edit User',
    'edit_subtitle' => 'Update user information and roles',
    'back' => 'Back to Users',
    'details_card' => 'User Details',

    'fields' => [
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'email' => 'Email',
        'password' => 'Password',
        'password_hint' => 'Leave blank to keep current password.',
        'confirm_password' => 'Confirm Password',
        'branch' => 'Branch',
        'select_branch' => 'Select a branch',
        'operational_branch' => 'Operational Branch',
        'select_operational_branch' => 'Same as branch',
        'roles' => 'Roles',
        'no_roles' => 'No roles available.',
    ],

    'buttons' => [
        'create' => 'Create User',
        'update' => 'Update User',
        'add' => 'Add User',
        'delete' => 'Delete',
        'manage_perms' => 'Manage Permissions',
        'invite' => 'Send Invite',
    ],

    'permissions' => [
        'title' => 'Manage User Permissions',
        'subtitle' => 'Assign direct permissions to :name',
        'back' => 'Back to Edit User',
        'card' => 'Direct Permissions',
        'description' => 'These are direct permissions assigned to this user, independent of their roles. The user will also have all permissions from their assigned roles.',
        'none' => 'No permissions available in the system.',
        'update' => 'Update Permissions',
    ],

    'columns' => [
        'roles' => 'Roles',
        'no_roles' => 'No roles',
        'status' => 'Status',
    ],

    'empty' => [
        'heading' => 'No users found',
        'subtext' => 'Get started by creating your first user',
    ],

    'confirm_delete' => 'Are you sure you want to delete this user? This action cannot be undone.',
    'confirm_delete_short' => 'Are you sure you want to delete this user?',

    // Status badges
    'status_invited' => 'Invited',
    'status_active' => 'Active',
    'status_suspended' => 'Suspended',

    // Invite page
    'invite_title' => 'Invite User',
    'invite_subtitle' => 'Send an invitation to a new user',
    'invite_notice' => 'The user will receive an email invitation to set up their account and sign in.',
    'resend_invite' => 'Resend Invite',
    'confirm_resend_invite' => 'Resend the invitation email to this user?',
];
