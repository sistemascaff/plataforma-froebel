<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gestion extends Model
{
    use HasFactory;

    protected $table = 'gestiones';
    protected $primaryKey = 'id_gestion';

    const CREATED_AT = 'fecha_registro';
    const UPDATED_AT = 'fecha_actualizacion';

    /** Relación uno a muchos con periodos */
    public function periodos()
    {
        return $this->hasMany(Periodo::class, 'id_gestion', 'id_gestion')
            ->orderBy('posicion_ordinal', 'asc');
    }

    /** Relación uno a muchos con dimensiones */
    public function dimensiones()
    {
        return $this->hasMany(Dimension::class, 'id_gestion', 'id_gestion')
            ->orderBy('posicion_ordinal', 'asc');
    }

    /** Relación uno a muchos con mallas curriculares */
    public function mallas_curriculares()
    {
        return $this->hasMany(MallaCurricular::class, 'id_gestion', 'id_gestion');
    }

    /** Relación uno a muchos con horarios_asignaturas */
    public function horarios_asignaturas()
    {
        return $this->hasMany(HorarioAsignatura::class, 'id_gestion', 'id_gestion');
    }

    /** Relación con el usuario que realizó la promoción */
    public function promocion_usuario()
    {
        return $this->belongsTo(Usuario::class, 'promocion_realizada_por', 'id_usuario');
    }


    /** Relación con atributo de auditoría */
    public function creado()
    {
        return $this->belongsTo(Usuario::class, 'creado_por', 'id_usuario');
    }

    /** Relación con atributo de auditoría */
    public function modificado()
    {
        return $this->belongsTo(Usuario::class, 'modificado_por', 'id_usuario');
    }

    /** Relación con atributo de auditoría */
    public function eliminado()
    {
        return $this->belongsTo(Usuario::class, 'eliminado_por', 'id_usuario');
    }

    public function get_all_gestiones()
    {
        return $this->with([
            'periodos:id_periodo,id_gestion,periodo,posicion_ordinal,estado',
            'dimensiones:id_dimension,id_gestion,dimension,posicion_ordinal,puntaje_maximo,tipo_calculo,estado',

            'creado:id_usuario,correo',
            'modificado:id_usuario,correo',
            'eliminado:id_usuario,correo'
        ])->orderBy('anio', 'DESC')->get();
    }

    public function get_gestion($id_gestion)
    {
        return $this->with([
            'mallas_curriculares:id_malla_curricular,id_grado,id_materia,id_area,id_gestion,estado',
            'mallas_curriculares.grado:id_grado,id_nivel,grado,posicion_ordinal,estado',
            'mallas_curriculares.materia:id_materia,id_campo,materia,abreviatura,posicion_ordinal,estado',
            'mallas_curriculares.area:id_area,id_campo,area,abreviatura,posicion_ordinal,estado',

            'horarios_asignaturas:id_horario_asignatura,id_nivel,id_gestion,denominacion,hora_inicio,hora_fin,estado',
            'horarios_asignaturas.nivel:id_nivel,nivel,posicion_ordinal,estado',
            'periodos:id_periodo,id_gestion,periodo,posicion_ordinal,fecha_inicio,fecha_fin,estado',
            'dimensiones:id_dimension,id_gestion,dimension,posicion_ordinal,puntaje_maximo,tipo_calculo,estado',

            'promocion_usuario:id_usuario,correo',
            'creado:id_usuario,correo',
            'modificado:id_usuario,correo',
            'eliminado:id_usuario,correo'
        ])->findOrFail($id_gestion);
    }
}
