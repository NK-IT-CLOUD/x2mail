<?php

return [
    'routes' => [
        [
            'name' => 'page#index',
            'url' => '/',
            'verb' => 'GET'
        ],
        [
            'name' => 'page#indexPost',
            'url' => '/',
            'verb' => 'POST'
        ],
        [
            'name' => 'page#appGet',
            'url' => '/app/',
            'verb' => 'GET'
        ],
        [
            'name' => 'page#appPost',
            'url' => '/app/',
            'verb' => 'POST'
        ],
        [
            'name' => 'setup#getConfig',
            'url' => '/setup/config',
            'verb' => 'GET'
        ],
        [
            'name' => 'setup#preflightCheck',
            'url' => '/setup/preflight',
            'verb' => 'POST'
        ],
        [
            'name' => 'setup#testAuth',
            'url' => '/setup/test-auth',
            'verb' => 'POST'
        ],
        [
            'name' => 'setup#saveSetup',
            'url' => '/setup/save',
            'verb' => 'POST'
        ],
        [
            'name' => 'setup#deleteDomain',
            'url' => '/setup/delete',
            'verb' => 'POST'
        ],
        [
            'name' => 'setup#saveAdminSettings',
            'url' => '/setup/admin-settings',
            'verb' => 'POST'
        ],
        [
            'name' => 'context_chat#step',
            'url' => '/context-chat/step',
            'verb' => 'POST'
        ],
        [
            'name' => 'context_chat#saveUserSettings',
            'url' => '/context-chat/settings',
            'verb' => 'POST'
        ],
        [
            'name' => 'context_chat#saveAdminSettings',
            'url' => '/context-chat/admin',
            'verb' => 'POST'
        ]
    ]
];
