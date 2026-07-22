<?php

return [
    'common' => [
        'thanks' => 'Thanks,',
    ],
    'invitation' => [
        'subject' => 'Your orientation programme invitation',
        'heading' => 'Welcome, :name',
        'introduction' => 'You have been invited to :application.',
        'fields' => [
            'role' => 'Role',
            'department' => 'Department',
            'programme' => 'Current programme',
            'deadline' => 'Submission deadline',
        ],
        'setup_instructions' => 'Use the button below to choose your local password. This link expires in :minutes minutes.',
        'login_instructions' => 'After setting your password, sign in at :url.',
        'support' => 'If you need help, contact :name at :email.',
        'actions' => [
            'set_password' => 'Set your password',
        ],
    ],
    'invitation_admin' => [
        'subject' => 'User invitation queued',
        'heading_queued' => 'Invitation queued',
        'heading_requeued' => 'Invitation requeued',
        'greeting' => 'Hello :name,',
        'confirmation' => 'The invitation for :name (:email) has been queued successfully.',
        'fields' => [
            'role' => 'Role',
            'queued_at' => 'Queued at',
        ],
        'security_notice' => 'This confirmation intentionally does not contain the user’s password-setup link.',
    ],
    'submission' => [
        'subject' => 'Orientation session submitted',
        'heading' => 'Orientation session submitted',
        'greeting' => 'Hello :name,',
        'introduction' => 'A department has submitted its orientation session for review.',
        'fields' => [
            'programme' => 'Programme',
            'department' => 'Department',
            'presenter' => 'Presenter',
            'submitter' => 'Submitted by',
            'submitted_at' => 'Submitted at',
        ],
        'actions' => [
            'view_session' => 'View session',
        ],
        'closing' => 'Open the session record to review the complete submission.',
    ],
];
