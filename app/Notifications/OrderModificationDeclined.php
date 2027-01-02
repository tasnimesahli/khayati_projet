<?php
namespace App\Notifications;

/** In-app event `order.modification_declined`. */
class OrderModificationDeclined extends InAppNotification
{
    public const EVENT = 'order.modification_declined';
}
