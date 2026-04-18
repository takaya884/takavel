<?php

declare(strict_types=1);

namespace Audit\Infrastructure\Persistence\Eloquent;

use Illuminate\Database\Eloquent\Model;

class ActivityLogEloquent extends Model
{
    protected $table = 'activity_logs';

    /** activity_logs.created_at は useCurrent、updated_at なし */
    public $timestamps = false;

    protected $fillable = [
        'user_id', 'action', 'subject_type', 'subject_id', 'context', 'ip', 'user_agent', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'context'    => 'array',
            'created_at' => 'datetime',
        ];
    }
}
