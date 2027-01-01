<?php
return [
    'title' => 'Notifications',
    'empty' => 'No notifications yet.',
    'mark_all' => 'Mark all as read',
    'all_read' => 'All notifications are read.',
    'unread' => 'Unread',
    'request' => [
        'received' => [
            'title' => 'New request',
            'body' => ':client_name sent you a tailoring request.',
        ],
        'accepted' => [
            'title' => 'Request accepted',
            'body' => ':tailor_name accepted your request.',
        ],
        'declined' => [
            'title' => 'Request declined',
            'body' => ':tailor_name declined your request.',
        ],
    ],
    'review' => [
        'received' => [
            'title' => 'New review',
            'body' => ':client_name left a :stars-star review.',
        ],
    ],
    'order' => [
        'status_changed' => [
            'title' => 'Order updated',
            'body' => 'Order :order_code is now :status.',
        ],
        'updated' => [
            'title' => 'Order changed',
            'body' => 'Details of order :order_code were updated.',
        ],
        'ready' => [
            'title' => 'Order ready',
            'body' => 'Your order :order_code is ready.',
        ],
    ],
    'account' => [
        'welcome' => [
            'title' => 'Welcome to Khayati',
            'body' => 'Hello :name, your account is ready.',
        ],
    ],
];
