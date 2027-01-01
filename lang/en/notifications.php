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
            'body' => ':tailor_name accepted your request. Order :order_code — tracking code: :tracking_code.',
        ],
        'declined' => [
            'title' => 'Request declined',
            'body' => ':tailor_name declined your request.',
        ],
        'modified' => [
            'title' => 'Request modified',
            'body' => ':client_name modified their pending request.',
        ],
        'cancelled' => [
            'title' => 'Request cancelled',
            'body' => ':client_name cancelled their request.',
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
        'modification_requested' => [
            'title' => 'Change requested',
            'body' => ':client_name requested a change to order :order_code.',
        ],
        'modification_accepted' => [
            'title' => 'Change accepted',
            'body' => 'Your change to order :order_code was accepted.',
        ],
        'modification_declined' => [
            'title' => 'Change declined',
            'body' => 'Your change to order :order_code was declined.',
        ],

    ],
    'account' => [
        'welcome' => [
            'title' => 'Welcome to Khayati',
            'body' => 'Hello :name, your account is ready.',
        ],
    ],
    'client' => [
        'info_updated' => [
            'title' => 'Client information updated',
            'body' => ':client_name updated: :fields.',
        ],
    ],
];
