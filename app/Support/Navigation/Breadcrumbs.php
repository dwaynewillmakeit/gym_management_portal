<?php

namespace App\Support\Navigation;

use App\Models\Client;
use App\Models\Exercise;
use App\Models\Membership;
use App\Models\Routine;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingPlan;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Routing\Route;

/**
 * The navbar breadcrumb (R59): menu group / page from verticalMenu.json, and for detail pages the
 * record being viewed from the fixed map below. Links only point to pages the user can open.
 */
class Breadcrumbs
{
    /** Route parameter => model class, for parameters that are not already bound to a model. */
    private const MODELS = [
        'client' => Client::class,
        'membership' => Membership::class,
        'trainer' => TrainerProfile::class,
        'group' => TrainingGroup::class,
        'exercise' => Exercise::class,
        'routine' => Routine::class,
        'plan' => TrainingPlan::class,
        'log' => WorkoutLog::class,
    ];

    /** @return list<array{label: string, url: ?string, icon: ?string}> */
    public static function for(?Route $route, ?User $user): array
    {
        if (! $route || ! $user || ! ($name = $route->getName())) {
            return [];
        }

        $items = self::menuItems();
        if (isset($items[$name])) {
            return self::trail($items[$name], $user, []);
        }

        $model = fn (string $param) => self::model($route, $param);

        return match ($name) {
            'clients.show' => self::client($items, $user, $model('client'), []),
            'clients.edit' => self::client($items, $user, $model('client'), ['Edit']),
            'clients.progress' => self::client($items, $user, $model('client'), ['Progress']),
            'memberships.renew' => self::client($items, $user, $model('client'), ['Renew membership']),
            'workout-logs.create' => self::client($items, $user, $model('client'), ['Log workout']),
            'workout-logs.show' => self::log($items, $user, $model('log'), false),
            'workout-logs.edit' => self::log($items, $user, $model('log'), true),
            'memberships.purchase' => self::trail($items['memberships.all'] ?? null, $user, ['Sell membership']),
            'memberships.show' => self::trail($items['memberships.all'] ?? null, $user, [self::membershipLabel($model('membership'))]),
            'trainers.show' => self::trail($items['trainers.all'] ?? null, $user, [$model('trainer')?->user?->name]),
            'training-groups.show' => self::group($items, $user, $model('group'), []),
            'training-groups.progress' => self::group($items, $user, $model('group'), ['Progress']),
            'workout-logs.group-create' => self::group($items, $user, $model('group'), ['Log group workout']),
            'exercises.show' => self::trail($items['exercises.all'] ?? null, $user, [$model('exercise')?->name]),
            'exercises.lists' => self::trail($items['exercises.all'] ?? null, $user, ['Lists']),
            'routines.show' => self::trail($items['routines.all'] ?? null, $user, [$model('routine')?->name]),
            'training-plans.show' => self::plan($items, $user, $model('plan')),
            default => [],
        };
    }

    /** Initials for the navbar avatar: first letters of the first and last word. */
    public static function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $first = mb_substr($words[0] ?? '', 0, 1);
        $last = count($words) > 1 ? mb_substr(end($words), 0, 1) : '';

        return mb_strtoupper($first . $last) ?: '?';
    }

    /** @return array<string, array{group: ?object, item: object}> menu items keyed by route name (slug) */
    private static function menuItems(): array
    {
        static $items = null;
        if ($items !== null) {
            return $items;
        }

        $menu = json_decode((string) file_get_contents(base_path('resources/menu/verticalMenu.json')));
        $items = [];
        foreach ($menu->menu ?? [] as $top) {
            foreach (isset($top->submenu) ? $top->submenu : [$top] as $item) {
                if (isset($item->slug) && is_string($item->slug)) {
                    $items[$item->slug] = ['group' => isset($top->submenu) ? $top : null, 'item' => $item];
                }
            }
        }

        return $items;
    }

    /**
     * Group (text) / menu item (linked when $extra follows) / extra labels (each a string, or
     * [label, url] for a linked crumb). Empty labels are skipped.
     */
    private static function trail(?array $entry, User $user, array $extra): array
    {
        $crumbs = [];
        if ($entry) {
            $icon = $entry['group']->icon ?? $entry['item']->icon ?? null;
            if ($entry['group']) {
                $crumbs[] = ['label' => $entry['group']->name, 'url' => null, 'icon' => $icon];
                $icon = null;
            }
            $item = $entry['item'];
            $allowed = ! isset($item->permission) || $user->canAny((array) $item->permission);
            $crumbs[] = ['label' => $item->name, 'url' => $extra && $allowed ? url($item->url) : null, 'icon' => $icon];
        }
        foreach ($extra as $crumb) {
            [$label, $url] = is_array($crumb) ? $crumb : [$crumb, null];
            if ($label !== null && $label !== '') {
                $crumbs[] = ['label' => $label, 'url' => $url, 'icon' => null];
            }
        }

        return $crumbs;
    }

    private static function client(array $items, User $user, ?Model $client, array $extra): array
    {
        $name = $client?->name;
        $head = $extra && $client && $user->can('view', $client) ? [$name, route('clients.show', $client)] : $name;

        return self::trail($items['clients.all'] ?? null, $user, array_merge([$head], $extra));
    }

    private static function group(array $items, User $user, ?Model $group, array $extra): array
    {
        $name = $group?->name;
        $head = $extra && $group && $user->can('view', $group) ? [$name, route('training-groups.show', $group)] : $name;

        return self::trail($items['training-groups.all'] ?? null, $user, array_merge([$head], $extra));
    }

    private static function log(array $items, User $user, ?Model $log, bool $editing): array
    {
        $label = $log?->name ?: 'Workout';
        $logCrumb = $editing && $log && $user->can('view', $log) ? [$label, route('workout-logs.show', $log)] : $label;

        return self::client($items, $user, $log?->client, $editing ? [$logCrumb, 'Edit'] : [$logCrumb]);
    }

    private static function plan(array $items, User $user, ?Model $plan): array
    {
        if ($plan?->client) {
            return self::client($items, $user, $plan->client, [$plan->name]);
        }
        if ($plan?->group) {
            return self::group($items, $user, $plan->group, [$plan->name]);
        }

        return [];
    }

    private static function membershipLabel(?Model $membership): ?string
    {
        return $membership ? trim(($membership->client?->name ?? '') . ' · ' . $membership->plan_name, ' ·') : null;
    }

    private static function model(Route $route, string $param): ?Model
    {
        $value = $route->parameter($param);
        if ($value instanceof Model) {
            return $value;
        }
        $class = self::MODELS[$param] ?? null;

        return $class && is_scalar($value) && ctype_digit((string) $value) ? $class::find((int) $value) : null;
    }
}
