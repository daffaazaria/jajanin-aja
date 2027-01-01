<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $subscriptions = $notifiable->pushSubscriptions()->get();

        if ($subscriptions->isEmpty()) {
            return;
        }

        $auth = [
            'VAPID' => [
                'subject' => (string) config('services.vapid.subject'),
                'publicKey' => (string) config('services.vapid.public_key'),
                'privateKey' => (string) config('services.vapid.private_key'),
            ],
        ];

        /** @var WebPush $webPush */
        $webPush = app(WebPush::class, ['auth' => $auth]);
        $webPush->setReuseVAPIDHeaders(true);

        $payload = json_encode(
            $notification->toWebPush($notifiable),
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
        );

        $subscriptionMap = [];
        foreach ($subscriptions as $subscription) {
            $endpoint = $subscription->endpoint;
            $subscriptionMap[$endpoint] = $subscription;
            $webPush->queueNotification(
                Subscription::create([
                    'endpoint' => $endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]),
                $payload,
            );
        }

        foreach ($webPush->flush() as $report) {
            if ($report->isSubscriptionExpired()) {
                $endpoint = $report->getRequest()->getUri()->__toString();
                $subscriptionMap[$endpoint]?->delete();
            }
        }
    }
}
