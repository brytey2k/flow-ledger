---
title: Roles & Permissions
description: "Creating roles, assigning permissions, and understanding how branch access and the permission escalation guard work."
order: 9
---

## How permissions work {#how-permissions-work}

Every capability in Flow Ledger — viewing, creating, deleting, approving, disbursing, and so on, across every module — is backed by an individual **permission**. A **Role** is simply a named bundle of permissions; users get access by being assigned one or more roles under **Settings → Users**, or by being granted a permission directly.

A brand-new organization starts with a single **admin** role holding every permission, assigned to the first account. From there, it's up to your organization's administrators to create narrower roles — for example an "Approver" role that can only review and approve requests.

## Creating roles and assigning users {#creating-roles}

Under **Settings → Roles**, click to create a new role, give it a name, and tick the permissions it should carry from the full checkbox list — or use **Select All Permissions** for a broad role. Under **Settings → Users**, assign one or more roles to each user, or grant individual permissions directly if a single extra capability is all they need.

![The Create User form](images/roles-permissions-new-user.webp "Pick the user's branch and roles; they are emailed an invitation")

![Managing the Finance Officer role's permissions](images/roles-permissions-role-permissions.webp "Permissions are grouped by area")

Two permissions cover the [Accounting Integration](/docs/accounting-integration/): **Manage accounting integration** for its settings and account choices, and **View ledger postings** for the [Ledger Postings](/docs/accounting-integration/#ledger-postings) page. Keep the first to the few people who look after your books.

**Manage ussd** covers your organization's [USSD codes](/docs/ussd/#for-administrators) and settings. Where you can, keep it away from people who approve or disburse advances; see [Keeping your code safe](/docs/ussd/#keeping-it-safe).

To start a new role from an existing one, use **Clone role** on the Roles list: the copy gets the same permissions under a new name (users are not copied). Clone is only offered for roles whose every permission you hold yourself — see [the permission escalation guard](#escalation-guard).

The **Manage user permissions** permission also covers [two-step verification](/docs/two-step-verification/): requiring it for everyone, and resetting it for someone who has lost their phone.

A role can't be deleted while any user still holds it — reassign or remove those users first.

![The Roles list with user and permission counts](images/roles-permissions-roles.webp "Each role with how many users hold it")

## The permission escalation guard {#escalation-guard}

> You can never grant a role, or a user directly, a permission that you don't hold yourself. This stops anyone from accidentally (or deliberately) creating a role more powerful than their own account.

In practice this means the screens only offer what you can grant:

- When creating, inviting or editing a user (including creating a login from a staff record), the role list only shows roles whose every permission you hold.
- When managing a role's or a user's permissions, the checklist only shows permissions you hold.
- **Clone role** only appears on roles whose every permission you hold.

Roles and permissions the user or role **already has** always stay on the form, ticked, even if you couldn't grant them yourself — so saving never quietly removes them. You can untick them to take them away.

If your organization ends up needing a permission granted that nobody currently holds, that's a support situation — see [Contact support](/docs/troubleshooting/#support). Flow Ledger's platform team can see the full list of permissions the app defines.

## Branch-scoped visibility {#branch-visibility}

By default, a user only sees data — requests, cashbooks, reports — for their own branch. A separate permission extends this to a branch plus every branch beneath it in the [branch tree](/docs/branches/#branches). This is why two people with what looks like "the same" role can still see different amounts of data, if their branch assignments differ.

Next, see the full list of reports available and how they respect this same branch scoping in [Reports](/docs/reports/).
