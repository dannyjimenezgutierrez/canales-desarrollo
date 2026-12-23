<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Models\TasaCambioDiaria;
use App\Services\CambioTasaService;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class CambioTasaController extends Controller
{
    public $modulo = 'CambioTasa';

    private $cambioTasaService;

    private $userNames = [];

    public function __construct(CambioTasaService $cambioTasaService)
    {
        $this->cambioTasaService = $cambioTasaService;
    }

    public function index()
    {
        try {
            $title = 'Cambio de tasa diaria';
            $description = 'Registro de la cotización oficial a aplicar';
            $user = Auth::user();

            Utils::MakeLog(
                $this->modulo,
                'Ingreso al módulo',
                'Ingreso al módulo de cambio de tasa diaria',
                $user->id
            );

            return view('mods.cambio_tasa.index', compact('title', 'description', 'user'));
        } catch (\Exception $exception) {
            $this->logFailure('Error ingreso al módulo', $exception);

            return response('En estos momentos no puede ingresar al modulo.', 500);
        }
    }

    public function vigentes()
    {
        try {
            return response()->json([
                'ok' => true,
                'tasas' => $this->cambioTasaService->listOfficialRates(),
            ]);
        } catch (\Exception $exception) {
            $this->logFailure('Error al consultar tasas vigentes', $exception);

            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    public function records()
    {
        try {
            return DataTables::of(TasaCambioDiaria::query())
                ->addColumn('usuario_nombre', function ($row) {
                    return $this->resolveUserName($row->usuario_id);
                })
                ->editColumn('created_at', function ($row) {
                    return $this->formatCreatedAt($row);
                })
                ->make(true);
        } catch (\Exception $exception) {
            $this->logFailure('Error al consultar el historial', $exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        try {
            $rates = $this->ratesWithValue($request->input('tasas', []));
            $validator = $this->makeRateValidator($rates);
            if ($validator->fails()) {
                return $this->validationResponse($validator);
            }

            $imageError = $this->investingImageError($request);
            if ($imageError !== null) {
                return $imageError;
            }

            $result = $this->cambioTasaService->registerDailyRates(
                $rates,
                $user->id,
                $this->investingImage($request)
            );
            $this->logRegistration($result);

            return response()->json($result, $result['ok'] ? 200 : 422);
        } catch (\Exception $exception) {
            $this->logFailure('Error al registrar la tasa diaria', $exception);

            return response()->json([
                'ok' => false,
                'message' => $exception->getMessage(),
            ], 500);
        }
    }

    private function ratesWithValue($rates)
    {
        $completedRates = [];
        foreach ($rates as $rate) {
            $appliedRate = str_replace(',', '', trim((string) ($rate['cotizacion_aplicar'] ?? '')));
            if ($appliedRate === '') {
                continue;
            }
            $rate['cotizacion_aplicar'] = $appliedRate;
            $completedRates[] = $rate;
        }

        return $completedRates;
    }

    private function makeRateValidator(array $rates)
    {
        return Validator::make(
            ['tasas' => $rates],
            [
                'tasas' => 'required|array|min:1',
                'tasas.*.moneda' => 'required|string|size:3',
                'tasas.*.cpersona_compania' => 'required',
                'tasas.*.smoneda_tipo_cambio' => 'required',
                'tasas.*.cotizacion_aplicar' => ['required', 'regex:/^\d{1,6}(\.\d{1,6})?$/', 'numeric', 'gt:0'],
            ],
            [
                'tasas.required' => 'Indique la nueva cotización de al menos una moneda',
                'tasas.min' => 'Indique la nueva cotización de al menos una moneda',
                'tasas.*.moneda.required' => 'La moneda es obligatoria',
                'tasas.*.cotizacion_aplicar.required' => 'La cotización a aplicar es obligatoria',
                'tasas.*.cotizacion_aplicar.regex' => 'La cotización admite hasta 6 enteros y 6 decimales',
                'tasas.*.cotizacion_aplicar.gt' => 'La cotización a aplicar debe ser mayor a cero',
            ]
        );
    }

    private function investingImageError(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            ['imagen' => 'required|image|mimes:jpeg,jpg,png|max:10240'],
            [
                'imagen.required' => 'Adjunte la imagen de Investing',
                'imagen.image' => 'El archivo debe ser una imagen válida',
                'imagen.mimes' => 'La imagen debe ser JPG, JPEG o PNG',
                'imagen.max' => 'La imagen debe ser menor a 10 MB',
            ]
        );
        if ($validator->fails()) {
            return $this->validationResponse($validator);
        }
        if (getimagesize($request->file('imagen')->getRealPath()) === false) {
            return response()->json([
                'ok' => false,
                'message' => 'No fue posible procesar la imagen de Investing',
            ], 422);
        }

        return null;
    }

    private function investingImage(Request $request)
    {
        $file = $request->file('imagen');

        return [
            'data' => file_get_contents($file->getRealPath()),
            'name' => 'investing.' . strtolower($file->getClientOriginalExtension()),
            'mime' => $file->getMimeType(),
        ];
    }

    private function validationResponse($validator)
    {
        return response()->json([
            'ok' => false,
            'message' => $validator->errors()->first(),
            'validationErrors' => $validator->errors(),
        ], 422);
    }

    private function resolveUserName($userId)
    {
        if (!$userId) {
            return '';
        }
        if (!array_key_exists($userId, $this->userNames)) {
            $user = User::find($userId);
            $this->userNames[$userId] = $user
                ? trim($user->nombre . ' ' . $user->apellido)
                : (string) $userId;
        }

        return $this->userNames[$userId];
    }

    private function formatCreatedAt($row)
    {
        if (!$row->created_at) {
            return '';
        }

        return $row->created_at->format('d/m/Y H:i');
    }

    private function logRegistration(array $result)
    {
        Utils::MakeLog(
            $this->modulo,
            'Registro de tasa diaria',
            'Resultado: ' . json_encode($result),
            Auth::id()
        );
    }

    private function logFailure($action, \Exception $exception)
    {
        Utils::MakeLog(
            $this->modulo,
            $action,
            $exception->getMessage() . ' | file: ' . $exception->getFile() . ' | line: ' . $exception->getLine(),
            Auth::id()
        );
    }
}
