# Two-step verification and sign-in hardening: plan

Status: **agreed and built 2026-12-01**. Decisions are at the end.

Adapted from Steward's plan (`../church-mgt-system`, branch `feat/sign-in-two-step`,
`docs/plans/sign-in-two-step.md`, brytey2k/church-mgt-system#35), which follows biz-soft's
(`../business`, brytey2k/business-software#91 and #92). The IdP side is IAM's (brytey2k/iam#9 and #10).
This file keeps Steward's parts and notes where Flow Ledger differs.

## The problem

People can sign in to Flow Ledger with a password in two places, and neither asks for a second step:

- **Sys-admin console** (`landlord/sys-admin/login`, `Web\Landlord\Auth\LoginController::store()`):
  always on. Whoever has this password controls every organization's workspace, including impersonation.
- **Workspace sign-in page** (`/login`, `Web\Tenant\Auth\LoginController::login()`): on wherever the
  `LocalAuth` feature is active, which is every workspace by default (`LocalAuth::resolve()` returns true).

There's also a third way in: **resetting a password signs the person straight in**
(`ResetPasswordController::reset()`, `Auth::login($resetUser)`). Once two-step verification exists, this
would skip it. Steward had the same gap, found in its security review.

Unlike Steward, Flow Ledger's password forms are already rate-limited: `throttle:5,1` per IP on both
routes, and `LoginAttemptLimiter` locks an account for 15 minutes after 10 failures (with an email and an
activity-log entry on the workspace side). The reset form (`POST /reset-password`) has no throttle.

People who sign in through IAM get IAM's two-step verification when they've set it up. Flow Ledger can't
tell, though: it doesn't keep the ID token's `amr` claim, and it accepts a sign-in with no ID token at all
(`SsoController::callback()` only validates one `if (! empty($tokens['id_token']))`).

## The rule

Same as biz-soft and Steward: **whoever checked the password handles two-step verification. Nobody is
asked by both.**

| Sign-in | Who asks for the code | When it's required but wasn't done |
|---|---|---|
| Password on Flow Ledger (sys-admin or workspace) | Flow Ledger | Flow Ledger asks the person to set it up before anything else |
| Through IAM (sys-admin or workspace) | IAM | Flow Ledger sends the person back to IAM with `acr_values=mfa`. IAM asks for just the code (or to set it up) without signing them out, then returns them. Flow Ledger never shows its own code prompt. |

Where it's required:

- **Sys-admin console:** always, outside local development and tests (`mfa.landlord_required`).
- **Workspace:** when the workspace turns on "Require two-step verification". This includes workspaces with
  password sign-in turned off, where everyone comes through IAM.

Anyone can turn it on for themselves when it isn't required.

**Who it covers in a workspace:** every user. Flow Ledger has one kind of workspace account
(`App\Models\Tenant\User`: requesters, approvers, cashiers, administrators). There's no member/customer
portal to leave out, unlike Steward. The mobile app is a separate question (see "Not in this plan").

## Rollout order

1. IAM's two-step work (brytey2k/iam#9 and #10) deployed in the environment, and an ID token for Flow
   Ledger's client carries `amr` and `auth_time`.
2. Flow Ledger's `post_logout_redirect_uri` (the sign-in page) registered on its IAM client, for Part 6.
3. Then Flow Ledger. Deployed first, every IAM sign-in to the sys-admin console would look like it had no
   code, be sent to IAM for a step-up IAM can't yet answer, and fail.

Part 7 (hardening) and the throttling changes don't depend on IAM, so they can ship first if wanted.

## Part 1 — Building blocks (ported from Steward)

Port these, adapted to Flow Ledger's conventions (`declare(strict_types=1)`, `string|null`, PHPDoc array
shapes, repositories for queries, form requests for validation):

- **Packages:** `pragmarx/google2fa` (v8) and `bacon/bacon-qr-code` (v3). These are new dependencies, so
  they were approved with the plan on 2026-12-01.
