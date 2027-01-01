<?php
namespace App\Notifications;

/** In-app event `request.declined` — see docs/STAGE1_DATABASE.md for recipient rules. */
class TailoringRequestDeclined extends InAppNotification
{
    public const EVENT = 'request.declined';
}
