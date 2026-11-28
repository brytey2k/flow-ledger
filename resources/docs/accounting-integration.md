---
title: Accounting Integration
description: "Posting every cash movement to your general ledger in Business: what is posted, setting it up, and following each journal."
order: 10
---

## What it does {#what-it-does}

Flow Ledger keeps the day-to-day record of branch cash: who was paid, from which cashbook, and why. If your organisation keeps its books in **Business**, the accounting integration sends each of those cash movements to your Business general ledger as a balanced journal. You no longer need to key them in again.

The integration is off until your organisation switches it on. Each movement is recorded the moment it happens, then sent to Business in the background. Your work in Flow Ledger never waits on Business. If Business can't be reached, disbursements, settlements and receipts carry on as normal, and each journal is kept and sent again later, as many times as it takes.

## What gets posted {#what-gets-posted}

Every journal debits and credits the same total. The accounts come from the ones you pick in [Setting it up](#setting-it-up).

| When this happens in Flow Ledger | The journal in Business |
|---|---|
| An **Expense** is disbursed | Debit the expense account of each item's cost code; credit the branch's cash account |
| An **Advance** is disbursed | Debit Staff advances; credit the branch's cash account |
| A retirement is settled | Debit the expense account of each retired item's cost code; credit Staff advances with the advance. If the staff member is paid the difference, credit branch cash with it. If they refund it, debit branch cash with it. |
| A retirement is settled with nothing spent | Debit branch cash; credit Staff advances |
| A [manual receipt](/docs/cash-management/#manual-receipts) is recorded | Debit the branch's cash account; credit Cash in transit |

Each journal is dated with the date of the movement and uses the cashbook's currency code. Its description and reference come from the request or receipt, so your accountant can trace it back to Flow Ledger.

Cash in transit stands between your bank and your branches. When cash is drawn from the bank to top up a branch, your finance team posts the bank side in Business against Cash in transit. Flow Ledger posts the branch side when the receipt is recorded.

## Setting it up {#setting-it-up}

Setting up takes a few steps in Business first, then a few in Flow Ledger.

**In Business**, someone who manages integrations:

1. Under **General Ledger → External Journals → Integrations**, registers Flow Ledger as an integration and enables it, allowing it to submit, read, reconcile and reverse journals. Your Flow Ledger support contact provides the client ID to register.
2. Opens to Flow Ledger the accounts it may post to: a cash account for each branch, an expense account for each kind of spending, a staff advances account, a cash in transit account and a suspense account for uncoded spending. Flow Ledger can only see and post to the accounts opened to it.
3. Checks that your currencies are active and that the current accounting period is open.

**In Flow Ledger**, a user with the *Manage accounting integration* permission opens **Settings → Accounting Integration** and:

1. Enters the **Business address**, the web address you sign in to Business at. The **Business organisation** fills itself in from your organisation's sign-in. It must show your organisation before anything can be posted.
2. Sets **Post movements from**, the day your general ledger starts receiving journals from Flow Ledger. See [Opening balances](#opening-balances).
3. Clicks **Test connection**. Flow Ledger checks it can reach Business and read the accounts opened to it.
4. Picks the Business account for **Staff advances**, **Cash in transit** and **Uncoded expense**, for each branch under **Branch cash accounts**, and for each cost code under **Expense accounts**. Type to search the accounts opened to Flow Ledger.
5. Ticks **Post cash movements to Business** and clicks **Save**.

![The Accounting Integration settings](images/accounting-integration-settings.webp "The Business address, the go-live day, and an account for each role, branch and cost code")

When you save, Flow Ledger checks each newly picked account with Business. If Business has since closed an account to Flow Ledger, you'll be asked to pick another. Changing the Business address clears the accounts picked for the old one, because they belong to a different ledger.

> Each cost code needs an expense account. A journal that uses a cost code with no account, such as a cost code created after set-up, waits as **Waiting for an account** and is sent as soon as you pick one.

## Opening balances {#opening-balances}

Flow Ledger only sends movements dated on or after **Post movements from**. Everything before that day, such as each branch's cash on hand and advances not yet retired, belongs in the opening balances your finance team enters in Business. That way nothing is counted twice.

Leave **Post movements from** empty to send every movement from the moment the integration is switched on.

## Following each journal {#ledger-postings}

Open **Finance → Ledger Postings** (with the *View ledger postings* permission) to see every journal Flow Ledger has recorded, its amount, its status and, once posted, its Business journal number. The tiles at the top count the journals that need someone's attention. Filter by status, or search by description or reference.

![The Ledger Postings page](images/accounting-integration-postings.webp "Each journal with its status in Business; the tiles count those needing attention")

| Status | What it means | Who acts |
|---|---|---|
| **Not sent yet** | Recorded, and about to be sent or retried. | No one, unless it stays for over an hour; then see [Troubleshooting](/docs/troubleshooting/#ledger-postings). |
| **Could not be prepared** | Flow Ledger hit an error building this journal. The cash movement itself went through. | Contact support. Once they've fixed the cause, click **Send now** to prepare and send it. |
| **Waiting for an account** | A role, branch or cost code in this journal has no Business account picked. | A Flow Ledger administrator picks the account in Accounting Integration. |
| **Received by Business** | Business has it and will post it shortly. | No one. |
| **Posted** | In your general ledger, with its Business journal number. | No one. |
| **Blocked in Business** / **Failed in Business** | Business holds it but can't post it yet, for example because the accounting period is closed or it needs approval. The details say why. | Your accountant, in Business. |
| **Rejected in Business** | Your accountant rejected it in Business. It will never post. | Your accountant decides whether the movement needs a manual journal. |
| **Conflict** / **Refused as invalid** | Business refused the journal itself. | Contact support with the journal's details. |
| **Reversed** | It was posted, then cancelled by a linked reversal. | No one. |

For a journal Business doesn't have yet, **Send now** sends it straight away instead of waiting for the next retry. Journals Business already holds are recovered by your accountant in Business. Sending them again from Flow Ledger would change nothing.

## Switching it off {#switching-off}

Untick **Post cash movements to Business** and save to stop posting. Flow Ledger then works exactly as it does without the integration: nothing is recorded for Business and nothing is sent, not even journals still waiting to go.

Movements made while it's off are never sent, even after you switch it back on, so your finance team posts them in Business by hand. Journals recorded before you switched it off are sent once it's back on. If a movement that already reached Business is undone while it's off, its reversal is kept and sent then too.

## Corrections {#corrections}

Journals are never edited once sent. When a movement is undone in Flow Ledger, a **reversal** is sent instead: a linked journal with every line on the opposite side.

- **Deleting a manual receipt** sends a reversal of that receipt's journal.
- **When Flow Ledger support undoes a disbursement or reopens a settled retirement** at your request, a reversal of each journal it posted is sent.

While the integration is on, Flow Ledger support can't bulk-clear your cash history, because Business would keep journals for movements that no longer exist in Flow Ledger.

Next, see the organization-wide settings that shape how requests and reminders behave in [Settings](/docs/settings/).