- **`config/mfa.php`:** `totp_window`, `issuer` (defaults to `APP_NAME`, "Flow Ledger"), `recovery_codes`
  (8), `challenge_ttl_minutes` (5), `challenge_max_attempts` (5), `landlord_required` (false in `local`
  and `testing`).
- **Schema:**
  - Landlord migration: `mfa_secret` (encrypted text), `mfa_confirmed_at`, `mfa_last_used_step` on the
    central `users` table (`App\Models\Landlord\User`), and a `landlord_user_mfa_recovery_codes` table.
  - Tenant migration (`database/migrations/tenant/`): the same three columns on `users`, and a
    `user_mfa_recovery_codes` table.
  - Recovery codes are stored hashed. A code works once, and a TOTP step works once (`mfa_last_used_step`).
- **Models:** the `HasMfa` concern on `App\Models\Landlord\User` and `App\Models\Tenant\User`, the two
  recovery-code models, and factory states for "two-step on".
- **Services:** `App\Services\Auth\MfaService` (set up, confirm, verify, recovery codes, turn off or reset)
  and `MfaChallenge` (the half-signed-in state between password and code, kept in the session per guard,
  with its time limit and attempt count). Flow Ledger has no `Services\Auth` folder yet; the closest
  existing place is `app/Services/`, so they go there unless you prefer the subfolder.
- **Login throttling — extend `LoginAttemptLimiter`, don't port `LoginThrottle`.** What it already does
  covers Steward's per-account bucket (10 failures / 15 minutes, reserved before the check so parallel
  requests can't slip past), and the routes' `throttle:5,1` covers the per-IP side. Changes:
  - **Wrong codes count.** The code page reserves an attempt against the same account key before checking
    the code, and a wrong code at the limit locks the account like a wrong password (same email and
    activity-log entry on the workspace side).
  - **Don't clear on the password alone.** Today a correct password clears the account's counter. For
    someone with two-step on, it's cleared only after the code is accepted. Otherwise each correct password
    would buy 5 fresh code guesses, without limit.
  - **Throttle the new routes and the reset form:** `throttle:5,1` on both code-page POSTs and on
    `POST /reset-password`.
  - Steward's account+IP and failures-only per-IP buckets aren't added. Decision 5.
- **The workspace setting:** a new `SettingKey::RequireTwoStep` in the tenant `settings` table, read and
  written through `SettingsService` (`requiresTwoStep()` / `setRequiresTwoStep()`), as in Steward.
  Flow Ledger keeps workspace settings as key/value rows too.
- **Recovery command:** `php artisan landlord:reset-mfa {email}`, for a sys-admin who has lost both their
  phone and their recovery codes.

## Part 2 — Password sign-ins

### Sign-in

`Web\Tenant\Auth\LoginController::login()` and `Web\Landlord\Auth\LoginController::store()`: after the
password is accepted (and, on the workspace side, after the existing invited-account and
`VerifyLoginWithIdp` checks), a person with two-step verification turned on isn't signed in yet:

1. Sign them back out, start `MfaChallenge` (keeping "remember me"), and redirect to the code page.
2. The code page accepts an authenticator code or a recovery code.
3. On success, finish the sign-in: session regenerate, `SessionInvalidatorInterface::track()`, the
   `intended` redirect.

Step 3 becomes one shared "finish signing in" helper per guard, used by the password form, the code page
and the reset form. **Found while reading:** the workspace password form never calls
`SessionInvalidatorInterface::track()` (only `SsoFinalizeController` does). `track()` is what clears the
24-hour `force_logout:{id}` flag. So after a sys-admin's "Force sign-out", or a sign-out from the mobile
app (`Api\Tenant\LogoutController` also calls `invalidate()`), a person who signs back in with a password
looks like they'll be signed straight out again by `CheckForceLogout` for up to 24 hours. Calling
`track()` in the shared helper fixes this. Decision 6.

