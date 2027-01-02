<?php
namespace App\Notifications;

/** In-app event `request.received` — see docs/STAGE1_DATABASE.md for recipient rules. */
class TailoringRequestReceived extends InAppNotification
{
    public const EVENT = 'request.received';
}
