<?php
return [
    'title' => 'الإشعارات',
    'empty' => 'لا إشعارات بعد.',
    'mark_all' => 'تعليم الكل كمقروء',
    'all_read' => 'كل الإشعارات مقروءة.',
    'unread' => 'غير مقروء',
    'request' => [
        'received' => [
            'title' => 'طلب جديد',
            'body' => 'أرسل لك :client_name طلب خياطة.',
        ],
        'accepted' => [
            'title' => 'تم قبول الطلب',
            'body' => 'قبل :tailor_name طلبك. الطلب :order_code — رمز التتبع: :tracking_code.',
        ],
        'declined' => [
            'title' => 'تم رفض الطلب',
            'body' => 'رفض :tailor_name طلبك.',
        ],
        'modified' => [
            'title' => 'تم تعديل الطلب',
            'body' => 'عدّل :client_name طلبه قيد الانتظار.',
        ],
        'cancelled' => [
            'title' => 'تم إلغاء الطلب',
            'body' => 'ألغى :client_name طلبه.',
        ],

    ],
    'review' => [
        'received' => [
            'title' => 'تقييم جديد',
            'body' => 'ترك :client_name تقييماً من :stars نجوم.',
        ],
    ],
    'order' => [
        'status_changed' => [
            'title' => 'تحديث الطلب',
            'body' => 'أصبح الطلب :order_code الآن :status.',
        ],
        'updated' => [
            'title' => 'تعديل الطلب',
            'body' => 'تم تحديث تفاصيل الطلب :order_code.',
        ],
        'ready' => [
            'title' => 'الطلب جاهز',
            'body' => 'طلبك :order_code جاهز.',
        ],
        'modification_requested' => [
            'title' => 'طلب تعديل',
            'body' => 'طلب :client_name تعديل الطلب :order_code.',
        ],
        'modification_accepted' => [
            'title' => 'تم قبول التعديل',
            'body' => 'تم قبول تعديلك للطلب :order_code.',
        ],
        'modification_declined' => [
            'title' => 'تم رفض التعديل',
            'body' => 'تم رفض تعديلك للطلب :order_code.',
        ],

    ],
    'account' => [
        'welcome' => [
            'title' => 'مرحباً بك في خياطي',
            'body' => 'مرحباً :name، حسابك جاهز.',
        ],
    ],
    'client' => [
        'info_updated' => [
            'title' => 'تم تحديث معلومات العميل',
            'body' => 'حدّث :client_name: :fields.',
        ],
    ],
];
