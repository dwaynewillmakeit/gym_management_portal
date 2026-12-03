<?php

namespace App\Support\Communication;

use App\Models\Client;
use App\Models\Membership;
use App\Support\Money;
use App\Support\Progress\Period;

/**
 * Default subject and text for each message type (MVP 14). Staff edit them
 * before sending.
 */
final class Templates
{
    /** @return array{0: string, 1: string} [subject, body] */
    public static function for(string $type, Client $client, ?Membership $membership = null, string $range = ''): array
    {
        $gym = config('gym.name');
        $first = self::firstName($client->name);

        return match ($type) {
            'reminder' => [
                "Your {$gym} membership ends on " . $membership->end_date->format('M d, Y'),
                "Hi {$first},\n\nThis is a friendly reminder that your {$membership->plan_name} membership at {$gym} ends on "
                    . $membership->end_date->format('l, M d, Y') . ".\n\nRenew at the front desk to keep training without a break.\n\nSee you soon!\n{$gym}",
            ],
            'receipt' => [
                "Your {$gym} receipt",
                "Hi {$first},\n\nThank you for your payment of " . Money::format($membership->payment->amount) . " for your {$membership->plan_name} membership ("
                    . $membership->start_date->format('M d, Y') . ' – ' . $membership->end_date->format('M d, Y') . "). Your receipt is attached.\n\n{$gym}",
            ],
            'progress' => [
                "Your progress report from {$gym}",
                "Hi {$first},\n\nYour progress report for " . strtolower(Period::label(Period::normalise($range))) . " is attached. Keep up the great work!\n\n{$gym}",
            ],
            default => ['', "Hi {$first},\n\n\n\n{$gym}"],
        };
    }

    /** First name for the greeting, skipping titles such as "Dr." or "Mrs". */
    public static function firstName(string $name): string
    {
        $titles = ['mr', 'mrs', 'ms', 'miss', 'dr', 'prof', 'rev', 'sir', 'madam'];
        foreach (preg_split('/\s+/', trim($name)) as $word) {
            if ($word !== '' && ! in_array(strtolower(rtrim($word, '.')), $titles, true)) {
                return $word;
            }
        }

        return trim($name);
    }
}
