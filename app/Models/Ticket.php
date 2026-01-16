<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;


class Ticket extends Model
{
    const EN_ATTENTE = 'en_attente';
    const EN_COURS   = 'en_cours';
    const TERMINE   = 'termine';
    const ABSENT    = 'absent';
    const INCOMPLET = 'incomplet';

    protected $fillable = [
        'service_id',
        'agent_id',
        'numero',
        'statut',
        'appel_at',
        'termine_at'
    ];

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function agent()
    {
        return $this->belongsTo(Agent::class);
    }

    public function getCodeAttribute()
    {
        return "{$this->service->prefix}-{$this->numero}";
    }

    protected $casts = [
        'appel_at'   => 'datetime',
        'termine_at' => 'datetime',
    ];


    protected $appends = ['duree_traitement'];

    public function getTempsAttenteAttribute()
    {
        if (!$this->appel_at) {
            return '—';
        }

        return gmdate(
            'H:i:s',
            Carbon::parse($this->appel_at)
                ->diffInSeconds(Carbon::parse($this->created_at))
        );
    }

    public function getDureeTraitementAttribute()
    {
        if (!$this->appel_at || !$this->termine_at) {
            return '—';
        }

        return gmdate(
            'H:i:s',
            Carbon::parse($this->termine_at)
                ->diffInSeconds(Carbon::parse($this->appel_at))
        );
    }


    public function isClosable(): bool
    {
        return in_array($this->statut, [
            self::EN_COURS
        ]);
    }
}
