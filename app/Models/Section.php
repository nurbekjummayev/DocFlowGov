<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    /** @use HasFactory<\Database\Factories\SectionFactory> */
    use HasFactory;

    protected $fillable = [
        'attachment_id',
        'created_by',
        'title',
        'description',
        'selected_text',
        'bookmark_start',
        'bookmark_end',
        'highlight_color',
        'status',
        'deadline',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Attachment, $this>
     */
    public function attachment(): BelongsTo
    {
        return $this->belongsTo(Attachment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<SectionAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(SectionAssignment::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'section_assignments')
            ->withPivot(['status', 'viewed_at', 'completed_at'])
            ->withTimestamps();
    }

    /**
     * @return HasMany<SectionComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(SectionComment::class);
    }

    public function isOverdue(): bool
    {
        return $this->deadline && $this->deadline->isPast() && $this->status !== 'completed';
    }

    public function updateStatusFromAssignments(): void
    {
        $assignments = $this->assignments;

        if ($assignments->isEmpty()) {
            return;
        }

        $allCompleted = $assignments->every(fn ($a) => $a->status === 'completed');
        $anyInProgress = $assignments->contains(fn ($a) => in_array($a->status, ['viewed', 'completed']));

        if ($allCompleted) {
            $this->update(['status' => 'completed']);
        } elseif ($anyInProgress) {
            $this->update(['status' => 'in_progress']);
        }
    }
}
