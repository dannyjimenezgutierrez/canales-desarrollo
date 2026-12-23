<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


use App\Models\tbl_val_q;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


Route::get('logout', 'Auth\LoginController@logout');

Auth::routes();

Route::get('clave', 'Auth\ForcedPasswordController@show')->name('password.forced');
Route::post('clave', 'Auth\ForcedPasswordController@update')->name('password.forced.update');

Route::get('mfa', 'Auth\MfaController@show')->name('mfa.challenge');
Route::post('mfa', 'Auth\MfaController@verify')->name('mfa.verify');
Route::post('mfa/enroll', 'Auth\MfaController@enroll')->name('mfa.enroll');
Route::post('mfa/continue', 'Auth\MfaController@finish')->name('mfa.continue');
Route::post('mfa/cancel', 'Auth\MfaController@cancel')->name('mfa.cancel');

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/', 'HomeController@index');


Route::middleware(['auth'])->group(function () {

    Route::post('password_update', 'HomeController@password_update')->name('password_update');


    //Ruta principal para el dashboard
    Route::get('dashboard', 'DashboardController@index_new')->name('dashboard');

    // Ruta PosicionGlobal (Anteriormente el Dashboard Principal)
    Route::get('PosicionGlobal', 'DashboardController@index')->name('posicion.index');
    Route::get('dashboard/gm/{cmoneda?}', 'DashboardController@getMovimientos')->name('dashboard.getMovimientos');
    Route::get('dashboard/gs', 'DashboardController@getlstSaldos')->name('dashboard.getlstSaldos');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Notificacion
// ------------------------------------------------------------------
    Route::get('Notificacion', 'NotificacionController@index')->name('notificacion.index');
    Route::get('Notificacion/Archivo', 'NotificacionController@create')->name('notificacion.create');
    Route::post('Notificacion/guardar', 'NotificacionController@store')->name('notificacion.store');
    Route::get('Notificacion/records', 'NotificacionController@records')->name('notificacion.records');
    Route::get('Notificacion/destroy_view/{id?}', 'NotificacionController@destroy_view')->name('notificacion.destroy_view');
    Route::post('Notificacion/destroy', 'NotificacionController@destroy')->name('notificacion.destroy');

    route::get('download_reporte_generalasasdasddas', 'PrimeTrustController@reporte_general')->name('mcbs.index');
    route::get('download_reporte_general/qwqqeqw', 'PrimeTrustController@reporte_general')->name('portal-pagos.index');
    route::get('download_reporte_general/qwasdasdqqeqw', 'PrimeTrustController@reporte_general')->name('incoming.index');
    route::get('download_reporte_general/qwasdasdqqeqwqw', 'PrimeTrustController@reporte_general')->name('cps.index');
    route::get('download_reporte_general/qwasdasdqqeqwqw1', 'PrimeTrustController@reporte_general')->name('cps.transaction.index');
    route::get('download_reporte_general/qwasdaqeqwqw1', 'PrimeTrustController@reporte_general')->name('soltdc.tesoreria.index');
    route::get('download_reporte_general/qwasdaqeqwq2w1', 'PrimeTrustController@reporte_general')->name('bloqueos.index');
    route::get('download_reporte_general/qwaasdaqeqwq2w1', 'PrimeTrustController@reporte_general')->name('auditoria.index');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Sys Apps
//  Created by modulo:simple helper
//  Created at 2019-04-16 03:35:44
// ------------------------------------------------------------------
    Route::prefix('Sysapps')->group(function () {
        Route::get('pdf/{id}', 'SysappsController@pdf_id')->name('Sysapps.pdf_id');
        Route::get('pdfall', 'SysappsController@pdf_all')->name('Sysapps.pdf_all');
        Route::get('xls', 'SysappsController@xls')->name('Sysapps.xls');
        Route::get('r', 'SysappsController@records')->name('Sysapps.records');
        Route::post('qedit', 'SysappsController@qedit')->name('Sysapps.qedit');
        Route::post('make', 'SysappsController@make')->name('Sysapps.make');
        Route::post('get/tables', 'SysappsController@getTables')->name('Sysapps.getTables');
        Route::get('get/fields', 'SysappsController@getFields')->name('Sysapps.getFields');
    });
    Route::resource('Sysapps', 'SysappsController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Areas
//  Created by modulo:simple helper
//  Created at 2019-04-16 15:47:32
// ------------------------------------------------------------------
    Route::get('Sysareas/pdf/{id}', 'SysareasController@pdf_id')->name('Sysareas.pdf_id');
    Route::get('Sysareas/pdfall', 'SysareasController@pdf_all')->name('Sysareas.pdf_all');
    Route::get('Sysareas/xls', 'SysareasController@xls')->name('Sysareas.xls');
    Route::get('Sysareas/r', 'SysareasController@records')->name('Sysareas.records');
    Route::post('Sysareas/qedit', 'SysareasController@qedit')->name('Sysareas.qedit');
    Route::resource('Sysareas', 'SysareasController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Usuarios
//  Created by modulo:simple helper
//  Created at 2019-04-16 16:07:49
// ------------------------------------------------------------------
    Route::get('User/pdf/{id}', 'UserController@pdf_id')->name('User.pdf_id');
    Route::get('User/pdfall', 'UserController@pdf_all')->name('User.pdf_all');
    Route::get('User/xls', 'UserController@xls')->name('User.xls');
    Route::get('User/r', 'UserController@records')->name('User.records');
    Route::post('User/qedit', 'UserController@qedit')->name('User.qedit');

    Route::get('User/home', 'UserController@home')->name('User.home');
    Route::get('User/relacion', 'UserController@relacion')->name('User.relacion');
    Route::post('User/setGroups', 'UserController@setGroups')->name('User.setGroups');
    Route::post('User/notificar', 'UserController@notificar')->name('User.notificar');
    Route::get('User/{id}/mfa-recuperacion', 'UserMfaRecoveryController@show')->name('User.mfa.recovery');
    Route::post('User/{id}/mfa-recuperacion', 'UserMfaRecoveryController@store')->name('User.mfa.recover');


    Route::resource('User', 'UserController');
// ------------------------------------------------------------------.

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Transacciones
//  Created by modulo:simple helper
//  Created at 2019-04-16 16:54:21
// ------------------------------------------------------------------

    Route::post('Transactions/mktrx', 'TransactionsController@trx')->name('Transactions.trx');

    Route::get('Transactions/pdf/{id}', 'TransactionsController@pdf_id')->name('Transactions.pdf_id');
    Route::get('Transactions/pdfall', 'TransactionsController@pdf_all')->name('Transactions.pdf_all');
    Route::get('Transactions/xls', 'TransactionsController@xls')->name('Transactions.xls');
    Route::get('Transactions/r', 'TransactionsController@records')->name('Transactions.records');
    Route::post('Transactions/qedit', 'TransactionsController@qedit')->name('Transactions.qedit');
    Route::resource('Transactions', 'TransactionsController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Grupo De Usuarios
//  Created by modulo:simple helper
//  Created at 2019-04-18 02:38:35
// ------------------------------------------------------------------
    Route::get('Groups/pdf/{id}', 'GroupsController@pdf_id')->name('Groups.pdf_id');
    Route::get('Groups/pdfall', 'GroupsController@pdf_all')->name('Groups.pdf_all');
    Route::get('Groups/xls', 'GroupsController@xls')->name('Groups.xls');
    Route::get('Groups/r', 'GroupsController@records')->name('Groups.records');
    Route::post('Groups/qedit', 'GroupsController@qedit')->name('Groups.qedit');

    Route::get('Groups/home', 'GroupsController@home')->name('Groups.home');
    Route::get('Groups/relacion', 'GroupsController@relacion')->name('Groups.relacion');
    Route::post('Groups/setApps', 'GroupsController@setApps')->name('Groups.setApps');

    Route::resource('Groups', 'GroupsController');
// ------------------------------------------------------------------


// ------------------------------------------------------------------
// ------------------------------------------------------------------
//  Description: Rutas para el modulo Core Bancario
//  Created by modulo:simple helper
//  Created at 2019-05-15 16:52:18
// ------------------------------------------------------------------
    Route::prefix('core')->group(function () {
        Route::get('home', 'coreBankingController@home')->name('core.view.home');
        Route::get('campana-correo', 'coreBankingController@campanaCorreo')->name('core.campana_correo');
        Route::post('campana-correo/enviar', 'coreBankingController@enviarCampanaCorreo')->name('core.campana_correo.enviar');
        Route::get('detail/{id?}', 'coreBankingController@view_detail')->name('core.view.detail');
        Route::get('portfolio/{id?}', 'coreBankingController@view_portfolio')->name('core.view.portfolio');
        Route::get('carteras/{id?}', 'coreBankingController@view_carteras')->name('core.view.carteras');
        Route::get('r', 'coreBankingController@records')->name('core.records');
    });

    Route::resource('core', 'coreBankingController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Saldos De Clientes
//  Created by modulo:simple helper
//  Created at 2019-05-15 19:48:28
// ------------------------------------------------------------------
    Route::prefix('saldos')->group(function () {
        Route::get('movimientos', 'SaldoClientesController@movimientos')->name('saldos.view.movimientos');
        Route::get('mov/xls', 'SaldoClientesController@movimientos_xls')->name('saldos.rep.movimientos.xls');
        Route::get('mov/pdf', 'SaldoClientesController@movimientos_pdf')->name('saldos.rep.movimientos.pdf');
        Route::get('mov/rcv/{cuenta?}', 'SaldoClientesController@movimientos_core_view')->name('saldos.trx.core.view');
        Route::get('mov/rc/{cuenta?}', 'SaldoClientesController@movimientos_core')->name('saldos.trx.core');
        Route::get('mov/re/{cuenta?}', 'SaldoClientesController@movimientos_ebanking')->name('saldos.trx.ebanking');
        Route::get('home', 'SaldoClientesController@home')->name('saldos.view.home');
        Route::get('r', 'SaldoClientesController@records')->name('saldos.records');
    });
    Route::resource('saldos', 'SaldoClientesController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Custodia Por Bancos
//  Created by modulo:simple helper
//  Created at 2019-05-15 20:02:47
// ------------------------------------------------------------------
    Route::prefix('custodiaBanco')->group(function () {
        Route::get('home', 'CustodiaBancosController@home')->name('custodiaBanco.home');
        Route::get('detalle/{codigo?}', 'CustodiaBancosController@detalle')->name('custodiaBanco.detalle');
        Route::get('detalle/{codigo?}/r', 'CustodiaBancosController@detalle_decords')->name('custodiaBanco.detalle_decords');
        Route::get('r', 'CustodiaBancosController@records')->name('custodiaBanco.records');
    });
    Route::resource('custodiaBanco', 'CustodiaBancosController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Custodia Por Clientes
//  Created by modulo:simple helper
//  Created at 2019-05-15 20:04:18
// ------------------------------------------------------------------
    Route::prefix('custodiaClientes')->group(function () {
        Route::get('home', 'CustodiaClientesController@home')->name('custodiaClientes.home');
        Route::get('detalle/{codigo?}', 'CustodiaClientesController@detalle')->name('custodiaClientes.detalle');
        Route::get('r', 'CustodiaClientesController@records')->name('custodiaClientes.records');
    });
    Route::resource('custodiaClientes', 'CustodiaClientesController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Operaciones Por Cuenta Propia
//  Created by modulo:simple helper
//  Created at 2019-05-15 20:07:30
// ------------------------------------------------------------------
    Route::resource('operaciones', 'OperacionesController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Valores - Operaciones
//  Created by modulo:simple helper
//  Created at 2019-05-15 20:08:59
// ------------------------------------------------------------------
    Route::prefix('valoresoperaciones')->group(function () {

        route::get('/pdf1/{id}', 'ValoresController@pdf_1')->name('valoresoperaciones.pdf_1');
        route::get('/pdf2/{id}', 'ValoresController@pdf_2')->name('valoresoperaciones.pdf_2');

        route::get('get_valores', 'ValoresController@get_valores')->name('valoresoperaciones.get_valores');
        route::get('get_clientes', 'ValoresController@get_clientes')->name('valoresoperaciones.get_clientes');
        route::get('get_custodios', 'ValoresController@get_custodios')->name('valoresoperaciones.get_custodios');
        route::post('calculoIntereses', 'ValoresController@calculoIntereses')->name('valoresoperaciones.calculoIntereses');
        route::post('calculoIntereses_acciones', 'ValoresController@calculoIntereses_acciones')->name('valoresoperaciones.calculoIntereses_acciones');
        Route::get('r', 'ValoresController@get_records')->name('valoresoperaciones.records');
        Route::get('form_operaciones', 'ValoresController@form_operaciones')->name('valoresoperaciones.form_operaciones');
        Route::get('form_acciones', 'ValoresController@form_acciones')->name('valoresoperaciones.form_acciones');
        Route::post('get_tipo_transaccion', 'ValoresController@get_tipo_transaccion')->name('valoresoperaciones.get_tipo_transaccion');

        Route::get('informe_view', 'ValoresController@informe_view')->name('valoresoperaciones.informe_view');
        Route::get('informe', 'ValoresController@informe_make')->name('valoresoperaciones.informe_make');

    });
    Route::resource('valoresoperaciones', 'ValoresController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Transferencias
//  Created by modulo:simple helper
//  Created at 2019-05-15 21:01:46\
// ------------------------------------------------------------------
    Route::prefix('transferencias')->group(function () {

        route::get('{id}/status', 'TransferenciasController@status_view')->name('transferencias.status_view');
        route::post('status', 'TransferenciasController@status_save')->name('transferencias.status_save');
        route::post('status2', 'TransferenciasController@status_save2')->name('transferencias.status_save2');

        route::get('{id}/corresponsal', 'TransferenciasController@corresponsal_view')->name('transferencias.corresponsal_view');
        route::post('corresponsal', 'TransferenciasController@corresponsal_save')->name('transferencias.corresponsal_save');
        route::post('corresponsal2', 'TransferenciasController@corresponsal_save2')->name('transferencias.corresponsal_save2');


        route::get('{id}/autorizar', 'TransferenciasController@autorizar_view')->name('transferencias.autorizar_view');
        route::get('{id}/revisar', 'TransferenciasController@revisar_view')->name('transferencias.revisar_view');
        route::get('{id}/rechazar', 'TransferenciasController@rechazar_view')->name('transferencias.rechazar_view');
        route::get('{id}/compliance', 'TransferenciasController@compliance_view')->name('transferencias.compliance_view');
        route::get('{id}/proceso', 'TransferenciasController@compliance_view')->name('transferencias.compliance_view');

        route::get('{id}/modificar', 'TransferenciasController@modificar_view')->name('transferencias.modificar_view');
        route::get('{id}/eliminar', 'TransferenciasController@eliminar_view')->name('transferencias.eliminar_view');
        route::get('{id}/soportes', 'TransferenciasController@soportes_view')->name('transferencias.soportes_view');
        route::get('{id}/ver', 'TransferenciasController@ver_view')->name('transferencias.ver_view');
        route::get('{id}/download', 'TransferenciasController@download')->name('transferencias.download');

        route::get('{id}/historico', 'TransferenciasController@historico')->name('transferencias.historico.view');
        route::get('{id}/historico_corresponsal', 'TransferenciasController@historicoCorresponsal')->name('transferencias.historico.corresponsal');


        route::get('{id}/upload', 'TransferenciasController@upload_view')->name('transferencias.upload_view');
        route::post('upload', 'TransferenciasController@upload')->name('transferencias.upload');
        route::get('{id}/upload_soporte_adicional', 'TransferenciasController@upload_soporte_adicional_view')->name('transferencias.upload_soporte_adicional_view');
        route::post('upload_soporte_adicional', 'TransferenciasController@upload_soporte_adicional')->name('transferencias.upload_soporte_adicional');
        route::get('{id}/upload_debida_diligencia', 'TransferenciasController@upload_debida_diligencia_view')->name('transferencias.upload_debida_diligencia_view');
        route::post('upload_debida_diligencia', 'TransferenciasController@upload_debida_diligencia')->name('transferencias.upload_debida_diligencia');
        route::get('m365/{id}/archivos/{documentType}', 'TransferenciasController@m365_archivos_subidos')->name('transferencias.m365_archivos_subidos');
        route::get('m365/{id}/download', 'TransferenciasController@download_m365')->name('transferencias.download_m365');

        route::post('autorizar', 'TransferenciasController@autorizar_save')->name('transferencias.autorizar_save');
        route::post('revisar', 'TransferenciasController@revisar_save')->name('transferencias.revisar_save');
        route::post('rechazar', 'TransferenciasController@rechazar_save')->name('transferencias.rechazar_save');
        route::post('modificar', 'TransferenciasController@modificar_save')->name('transferencias.modificar_save');
        route::post('eliminar', 'transferenciascontroller@eliminar_save')->name('transferencias.eliminar_save');


        Route::get('pdf/{id}', 'TransferenciasController@pdf_id')->name('transferencias.pdf_id');
        Route::get('pdfall', 'TransferenciasController@pdf_all')->name('transferencias.pdf_all');
        Route::get('xls', 'TransferenciasController@xls')->name('transferencias.xls');
        Route::get('r', 'TransferenciasController@records')->name('transferencias.records');
        Route::post('qedit', 'TransferenciasController@qedit')->name('transferencias.qedit');
        route::get('{id}/vertxt', 'TransferenciasController@ver_txt')->name('transferencias.ver_txt');
        route::get('wire_view/{id}', 'TransferenciasController@wire_view')->name('transferencias.wire_request_view');
        route::get('{id?}/wire_request', 'TransferenciasController@wire_request')->name('transferencias.wire_request');

        route::get('totalization', 'TransferenciasController@totalizationStatusSelector')->name('transferencias.reporte');
        route::get('totalization/report/{tipoDoc?}/{status?}/{fdesde?}/{fhasta?}', 'TransferenciasController@totalization_report')->name('transferencias.totalization');


        route::get('rephist', 'TransferenciasController@reporte_historico_view')->name('transferencias.reporte_historico_view');
        route::get('rephistmk', 'TransferenciasController@reporte_historico')->name('transferencias.reporte_historico');

    });
    Route::resource('transferencias', 'TransferenciasController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Reportes Y Consultas
//  Created by modulo:simple helper
//  Created at 2019-05-15 21:02:32
// ------------------------------------------------------------------
    Route::resource('reportes', 'ReportesController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Clientes
//  Created by modulo:simple helper
//  Created at 2019-05-16 15:27:22
// ------------------------------------------------------------------
    Route::prefix('clientes')->group(function () {
        Route::get('list', 'ClientesController@view_list')->name('clientes.view.list');
        Route::get('detail/{id?}', 'ClientesController@view_detail')->name('clientes.view.detail');
        Route::get('portfolio/{id?}', 'ClientesController@view_portfolio')->name('clientes.view.portfolio');
        Route::get('view_carteras/{id?}', 'ClientesController@view_carteras')->name('clientes.view.view_carteras');
        Route::get('r', 'ClientesController@records')->name('clientes.records');

        Route::get('comments/{cpersona?}', 'ClientesController@view_comments')->name('clientes.view.comments');
        Route::post('comments/{cpersona?}', 'ClientesController@save_comments')->name('clientes.save.comments');

        Route::delete('comments/{cpersona?}', 'ClientesController@delete_comments')->name('clientes.delete.comments');


    });
    Route::middleware('auth')->resource('clientes', 'ClientesController');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Instrumentos De Inversión
//  Created by modulo:simple helper
//  Created at 2019-05-19 22:43:16
// ------------------------------------------------------------------
    Route::prefix('val_tipos_valor')->group(function () {

        Route::get('/getAjaxForm/{Cbo_TipoGenerico}', 'Val_tipos_valorController@getAjaxForm')->name('val_tipos_valor.getAjaxForm');
        Route::post('/getAjaxTipos/{Cbo_TipoGenerico}', 'Val_tipos_valorController@getAjaxTipos')->name('val_tipos_valor.getAjaxTipos');
        Route::get('/getPreciosView', 'Val_tipos_valorController@getPreciosView')->name('val_tipos_valor.getPreciosView');
        Route::post('/getPrecios', 'Val_tipos_valorController@getPrecios')->name('val_tipos_valor.getPrecios');
        Route::get('/pdf/{id}', 'Val_tipos_valorController@pdf_id')->name('val_tipos_valor.pdf_id');
        Route::get('/pdfall', 'Val_tipos_valorController@pdf_all')->name('val_tipos_valor.pdf_all');
        Route::get('/xls', 'Val_tipos_valorController@xls')->name('val_tipos_valor.xls');
        Route::get('/r', 'Val_tipos_valorController@records')->name('val_tipos_valor.records');
        Route::get('/re/{codigo}', 'Val_tipos_valorController@records_eventos')->name('val_tipos_valor.records_eventos');
        Route::post('/qedit', 'Val_tipos_valorController@qedit')->name('val_tipos_valor.qedit');
        Route::post('/amortizacion', 'Val_tipos_valorController@PLGeneraAmortizacion')->name('val_tipos_valor.amortizacion');
        Route::post('/update/{id?}', 'Val_tipos_valorController@update_single')->name('val_tipos_valor.update_single');

        Route::post('/buscar_emisor', 'Val_tipos_valorController@buscar_emisor')->name('val_tipos_valor.buscar_emisor');


    });
    Route::resource('val_tipos_valor', 'Val_tipos_valorController');

    Route::get('/blpapiv/', 'Val_tipos_valorController@getInfoView')->name('val_tipos_valor.blpapi.view');
    Route::get('/blpapi/{isin?}', 'Val_tipos_valorController@getInfo')->name('val_tipos_valor.blpapi.get');
// ------------------------------------------------------------------


    // ------------------------------------------------------------------
//  Description: Rutas para el modulo Posiciones USDT
//  Created by modulo:simple helper
//  Created at 2019-05-19 22:43:16
// ------------------------------------------------------------------
    Route::prefix('posicionesUsdt')->group(function () {

        Route::get('/', 'PosicionesUsdtController@index')->name('posicionesUsdt.index');
        Route::get('records', 'PosicionesUsdtController@records')->name('posicionesUsdt.records');

        Route::get('create', 'PosicionesUsdtController@create')->name('posicionesUsdt.create');
        Route::post('store', 'PosicionesUsdtController@store')->name('posicionesUsdt.store');

        Route::get('editar/{id?}', 'PosicionesUsdtController@editar')->name('posicionesUsdt.editar');
        Route::post('edit_save', 'PosicionesUsdtController@edit_save')->name('posicionesUsdt.edit_save');

        Route::get('statement_view', 'PosicionesUsdtController@estado_view')->name('posicionesUsdt.estado_view');
        Route::get('statement/{cliente?}/{desde?}/{hasta?}/{tipo?}/{moneda?}/{repo?}', 'PosicionesUsdtController@estado_save')->name('posicionesUsdt.estado_save');

        Route::get('exchange_view', 'PosicionesUsdtController@estado_echange_view')->name('posicionesUsdt.exchange_view');
        Route::get('exchange/{id?}/{repo?}', 'PosicionesUsdtController@estado_echange')->name('posicionesUsdt.exchange');

        Route::get('pdf/{id?}', 'PosicionesUsdtController@pdf')->name('posicionesUsdt.pdf');

        Route::get('auditoria/{id?}', 'PosicionesUsdtController@audit')->name('posicionesUsdt.audit');

        Route::get('certificado_view', 'PosicionesUsdtController@certificado_view')->name('posicionesUsdt.certificado_view');
        Route::get('certificado/{id?}/{desde?}/{hasta?}/{moneda?}/{repo?}', 'PosicionesUsdtController@certificado')->name('posicionesUsdt.certificado');


//  Borrar estas rutas
//        Route::get('certificado/{id?}/', 'PosicionesUsdtController@certificado')->name('portal-pagos.index');
//        Route::get('certificado', 'PosicionesUsdtController@certificado')->name('mcbs.index');


    });
    Route::resource('posicionesUsdt', 'PosicionesUsdtController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Bancos Custodios
//  Created by modulo:simple helper
//  Created at 2019-05-21 22:56:07
// ------------------------------------------------------------------
    Route::prefix('custodios')->group(function () {

        Route::get('pdf/{id}', 'tbl_cus_cuentasController@pdf_id')->name('custodios.pdf_id');
        Route::get('pdfall', 'tbl_cus_cuentasController@pdf_all')->name('custodios.pdf_all');
        Route::get('xls', 'tbl_cus_cuentasController@xls')->name('custodios.xls');
        Route::get('r', 'tbl_cus_cuentasController@records')->name('custodios.records');
        Route::post('qedit', 'tbl_cus_cuentasController@qedit')->name('custodios.qedit');
    });
    Route::resource('custodios', 'tbl_cus_cuentasController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Acceso De Clientes
//  Created by modulo:simple helper
//  Created at 2019-05-22 16:33:12
// ------------------------------------------------------------------
    Route::prefix('clientesacceso')->group(function () {
        Route::get('pdf/{id}', 'clientesaccesoController@pdf_id')->name('clientesacceso.pdf_id');
        Route::get('pdfall', 'clientesaccesoController@pdf_all')->name('clientesacceso.pdf_all');
        Route::get('xls', 'clientesaccesoController@xls')->name('clientesacceso.xls');
        Route::get('r', 'clientesaccesoController@records')->name('clientesacceso.records');
        Route::get('r2', 'clientesaccesoController@records_2')->name('clientesacceso.records_2');
        Route::post('qedit', 'clientesaccesoController@qedit')->name('clientesacceso.qedit');

        Route::post('gcliente', 'clientesaccesoController@get_cliente')->name('clientesacceso.get_cliente');
        Route::post('sinfo', 'clientesaccesoController@enviarInformacion')->name('clientesacceso.enviarInformacion');


    });
    Route::resource('clientesacceso', 'clientesaccesoController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Acceso De Clientes
//  Created by modulo:simple helper
//  Created at 2019-05-22 16:59:46
// ------------------------------------------------------------------
    Route::prefix('clientesacceso')->group(function () {
        Route::get('pdf/{id}', 'clientesaccesoController@pdf_id')->name('clientesacceso.pdf_id');
        Route::get('pdfall', 'clientesaccesoController@pdf_all')->name('clientesacceso.pdf_all');
        Route::get('xls', 'clientesaccesoController@xls')->name('clientesacceso.xls');
        Route::get('r', 'clientesaccesoController@records')->name('clientesacceso.records');
        Route::post('qedit', 'clientesaccesoController@qedit')->name('clientesacceso.qedit');
    });
    Route::resource('clientesacceso', 'clientesaccesoController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Divisas
//  Created by modulo:simple helper
//  Created at 2019-05-23 12:20:25
// ------------------------------------------------------------------
    Route::prefix('divisas')->group(function () {
        Route::get('pdf/{id}', 'divisasController@pdf_id')->name('divisas.pdf_id');
        Route::get('pdfall', 'divisasController@pdf_all')->name('divisas.pdf_all');
        Route::get('xls', 'divisasController@xls')->name('divisas.xls');
        Route::get('r', 'divisasController@records')->name('divisas.records');
        Route::post('qedit', 'divisasController@qedit')->name('divisas.qedit');
    });
    Route::resource('divisas', 'divisasController');
// ------------------------------------------------------------------


    Route::prefix('ustrx')->group(function () {
        Route::get('/', 'UserTransfersStatusController@index')->name('ustrx.index');
        Route::post('/', 'UserTransfersStatusController@set')->name('ustrx.set');
    });

    /**
     * Administreador de los movimmientos
     */
    Route::prefix('mov')->group(function () {

        Route::get('/', ['uses' => 'MovimientosController@index'])->name('movimientos.index');
        Route::get('form', ['uses' => 'MovimientosController@form'])->name('movimientos.form');
        Route::get('records', ['uses' => 'MovimientosController@get_records'])->name('movimientos.records');
        Route::get('pdf', ['uses' => 'MovimientosController@pdf'])->name('movimientos.pdf');
        Route::get('xls', ['uses' => 'MovimientosController@xls'])->name('movimientos.xls');
        Route::get('records', ['uses' => 'MovimientosController@records'])->name('movimientos.records');

    });


    /**
     *  Administreador de las coordenadas bancarias
     */
    Route::prefix('coordenadas')->group(function () {
        Route::get('/', ['uses' => 'CoordenadasController@index'])->name('coordenadas.index');
        Route::get('home', ['uses' => 'CoordenadasController@home'])->name('coordenadas.home');
        Route::get('records', ['uses' => 'CoordenadasController@records'])->name('coordenadas.records');
    });
    Route::resource('coordenadas', 'CoordenadasController');

    /**
     *  Administreador de las coordenadas bancarias
     */
    Route::prefix('coordcli')->group(function () {
        Route::get('/', ['uses' => 'CoordenadasClientesController@index'])->name('coordcli.index');
        Route::get('home', ['uses' => 'CoordenadasClientesController@home'])->name('coordcli.home');
        Route::get('records', ['uses' => 'CoordenadasClientesController@records'])->name('coordcli.records');
        Route::get('relacion', 'CoordenadasClientesController@relacion')->name('coordcli.relacion');
        Route::post('relacion', 'CoordenadasClientesController@setRelacion')->name('coordcli.setRelacion');
        Route::get('pdf', 'CoordenadasClientesController@pdf')->name('coordcli.pdf');
    });

    Route::resource('coordcli', 'CoordenadasClientesController');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Core Bancario
//  Created by modulo:simple helper
//  Created at 2019-05-15 16:52:18
// ------------------------------------------------------------------
    Route::prefix('carteras')->group(function () {
        Route::get('list', 'CarterasController@view_list')->name('carteras.view.list');
        Route::get('r', 'CarterasController@records')->name('carteras.records');
    });
    Route::resource('carteras', 'CarterasController');


    Route::get('r', function () {

        $query = 'SELECT TOP 1000 * FROM cmu_sol_transf';

        $data = \Illuminate\Support\Facades\DB::connection('sqlserver')->select($query);

        return $data;


        $personas = \App\Models\tbl_itt_personas::select('per_sid_pais')->get();
        $tmp = [];
        foreach ($personas as $persona) {
            $tmp[] = $persona->per_sid_pais;
        }

        $personas = \App\Models\Persona::
        where('cpersona', '!=', '2')
            ->where('fhasta', \App\Extentions\Utils::FNCFHASTA())
//            ->whereNotIn('identificacion', $tmp)
            ->whereIn('identificacion', $tmp)
            ->get();


        return $personas;

    });


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Tipo De Valores
//  Created by modulo:simple helper
//  Created at 2019-08-08 11:40:11
// ------------------------------------------------------------------
    Route::prefix('valtiposvalor')->group(function () {
        Route::get('pdf/{id}', 'valtiposvalorController@pdf_id')->name('valtiposvalor.pdf_id');
        Route::get('pdfall', 'valtiposvalorController@pdf_all')->name('valtiposvalor.pdf_all');
        Route::get('xls', 'valtiposvalorController@xls')->name('valtiposvalor.xls');
        Route::get('r', 'valtiposvalorController@records')->name('valtiposvalor.records');
        Route::post('qedit', 'valtiposvalorController@qedit')->name('valtiposvalor.qedit');
    });
    Route::resource('valtiposvalor', 'valtiposvalorController');
// ------------------------------------------------------------------


    /**
     *  Administreador de las coordenadas bancarias
     */
    Route::prefix('cumplimiento')->group(function () {
        Route::get('records', ['uses' => 'CumplimientoController@records'])->name('cumplimiento.records');
        Route::get('reporte', ['uses' => 'CumplimientoController@reporte'])->name('cumplimiento.reporte');
        Route::get('pdf/{id}', ['uses' => 'CumplimientoController@reportePdf'])->name('cumplimiento.reportePdf');
        Route::get('sancionados', ['uses' => 'CumplimientoController@sancionados'])->name('cumplimiento.sancionados');
        Route::get('lista', ['uses' => 'CumplimientoController@lista'])->name('cumplimiento.lista');
        Route::get('busqueda/{id}', ['uses' => 'CumplimientoController@busqueda'])->name('cumplimiento.busqueda');
    });
    Route::resource('cumplimiento', 'CumplimientoController');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Admin Personas
//  Created by modulo:simple helper
//  Created at 2020-06-16 15:16:50
// ------------------------------------------------------------------
    Route::prefix('perpersonas')->group(function () {
        Route::get('pdf/{id}', 'perpersonasController@pdf_id')->name('perpersonas.pdf_id');
        Route::get('pdfall', 'perpersonasController@pdf_all')->name('perpersonas.pdf_all');
        Route::get('xls', 'perpersonasController@xls')->name('perpersonas.xls');
        Route::get('r', 'perpersonasController@records')->name('perpersonas.records');
        Route::post('qedit', 'perpersonasController@qedit')->name('perpersonas.qedit');
        Route::post('perpersonas/consulta_bancamiga', 'perpersonasController@consultaBancamiga')->name('perpersonas.consultabancamiga');
        Route::post('perpersonas/ActualizarCore', 'perpersonasController@updateCore')->name('perpersonas.updateCore');
        Route::get('perpersonas/Actualizar', 'perpersonasController@actualizarBa')->name('perpersonas.actualizarBa');

    });
    Route::resource('perpersonas', 'perpersonasController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Auditorias
//  Created by modulo:simple helper
//  Created at 2020-07-21 10:43:54
// ------------------------------------------------------------------
    Route::prefix('audlogs')->group(function () {
        Route::get('pdf/{id}', 'audlogsController@pdf_id')->name('audlogs.pdf_id');
        Route::get('pdfall', 'audlogsController@pdf_all')->name('audlogs.pdf_all');
        Route::get('xls', 'audlogsController@xls')->name('audlogs.xls');
        Route::get('r', 'audlogsController@records')->name('audlogs.records');
        Route::post('qedit', 'audlogsController@qedit')->name('audlogs.qedit');
    });
    Route::resource('audlogs', 'audlogsController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Auditorias
//  Created by modulo:simple helper
//  Created at 2020-07-21 10:43:54
// ------------------------------------------------------------------
    Route::prefix('documentos')->group(function () {
        Route::get('pdf/{id}', 'documentosController@pdf_id')->name('documentos.pdf_id');
        Route::get('pdfall', 'documentosController@pdf_all')->name('documentos.pdf_all');
        Route::get('xls', 'documentosController@xls')->name('documentos.xls');
        Route::get('r', 'documentosController@records')->name('documentos.records');
        Route::post('qedit', 'documentosController@qedit')->name('documentos.qedit');
    });
    Route::resource('documentos', 'documentosController');
// ------------------------------------------------------------------

// ------------------------------------------------------------------
//  Description: Rutas para el modulo Compass TDC
//  Created by modulo:simple helper
//  Created at 2020-12-02 12:47:40
// ------------------------------------------------------------------
    Route::prefix('soltdc')->group(function () {
        Route::get('/', 'SolTdcController@index')->name('soltdc.index');
        Route::get('pdf/{id}', 'SolTdcController@pdf_id')->name('soltdc.pdf_id');
        Route::get('pdfall', 'SolTdcController@pdf_all')->name('soltdc.pdf_all');
        Route::get('xls', 'SolTdcController@xls')->name('soltdc.xls');
        Route::get('r', 'SolTdcController@records')->name('soltdc.records');

        Route::get('editar/{id?}', 'SolTdcController@edit')->name('soltdc.editar');
        Route::post('edit_save', 'SolTdcController@edit_save')->name('soltdc.edit_save');

        Route::get('eliminar/{id?}', 'SolTdcController@eliminar_view')->name('soltdc.eliminar');
        Route::post('eliminar_save', 'SolTdcController@eliminar')->name('soltdc.eliminar_save');

        Route::get('token', 'SolTdcController@token')->name('soltdc.token');
        Route::get('pre_registro_view', 'SolTdcController@pre_registro_view')->name('soltdc.pre_registro_view');
        Route::post('pre', 'SolTdcController@pre_registro')->name('soltdc.pre_registro');
        Route::get('enviar_solicitud_view/{id?}', 'SolTdcController@enviar_solicitud_view')->name('soltdc.enviar_solicitud_view');
        Route::post('enviar_solicitud', 'SolTdcController@enviar_solicitud')->name('soltdc.enviar_solicitud');
        Route::get('estado_cuenta_view', 'SolTdcController@estado_cuenta_view')->name('soltdc.estado_cuenta_view');
        Route::get('estado_cuenta/{fecha?}/{id?}', 'SolTdcController@estado_cuenta')->name('soltdc.estado_cuenta');
        Route::get('movimientos_cuenta_view', 'SolTdcController@movimientos_cuenta_view')->name('soltdc.movimientos_cuenta_view');
        Route::get('movimientos_cuenta/{fecha?}/{id?}', 'SolTdcController@movimientos_cuenta')->name('soltdc.movimientos_cuenta');

        Route::get('plastic', 'SolTdcController@plastico')->name('soltdc.plastic');
        Route::get('activar_view', 'SolTdcController@activar_view')->name('soltdc.activar_view');
        Route::post('activar', 'SolTdcController@activar')->name('soltdc.activar');

        Route::post('searchNamesEbanking', 'SolTdcController@searchNamesEbanking')->name('soltdc.searchNameEbanking');
        Route::get('searchInfoEbanking/{codId?}', 'SolTdcController@searchInfoEbanking')->name('soltdc.searchInfoEbanking');
        Route::get('buscarUsuarioTarjeta/{id?}', 'SolTdcController@buscarUsuarioTarjeta')->name('soltdc.buscarUsuarioTarjeta');

        Route::get('traslado_view', 'SolTdcController@traslado_view')->name('soltdc.traslado_view');
        Route::post('traslado', 'SolTdcController@traslado')->name('soltdc.traslado');

        Route::get('bloqueo_view', 'SolTdcController@bloqueo_view')->name('soltdc.bloqueo_view');
        Route::post('bloqueo', 'SolTdcController@bloqueo')->name('soltdc.bloqueo');

        Route::get('gestion_view', 'SolTdcController@gestion_view')->name('soltdc.gestion_view');
        Route::post('gestion', 'SolTdcController@gestion')->name('soltdc.gestion');

        Route::get('historico/{id?}', 'SolTdcController@historico')->name('soltdc.historico.view');
        Route::get('ver_solicitud/{id?}', 'SolTdcController@ver_solicitud')->name('soltdc.ver_solicitud');

        Route::get('cambio_status/{id?}', 'SolTdcController@cambio_status_view')->name('soltdc.cambio_status.view');
        Route::post('cambio_status', 'SolTdcController@cambio_status')->name('soltdc.cambio_status');


        Route::get('cambio_de_pin_view/', 'SolTdcController@cambio_pin_view')->name('soltdc.cambio_pin_view');
        Route::post('cambio_de_pin/', 'SolTdcController@cambio_pin')->name('soltdc.cambio_pin');

        Route::get('verificar/{id?}', 'SolTdcController@verificar')->name('soltdc.verificar');

        //TESORERIA DE TDC
        Route::get('/tesoreria', 'SolTdcController@comision_view')->name('soltdc.tesoreria.index');
        Route::get('/tesoreria/records', 'SolTdcController@comision_record')->name('soltdc.tesoreria.records');

        Route::get('/tesoreria/new_comision', 'SolTdcController@new_comision')->name('soltdc.tesoreria.new_comision');
        Route::get('/tesoreria/editar/{id?}', 'SolTdcController@editar_comision')->name('soltdc.tesoreria.editar');

        Route::post('comision', 'SolTdcController@comision')->name('soltdc.comision');
        Route::post('comision_select', 'SolTdcController@comision_select')->name('soltdc.comision_select');

    });


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Autorización De Transferencias INTERNAS
//  Created by modulo:simple helper
//  Created at 2021-05-11 15:54:10
// ------------------------------------------------------------------
    Route::prefix('Autorizacion')->group(function () {
        Route::get('pdf/{id}', 'AutorizacionController@pdf_id')->name('Autorizacion.pdf_id');
        Route::get('pdfall', 'AutorizacionController@pdf_all')->name('Autorizacion.pdf_all');
        Route::get('xls', 'AutorizacionController@xls')->name('Autorizacion.xls');
        Route::get('r', 'AutorizacionController@records')->name('Autorizacion.records');
        Route::post('qedit', 'AutorizacionController@qedit')->name('Autorizacion.qedit');


        route::get('{id}/status', 'AutorizacionController@status_view')->name('Autorizacion.status_view');
        route::post('status', 'AutorizacionController@status_save')->name('Autorizacion.status_save');
        route::post('status2', 'AutorizacionController@status_save2')->name('Autorizacion.status_save2');

        route::get('{id}/decline', 'AutorizacionController@decline_view')->name('Autorizacion.rechazo_view');
        route::post('decline', 'AutorizacionController@decline_save')->name('Autorizacion.decline_save');
        route::post('decline2', 'AutorizacionController@decline_save2')->name('Autorizacion.decline_save2');

        route::get('{id}/ver', 'AutorizacionController@ver_view')->name('Autorizacion.ver_view');

    });
    Route::resource('Autorizacion', 'AutorizacionController');

// ------------------------------------------------------------------
// ------------------------------------------------------------------
//  Description: Rutas para el modulo Autorización De Transferencias EXTERNAS
//  Created by modulo:simple helper
//  Created at 2021-05-11 15:54:10
// ------------------------------------------------------------------
    Route::prefix('AutorizacionExterna')->group(function () {
        Route::get('/', 'AutorizacionExternaController@index')->name('AutorizacionExterna.index');
        Route::get('pdf/{id}', 'AutorizacionExternaController@pdf_id')->name('AutorizacionExterna.pdf_id');
        Route::get('pdfall', 'AutorizacionExternaController@pdf_all')->name('AutorizacionExterna.pdf_all');
        Route::get('xls', 'AutorizacionExternaController@xls')->name('AutorizacionExterna.xls');
        Route::get('r', 'AutorizacionExternaController@records')->name('AutorizacionExterna.records');
        Route::post('qedit', 'AutorizacionExternaController@qedit')->name('AutorizacionExterna.qedit');

        route::get('{id}/status', 'AutorizacionExternaController@status_view')->name('AutorizacionExterna.status_view');
        route::post('status', 'AutorizacionExternaController@status_save')->name('AutorizacionExterna.status_save');
        route::post('status2', 'AutorizacionExternaController@status_save2')->name('AutorizacionExterna.status_save2');

        route::get('{id}/decline', 'AutorizacionExternaController@decline_view')->name('AutorizacionExterna.rechazo_view');
        route::post('decline', 'AutorizacionExternaController@decline_save')->name('AutorizacionExterna.decline_save');
        route::post('decline2', 'AutorizacionExternaController@decline_save2')->name('AutorizacionExterna.decline_save2');

        route::get('{id}/ver', 'AutorizacionExternaController@ver_view')->name('AutorizacionExterna.ver_view');

        route::get('totalization', 'AutorizacionExternaController@totalization')->name('AutorizacionExterna.reporte');
        route::get('totalization/report/{tipoDoc?}/{fdesde?}/{fhasta?}', 'AutorizacionExternaController@totalization_report')->name('AutorizacionExterna.totalization');
    });
    Route::resource('AutorizacionExterna', 'AutorizacionExternaController');


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Transferencias lisas para enviar
//  Created by modulo:simple helper
//  Created at 2021-05-11 15:54:10
// ------------------------------------------------------------------
    Route::prefix('Trasnfer_lista')->group(function () {

        Route::get('/', 'Trasnfer_listaController@index')->name('Trasnfer_lista.index');
        Route::get('r', 'Trasnfer_listaController@records')->name('Trasnfer_lista.records');

        route::get('{id}/status', 'Trasnfer_listaController@status_view')->name('Trasnfer_lista.status_view');
        route::post('status', 'Trasnfer_listaController@status_save')->name('Trasnfer_lista.status_save');
        route::post('status2', 'Trasnfer_listaController@status_save2')->name('Trasnfer_lista.status_save2');


    });
    Route::resource('Trasnfer_lista', 'Trasnfer_listaController');


    // ------------------------------------------------------------------
//  Description: Rutas para el modulo Transferencias Incoming
// ------------------------------------------------------------------
    Route::prefix('Incoming')->group(function () {

        Route::get('/', 'IncomingController@index')->name('incoming.index');
        Route::get('records', 'IncomingController@records')->name('incoming.records');
        Route::get('create_view', 'IncomingController@create_view')->name('incoming.create_view');
        Route::post('create', 'IncomingController@create')->name('incoming.create');

        Route::get('status_view/{id?}', 'IncomingController@status_view')->name('incoming.status_view');
        Route::post('status', 'IncomingController@status')->name('incoming.status');

        Route::get('edit_view/{id?}', 'IncomingController@edit_view')->name('incoming.edit_view');
        Route::post('edit', 'IncomingController@edit')->name('incoming.edit');

        Route::get('soporte_view/{id?}', 'IncomingController@soporte_view')->name('incoming.soporte_view');
        Route::post('soporte', 'IncomingController@soporte')->name('incoming.soporte');
        Route::get('{id}/upload_soporte_adicional', 'IncomingController@upload_soporte_adicional_view')->name('incoming.upload_soporte_adicional_view');
        Route::post('upload_soporte_adicional', 'IncomingController@upload_soporte_adicional')->name('incoming.upload_soporte_adicional');
        Route::get('{id}/upload_debida_diligencia', 'IncomingController@upload_debida_diligencia_view')->name('incoming.upload_debida_diligencia_view');
        Route::post('upload_debida_diligencia', 'IncomingController@upload_debida_diligencia')->name('incoming.upload_debida_diligencia');
        Route::get('m365/{id}/archivos/{documentType}', 'IncomingController@m365_archivos_subidos')->name('incoming.m365_archivos_subidos');
        Route::get('{id}/download}', 'IncomingController@download')->name('incoming.download');
        Route::get('m365/{id}/download', 'IncomingController@download_m365')->name('incoming.download_m365');

        Route::get('/soporte/base64', 'IncomingController@getSoporteBase64')->name('incoming.soporte_base64');

        Route::get('repo_view', 'IncomingController@repo_view')->name('incoming.repo_view');
        Route::get('reporte/{tipoDoc?}/{status?}/{moneda?}/{fdesde?}/{fhasta?}', 'IncomingController@reporte')->name('incoming.reporte');

        Route::get('repo_conso_view', 'IncomingController@repo_conso_view')->name('incoming.repo_conso_view');
        Route::get('repo_conso/{tipoDoc?}/{banco?}/{moneda?}/{status?}/{fdesde?}/{fhasta?}', 'IncomingController@repo_conso')->name('incoming.repo_conso');

        Route::get('swift', 'IncomingController@searchSwift')->name('search.swift');
        Route::get('bbc/{cmoneda?}', 'IncomingController@getBancosBeneficiariosByCmoneda')->name('incoming.bancos_beneficiarios_cmoneda');

        Route::get('historico/{id?}', 'IncomingController@historico')->name('incoming.historico');

        route::get('usersEbanking/information/{codId?}', 'IncomingController@searchInfoEbanking')->name('incoming.searchInfoEbanking');

        route::get('Pdf/{id?}', 'IncomingController@ver')->name('incoming.ver');

        route::post('enviar', 'IncomingController@autorizar_incoming')->name('incoming.enviar');
        route::get('enviar/{id?}', 'IncomingController@enviar_view')->name('incoming.enviar_view');

    });

    Route::prefix('Transf/Corresponsal')->group(function () {

        Route::get('/', 'TransfCorresponsalController@index')->name('transfCorresponsal.index');
        Route::get('records', 'TransfCorresponsalController@records')->name('transfCorresponsal.records');
        Route::get('create_view', 'TransfCorresponsalController@create_view')->name('transfCorresponsal.create_view');
        Route::post('create', 'TransfCorresponsalController@create')->name('transfCorresponsal.create');

        Route::get('status_view/{id?}', 'TransfCorresponsalController@status_view')->name('transfCorresponsal.status_view');
        Route::post('status', 'TransfCorresponsalController@status')->name('transfCorresponsal.status');

        Route::get('edit_view/{id?}', 'TransfCorresponsalController@edit_view')->name('transfCorresponsal.edit_view');
        Route::post('edit', 'TransfCorresponsalController@edit')->name('transfCorresponsal.edit');

        Route::get('soporte_view/{id?}', 'TransfCorresponsalController@soporte_view')->name('transfCorresponsal.soporte_view');
        Route::post('soporte', 'TransfCorresponsalController@soporte')->name('transfCorresponsal.soporte');
        Route::get('{id}/download}', 'TransfCorresponsalController@download')->name('transfCorresponsal.download');

        Route::get('repo_view', 'TransfCorresponsalController@repo_view')->name('transfCorresponsal.repo_view');
        Route::get('reporte/{tipoDoc?}/{status?}/{moneda?}/{fdesde?}/{fhasta?}', 'TransfCorresponsalController@reporte')->name('transfCorresponsal.reporte');

        Route::get('repo_conso_view', 'TransfCorresponsalController@repo_conso_view')->name('transfCorresponsal.repo_conso_view');
        Route::get('repo_conso/{tipoDoc?}/{banco?}/{moneda?}/{status?}/{fdesde?}/{fhasta?}', 'TransfCorresponsalController@repo_conso')->name('transfCorresponsal.repo_conso');

        Route::get('swift', 'TransfCorresponsalController@searchSwift')->name('transfCorresponsal.swift');

        Route::get('historico/{id?}', 'TransfCorresponsalController@historico')->name('transfCorresponsal.historico');

        route::get('usersEbanking/information/{codId?}', 'TransfCorresponsalController@searchInfoEbanking')->name('transfCorresponsal.searchInfoEbanking');

        route::get('Pdf/{id?}', 'TransfCorresponsalController@ver')->name('transfCorresponsal.ver');

        route::post('enviar_view', 'TransfCorresponsalController@enviar_corresponsal')->name('transfCorresponsal.enviar');
        route::get('enviar', 'TransfCorresponsalController@enviar_view')->name('transfCorresponsal.enviar_view');

    });


// ------------------------------------------------------------------
//  Description: Rutas para el modulo Prime Trust
//  Created by modulo:simple helper
//  Created at 2022-04-25 08:23:13\
// ------------------------------------------------------------------
    Route::prefix('Prime_trust')->group(function () {

        Route::prefix('contact')->group(function () {
            route::get('/', 'PrimeTrustContactsController@contactos')->name('Prime_trustContactos.index');
            route::get('/records', 'PrimeTrustContactsController@records')->name('Prime_trust.records');
            route::get('/create/{type?}', 'PrimeTrustContactsController@createContact')->name('Prime_trust.contactos.crear');
            route::post('/create/agreement-preview', 'PrimeTrustContactsController@contactAggrement')->name('Prime_trust.contactos.crear.agreement');
            route::post('/create/account/natural', 'PrimeTrustContactsController@createNaturalContact')->name('Prime_trust.contactos.crear.cuenta.natural');
            route::post('/create/account/company', 'PrimeTrustContactsController@createCompanyContact')->name('Prime_trust.contactos.crear.cuenta.company');
            route::get('/edit/account/{id?}', 'PrimeTrustContactsController@editContact')->name('Prime_trustContactos.contact.edit');
            route::post('/edit/account/natural/{id?}', 'PrimeTrustContactsController@editNaturalContact')->name('Prime_trust.contactos.edit.cuenta.natural');
            route::post('/edit/account/company/{id?}', 'PrimeTrustContactsController@editCompanyContact')->name('Prime_trust.contactos.edit.cuenta.company');
            route::get('/subir-documentos/{id?}', 'PrimeTrustContactsController@modalDocumentos')->name('Prime_trustContactos.subir-documento');
            route::post('/documentos', 'PrimeTrustContactsController@upload_documents')->name('Prime_trustContactos.upload_documents');
            route::get('/check_documentos/{id?}', 'PrimeTrustContactsController@check_documento')->name('Prime_trustContactos.check_documento');
            route::get('/check_documentos/records/{id?}', 'PrimeTrustContactsController@documentRecords')->name('Prime_trustContactos.check_documento.records');
            route::get('/exeptions/{id?}', 'PrimeTrustContactsController@contact_exceptions')->name('Prime_trustContactos.exceptions');
            route::get('/exeptions/records/{id?}', 'PrimeTrustContactsController@contact_exceptions_records')->name('Prime_trustContactos.exceptions.records');

            route::get('/exeptionsCIP/{id?}', 'PrimeTrustContactsController@cipExceptions')->name('Prime_trustContactos.exceptions.cip');
            route::get('/exeptionsCIP/records/{id?}', 'PrimeTrustContactsController@cip_exceptions_records')->name('Prime_trustContactos.exceptions.cip.records');

            route::get('/saldo/{id?}', 'PrimeTrustContactsController@modalBalance')->name('Prime_trustContactos.saldo');

            route::get('/estado-cuenta', 'PrimeTrustContactsController@modalEstadoCuenta')->name('Prime_trust.contactos.estado.cuenta.view');
            route::post('/estado-cuenta', 'PrimeTrustContactsController@consultarEstadoCuenta')->name('Prime_trust.contactos.estado.cuenta.generate');

            //Funding en Sandbox
            route::get('fund/sandbox/{id?}', 'PrimeTrustContactsController@funding_sandbox')->name('Prime_trust.funding_sandbox');

            route::post('usersEbanking', 'PrimeTrustContactsController@searchNamesEbanking')->name('Prime_trust.searchNameEbanking');
            route::get('usersEbanking/information/{codId?}', 'PrimeTrustContactsController@searchInfoEbanking')->name('Prime_trust.searchInfoEbanking');

//            Rutas para la creacion de parametros (comisiones)
//            route::get('prime/parameters', 'PrimeTrustController@primeParameters')->name('Prime_trust.parameters.view');
//            route::get('prime/parameters/records', 'PrimeTrustController@primeParametersRecords')->name('Prime_trust.parameters.records');
//
//            route::get('prime/parameters/create', 'PrimeTrustController@primeParametersCreateView')->name('Prime_trust.parameters.create');
//            route::post('prime/parameters/create', 'PrimeTrustController@primeParametersStore')->name('Prime_trust.parameters.store');
//
//            route::get('prime/parameters/edit/{id?}', 'PrimeTrustController@primeParametersEditView')->name('Prime_trust.parameters.edit');
//            route::post('prime/parameters/edit/{id?}', 'PrimeTrustController@primeParametersEditStore')->name('Prime_trust.parameters.edit.store');

            route::get('contactos-relacionados/{id?}', 'PrimeTrustContactsController@relatedContactsView')->name('Prime_trust.ver_contactos');
            route::get('contactos-relacionados/{id?}/records', 'PrimeTrustContactsController@relatedContactsRecords')->name('Prime_trust.ver_contactos.records');

            route::get('contactos-relacionados/subcontacto/crear/{id?}', 'PrimeTrustContactsController@createRelatedView')->name('Prime_trust.createRelated.view');
            route::post('contactos-relacionados/subcontacto/crear/{id?}', 'PrimeTrustContactsController@createRelatedStore')->name('Prime_trust.createRelated.store');
            route::get('contactos-relacionados/form/type/{type?}/{id?}', 'PrimeTrustContactsController@relatedType')->name('Prime_trust.createRelated.type');

            route::get('borrar_relacionados/{id?}', 'PrimeTrustContactsController@delete_user_view')->name('Prime_trust.deleteRelated.view');
            route::post('borrar_contactos_relacionados', 'PrimeTrustContactsController@delete_user')->name('Prime_trust.deleteRelated');

            route::get('borrar_contacto/{id?}', 'PrimeTrustContactsController@delete_contact_view')->name('Prime_trust.deleteContact.view');
            route::post('borrar_contacto', 'PrimeTrustContactsController@delete_contact')->name('Prime_trust.deleteContact');

            route::get('contactos-relacionados/subcontacto/edit/{id?}', 'PrimeTrustContactsController@editRelatedView')->name('Prime_trust.editRelated.view');
            route::post('contactos-relacionados/subcontacto/edit/{id?}', 'PrimeTrustContactsController@editRelatedStore')->name('Prime_trust.editRelated.store');

            route::get('enviar_prime_view/{id?}', 'PrimeTrustContactsController@enviar_prime_view')->name('Prime_trust.enviar_pt_view');
            route::post('agrement_company', 'PrimeTrustContactsController@agrement_company')->name('Prime_trust.agrement_company');
            route::post('enviar_prime', 'PrimeTrustContactsController@enviar_prime')->name('Prime_trust.enviar_pt');

            route::post('reenviar', 'PrimeTrustContactsController@reenviar_contactos')->name('Prime_trust.reenviar');

            route::get('prime/parameters/edit/{id?}', 'PrimeTrustController@primeParametersEditView')->name('Prime_trust.parameters.edit');
            route::post('prime/parameters/edit/{id?}', 'PrimeTrustController@primeParametersEditStore')->name('Prime_trust.parameters.edit.store');


            route::get('saldos/reporte', 'PrimeTrustController@consultarSaldos')->name('Prime_trust.contacts.saldos');
            route::get('saldos/reporte/{id?}', 'PrimeTrustController@consultarSaldoCliente')->name('Prime_trust.contacts.saldo.cliente');

        });

        //Endopoint para las transferencias
        Route::prefix('transfer')->group(function () {

            route::get('/records', 'PrimeTrustController@tranfer_records')->name('Prime_trust.tranfer.records');

            route::get('/interna', 'PrimeTrustController@internalTransferView')->name('Prime_trust.tranfer.internal.view');
            route::post('/interna', 'PrimeTrustController@internalTransferStore')->name('Prime_trust.tranfer.internal.store');

            route::get('/external/wire', 'PrimeTrustController@externalWireView')->name('Prime_trust.tranfer.external.wire.view');
            route::post('/external/wire', 'PrimeTrustController@externalWireStore')->name('Prime_trust.tranfer.external.wire.store');

            route::get('/external/ach', 'PrimeTrustController@externalAchView')->name('Prime_trust.tranfer.external.ach.view');
            route::post('/external/ach', 'PrimeTrustController@externalAchStore')->name('Prime_trust.tranfer.external.ach.store');
            route::get('/edit/{id?}', 'PrimeTrustController@editTranferView')->name('Prime_trust.editTranfer');
            route::post('/edit', 'PrimeTrustController@editTransferStore')->name('Prime_trust.editTranfer.store');

        });

        Route::prefix('quote')->group(function () {
            route::get('/', 'PrimeTrustController@quote_index')->name('Prime_trust.quotes.index');
            route::get('/records', 'PrimeTrustController@quote_records')->name('Prime_trust.quotes.records');

        });

        Route::prefix('asset')->group(function () {
            route::get('/', 'PrimeTrustController@assetIndex')->name('Prime_trust.asset.index');
            route::get('/records', 'PrimeTrustController@quotes_tranferences_records')->name('Prime_trust.asset.records');

            route::get('/tranfer/internal', 'PrimeTrustController@assetInternalView')->name('Prime_trust.asset.internal.view');
            route::post('/tranfer/internal', 'PrimeTrustController@assetInternalStore')->name('Prime_trust.asset.internal.store');

            route::get('/tranfer/externa', 'PrimeTrustController@assetExternalView')->name('Prime_trust.asset.external.view');
            route::post('/tranfer/externa', 'PrimeTrustController@assetExternalStore')->name('Prime_trust.asset.external.store');

            route::get('/edit/{id?}', 'PrimeTrustController@editAssetTranferView')->name('Prime_trust.editAssetTranfer');
            route::post('/edit', 'PrimeTrustController@editAssetTranferStore')->name('Prime_trust.editAssetTranfer.store');

        });

        route::get('/transactions/fiat/report', 'PrimeTrustController@fiaTransactionsView')->name('Prime_trustContactos.reporte.tranferences.view');
        route::get('/transactions/fiat/report/complete', 'PrimeTrustController@fiatTransactionsFromRange')->name('Prime_trustContactos.reporte.tranferences.report');
        route::get('/transactions/crypto/report', 'PrimeTrustController@cryptoTransactionsView')->name('Prime_trust.crypto.reporte.tranferences.view');
        route::get('/transactions/crypto/report/complete', 'PrimeTrustController@cryptoTransactionsFromRange')->name('Prime_trust.crypto.reporte.tranferences.report');

        route::post('/pre', 'PrimeTrustController@pre_registro')->name('Prime_trustContactos.pre-registro');
        route::post('/registro', 'PrimeTrustController@registro')->name('Prime_trustContactos.registro');


        route::get('/quotes/referencias', 'PrimeTrustController@quotes_references_view')->name('Prime_trust.quotes.references_view');
        route::get('/quotes/referencias/records', 'PrimeTrustController@quote_references_records')->name('Prime_trust.quotes.references_records');
        route::get('/quotes/referencias/withdraw/{id?}', 'PrimeTrustController@quote_references_withdraw_view')->name('Prime_trust.quotes.references_withdraw_view');
        route::post('/quotes/referencias/withdraw/{id?}', 'PrimeTrustController@quote_references_withdraw_create')->name('Prime_trust.quotes.references_withdraw_create');


        route::post('/account_open', 'PrimeTrustController@account_open')->name('Prime_trustContactos.account_open');


        route::get('/solicitud', 'PrimeTrustController@solicitud_view')->name('Prime_trust.solicitud_view');
        route::post('/solicitud', 'PrimeTrustController@solicitudStore')->name('Prime_trust.solicitudStore');

        route::get('Ejecutar_tranferecia/{id?}/{user?}', 'PrimeTrustController@ejecutar_tranfer_view')->name('Prime_trust.ejecutar_tranfer_view');
        route::post('Ejecutar_tranferecia', 'PrimeTrustController@ejecutar_tranfer')->name('Prime_trust.ejecutar_transfer');
        route::get('Denegar_tranferencia/{id?}/{user?}', 'PrimeTrustController@denegar_tranfer_view')->name('Prime_trust.denegar_transfer_view');
        route::post('Denegar_tranferencia', 'PrimeTrustController@denegar_tranfert')->name('Prime_trust.denegar_transfer');

        route::get('Ejecutar_asset/{id?}/{user?}', 'PrimeTrustController@ejecutar_asset_view')->name('Prime_trust.ejecutar_asset_view');
        route::post('Ejecutar_asset', 'PrimeTrustController@ejecutar_asset')->name('Prime_trust.ejecutar_asset');
        route::get('Denegar_asset/{id?}/{user?}', 'PrimeTrustController@denegar_asset_view')->name('Prime_trust.denegar_asset_view');
        route::post('Denegar_asset', 'PrimeTrustController@denegar_asset')->name('Prime_trust.denegar_asset');

        route::post('buscar/contactos', 'PrimeTrustController@buscar_contactos')->name('Prime_trust.buscar_contactos');
        route::get('buscar/assets/{id?}', 'PrimeTrustController@searchContactAssets')->name('Prime_trust.buscar_assets');

        route::get('Auditoria', 'PrimeTrustController@audit_index')->name('Prime_trust.audit.index');
        route::get('records_audit', 'PrimeTrustController@records_audit')->name('Prime_trust.audit.records_audit');

        route::get('Ver_Transferecnia/{id?}/{user?}', 'PrimeTrustController@ver_tranfer')->name('Prime_trust.ver_tranfer');
        route::get('Ver_Cripto_Transferecnia/{id?}', 'PrimeTrustController@ver_cripto_tranfer')->name('Prime_trust.ver_cripto_tranfer');

        route::get('reporte', 'PrimeTrustController@reporte_view')->name('Prime_trust.reporte_view');
        route::get('reporte/{fecha?}', 'PrimeTrustController@reporte')->name('Prime_trust.reporte');

        route::get('reporte_asset', 'PrimeTrustController@reporte_asset_view')->name('Prime_trust.reporte_asset_view');
        route::get('reporte_asset/{fecha?}', 'PrimeTrustController@reporte_asset')->name('Prime_trust.reporte_asset');

        route::get('reporte_transacction_view/', 'PrimeTrustController@reporte_transacction_view')->name('Prime_trust.reporte_transacction_view');
        route::get('reporte_transacction_xls/{status?}/{tipo?}/{desde?}/{hasta?}', 'PrimeTrustController@reporte_transacction_xls')->name('Prime_trust.reporte_transacction_xls');
        route::get('reporte_transacction_pdf/{status?}/{tipo?}/{desde?}/{hasta?}', 'PrimeTrustController@reporte_transacction_pdf')->name('Prime_trust.reporte_transacction_pdf');

        route::get('soporte_transferencias/{id?}', 'PrimeTrustController@soportes_view')->name('Prime_trust.soportes_view');
        route::get('download_soporte_transferencias/{id?}', 'PrimeTrustController@download_soporte')->name('Prime_trust.download_soporte');

        route::get('download_reporte_general_view', 'PrimeTrustController@reporte_general_view')->name('Prime_trust.general_view');
        route::get('download_reporte_general/{tipo?}/{desde?}/{hasta?}', 'PrimeTrustController@reporte_general')->name('Prime_trust.general');

    });
    Route::resource('Prime_trust', 'PrimeTrustController');

    Route::prefix('prestamos')->group(function () {

        route::get('/pdf1/{id}', 'PrestamosController@pdf_1')->name('prestamos.pdf_1');
        route::get('/pdf2/{id}', 'PrestamosController@pdf_2')->name('prestamos.pdf_2');

        route::get('get_valores', 'PrestamosController@get_valores')->name('prestamos.get_valores');
        route::get('get_clientes', 'PrestamosController@get_clientes')->name('prestamos.get_clientes');
        route::get('get_custodios', 'PrestamosController@get_custodios')->name('prestamos.get_custodios');
        route::post('calculoIntereses', 'PrestamosController@calculoIntereses')->name('prestamos.calculoIntereses');
        route::post('calculoIntereses_acciones', 'PrestamosController@calculoIntereses_acciones')->name('prestamos.calculoIntereses_acciones');
        Route::get('r', 'PrestamosController@get_records')->name('prestamos.records');
        Route::get('form_operaciones', 'PrestamosController@form_operaciones')->name('prestamos.form_operaciones');
        Route::get('form_acciones', 'PrestamosController@form_acciones')->name('prestamos.form_acciones');
        Route::post('get_tipo_transaccion', 'PrestamosController@get_tipo_transaccion')->name('prestamos.get_tipo_transaccion');

        Route::get('informe_view', 'PrestamosController@informe_view')->name('prestamos.informe_view');
        Route::get('informe_view_print/{fdesde?}/{fhasta?}/{producto?}/{status?}', 'PrestamosController@informe_view_print')->name('prestamos.informe_view_print');
        Route::get('informe_view_print_2', 'PrestamosController@informe_view_print2')->name('prestamos.informe_view_print_2');
        Route::get('informe', 'PrestamosController@informe_make')->name('prestamos.informe_make');

    });
    Route::resource('prestamos', 'PrestamosController');

    // ------------------------------------------------------------------


    Route::prefix('pagosMasivos')->group(function () {

        route::get('/', 'PagosMasivosController@index')->name('pagosMasivos.index');
        route::get('records', 'PagosMasivosController@records')->name('pagosMasivos.records');
        route::get('upload_view', 'PagosMasivosController@create_view')->name('pagosMasivos.upload_view');
        route::post('check', 'PagosMasivosController@check')->name('pagosMasivos.check');
        route::post('upload', 'PagosMasivosController@create')->name('pagosMasivos.upload');
        route::get('searchInfoEbanking/{id?}', 'PagosMasivosController@searchInfoEbanking')->name('pagosMasivos.searchInfoEbanking');
        route::get('process_view/{id?}', 'PagosMasivosController@process_view')->name('pagosMasivos.process_view');
        route::post('process', 'PagosMasivosController@process')->name('pagosMasivos.process');
        route::get('rechazar_view/{id?}', 'PagosMasivosController@rechazar_view')->name('pagosMasivos.rechazar_view');
        route::post('rechazar', 'PagosMasivosController@rechazar')->name('pagosMasivos.rechazar');
        route::get('Reporte/{id?}', 'PagosMasivosController@reporte')->name('pagosMasivos.reporte');
        route::get('historico/{id?}', 'PagosMasivosController@ver_historico')->name('pagosMasivos.ver_historico');

        Route::prefix('transfer')->group(function () {
            route::get('/', 'PagosMasivosTransferenciasController@index')->name('pagosMasivos.transfer.index');
            route::get('/records', 'PagosMasivosTransferenciasController@records')->name('pagosMasivos.transfer.records');
            route::get('/repor_view', 'PagosMasivosTransferenciasController@repor_view')->name('pagosMasivos.transfer.repor_view');
            route::get('/reporte/{lote?}/{tipoTran?}/{tipoDoc?}', 'PagosMasivosTransferenciasController@reporte')->name('pagosMasivos.transfer.reporte');
        });
    });


    Route::prefix('bloqueos')->group(function () {
        Route::get('/', 'BloqueosController@index')->name('bloqueos.index');
        Route::get('create', 'BloqueosController@create')->name('bloqueos.create');
        Route::get('editar/{id?}', 'BloqueosController@editar')->name('bloqueos.editar');
        Route::post('editar_save', 'BloqueosController@editar_save')->name('bloqueos.editar_save');
        Route::post('store', 'BloqueosController@store')->name('bloqueos.store');
        Route::get('records', 'BloqueosController@records')->name('bloqueos.records');
        Route::get('cuentas/{id?}', 'BloqueosController@get_cuentas')->name('bloqueos.get_cuentas');
    });

    Route::prefix('auditoria')->group(function () {
        Route::get('/', 'AuditoriaController@index')->name('auditoria.index');
        Route::get('records', 'AuditoriaController@records')->name('auditoria.records');
    });

// ------------------------------------------------------------------
// Rutas para modulo de gestion de cuentas de Fideicomiso
// ------------------------------------------------------------------
    Route::prefix('ctafideicomiso')->group(function () {
        Route::get('/', 'CuentasFideicomisoController@index')->name('ctafideicomiso.index');
        Route::get('r', 'CuentasFideicomisoController@get_records')->name('ctafideicomiso.records');
        Route::get('check-cuentas/{codCli?}', 'CuentasFideicomisoController@checkMonedasPermitidas')->name('ctafideicomiso.check_monedas_permitidas');
        Route::get('auditoria/{id?}', 'CuentasFideicomisoController@auditoriaById')->name('auditoria.auditoria_by_id');
    });
    Route::resource('ctafideicomiso', 'CuentasFideicomisoController');


// ------------------------------------------------------------------
//  Rutas para modulo de Movimientos de Fideicomiso
// ------------------------------------------------------------------
    Route::prefix('movfideicomiso')->group(function () {
        Route::get('/', 'MovFideicomisoController@index')->name('movfideicomiso.index');
        Route::get('crear_view', 'MovFideicomisoController@crear_view')->name('movfideicomiso.crear_view');
        Route::get('records', 'MovFideicomisoController@records')->name('movfideicomiso.records');
        Route::post('crear', 'MovFideicomisoController@crear')->name('movfideicomiso.crear');
        Route::get('cuentas/{codCli?}', 'MovFideicomisoController@cuentas')->name('movfideicomiso.cuentas');
        Route::get('historicoCuenta/{cuentaId?}', 'MovFideicomisoController@historicoMovimiento')->name('movfideicomiso.historicoCuenta');
        Route::get('records-by-cuenta/{cuentaId?}', 'MovFideicomisoController@recordsByCuenta')->name('movfideicomiso.recordsByAccount');
        route::get('rep-movimientos', 'MovFideicomisoController@reporteHistoricoView')->name('movfideicomiso.reporteView');
        route::get('rep-movimientos-o', 'MovFideicomisoController@reporteHistoricoOutput')->name('movfideicomiso.reporteOut');
    });

// ------------------------------------------------------------------
//  Description: Rutas para el modulo CPS
//  Created by modulo:simple helper
//  Created at 2023-08-25 09:54:47
// ------------------------------------------------------------------
    Route::prefix('cps')->group(function () {
        Route::get('/', 'CpsController@index')->name('cps.index');
        Route::get('records', 'CpsController@records')->name('cps.records');

        Route::get('create_natural_view', 'CpsController@create_natural_view')->name('cps.create_natural_view');
        Route::post('create_natural', 'CpsController@create_natural')->name('cps.create_natural');

        Route::get('create_company_view', 'CpsController@create_company_view')->name('cps.create_company_view');
        Route::post('create_company', 'CpsController@create_company')->name('cps.create_company');

        Route::get('Editar_natural/{id?}', 'CpsController@editar_natural_view')->name('cps.editar_natural');
        Route::get('Editar_company/{id?}', 'CpsController@edit_company_view')->name('cps.editar_company');

        Route::get('get_client/{id?}', 'CpsController@get_client')->name('cps.get_client');

        Route::get('shareholders_view/{id?}', 'CpsController@shareholders_view')->name('cps.shareholders_view');

        Route::get('records_file/{id?}', 'CpsController@records_file')->name('cps.records_file');
        Route::get('upload_view/{id?}', 'CpsController@upload_view')->name('cps.upload_view');
        Route::post('upload', 'CpsController@upload')->name('cps.upload');

        Route::get('enviar_view/{id?}', 'CpsController@enviar_view')->name('cps.enviar_view');
        Route::post('enviar', 'CpsController@enviarCps')->name('cps.enviar');

        Route::get('cuentas/{id?}', 'CpsController@cuentas')->name('cps.cuentas');


        Route::prefix('transaction')->group(function () {
            Route::get('/', 'CpsTrxController@index')->name('cps.transaction.index');
            Route::get('records', 'CpsTrxController@records')->name('cps.transaction.records');

            Route::get('pay_view', 'CpsTrxController@pay_view')->name('cps.transaction.pay_view');
            Route::post('pay', 'CpsTrxController@pay')->name('cps.transaction.pay');

            Route::get('pay_simple_view', 'CpsTrxController@pay_simple_view')->name('cps.transaction.pay_simple_view');
            Route::post('pay_simple', 'CpsTrxController@pay_simple')->name('cps.transaction.pay_simple');

            Route::get('Get_cuenta/{id?}', 'CpsTrxController@getCuenta')->name('cps.transaction.getCuenta');
        });
    });



    Route::prefix('tdp')->group(function () {
        Route::get('/', 'TarjetasPrepagadasController@index')->name('tdp.index');
        Route::get('crear_solicitud', 'TarjetasPrepagadasController@crearSolicitud')->name('tdp.create');
        Route::post('guardar_solicitud', 'TarjetasPrepagadasController@guardarSolicitud')->name('tdp.save');
        Route::get('records', 'TarjetasPrepagadasController@records')->name('tdp.records');
        Route::get('saldos/{id?}', 'TarjetasPrepagadasController@ver_saldo')->name('tdp.ver_saldo');
        Route::get('activar/{id?}', 'TarjetasPrepagadasController@activar')->name('tdp.activar');
        Route::post('activar_save', 'TarjetasPrepagadasController@activar_save')->name('tdp.activar_save');

        Route::get('cancelar/{id?}', 'TarjetasPrepagadasController@cancelar')->name('tdp.cancelar');
        Route::post('cancelar_save', 'TarjetasPrepagadasController@cancelar_save')->name('tdp.cancelar_save');

        Route::post('searchNamesEbanking', 'TarjetasPrepagadasController@searchNamesEbanking')->name('tdp.searchNameEbanking');
        Route::get('searchInfoEbanking/{codId?}', 'TarjetasPrepagadasController@searchInfoEbanking')->name('tdp.searchInfoEbanking');

        Route::get('comisiones_view', 'TarjetasPrepagadasController@comisiones_view')->name('tdp.comisiones_view');
        Route::get('comisiones_records', 'TarjetasPrepagadasController@comisiones_records')->name('tdp.comisiones_records');
        Route::post('get_comsion', 'TarjetasPrepagadasController@get_comsion')->name('tdp.get_comsion');
        Route::post('comisiones', 'TarjetasPrepagadasController@comisiones')->name('tdp.comisiones');

        Route::get('get_limites_especiales/{id?}', 'TarjetasPrepagadasController@limites_especiales_view')->name('tdp.limites_especiales_view');
        Route::get('limites_view', 'TarjetasPrepagadasController@limites_view')->name('tdp.limites_view');
        Route::get('limites_records', 'TarjetasPrepagadasController@limites_records')->name('tdp.limites_records');
        Route::post('get_limites', 'TarjetasPrepagadasController@get_limites')->name('tdp.get_limites');
        Route::post('limites', 'TarjetasPrepagadasController@limites')->name('tdp.limites');
        Route::post('save_limites_especiales', 'TarjetasPrepagadasController@limites_especiales_save')->name('tdp.limites_especiales_save');

        Route::get('historico_sol/{id?}', 'TarjetasPrepagadasController@historico_sol')->name('tdp.historico_sol');
        Route::get('historico_recarga/{id?}', 'TarjetasPrepagadasController@historico_recarga')->name('tdp.historico_recarga');


        Route::prefix('solicitudes')->group(function () {
            Route::get('/', 'TarjetasPrepagadasController@solicitudes')->name('tdp.solicitudes');
            Route::get('solicitudes_records', 'TarjetasPrepagadasController@solicitud_records')->name('tdp.solicitudes.records');
            Route::get('aceptar_solicitud_view/{id?}', 'TarjetasPrepagadasController@aceptar_solicitud_view')->name('tdp.solicitudes.aceptar_solicitud_view');
            Route::post('aceptar_solicitud', 'TarjetasPrepagadasController@aceptar_solicitud')->name('tdp.solicitudes.aceptar_solicitud');
            Route::get('rechazar_solicitud_view/{id?}', 'TarjetasPrepagadasController@rechazar_solicitud_view')->name('tdp.solicitudes.rechazar_solicitud_view');
            Route::post('rechazar_solicitud', 'TarjetasPrepagadasController@rechazar_solicitud')->name('tdp.solicitudes.rechazar_solicitud');
            Route::get('recarga_view/{id?}', 'TarjetasPrepagadasController@recarga_view')->name('tdp.solicitudes.recarga_view');
            Route::post('recargar', 'TarjetasPrepagadasController@recarga')->name('tdp.solicitudes.recarga');
        });

        Route::prefix('gruposUsuarios')->group(function () {
            Route::get('/', 'TarjetasPrepagadasGruposController@index')->name('tdp.grupos.index');
            Route::get('records', 'TarjetasPrepagadasGruposController@records')->name('tdp.grupos.records');

            Route::get('crear', 'TarjetasPrepagadasGruposController@create')->name('tdp.grupos.crear');
            Route::post('crearSave', 'TarjetasPrepagadasGruposController@create_save')->name('tdp.grupos.crear_save');
            Route::get('editar/{id?}', 'TarjetasPrepagadasGruposController@editar')->name('tdp.grupos.editar');
            Route::post('editar_save', 'TarjetasPrepagadasGruposController@editar_save')->name('tdp.grupos.editar_save');

            Route::get('eliminar/{id?}', 'TarjetasPrepagadasGruposController@eliminar')->name('tdp.grupos.eliminar');
            Route::post('eliminar_save', 'TarjetasPrepagadasGruposController@eliminar_save')->name('tdp.grupos.eliminar_save');

            Route::get('asignar/{id?}', 'TarjetasPrepagadasGruposController@asignar')->name('tdp.grupos.asignar');
            Route::post('asignar_save', 'TarjetasPrepagadasGruposController@asignarTarjetas')->name('tdp.grupos.asignarTarjetas');


            Route::post('searchUser', 'TarjetasPrepagadasGruposController@searchUser')->name('tdp.grupos.searchUser');
            Route::get('searchTarjetas/{codId?}', 'TarjetasPrepagadasController@searchTarjetas')->name('tdp.grupos.searchTarjetas');
        });


    });

    Route::prefix('parametros')->group(function () {
        Route::get('/', 'ParametrosController@index')->name('parametros.index');
        Route::get('records', 'ParametrosController@records')->name('parametros.records');
        Route::get('editar_view/{id?}', 'ParametrosController@edicion_view')->name('parametros.editar_view');
        Route::post('editarP', 'ParametrosController@edicion')->name('parametros.editar');
        Route::get('/ga', 'ParametrosController@indexGastoAdministrativo')->name('parametros-gastoadministrativo.index');
        Route::get('ga-data', 'ParametrosController@loadDataGastoAdministrativo')->name('parametros-gastoadministrativo.data');
        Route::get('ga-editar_view', 'ParametrosController@edicionGastoAdministrativo_view')->name('parametros-gastoadministrativo.editar_view');
        Route::post('ga-editarP', 'ParametrosController@edicionGastoAdministrativo')->name('parametros-gastoadministrativo.editar');
        Route::get('ga-crearcuenta_view', 'ParametrosController@creacionCuentaGastoAdministrativo_view')->name('parametros-gastoadministrativo.crearcuenta_view');
        Route::get('ga-editarcuenta_view/{cuenta?}/{moneda?}', 'ParametrosController@edicionCuentaGastoAdministrativo_view')->name('parametros-gastoadministrativo.editarcuenta_view');
        Route::post('ga-crearcuentaP', 'ParametrosController@creacionCuentaGastoAdministrativo')->name('parametros-gastoadministrativo.crearcuenta');
        Route::post('ga-editarcuentaP/{cuenta?}/{moneda?}', 'ParametrosController@edicionCuentaGastoAdministrativo')->name('parametros-gastoadministrativo.editarcuenta');
        Route::post('ga-eliminarcuentaP/{cuenta?}/{moneda?}', 'ParametrosController@eliminarCuentaGastoAdministrativo')->name('parametros-gastoadministrativo.eliminarcuenta');
    });
    Route::prefix('notificacion_cliente')->group(function () {
        Route::get('/', 'NotificacionClienteController@index')->name('notificacion_cliente.index');
        Route::get('records', 'NotificacionClienteController@records')->name('notificacion_cliente.records');
        Route::get('crearNotificacion', 'NotificacionClienteController@create')->name('notificacion_cliente.crear_view');
        Route::post('crearNotificacionStore', 'NotificacionClienteController@store')->name('notificacion_cliente.store');
        Route::get('enviarNotiView/{id?}', 'NotificacionClienteController@enviar_view')->name('notificacion_cliente.enviar_view');
        Route::post('enviarNoti', 'NotificacionClienteController@enviar')->name('notificacion_cliente.enviar');
        Route::get('historico/{id?}', 'NotificacionClienteController@historico')->name('notificacion_cliente.historico');
        Route::get('eliminar_view/{id?}', 'NotificacionClienteController@eliminar_view')->name('notificacion_cliente.eliminar_view');
        Route::post('eliminar', 'NotificacionClienteController@eliminar')->name('notificacion_cliente.eliminar');
        Route::get('{id}/edit', 'NotificacionClienteController@edit')->name('notificacion_cliente.edit');
        Route::put('{id}', 'NotificacionClienteController@update')->name('notificacion_cliente.udpate');
        route::get('get-adjunto/{id}', 'NotificacionClienteController@getAdjuntoBase64')->name('notificacion_cliente.get-base64');
        route::get('download-adjunto/{id}', 'NotificacionClienteController@downloadAdjunto')->name('notificacion_cliente.download-file');
        Route::get('delete-adjunto/{id}/{editView?}', 'NotificacionClienteController@eliminar_adjunto_view')->name('notificacion_cliente.eliminar_adjunto_view');
        Route::post('delete-adjunto', 'NotificacionClienteController@eliminar_adjunto')->name('notificacion_cliente.eliminar_adjunto');
    });

    Route::prefix('utils')->group(function () {
        Route::post('searchNamesEbanking', 'UtilsController@searchNamesEbanking')->name('utils.searchNameEbanking');
        Route::post('searchNamesCore', 'UtilsController@searchNamesCore')->name('utils.searchNamesCore');
        Route::post('searchCodCliEbanking', 'UtilsController@searchCodCliEbanking')->name('utils.searchCodCliEbanking');
        Route::get('searchInfoEbanking/{codId?}', 'UtilsController@searchInfoEbanking')->name('utils.searchInfoEbanking');
        Route::post('searchNameCuentaCore', 'UtilsController@searchNameCuentaCore')->name('utils.searchNameCuentaCore');
        Route::post('getConceptosTransaccionesInternasCore', 'UtilsController@getConceptosTransaccionesInternasCore')->name('utils.conceptos-trxinternas-core');
        Route::post('getConceptosTransaccionesExternasCore', 'UtilsController@getConceptosTransaccionesExternasCore')->name('utils.conceptos-trxexternas-core');
        Route::post('getCuentasNostroCore', 'UtilsController@getCuentasNostroCore')->name('utils.cuentasnostro-core');
        Route::post('getMonedasCore', 'UtilsController@getMonedasCore')->name('utils.monedas-core');
    });

    Route::prefix('notificacion_cliente')->group(function () {
        Route::get('/', 'NotificacionClienteController@index')->name('notificacion_cliente.index');
        Route::get('records', 'NotificacionClienteController@records')->name('notificacion_cliente.records');
        Route::get('crearNotificacion', 'NotificacionClienteController@create')->name('notificacion_cliente.crear_view');
        Route::post('crearNotificacionStore', 'NotificacionClienteController@store')->name('notificacion_cliente.store');
    });

// ------------------------------------------------------------------
// Rutas para modulo de gestion de Parámetros Transaccionales
// ------------------------------------------------------------------
    Route::prefix('paramTransaccionales')->group(function () {
        Route::get('/', 'ParametrosTransaccionalesController@index')->name('paramTransaccionales.index');
        Route::get('r', 'ParametrosTransaccionalesController@get_records')->name('paramTransaccionales.records');
        Route::get('eliminar_view/{id?}', 'ParametrosTransaccionalesController@eliminar_view')->name('paramTransaccionales.eliminar_view');
        Route::post('eliminar', 'ParametrosTransaccionalesController@eliminar')->name('paramTransaccionales.eliminar');
        Route::get('auditoria/{id?}', 'ParametrosTransaccionalesController@auditoriaById')->name('paramTransaccionales.auditoria_by_id');

    });
    Route::resource('paramTransaccionales', 'ParametrosTransaccionalesController');

    //
// ------------------------------------------------------------------
// Rutas para modulo de gestion de Alertas de cumplimiento de Monto Máximo
// ------------------------------------------------------------------
    Route::prefix('alertaMontoMaximo')->group(function () {
        Route::get('/', 'AlertaMontosMaximosController@index')->name('alertaMontoMaximo.index');
        Route::get('r', 'AlertaMontosMaximosController@get_records')->name('alertaMontoMaximo.records');
        Route::get('auditoria/{id?}', 'AlertaMontosMaximosController@auditoriaById')->name('alertaMontoMaximo.auditoria_by_id');
        Route::get('transaccionesAfectadas/{id?}', 'AlertaMontosMaximosController@transaccionesAfectadasById')->name('alertaMontoMaximo.transaccionesAfectadas');
        route::get('r-o-f', 'AlertaMontosMaximosController@recordsOutputFile')->name('alertaMontoMaximo.records_file_out');
        route::get('detalle/{id?}', 'AlertaMontosMaximosController@detalle')->name('alertaMontoMaximo.detalle');
    });
    Route::resource('alertaMontoMaximo', 'AlertaMontosMaximosController');

    Route::prefix('transferenciasManuales')->group(function () {
        Route::get('/', 'TransferenciasManualesController@index')->name('transferManual.index');
        Route::get('records', 'TransferenciasManualesController@records')->name('transferManual.records');
        Route::get('accountBook/{id?}', 'TransferenciasManualesController@accountBook')->name('transferManual.accountBook');
        Route::get('adressBook/{id?}/{tipo?}/{cmoneda?}', 'TransferenciasManualesController@adressBook')->name('transferManual.adressBook');
        Route::get('adressBookGastosAdministrativos/{cmoneda?}', 'TransferenciasManualesController@addressBookExtGastosAdminin')->name('transferManual.addressBookExtGastosAdmin');

        Route::get('internal_request', 'TransferenciasManualesController@formInternal')->name('transferManual.formInternal');
        Route::post('confirm/dataInternal', 'TransferenciasManualesController@confirmExistingDataFromInternalBen')->name('transfers.confirm.data.internal');
        Route::post('internal_confirm', 'TransferenciasManualesController@formInternalConfirm')->name('transferManual.formInternalConfirm');
        Route::post('internal_confirm_gastos_admin', 'TransferenciasManualesController@formInternalConfirmGastoAdmin')->name('transferManual.formInternalConfirmGastoAdmin');
        Route::post('saveInternal', 'TransferenciasManualesController@saveInternal')->name('transferManual.saveInternal');
        Route::post('saveInternal_gastos_admin', 'TransferenciasManualesController@saveInternalGastoAdministrativo')->name('transferManual.saveInternalGastoAdmin');

        Route::get('external_request', 'TransferenciasManualesController@formExternal')->name('transferManual.formExternal');
        Route::post('confirm/dataExternal', 'TransferenciasManualesController@confirmExistingDataFromExternalBen')->name('transfers.confirm.data.external');
        Route::post('confirm/external', ['uses' => 'TransferenciasManualesController@confirmExternal'])->name('transfers.confirm.external');
        Route::post('confirm/external_gastos_admin', ['uses' => 'TransferenciasManualesController@confirmExternalGastoAdministrativo'])->name('transfers.confirm.externalGastoAdmin');
        Route::post('external_confirm', 'TransferenciasManualesController@formExternalConfirm')->name('transferManual.formExternalConfirm');
        Route::post('external_confirm_gastos_admin', 'TransferenciasManualesController@formExternalConfirmGastoAdministrativo')->name('transferManual.formExternalConfirmGastoAdmin');
        Route::post('saveExternal', 'TransferenciasManualesController@saveExternal')->name('transferManual.saveExternal');
        Route::post('saveExternal_gastos_admin', 'TransferenciasManualesController@saveExternalGastoAdministrativo')->name('transferManual.saveExternalGastoAdmin');

        Route::get('bancamiga_external_request', 'TransferenciasManualesController@formBancamigaExternal')->name('transferManual.formBancamigaExternal');
        Route::post('confirm/dataBancamigaExternal', 'TransferenciasManualesController@confirmExistingDataFromBancamigaExternalBen')->name('transfers.confirm.data.bancamigaExternal');
        Route::post('confirm/bancamigaExternal', ['uses' => 'TransferenciasManualesController@confirmBancamigaExternal'])->name('transfers.confirm.bancamigaExternal');
        Route::post('bancamiga_external_confirm', 'TransferenciasManualesController@formBancamigaExternalConfirm')->name('transferManual.formBancamigaExternalConfirm');
        Route::post('saveBancamigaExternal', 'TransferenciasManualesController@saveBancamigaExternal')->name('transferManual.saveBancamigaExternal');
        
    });

// ------------------------------------------------------------------
//  Description: Rutas para Categorías Contables
// ------------------------------------------------------------------
    Route::prefix('categoriasContables')->group(function () {
        Route::post('verificar-codigo-contable', 'CategoriasContablesController@verificarCodigoContable')
            ->name('categoriasContables.verificarCodigoContable');
        Route::post('diagnosticar-multimoneda', 'CategoriasContablesController@diagnosticarMultimoneda')
            ->name('categoriasContables.diagnosticarMultimoneda');
        Route::post('habilitar-multimoneda', 'CategoriasContablesController@habilitarMultimoneda')
            ->name('categoriasContables.habilitarMultimoneda');
    });
    Route::resource('categoriasContables', 'CategoriasContablesController');
// ------------------------------------------------------------------

    Route::prefix('cambio-tasa')->group(function () {
        Route::get('/', 'CambioTasaController@index')->name('cambioTasa.index');
        Route::get('vigentes', 'CambioTasaController@vigentes')->name('cambioTasa.vigentes');
        Route::get('r', 'CambioTasaController@records')->name('cambioTasa.records');
        Route::post('/', 'CambioTasaController@store')->name('cambioTasa.store');
    });
// ------------------------------------------------------------------
//  Description: Rutas para Cierre diario
// ------------------------------------------------------------------
    Route::prefix('cierreDiario')->group(function () {
        Route::post('ejecutar', 'CierreDiarioController@ejecutar')
            ->name('cierreDiario.ejecutar');
        Route::post('estado', 'CierreDiarioController@estado')
            ->name('cierreDiario.estado');
        Route::get('fechaContable', 'CierreDiarioController@fechaContable')
            ->name('cierreDiario.fechaContable');
        Route::get('historial', 'CierreDiarioController@historial')
            ->name('cierreDiario.historial');
        Route::post('liberar', 'CierreDiarioController@liberar')
            ->name('cierreDiario.liberar');
    });
    Route::resource('cierreDiario', 'CierreDiarioController')->only(['index']);
// ------------------------------------------------------------------
// ------------------------------------------------------------------
//  Description: Rutas para Comprobantes Contables
// ------------------------------------------------------------------
    Route::prefix('comprobantesContables')->group(function () {
        Route::get('/', 'ComprobantesContablesController@index')
            ->name('comprobantesContables.index');
        Route::get('lista', 'ComprobantesContablesController@lista')
            ->name('comprobantesContables.lista');
        Route::get('fecha', 'ComprobantesContablesController@fecha')
            ->name('comprobantesContables.fecha');
        Route::post('alinear-fecha', 'ComprobantesContablesController@alinearFecha')
            ->name('comprobantesContables.alinearFecha');
        Route::get('codigos-contables', 'ComprobantesContablesController@codigosContables')
            ->name('comprobantesContables.codigosContables');
        Route::get('cuentas-auxiliares', 'ComprobantesContablesController@cuentasAuxiliares')
            ->name('comprobantesContables.cuentasAuxiliares');
        Route::post('ingresar', 'ComprobantesContablesController@ingresar')
            ->name('comprobantesContables.ingresar');
        Route::get('{id}', 'ComprobantesContablesController@ver')
            ->name('comprobantesContables.ver');
        Route::post('{id}/autorizar', 'ComprobantesContablesController@autorizar')
            ->name('comprobantesContables.autorizar');
        Route::post('{id}/negar', 'ComprobantesContablesController@negar')
            ->name('comprobantesContables.negar');
    });

});

route::get('mail2', function () {
//    dd("test");
    $mail = new \App\Mail\sendMasiveMail("luepow@hotmail.com");

    Mail::to("luepow@hotmail.com")->send($mail);
    return $mail->render();

});



