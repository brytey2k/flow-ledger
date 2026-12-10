# eazi-hr ↔ sibling apps: integration contract (v1)

eazi-hr is the system of record for **employees**, **leave** and **public holidays**, and runs **payroll**.
The other apps keep what they already own, and exchange data with eazi-hr as described here.

| App | Receives from eazi-hr | Sends to eazi-hr |
|---|---|---|
| attendance-system-web | employees, approved leave, public holidays | attendance summary per pay period (eazi-hr pulls it) |
| flow-ledger | employees | payroll deduction requests for unretired advances |
| business (accounting) | payroll journals, through its existing External Journal API | — |

Business needs no code for v1. A tenant admin registers eazi-hr's IAM client under
**External journals → Integrations**, the same way flow-ledger is registered, and eazi-hr posts to
`POST /api/v1/external-journals/journals` (see business's `EXTERNAL_JOURNAL_INTEGRATION.md`).

## 1. Common rules

**Transport.** HTTPS JSON on the receiving tenant's own hostname. Base path
`/api/v1/integrations/eazi-hr` on attendance and flow-ledger. Every request sends `Accept: application/json`.

**Authentication.** Requests carry an IAM client-credentials token (`Authorization: Bearer …`) whose
`aud` includes `<receiver product slug>|<IAM tenant id>`, for example `attendance|01J…`. The receiver
verifies it exactly as business's `App\Services\Tenant\ExternalJournals\IamClientTokenVerifier` does:
RS256, issuer `sso.idp_url`, `sub == aud[0]`, a `jti`, and no `tenant_id` or `products` claim. The `sub`
(the client id) must equal the tenant's configured eazi-hr client id, and the integration must be
switched on for the tenant. Otherwise the response is 401 for a bad token and 403 for an unknown client
or a disabled integration.

**Identity.** eazi-hr's IDs are ULID strings and are sent as `external_id`. Receivers store them in
an `eazi_hr_id` column (unique, nullable) on their own record.

**Idempotent upserts.** Every write is a `PUT` to the resource's `external_id` and carries `version`
(a positive integer that eazi-hr increases on every change). The receiver stores `eazi_hr_version` and
**ignores** a write whose version is less than or equal to the stored one, answering `200` with the
current state and `"applied": false`. This makes retries and out-of-order deliveries safe.

**Responses.**
- `200 {"data": {...}, "applied": true|false}` for an upsert.
- `422` with Laravel's validation errors.
- `409 {"message": "...", "code": "..."}` when the write conflicts with local data that eazi-hr must resolve.

**Amounts** are decimal strings with two places (`"1250.00"`). **Dates** are `YYYY-MM-DD`.

## 2. Employees (attendance-system-web and flow-ledger)

`PUT /api/v1/integrations/eazi-hr/employees/{external_id}`

```json
{
  "version": 7,
  "staff_number": "EMP-0042",
  "first_name": "Ama",
  "last_name": "Mensah",
  "other_names": null,
  "email": "ama@example.com",
  "phone": "+233244000000",
  "department": "Finance",
  "position": "Accounts Officer",
  "branch": "Head Office",
  "hired_on": "2025-03-01",
  "terminated_on": null,
  "status": "active"
}
```

- `status` is `active`, `suspended` or `terminated`. Only `active` employees may clock in or raise requests.
  A suspension is temporary: attendance keeps a suspended employee's face templates (kiosks drop them
  until the employee is active again) and records no last working day. Termination deletes the templates.
- `department`, `position` and `branch` are names. The receiver matches an existing record by name,
  case-insensitively, and creates one if none exists. Any of them may be `null`.
- **Linking on first sight.** If no local record has this `eazi_hr_id`, the receiver links the first
  unlinked local record that matches (attendance: same `staff_number`; flow-ledger: same email,
  case-insensitively). If none matches, it creates a record. If the match is already linked to a
  different `eazi_hr_id`, it answers `409` with `code: "already_linked"`.
