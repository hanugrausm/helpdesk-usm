<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use SoftDeletes;

    public const STATES = [
        'open' => 'Menunggu', 'assigned' => 'Ditugaskan', 'in_progress' => 'Diproses',
        'resolved' => 'Menunggu konfirmasi', 'reopened' => 'Dibuka kembali', 'closed' => 'Ditutup',
    ];

    public const PRIORITIES = ['low' => 'Rendah', 'medium' => 'Sedang', 'high' => 'Tinggi'];

    public const HOURS = ['low' => 72, 'medium' => 24, 'high' => 8];

    public static function slaHours(string $priority): int
    {
        return (int) config('helpdesk.sla.'.$priority, self::HOURS[$priority]);
    }

    public const ACTIVE = ['open', 'assigned', 'in_progress', 'reopened'];

    protected $fillable = ['category_id', 'title', 'description', 'priority', 'location', 'status', 'attachment', 'due_at'];

    protected $casts = ['due_at' => 'datetime', 'resolved_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TicketEvent::class);
    }

    public function number(): string
    {
        return 'HD-'.$this->created_at->format('ym').'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    public function late(): bool
    {
        return in_array($this->status, self::ACTIVE, true) && $this->due_at?->isPast();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            'owner', 'admin' => $query,
            'petugas' => $query->where('assignee_id', $user->id),
            'mahasiswa' => $query->where('user_id', $user->id),
            default => $query->whereRaw('1=0'),
        };
    }

    public function scopeFiltered(Builder $query, array $data): Builder
    {
        $q = trim($data['q'] ?? '');
        if ($q !== '') {
            $query->where(function ($nested) use ($q) {
                $nested->where('title', 'like', '%'.$q.'%');
                if (preg_match('/^(?:HD-\d{4}-|#)?(\d+)$/i', $q, $match)) {
                    $nested->orWhere('id', (int) $match[1]);
                }
            });
        }
        foreach (['category_id', 'priority', 'status'] as $field) {
            if (! empty($data[$field])) {
                $query->where($field, $data[$field]);
            }
        }

        return match ($data['scope'] ?? '') {
            'active' => $query->whereIn('status', self::ACTIVE),
            'late' => $query->whereIn('status', self::ACTIVE)->where('due_at', '<', now()),
            'unassigned' => $query->whereNull('assignee_id')->whereIn('status', self::ACTIVE),
            default => $query,
        };
    }
}
