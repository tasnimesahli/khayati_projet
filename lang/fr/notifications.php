<?php
return [
    'title' => 'Notifications',
    'empty' => 'Aucune notification pour le moment.',
    'mark_all' => 'Tout marquer comme lu',
    'all_read' => 'Toutes les notifications sont lues.',
    'unread' => 'Non lue',
    'request' => [
        'received' => [
            'title' => 'Nouvelle demande',
            'body' => ':client_name vous a envoyé une demande de couture.',
        ],
        'accepted' => [
            'title' => 'Demande acceptée',
            'body' => ':tailor_name a accepté votre demande.',
        ],
        'declined' => [
            'title' => 'Demande refusée',
            'body' => ':tailor_name a refusé votre demande.',
        ],
    ],
    'review' => [
        'received' => [
            'title' => 'Nouvel avis',
            'body' => ':client_name a laissé un avis de :stars étoiles.',
        ],
    ],
    'order' => [
        'status_changed' => [
            'title' => 'Commande mise à jour',
            'body' => 'La commande :order_code est maintenant :status.',
        ],
        'updated' => [
            'title' => 'Commande modifiée',
            'body' => 'Des informations de la commande :order_code ont été mises à jour.',
        ],
        'ready' => [
            'title' => 'Commande prête',
            'body' => 'Votre commande :order_code est prête.',
        ],
    ],
    'account' => [
        'welcome' => [
            'title' => 'Bienvenue chez Khayati',
            'body' => 'Bonjour :name, votre compte est prêt.',
        ],
    ],
];
