<?php
namespace App\Notifications;

/** In-app event `order.updated` — see docs/STAGE1_DATABASE.md for recipient rules. */
class OrderUpdated extends InAppNotification
{
    public const EVENT = 'order.updated';
}
