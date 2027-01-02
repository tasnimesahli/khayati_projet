<?php
namespace App\Notifications;

/** In-app event `request.accepted` — see docs/STAGE1_DATABASE.md for recipient rules. */
class TailoringRequestAccepted extends InAppNotification
{
    public const EVENT = 'request.accepted';
}