- Fields owned locally are left alone: in attendance the shift, badge, face enrolment and biometric
  consent; in flow-ledger the login user.
- Once linked, the fields above are read-only in the receiver's UI and are labelled "Managed in eazi-hr".
- There is no delete. Leaving is `status: "terminated"` with `terminated_on`.

## 3. Leave (attendance-system-web)

`PUT /api/v1/integrations/eazi-hr/leaves/{external_id}`

```json
{
  "version": 2,
  "employee_external_id": "01JEMP…",
  "type": "annual",
  "start_date": "2026-12-21",
  "end_date": "2026-12-31",
  "status": "approved",
  "note": "Christmas"
}
```

- eazi-hr only sends leave once it is approved. `status: "cancelled"` removes the local leave.
- `type` is one of `annual`, `sick`, `maternity`, `paternity`, `casual`, `compassionate`, `study`,
  `unpaid`, `other`. Types attendance does not have map to its closest type, else to its "other" type.
- An unknown `employee_external_id` is `422`.

## 4. Public holidays (attendance-system-web)

`PUT /api/v1/integrations/eazi-hr/holidays/{external_id}`

```json
{ "version": 1, "date": "2026-12-26", "name": "Boxing Day", "status": "active" }
```

`status: "removed"` deletes the local holiday. While the integration is on for a tenant, attendance
does not add Ghana's holidays itself each December, and its own leave and holiday screens are read-only
with a "Managed in eazi-hr" notice.

## 5. Attendance summary (attendance-system-web; eazi-hr pulls it)

`GET /api/v1/integrations/eazi-hr/attendance-summary?from=2026-12-01&to=2026-12-31&cursor=…`

Optional `employee_external_id` limits it to one employee. The range is at most 62 days. Only linked
staff are returned, 200 per page.

```json
{
  "data": [
    {
      "employee_external_id": "01JEMP…",
      "staff_number": "EMP-0042",
      "from": "2026-12-01",
      "to": "2026-12-31",
      "scheduled_days": 22,
      "days_present": 19,
      "days_on_leave": 2,
      "holidays": 2,
      "days_absent": 1,
      "late_count": 3,
      "minutes_worked": 9180,
      "overtime_minutes": 240,
      "incomplete_sessions": 0
    }
  ],
  "next_cursor": null
}
```

The figures come from the same calculations as attendance's own reports. `days_absent` excludes leave,
holidays and non-working days. eazi-hr decides what overtime is paid; attendance only reports minutes.

## 6. Payroll deduction requests (flow-ledger → eazi-hr)

When a cash advance is still unretired after its due date, a flow-ledger user with permission can ask
for it to be **recovered through payroll**. flow-ledger records the request and a queued job sends it.

`POST https://<eazi-hr tenant host>/api/v1/integrations/flow-ledger/deduction-requests`
(token audience `eazi-hr|<IAM tenant id>`)

```json
{
  "external_id": "01JREQ…",
  "employee_external_id": "01JEMP…",
  "amount": "850.00",
  "currency": "GHS",
  "installments": 1,
  "reason": "Unretired advance",
  "reference": "PR-2026-00123",
  "requested_by": { "name": "Kofi Boateng", "email": "kofi@example.com" }
}
```

- The answer is `202 {"data": {"external_id": "…", "status": "pending"}}`. A repeat of the same `external_id` returns the
  existing request.
- `GET …/deduction-requests/{external_id}` returns `status` (`pending`, `accepted`, `rejected`,
  `recovering`, `recovered`), `recovered_amount` and `rejection_reason`. flow-ledger polls it on a
  schedule until it reaches `rejected` or `recovered`, and shows the status on the advance.
- Only staff linked to eazi-hr (with an `eazi_hr_id`) can be sent. Recording the recovered money in
  flow-ledger's cashbook or ledger is out of scope for v1.
