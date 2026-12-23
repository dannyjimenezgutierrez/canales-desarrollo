<?php

use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('compra', ['uses' => 'TransactionsController@trx']);
Route::post('reverso', ['uses' => 'TransactionsController@trx']);

Route::post('isin', ['uses' => 'API\ApiController@getIsinInfo']);
Route::post('interfransf', ['uses' => 'API\ApiController@transferInternal']);
Route::post('requestInter', ['uses' => 'API\ApiController@requestTransferInternal']);
Route::post('valfransf', ['uses' => 'API\ApiController@transferInternalvalidate']);

Route::post('NotaDebito', ['uses' => 'API\ApiController@NotaDebito']);
Route::post('NotaCredito', ['uses' => 'API\ApiController@NotaCredito']);

Route::post('recarga_automatica', ['uses' => 'TarjetasPrepagadasController@recarga_automatica']);