New routes and pages:

- Workspace: `mfa.challenge` (GET and POST), `tenant/auth/mfa-challenge.blade.php`.
- Sys-admin: `landlord.mfa.challenge`, `landlord/auth/mfa-challenge.blade.php`.

### Password reset

`ResetPasswordController::reset()` keeps changing the password, clearing the lockout and revoking other
sessions. Then:

- someone with two-step on goes through the code page (an `MfaChallenge`) instead of `Auth::login()`;
- someone without it is signed in as today, and the workspace middleware sends them to set it up if the
  workspace requires it.

### Setting it up and managing it

- Workspace: `/account/two-step` beside the existing `/password/change`. It covers setting up (QR code and
  a key to type in), recovery codes (shown once, make new ones) and turning it off (asks for a current
  code). It's only for people who sign in with a password.
- Sys-admin: the same at `landlord/sys-admin/account/two-step`.
- Both user menus (`tenant/partials/topbar-user-dropdown.blade.php`,
  `landlord/partials/topbar-user-dropdown.blade.php`) get a "Two-step verification" item.

### Resetting another person's two-step verification

- **On the users page,** someone with `ManageUserPermissions` can reset a user's two-step verification
  (lost phone). The user sets it up again at their next sign-in if the workspace requires it. Recorded in
  the activity log. Port biz-soft's `UserMfaController`. Steward used `AccessUsers`; Flow Ledger's
  `AccessUsers` also allows editing users, so the stronger permission fits better here. Decision 2.
- **In the sys-admin console (new compared with Steward):** the tenant "User admin" page already has
  "Force sign-out" and "Unlock" (`TenantUserAdminService`). Add "Reset two-step verification" there,
  for when a workspace's only administrator has lost their phone. Recorded in the landlord audit log.
  Decision 3.

## Part 3 — Single sign-on sign-ins

### Read IAM's proof

- `SsoClientService::validateIdToken()` returns an `IdTokenIdentity` (`sub`, `amr`, `authTime`,
  `usedSecondStep()`), as in Steward. `amr` comes from the signed ID token, not userinfo.
- `SsoController::callback()` **requires** an ID token. A token response without one fails the sign-in.

### Keep it with the session

Add `App\Support\Auth\IdpSignIn` (`remember()`, `isIdpSignIn()`, `usedSecondStep()`, `stepUp()`).

- **Sys-admin:** `loginAsLandlord()` stores it after `regenerate()`.
- **Workspace:** `routeToTenant()` adds `amr`, `auth_time` and the ID token (for Part 6) to the one-time
  hand-off entry (`sso_login:{tenant}:{token}`, 30 seconds), and `SsoFinalizeController::complete()` stores
  them. Both the bound path and the "confirm who you are" path go through `complete()`, so both are covered.

### Ask IAM for the code (step-up)

- `SsoController::redirect()` accepts `step_up=1`. It adds `acr_values=mfa` to the authorisation URL and
  remembers the request beside the PKCE verifier (`sso_step_up:{state}`).
- **Workspace step-ups go through `sso.start`, not straight to the central redirect.** This differs from
  Steward: Flow Ledger binds the sign-in to the browser (`SsoStartController` sets a secret cookie and
  sends its hash as `bind`). A step-up that skipped it would land on the "confirm who you are" page.
  `SsoStartController` passes `step_up=1` on.
- `SsoController::callback()`:
  - Handles IAM's `error` parameter. Today an error response falls through to "missing parameters".
  - After a step-up request, `access_denied`, `interaction_required` or an ID token still without `mfa`
    fails with "Your organization requires two-step verification, and the code wasn't entered."
    It never starts another step-up, which prevents loops.
- `IdpSignIn::stepUp()`:
  1. Signs the person out of Flow Ledger only, not IAM.
  2. Keeps the page they asked for (GET requests only) as the intended URL.
  3. Redirects to the step-up start (`sso.start?step_up=1` for a workspace, `sso.redirect?step_up=1&return_to=<sys-admin sign-in>`
     for the console).

