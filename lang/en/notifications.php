<?php

declare(strict_types=1);

return [
    'greeting' => 'Hello :name,',

    'welcome' => [
        'subject' => 'Welcome to :app_name',
        'line_1' => 'An account has been created for you. Click the button below to set your password and get started.',
        'line_2' => 'If you did not expect this invitation, no further action is required.',
        'action' => 'Set Your Password',
    ],

    'ledger_reconciliation' => [
        'subject' => '{1} One difference between flow-ledger and Business for :month|[2,*] :count differences between flow-ledger and Business for :month',
        'found' => '{1} The nightly reconciliation found one way flow-ledger and Business disagree about :month.|[2,*] The nightly reconciliation found :count ways flow-ledger and Business disagree about :month.',
        'next' => 'Open the reconciliation to see each one and who should act on it.',
        'action' => 'Open the reconciliation',
    ],

    'low_cash_balance' => [
        'subject' => '⚠️ Low Cash Balance Alert: :branch',
        'greeting' => 'Hello,',
        'balance_fallen' => 'The cash balance for **:branch** has fallen below the configured threshold.',
        'current_balance' => '**Current Balance:** :amount',
        'threshold' => '**Threshold:** :amount',
        'take_action' => 'Please take necessary action to replenish the cash balance.',
        'automated' => 'This is an automated alert. Please do not reply to this email.',
    ],

    'request_approved' => [
        'subject' => 'Request #:id Fully Approved',
        'approved' => 'Your request has been **fully approved** and is now pending disbursement.',
        'amount' => '**Amount:** :amount',
        'finance' => 'Finance will process the disbursement shortly.',
        'action' => 'View Request',
    ],

    'request_disbursed' => [
        'subject' => 'Request #:id Has Been Disbursed',
        'disbursed' => 'Your approved request has been **disbursed**.',
        'amount' => '**Amount:** :amount',
        'method' => '**Method:** :method',
        'reference' => '**Reference:** :reference',
        'action' => 'View Request',
    ],

    'request_rejected' => [
        'subject' => 'Request #:id Rejected',
        'rejected' => 'Unfortunately, your request has been **rejected**.',
        'reason' => '**Reason:** :reason',
        'amount' => '**Amount:** :amount',
        'contact' => 'Please contact your approver if you have questions.',
        'action' => 'View Request',
    ],

    'request_sent_back' => [
        'subject' => 'Request #:id Sent Back for Revision',
        'sent_back' => 'Your request has been **sent back** for revision.',
        'feedback' => '**Feedback:** :feedback',
        'resubmit' => 'Please make the requested changes and resubmit your request.',
        'action' => 'View & Resubmit',
    ],

    'retirement_approved' => [
        'subject' => 'Retirement #:retirement_id Approved',
        'approved' => 'Your retirement for Advance #:pr_id has been **fully approved**.',
        'expended' => '**Amount Expended:** :amount',
        'settlement' => '**Settlement:** :type — :amount',
        'action' => 'View Retirement',
    ],

    'retirement_overdue' => [
        'submitter' => [
            'subject' => 'Action Required: Advance #:id is overdue for retirement',
            'line1' => 'Your advance disbursement **#:id** is overdue. You are required to submit a retirement (expense report) to account for the funds.',
            'amount' => '**Advance Amount:** :amount',
            'reminder' => 'Please submit your retirement with receipts and cost codes for all expenditures as soon as possible.',
            'action' => 'Submit Retirement',
        ],
        'approver' => [
            'subject' => 'Overdue Retirement: Advance #:id you approved has not been retired',
            'line1' => 'Advance **#:id** that you approved is overdue for retirement. The staff member has not yet submitted an expense report.',
            'amount' => '**Advance Amount:** :amount',
            'reminder' => 'This is an automated reminder.',
            'action' => 'View Advance',
        ],
        'default' => [
            'subject' => 'Overdue Retirement Alert: Advance #:id has not been retired',
            'line1' => 'Advance **#:id** is overdue for retirement. No expense report has been submitted for this disbursement.',
            'amount' => '**Advance Amount:** :amount',
            'reminder' => 'This is an automated reminder.',
            'action' => 'View Advance',
        ],
    ],

    'retirement_required' => [
        'subject' => 'Action Required: Retire Advance #:id',
        'line1' => 'You have received an advance disbursement. Please submit your **retirement (expense report)** to account for funds spent.',
        'amount' => '**Advance Amount:** :amount',
        'reminder' => 'Please submit your retirement as soon as possible with receipts and account codes for all expenditures.',
        'action' => 'Submit Retirement',
    ],

    'stage_ready' => [
        'subject' => 'Action Required: :stage — Request #:id',
        'waiting' => 'A request is waiting for your approval at the **:stage** stage.',
        'request' => '**Request:** #:id — :type',
        'amount' => '**Amount:** :amount',
        'login' => 'Please log in to approve, send back, or reject this request.',
        'action' => 'Review Request',
    ],

    'account_locked' => [
        'subject' => 'Your :app_name account has been temporarily locked',
        'line_1' => 'There were too many failed sign-in attempts on your account, so it has been locked for :minutes minutes.',
        'line_2' => 'If this was you, wait and try again. If it was not, reset your password and tell your administrator.',
    ],

    'phone_account' => [
        'activated' => [
            'subject' => 'USSD is on for your :workspace account',
            'line' => 'Your phone was activated for USSD on your :workspace account on :when.',
            'next' => 'You can now dial in from it with your PIN.',
        ],
        'pin_changed' => [
            'subject' => 'Your :workspace USSD PIN was changed',
            'line' => 'The USSD PIN of your :workspace account was changed on :when.',
            'next' => 'The old PIN no longer works. The new one works once you dial the activation code shown on the USSD page.',
        ],
        'locked' => [
            'subject' => 'USSD is locked on your :workspace account',
            'line' => 'The wrong PIN was entered too many times, so USSD was locked on your :workspace account on :when.',
            'next' => 'To unlock it, sign in on the web and set a new PIN on the USSD page in your account menu.',
        ],
        'turned_off' => [
            'subject' => 'USSD is off for your :workspace account',
            'line' => 'USSD was turned off for your :workspace account on :when.',
            'next' => 'Nobody can dial in to your account until you set it up again.',
        ],
        'not_you' => 'If this was not you, tell your organization\'s administrator straight away and change your password.',
    ],

    'two_step_reset' => [
        'subject' => 'Your two-step verification was reset',
        'reset_by_admin' => ':name, an administrator of :workspace, reset the two-step verification on your account on :when.',
        'reset_by_support' => ':app support reset the two-step verification on your :workspace account on :when.',
        'reset_sys_admin' => 'The two-step verification on your :app sys-admin account was reset from the server on :when.',
        'next_sign_in' => 'Until you set it up again, your password alone protects your account. You can set it up again from your account menu the next time you sign in.',
        'not_you' => 'If you did not ask for this, tell your organization\'s administrator straight away and change your password.',
        'not_you_sys_admin' => 'If you did not ask for this, tell the other sys-admins straight away and change your password.',
    ],
];
