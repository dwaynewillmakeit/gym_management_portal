<?php

namespace App\Policies;

use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\Membership;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Client messages (MVP 14, R52). History needs "view client messages";
 * sending also needs "send client messages", visibility of the client and
 * access to what the message contains.
 */
class ClientMessagePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->can('view client messages');
    }

    public function viewForClient(User $user, Client $client): bool
    {
        return $this->viewAny($user) && $user->can('view', $client);
    }

    public function send(User $user, Client $client, string $type, ?Membership $membership = null): bool
    {
        if (! $user->can('send client messages') || ! $this->viewForClient($user, $client)) {
            return false;
        }
        if ($membership !== null && $membership->client_id !== $client->id) {
            return false;
        }

        return match ($type) {
            'message' => true,
            'reminder' => $membership !== null && $user->can('view', $membership),
            'receipt' => $membership !== null && $user->can('viewReceipt', $membership),
            'progress' => $user->can('viewProgress', $client),
            default => false,
        };
    }
}
