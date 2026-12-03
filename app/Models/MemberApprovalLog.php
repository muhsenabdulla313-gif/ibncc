<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MemberApprovalLog extends Model
{
    protected $fillable = [
        'user_id',
        'actor_id',
        'previous_status',
        'new_status',
        'reason',
    ];

    public function applicant()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
