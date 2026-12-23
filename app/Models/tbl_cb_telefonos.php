<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class tbl_cb_telefonos
 *
 * CPERSONA                  NUMBER(8)    not null
 *   constraint FKPERTEL
 *   references TPERSONAID,
 * STELEFONO                 NUMBER(4)    not null,
 * FHASTA                    TIMESTAMP(6) not null,
 * FDESDE                    TIMESTAMP(6) not null,
 * CTIPOTELEFONO             VARCHAR2(3)  not null
 *      constraint FKTELTIPTELID
 *      references TTIPOSTELEFONOID,
 * CODIGOAREA                NUMBER(4)    not null,
 * NUMEROTELEFONO            VARCHAR2(15) not null,
 * EXTENSION                 NUMBER(6),
 * CTIPOUBICACION            VARCHAR2(3)
 *      constraint FKTELTIPUBIC
 *      references TTIPOSUBICACIONID,
 * NUMERODIRECCION           NUMBER(3),
 * FINGRESO                  DATE,
 * CUSUARIO_INGRESO          VARCHAR2(12)
 *      constraint FKPERTELUSUING
 *      references TUSUARIOSID,
 * CUSUARIO_MODIFICACION     VARCHAR2(12)
 *      constraint FKPERTELUSUMOD
 *      references TUSUARIOSID,
 * CODIGOTELEFONO            VARCHAR2(3),
 * ENVIARMENSAJES            VARCHAR2(1) default '0'
 *      constraint CKENVIARMENSAJES
 *      check (ENVIARMENSAJES is null or (ENVIARMENSAJES in ('1', '0'))),
 * VERSIONCONTROL            NUMBER(22)  default 0,
 * EMPRESAOPERADORA          VARCHAR2(100),
 * CPERSONA_EMPRESAOPERADORA NUMBER(8)
 *      constraint FKPERTELOPER
 *      references TPERSONAID,
 * OBSERVACIONES             VARCHAR2(200),
 * TELEFONOPRINCIPAL         VARCHAR2(1) default '0'
 *      constraint CKTELEFONOPRINCIPAL
 *      check (TELEFONOPRINCIPAL is null or
 *      (TELEFONOPRINCIPAL = upper(TELEFONOPRINCIPAL) and TELEFONOPRINCIPAL in ('1', '0'))),
 * FMODIFICACION             DATE,
 *      constraint IPKTELEFONOPER
 *      primary key (CPERSONA, STELEFONO, FHASTA),
 *      constraint FKPERDIRTEL
 *      foreign key (CPERSONA, NUMERODIRECCION) references TPERSONADIRECCIONESID
 */
class tbl_cb_telefonos extends Model
{
    protected $table = "TPERSONATELEFONOS";

    protected $connection = 'oracle';

}
