<?php

return [
    'rabbitmq' => [
        'host' => env('RABBITMQ_HOST', 'rabbitmq'),
        'port' => (int) env('RABBITMQ_PORT', 5672),
        'user' => env('RABBITMQ_USER', 'motortech'),
        'password' => env('RABBITMQ_PASSWORD', 'motortech123'),
        'vhost' => env('RABBITMQ_VHOST', '/'),

        'exchange' => env('RABBITMQ_EXCHANGE', 'motortech.saga'),
        'exchange_type' => 'topic',

        'queues' => [
            'execution.commands' => [
                'name' => 'execution.commands',
                'binding_keys' => [
                    'saga.execution.start',
                    'saga.execution.cancel',
                ],
            ],
        ],

        'routing_keys' => [
            'execution_started' => 'saga.execution.started',
            'execution_completed' => 'saga.execution.completed',
            'execution_failed' => 'saga.execution.failed',
            'execution_canceled' => 'saga.execution.canceled',
        ],
    ],
];
