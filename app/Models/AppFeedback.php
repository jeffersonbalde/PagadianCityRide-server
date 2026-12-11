<?php

namespace App\Models;

use Database\Factories\AppFeedbackFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a passenger or a driver wants to tell the admins about the app itself.
 * Something that went wrong with a person on a trip is a RideReport instead.
 */
class AppFeedback extends Model
{
    /** @use HasFactory<AppFeedbackFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'message',
        'platform',
        'app_version',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
