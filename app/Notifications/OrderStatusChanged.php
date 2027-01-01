<?php
namespace App\Notifications;

/** In-app event `order.status_changed` — see docs/STAGE1_DATABASE.md for recipient rules. */
class OrderStatusChanged extends InAppNotification
{
    public const EVENT = 'order.status_changed';
}
