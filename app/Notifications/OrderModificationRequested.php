<?php
namespace App\Notifications;

/** In-app event `order.modification_requested`. */
class OrderModificationRequested extends InAppNotification
{
    public const EVENT = 'order.modification_requested';
}
