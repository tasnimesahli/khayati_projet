<?php
namespace App\Notifications;

/** In-app event `order.ready` — see docs/STAGE1_DATABASE.md for recipient rules. */
class OrderReady extends InAppNotification
{
    public const EVENT = 'order.ready';
}
