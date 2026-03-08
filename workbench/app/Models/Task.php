<?php

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Whilesmart\Activities\Traits\HasActivities;

class Task extends Model
{
    use HasActivities, HasFactory;

    protected $fillable = [
        'title',
        'description',
        'status',
        'user_id',
        'workspace_id',
    ];
}
