<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

class PosNotification extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'type',
        'title',
        'message',
        'actor_id',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /**
     * Registra un evento POS en vivo y depura notificaciones con más de 24 horas.
     */
    public static function record(
        string $type,
        string $title,
        string $message,
        ?int $actorId = null
    ): self {
        // Mantener la tabla ultraligera eliminando registros antiguos (> 24h)
        static::query()
            ->where('created_at', '<', now()->subHours(24))
            ->delete();

        return static::create([
            'type' => mb_substr($type, 0, 30),
            'title' => mb_substr($title, 0, 80),
            'message' => mb_substr($message, 0, 255),
            'actor_id' => $actorId ?? Auth::id(),
            'created_at' => now(),
        ]);
    }
}
