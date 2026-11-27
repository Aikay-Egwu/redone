<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * A file stored on disk and linked to a task or a comment.
 *
 * @property int $id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property int $user_id
 * @property string $disk
 * @property string $name
 * @property string $path
 * @property string|null $mime_type
 * @property int $size
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Model $attachable
 * @property-read User $user
 */
class Attachment extends Model
{
    /** @var list<string> */
    protected $fillable = ['user_id', 'disk', 'name', 'path', 'mime_type', 'size'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    /**
     * The record the file belongs to (task or comment).
     *
     * @return MorphTo<Model, $this>
     */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The user that uploaded the file.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Short-lived signed URL, safe to hand to the web UI and the mobile app.
     */
    public function downloadUrl(): string
    {
        return URL::temporarySignedRoute(
            'attachments.download',
            now()->addMinutes(30),
            ['attachment' => $this->id],
        );
    }
}
