<?php

namespace App\Channels;

use Illuminate\Notifications\Notification;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class WebPushChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $payload = $notification->toWebPush($notifiable);
        $auth = [
            'VAPID' => [
                'subject' => (string) config('services.vapid.subject'),
                'publicKey' => (string) config('services.vapid.public_key'),
                'privateKey' => (string) config('services.vapid.private_key'),
            ],
        ];
        $webPush = new WebPush($auth);

        foreach ($notifiable->pushSubscriptions()->get() as $subscription) {
            $report = $webPush->sendOneNotification(
                Subscription::create([
                    'endpoint' => $subscription->endpoint,
                    'publicKey' => $subscription->public_key,
                    'authToken' => $subscription->auth_token,
                    'contentEncoding' => $subscription->content_encoding,
                ]),
                json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                [],
                $auth,
            );

            if (! $report->isSuccess()) {
                $response = $report->getResponse();
                if ($response && in_array($response->getStatusCode(), [404, 410], true)) {
                    $subscription->delete();
                }
            }
        }
    }
}
