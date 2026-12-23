<?php

namespace App\Http\Controllers;

use App\Extentions\Utils;
use App\Mail\CampanaImagen;
use App\Models\Clientesacceso;
use App\Models\TPersona;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\DataTables;

class coreBankingController extends Controller
{

    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Core bancario';
        $this->description = 'Administracion';
    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.CoreBanking.index', compact('title', 'description', 'privileges'));
    }



    public function home()
    {
        $privileges = $this->privileges;
        return view('mods.CoreBanking.home', compact('privileges'));
    }

    public function campanaCorreo()
    {
        return view('mods.CoreBanking.campana_correo');
    }

    public function enviarCampanaCorreo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'asunto' => 'required|string|max:150',
            'imagen' => 'required|image|mimes:jpeg,jpg,png|max:10240',
            'seleccionar_todos' => 'required|in:0,1',
            'seleccion_json' => 'nullable|string',
        ], [
            'asunto.required' => 'El asunto es requerido.',
            'asunto.max' => 'El asunto no puede exceder 150 caracteres.',
            'imagen.required' => 'La imagen es requerida.',
            'imagen.image' => 'El archivo debe ser una imagen válida.',
            'imagen.mimes' => 'La imagen debe ser JPG, JPEG o PNG.',
            'imagen.max' => 'La imagen debe ser menor a 10 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'errors' => $validator->errors(),
                'msg' => 'Revise la información de la campaña.'
            ], 422);
        }

        $clientesQuery = Clientesacceso::select(['acceso_cod', 'acceso_email'])
            ->where('acceso_stat', 1)
            ->where('envia_campana', 1)
            ->whereNotIn('acceso_cod_cli', [env('DDDSSCC'), env('DDDSSCC2'), env('DDDSSCC3')]);

        $seleccion = json_decode($request->input('seleccion_json', '[]'), true);
        if (!is_array($seleccion)) {
            return response()->json([
                'ok' => false,
                'msg' => 'La selección de usuarios no es válida.'
            ], 422);
        }

        $seleccion = array_values(array_filter($seleccion, function ($id) {
            return filter_var($id, FILTER_VALIDATE_INT) !== false;
        }));

        $seleccionarTodos = (string) $request->input('seleccionar_todos') === '1';
        if ($seleccionarTodos) {
            if (count($seleccion) > 0) {
                $clientesQuery->whereNotIn('acceso_cod', $seleccion);
            }
        } else {
            if (count($seleccion) === 0) {
                return response()->json([
                    'ok' => false,
                    'msg' => 'Debe seleccionar al menos un usuario.'
                ], 422);
            }
            $clientesQuery->whereIn('acceso_cod', $seleccion);
        }

        $clientes = $clientesQuery->get();

        $destinatarios = [];
        $omitidos = 0;

        foreach ($clientes as $cliente) {
            $email = strtolower(trim($cliente->acceso_email));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $omitidos++;
                continue;
            }

            $destinatarios[$email] = $email;
        }

        if (count($destinatarios) === 0) {
            return response()->json([
                'ok' => false,
                'msg' => 'Los usuarios seleccionados no tienen correos válidos.'
            ], 422);
        }

        $imagen = $request->file('imagen');
        $imagenData = file_get_contents($imagen->getRealPath());
        $dimensiones = getimagesize($imagen->getRealPath());

        if ($dimensiones === false) {
            return response()->json([
                'ok' => false,
                'msg' => 'No fue posible procesar la imagen de la campaña.'
            ], 422);
        }

        $anchoVisual = min(600, $dimensiones[0]);
        $enviados = 0;
        $fallidos = 0;

        foreach ($destinatarios as $email) {
            try {
                Mail::to($email)->send(new CampanaImagen(
                    $request->input('asunto'),
                    $imagenData,
                    'campana.' . strtolower($imagen->getClientOriginalExtension()),
                    $imagen->getMimeType(),
                    $anchoVisual
                ));
                $enviados++;
            } catch (\Exception $e) {
                $fallidos++;
                Log::error('Error enviando campaña por correo.', [
                    'email' => $email,
                    'error' => $e->getMessage()
                ]);
            }
        }

        try {
            Utils::MakeLog(
                'CampanaCorreo',
                'Envío de campaña por correo',
                "Campaña enviada a {$enviados} destinatarios. Fallidos: {$fallidos}. Omitidos: {$omitidos}.",
                Auth::user()->id
            );
        } catch (\Exception $e) {
            Log::error('No fue posible registrar la auditoría de la campaña.', [
                'error' => $e->getMessage()
            ]);
        }

        return response()->json([
            'ok' => $enviados > 0,
            'enviados' => $enviados,
            'fallidos' => $fallidos,
            'omitidos' => $omitidos,
            'msg' => $enviados > 0
                ? "Campaña procesada. Enviados: {$enviados}. Fallidos: {$fallidos}. Omitidos: {$omitidos}."
                : 'No fue posible enviar la campaña.'
        ], $enviados > 0 ? 200 : 500);
    }


    public function records()
    {
        try {

            $model = TPersona::select(DB::raw('CPERSONA, FDESDE, CTIPOPERSONA, NOMBRELEGAL, NOMBREPREFERIDO, CPAIS, CIDIOMA, IDENTIFICACION, CTIPOIDENTIFICACION, EXONERADOIMPUESTO'))
                ->whereRaw("(CSECTORECONOMICO not in ('001', '01', '0', '02') OR CSECTORECONOMICO is NULL)")
                ->whereRaw("(CPERSONA not in ('".env('DDDSSCC')."'))")
                ->where('FHASTA', Utils::FNCFHASTA());
            return Datatables::of($model)->toJson();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }

    }



}
