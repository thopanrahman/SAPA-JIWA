<?php

namespace Tests\Concerns;

use App\Models\PrivacyConsent;
use App\Models\User;

trait CreatesAccounts
{
    protected function makeUser(string $role = User::ROLE_STUDENT, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge(['role' => $role], $attributes));

        $this->acceptPrivacy($user);

        return $user;
    }

    protected function acceptPrivacy(User $user, ?string $version = null): void
    {
        PrivacyConsent::create([
            'user_id' => $user->user_id,
            'policy_version' => $version ?? (string) config('sapa.privacy_policy_version'),
            'accepted_at' => now(),
        ]);
    }
}
