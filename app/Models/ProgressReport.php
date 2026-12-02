<?php

namespace App\Models;

use App\Models\Concerns\HasAuditColumns;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProgressReport extends Model
{
    use HasFactory, SoftDeletes, HasAuditColumns;

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function getDateForHumansAttribute()
    {
        return date('M d, Y', strtotime($this->date));
    }
}
