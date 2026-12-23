<?php

namespace App\Http\Controllers;

use App\Models\UsersGroup;
use App\Notifications\registroUsuario;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\MfaService;
use App\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Codedge\Fpdf\Fpdf\Fpdf;


class UserController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Usuarios';
        $this->description = 'Administración de usuarios';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = false;
        $this->privileges['pdf'] = false;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;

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

        return view('mods.User.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Retorna la vista principal del home
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function home()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.User.home', compact('title', 'description', 'privileges'));
    }

    public function notificar(Request $request)
    {
        $user = User::find($request->id);
        if ($user != null)
            $user->notify(new registroUsuario($user));

    }

    /**
     * retorna la voista del foirmulario de replaciones
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function relacion(Request $request)
    {

        $item = User::find($request->id);

        return view('mods.User.relacion', compact('item'));
    }

    /**
     * Crea las relaciones, segun la data suministrada desde el formulario
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setGroups(Request $request)
    {

        try {
            if ($request->groups != null) {

                $before = $this->groupsOf($request->user);

                DB::select("DELETE FROM users_groups WHERE user_id = $request->user and id>0;");

                if ($request->groups != null && count($request->groups) > 0) {
                    foreach ($request->groups as $id) {

                        UsersGroup::create([
                            'user_id' => $request->user,
                            'group_id' => $id
                        ]);

                    }
                }

                $this->auditGroups($request->user, $before);
            }
            return response()->json([true]);

        } catch (\Exception $e) {
            return response()->json([$e->getMessage()], 404);
        }
    }

    /**
     * null si la consulta falla: la auditoria no debe cortar la asignacion.
     */
    private function groupsOf($userId)
    {
        try {
            return DB::table('users_groups as ug')
                ->join('groups as g', 'g.id', '=', 'ug.group_id')
                ->where('ug.user_id', $userId)
                ->orderBy('g.id')
                ->pluck('g.nombre', 'g.id')
                ->all();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function auditGroups($userId, $before)
    {
        try {
            $after = $this->groupsOf($userId);

            if ($before === null || $after === null) {
                return;
            }

            $changes = AuditLogger::listDiff($before, $after);

            if (empty($changes['added']) && empty($changes['removed'])) {
                return;
            }

            $user = User::find($userId);

            app(AuditLogger::class)->log('admin.user.groups_changed', [
                'description' => 'Cambió los grupos del usuario #' . $userId . ($user ? ' (' . $user->email . ')' : ''),
                'entity_type' => 'users',
                'entity_id'   => $userId,
                'changes'     => ['grupos' => $changes],
            ]);
        } catch (\Throwable $e) {
        }
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.User.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo usuario',
            'route' => route('User.store')
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $item = new User();
            $item->tipo_usuario_id = 1;
            $item->nombre = strtoupper($request->nombre);
            $item->apellido = strtoupper($request->apellido);
            $item->email = strtolower($request->email);
            $item->alerta_login = $request->has('alerta_login');
            $item->password = Hash::make($request->password);
//
//            $item->direccion_1 = $request->direccion_1;
//            $item->direccion_2 = $request->direccion_2;
//            $item->telefono_1 = $request->telefono_1;
//            $item->telefono_2 = $request->telefono_2;
//            $item->pais = $request->pais;
//            $item->estado = $request->estado;
//            $item->postal = $request->postal;
//            $item->cedula = $request->cedula;
//            $item->cedula_vencimiento = $request->cedula_vencimiento;
//            $item->rif = $request->rif;
//            $item->rif_vencimiento = $request->rif_vencimiento;
//            $item->pasaporte = $request->pasaporte;
//            $item->pasaporte_vencimiento = $request->pasaporte_vencimiento;
//            $item->foto = $request->foto;
//            $item->nacionalidad = $request->nacionalidad;
//            $item->genero = $request->genero;
//            $item->ofertas = $request->ofertas;
//            $item->terminos = $request->terminos;
//            $item->activado_el = $request->activado_el;
//            $item->email_verified_at = $request->email_verified_at;
//            $item->remember_token = $request->remember_token;

            $item->save();
            return response()->json(['message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $item = User::find($id);
        return view('mods.User.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $item = User::find($id);
        return view('mods.User.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('User.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        try {
            $item = User::find($id);
            if ($item !== null) {
                $reiniciarMfa = (string) $request->input('reiniciar_mfa') === '1';
                $motivo = trim((string) $request->input('motivo'));
                $desbloquear = (string) $request->input('desbloquear') === '1';
                $motivoDesbloqueo = trim((string) $request->input('motivo_desbloqueo'));

                if ($desbloquear) {
                    if (!$item->isLocked()) {
                        return response()->json([
                            'message' => 'Este usuario no está bloqueado.',
                        ], 422);
                    }

                    $motivoDesbloqueoLength = mb_strlen($motivoDesbloqueo);

                    if ($motivoDesbloqueoLength < 20 || $motivoDesbloqueoLength > 500) {
                        return response()->json([
                            'message' => 'El motivo es obligatorio, entre 20 y 500 caracteres.',
                        ], 422);
                    }
                }

                if ($reiniciarMfa) {
                    if (!$item->hasConfirmedMfa()) {
                        return response()->json([
                            'message' => 'Este usuario no tiene la verificación activa.',
                        ], 422);
                    }

                    $motivoLength = mb_strlen($motivo);

                    if ($motivoLength < 20 || $motivoLength > 500) {
                        return response()->json([
                            'message' => 'El motivo es obligatorio, entre 20 y 500 caracteres.',
                        ], 422);
                    }
                }

                //            $item->tipo_usuario_id = $request->tipo_usuario_id;
                $item->nombre = strtoupper($request->nombre);
                $item->apellido = strtoupper($request->apellido);
                $item->email = strtolower($request->email);
                $item->alerta_login = $request->has('alerta_login');
                if ($request->password != "")
                    $item->password = Hash::make($request->password);
                $item->usuario_core = $this->codigoUsuarioCore($request->usuario_core);

                //            $item->direccion_1 = $request->direccion_1;
                //            $item->direccion_2 = $request->direccion_2;
                //            $item->telefono_1 = $request->telefono_1;
                //            $item->telefono_2 = $request->telefono_2;
                //            $item->pais = $request->pais;
                //            $item->estado = $request->estado;
                //            $item->postal = $request->postal;
                //            $item->cedula = $request->cedula;
                //            $item->cedula_vencimiento = $request->cedula_vencimiento;
                //            $item->rif = $request->rif;
                //            $item->rif_vencimiento = $request->rif_vencimiento;
                //            $item->pasaporte = $request->pasaporte;
                //            $item->pasaporte_vencimiento = $request->pasaporte_vencimiento;
                //            $item->foto = $request->foto;
                //            $item->nacionalidad = $request->nacionalidad;
                //            $item->genero = $request->genero;
                //            $item->ofertas = $request->ofertas;
                //            $item->terminos = $request->terminos;
                //            $item->activado_el = $request->activado_el;

                if ($desbloquear) {
                    $item->unlock();
                }

                if ($reiniciarMfa) {
                    $item->password_expire = Carbon::yesterday()->format('Y-m-d');
                    app(MfaService::class)->clearConfirmedMfa($item);
                    $this->auditMfaReset($item, $motivo);
                } else {
                    $item->save();
                }

                if ($desbloquear) {
                    $this->auditUnlock($item, $motivoDesbloqueo);
                }

                if ($desbloquear && $reiniciarMfa) {
                    $message = 'Se desbloqueó el usuario y se reinició la verificación. Al entrar, el cliente cambia la clave y después activa la verificación de nuevo.';
                } elseif ($desbloquear) {
                    $message = 'Se desbloqueó el usuario.';
                } elseif ($reiniciarMfa) {
                    $message = 'Se reinició la verificación. Al entrar, el cliente cambia la clave y después activa la verificación de nuevo.';
                } else {
                    $message = 'Registro almacenado';
                }

                return response()->json([
                    'message' => $message,
                ], 200);
            } else {
                return response()->json(['message' => 'Registro no encontrado'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 404);
        }
    }

    /**
     * @param \App\User $user
     * @param string $motivo
     * @return void
     */
    protected function auditMfaReset(User $user, $motivo)
    {
        $audit = app(AuditLogger::class);
        $metadata = [
            'motivo' => $motivo,
            'target_user_id' => $user->id,
        ];

        $audit->log('auth.mfa.reset', [
            'outcome' => AuditLogger::OUTCOME_SUCCESS,
            'description' => 'Verificación reiniciada sin frases desde la ficha del usuario',
            'module' => 'Usuarios',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => $metadata,
        ]);

        $audit->log('admin.user.password_change_forced', [
            'outcome' => AuditLogger::OUTCOME_SUCCESS,
            'description' => 'Se obligó el cambio de clave al reiniciar la verificación',
            'module' => 'Usuarios',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => $metadata,
        ]);
    }

    /**
     * @param \App\User $user
     * @param string $motivo
     * @return void
     */
    protected function auditUnlock(User $user, $motivo)
    {
        app(AuditLogger::class)->log('admin.user.unlocked', [
            'outcome' => AuditLogger::OUTCOME_SUCCESS,
            'description' => 'Usuario desbloqueado después de intentos fallidos',
            'module' => 'Usuarios',
            'entity_type' => 'users',
            'entity_id' => $user->id,
            'metadata' => [
                'motivo' => $motivo,
                'target_user_id' => $user->id,
            ],
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = User::find($id);
        if ($item !== null) {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records()
    {
        try {

            $model = User::query();
            return Datatables::of($model)->toJson();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
    public function pdf_id($id)
    {
        try {

            $item = User::findorfail($id);
            $attributes = array_keys($item->getOriginal());

            $h = 6;
            $w = 35;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Información de registro";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('P', 'letter');
            $this->pdf->SetMargins(45, 5);

            $this->pdf->ln();

            // ----------------------------------------------
            // Field: id
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'id');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->id);
            // ----------------------------------------------
            // Field: tipo_usuario_id
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'tipo_usuario_id');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->tipo_usuario_id);
            // ----------------------------------------------
            // Field: nombre
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'nombre');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->nombre);
            // ----------------------------------------------
            // Field: apellido
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'apellido');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->apellido);
            // ----------------------------------------------
            // Field: direccion_1
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'direccion_1');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->direccion_1);
            // ----------------------------------------------
            // Field: direccion_2
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'direccion_2');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->direccion_2);
            // ----------------------------------------------
            // Field: telefono_1
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'telefono_1');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->telefono_1);
            // ----------------------------------------------
            // Field: telefono_2
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'telefono_2');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->telefono_2);
            // ----------------------------------------------
            // Field: pais
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'pais');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->pais);
            // ----------------------------------------------
            // Field: estado
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'estado');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->estado);
            // ----------------------------------------------
            // Field: postal
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'postal');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->postal);
            // ----------------------------------------------
            // Field: cedula
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'cedula');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->cedula);
            // ----------------------------------------------
            // Field: cedula_vencimiento
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'cedula_vencimiento');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->cedula_vencimiento);
            // ----------------------------------------------
            // Field: rif
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'rif');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->rif);
            // ----------------------------------------------
            // Field: rif_vencimiento
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'rif_vencimiento');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->rif_vencimiento);
            // ----------------------------------------------
            // Field: pasaporte
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'pasaporte');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->pasaporte);
            // ----------------------------------------------
            // Field: pasaporte_vencimiento
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'pasaporte_vencimiento');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->pasaporte_vencimiento);
            // ----------------------------------------------
            // Field: foto
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'foto');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->foto);
            // ----------------------------------------------
            // Field: nacionalidad
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'nacionalidad');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->nacionalidad);
            // ----------------------------------------------
            // Field: genero
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'genero');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->genero);
            // ----------------------------------------------
            // Field: ofertas
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'ofertas');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->ofertas);
            // ----------------------------------------------
            // Field: terminos
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'terminos');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->terminos);
            // ----------------------------------------------
            // Field: activado_el
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'activado_el');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->activado_el);
            // ----------------------------------------------
            // Field: email
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'email');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->email);
            // ----------------------------------------------
            // Field: email_verified_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'email_verified_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->email_verified_at);
            // ----------------------------------------------
            // Field: password
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'password');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->password);
            // ----------------------------------------------
            // Field: remember_token
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'remember_token');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->remember_token);
            // ----------------------------------------------
            // Field: created_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'created_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->created_at->format('d-m-Y H:i a'));
            // ----------------------------------------------
            // Field: updated_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'updated_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->updated_at->format('d-m-Y H:i a'));


            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd("No se encuentra el registro");
        }

    }

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all()
    {
        try {

            $items = User::all();

            $h = 6;
            $w = 25;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Registros";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('L', 'letter');
            $this->pdf->SetMargins(12, 12);

            $this->pdf->ln();


            if ($items != null) {


                $this->pdf->SetFont($font, 'B', 8);

                $this->pdf->FancyTable([
                    'id',
                    'tipo_usuario_id',
                    'nombre',
                    'apellido',
                    'direccion_1',
                    'direccion_2',
                    'telefono_1',
                    'telefono_2',
                    'pais',
                    'estado',
                    'postal',
                    'cedula',
                    'cedula_vencimiento',
                    'rif',
                    'rif_vencimiento',
                    'pasaporte',
                    'pasaporte_vencimiento',
                    'foto',
                    'nacionalidad',
                    'genero',
                    'ofertas',
                    'terminos',
                    'activado_el',
                    'email',
                    'email_verified_at',
                    'password',
                    'remember_token',
                    'created_at',
                    'updated_at',

                ], $items->toArray());

            }

            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd($e);
        }

    }

    /**
     * Impresion de los registros a excel
     */
    public function xls()
    {
        try {

            $items = User::all();
            set_excel("User.xls");
            array_as_table($items->toArray());

        } catch (Exception $e) {
            dd($e);
        }
    }

    /**
     * Funcion para utilizar el xeditor automaticamnte
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function qedit(Request $request)
    {
        if ($request->name != null) {
            try {
                $item = User::findorfail($request->pk);
                $item[$request->name] = ($request->name == 'email') ? strtolower($request->value) : strtoupper($request->value);
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }

    private function codigoUsuarioCore($codigo)
    {
        $codigo = trim((string) $codigo);

        return $codigo === '' ? null : $codigo;
    }

}
