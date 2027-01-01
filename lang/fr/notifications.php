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
            'body' => ':tailor_name a accepté votre demande. Commande :order_code — code de suivi : :tracking_code.',
        ],
        'declined' => [
            'title' => 'Demande refusée',
            'body' => ':tailor_name a refusé votre demande.',
        ],
        'modified' => [
            'title' => 'Demande modifiée',
            'body' => ':client_name a modifié sa demande en attente.',
        ],
        'cancelled' => [
            'title' => 'Demande annulée',
            'body' => ':client_name a annulé sa demande.',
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
        'modification_requested' => [
            'title' => 'Modification demandée',
            'body' => ':client_name demande une modification de la commande :order_code.',
        ],
        'modification_accepted' => [
            'title' => 'Modification acceptée',
            'body' => 'Votre modification de la commande :order_code a été acceptée.',
        ],
        'modification_declined' => [
            'title' => 'Modification refusée',
            'body' => 'Votre modification de la commande :order_code a été refusée.',
        ],

    ],
    'account' => [
        'welcome' => [
            'title' => 'Bienvenue chez Khayati',
            'body' => 'Bonjour :name, votre compte est prêt.',
        ],
    ],
    'client' => [
        'info_updated' => [
            'title' => 'Informations client mises à jour',
            'body' => ':client_name a mis à jour : :fields.',
        ],
    ],
];
