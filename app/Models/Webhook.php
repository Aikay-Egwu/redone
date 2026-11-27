<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An outbound endpoint owned by an organisation, signed with a shared secret.
 *
 * @property int $id
 * @property int $organisation_id
 * @property int $created_by
 * @property string $name
 * @property string $url
 * @property string $secret
 * @property string $event
 * @property bool $is_active
 * @property Carbon|null $last_triggered_at
 * @property int|null $last_status
 * @property-read Organisation $organisation
 * @property-read User $creator
 */
class Webhook extends Model
{
    protected $hidden = ['secret'];

    protected $fillable = [
        'organisation_id',
        'created_by',
        'name',
        'url',
        'secret',
        'event',
        'is_active',
        'last_triggered_at',
        'last_status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_triggered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Organisation, $this>
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
