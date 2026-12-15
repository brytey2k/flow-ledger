# USSD pilot: plan

Status: **steps 1 to 5 built and deployed, 2026-12-15** (off for every tenant), and run through Arkesel's simulator the same day. Step 6's security review and guide are done; the real dial and the pilot are left, see [Going live](#going-live). Put Arkesel's addresses in `ARKESEL_USSD_IPS` once it confirms them. Decisions are
at the end.
Checked against `main` at `659287d`.

## The goal

Let field staff without internet or a smartphone dial a code to:

1. **Request an advance.**
2. **Check their payment requests.**
3. **Check their retirements**, including advances they still have to retire.

Everything else stays on the web: approvals, expense claims, filing a retirement, editing, cancelling and
disbursing.

**There are two kinds of USSD code, and both are built here:**

- **A tenant's own code.** The tenant has the provider account and pays for it. It only ever reaches that tenant.
- **A shared code.** Flow Ledger has the provider account and pays for it. It reaches any tenant allowed to use it,
  and asks which one when the caller is in more than one.

Both go through Arkesel first. The first tenants are expected to bring their own code. A shared code goes live when
Flow Ledger gets one and enters it in the sys-admin console.

## What the user sees

The first dial, after setting a PIN on the web (Part 2):

```
Flow Ledger
Enter your activation code
> 482913
USSD is now active for Acme Ltd.
Dial again to start.
```

Every dial after that:

```
Choose organisation          (shared code only, and only if there's more than one)
1. Acme Ltd
2. Beta Ltd

Acme Ltd
Enter your PIN

1. Request advance
2. My requests
3. My retirements
```

**Request an advance**

```
Amount in GHS                > 200
What is it for?              > Fuel to Tamale
Request GHS 200.00 for Fuel to Tamale?
1. Submit  2. Cancel         > 1
Request #123 submitted. Waiting for: Branch Manager
```

**My requests** lists the last five, newest first. Choosing one shows its amount, status and, while it's in
workflow, the stage it's waiting on. A sent-back request says to sign in on the web to fix it.

**My retirements** has two lists, five entries each:

```
1. Advances to retire (2)    -> #118 GHS 500.00, paid 03 Dec
2. Submitted retirements     -> #41 for advance #110: Approved. Refund GHS 20.00 to company
```

- "Advances to retire" means disbursed advances with no retirement, or only cancelled ones.
- The second list covers every status. A draft says "Not submitted yet", a sent-back one says to fix it on the
  web, and an approved one says it's waiting to be settled.

Screens stay within 160 characters until Arkesel confirms its limit. Long names and purposes are
shortened. `0` goes back.

## How it fits together

```
Telco -> Arkesel -> POST /api/ussd/arkesel/{token} (central domain)
                      |- token -> channel -> the tenant that owns the code, or shared
                      |- phone number -> activated account: in that tenant only, or
                      |                  in every tenant allowed to use shared codes
                      |- organisation, if shared and more than one
                      |- PIN
                      `- $tenant->run(...) -> existing services, in that tenant's database
```

The route goes in `routes/api.php`, beside `/idp/tenants`. It's on the central domain so that one address works for
every tenant and for the shared codes.

The provider is in the path so each provider's requests go straight to the code that understands them. The token alone
decides the channel, and the request is refused if the channel's provider isn't the one in the path.

**A tenant's code only ever reaches that tenant.** If the number is active in another tenant but not this one, the
caller gets "This number is not registered for USSD", with no hint about the other one.

**A shared code searches every tenant allowed to use it:**

- No usable account: "This number is not registered for USSD".
- One: straight to that organisation's PIN.
- Several: the organisation menu, then that organisation's PIN. Long names are shortened, and more than five
  organisations go onto a second screen.

Only organisations the caller could really use are listed, so the "Checked on every dial" checks below, and the
suspension and maintenance checks, run before the menu. Once an organisation is chosen, the session stays with it. To
switch, dial again.

The menu comes before the PIN, so someone holding the phone can see which organisations its owner belongs to. That's
accepted: it shows names only.

## Part 1: Channels and phone directory

### Channels

A new **central** table, `ussd_channels`, with one row per USSD code. **An owner can have any number of codes, with the
same provider or different ones.** That goes for tenants and for Flow Ledger's shared codes. So `tenant_id` is
not unique; `(provider, tenant_id, service_code)` and `token_hash` are. Nobody proves a code is theirs, so one tenant adding it doesn't stop its real owner.

| Column | Purpose |
|---|---|
| `tenant_id` | The tenant that owns the code. Null means a shared code |
| `provider` | `arkesel` for now (an enum) |
| `service_code` | What people dial, such as `*928*624#`. For display |
| `provider_user_id` | The `userID` Arkesel gives the tenant; must match on every request. Empty accepts any, for testing in Arkesel's simulator |
| `token_hash` | Hash of the secret token in the callback URL |
| `allowed_ips` | The IP addresses and ranges (IPv4 or IPv6) this code's requests may come from |
| `name` | A label to tell codes apart, such as "Main code" |
| `is_active` | Off until it's been tested. Each code is turned on and off separately |

A tenant administrator manages the list of codes under **Settings -> USSD**, with a new `PermissionKey`
(`ManageAccountingIntegration` and `/settings/accounting` are the closest existing example):

1. Flow Ledger creates the callback URL and shows it once.
2. They give that URL to Arkesel as the endpoint when subscribing.
3. They enter the code, the `userID` Arkesel gives them, and Arkesel's IP addresses, then test and turn it on.

They can replace a code's URL at any time, which stops the old one at once.

**All of a tenant's codes lead to the same place:** the same accounts, PIN, lockout count, menu and maximum amount.
People activate once and can dial any of them, so a second code can serve as a backup if a provider is down.

**Shared codes** are managed the same way by sys-admins, on a new console page, `landlord/sys-admin/ussd-codes`. Adding
one needs no deployment: create it, give Arkesel the callback URL, enter the code, `userID` and IP addresses, test it, and turn it
on. Changes go in the landlord audit log.

### Who may use the shared codes

Flow Ledger pays for them, so each tenant needs a second feature flag, `FeatureFlag::UssdSharedCodes`, **off by
default**, on top of the main `FeatureFlag::Ussd` (Part 5). It can be turned on with or without the tenant having its
own code. Turning it off leaves their own codes working; turning `Ussd` off stops both.

### Usage

A central table, `ussd_session_logs`, gets one row per session: channel, tenant (empty until one is known), start time,
last activity and outcome (finished, dropped, not registered, locked). It holds no phone numbers or input. The shared
codes page shows sessions per month by code and by tenant, with those that never reached a tenant shown separately.
Tenants see the same for their own codes on their settings page.

These are our own counts, so compare them with Arkesel's bill rather than treating them as the bill.

### Phone directory

A new **central** table, `phone_accounts`, and `App\Models\Landlord\PhoneAccount` (using `CentralConnection`):

| Column | Purpose |
|---|---|
| `tenant_id` | Foreign key to `tenants`, deleted with the tenant |
| `user_id` | The user's id in that tenant's database (no foreign key is possible across databases) |
| `phone` | `+233XXXXXXXXX` |
| `pin` | Hashed, then encrypted |
| `failed_pin_attempts`, `locked_at` | Lockout |
| `activation_code`, `activation_expires_at`, `activation_attempts` | Pending activation; the code is hashed |
| `activated_at` | Null until the phone is proven |

Unique on `(tenant_id, phone)` and on `(tenant_id, user_id)`, so uniqueness is **per tenant**, as decided.
The account belongs to the tenant, not to a code, so the same activation and PIN work on all the tenant's codes, and
on the shared ones if the tenant may use them.

It's named for what it holds, a phone number linked to a tenant's user, because other phone channels such as WhatsApp or
voice menus could use it later. Nothing is added for them now. `ussd_channels` keeps its name: dialled codes and
callback tokens only make sense for USSD.

**Don't treat an activated number as proof of identity elsewhere**, such as for password resets or sign-in codes. It
was proven through the tenant's own USSD code, and whoever controls that code's callback URL could fake it (see
"Proving a request came from Arkesel").

**The staff list is the source of numbers.** Nothing is copied to the central table in bulk. A row is added when
someone starts activation. This gives the same result as importing numbers as "unverified", without holding the
numbers of people who never use USSD in the central database, and with less to keep in sync.

**Checked on every dial.** The central row only says where to look. Before showing the menu, and again before
submitting, the tenant's database must confirm that:

- the user exists and is active (`User::isActive()`);
- their staff record exists, has a branch, and still has **this** phone number.

So a suspended user, a deleted staff member or a changed number stops working at once, even if clean-up failed.
Clean-up still happens: `StaffService::update()` removes the row when the phone changes, `StaffService::delete()`
and `UserService::delete()` remove it, and `TenantResetService::reset()` removes all of that tenant's rows.

### Phone format

`PhoneNumberFormatter::assemble()` has two gaps to close first:

- It doesn't recognise a dial code typed into the number field. Ghana with `+233 24 412 3456` becomes
  `+233233244123456`.
- With no country, it stores the digits with no `+`. The staff import allows this.

Fix the first in the formatter. For the second, activation refuses any number that isn't `+233` and nine digits,
and asks the person to have their staff record corrected. The pilot is **Ghana numbers only**.

To stop new bad numbers, the staff form and import also check a Ghana number's length, and the import refuses a row
that has a number but no country.

### Fixing existing numbers (sys-admin console)

A new page for each tenant, `landlord/sys-admin/tenants/{tenant}/phone-numbers`, linked beside **Fix-ups**. It isn't
a `TenantFixUp`, because those act on one record by its id and this needs a list to review. It lists only the staff
whose number has a problem:

| Problem | Example | Suggested fix |
|---|---|---|
| Dial code entered twice | `+233233244123456` | `+233244123456` |
| No country code | `244123456` | `+233244123456`, if it has nine digits |
| Stored with spaces or symbols | `+233 24 412 3456` | `+233244123456` |
| Wrong length or unreadable | `+23324412` | None: type the right number |
| Same number on two staff records | | None: correct or clear one of them |

- Each row shows the name, branch, current number and suggestion, which can be edited. The sys-admin ticks rows and
  applies them together. **Nothing changes without being ticked.**
- "No country code" rows aren't ticked by default, since Ghana is only a guess.
- A valid number from another country isn't a problem, so it isn't listed.
- If a number has changed since the page was opened, that row is skipped and reported.
- Changes go through a new `StaffService` method, so a USSD account on the old number is removed as for any other
  change.
- `AuditLogRecorder` records who ran it, the staff ids and the counts, but not the numbers. The tenant's activity log
  keeps the old and new number, so a mistake can be undone.

The checking logic is a service of its own, so there's no Artisan command.

## Part 2: Activation and PIN

A new workspace page, `/account/ussd`, beside `/account/two-step`:

1. It shows the phone number on the person's staff record. They can't change it here.
2. They choose a 4-digit PIN and enter it twice. PINs that are easy to guess are refused: repeated digits or pairs, digits in order, a line down the keypad, and the end of their own number (`0000`, `1212`, `1234`, `2580`). The page
   advises against reusing a PIN from another organisation or Mobile Money.
3. It shows a 6-digit activation code, valid for 10 minutes, and the codes they can dial: the tenant's own active ones, and
   the shared ones if the tenant may use them.
4. They dial from that phone and enter the code. The number must match, which proves they have the phone.

On a shared code, someone already active in one organisation may be activating for another. If their number has a
pending activation, they're asked for its code first, and `0` skips to the normal menu. The code decides which
organisation is activated. A wrong code counts against every activation pending for that number.

After five wrong codes, the activation is void and they start again on the web.

**They need web access once**, for example on an office computer, and a user account linked to their staff
record. An administrator can't activate for someone else, since they'd then know the PIN. As with two-step
verification, a sys-admin impersonating a user can't use this page.

The same page lets them change the PIN (which needs a new activation) or turn USSD off.

**PIN rules**

- Hashed, with the hash encrypted through an `encrypted` cast. A 4-digit PIN has only 10,000 possibilities, so a
  hash alone would fall quickly if the database leaked.
- Each attempt is counted **before** the PIN is checked, with one atomic update, so parallel sessions can't get
  extra guesses. `LoginAttemptLimiter` uses the same approach.
- Five wrong PINs in a row lock USSD for that tenant account. The count is kept in the database, so redialling
  or clearing the cache doesn't reset it.
- Only setting a new PIN on the web unlocks it. It's never reset over USSD or SMS.
- Activation, lockout, PIN changes and turning it off go in the tenant's activity log, and the person is emailed.

**SIM swap:** the PIN is the main protection. Arkesel's docs don't mention a SIM-change check, so the pilot assumes
there isn't one. A reset needs a web sign-in, so a stolen number alone isn't enough.

## Part 3: Arkesel and sessions

### What Arkesel sends

From the [API reference](https://developers.arkesel.com/#/api-reference), read 2026-12-15. Requests and replies are
JSON, by `POST`:

| Request field | Example | How we use it |
|---|---|---|
| `sessionID` | `2005506191900168` | The same for the whole session |
| `userID` | `USSD_DOCUMENTATION` | Must match the channel's, if it has one |
| `newSession` | `true` | Starts a session |
| `msisdn` | `233271231234` | No `+`, so add it before the lookup |
| `userData` | `*928*1#`, then `1` | The dialled code first. The examples then show only the newest entry |
| `network` | `AIRTELTIGO` | Not used |

The reply repeats `sessionID`, `userID` and `msisdn` exactly, and adds `message` and `continueSession`.

Arkesel's [product page](https://arkesel.com/ussd/) shows a different format (`serviceCode`, `text`, and replies
starting `CON` or `END`). **We build to the API reference** and don't wait for Arkesel to confirm it. If it turns out to be wrong,
only the Arkesel class changes.

Arkesel's format stays in one class, so the menu doesn't depend on it. There's no general provider interface yet:
it can be drawn out when a second provider shows what really differs. A local-only
`php artisan ussd:simulate {phone} {--tenant=}` sends the same JSON, so everything can be built and tested without
Arkesel. It sets up a test code, `*000#`, with a new callback URL on each run, and prints the URL.

### Testing with Arkesel's simulator

Arkesel's web console has a simulator: **USSD -> Test My Service**. It calls from Arkesel's servers, which need a public
HTTPS address for the local copy:

- Use demo data only. Use a tunnel such as `flock share` or ngrok, with a filter in front that lets through only
  `POST /api/ussd/arkesel/{token}`. Otherwise the whole local app is public while it's open.
- Give it a test code of its own with an empty Arkesel user ID and IP list, and turn it off afterwards.
- Put the tunnel's address in place of the local one in the callback URL. The token stays the same.

**What the run on 2026-12-15 showed:**

- The request is exactly what the API reference describes: JSON, with `newSession` as a true boolean.
- `userData` holds only the newest entry.
- With no subscription linked, the simulator makes up a new `userID` for each session. The reference says a live
  code's is created when subscribing, so it should be fixed. Check that on the first real dial.
- Its requests came from `66.94.111.151`. Live ones may come from elsewhere, so ask Arkesel before relying on it.
- Requesting an advance (with an amount over the maximum first), My requests, My retirements, a wrong PIN and an
  unknown number all worked. Our replies took under 0.4 seconds.

**It can't prove everything.** It skips the phone networks and Arkesel's live service, so it won't show real timeouts,
message limits, repeated calls or which IP addresses Arkesel uses. One real dial on a live code is still needed before
the first tenant uses it.

### Proving a request came from Arkesel

Arkesel signs its SMS and voice callbacks, but its docs say USSD signing
[isn't available yet](https://developers.arkesel.com/#/webhook-signature-verification). So:

- the callback URL contains a long random token, unique to the channel. Only its hash is stored;
- the `userID` must match the channel's, if one is saved. This catches mistakes, but it isn't a secret;
- HTTPS only, and the token is kept out of nginx's access log, Laravel's logs and Sentry. Production
  nginx needs its own `location` for `/api/ussd/`. Its config isn't in this repository, which has only the Docker one;
- calls are rate-limited per channel, and per phone number on each channel. A limit on the number alone would let one tenant
  fake calls on its own code and block that number on everyone else's;
- each channel has its own list of allowed IP addresses, checked in Laravel (see below);
- when Arkesel adds USSD signing, require it.

**Allowed IP addresses**

- A request from an address not on the channel's list is refused before anything else is read. Ranges are checked with
  Symfony's `IpUtils`.
- New Arkesel codes start with Arkesel's known addresses from config, once Arkesel confirms them, so people don't have
  to type them. Changing the config later doesn't change existing codes, so the page needs updating if Arkesel moves.
- **An empty list allows every address. With one or more entries, only those are allowed.** The page warns about this, more strongly for shared codes. `0.0.0.0/0` and `::/0`
  are refused.
- The page shows the last refused address and when, so a changed Arkesel address is easy to spot.

**This needs a fix first.** `bootstrap/app.php` trusts every proxy (`at: '*'`), so Laravel believes whatever address a
caller puts in `X-Forwarded-For`. Tested on 2026-12-15: a forged header wins in Laravel, with nginx alone and behind a load
balancer, unless production nginx already replaces the header (not checked). Instead, name the real proxies in an environment variable, `TRUSTED_PROXIES`:

- nginx passing straight to PHP-FPM: none. **This is production today** (confirmed 2026-12-15), so it stays empty there;
- behind the load balancer: its addresses. Leaving them out would give every visitor the load balancer's address, and
  could make Laravel build `http://` links.

**It also affects sign-in today.** The `throttle:5,1` limits on sign-in, two-step codes and password reset count by this
address, so someone can avoid them by changing the header. The per-account lockout (`LoginAttemptLimiter`) doesn't use
the address, so it still works.

**What's left:** anyone who learns the URL and can send from an allowed address, or any address if there's no list, including someone in the tenant with access to its Arkesel account, can
pretend to be any phone number. They still need that person's PIN, but they could lock people out with wrong
guesses, and whoever runs the Arkesel account may be able to see PINs as they're typed. The damage stays within that
tenant, and every request still needs independent approval and disbursement. Tell tenants this during setup.

**A leaked shared URL is more serious**, because it reaches every tenant using the shared codes: someone could see
which organisations a number belongs to and lock people out across them. Only sys-admins can see it, when it's created,
and it should be replaced at once if it may have leaked.

### Sessions

**Sessions** live in the cache for three minutes, keyed by channel and session id. They're read and written
outside tenant context, because tenancy tags the cache per tenant. The session
holds the current step, the account, whether the PIN passed, and the amount and purpose so far. The phone
number must stay the same throughout a session.

**No duplicate requests.** Arkesel's docs don't say whether it resends a call that timed out, so assume it can:

- a lock per session id handles one call at a time;
- a finished session keeps its last message and repeats it;
- `payment_requests` gets a nullable, unique `ussd_session_id` (prefixed with the channel's id), so the
  database refuses a second request from the same session even if the cache is lost.

That column also lets the web show approvers a **"Requested by USSD"** label.

**Logs:** never log the raw input, PIN or activation code, and mask phone numbers. Check Sentry's request data
too.

## Part 4: The three features

`App\Services\Ussd\UssdMenu` moves between steps. It holds no business rules.

### Request an advance

Before asking for an amount, check what the web checks:

- the same permissions as creating and submitting on the web;
- the staff branch is one the user may work in, and has a currency;
- an advance workflow with at least one stage exists.

If one fails, say so in plain words and end.

**Maximum amount:** a tenant can set the most one USSD advance may be for, on the USSD settings page (a new
`SettingKey`). It's **off by default**. It's one figure, compared with the amount in the branch's own currency. The
amount screen shows the limit, and a higher amount is asked for again. It limits each request, not the total, and
doesn't affect web requests.

The amount and purpose follow `PaymentRequestStoreRequest`'s rules
(at least 0.01, two decimal places, purpose up to 255 characters).

Then, in one transaction, call `PaymentRequestService::createDraft()` and `submit()` with a single line item and
no cost code. The service already fills in the workspace's default advance cost code if there is one. If
submitting fails, no draft is left behind. Approval, notifications and the activity log work exactly as for a web
request.

**One small refactor:** the "is there a usable workflow?" check is written out in both the web
`PaymentRequestSubmitController` and the API `PaymentRequestActionController`. Move it into one method that all
three use.

### My requests and my retirements

- New methods on `PaymentRequestRepository` and `RetirementRequestRepository`, always filtered by the person's own
  `staff_id`. The existing list methods filter by branch, which would show colleagues' requests.
- The same view permissions as the web.
- Item numbers on screen map to ids kept in the session, so no one can type another person's request number.

## Part 5: Turning it on

- A new per-tenant feature flag, `FeatureFlag::Ussd`, **off by default**. It hides the account and
  settings pages and stops dialling.
- `EnsureTenantIsActive` and `EnsureTenantIsNotInMaintenance` are middleware on tenant routes, so they won't run
  here. The USSD code must check suspension and maintenance itself.
- A number with no usable account always gets the same message, "This number is not registered for USSD".
- New text goes in `lang/en` and `lang/fr`. Menus use the user's `locale`. Before the PIN they're in English.
- Update the user guide and `docs/compliance-and-security-overview.md` (phone numbers in the central database).

## Order of work

| Step | What | Depends on |
|---|---|---|
| 1 | Trusted proxies fix, phone formatter fix, checks on the staff form and import, and the sys-admin phone numbers page | nothing |
| 2 | `ussd_channels`, `phone_accounts`, `ussd_session_logs`, both feature flags, account page, activation | 1 |
| 3 | Arkesel endpoint, simulator, sessions, organisation menu, PIN and lockout | 2 |
| 4 | My requests, my retirements, then request an advance | 3 |
| 5 | Tenant USSD settings page with the maximum amount, sys-admin shared codes page, usage, and a full run in Arkesel's simulator | 4 |
| 6 | Security review, user guide, a real dial on a live code, pilot with the first tenant to volunteer | all |

Steps 1 to 4 need nothing from Arkesel. Its answers to the questions below are useful but don't hold up the build.

**Getting a code:** Arkesel's product page says a shared extension (such as `*928*624#`) can go live
the same day, from GHS 300 a month, while a dedicated code takes one to two months. A shared extension is enough to
start with, for a tenant's own code or for a Flow Ledger one. "Shared extension" is Arkesel's term for part of its own
code. It isn't the same as a Flow Ledger shared code.

### Going live

**Deploy**

1. Every push to `main` that passes CI deploys by itself, with the migrations and permissions. The feature stays off for everyone.
2. Give production nginx its own `location` for `/api/ussd/` with access logging off, so callback URLs don't reach its logs.
   Leave `TRUSTED_PROXIES` empty while nginx passes straight to PHP-FPM.
3. Check that the scheduler and the queue worker are running, and that the cache is shared by every PHP process.
4. Once Arkesel confirms its addresses, put them in `ARKESEL_USSD_IPS`. Only codes added afterwards get them.
5. Fill in the Arkesel details in `docs/compliance-and-security-overview.md`.

**Set up the pilot tenant**

1. Fix its listed numbers on the sys-admin phone numbers page. Check that each pilot user has a staff record with a branch and their own number.
2. Check that advances have an approval workflow, and that the branch has a currency.
3. Turn on its `USSD` flag, not `USSD: Shared Codes`. Give **Manage ussd** to someone who doesn't approve or pay.
4. Agree a low maximum amount for the pilot.
5. Add the code, give Arkesel the callback URL, then enter the code, user ID and addresses and turn it on. Go through
   [Keeping your code safe](../../resources/docs/ussd.md) with them.

**One real dial, on a live code**

- Activate a phone, then dial again and enter the PIN.
- Request a small advance. Check its number, the **Requested by USSD** label, and the approver's email. Then cancel it on the web.
- Open My requests and My retirements.
- Enter one wrong PIN, then the right one. Dial from a phone that isn't registered.
- Try it on MTN, Telecel and AT, and on a basic phone. Check that no screen is cut off.
- Wait on a screen to see how long the network allows. If it's over three minutes, ours ends first.
- Check that the callback URL, the PIN and the full phone number are in none of nginx's log, Laravel's log and Sentry.
- Compare the session count with Arkesel's.

**During the pilot**, look weekly at lockouts, refused addresses, errors in Sentry, sessions that end without finishing, and Arkesel's bill against our count.

**To stop it:** turn off the code, or the tenant's flag. Either takes effect on the next screen.

### Ask Arkesel

1. Is `66.94.111.151`, which the simulator calls from, also used for live sessions? Is a live code's `userID` always the same?
2. How long does a session last, how quickly must we reply, and how long can a message be?
3. Are failed or slow calls sent again?
4. **What fixed IP addresses do USSD requests come from, and how are changes announced?** Is any key sent with the request? The reference lists `api_key` under
   security without saying how it applies to USSD callbacks.
5. When will USSD callbacks be signed?
6. Is there a charge per session on top of the monthly fee?
7. Who can see what callers type, and for how long is it kept?
8. Is there a SIM-change check?

## Tests

Pest, mostly feature tests through the simulator:

- **Directory:** the same number in two tenants works; twice in one tenant is refused; a changed number, suspended
  user or deleted staff record stops working at once; tenant reset and deletion remove rows.
- **Phone format:** local, `+233`, spaced and malformed numbers; the import refuses a number without a country.
- **Phone numbers page:** each problem is listed with the right suggestion; valid foreign numbers aren't; only ticked
  rows change; a row changed meanwhile is skipped; both logs are written; only sys-admins can open it.
- **Activation:** wrong, expired and reused codes; a correct code from a different phone; impersonation refused.
- **PIN:** lockout on the fifth wrong attempt, across redials and parallel sessions; a lock in one tenant doesn't
  affect another; a correct PIN resets the count.
- **Tenant isolation:** a number active in tenants A and B, dialling A's code, reaches only A; one active only in B
  gets "not registered" on A's code.
- **Shared codes:** none, one, several and more than five organisations; a tenant without the flag, suspended or in
  maintenance isn't listed; after choosing A, nothing from B can be read or created; a pending activation for B while
  active in A; wrong PINs lock only the chosen organisation; tenant administrators can't see or change shared codes.
- **Allowed IP addresses:** single addresses and ranges, IPv4 and IPv6; others refused; a forged `X-Forwarded-For` doesn't
  get in; an empty list allows any address.
- **Trusted proxies:** with and without a load balancer, and sign-in limits can't be avoided by changing the header.
- **Usage:** one row per session, with the right tenant and outcome, and no phone number.
- **Channels:** one activation works on two codes of the same tenant; wrong PINs on both count together; turning one
  code off leaves the other working; an unknown, replaced or inactive token and a wrong `userID` are refused, and so is a
  token used under another provider's path.
- **Advance:** created, submitted and routed like a web request; each failed check leaves no draft; a resent
  confirmation creates one request.
- **Maximum amount:** exactly the limit is accepted and anything above is refused; no limit when it's off; web
  requests are unaffected.
- **Status:** only the person's own records; every retirement status has wording; an advance with only a cancelled
  retirement is listed as still to retire.
- **Arkesel:** requests and replies match the documented JSON; no PIN, code, token or full phone number in the logs.
- **Screens:** none over 160 characters, in English or French.

## Risks

- **USSD isn't end-to-end encrypted.** The telco, Arkesel and possibly the tenant's Arkesel account can see
  PINs. That's acceptable here because a request still needs independent approval and disbursement. It's the reason
  approvals stay out.
- **Shared phones.** Two people in one organisation can't share a number on USSD.
- **Leavers.** Removing someone at the identity provider doesn't stop USSD, as nothing tells us. Deleting their user, clearing
  their staff number or a sys-admin's forced sign-out does. The guide says so.
- **A stranger's number on a shared code.** A tenant with its own code can fake activating any number, so its name could
  appear in that person's organisation menu on a shared code. It gets no PIN or data from this. Before shared codes are
  offered widely, consider listing only accounts activated through a shared code.
- **Calls sent again.** A repeated first or last call is recognised, but not one in the middle: a resent wrong PIN counts
  twice. Decide once Arkesel answers question 3.
- **Session timeouts.** Slow networks drop sessions. Nothing is saved until the final confirmation, so the user
  starts again.

## Decisions

1. Phone numbers are unique **per tenant**, with a separate PIN and lockout for each.
2. Approvals are not in the pilot.
3. Retirement status is in the pilot, read-only.
4. Arkesel is the first provider.
5. Tenants can use their own codes and pay the provider themselves. Shared codes, which Flow Ledger pays for, are
   built at the same time and entered in the sys-admin console when available.
6. Tenants can set a maximum amount for a USSD advance. It's off by default.
7. No SMS in the pilot. People dial in to check, and the existing emails still go out. Add SMS later if it's needed.
8. No pilot tenant is chosen in advance. Any tenant that comes forward can have it, through the feature flag.
   There's no hurry to get a live code: the feature is off by default, so the real dial and the pilot wait until a tenant asks.
9. A tenant can have several codes, from one or more providers. So can Flow Ledger for the shared codes. Each new
   provider still has to be built before its codes can be added.
10. Sys-admins fix malformed staff numbers on a page in the console, not with an Artisan command.
11. Each USSD code has its own list of allowed IP addresses, stored with it.
12. Build to Arkesel's API reference as it stands, and test with its simulator.

Still open: Arkesel's answers to the questions above.
