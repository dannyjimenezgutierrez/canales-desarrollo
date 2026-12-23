<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class PersonaDirecciones
 *
 *   CPERSONA              int                     not null,
 * NUMERODIRECCION       int                     not null,
 * FHASTA                nvarchar(50)            not null,
 * CTIPODIRECCION        nvarchar(2)             not null,
 * FDESDE                nvarchar(50)            not null,
 * CPAIS                 nvarchar(3)             not null,
 * CPROVINCIA            nvarchar(3),
 * CCIUDAD               nvarchar(6),
 * DIRECCIONPRINCIPAL    nvarchar(1) default '0' not null,
 * CALLE                 nvarchar(70),
 * NUMERO                nvarchar(10),
 * INMUEBLE              nvarchar(20),
 * DEPARTAMENTO          nvarchar(10),
 * URBANIZACION          nvarchar(40),
 * CODIGOBARRAS          nvarchar(14),
 * CREPARTO              nvarchar(12),
 * DIRECCION             nvarchar(70),
 * FINGRESO              nvarchar(50),
 * CODIGOZIP5            nvarchar(15),
 * CODIGOZIP4            nvarchar(15),
 * CTIPOSITIO            nvarchar(4),
 * CBARRIO               nvarchar(6),
 * CERTIFICADA           nvarchar(1) default '0',
 * NOMBREPROPIETARIO     nvarchar(100),
 * FINGRESORESIDENCIA    nvarchar(50),
 * FSALIDARESIDENCIA     nvarchar(50),
 * OBSERVACIONES         nvarchar(500),
 * CUSUARIO_INGRESO      nvarchar(12),
 * CUSUARIO_MODIFICACION nvarchar(12),
 * CTIPOVIA              nvarchar(3),
 * CTIPONUMERAL          nvarchar(3),
 * LATITUDGPS            int,
 * LONGITUDGPS           int,
 * CIMAGEN_GPS           int,
 * VERSIONCONTROL        int         default 0,
 * CPARROQUIA            nvarchar(6),
 * CCANTON               nvarchar(6),
 * TRANSVERSAL           nvarchar(40),
 * SECTOR                nvarchar(80),
 * FMODIFICACION         nvarchar(50)
 *
 * @package App\Models
 */
class PersonaDirecciones extends Model
{
    protected $table = "TPERSONADIRECCIONES";

    protected $dates = ['FHASTA', 'FDESDE'];

    protected $connection = 'oracle';
}
