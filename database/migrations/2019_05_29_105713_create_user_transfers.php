<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUserTransfers extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('transfers', function (Blueprint $table) {
            $table->bigIncrements('tran_cod');

            $table->integer("tran_cod_cli");
            $table->double("tran_monto");
            $table->dateTime("tran_fch_reg");
            $table->dateTime("tran_fch_sol");
            $table->string("tran_benef_nomb", 100);
            $table->string("tran_benef_cta", 50);
            $table->text("tran_benef_dir");
            $table->text("tran_benef_dpago");
            $table->string("tran_bco1_nomb", 100);
            $table->text("tran_bco1_dir");
            $table->string("tran_bco1_aba", 50);
            $table->string("tran_bco1_cta", 50);
            $table->string("tran_bco2_nomb", 100);
            $table->text("tran_bco2_dir");
            $table->string("tran_bco2_aba", 50);
            $table->string("tran_elim_sta", 1);
            $table->dateTime("tran_elim_fch");
            $table->integer("tran_elim_user");
            $table->text("tran_elim_mot");
            $table->string("tran_status", 1);
            $table->string("tran_benef_rep", 100);
            $table->string("tran_benef_rif", 50);
            $table->integer("tran_benef_id");
            $table->string("tran_bco1_swift", 50);
            $table->string("tran_bco1_ciudad", 50);
            $table->string("tran_bco1_pais", 50);
            $table->string("tran_bco2_swift", 50);
            $table->string("tran_bco2_ciudad", 50);
            $table->string("tran_bco2_pais", 50);
            $table->text("tran_obs");
            $table->text("tran_swift");
            $table->string("tran_bco1_iban", 50);
            $table->string("tran_cod_user", 50);
            $table->integer("tran_cli_portaf");
            $table->string("tran_proposito", 1);
            $table->text("tran_prop_otros");
            $table->text("tran_prop_wire");
            $table->string("tran_benef_relacion", 1);
            $table->text("tran_benef_otros");
            $table->text("tran_benef_accionista");
            $table->dateTime("tran_fch_valor");
            $table->string("tran_remitente", 1);
            $table->string("tran_benef_diff", 1);
            $table->string("tran_tipo_transf", 1);
            $table->string("tran_benef_ffurther", 50);
            $table->string("tran_autorizada", 1);
            $table->text("tran_anulada_motivo");
            $table->string("tran_moneda", 3);
            $table->string("tran_reg_quien", 1);
            $table->string("tran_codigo2", 50);
            $table->string("tran_tipo_pago", 1);
            $table->string("tran_hora_sol", 20);
            $table->string("tran_bco1_zipcode", 20);
            $table->string("tran_bco2_zipcode", 20);
            $table->string("tran_ccuenta", 20);
            $table->string("tran_benef_mail", 100);


            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('transfers');
    }
}
