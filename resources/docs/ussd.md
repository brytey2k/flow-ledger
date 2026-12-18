---
title: USSD
description: "Requesting an advance and checking your requests by dialling a code, without internet, and setting it up for your organization."
order: 5.5
---

## What you can do {#what-you-can-do}

With USSD you dial a code such as `*928*624#` from any phone, with no internet or smartphone, to:

- **request an advance**;
- **check your payment requests**, and which stage each one is waiting on;
- **check your retirements**, including advances you still have to retire.

Everything else stays on the web: approvals, expense claims, filing a retirement, and editing or cancelling a request.

USSD is available only if it's turned on for your organization, and only for Ghana phone numbers. If **USSD** isn't in your user menu, ask your administrator.

## Setting it up for yourself {#setting-up}

You need to sign in on the web once. After that, your phone is enough.

1. Open the user menu (your name, top right) and choose **USSD**.
2. Check **Your phone number**. It comes from your staff record, so if it's wrong, ask your administrator to change it.
3. Choose a **4-digit PIN**, enter it again, and click **Set PIN**. Don't use your Mobile Money PIN, or one you use with another organization. PINs that are easy to guess are refused, such as `1234`, `1212` or the end of your phone number.
4. The page shows a code to dial and a 6-digit activation code. **From that phone**, dial the code and enter the activation code within 10 minutes.

Your phone then says USSD is active. Dial again to start.

After five wrong activation codes, or 10 minutes, set a PIN again to get a new code.

## Requesting an advance {#requesting-an-advance}

1. Dial your organization's code. If you use USSD with more than one organization, some codes ask you to choose one first.
2. Enter your PIN.
3. Choose **1. Request advance**.
4. Enter the amount, such as `200` or `200.50`. It's in your branch's currency. If your organization has set a maximum, the screen shows it.
5. Enter what it's for.
6. Check the amount and purpose, then choose **1. Submit**.

You see the request's number and who it's waiting for. Nothing is saved until you submit, so if the call drops before then, dial again. If it drops just after you submit, look in **My requests** before you try again.

The request goes through the same [approval](/docs/approval-workflows/) as one made on the web, and you get the same emails. Approvers see a **Requested by USSD** label on it.

## Checking your requests and retirements {#checking}

- **My requests** shows your last five payment requests. Choose one to see its amount and status.
- **My retirements** has two lists, of up to five each:
  - **Advances to retire**: advances you've been paid and haven't retired yet.
  - **Submitted retirements**: how each retirement is going and, once it's approved, whether you owe money or are owed some.

You only ever see your own records. Enter `0` to go back.

If something was sent back to you, or isn't submitted yet, sign in on the web to finish it.

## Your PIN {#your-pin}

- **Keep it to yourself.** Nobody from your organization or Flow Ledger will ask for it.
- **If it says wrong PINs were entered and it wasn't you**, tell your administrator. Someone may be guessing.
- **Five wrong PINs in a row lock USSD.** To unlock it, sign in on the web, open **USSD** in the user menu, and set a new PIN.
- **To change it**, use **Change PIN** on the same page. Your old PIN stops working at once, and you activate your phone again.
- **To stop using USSD**, click **Turn off USSD**.

You're emailed when USSD is activated, locked or turned off, and when its PIN is changed. If it wasn't you, tell your administrator straight away.

**If you lose your phone or SIM**, sign in on the web and click **Turn off USSD**. If your number changes, ask your administrator to update your staff record, then set up USSD again.

## Setting it up for your organization {#for-administrators}

USSD needs a code. There are two kinds, and you can use both:

- **Your own code**, which you get from Arkesel and pay them for. It only ever reaches your organization. It's an add-on to your Flow Ledger plan: without it, **Settings → USSD** tells you so instead of offering **Add a code**, and codes you added before can't be dialled.
- **A Flow Ledger code**, shared with other organizations. [Contact support](/docs/troubleshooting/#support) to ask about it.

To add your own, you need the **Manage ussd** permission:

1. Under **Settings → USSD**, click **Add a code**, give it a name and save.
2. Copy the **callback URL**. It's shown only once. Give it to Arkesel as the endpoint when you subscribe to a code.
3. When Arkesel has set the code up, click **Edit**. Enter the **Code** (what people dial) and the **Arkesel user ID** they gave you. If they also told you which addresses their requests come from, list them under **Allowed IP addresses**.
4. Tick **Turned on**, save, and dial the code yourself to check that it answers.

You can have several codes. Staff activate once and can then dial any of them.

Before staff can use it, each person needs a user account [linked to a staff record](/docs/branches/#staff) with a branch and their own Ghana number. Two people can't share a number. To request an advance they also need permission to create requests, as on the web.

**The most one advance can be for.** On the same page you can set a maximum for each advance requested by USSD. It doesn't limit the total, or requests made on the web.

**When someone leaves.** Stopping someone's access at your single sign-on provider doesn't stop USSD. Delete their user account, or clear the phone number on their staff record. Either stops it at once.

**Sessions** counts how often each of your codes was dialled each month. It's Flow Ledger's own count, so compare it with Arkesel's bill.

## Keeping your code safe {#keeping-it-safe}

Arkesel tells Flow Ledger which phone number is calling, and Flow Ledger has to believe it. So:

- **Keep the callback URL secret.** Someone who has it could pretend to be any of your staff's phones. They would still need that person's PIN, but they could lock people out by guessing wrongly. If it may have leaked, click **New callback URL** and give Arkesel the new one. The old one stops working at once.
- **List Arkesel's addresses** if you have them. Requests from anywhere else are then refused, and the page shows the last one that was.
- **Choose carefully who can sign in to your Arkesel account.** USSD isn't private from end to end: the phone network and Arkesel carry what people type, and someone with access to your Arkesel account may be able to see PINs.
- **Keep those people apart from approving and paying.** Nobody who manages the code or the Arkesel account should also approve or disburse advances. Then a faked request still has to get past someone else.

## When something goes wrong {#problems}

| What you see | What to do |
|---|---|
| *This number is not registered for USSD.* | Check **USSD** in your user menu on the web. You may not have activated this phone, your number may have changed, or the code may belong to another organization. |
| *USSD is locked.* | Sign in on the web and set a new PIN. |
| *This session has ended. Dial again.* | You took longer than three minutes, or the call was interrupted. Dial again. |
| *Too many tries. Wait a minute and dial again.* | Wait a minute, then dial again. |
| *Your organisation's account is on hold.* | Your organization's Flow Ledger subscription is suspended or cancelled. You can still check your requests. Your administrator can pay from the notice at the top of every page on the web. |
| *Advances have no approval steps yet.* | Your administrator needs to set up a [workflow](/docs/approval-workflows/#configuring-workflow-templates) for advances. |
| Nothing answers, or the network shows its own error | Your administrator should check that the code is on under **Settings → USSD**, and whether an address was refused there. |
