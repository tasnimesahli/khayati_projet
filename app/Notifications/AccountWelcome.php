<?php
namespace App\Notifications;

/** In-app event `account.welcome` — see docs/STAGE1_DATABASE.md for recipient rules. */
class AccountWelcome extends InAppNotification
{
    public const EVENT = 'account.welcome';
}
