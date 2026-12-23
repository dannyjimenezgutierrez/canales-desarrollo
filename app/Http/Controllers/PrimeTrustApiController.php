<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\prime_trust_asset_deposit_trasaction;
use App\Models\prime_trust_asset_disbursement_trasaction;
use App\Models\prime_trust_asset_internal_trasaction;
use App\Models\prime_trust_assets_trasactions;
use App\Models\prime_trust_cash_internal_trasaction;
use App\Models\prime_trust_crypto_assets;
use App\Models\prime_trust_crypto_tranfer_method;
use App\Models\prime_trust_contact_exception;
use App\Models\prime_trust_contact_kyc_exception;
use App\Models\prime_trust_deposit_references_cash;
use App\Models\prime_trust_file_contacts;
use App\Models\prime_trust_contacts;
use App\Models\prime_trust_deposit_trasaction;
use App\Models\prime_trust_trade_trasaction;
use App\Models\prime_trust_external_trasaction;
use App\Models\prime_trust_cash_trasaction;
use App\Models\prime_trust_webhook_logs;
use Illuminate\Http\Request;

class PrimeTrustApiController extends Controller
{

    public function webhookHandler($id, Request $request)
    {

        try {
            $respuesta = json_decode($request->getContent(), true);//Inicialmente se guarda el contenido del webhook y el contenido del mismo
            $log = new prime_trust_webhook_logs();
            $log->contact_id = $id;
            $log->resource_type = $respuesta['resource-type'];
            $log->respuesta = $request->getContent();
            $log->save();
            $status = 'Webhook No creado para ' . $respuesta['resource-type'];
            switch ($respuesta['resource-type']) {
                case 'kyc_document_checks':
                    if ($respuesta['action'] != 'create')
                        $status = $this->kyc_document_check($respuesta['resource-id'], $id);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'contacts':
                case 'contact':
                    if ($respuesta['action'] != 'create')
                        $status = $this->contact($respuesta['resource-id'], $id);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'accounts':
                    if ($respuesta['action'] != 'create')
                        $status = $this->accounts($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'funds_transfers':
                    if ($respuesta['action'] != 'create')
                        $status = $this->funds_tranfer($id, $respuesta['resource-id'], $respuesta['account_id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'account_cash_transfers':
                    if ($respuesta['action'] != 'create')
                        $status = $this->account_cash_transfers($id, $respuesta['resource-id'], $respuesta['account_id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'disbursement_authorizations':
                    if ($respuesta['action'] != 'create')
                        $status = $this->disbursement_authorizations($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'disbursements':
                    if ($respuesta['action'] != 'create')
                        $status = $this->disbursements($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'trades':
                    if ($respuesta['action'] != 'create')
                        $status = $this->trades($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'internal_asset_transfers':
                    if ($respuesta['action'] != 'create')
                        $status = $this->internal_asset_transfers($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'asset_transfers':
                    if ($respuesta['action'] != 'create')
                        $status = $this->asset_transfers($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
                case 'cip_checks':
                    $status = $this->cip_checks($id, $respuesta['resource-id']);
                    break;
                case 'sub_asset_transfers':
                    if ($respuesta['action'] != 'create')
                        $status = $this->sub_asset_transfers($id, $respuesta['resource-id']);
                    else {
                        $status = $respuesta['resource-type'] . ' creation';
                    }
                    break;
            }
            $log->status = $status;
            $log->save();
        } catch (\Exception $e) {
            dd($e->getMessage());
        }
    }

    private function kyc_document_check($id_resource, $id_contact)
    {
        try {
            $contact = prime_trust_contacts::select('id')->where('contact_id', '=', $id_contact)->first();

            if (!isset($contact))
                throw new \Exception('No se encontró al usuario');

            $document_uploaded = prime_trust_file_contacts::where('kyc_check_id', '=', $id_resource)->where('contact_id', '=', $contact->id)->first();

            if (!isset($document_uploaded))
                throw new \Exception('No se encontró el documento solicitado');


            $response = Utils::curl(('/v2/kyc-document-checks/'. $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }


            if ($document_uploaded->file_check != $response['data']['attributes']['status']) {
                $document_uploaded->file_check = $response['data']['attributes']['status'];
                $document_uploaded->save();
            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function contact($id_resource, $id_contact)
    {
        try {

            $response = Utils::curl(('/v2/contacts/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $contact = prime_trust_contacts::select('*')->where('contact_id', '=', $id_resource)->first();

            if (!isset($contact))
                throw new \Exception('No se encontró al usuario');

            //Llamada a la api de cuenta
            $response2 = Utils::curl(('/v2/accounts/' . $contact->account_id),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            //Pregunto si los 3 campos de identidad estan true para luego preguntar si la cuenta esta opened
            if ($response['data']['attributes']['identity-confirmed'] && $response['data']['attributes']['identity-documents-verified'] && $response['data']['attributes']['aml-cleared'] ) {

                switch ($response2['data']['attributes']['status']){
                    case 'opened':
                        if ($contact->status != 5) {
                            $contact->status = 5;
                            $contact->save();
                            //Creacion de referencias US y Externa wire
                        }
                        $this->createReferences($contact);
                        break;
                    case 'closed':
                        $contact->status = 7;
                        $contact->cpbn_cod_cli = null;
                        $contact->save();
                        break;
                }

            }

            switch ($response['data']['attributes']['aml-cleared']) {
                case false:
                    break;

                case true:
                    $contact->aml_cleared = 1;
                    $contact->save();
                    break;

            }

            switch ($response['data']['attributes']['cip-cleared']) {

                case false:
                    break;

                case true:
                    $contact->cip_cleared = 1;
                    $contact->save();
                    break;

            }

            $kyc_exceptions = prime_trust_contact_kyc_exception::where('contact_id','=',$id_resource)->get();
            $exceptions = $response['data']['attributes']['kyc-required-actions'];

            //Inicialmente debo revisar si las que tengo aun siguen siendo validas
            foreach ($kyc_exceptions as $exep){
                //Coloco una flag para saber que no se a encontrado un match
                $flag = true;
                foreach ($exceptions as $exp){
                    //Si se encuentra un match, entonces no se borra
                    if ($exp['code'] == $exep->exception){
                        $flag = false;
                    }
                }
                if ($flag){
                    $exep->delete();
                }
            }

            $kyc_exceptions = prime_trust_contact_kyc_exception::where('contact_id','=',$id_resource)->get();

            //Ahora reviso si las que estan en el kyc-required, ya estan guardadas, si no lo estan hay que guardar
            foreach ($exceptions as $exep){
                //Coloco una flag para saber que no se a encontrado un match
                $flag = true;
                foreach ($kyc_exceptions as $exp){
                    if ($exp->exception == $exep['code']){
                        $flag = false;
                    }
                }
                if ($flag){
                    $newExp = new prime_trust_contact_kyc_exception();
                    $newExp->exception = $exep['code'];
                    $newExp->description = $exep['description'];
                    $newExp->contact_id = $id_resource;
                    $newExp->save();
                }
            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }


    private function funds_tranfer($id_contact, $id_resource, $id_account)
    {
        try {
            $contact = prime_trust_contacts::where('contact_id', '=', $id_contact)->where('account_id', '=', $id_account)->first();

            if (!isset($contact))
                throw new \Exception('No se encontro el contacto indicado');

            $response = Utils::curl(('/v2/funds-transfers/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }


            $transaction = prime_trust_deposit_trasaction::where('funds_tranfer_id', '=', $response['data']['id'])->where('contact_id', '=', $contact->contact_id)->first();

            $external_deposit = prime_trust_external_trasaction::where('funds_tranfer_outgoing_id', '=', $id_resource)->first();

            if (!isset($transaction) && !isset($external_deposit)) {
                if ($response['data']['attributes']['status']) {
                    $transaction = prime_trust_deposit_trasaction::where('funds_tranfer_id','=',$response['data']['id'])->first();

                    if (!isset($transaction)){
                        //Busqueda del contribution ID
                        $response2 = Utils::curl(($response['data']['relationships']['contribution']['links']['related']),'GET',null,[]);

                        if (!isset($response2['data'])) {
                            if (isset($response2['errors']))
                                throw new \Exception($response2['errors'][0]['detail']);
                            else{
                                throw new \Exception($response2['message']);
                            }
                        }

                        $transaction = new prime_trust_deposit_trasaction();
                        $transaction->contact_id = $contact->contact_id;
                        $transaction->account_id = $contact->account_id;
                        $transaction->funds_tranfer_id = $response['data']['id'];
                        $transaction->reference = $response['data']['attributes']['reference'];
                        $transaction->type = $response['data']['attributes']['funds-transfer-type'];
                        $transaction->status = $response['data']['attributes']['status'];
                        $transaction->amount = $response['data']['attributes']['amount'];
                        $transaction->currency = $response['data']['attributes']['currency-type'];
                        $transaction->contribution_id = $response2['data']['id'];
                        $transaction->contribution_id = $response2['data']['id'];
                        $transaction->save();

                    }else{
                        $transaction->status = $response['data']['attributes']['status'];
                        $transaction->save();
                    }

                    $trx = prime_trust_cash_trasaction::where('trx_type','=',1)->where('trx_id','=',$transaction->id)->first();

                    if (!isset($trx)){


                    $trx = new prime_trust_cash_trasaction();
                    $trx->trx_id = $transaction->id;
                    $trx->trx_type = 1;
                    $trx->trx_contact = $contact->contact_id;
                    $trx->trx_amount = $transaction->amount;
                    $trx->trx_account_number = $contact->account_number;
                    $trx->trx_currency = $transaction->currency;
                    $trx->trx_status = $transaction->status;
                    $trx->save();


                    }else{
                        $trx->trx_status = $transaction->status;
                        $trx->save();
                    }
//
//                    $cobroCom = Utils::montoComisionPrimeTrust(($response['data']['attributes']['funds-transfer-type'] == 'wire'? 'wire-domestic-in': ($response['data']['attributes']['funds-transfer-type'] == 'ach'?'ach-in': 'wire-int-in')),$transaction->amount);
//
//                    if ($cobroCom['ok'] == false)
//                        throw new \Exception($cobroCom['message']);

                    //Comprobación de que siga teniendo el saldo disponible
//                    $saldoPrime = PrimeTrustController::balanceFromAccount($contact, 'cash');
//
//                    $usd = [];
//                    foreach ($saldoPrime as $saldo) {
//
//                        if ($saldo['moneda'] == 'USD') {
//                            $usd = [
//                                'monto' => $saldo['monto'],
//                                'moneda' => $saldo['moneda'],
//                            ];
//                            break;
//                        }
//                    }
//
////                    if ($cobroCom['monto'] > $usd['monto']){
////                        $transaction->comision = $usd['monto'];
////                    }else{
////                        $transaction->comision = $cobroCom['comisionCB'];
////                    }
//                    $transaction->save();
//
//                    $cobroCom = Utils::cobrarComisionPrimeTrust($contact,$transaction,$trx->id);

//                    if ($cobroCom['ok'] == false)
//                        throw new \Exception($cobroCom['message']);

                }
            } else if (isset($transaction) && $response['data']['attributes']['status'] != $transaction->status && !isset($external_deposit)) {

                $trx = prime_trust_cash_trasaction::where('trx_type', 1)->where('trx_id', $transaction->id)->first();
                $trx->trx_status = $response['data']['attributes']['status'];
                $trx->save();

                $transaction->status = $response['data']['attributes']['status'];
                $transaction->save();
            }

            return 'Ejecutado';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function account_cash_transfers($id_contact, $id_resource, $id_account)
    {

        try {

            $response = Utils::curl(('/v2/account-cash-transfers/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $resource = prime_trust_cash_internal_trasaction::where('cash_tranfer_id', '=', $id_resource)->first();

            //Si la transaccion esta registrada en el sistema, entonces reviso cambio de estatus
            if (isset($resource)) {
                if ($resource->status != $response['data']['attributes']['status']) {
                    $resource->status = $response['data']['attributes']['status'];
                    $resource->save();
                }

                $trx = prime_trust_cash_trasaction::where('trx_id', $resource->id)->where('trx_type',2)->first();
                if (isset($trx)) {
                    $trx->trx_status = $response['data']['attributes']['status'];
                    $trx->save();
                }

            } else {
                $resource = new prime_trust_cash_internal_trasaction();
                $resource->cash_tranfer_id = $id_resource;
                $resource->from_account_id = str_replace('/v2/accounts/', '', $response['data']['relationships']['from-account']['links']['related']);
                $resource->to_account_id = str_replace('/v2/accounts/', '', $response['data']['relationships']['to-account']['links']['related']);
                $resource->status = $response['data']['attributes']['status'];
                $resource->amount = $response['data']['attributes']['amount'];
                $resource->currency = $response['data']['attributes']['currency-type'];
                $resource->save();

                $trx = new prime_trust_cash_trasaction();
                $trx->trx_id = $resource->id;
                $trx->trx_type = 2;
                $trx->trx_contact = 'CONTACTO EXTERNO PRIME';
                $trx->trx_amount = $resource->amount;
                $trx->trx_account_number = 'NUMERO DE CUENTA EXTERNO PRIME';
                $trx->trx_currency = $resource->currency;
                $trx->trx_status = $resource->status;
                $trx->save();


            }
            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }


    private function disbursement_authorizations($id_contact, $id_resource)
    {
        try {

            $trx = prime_trust_external_trasaction::where('authorization_id', '=', $id_resource)->first();

            if (!isset($trx)) {
                throw new \Exception('No se encontro una transacción con esa autorización');
            }

            $response = Utils::curl(('/v2/disbursement-authorizations/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            if ($trx->authorization_status != $response['data']['attributes']['status']) {
                $trx->authorization_status = $response['data']['attributes']['status'];
                $trx->save();
            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function disbursements($id_contact, $id_resource)
    {

        try {

            $disbursement = prime_trust_external_trasaction::where('disbursements_id', '=', $id_resource)->where('contact_id', '=', $id_contact)->first();

            if (!isset($disbursement)) {
                throw new \Exception('No existe una transacción externa con estas caracteristicas');
            } else {

                $response = Utils::curl(('/v2/disbursements/' . $id_resource),'GET',null,[]);

                if (!isset($response['data'])) {
                    if (isset($response['errors']))
                        throw new \Exception($response['errors'][0]['detail']);
                    else{
                        throw new \Exception($response['message']);
                    }
                }

                $disbursement->status = $response['data']['attributes']['status'];
                $disbursement->save();


                $trx = prime_trust_cash_trasaction::where('trx_type', 3)->where('trx_id', $disbursement->id)->first();
                $trx->trx_status = $response['data']['attributes']['status'];
                $trx->save();
            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function trades($id_contact, $id_resource)
    {

        try {

            $response = Utils::curl(('/v2/trades/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $quote_id = str_replace('/v2/quotes/', '', $response['data']['relationships']['quote']['links']['related']);

            $trade = prime_trust_trade_trasaction::where('quote_execute_id', '=', $quote_id)->first();

            $reference = prime_trust_assets_trasactions::where('trx_quotes_id',$trade->id)->whereIn('trx_quotes_type',[4,5])->first();

            if (!isset($trade)) {
                throw new \Exception('No se encontró la transacción indicada');
            }

            if ($trade->status != $response['data']['attributes']['status']) {
                $trade->status = $response['data']['attributes']['status'];
                $trade->save();

                $reference->trx_quotes_status = $response['data']['attributes']['status'];
                $trade->save();
            }

            return 'Ejecutado';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function internal_asset_transfers($id_contacto, $id_resource)
    {

        try {

            $internal = prime_trust_asset_internal_trasaction::where('internal_asset_id', '=', $id_resource)->first();

            if (!isset($internal))
                throw new \Exception('No se tiene registro de la transferencia');

            $response = Utils::curl(('/v2/internal-asset-transfers/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $from = str_replace('/v2/accounts/', '', $response['data']['relationships']['from-account']['links']['related']);

            $to = str_replace('/v2/accounts/', '', $response['data']['relationships']['to-account']['links']['related']);

            $contactoEmisor = prime_trust_contacts::select('account_id', 'contact_id')->where('account_id', '=', $from)->first();
            $contactoReceptor = prime_trust_contacts::select('account_id', 'contact_id')->where('account_id', '=', $to)->first();

            if ($internal->status != $response['data']['attributes']['status']) {
                $internal->status = $response['data']['attributes']['status'];

                $trx_quotes = prime_trust_assets_trasactions::where('trx_quotes_type', 2)->where('trx_quotes_id', $internal->id)->first();
                if (isset($trx_quotes)) {
                    $trx_quotes->trx_quotes_status = $internal->status;
                    $trx_quotes->save();

                } else {

                    $crypto = prime_trust_crypto_assets::where('asset_id',$internal->asset_id)->first();

                    if (!isset($crypto))
                        throw new \Exception('Crypto no encontrada');

                    $trx_quotes = new prime_trust_assets_trasactions();
                    $trx_quotes->trx_quotes_type = 2;
                    $trx_quotes->trx_quotes_id = $internal->id;
                    $trx_quotes->trx_quotes_contact = $internal->acount_id_emisor;
                    $trx_quotes->trx_quotes_amount = $internal->amount;
                    $trx_quotes->trx_quotes_w_a = $internal->acount_id_emisor;
                    $trx_quotes->trx_quotes_asset_type = $crypto->asset_type;
                    $trx_quotes->trx_quotes_status = $internal->status;
                    $trx_quotes->save();
                }


            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function asset_transfers($id_contact, $id_resource)
    {
        try {

            $contact = prime_trust_contacts::where('contact_id', '=', $id_contact)->first();

            if (!isset($contact)) {
                throw new \Exception('Usuario no encontrado');
            }

            $response = Utils::curl(('/v2/asset-transfers/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $method_id = str_replace('/v2/asset-transfer-methods/', '', $response['data']['relationships']['asset-transfer-method']['links']['related']);

            $externa = prime_trust_asset_disbursement_trasaction::where('tranfer_method_id', '=', $method_id)->where('asset_transfer_id', '=', $id_resource)->first();
            $asset = str_replace('/v2/assets/', '', $response['data']['relationships']['asset']['links']['related']);
            $crypto = prime_trust_crypto_assets::where('asset_id',$asset)->first();
            if (!isset($crypto))
                throw new \Exception('Crypto no encontrada');

            if (!isset($externa)) {
                $deposit = prime_trust_asset_deposit_trasaction::where('asset_transfers', '=', $id_resource)->first();

                if (!isset($deposit)) {

                    $deposit = new prime_trust_asset_deposit_trasaction();
                    $deposit->asset_transfers = $id_resource;
                    $deposit->tranfer_method_id = $method_id;
                    $deposit->contact_id = $contact->contact_id;
                    $deposit->account_id = $contact->account_id;
                    $deposit->amount = $response['data']['attributes']['unit-count'];
                    $deposit->status = $response['data']['attributes']['status'];
                    $deposit->pagado = 0;
                    $deposit->save();


                    $trx_quotes = new prime_trust_assets_trasactions();
                    $trx_quotes->trx_quotes_type = 1;
                    $trx_quotes->trx_quotes_id = $deposit->id;
                    $trx_quotes->trx_quotes_contact = $id_contact;
                    $trx_quotes->trx_quotes_amount = $deposit->amount;
                    $trx_quotes->trx_quotes_w_a = $deposit->account_id;
                    $trx_quotes->trx_quotes_status = $deposit->status;
                    $trx_quotes->trx_quotes_asset_type = $crypto->asset_type;
                    $trx_quotes->save();


                } else if ($deposit->status != $response['data']['attributes']['status']) {
                    $deposit->status = $response['data']['attributes']['status'];
                    $deposit->save();


                    $trx_quotes = prime_trust_assets_trasactions::where('trx_quotes_type', 3)->where('trx_quotes_id', $deposit->id)->first();
                    if (isset($trx_quotes)) {
                        if ($trx_quotes->trx_quotes_status != $response['data']['attributes']['status']) {
                            $trx_quotes->trx_quotes_status = $response['data']['attributes']['status'];
                            $trx_quotes->save();
                        }

                    } else {

                        $m = prime_trust_crypto_tranfer_method::where('tranfer_method_id', $deposit->tranfer_method_id)->first();

                        $trx_quotes = new prime_trust_assets_trasactions();
                        $trx_quotes->trx_quotes_type = 1;
                        $trx_quotes->trx_quotes_id = $deposit->id;
                        $trx_quotes->trx_quotes_contact = $id_contact;
                        $trx_quotes->trx_quotes_amount = $deposit->amount;
                        if (!isset($m)) {
                            $trx_quotes->trx_quotes_w_a = $m->wallet_address;
                        } else {
                            $trx_quotes->trx_quotes_w_a = 'CUENTA EXTERNA';
                        }
                        $trx_quotes->trx_quotes_status = $response['data']['attributes']['status'];
                        $trx_quotes->trx_quotes_asset_type = $crypto->asset_type;
                        $trx_quotes->save();

                    }
                }


            } else {
                $externa->status = $response['data']['attributes']['status'];

                $trx_quotes = prime_trust_assets_trasactions::where('trx_quotes_type', 3)->where('trx_quotes_id', $externa->id)->first();
                if (isset($trx_quotes)) {
                    if ($trx_quotes->trx_quotes_status != $response['data']['attributes']['status']) {
                        $trx_quotes->trx_quotes_status = $response['data']['attributes']['status'];
                        $trx_quotes->save();
                    }

                } else {

                    $crypto = prime_trust_crypto_assets::where('asset_type',$externa->asset_transfer_type)->first();
                    if (!isset($crypto))
                        throw new \Exception('Crypto no encontrada');

                    $m = prime_trust_crypto_tranfer_method::where('tranfer_method_id', $externa->id)->first();

                    $trx_quotes = new prime_trust_assets_trasactions();
                    $trx_quotes->trx_quotes_type = 3;
                    $trx_quotes->trx_quotes_id = $externa->id;
                    $trx_quotes->trx_quotes_contact = $id_contact;
                    $trx_quotes->trx_quotes_amount = $externa->id;
                    if (!isset($m)) {
                        $trx_quotes->trx_quotes_w_a = $m->wallet_address;
                    } else {
                        $trx_quotes->trx_quotes_w_a = 'CUENTA EXTERNA';
                    }
                    $trx_quotes->trx_quotes_asset_type = $crypto->asset_type;
                    $trx_quotes->trx_quotes_status = $response['data']['attributes']['status'];
                    $trx_quotes->save();

                }


                $externa->save();
            }

            return 'Ejecutada';

        } catch (\Exception $e) {
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function accounts($id_contact, $id_resource)
    {
        try{
            $contacts = prime_trust_contacts::where('account_id','=',$id_resource)->get();

            if (!isset($contacts)){
                  throw new \Exception('No se encontró ningun usuario que tenga esta cuenta');
            }

            $response = Utils::curl(('/v2/accounts/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            foreach ($contacts as $contact) {
                switch ($response['data']['attributes']['status']) {
                    case 'opened':
                        if ($contact->status != 5) {
                            $contact->status = 5;
                            $contact->save();
                            //Creacion de referencias US y Externa wire
                            $this->createReferences($contact);
                        }
                        break;

                    case 'closed':
                        $contact->status = 7;
                        $contact->cpbn_cod_cli = null;
                        $contact->save();
                        break;

                }
            }
            return 'Ejecutada';


        }catch (\Exception $e){
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }

    private function cip_checks($id_contact, $id_resource)
    {
        try{
            $contact = prime_trust_contacts::where('contact_id', '=', $id_contact)->first();

            if (!isset($contact)) {
                throw new \Exception('No se encontró el usuario solicitado');
            }

            $response = Utils::curl(('/v2/cip-checks/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            //Busco las excepciones del contacto
            $exceptionRegistered = prime_trust_contact_exception::where('contact_id','=',$id_contact)->get();

            //Si ya hay excepciones, pero la cantidad es menor que las que hay actualmente, hay que buscar las que se eliminaron
            if (count($exceptionRegistered) > count($response['data']['attributes']['exceptions'])){
                foreach ($exceptionRegistered as $exep){
                    //Coloco una flag para saber que no se a encontrado un match
                    $flag = true;
                    foreach ($response['data']['attributes']['exceptions'] as $exp){
                        //Si se encuentra un match, entonces no se borra
                        if ($exp == $exep->exeption){
                            $flag = false;
                        }
                    }

                    if ($flag){
                        $exep->delete();
                    }

                }
            }

            if (count($response['data']['attributes']['exceptions']) > 0) {
                foreach ($response['data']['attributes']['exceptions'] as $exception) {
                    $flag = true;
                    foreach ($exceptionRegistered as $exp) {
                        if ($exp->exception == $exception) {
                            $flag = false;
                        }
                    }
                    if ($flag) {
                        $row = new prime_trust_contact_exception();
                        $row->contact_id = $id_contact;
                        $row->exception = $exception;

                        switch ($exception) {
                            case 'address_auto_check_failed' :
                                $row->description = 'The address provided by the user could not be validated, please update the address of the contact.';
                                break;
                            case 'address_manual_check_failed' :
                                $row->description = "Failed to manually validate the address provided by the user, please update the contact's address.";
                                break;
                            case 'manual_review_required' :
                                $row->description = 'Ocurrió un error tecnico en el procesado de la información, el equipo tecnico de Prime Trust revisará manualmente la información proporcionada.';
                                break;
                            case 'date_of_birth_auto_check_failed' :
                                $row->description = 'A technical error occurred in the processing of the information, the Prime Trust technical team will manually review the information provided.';
                                break;
                            case 'deceased_auto_check_failed' :
                                $row->description = "Death check failed, please update the contact's date of birth.";
                                break;
                            case 'name_auto_check_failed' :
                                $row->description = 'No se pudo validar el nombre proporcionado por el usuario, actualice el nombre del contacto.';
                                break;
                            case 'name_and_address_auto_check_failed' :
                                $row->description = "The name and address information could not be validated, please update the contact's name and address.";
                                break;
                            case 'Tax_id_number_auto_check_failed' :
                                $row->description = "The Tax ID provided by the user could not be validated, please update the contact's Tax ID.";
                                break;
                            case 'Tax_id_number_manual_check_failed' :
                                $row->description = "Could not manually validate the Tax ID provided by the user, please update the contact's Tax ID.";
                                break;
                        }
                        $row->save();
                    }
                }
            }
            return 'Ejecutada';
        }catch (\Exception $e){
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }


    private function createReferences($contact){
        if (!isset($contact)) {
            throw new \Exception('No se encontró al usuario');
        }

        //Busqueda de si tiene una referencia activa
        $deposito = prime_trust_deposit_references_cash::where('contact_id','=',$contact->contact_id)->first();

        if (!isset($deposito)) {
            $attributes['contact-email'] = $contact->email;
            $attributes['contact-name'] = $contact->name;
            $attributes['account-id'] = $contact->account_id;

            $body['type'] = "contact-funds-transfer-references";
            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl(('/v2/contact-funds-transfer-references'), 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }


            $deposito = new prime_trust_deposit_references_cash();

            $deposito->reference_id = $response['data']['id'];
            $deposito->reference = $response['data']['attributes']['reference'];
            $deposito->contact_id = $contact->contact_id;
            $deposito->account_id = $contact->account_id;
            $deposito->type = 'wire';
            $deposito->tranfer_type = 'I';
            $deposito->wire_instruction = json_encode($response['data']['attributes']['wire-instructions']);
            $deposito->save();

            $international = new prime_trust_deposit_references_cash();
            $international->reference_id = $response['data']['id'];
            $international->reference = $response['data']['attributes']['reference'];
            $international->contact_id = $contact->contact_id;
            $international->account_id = $contact->account_id;
            $international->type = 'wire';
            $international->tranfer_type = 'E';
            $international->wire_instruction = json_encode($response['data']['attributes']['wire-instructions-intl']);
            $international->save();

            //Creacion del ACH push transfer method (instrucciones de ACH)
            $attributes= [];
            $attributes['contact-id'] = $contact->contact_id;
            $attributes['account-id'] = $contact->account_id;
            $attributes['transfer-types'] = ['ach'];

            $body['type'] = "push-transfer-methods";
            $body['attributes'] = $attributes;

            $data['data'] = $body;

            $header['Content-Type'] = 'application/json';

            $response = Utils::curl(('/v2/push-transfer-methods'), 'POST', json_encode($data), $header);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else {
                    throw new \Exception($response['message']);
                }
            }

            $international = new prime_trust_deposit_references_cash();
            $international->reference_id = $response['data']['id'];
            $international->contact_id = $response['data']['attributes']['contact-id'];
            $international->account_id = $response['data']['attributes']['account-id'];
            $international->type = 'ach';
            $international->tranfer_type = 'I';
            $international->wire_instruction = json_encode($response['data']['attributes']['push-instructions']);
            $international->save();
        }
    }

    private function sub_asset_transfers($id_contact, $id_resource)
    {
        try{
            $contact = prime_trust_contacts::where('contact_id', '=', $id_contact)->first();

            if (!isset($contact)) {
                throw new \Exception('No se encontró el usuario solicitado');
            }

            $response = Utils::curl(('/v2/sub-asset-transfers/' . $id_resource),'GET',null,[]);

            if (!isset($response['data'])) {
                if (isset($response['errors']))
                    throw new \Exception($response['errors'][0]['detail']);
                else{
                    throw new \Exception($response['message']);
                }
            }

            $internal = prime_trust_asset_internal_trasaction::where('internal_asset_id',$id_resource)->first();

            if (!isset($internal)) {
                throw new \Exception('No se encontró el usuario solicitado');
            }

            $internal->status = $response['data']['attributes']['status'];
            $internal->save();

            $trx_quotes = prime_trust_assets_trasactions::where('trx_quotes_type', 2)->where('trx_quotes_id', $internal->id)->first();
            if (isset($trx_quotes)) {
                $trx_quotes->trx_quotes_status = $internal->status;
                $trx_quotes->save();
            }else{
                throw new \Exception('No se encontró el la referencia en la tabla de asset trasactions');
            }

            return 'Ejecutada';
        }catch (\Exception $e){
            return $e->getLine() . '  |  ' . $e->getMessage();
        }
    }
}
