<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Lo que llega del botón «Quiero escribir» */
class SolicitudColumnista extends Model
{
    public const ESTADOS = ['pendiente', 'contactada', 'aceptada', 'descartada'];

    protected $table = 'solicitudes_columnista';

    protected $fillable = [
        'nombre',
        'correo',
        'whatsapp',
        'sobre_mi',
        'tema_propuesto',
        'estado',
        'columnista_id',
    ];

    public function columnista()
    {
        return $this->belongsTo(Columnista::class);
    }
}
