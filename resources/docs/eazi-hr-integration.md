---
title: Eazi HR Integration
description: "Letting Eazi HR keep your staff: what it changes in Flow Ledger, switching it on, and what stays yours."
order: 11.5
---

## What it does {#what-it-does}

If your organisation runs its HR in **Eazi HR**, Eazi HR can keep your staff records in Flow Ledger for you. Hiring, changes and departures are then done once, in Eazi HR, and arrive here by themselves. Nobody keys a new joiner into two systems, and a staff member's details look the same in both.

Eazi HR keeps each staff member's **name**, **email**, **phone**, **department**, **position** and **employment status** (active, suspended or terminated). Flow Ledger keeps what is its own: each staff member's **branch** and **login**, and everything about requests, cash and approvals.

## Switching it on {#switching-it-on}

The connection is made from both sides:

1. In Flow Ledger, an administrator opens **Settings → Eazi HR**, ticks **Take staff records from Eazi HR** and clicks **Save**. This is your organisation's permission: while it is off, Eazi HR can neither read nor change anything here.
2. In Eazi HR, its administrator connects Flow Ledger. Eazi HR then takes the connection through its stages, which **Settings → Eazi HR** shows under **Connection**.

If the card says Eazi HR is not set up on this server yet, ask your platform administrator: the server needs to know Eazi HR before any record can arrive.

## The connection's stages {#stages}

- **Not connected** — your staff are kept here, as before.
- **Importing into Eazi HR** — Eazi HR is bringing in the staff you already have, so nobody is keyed in again. Each staff member it links shows a blue **Eazi HR** badge and becomes read-only. You can still add staff here until the import is finished. The card counts the staff not in Eazi HR yet.
- **Kept in Eazi HR** — Eazi HR keeps your staff from now on. Eazi HR only gets here once every staff member is either linked or deliberately left out.

Staff Eazi HR's import leaves out stay here as they are: you can still edit and delete them, and they don't hold up the move to **Kept in Eazi HR**.

## Working with staff Eazi HR keeps {#managed-staff}

- **Changing details** — on a staff member with the **Eazi HR** badge, the name, contact details, department and position are shown but cannot be edited, with the note *Managed in Eazi HR*. Ask HR to change them in Eazi HR. You can still change their **branch** and their **login access**.
- **Adding staff** — once the connection is **Kept in Eazi HR**, **Add Staff Member** and the staff import are gone from **Organisation → Staff**: hire in Eazi HR, and the new staff member appears here.
- **Leaving** — staff Eazi HR keeps cannot be deleted here. When someone leaves, HR ends their employment in Eazi HR and they show a red **Terminated** badge here.
- **Suspended and terminated staff** — they show an amber **Suspended** or red **Terminated** badge, and cannot raise or submit payment requests, on the web, in the mobile app or by USSD. Requests they already raised are not changed.
- **Branches** — Eazi HR sends a branch name too. Flow Ledger uses it only when you have a branch with exactly that name, and never creates branches: they carry a level, a currency and a cashbook that only you can set up.
- **Departments and positions** — matched to yours by name, and added if you don't have them.

## Switching it off {#switching-it-off}

Untick **Take staff records from Eazi HR** and save. Your staff become editable here again, and you can add staff as before. The link to each staff member is kept, so if you switch it back on, Eazi HR carries on with the same people.
