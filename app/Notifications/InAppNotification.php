<?php
namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Base class for all Khayati in-app notifications (database channel only;
 * no email/SMS in v1). Payload stores translation keys + params so each
 * notification re-renders in the reader's current locale. Action URLs are
 * rebuilt from named routes at render time, never stored absolute.
 */
abstract class InAppNotification extends Notification
{
    public const EVENT = 'generic';

    /**
     * @param  array<string, mixed>  $params
     * @param  array{type: string, id: int|string}|null  $related
     * @param  array<string, mixed>  $actionParams
     */
    public function __construct(
        public array $params = [],
        public ?array $related = null,
        public ?string $actionRoute = null,
        public array $actionParams = [],
        public ?int $actorId = null,
    ) {}

    /** Preference column gating this event, if any (settings toggles). */
    public function preferenceColumn(): ?string
    {
        return match (true) {
            str_starts_with(static::EVENT, 'request.') => 'notify_requests',
            str_starts_with(static::EVENT, 'client.') => 'notify_requests',
            str_starts_with(static::EVENT, 'review.') => 'notify_reviews',
            str_starts_with(static::EVENT, 'order.') => 'notify_orders',
            default => null,
        };
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        $column = $this->preferenceColumn();
        if ($column && isset($notifiable->{$column}) && ! $notifiable->{$column}) {
            return [];
        }
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        $event = static::EVENT;

        return [
            'event' => $event,
            'title_key' => "notifications.{$event}.title",
            'body_key' => "notifications.{$event}.body",
            'params' => $this->params,
            'related' => $this->related,
            'action_route' => $this->actionRoute,
            'action_params' => $this->actionParams,
            'actor_id' => $this->actorId,
        ];
    }
}