## Part 4 — The two middlewares

Register both in `bootstrap/app.php`:

- **`RequireLandlordMfa`** on the `auth:landlord` group, when `mfa.landlord_required`:
  - IAM sign-in with a code → continue.
  - IAM sign-in without one → step-up.
  - Password sign-in without two-step verification → its setup page, and nothing else until it's done.
  - Exempt: its own two-step routes, sign-out and the session keep-alive.
- **`RequireTenantMfa`** on the workspace `['auth', 'check.force.logout']` group, when the workspace
  requires two-step verification:
  - IAM sign-in with a code → continue.
  - IAM sign-in without one → step-up. This includes every session in a workspace with password sign-in
    turned off, since it has no local setup pages to send people to.
  - Password sign-in without two-step verification → its setup page.
  - Exempt:
    - its own routes, both sign-outs, `exit-impersonation` and the session keep-alive (so the idle-timeout
      ping doesn't get redirected);
    - a sys-admin impersonating a user (the `impersonated` session flag), who must never set up a phone
      on, or be asked for the code of, someone else's account.

  Flow Ledger has no forced password change any more (`must_change_password` was dropped), so there's no
  exemption for it.

Both run on every request, so turning the setting on also catches sessions that are already open.

## Part 5 — The workspace setting

- Add a "Require two-step verification" card on the users page, like biz-soft's and Steward's. It's visible
  to people with `AccessUsers` and changeable by people with `ManageUserPermissions` (decision 2).
- Wording follows the workspace's sign-in setup:
  - **Password sign-in on:** people who sign in with a password set it up in Flow Ledger. People who use
    single sign-on use their single sign-on account's.
  - **Password sign-in off:** everyone uses two-step verification in their single sign-on account, and is
    asked to set it up there if they haven't.
- The users list shows a "Two-step on" badge for password users.
- Turning it on or off is recorded in the activity log.

## Part 6 — "Sign out of all apps"

Today both user menus have only "Sign out", which ends the Flow Ledger session only. There's a central
`sso.logout` route that goes on to IAM's `/connect/end-session`, but nothing links to it, it sends no
`id_token_hint` (so IAM shows its confirmation page), and it can't work for a workspace: it lives on the
central domain, and Flow Ledger's session cookie is host-only (`SESSION_DOMAIN=null`), so it never sees the
workspace session.

- Keep the ID token in the session (sys-admin, and the workspace hand-off from Part 3).
- Add `logout.everywhere` on the workspace domain and `landlord.logout.everywhere` on the console. Each
  signs out here, then sends the person to IAM's end-session endpoint with `id_token_hint` and
  `post_logout_redirect_uri` (the matching sign-in page), so IAM signs them out without its confirmation
  page.
- Remove the unused central `sso.logout`, or point it at the same code. It has a test; nothing else uses it.
- Both user menus show "Sign out of all apps" under "Sign out", only for single sign-on sessions.
- After a plain sign-out, the sign-in page says the person is still signed in to their single sign-on
  account, with a link to sign out of that too.

## Part 7 — Single sign-on hardening

Flow Ledger already has some of what Steward added: `return_to` is checked (`isAllowedReturnUrl()`), the
`state` is tied to a cookie, and the workspace hand-off is bound to the browser. Still to do:

- **Nonce:** `redirect()` creates a nonce, keeps it beside the PKCE verifier, and sends it to IAM. The
  callback refuses an ID token whose `nonce` doesn't match.
- **Signing keys by `kid`:** today `getIdpPublicKeyPem()` caches the first RSA key (`sso_idp_public_key`) for
  an hour, so a key rotation at IAM breaks sign-in until the cache expires. Instead:
  - pick the key named by the token's `kid`, cached per key;
  - fetch the JWKS again for an unknown `kid`, at most once per cooldown;
  - keep using a known key while IAM's JWKS can't be reached.

  **Wider than Steward:** four places use the single cached key here, and all move to the `kid` lookup:
  the ID token, back-channel logout (`BackchannelLogoutController`), the mobile API's `IamJwtGuard`, and
  `IamProvisionTokenVerifier`. In Steward the last two already picked the key by `kid`. So a rotation today
  would also break the mobile app and workspace provisioning. A numeric `kid` such as IAM's `"1"` must work.
- **Error codes, not free text:** `failRedirect()` puts English message text in `?sso_error=`, and the
  workspace sign-in page prints whatever is there, so a crafted link can put any text on the sign-in page.
  Instead, it sends a code from a new `App\Enums\SsoError`, and the page shows that code's fixed, translated
  message. Unknown codes are ignored.
- **IdP errors:** the callback handles IAM's `error` parameter (Part 3).
- **The ID token's `sub` must match userinfo's.**
- **IAM's response bodies stay out of the logs:** `exchangeCodeForTokens()` and `fetchUserInfo()` put
  `$response->body()` in their exception messages, which `callback()` logs. Keep only the status and the
  OAuth error code. An unreachable IAM (`ConnectionException`, which isn't a `RuntimeException`) becomes a
  handled sign-in failure, not an HTTP 500.
- **The hand-off redirect sends `Referrer-Policy: no-referrer`**, since its URL carries the one-time token.
- **Sys-admin SSO failures:** the console's "Sign in with SSO" button sends no `return_to`, so a failure
  ends on a bare 403 page, and `landlord/auth/login.blade.php` doesn't show SSO errors. It sends
  `return_to` and the page shows the `SsoError` message.

## Translations

Flow Ledger ships English and French (`lang/en`, `lang/fr`). Every new string goes through `__()`, mostly
in `lang/*/auth.php` and `lang/*/users.php`, and is translated in both.

While touching them, the hard-coded English messages in the sign-in code move to `__()` too: "The provided
credentials do not match our records." (both sign-in controllers), "Access denied. Please contact your
administrator." (workspace sign-in and reset), and the SSO failure texts that become `SsoError` messages.

## Demo data

No change. The demo workspace (`php artisan demo:seed`, through `DemoDataService`: `admin@demo.test` and
`<first>.<last>@demo.test`) signs in with passwords and keeps two-step verification off, so the demo
accounts and the user-guide screenshots and videos keep signing in without a code. The sys-admin requirement is off locally (`landlord_required` is false in `local`).

## Tests

Pest, in `tests/Feature/Auth`, `tests/Feature/Landlord/Auth`, `tests/Feature/Users` and `tests/Unit`.

- **Building blocks:** setup and confirm, a wrong code, a replayed code, a recovery code used twice, new
  recovery codes replacing the old ones, turning it off, the reset command.
- **Throttling** (extend `LoginAttemptLimiter`'s tests and `LoginLockoutTest`): wrong codes count against
  the account; a correct password alone doesn't clear the counter for someone with two-step on; the code
  page and reset form are throttled.
- **Workspace password sign-in:**
  - With two-step verification: code page, then in.
  - "Remember me" survives the code page.
  - A wrong code five times starts the sign-in again.
  - The code page has a time limit.
  - Signing in clears the `force_logout` flag (decision 6).
- **Password reset:** with two-step on → code page, not signed in; without → signed in as today.
- **Sys-admin password sign-in:** the same, plus setup is required before anything else.
- **Single sign-on** (`SsoControllerTest`, `SsoFinalizeControllerTest`, `SsoClientService` unit tests):
  - `validateIdToken()` returns `amr`, and tolerates its absence.
  - A sign-in with no ID token fails.
  - `step_up=1` adds `acr_values=mfa`; `sso.start?step_up=1` passes it on with the binding.
  - The callback after a step-up: with `mfa` → in. Without → the failure message, with no new redirect.
    `error=access_denied` and `interaction_required` → the failure message.
  - The workspace hand-off carries `amr`, through both the bound and the confirm paths.
- **Middlewares:**
  - Sys-admin: IAM with `mfa` → in; IAM without → step-up; password → setup.
  - Workspace requiring it, with password sign-in on and off: IAM with `mfa` → in; without → step-up;
    password → setup.
  - Impersonation and the keep-alive are exempt.
  - Turning the setting on catches an open session.
  - Setting off → nobody is redirected.
- **Users page:** the card and its wording for both sign-in setups, permissions, the reset with its
  activity-log entry.
- **Sys-admin user admin:** the reset, and its audit-log entry.
- **Part 6:** both sign-outs on both domains, `id_token_hint` sent, and the menu item only for single
  sign-on sessions.
- **Part 7:**
  - a wrong or missing nonce is refused;
  - the key is picked by `kid`, including a numeric one, for all four callers; an unknown `kid` refetches
    once per cooldown;
  - a known key keeps working while the JWKS can't be reached;
  - failures redirect with a code, never text, and free text in `sso_error` is ignored;
  - `sub` mismatch fails; an unreachable IAM is a handled failure; no response body in the log.

Run on the host (Flock): `composer test -- --filter=...` while building, `composer test-tia` at the end
(falling back to `composer test-parallel` if in doubt), then `composer run pint-dirty` and
`composer run phpstan`. Then click through the flows in a browser. The stale Playwright suite (`e2e/`) was
removed on 2026-12-01 rather than kept up to date.

## User guide (`resources/docs`)

- A new chapter, `two-step-verification.md`. Flow Ledger orders chapters by the `order:` front matter (there's
  no `config/guide.php`), so it gets an order right after "Getting started" and the others move down one.
  It covers:
  - setting it up and signing in with a code;
  - recovery codes;
  - what to do with a lost phone;
  - requiring it for everyone;
  - resetting someone else's;
  - signing in through single sign-on, where the provider asks for the code and Flow Ledger never asks
    again.
- `getting-started.md`:
  - `#signing-in` and `#account-security`: point to the new chapter, and say wrong codes count toward the
    lockout;
  - the two ways of signing out;
  - remove the "Change Password screen" paragraph: that flag was dropped and the screen no longer appears.
- `settings.md` `#sso-settings`: one line that administrators can require two-step verification for single
  sign-on users too.
- `roles-permissions.md`: who can require two-step verification and reset someone's.
- `troubleshooting.md`: "I lost my phone" and "I'm asked for a code by my single sign-on provider".
- Screenshots (`resources/docs/images/*.webp`) of the setup page, the code page and the users-page card, in
  the guide's usual style.

## Decisions (2026-12-01)

1. **Sys-admin password sign-in stays**, with two-step verification required, as a way in when IAM is down.
2. **The workspace setting lives on the users page**, as in Steward and biz-soft. `ManageUserPermissions`
   changes it and resets someone's two-step verification.
3. **Sys-admins can reset a workspace user's two-step verification** from the console's tenant User admin
   page, recorded in the landlord audit log.
4. **Authenticator app and recovery codes only.** Text-message or email codes may come later.
5. **Throttling extends `LoginAttemptLimiter`.** Steward's `LoginThrottle` isn't ported.
6. **The `force_logout` flag is fixed here**, in the shared "finish signing in" step.
7. **Parts 6 and 7 are in.**
8. **Every workspace user is covered.** There's no member portal to leave out.

## Not in this plan

- **The mobile app's API** (`auth:iam_jwt`). It signs in through IAM, so IAM's two-step applies to it.
  Making it refuse tokens without a code when the workspace requires one would need IAM to put `amr` in
  access tokens, so it's left for later.
- **Back-channel logout for sys-admins.** `BackchannelLogoutController` needs a `tid` and only ends
  workspace sessions, so an IAM sign-out doesn't end a sys-admin's console session. It's unchanged here.
- **Text-message or email codes** (decision 4).
