<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One gym setting saved on the Settings page (MVP 16, R57). Read and written
 * only through Support\Settings\GymSettings, which fills the audit columns and
 * records a readable "settings_changed" audit entry (instead of raw JSON).
 */
class Setting extends Model
{
    public const GYM_DETAILS = 'gym_details';
    public const PAYMENT_METHODS = 'payment_methods';

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
