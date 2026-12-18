---
title: Troubleshooting
description: "Common issues with requests, disbursements, and approvals — and how to reach support when you're stuck."
order: 13
---

## A request won't submit {#cant-submit}

If **Submit for Approval** fails on a Payment Request or Retirement Request, check:

- For an Expense or Retirement, whether your organization requires a receipt — see [Advance and expense defaults](/docs/settings/#request-defaults) — and attach at least one file if so.
- Whether an administrator has set up a [workflow template](/docs/approval-workflows/#configuring-workflow-templates) for this request type and your branch. If none exists, you'll be told to contact an administrator — that's exactly what's needed here.

## Disbursement or settlement is blocked {#disbursement-blocked}

An *"Insufficient cashbook balance"* message means the branch's [Cashbook](/docs/cash-management/#cashbook) doesn't have enough recorded balance to cover the payout. Record a [manual receipt](/docs/cash-management/#manual-receipts) to top it up, then try again.

## I can't see a branch, request, or report {#cant-see-something}

Visibility in Flow Ledger is branch-scoped — see [Branch-scoped visibility](/docs/roles-permissions/#branch-visibility). If something you expect to see is missing, it's usually because your account is scoped to a single branch rather than a branch and its descendants, or because your role is missing the relevant permission. Ask an administrator to check your role under [Roles & Permissions](/docs/roles-permissions/#creating-roles).

## A request seems stuck in approval {#stuck-in-workflow}

Check the **Approval Progress** stepper on the request. A stage marked **Blocked** has no independent eligible approver—it may be that the only role holder submitted the request, already acted at another stage, or doesn't match the stage's department or branch restriction.

Ask an administrator to assign a different user to one of the stage's existing primary or fallback roles under [**Settings → Users**](/docs/roles-permissions/#creating-roles) and confirm that user's department and branch under [**Organisation → Staff**](/docs/branches/#staff). A user who can edit workflow templates can then open the Payment Request or Retirement Request and click **Retry approver resolution**. The stage becomes **Active** when someone qualifies; otherwise it stays blocked and no later stage proceeds.

If the workflow version attached to the request has no usable fallback role, choose **Add one-request fallback**, select an eligible role, explain the exception, and apply it. This recovers only that request. Follow the persistent **Main workflow update required** notice to add the same fallback to a draft, then publish the draft to prevent future requests from becoming blocked. See [Keeping approvals independent](/docs/approval-workflows/#independent-approvals).

## A journal isn't reaching Business {#ledger-postings}

Open **Finance → Ledger Postings** and look at the journal's status and details. See [Following each journal](/docs/accounting-integration/#ledger-postings) for what each status means.

- **Waiting for an account**: a role, branch or cost code in the journal has no Business account. Pick it under [**Settings → Accounting Integration**](/docs/accounting-integration/#setting-it-up). The journal is sent as soon as you save.
- **Not sent yet** for over an hour: the details say why. Most often Business couldn't be reached, or the **Business address** isn't one Flow Ledger may send to; ask support to allow it. Click **Test connection** in Accounting Integration to check, then **Send now** on the journal.
- **Blocked in Business** or **Failed in Business**: Business has the journal but can't post it, for example because the accounting period is closed. Your accountant resolves it in Business, and the status here updates on its own.
- **Could not be prepared**: Flow Ledger couldn't build the journal, though the cash movement went through. The error is reported to support automatically. Once they confirm it's fixed, click **Send now** on the journal.
- **Conflict** or **Refused as invalid**: Business refused the journal itself. Contact support with the journal's details.
- Nothing appears at all: check that **Post cash movements to Business** is ticked, that the movement is dated on or after **Post movements from**, and that **Business organisation** shows your organisation.

## Reconciliation found differences {#reconciliation-differences}

Open **Finance → Ledger Postings → Reconciliation** for the month in the email or warning. Each difference says what to do; see [Reconciliation](/docs/accounting-integration/#reconciliation) for more. A cash movement **Never sent to Business** is the usual one: it was made while the integration was off, so your finance team posts it in Business by hand. If the reconciliation itself shows that Business couldn't be read, it is tried again the next night, or click **Reconcile now** once Business is back.

## I lost my phone and can't sign in {#lost-phone}

Sign in with one of the recovery codes you saved when you set up two-step verification: click **Use a recovery code instead** on the code page. With no recovery codes left, ask an administrator to reset your two-step verification — see [If you lose your phone](/docs/two-step-verification/#lost-phone). If you sign in with SSO, your single sign-on provider handles this instead.

## I got an email saying my two-step verification was reset {#two-step-reset-email}

If you asked for it, sign in with your password and set two-step verification up again. If you didn't, tell your organization's administrator straight away and change your password. See [The reset email](/docs/two-step-verification/#reset-email).

## My single sign-on provider asks me for a code {#sso-code}

Your organization requires two-step verification, and your last sign-in didn't include a code. Enter the code from your authenticator app there, or set it up if your provider asks you to; you then return to the page you were on. Flow Ledger itself never asks you for a second code when you sign in with SSO. See [Single sign-on](/docs/two-step-verification/#single-sign-on).

## USSD isn't working {#ussd}

See [When something goes wrong](/docs/ussd/#problems) in the USSD chapter for what each message means.

## A notice about your subscription {#subscription}

When Eazi billing looks after your organization's Flow Ledger subscription, a notice at the top of every page tells you when something needs doing:

- **Your payment is overdue.** Administrators see this with a **Go to billing** button, which opens Eazi billing to pay. Everything keeps working.
- **More active staff than your plan covers.** Administrators see how many staff records you have against your plan's limit, and **Go to billing** to upgrade. Nothing is blocked: add the staff you need and upgrade when you can.
- **Your account is on hold.** Once a subscription is suspended or cancelled, everyone sees this. You can still sign in, look at records and export reports, but saving, submitting, approving or deleting anything is refused until it's paid. USSD still lets staff check their requests, but not request advances. Administrators pay from **Go to billing**; ask an owner or someone with billing access in your organization if billing won't let you pay.

## Contact support {#support}

If you're still stuck, reach out with a description of what you were trying to do, any error message shown, and — for a request issue — the request number.

- Email **<brytey2k@gmail.com>**.
