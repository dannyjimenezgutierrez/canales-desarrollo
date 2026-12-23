<?php

namespace App\Http\Controllers;

use App\Extentions\Constants;
use App\Extentions\Utils;
use App\Jobs\notificacion;
use App\Models\buzon_general_archivos;
use App\Models\sys_apps;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;
use App\Models\exception_logs;
use App\Models\buzon_cliente;
use App\Models\buzon_general;
use App\Models\buzon_audit;
use App\Models\Clientesacceso;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use phpseclib\Net\SFTP;

class NotificacionClienteController extends Controller
{

    public $title;
    public $description;
    public $privileges = [];
    public $modulo = "NotificacionCliente";

    function __construct()
    {
        $this->title = 'Notificaciones Clientes';
        $this->description = 'Configuración de notificaciones para clientes';
        $this->privileges['edit'] = true;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $title = $this->title;
            $description = $this->description;
            $privileges = $this->privileges;

            Utils::MakeLog($this->modulo, 'Ingresó al index de Notificaciones de Cliente', 'Usuario ingresó al index de Notificaciones de Cliente',Auth::user()->id);

            return view(
                'mods.notificacion_cliente.index', 
                compact('title', 'description', 'privileges')
            );

        }catch (\Exception $e) {
            Utils::MakeLog($this->modulo, 'Error ingreso al módulo', 'Error al ingresar al módulo de Notificación Cliente: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), Auth::user()->id);
            die('En estos momentos no puede ingresar al módulo.');
        }
    }

