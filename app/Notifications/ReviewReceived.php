<?php
namespace App\Notifications;

/** In-app event `review.received` — see docs/STAGE1_DATABASE.md for recipient rules. */
class ReviewReceived extends InAppNotification
{
    public const EVENT = 'review.received';
}
