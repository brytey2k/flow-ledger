---
title: Two-Step Verification
description: "Protecting your account with a code from your phone, recovery codes, a lost phone, resets, and requiring it for everyone."
order: 2
---

## How it works {#how-it-works}

With two-step verification on, signing in takes your password **and** a 6-digit code from an authenticator app on your phone, such as Google Authenticator, Microsoft Authenticator or 1Password. Someone who learns your password still can't sign in without your phone.

Who asks for the code depends on how you sign in:

- **With your email and password on Flow Ledger's sign-in page:** Flow Ledger asks for the code, and you set it up in Flow Ledger.
- **With Sign in with SSO:** your single sign-on provider asks for the code, and you set it up in your single sign-on account. Flow Ledger never asks you for a second code — see [Single sign-on](#single-sign-on).

You're never asked twice.

## Setting it up {#setting-up}

1. Open the user menu (your name, top right) and choose **Two-step verification**.
2. Scan the QR code with your authenticator app. If you can't scan it, type the key shown under it into the app instead.
3. Enter the 6-digit code the app shows, and click **Turn on**.
4. Flow Ledger shows your **recovery codes**. Save them somewhere safe — see [Recovery codes](#recovery-codes) — and click **I have saved them**.

![Setting up two-step verification](images/two-step-verification-setup.webp "Scan the QR code, then enter the code your app shows")

From then on, after your password you'll see a page asking for the **Authentication code**. Enter the current code from the app and click **Verify**. A code works once, and the page gives you five minutes and five tries; after that, sign in again from the start.

![The code page after your password](images/two-step-verification-code.webp "Enter the 6-digit code, or switch to a recovery code")

Wrong codes count towards the same lockout as wrong passwords: after 10 failures in all, the account is locked for 15 minutes (see [Keeping your account safe](/docs/getting-started/#account-security)).

## Recovery codes {#recovery-codes}

You get 8 recovery codes, each in the form `ABCD-2345`. If your phone isn't to hand, click **Use a recovery code instead** on the code page and enter one. Each code works once.

Keep them out of your phone — in a password manager, or printed and stored safely. Flow Ledger shows them only once. The **Two-step verification** page tells you how many unused codes you have left; to get a fresh set, enter a current code (or a recovery code) and click **Make new recovery codes**. The old codes stop working.

To turn two-step verification off, enter a current code or a recovery code on the same page and click **Turn off**. You can't turn it off when your organization requires it.

## If you lose your phone {#lost-phone}

- **You still have a recovery code:** sign in with it, then on the **Two-step verification** page turn it off (using another recovery code) and set it up again on your new phone.
- **You have no recovery codes left:** ask an administrator to [reset your two-step verification](#resetting). The code page reminds you of this: click **Use a recovery code instead**, and it's under the recovery code box. Once it's reset, you sign in with just your password, and you're emailed that it was reset. If your organization requires two-step verification, you set it up again straight after signing in; otherwise, set it up again from the user menu as soon as you can.

If you sign in with single sign-on, your single sign-on provider handles a lost phone, not Flow Ledger.

## Requiring it for everyone {#requiring}

Under **Settings → Users**, the **Require two-step verification** card shows whether your organization requires it. Someone with the **Manage user permissions** permission can click **Require it** (or **Stop requiring it**). The change is recorded in the [Activity Log](/docs/settings/#activity-log).

![The Require two-step verification card on the Users page](images/two-step-verification-users.webp "One click requires it of everyone")

Once it's required:

- People who sign in with a password and haven't set it up are taken to the setup page before they can do anything else.
- People who sign in with single sign-on and didn't enter a code there are sent back to their single sign-on provider to enter one (or to set it up there), then return to the page they were on.
- This applies straight away, including to people who are already signed in.

If your organization signs in only through single sign-on, everyone uses their single sign-on account's two-step verification.

The users list marks everyone who has turned it on with a **Two-step on** badge.

## Resetting someone else's {#resetting}

If someone has lost both their phone and their recovery codes, an administrator with the **Manage user permissions** permission can reset it: on **Settings → Users**, click the shield icon (**Reset two-step verification**) on that person's row and confirm. Do this only once you've confirmed who is asking. The reset is recorded in the [Activity Log](/docs/settings/#activity-log), and the person is emailed that you reset it — see [The reset email](#reset-email).

You can't reset your own this way — use the **Two-step verification** page instead. If nobody in your organization can reset it (for example, your only administrator lost their phone), [contact support](/docs/troubleshooting/#support). Support will confirm who you are before resetting it.

## The reset email {#reset-email}

Whenever someone else resets your two-step verification, you get an email titled *"Your two-step verification was reset"*. It says who reset it — the administrator's name, or Flow Ledger support — and when. Until you set it up again, your password alone protects your account.

If you didn't ask for the reset, tell your organization's administrator straight away and change your password: someone may be trying to get into your account. The email doesn't ask you to click anything; go to Flow Ledger the way you usually do.

## Single sign-on {#single-sign-on}

When you click **Sign in with SSO**, your single sign-on provider checks your password and, if you've set it up there, asks for your code. Flow Ledger trusts that and never asks again. The **Two-step verification** page in Flow Ledger then says it's managed by your single sign-on account.

If your organization requires two-step verification and you signed in without a code, Flow Ledger sends you back to your single sign-on provider, which asks for just the code — you stay signed in there. If you cancel, you'll see *"Two-step verification is required, and the code was not entered."* on the sign-in page; sign in again and enter your code when asked.