    public function records()
    {
        try {
            $model = buzon_general::query();
            return Datatables::of($model)
            ->addColumn('archivo_adjunto', function ($row) {
                $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $row->id)->latest()->first();
                return $adjuntoNotificacion ? $adjuntoNotificacion->nombre_archivo : null;
            })
            ->make();
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en el records', 'Error en el records: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al módulo.');
        }
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try {
            $user= Auth::user();
            $title='Creación de Notificación de Cliente';

            Utils::MakeLog($this->modulo,'Ingresó al formulario de creación de Notificaciones de Cliente', 'Usuario ingresó al formulario de creación de Notificaciones de Cliente',Auth::user()->id);

            return view('mods.notificacion_cliente.formCreate')->with([
                'title' => $title,
                'id' => $user->id,
                'route' => route('notificacion_cliente.store'),
                'oper' => 'add',
            ]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error ingreso al modulo de creación', 'Error al ingresar al formulario de creación de nueva notificación de cliente: ' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al módulo.');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $user = Auth::user();

            $validator = Validator::make(
                $request->all(),
                [
                    'titulo' => ['required', 'string', 'max:50'],
                    'mensaje' => ['required', 'string', 'max:5000'],
                    'general' => ['required', Rule::in(['0','1'])],
                    'fecha_exp' => ['required', 'date', 'after:today'],
                    'notificacion_attach_file' => [
                        'nullable',
                        function ($attribute, $value, $fail) {
                            if($value->getSize() > 2097152){
                                $fail('El archivo debe ser MENOR a 2MB');
                            }
                            $validExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
                            if(!in_array($value->getClientOriginalExtension(), $validExtensions)){
                                $fail('El archivo debe ser PDF, JPG o JPEG');
                            }

                            if(in_array($value->getClientOriginalExtension(), ['jpg', 'jpeg', 'png'])){
                                $imageInfo = getimagesize($value->getRealPath());
                                if($imageInfo === false){
                                    $fail('No se pueden determinar las dimensiones del archivo');
                                }
                                if($imageInfo[0] > 2000 || $imageInfo[1] > 2000){
                                    $fail('El archivo no puede ser mayor a 2000px de ancho y alto');
                                }
                            }
                        }
                    ]
                ],[
                    'titulo.required' => 'Título es requerido',
                    'titulo.string' => 'Título es inválido',
                    'titulo.max' => 'Título es muy largo',
                    'mensaje.required' => 'Mensaje es requerido',
                    'mensaje.string' => 'Mensaje es inválido',
                    'mensaje.max' => 'Mensaje es muy largo',
                    'general.required' => 'Por cliente es requerido',
                    'general.in' => 'Por cliente es inválido',
                    'fecha_exp.required' => 'Fecha de expiración es requerido',
                    'fecha_exp.date' => 'Fecha de expiración es inválido',
                    'fecha_exp.after' => 'Fecha de expiración debe ser mayor al día de hoy',
                ]
            );

            if($validator->fails()){
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'msg' => 'Validación de formulario'
                ], 400);
            }

            $file = $request->file('archivo');
            if($file != null){ 

                // CON ARCHIVO, es decir, POR CLIENTE.
                
                if ($file->getSize() > 2000000) {
                    throw new \Exception('El archivo debe ser MENOR a 2MB');
                }
                if ($file->getClientOriginalExtension() != 'csv'){
                    throw new \Exception('El archivo debe ser CSV');
                }

                $fileName = 'mensajeNuevo_'.Carbon::now()->format('Ymd').$file->getClientOriginalExtension();
                $destinationPath = public_path($fileName);
                $tempPath = $file->getRealPath();

                $clientesNotificacion = [];
                $codigoInvalidos = [];
                $fila = 1;
                if (($gestor = fopen($tempPath, "r")) !== FALSE) {
                    while (($datos = fgetcsv($gestor, 1000, ";")) !== FALSE) {
                        // 'CODIGO' se directamente descartar la MACRO
                        if ($fila > 0 && $datos[0] != 'CODIGO') {
                            $codigo= trim($datos[0]);

                            // validar el codigo de cliente que exista en BD...
                            $isClient = Clientesacceso::where('acceso_cod_cli', $codigo)->first();
                            if($isClient == null){
                                array_push($codigoInvalidos, $codigo);
                            }else{
                                array_push($clientesNotificacion, [
                                    'codcli'=>$codigo
                                ]);
                            }

                        }
                        if ($fila == 10000){
                            break;
                        }
                        $fila++;
                    }
                    fclose($gestor);
                }

                // Manejo validación códigos de CSV.
                if(count($codigoInvalidos) > 0){
                    $errorMsg = "";
                    if(count($codigoInvalidos) == 1){
                        $errorMsg = "No existe el código de cliente '".$codigoInvalidos[0]."'";
                    }else{
                        $errorMsg = "No existen los códigos de cliente:";
                        foreach($codigoInvalidos as $idx => $cod){
                            $errorMsg .= ($idx > 0) ? ", " : " ";
                            $errorMsg .= "'{$cod}'";
                        }
                    }

                    return response()->json([
                        "validationErrors" => [ "archivo" => [$errorMsg] ],
                        "msg" => "Validación de CSV de clientes"
                    ], 400);
                }

                // Almacenar la notificación
                $buzonGeneral = new buzon_general();
                $buzonGeneral->titulo=$request->titulo;
                $buzonGeneral->file_path=$destinationPath;
                $buzonGeneral->file_name=$fileName;
                $buzonGeneral->mensaje=$request->mensaje;
                $buzonGeneral->general=$request->general;
                $buzonGeneral->user_id=$user->id;
                $buzonGeneral->estatus=Constants::NOTIFICACION_CLIENTE_PROCESANDO;
                $buzonGeneral->fecha_exp=$request->fecha_exp;
                $buzonGeneral->user_name=$user->nombre .' '.$user->apellido;
                $buzonGeneral->save();
                Utils::MakeLog($this->modulo, 'Creó Notificación de Cliente', 'Usuario creó la Notificación de Cliente buzon_general.ID '.$buzonGeneral->id,Auth::user()->id);

                // almacenar la notificación por cliente
                foreach($clientesNotificacion as $cn){
                    $previoCheck = buzon_cliente::where('user_id', $cn['codcli'])->where('mensaje_id', $buzonGeneral->id)->first();
                    if(is_null($previoCheck)){
                        $buzonCliente = new buzon_cliente();
                        $buzonCliente->user_id = $cn['codcli'];
                        $buzonCliente->mensaje_id = $buzonGeneral->id;
                        $buzonCliente->estatus = Constants::NOTIFICACION_CLIENTE_REGISTRADA; 
                        $buzonCliente->leido = 0;
                        $buzonCliente->save();
                    }
                }

                // Auditoria
                $buzonAudit = new buzon_audit();
                $buzonAudit->noti_id=$buzonGeneral->id;
                $buzonAudit->usuario_id=$user->id;
                $buzonAudit->accion = 'Creó la notificación tipo por cliente';
                $buzonAudit->nombre=$user->nombre .' '.$user->apellido;
                $buzonAudit->save();
                
            }else{
                // SIN ARCHIVO, es decir, GENERAL.

                // Almacenar la notificación
                $buzonGeneral = new buzon_general();
                $buzonGeneral->titulo=$request->titulo;
                $buzonGeneral->mensaje=$request->mensaje;
                $buzonGeneral->general=$request->general;
                $buzonGeneral->user_id=$user->id;
                $buzonGeneral->estatus=1;
                $buzonGeneral->fecha_exp=$request->fecha_exp;
                $buzonGeneral->user_name=$user->nombre .' '.$user->apellido;
                $buzonGeneral->save();
                Utils::MakeLog($this->modulo, 'Creó Notificación de Cliente', 'Usuario creó la Notificación de Cliente buzon_general.ID '.$buzonGeneral->id,Auth::user()->id);

                // Auditoria
                $a = new buzon_audit();
                $a->noti_id=$buzonGeneral->id;
                $a->usuario_id=$user->id;
                $a->accion='Creó la notificación tipo general';
                $a->nombre=$user->nombre .' '.$user->apellido;
                $a->save();
            }
        
            // SFTP relativo al archivo de notificacion, si es que lo hay
            if ($request->hasFile('notificacion_attach_file')) {
                $file = $request->file('notificacion_attach_file');
                $fileName = 'NotiCliente_'.str_ireplace(' ', '', $file->getClientOriginalName());
                $sftp = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
                $isLogin = $sftp->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));
                if(!$isLogin){
                    throw new \Exception('Error en el intento de cargar archivo adjunto');
                }

                $directorio = env('NOTIFICACIONES_SFTP_ROOT') . $buzonGeneral->id;

                $isDirectorio = $sftp->chdir($directorio);

                if($isDirectorio == false){
                    $directorioCreado = $sftp->mkdir($directorio);   
                    if(!$directorioCreado){
                        throw new \Exception('Error en el intento de cargar archivo adjunto');
                    }
                }

                $resultSftp = $sftp->put($directorio .'/'. $fileName, $file, SFTP::SOURCE_LOCAL_FILE);
                if(!$resultSftp){
                    throw new \Exception('Error en el intento de cargar archivo adjunto');
                }

                // amacenar en BD
                $buzonGeneralArchivo = new buzon_general_archivos();
                $buzonGeneralArchivo->buzon_general_id = $buzonGeneral->id;
                $buzonGeneralArchivo->ubicacion_sftp = "{$buzonGeneral->id}/{$fileName}";
                $buzonGeneralArchivo->nombre_archivo = $fileName;
                $buzonGeneralArchivo->save();
                Utils::MakeLog($this->modulo, 'Subió archivo FTP la Notificaciones de Cliente', 'Usuario subió archivo FTP la Notificaciones de Cliente buzon_general.ID '.$buzonGeneral->id,Auth::user()->id);
            }

            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en creación', 'Error en la creación de nueva notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function edit($id){

        try{
            $item = buzon_general::find($id);
            if(is_null($item)){
                return "No existe el la notificación de cliente";
            }

            Utils::MakeLog(
                $this->modulo, "Ingresó a vista de edición notificación de cliente buzon_general.ID {$id}",
                "El usuario ingresó a la vista de edición de notificación de cliente buzon_general.ID {$id}",
                Auth::user()->id
            );

            $title='Edición de Notificación de Cliente';

            $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $item->id)->latest()->first();

            return view('mods.notificacion_cliente.formCreate')
                ->with([
                    'title' => $title,
                    'item' => $item,
                    'id' => Auth::user()->id,
                    'route' => route('notificacion_cliente.udpate', ['id' => $id]),
                    'oper' => 'edit',
                    'adjuntoNotificacion' => $adjuntoNotificacion
                ]);

        } catch ( \Exception $e) {
            Utils::MakeLog(
                $this->modulo, 'Error vista editar notificación de cliente',
                'Error en carga de vista para editar notificación de cliente:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 
                Auth::user()->id
            );
            return response()->json("Error en el servidor ".$e->getMessage());
        }
    }

    public function update(Request $request, $id){
        
        try{

            $buzonGeneral = buzon_general::find($id);
            if(is_null($buzonGeneral)){
                return "No existe el la notificación de cliente";
            }

            $user = Auth::user();

            $validator = Validator::make(
                $request->all(),
                [
                    'titulo' => ['required', 'string', 'max:50'],
                    'mensaje' => ['required', 'string', 'max:5000'],
                    'general' => ['required', Rule::in(['0','1'])],
                    'fecha_exp' => ['required', 'date', 'after:today'],
                    'notificacion_attach_file' => [
                        'nullable',
                        function ($attribute, $value, $fail) {
                            if($value->getSize() > 2097152){
                                $fail('El archivo debe ser MENOR a 2MB');
                            }
                            $validExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
                            if(!in_array($value->getClientOriginalExtension(), $validExtensions)){
                                $fail('El archivo debe ser PDF, JPG o JPEG');
                            }
                            if(in_array($value->getClientOriginalExtension(), ['jpg', 'jpeg', 'png'])){
                                $imageInfo = getimagesize($value->getRealPath());
                                if($imageInfo === false){
                                    $fail('No se pueden determinar las dimensiones del archivo');
                                }
                                if($imageInfo[0] > 2000 || $imageInfo[1] > 2000){
                                    $fail('El archivo no puede ser mayor a 2000px de ancho y alto');
                                }
                            }
                        }
                    ]
                ],[
                    'titulo.required' => 'Título es requerido',
                    'titulo.string' => 'Título es inválido',
                    'titulo.max' => 'Título es muy largo',
                    'mensaje.required' => 'Mensaje es requerido',
                    'mensaje.string' => 'Mensaje es inválido',
                    'mensaje.max' => 'Mensaje es muy largo',
                    'general.required' => 'Por cliente es requerido',
                    'general.in' => 'Por cliente es inválido',
                    'fecha_exp.required' => 'Fecha de expiración es requerido',
                    'fecha_exp.date' => 'Fecha de expiración es inválido',
                    'fecha_exp.after' => 'Fecha de expiración debe ser mayor al día de hoy',
                ]
            );
            if($validator->fails()){
                return response()->json([
                    'validationErrors' => $validator->errors(),
                    'msg' => 'Validación de formulario'
                ], 400);
            }

            $buzonGeneral->titulo=$request->titulo;
            $buzonGeneral->mensaje=$request->mensaje;
            $buzonGeneral->general=$request->general;
            $buzonGeneral->user_id=$user->id;
            $buzonGeneral->estatus=Constants::NOTIFICACION_CLIENTE_REGISTRADA;
            $buzonGeneral->fecha_exp=$request->fecha_exp;
            $buzonGeneral->user_name=$user->nombre .' '.$user->apellido;
            $buzonGeneral->save();
            Utils::MakeLog($this->modulo, 'Editó Notificación de Cliente', 'Usuario editó la Notificaciones de Cliente buzon_general.ID '.$buzonGeneral->id,Auth::user()->id);

            // SFTP relativo al archivo de notificacion, si es que lo hay
            if ($request->hasFile('notificacion_attach_file')) {

                // Borrar el archivo previo
                $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $id)->latest()->first();
                if($adjuntoNotificacion){

                    $sftpDelete = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
                    $conect = $sftpDelete->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));

                    if (!$conect) {
                        throw new \Exception('Error en la actualización del archivo sftp');
                    }

                    $sftpDelete->delete(env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
                    $sftpDelete->disconnect();

                    $adjuntoNotificacion->delete();
                }

                // Subir el nuevo
                $file = $request->file('notificacion_attach_file');
                $fileName = 'NotiCliente_'.str_ireplace(' ', '', $file->getClientOriginalName());
                $sftp = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
                $isLogin = $sftp->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));
                if(!$isLogin){
                    throw new \Exception('Error en el intento de cargar archivo adjunto');
                }

                $directorio = env('NOTIFICACIONES_SFTP_ROOT') . $buzonGeneral->id;

                if(!$sftp->is_dir($directorio)){
                    $directorioCreado = $sftp->mkdir($directorio);   
                    if(!$directorioCreado){
                        throw new \Exception('Error en el intento de cargar archivo adjunto LN448');
                    }
                }

                $resultSftp = $sftp->put($directorio .'/'. $fileName, $file, SFTP::SOURCE_LOCAL_FILE);
                if(!$resultSftp){
                    throw new \Exception('Error en el intento de cargar archivo adjunto LN454 "'.$resultSftp.'"');
                }

                // amacenar en BD
                $buzonGeneralArchivo = new buzon_general_archivos();
                $buzonGeneralArchivo->buzon_general_id = $buzonGeneral->id;
                $buzonGeneralArchivo->ubicacion_sftp = "{$buzonGeneral->id}/{$fileName}";
                $buzonGeneralArchivo->nombre_archivo = $fileName;
                $buzonGeneralArchivo->save();
                Utils::MakeLog($this->modulo, 'Subió archivo FTP la Notificaciones de Cliente', 'Usuario subió archivo FTP la Notificaciones de Cliente buzon_general.ID '.$buzonGeneral->id,Auth::user()->id);
            }

            // determinar el tipo de operación
            if($request->general == Constants::NOTIFICACION_CLIENTE_GENERAL ) {

                // Elimina las buzon_cliente en caso que hubieren sido cambiadas de POR CLIENTE a GENERAL
                buzon_cliente::where('mensaje_id', $buzonGeneral->id)->delete();

                // auditoria
                $buzonAudit = new buzon_audit();
                $buzonAudit->noti_id=$buzonGeneral->id;
                $buzonAudit->usuario_id=$user->id;
                $buzonAudit->accion='Editó la notificación tipo general';
                $buzonAudit->nombre=$user->nombre .' '.$user->apellido;
                $buzonAudit->save();

            }else{

                // TIPO POR CLIENTE

                // validacion si se cargó archivo de clientes.
                $file = $request->file('archivo');
                if($file != null){

                    // Nuevo archivo de clientes cargado, entonces reemplazar los destinatarios.

                    if ($file->getSize() > 2000000) {
                        throw new \Exception('El archivo debe ser MENOR a 2MB');
                    }
                    if ($file->getClientOriginalExtension() != 'csv'){
                        throw new \Exception('El archivo debe ser CSV');
                    }

                    $fileName = 'mensajeNuevo_'.Carbon::now()->format('Ymd').$file->getClientOriginalExtension();
                    $destinationPath = public_path($fileName);
                    // $filename = $file->getClientOriginalName();
                    $tempPath = $file->getRealPath();

                    $clientesNotificacion = [];
                    $codigoInvalidos = [];
                    $fila = 1;
                    if (($gestor = fopen($tempPath, "r")) !== FALSE) {
                        while (($datos = fgetcsv($gestor, 1000, ";")) !== FALSE) {
                            // 'CODIGO' se directamente descartar la MACRO
                            if ($fila > 0 && $datos[0] != 'CODIGO') {
                                $codigo= trim($datos[0]);

                                // validar el codigo de cliente que exista en BD...
                                $isClient = Clientesacceso::where('acceso_cod_cli', $codigo)->first();
                                if($isClient == null){
                                    array_push($codigoInvalidos, $codigo);
                                }else{
                                    array_push($clientesNotificacion, [
                                        'codcli'=>$codigo
                                    ]);
                                }

                                array_push($clientesNotificacion, [
                                    'codcli'=>$codigo
                                ]);
                            }
                            if ($fila == 10000){
                                break;
                            }
                            $fila++;
                        }
                        fclose($gestor);
                    }

                    // Manejo validación códigos de CSV.
                    if(count($codigoInvalidos) > 0){
                        $errorMsg = "";
                        if(count($codigoInvalidos) == 1){
                            $errorMsg = "No existe el código de cliente '".$codigoInvalidos[0]."'";
                        }else{
                            $errorMsg = "No existen los códigos de cliente:";
                            foreach($codigoInvalidos as $idx => $cod){
                                $errorMsg .= ($idx > 0) ? ", " : " ";
                                $errorMsg .= "'{$cod}'";
                            }
                        }

                        return response()->json([
                            "validationErrors" => [ "archivo" => [$errorMsg] ],
                            "msg" => "Validación de CSV de clientes"
                        ], 400);
                    }

                    // Eliminar lo clientes previos
                    buzon_cliente::where('mensaje_id', $buzonGeneral->id)->delete();

                    // Actulalizar con los nuevos clientes
                    foreach($clientesNotificacion as $cn){
                        $previoCheck = buzon_cliente::where('user_id', $cn['codcli'])->where('mensaje_id', $buzonGeneral->id)->first();
                        if(is_null($previoCheck)){
                            $buzonCliente = new buzon_cliente();
                            $buzonCliente->user_id = $cn['codcli'];
                            $buzonCliente->mensaje_id = $buzonGeneral->id;
                            $buzonCliente->estatus = Constants::NOTIFICACION_CLIENTE_REGISTRADA; 
                            $buzonCliente->leido = 0;
                            $buzonCliente->save();    
                        }
                    }
                    
                }

                // auditoria
                $buzonAudit = new buzon_audit();
                $buzonAudit->noti_id=$buzonGeneral->id;
                $buzonAudit->usuario_id=$user->id;
                $buzonAudit->accion='Editó la notificación tipo cliente';
                $buzonAudit->nombre=$user->nombre .' '.$user->apellido;
                $buzonAudit->save();

            }

            return response()->json(['ok' => true]);

        } catch (\Exception $e) {
            Utils::MakeLog(
                $this->modulo, "Error en edición de notificación de cliente ID {$id}",
                "Error en edición de notificación de cliente ID {$id}: " . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 
                Auth::user()->id
            );
            return response()->json("Error en el servidor ".$e->getMessage());
        }
    }

    public function enviar_view($id){

        try {
            $noti = buzon_general::find($id);
            $title='Enviar Notificación';

            Utils::MakeLog(
                $this->modulo, "Ingresó a vista de enviar notificación de cliente buzon_general.ID {$id}",
                "Usuario ingresó a la vista de enviar de notificación de cliente buzon_general.ID {$id}",
                Auth::user()->id
            );

            return view('mods.notificacion_cliente.enviar')->with([
                'title' => $title,
                'id' => $noti->id,
                'noti' => $noti,
                'route' => route('notificacion_cliente.enviar')
            ]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en enviar', 'Error al ingreso de envío de notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al módulo.');
        }

    }

    public function enviar(Request $request){

        try {
            $user = Auth::user();
            $noti = buzon_general::find($request->id);
            $noti->estatus=2;
            $noti->save();

            $a = new buzon_audit();
            $a->noti_id=$noti->id;
            $a->usuario_id=$user->id;
            $a->accion='Envió la notificación';
            $a->nombre=$user->nombre .' '.$user->apellido;
            $a->save();

            Utils::MakeLog($this->modulo, 'Envió Notificación de Cliente', 'Usuario envió la Notificación de Cliente buzon_general.ID '.$noti->id,Auth::user()->id);

            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en enviar', 'Error en el envío de la notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function historico($id){
        try {

            $histo=buzon_audit::where('noti_id',$id)->get();
            $title='Historial de Notificaciones';

            Utils::MakeLog(
                $this->modulo, "Ingresó a vista de histórico notificación de cliente buzon_general.ID {$id}",
                "El usuario ingresó a la vista de histórico notificación de cliente buzon_general.ID {$id}",
                Auth::user()->id
            );

            return view('mods.notificacion_cliente.historico', compact('histo', 'title', 'id'));

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en histórico', 'Error en el ingreso de histórico de notificaciones: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function eliminar_view($id){
        try {

            $noti=buzon_general::find($id);
            $title='Eliminar notifiación';

            Utils::MakeLog(
                $this->modulo, "Ingresó a vista de eliminar notificación de cliente buzon_general.ID {$id}",
                "El usuario ingresó a la vista de eliminar notificación de cliente buzon_general.ID {$id}",
                Auth::user()->id
            );

            return view('mods.notificacion_cliente.eliminar', compact('noti', 'title', 'id'));

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en eliminar', 'Error en el ingreso de módulo de eliminar notificaciones: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function eliminar(Request $request){
        try {

            $noti=buzon_general::find($request->id);
            $noti->delete();
            buzon_cliente::where('mensaje_id',$request->id)->delete();

            Utils::MakeLog($this->modulo, 'Eliminó Notificación de Cliente ID '.$request->id, 'Usuario eliminó la Notificación de Cliente buzon_general.ID '.$request->id,Auth::user()->id);

            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en eliminar', 'Error en el ingreso de módulo de eliminar notificaciones: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function check_archivo($file, $request, $oper)
    {
        try {

            $user = Auth::user();
            if ($file->getSize() > 2000000) {
                throw new \Exception('El archivo debe ser MENOR a 2MB');
            }

            $fileName = 'mensajeNuevo_'.Carbon::now()->format('Ymd').$file->getClientOriginalExtension();

            if ($file->getClientOriginalExtension() != 'csv')
                throw new \Exception('El archivo debe ser CSV');

            $destinationPath = public_path($fileName);

            $filename = $file->getClientOriginalName();
            $tempPath = $file->getRealPath();

            $clientesNotificacion = [];
            $fila = 1;

            if (($gestor = fopen($tempPath, "r")) !== FALSE) {

                while (($datos = fgetcsv($gestor, 1000, ";")) !== FALSE) {
                    // 'CODIGO' se directamente descartar la MACRO
                    if ($fila > 0 && $datos[0] != 'CODIGO') {
                        $codigo= trim($datos[0]);
                        array_push($clientesNotificacion, [
                            'codcli'=>$codigo
                        ]);
                    }
                    if ($fila == 10000){
                        break;
                    }
                    $fila++;
                }
                fclose($gestor);
            }

            $buzonGeneral = new buzon_general();
            $buzonGeneral->titulo=$request->titulo;
            $buzonGeneral->file_path=$destinationPath;
            $buzonGeneral->file_name=$fileName;
            $buzonGeneral->mensaje=$request->mensaje;
            $buzonGeneral->general=$request->general;
            $buzonGeneral->user_id=$user->id;
            $buzonGeneral->estatus=Constants::NOTIFICACION_CLIENTE_PROCESANDO;
            $buzonGeneral->fecha_exp=$request->fecha_exp;
            $buzonGeneral->user_name=$user->nombre .' '.$user->apellido;
            $buzonGeneral->save();

            // acá realizar la insersión de buzon_cliente desde el arreglo data
            foreach($clientesNotificacion as $cn){
                $buzonCliente = new buzon_cliente();
                $buzonCliente->user_id = $cn['codcli'];
                $buzonCliente->mensaje_id = $buzonGeneral->id;
                $buzonCliente->estatus = Constants::NOTIFICACION_CLIENTE_REGISTRADA; 
                $buzonCliente->leido = 0;
                $buzonCliente->save();
                
            }

            $buzonAudit = new buzon_audit();
            $buzonAudit->noti_id=$buzonGeneral->id;
            $buzonAudit->usuario_id=$user->id;
            $buzonAudit->accion = ($oper=='edit') ? 'Editó la notificación tipo por cliente' : 'Creó la notificación tipo por cliente';
            $buzonAudit->nombre=$user->nombre .' '.$user->apellido;
            $buzonAudit->save();
            
            return response()->json(['ok' => true]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en check archivo', 'Error en el procesamiento del archivo: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

    }

    public function getAdjuntoBase64(Request $request, $id){

        try{

            $buzonGeneral = buzon_general::find($id);
            if(is_null($buzonGeneral)){
                throw new \Exception('No existe el la notificación de cliente');
            }

            $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $id)->latest()->first();
            if(!$adjuntoNotificacion){
                return response()->json(['file' => false, 'message' => "No posee adjunto"], 200);
            }

            $sftp = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
            $conect = $sftp->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));

            if (!$conect) {
                throw new \Exception('Error en la descarga del archivo sftp');
            }

            $remoteFile = $sftp->get(env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
            $sftp->disconnect();

            if (!isset($remoteFile) || !$remoteFile) {
                throw new \Exception('Error en la descarga del archivo sftp: '.env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($remoteFile);

            $encodedContent = base64_encode($remoteFile);

            return response()->json([
                'file' => true,
                'file_content' => $encodedContent,
                'mime_type' => $mimeType,
                'filename' => $adjuntoNotificacion->nombre_archivo,
            ]);

        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error obtener adjunto via base64', 'Error en la obtención base64 del adjunto de notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    public function downloadAdjunto(Request $request, $id){
        try {

            $buzonGeneral = buzon_general::find($id);
            if(is_null($buzonGeneral)){
                throw new \Exception('No existe el la notificación de cliente');
            }

            $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $id)->latest()->first();
            if(!$adjuntoNotificacion){
                return response()->json(['file' => false, 'message' => "No posee adjunto"], 200);
            }

            $sftp = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
            $conect = $sftp->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));

            if (!$conect) {
                throw new \Exception('Error en la descarga del archivo sftp');
            }

            $remoteFile = $sftp->get(env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
            $sftp->disconnect();

            if (!isset($remoteFile) || !$remoteFile) {
                throw new \Exception('Error en la descarga del archivo sftp: '.env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
            }

            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mimeType = $finfo->buffer($remoteFile);

            Utils::MakeLog($this->modulo, 'Descargó archivo FTP de Notificación de Cliente ID '.$request->id, 'Usuario descargó archivo FTP de la Notificación de Cliente buzon_general.ID '.$id,Auth::user()->id);

            header('Content-Type: application/x-download');
            header('Content-Disposition: attachment; filename="' . $adjuntoNotificacion->nombre_archivo . '"');
            header('Cache-Control: private, max-age=0, must-revalidate');
            header('Pragma: public');
            echo $remoteFile;

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en la descarga del adjunto', 'Error en la descarga del adjunto de notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            abort(500);
        }
    }

    public function eliminar_adjunto_view(Request $request, $id, $editView = null){

        try {
            $noti = buzon_general::find($id);
            $title='Eliminar archivo de notificación';

            Utils::MakeLog($this->modulo, 'Ingresó a la vista de eliminar archivo FTP de Notificación de Cliente ID '.$id, 'Usuario ingresó a la vista de eliminar archivo FTP de la Notificación de Cliente buzon_general.ID '.$id,Auth::user()->id);

            return view('mods.notificacion_cliente.eliminar-adjunto')->with([
                'title' => $title,
                'id' => $noti->id,
                'noti' => $noti,
                'editView' => $editView == '1' ? true : false
            ]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en vista eliminar adjunto', 'Error al ingreso de vista eliminar adjunto de notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            die('En estos momentos no puede ingresar al módulo.');
        }

    }

    public function eliminar_adjunto(Request $request){
        try {
            $noti = buzon_general::find($request->id);
            $adjuntoNotificacion = buzon_general_archivos::where('buzon_general_id', $noti->id)->latest()->first();
            if($adjuntoNotificacion){
                $sftpDelete = new SFTP(env('NOTIFICACIONES_SFTP_HOST'));
                $conect = $sftpDelete->login(env('NOTIFICACIONES_SFTP_USERNAME'), env('NOTIFICACIONES_SFTP_PASSWORD'));
                if (!$conect) {
                    throw new \Exception('Error en la eliminación del archivo sftp');
                }
                $sftpDelete->delete(env('NOTIFICACIONES_SFTP_ROOT') .$adjuntoNotificacion->ubicacion_sftp);
                $sftpDelete->disconnect();

                $adjuntoNotificacion->delete();
            }

            Utils::MakeLog($this->modulo, 'Eliminó archivo FTP de Notificación de Cliente ID '.$noti->id, 'Usuario eliminó archivo FTP de la Notificación de Cliente buzon_general.ID '.$noti->id,Auth::user()->id);

            return response()->json([
                'ok' => true,
            ]);
        }catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog($this->modulo, 'Error en confirmación eliminar adjunto', 'Error al ingreso de eliminar adjunto de notificación: ' .  $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), $user->id);
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }
    }
}
