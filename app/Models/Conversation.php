<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Conversation extends Model
{
    use HasFactory;

    public const TYPE_ROOM = 'room';
    public const TYPE_DM = 'dm';

    protected $fillable = ['type', 'name', 'slug', 'creator_id'];

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('last_read_at')
            ->withTimestamps();
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function scopeRooms(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_ROOM);
    }

    public function scopeDms(Builder $query): Builder
    {
        return $query->where('type', self::TYPE_DM);
    }

    public function isRoom(): bool
    {
        return $this->type === self::TYPE_ROOM;
    }

    public function isDm(): bool
    {
        return $this->type === self::TYPE_DM;
    }

    public function displayNameFor(User $viewer): string
    {
        if ($this->isRoom()) {
            return $this->name ?? '#'.$this->slug;
        }

        $other = $this->users->firstWhere('id', '!=', $viewer->id);

        return $other?->name ?? 'Direct message';
    }

    public static function findOrCreateDm(User $a, User $b): self
    {
        if ($a->id === $b->id) {
            throw new \InvalidArgumentException('Cannot create a DM with yourself.');
        }

        $existing = self::dms()
            ->whereHas('users', fn ($q) => $q->whereKey($a->id))
            ->whereHas('users', fn ($q) => $q->whereKey($b->id))
            ->withCount('users')
            ->get()
            ->firstWhere('users_count', 2);

        if ($existing) {
            return $existing;
        }

        $conversation = self::create([
            'type' => self::TYPE_DM,
            'creator_id' => $a->id,
        ]);

        $conversation->users()->attach([$a->id, $b->id]);

        return $conversation;
    }
}
