<?php

namespace Database\Factories;

use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PushSubscription>
 */
class PushSubscriptionFactory extends Factory
{
    public function definition(): array
    {
        $endpoint = 'https://fcm.googleapis.com/fcm/send/'.$this->faker->uuid();

        return [
            'user_id' => User::factory(),
            'endpoint' => $endpoint,
            'endpoint_hash' => hash('sha256', $endpoint),
            'public_key' => base64_encode($this->faker->sha256()),
            'auth_token' => base64_encode($this->faker->sha1()),
            'content_encoding' => 'aes128gcm',
        ];
    }
}
