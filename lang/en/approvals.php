<?php

declare(strict_types=1);

return [
    'title' => 'Approvals Inbox',
    'subtitle' => 'Requests waiting for your approval',

    'pending_reviews' => 'Pending Reviews',
    'count' => '{1} :count item|[0,*] :count items',
    'request_number' => 'Request #:id',

    'referrals' => [
        'title' => 'Advisory document reviews',
        'prior_stage' => 'Prior stage: :stage',
        'view_documents' => 'View documents',
        'decision' => 'Decision',
        'comment' => 'Comment',
        'comment_placeholder' => 'Comment (required for a concern)',
        'submit' => 'Submit review',
    ],

    'decisions' => [
        'confirmed' => 'Confirmed',
        'concern' => 'Concern',
        'awaiting' => 'awaiting response',
    ],

    'actions' => [
        'approve' => 'approve',
        'reject' => 'reject',
        'send_back' => 'send back',
    ],

    'stage_statuses' => [
        'pending' => 'pending',
        'active' => 'active',
        'approved' => 'approved',
        'rejected' => 'rejected',
        'sent_back' => 'sent back',
        'skipped' => 'skipped',
        'cancelled' => 'cancelled',
        'blocked' => 'blocked',
    ],

    'document_request' => [
        'frozen_heading' => 'Approval actions are temporarily frozen',
        'status' => 'Status: :status',
        'statuses' => [
            'awaiting_uploads' => 'awaiting uploads',
            'submitted' => 'submitted',
            'awaiting_re_review' => 'awaiting re review',
            'resolved' => 'resolved',
            'cancelled' => 'cancelled',
        ],
        'advisory_heading' => 'Optional advisory re-review',
        'request_advisory' => 'Request advisory review',
        'resume' => 'Resume my review',
        'choose_resolution' => 'Choose concern resolution',
        'resolutions' => [
            'request_more_documents' => 'Request another attachment cycle',
            'send_back' => 'Send back for broader corrections',
            'reject' => 'Reject request',
            'override' => 'Override concern and resume',
        ],
        'resolution_comment_placeholder' => 'Required resolution or override justification',
        'resolve' => 'Resolve hold',
        'cancel_reason_placeholder' => 'Administrative cancellation reason',
        'cancel_window' => 'Cancel abandoned window',
        'open_label' => 'Request additional source documents',
        'open_placeholder' => 'Explain which documents are needed',
        'open' => 'Request Documents',
    ],

    'empty' => [
        'heading' => 'All caught up',
        'subtext' => 'No requests pending your approval right now.',
    ],

    'columns' => [
        'stage' => 'Stage',
        'submitted' => 'Submitted',
    ],

    'show' => [
        'title' => 'Review Request #:id',
        'stage_label' => 'Stage:',
        'back' => 'Back to Inbox',
        'view_request' => 'View Request',
        'request_details' => 'Request Details',
        'line_items' => 'Line Items',
        'action_history' => 'Action History',
        'your_decision' => 'Your Decision',
        'comment_label' => 'Comment',
        'comment_required' => '(required for reject / send back)',
        'comment_placeholder' => 'Add a comment…',
        'approval_progress' => 'Approval Progress',
        'reject_confirm' => 'Reject this request? This will cancel the entire workflow.',
        'staff_member' => 'Staff Member',
        'currency' => 'Currency',
        'total_amount' => 'Total Amount',
        'submitted_label' => 'Submitted',
        'notes' => 'Notes',
        'retiring_request' => 'Retiring Request',
        'workflow_version' => 'Version :version',
        'already_resolved_heading' => 'No action needed',
        'already_resolved_body' => 'This stage has already been resolved and is no longer awaiting your decision.',
    ],

    'document_request_owner' => [
        'heading' => 'Additional documents requested',
        'upload' => 'Upload a requested document',
        'upload_hint' => 'PDF, JPG, PNG, Word or Excel — max 10MB',
        'submit' => 'Submit documents',
        'closed' => 'Your uploads are closed and the approver is reviewing the new documents.',
    ],
];
