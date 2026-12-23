<?php

namespace App\Http\Controllers\API;

use App\Extentions\BloombergApi;
use App\Extentions\UCIRest;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ApiController extends Controller
{
    public function getIsinInfo(Request $request)
    {

        if ($request->header('Authorization') != env('APIKEY', '123456')) {
            throw new \Exception(ERR_APIKEY, CERR_APIKEY);
        }

        $validator = Validator::make($request->all(), [
            'isin' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'data' => $validator->errors(),
            ]);
        }


        if (!is_null($request->isin)) {
            if (strpos($request->isin, ",") !== false) {
                return BloombergApi::getISINArray($request->isin);
            } else {
                return BloombergApi::getISIN($request->isin);
            }
        }
    }


    public function transferInternal(Request $request)
    {
        $respuesta = [];

        try {

            if ($request->header('x-api-key') !=  env('APIKEY_CORE'))
                throw new \Exception("Usted no tiene permisos para ejecurtar esta accion");


            $validator = Validator::make($request->all(), [
                'origen' => ['required'],
                'destino' => ['required'],
                'monto' => ['required', 'numeric', 'min:1'],
                'descripcion' => ['required', 'string'],
            ]);

            if ($validator->fails())
                throw new \Exception($validator->errors()->first());

            $respuesta['ok'] = true;
            $respuesta['response'] = UCIRest::makeInternalTransfer($request->origen, $request->destino, $request->monto, $request->descripcion);

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }
        return response()->json($respuesta);
    }


    public function requestTransferInternal(Request $request)
    {
        $respuesta = [];

        try {

            if ($request->header('x-api-key') != env('APIKEY_CORE'))
                throw new \Exception("Usted no tiene permisos para ejecurtar esta accion");


            $validator = Validator::make($request->all(), [
                'origen' => ['required'],
                'destino' => ['required'],
                'monto' => ['required', 'numeric', 'min:1'],
                'descripcion' => ['required', 'string'],
            ]);

            if ($validator->fails())
                throw new \Exception($validator->errors()->first());

            $respuesta['ok'] = true;
            $respuesta['response'] = UCIRest::makeRequestInternal($request->origen, $request->destino, $request->monto, $request->descripcion);

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }
        return response()->json($respuesta);
    }


    public function transferInternalvalidate(Request $request)
    {
        $respuesta = [];

        try {

            if ($request->header('x-api-key') !=  env('APIKEY_CORE'))
                throw new \Exception("Usted no tiene permisos para ejecurtar esta accion");


            $validator = Validator::make($request->all(), [
                'codigo' => ['required'],
            ]);

            if ($validator->fails())
                throw new \Exception($validator->errors()->first());

            $respuesta['ok'] = true;
            $respuesta['response'] = UCIRest::validateInternalTransfer($request->codigo);

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }
        return response()->json($respuesta);
    }

    public function NotaDebito(Request $request)
    {
        $respuesta = [];

        try {

            if ($request->header('x-api-key') !=  env('APIKEY_CORE'))
                throw new \Exception("Usted no tiene permisos para ejecurtar esta accion");


            $validator = Validator::make($request->all(), [
                'codigo' => ['required'],
            ]);

            if ($validator->fails())
                throw new \Exception($validator->errors()->first());

            $respuesta['ok'] = true;
            $respuesta['response'] = UCIRest::nota_debito($request->codigo);

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }
        return response()->json($respuesta);
    }

    public function NotaCredito(Request $request)
    {
        $respuesta = [];

        try {

            if ($request->header('x-api-key') !=  env('APIKEY_CORE'))
                throw new \Exception("Usted no tiene permisos para ejecurtar esta accion");


            $validator = Validator::make($request->all(), [
                'codigo' => ['required'],
            ]);

            if ($validator->fails())
                throw new \Exception($validator->errors()->first());

            $respuesta['ok'] = true;
            $respuesta['response'] = UCIRest::nota_credito($request->codigo);

        } catch (\Exception $e) {
            $respuesta['ok'] = false;
            $respuesta['error'] = $e->getMessage();
        }
        return response()->json($respuesta);
    }



}
