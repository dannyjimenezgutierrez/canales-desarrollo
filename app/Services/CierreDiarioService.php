<?php

namespace App\Services;

use App\Extentions\UCIRest;
use App\Extentions\Utils;
use App\Models\CierreDiarioDia;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CierreDiarioService
{
    private $resolvedAccountingDate = false;
    private $coreAccountingDate;

    public function getSteps()
    {
        return [
            [
                'code' => '053100',
                'name' => 'Cierre 05-3100',
                'subsystem' => '05',
                'transaction' => '3100',
                'version' => '01',
                'chain' => '05310001',
                'noChange' => '2',
                'hasJoinQuirk' => false,
                'errorMode' => 'account_errors',
                'errorAccountSubsystem' => '05',
            ],
            [
                'code' => '012004',
                'name' => 'Cierre 01-2004',
                'subsystem' => '01',
                'transaction' => '2004',
                'version' => '01',
                'chain' => '01200401',
                'noChange' => '',
                'hasJoinQuirk' => true,
                'errorMode' => 'account_errors',
                'errorAccountSubsystem' => '04',
            ],
            [
                'code' => '012000',
                'name' => 'Cierre 01-2000',
                'subsystem' => '01',
                'transaction' => '2000',
                'version' => '01',
                'chain' => '01200001',
                'noChange' => '',
                'hasJoinQuirk' => true,
                'errorMode' => 'account_errors',
                'errorAccountSubsystem' => null,
            ],
            [
                'code' => '122000',
                'name' => 'Cierre 12-2000',
                'subsystem' => '12',
                'transaction' => '2000',
                'version' => '01',
                'chain' => '12200001',
                'noChange' => '',
                'hasJoinQuirk' => true,
                'errorMode' => 'account_errors',
                'errorAccountSubsystem' => '06',
            ],
            [
                'code' => '012001',
                'name' => 'Fecha contable 01-2001',
                'subsystem' => '01',
                'transaction' => '2001',
                'version' => '01',
                'chain' => null,
                'noChange' => '',
                'errorMode' => 'immediate',
                'errorAccountSubsystem' => null,
            ],
        ];
    }

    public function listClosedDays()
    {
        if (!$this->daysTableExists()) {
            return collect();
        }

        return CierreDiarioDia::orderBy('fecha_cierre', 'desc')
            ->orderBy('id', 'desc')
            ->get();
    }

    public function listHistory()
    {
        return $this->listClosedDays()->map(function ($day) {
            return $this->serializeDay($day);
        })->values();
    }

    public function findDay($fecha)
    {
        if (!$this->daysTableExists()) {
            return null;
        }

        return CierreDiarioDia::whereDate('fecha_cierre', $fecha)->first();
    }

    public function getCoreAccountingDate()
    {
        if ($this->resolvedAccountingDate) {
            return $this->coreAccountingDate;
        }

        $this->coreAccountingDate = $this->resolveCoreAccountingDate();
        $this->resolvedAccountingDate = true;

        return $this->coreAccountingDate;
    }

    public function executeStep($fecha, $codigo)
    {
        if (!$this->daysTableExists()) {
            return $this->failResult(
                'No existe la tabla cierre_diario_dias. Ejecute el CREATE TABLE en aurora_finance.'
            );
        }

        $dateGate = $this->assertCloseDateAllowed($fecha);
        if ($dateGate['ok'] === false) {
            return $dateGate;
        }

        $step = $this->findStep($codigo);
        if ($step === null) {
            return $this->failResult('Transacción no soportada');
        }

        $record = $this->prepareRecord($fecha, $step);
        if (isset($record['ok']) && $record['ok'] === false) {
            return $record;
        }

        $this->markStepSent($record, $step);
        $coreResult = $this->sendExecute($step, $fecha);
        $this->recordTrace('MAN ' . $step['code'], [
            'fecha' => $fecha,
            'ok' => $coreResult['ok'] ?? null,
            'message' => $coreResult['message']
                ?? $this->coreMessage($coreResult['data'] ?? null),
        ]);
        if ($this->isHardCoreFailure($coreResult)) {
            $failed = $this->failResult(
                $coreResult['message'] ?? 'Error al ejecutar en el core'
            );
            $failed['code'] = $step['code'];
            $failed['name'] = $step['name'];
            $this->persistStepResult($record, $step, $failed);
            $failed['day'] = $this->serializeDay($record->fresh());
            return $failed;
        }

        $inspected = $this->resolveStepStatus($record, $step, $fecha, false);
        $this->persistStepResult($record, $step, $inspected);
        $inspected['day'] = $this->serializeDay($record->fresh());

        return $inspected;
    }

    public function consultStepStatus($fecha, $codigo)
    {
        if (!$this->daysTableExists()) {
            return $this->failResult(
                'No existe la tabla cierre_diario_dias. Ejecute el CREATE TABLE en aurora_finance.'
            );
        }

        $step = $this->findStep($codigo);
        if ($step === null) {
            return $this->failResult('Transacción no soportada');
        }

        $record = $this->findDay($fecha);
        if ($record === null) {
            return $this->failResult('No hay un cierre en curso para esa fecha');
        }

        $mustHaveStarted = !$this->isWithinStartGrace($record, $step);
        $inspected = $this->resolveStepStatus(
            $record,
            $step,
            $fecha,
            $mustHaveStarted
        );
        $this->persistStepResult($record, $step, $inspected);
        $inspected['day'] = $this->serializeDay($record->fresh());

        return $inspected;
    }

    public function releaseStuckDay($fecha)
    {
        if (!$this->daysTableExists()) {
            return $this->failResult(
                'No existe la tabla cierre_diario_dias. '
                . 'Ejecute el CREATE TABLE en aurora_finance.'
            );
        }

        $record = $this->findDay($fecha);
        $gate = $this->assertStuckDay($record);
        if ($gate['ok'] === false) {
            return $gate;
        }

        $step = $this->findStep($record->paso_actual);
        $coreGate = $this->assertCoreNeverStarted($step, $fecha);
        if ($coreGate['ok'] === false) {
            return $coreGate;
        }

        return $this->markStuckDayAsError($record, $step);
    }

    private function findStep($codigo)
    {
        foreach ($this->getSteps() as $step) {
            if ($step['code'] === $codigo) {
                return $step;
            }
        }

        return null;
    }

    private function prepareRecord($fecha, array $step)
    {
        $record = $this->findDay($fecha);
        $gate = $this->assertCanRun($record, $step);
        if ($gate['ok'] === false) {
            return $gate;
        }

        $user = Auth::user();
        $userName = trim(($user->nombre ?? '') . ' ' . ($user->apellido ?? ''));

        if ($record === null) {
            return CierreDiarioDia::create([
                'fecha_cierre' => $fecha,
                'estatus' => CierreDiarioDia::STATUS_PROCESSING,
                'paso_actual' => $step['code'],
                'pasos_ok' => json_encode([]),
                'mensaje_error' => null,
                'detalle_json' => json_encode(['steps' => []]),
                'user_id' => $user ? $user->id : null,
                'user_nombre' => $userName !== '' ? $userName : null,
                'started_at' => Carbon::now(),
                'finished_at' => null,
            ]);
        }

        $record->estatus = CierreDiarioDia::STATUS_PROCESSING;
        $record->paso_actual = $step['code'];
        $record->mensaje_error = null;
        $record->user_id = $user ? $user->id : $record->user_id;
        $record->user_nombre = $userName !== '' ? $userName : $record->user_nombre;
        if ($record->started_at === null) {
            $record->started_at = Carbon::now();
        }
        $record->finished_at = null;
        $record->save();

        return $record;
    }

    private function assertCanRun($record, array $step)
    {
        if ($record === null) {
            return $this->isFirstStep($step)
                ? ['ok' => true]
                : $this->failResult('Debe ejecutar las transacciones en orden');
        }

        if ($record->estatus === CierreDiarioDia::STATUS_CLOSED) {
            return $this->failResult('Esa fecha ya fue cerrada desde canales');
        }

        $completed = $record->completedSteps();
        if (in_array($step['code'], $completed, true)) {
            return $this->failResult('Esa transacción ya se ejecutó para la fecha');
        }

        $expected = $this->nextExpectedCode($completed);
        if ($expected !== $step['code']) {
            return $this->failResult(
                'Debe ejecutar primero ' . $expected
            );
        }

        return ['ok' => true];
    }

    private function assertStuckDay($record)
    {
        if ($record === null) {
            return $this->failResult('No hay un cierre para esa fecha');
        }

        if ($record->estatus !== CierreDiarioDia::STATUS_PROCESSING) {
            return $this->failResult(
                'Solo se puede liberar un día en procesando'
            );
        }

        return ['ok' => true];
    }

    private function assertCoreNeverStarted($step, $fecha)
    {
        if ($step === null) {
            return $this->failResult('Paso actual no soportado');
        }

        if ($step['errorMode'] === 'immediate') {
            return ['ok' => true];
        }

        $snapshot = $this->snapshotForRelease($step, $fecha);
        if ($snapshot['ok'] === false) {
            return $snapshot;
        }

        return $this->assertSnapshotNeverStarted($snapshot, $step);
    }

    private function assertSnapshotNeverStarted(array $snapshot, array $step)
    {
        if (!empty($snapshot['processing'])) {
            return $this->failResult(
                'El core sigue ejecutando ' . $step['code']
                . '. No se libera el día.'
            );
        }

        if (empty($snapshot['notStarted'])) {
            return $this->failResult(
                'El core ya registró el paso ' . $step['code']
                . '. No se libera el día.'
            );
        }

        return ['ok' => true];
    }

    private function snapshotForRelease(array $step, $fecha)
    {
        $query = UCIRest::enviarConsultaCore(
            'cierre_diario_estado',
            'CON',
            $step['subsystem'],
            $step['transaction'],
            $this->statusReplacements($step, $fecha)
        );

        if ($query['ok'] === false) {
            return $this->releaseQueryFailure(
                $query['message'] ?? '',
                $step
            );
        }

        $snapshot = $this->buildSnapshot($query['data']);
        $snapshot['ok'] = true;

        return $snapshot;
    }

    private function releaseQueryFailure($message, array $step)
    {
        if ($this->isProcessingMessage($message)) {
            return $this->failResult(
                'El core sigue ejecutando ' . $step['code']
                . '. No se libera el día.'
            );
        }

        return $this->failResult(
            'No se pudo consultar el core. No se libera el día.'
        );
    }

    private function markStuckDayAsError($record, array $step)
    {
        $message = 'Liberado manualmente: el core no inició '
            . $step['code'] . '.';
        $this->storeReleaseDetail($record, $step, $message);
        $record->estatus = CierreDiarioDia::STATUS_ERROR;
        $record->mensaje_error = $message;
        $record->finished_at = Carbon::now();
        $record->save();

        return [
            'ok' => true,
            'stopped' => true,
            'status' => 'error',
            'message' => $message,
            'day' => $this->serializeDay($record->fresh()),
        ];
    }

    private function storeReleaseDetail($record, array $step, $message)
    {
        $detail = $record->detail();
        if (!isset($detail['steps']) || !is_array($detail['steps'])) {
            $detail['steps'] = [];
        }

        $previous = $detail['steps'][$step['code']] ?? [];
        if (!is_array($previous)) {
            $previous = [];
        }

        $previous['ok'] = false;
        $previous['message'] = $message;
        $detail['steps'][$step['code']] = $previous;
        $record->detalle_json = json_encode($detail);
    }

    private function isFirstStep(array $step)
    {
        $steps = $this->getSteps();

        return $steps[0]['code'] === $step['code'];
    }

    private function nextExpectedCode(array $completed)
    {
        foreach ($this->getSteps() as $step) {
            if (!in_array($step['code'], $completed, true)) {
                return $step['code'];
            }
        }

        return null;
    }

    private function sendExecute(array $step, $fecha)
    {
        if ($step['errorMode'] === 'immediate') {
            return UCIRest::enviarConsultaCore(
                'cierre_diario_fecha',
                'MAN',
                $step['subsystem'],
                $step['transaction'],
                [
                    '{{fcn}}' => $fecha,
                    '{{fecha_corta}}' => $fecha,
                    '{{random}}' => (string) (mt_rand() / mt_getrandmax()),
                ]
            );
        }

        $screen = $this->loadBatchScreen($step, $fecha);
        if ($screen['ok'] === false) {
            return $screen;
        }

        $processes = $this->getNamedTableRecords(
            $screen['data'],
            'TPROCESOSBATCH',
            [
                'CSUBSISTEMA',
                'SPROCESO',
                'COMANDO',
                'HABILITADO',
                'CSUBSISTEMA_TRANSACCION',
                'CTRANSACCION',
                'VERSIONTRANSACCION',
            ]
        );

        $this->recordTrace('CON ' . $step['code'], [
            'fecha' => $fecha,
            'procesos' => $processes,
            'estado' => $this->getControlValue($screen['data'], 'ESTADO'),
        ]);

        if ($processes === []) {
            $this->recordTrace('TPROCESOSBATCH vacio ' . $step['code'], [
                'fecha' => $fecha,
                'tabla' => $this->xmlTableByName(
                    $screen['data'],
                    'TPROCESOSBATCH'
                ),
                'mensaje' => $this->coreMessage($screen['data']),
            ]);

            return [
                'ok' => false,
                'message' => 'El core no devolvió el proceso '
                    . $step['code']
                    . ' en TPROCESOSBATCH. '
                    . config('uci.user')
                    . ' no tiene el catálogo o el filtro no trajo filas.',
            ];
        }

        $oldEstado = (string) $this->getControlValue($screen['data'], 'ESTADO');

        return UCIRest::enviarConsultaCore(
            'cierre_diario_ejecutar',
            'MAN',
            $step['subsystem'],
            $step['transaction'],
            $this->executionReplacements(
                $step,
                $fecha,
                'PROCESANDO',
                $oldEstado,
                $this->buildExecuteTablesXml($screen['data'], $step, $processes)
            )
        );
    }

    private function loadBatchScreen(array $step, $fecha)
    {
        return UCIRest::enviarConsultaCore(
            'cierre_diario_estado',
            'CON',
            $step['subsystem'],
            $step['transaction'],
            $this->statusReplacements($step, $fecha)
        );
    }

    private function executionReplacements(
        array $step,
        $fecha,
        $estado,
        $oldEstado = '',
        $tablesXml = ''
    ) {
        $joinQuirk = '';
        if (!empty($step['hasJoinQuirk'])) {
            $joinQuirk = '<CAM name="__JOIN_QUIRK__" pk="0">'
                . '<VAL>true</VAL></CAM>';
        }

        if ($estado === null || $estado === '') {
            $estadoCam = '<CAM name="ESTADO" pk="0"/>';
        } else {
            $estadoCam = '<CAM name="ESTADO" pk="0"><VAL>'
                . htmlspecialchars((string) $estado, ENT_XML1)
                . '</VAL><OLDVAL>'
                . htmlspecialchars((string) $oldEstado, ENT_XML1)
                . '</OLDVAL></CAM>';
        }

        $noChangeCam = '<CAM name="NOCAMBIA" pk="0"/>';
        if ($step['noChange'] !== '') {
            $noChangeCam = '<CAM name="NOCAMBIA" pk="0"><VAL>'
                . $step['noChange'] . '</VAL></CAM>';
        }

        return [
            '{{fcn}}' => $fecha,
            '{{join_quirk}}' => $joinQuirk,
            '{{estado_cam}}' => $estadoCam,
            '{{cadena}}' => $step['chain'],
            '{{fecha}}' => $this->formatDateTime($fecha),
            '{{nocambia_cam}}' => $noChangeCam,
            '{{tablas_det}}' => $tablesXml,
        ];
    }

    private function buildExecuteTablesXml($response, array $step, array $processes)
    {
        return $this->xmlTableByName($response, 'TCONSULTAREPORTEPARAMETROS')
            . $this->buildProcessTableXml($step, $processes)
            . $this->xmlTableByName($response, 'TLOGPROCESOBATCH')
            . $this->xmlTableByName($response, 'TCONTROLPROCESOBATCH');
    }

    private function xmlTableByName($response, $tableName)
    {
        if (!is_object($response)) {
            return '';
        }

        $tables = $response->xpath('//TBL[@name="' . $tableName . '"]');
        if (!is_array($tables) || !isset($tables[0])) {
            return '';
        }

        return $tables[0]->asXML();
    }

    private function buildProcessTableXml(array $step, array $processes)
    {
        $registers = [];
        foreach ($processes as $index => $process) {
            $registers[] = $this->buildProcessRegisterXml($process, $index);
        }

        return '<TBL alias="tprocesosbatch1" blq="0" mpg="0" name="TPROCESOSBATCH"'
            . ' npg="1" nrg="' . count($registers) . '" ract="0">'
            . '<CRI alias="tprocesosbatch1" cond="LIKE"'
            . ' name="CSUBSISTEMA_TRANSACCION" val="'
            . $step['subsystem'] . '"/>'
            . '<CRI alias="tprocesosbatch1" cond="LIKE" name="CTRANSACCION" val="'
            . $step['transaction'] . '"/>'
            . '<CRI alias="tprocesosbatch1" cond="LIKE"'
            . ' name="VERSIONTRANSACCION" val="'
            . $step['version'] . '"/>'
            . implode('', $registers)
            . '</TBL>';
    }

    private function buildProcessRegisterXml(array $process, $index)
    {
        $names = [
            'CSUBSISTEMA',
            'SPROCESO',
            'COMANDO',
            'HABILITADO',
            'CSUBSISTEMA_TRANSACCION',
            'CTRANSACCION',
            'VERSIONTRANSACCION',
        ];

        $fields = [];
        foreach ($names as $name) {
            $value = htmlspecialchars(
                (string) ($process[$name] ?? ''),
                ENT_XML1
            );
            $fields[] = '<CAM alias="tprocesosbatch1" name="' . $name
                . '" pk="0"><VAL>' . $value . '</VAL><OLDVAL>'
                . $value . '</OLDVAL></CAM>';
        }

        return '<REG numero="' . $index . '">'
            . implode('', $fields)
            . '</REG>';
    }

    private function statusReplacements(array $step, $fecha)
    {
        return [
            '{{fcn}}' => $fecha,
            '{{fecha}}' => $this->formatDateTime($fecha),
            '{{cadena}}' => $step['chain'],
            '{{filtro_subsistema}}' => $step['subsystem'],
            '{{filtro_transaccion}}' => $step['transaction'],
            '{{filtro_version}}' => $step['version'],
        ];
    }

    private function isHardCoreFailure(array $coreResult)
    {
        if ($coreResult['ok'] !== false) {
            return false;
        }

        return !$this->isProcessingMessage($coreResult['message'] ?? '');
    }

    private function resolveStepStatus($record, array $step, $fecha, $mustHaveStarted)
    {
        $base = [
            'ok' => false,
            'stopped' => true,
            'finished' => false,
            'status' => 'error',
            'code' => $step['code'],
            'name' => $step['name'],
            'message' => '',
            'processEstado' => null,
            'process' => null,
            'counts' => null,
            'subsystems' => [],
            'errors' => [],
        ];

        if ($step['errorMode'] === 'immediate') {
            $base['ok'] = true;
            $base['stopped'] = false;
            $base['finished'] = true;
            $base['status'] = 'terminado';
            $base['message'] = 'Transacción ejecutada';
            return $base;
        }

        $snapshot = $this->queryProcessSnapshot($step, $fecha);
        $logs = $snapshot['process']['logs'] ?? [];
        $base['process'] = $snapshot['process'];
        $base['processEstado'] = $snapshot['estado'];
        $base['message'] = $snapshot['message'];
        $base['subsystems'] = $this->subsystemRows($logs);
        $base['counts'] = $this->processCountsFromLogs($logs);

        if (!empty($snapshot['notStarted'])) {
            if ($mustHaveStarted) {
                $base['ok'] = false;
                $base['stopped'] = true;
                $base['finished'] = true;
                $base['status'] = 'error';
                $base['message'] = 'El core no inició el proceso de '
                    . $step['code'] . '.';
                return $base;
            }

            $base['ok'] = true;
            $base['stopped'] = false;
            $base['finished'] = false;
            $base['status'] = 'procesando';
            $base['message'] = 'Proceso en curso (PROCESANDO)';
            return $base;
        }

        if ($snapshot['processing']) {
            $base['ok'] = true;
            $base['stopped'] = false;
            $base['finished'] = false;
            $base['status'] = 'procesando';
            $base['message'] = $this->processingDisplayMessage(
                $snapshot['estado'],
                $snapshot['message']
            );
            return $base;
        }

        return $this->finishBatchStep($base, $step, $fecha, $snapshot);
    }

    private function queryProcessSnapshot(array $step, $fecha)
    {
        $query = UCIRest::enviarConsultaCore(
            'cierre_diario_estado',
            'CON',
            $step['subsystem'],
            $step['transaction'],
            $this->statusReplacements($step, $fecha)
        );

        if ($query['ok'] === false) {
            return $this->snapshotFromFailedQuery($query['message'] ?? '');
        }

        return $this->buildSnapshot($query['data']);
    }

    private function snapshotFromFailedQuery($message)
    {
        if ($this->isProcessingMessage($message)) {
            return $this->processingSnapshot(
                $message,
                null,
                [],
                null,
                'PROCESANDO'
            );
        }

        return [
            'processing' => false,
            'notStarted' => true,
            'estado' => '',
            'message' => $message,
            'process' => [
                'log' => null,
                'logs' => [],
                'control' => null,
            ],
        ];
    }

    private function buildSnapshot($response)
    {
        $message = $this->coreMessage($response);
        $estado = strtoupper(trim((string) $this->getControlValue($response, 'ESTADO')));
        $logFields = [
            'CSUBSISTEMA',
            'FREALINICIOPROCESO',
            'FREALFINALIZAPROCESO',
            'CUENTASAPROCESAR',
            'CUENTASPROCESADAS',
            'CUENTASPROCESADASCORRECTAMENTE',
            'CUENTASPROCESADASCONERROR',
            'LOGERROR',
            'FCONTABLE',
        ];
        $logs = $this->getNamedTableRecords(
            $response,
            'TLOGPROCESOBATCH',
            $logFields
        );
        $log = $logs[0] ?? null;
        $control = $this->firstRecord($response, 'TCONTROLPROCESOBATCH', [
            'FREALINICIOPROCESO',
            'FREALFINALIZAPROCESO',
            'FCONTABLE',
        ]);

        $startedAt = $this->firstNonEmptyDate($control, $logs, 'FREALINICIOPROCESO');
        $controlFinished = trim((string) ($control['FREALFINALIZAPROCESO'] ?? ''));
        $allLogsFinished = $logs !== [] && $this->allLogsFinished($logs);
        $logError = $this->joinedLogErrors($logs);

        if ($this->isFinishedStatus($estado)
            || $controlFinished !== ''
            || $allLogsFinished
        ) {
            return [
                'processing' => false,
                'notStarted' => false,
                'estado' => $estado !== '' ? $estado : 'TERMINADO',
                'message' => $message !== '' ? $message : $logError,
                'process' => [
                    'log' => $log,
                    'logs' => $logs,
                    'control' => $control,
                ],
            ];
        }

        if ($this->isProcessingStatus($estado)
            || $startedAt !== ''
            || $this->isProcessingMessage($message)
            || $this->isProcessingMessage($logError)
        ) {
            return $this->processingSnapshot(
                $message !== '' ? $message : $logError,
                $log,
                $logs,
                $control,
                $estado !== '' ? $estado : 'PROCESANDO'
            );
        }

        return [
            'processing' => false,
            'notStarted' => true,
            'estado' => $estado,
            'message' => $message,
            'process' => [
                'log' => $log,
                'logs' => $logs,
                'control' => $control,
            ],
        ];
    }

    private function processingDisplayMessage($estado, $message)
    {
        if ($this->isProcessingMessage($message)
            || $this->isProcessingStatus($estado)
        ) {
            return 'Proceso en curso (' . ($estado ?: 'PROCESANDO') . ')';
        }

        if ($this->isGenericSuccessMessage($message)) {
            return 'Proceso en curso (PROCESANDO)';
        }

        if ($message !== '') {
            return $message;
        }

        return 'Proceso en curso (PROCESANDO)';
    }

    private function processingSnapshot($message, $log, array $logs, $control, $estado)
    {
        return [
            'processing' => true,
            'notStarted' => false,
            'estado' => $estado,
            'message' => $message,
            'process' => [
                'log' => $log,
                'logs' => $logs,
                'control' => $control,
            ],
        ];
    }

    private function finishBatchStep(array $base, array $step, $fecha, array $snapshot)
    {
        $logs = $snapshot['process']['logs'] ?? [];
        $errorCount = (int) (($base['counts']['errors'] ?? 0));
        $logError = $this->joinedLogErrors($logs);
        $accountErrors = $this->collectAccountErrors($step, $fecha, $logs);

        if (isset($accountErrors['processing']) && $accountErrors['processing'] === true) {
            $base['ok'] = true;
            $base['stopped'] = false;
            $base['finished'] = false;
            $base['status'] = 'procesando';
            $base['message'] = $accountErrors['message'] ?? $base['message'];
            return $base;
        }

        $errors = $accountErrors['rows'] ?? [];
        if ($errors !== [] || $errorCount > 0) {
            return $this->completeBatchWithAccountErrors($base, $step, $errors);
        }

        if ($this->isRealErrorMessage($logError)) {
            $base['message'] = $logError;
            $base['errors'] = [];
            $base['status'] = 'error';
            $base['finished'] = true;
            return $base;
        }

        $base['ok'] = true;
        $base['stopped'] = false;
        $base['finished'] = true;
        $base['status'] = 'terminado';
        if ($base['message'] === '') {
            $base['message'] = 'Proceso terminado';
        }

        return $base;
    }

    private function completeBatchWithAccountErrors(
        array $base,
        array $step,
        array $errors
    ) {
        $base['errors'] = $errors;
        $base['message'] = $errors !== []
            ? 'La transacción ' . $step['code']
                . ' devolvió ' . count($errors) . ' error(es)'
            : 'El proceso finalizó con cuentas en error';
        $base['ok'] = true;
        $base['stopped'] = false;
        $base['finished'] = true;
        $base['status'] = 'terminado';

        return $base;
    }

    private function collectAccountErrors(array $step, $fecha, array $logs)
    {
        $subsystems = $this->accountSubsystemsToQuery($step, $logs);
        if ($subsystems === []) {
            return ['rows' => []];
        }

        $rows = [];
        foreach ($subsystems as $subsystem) {
            $query = UCIRest::enviarConsultaCore(
                'cierre_diario_errores',
                'CON',
                '01',
                '2002',
                [
                    '{{fcn}}' => $fecha,
                    '{{fecha}}' => $this->formatDateTime($fecha),
                    '{{filtro_subsistema_transaccion}}' => $step['subsystem'],
                    '{{filtro_transaccion}}' => $step['transaction'],
                    '{{filtro_version}}' => $step['version'],
                    '{{filtro_subsistema_cuenta}}' => $subsystem,
                    '{{cadena}}' => $step['chain'],
                ]
            );

            if ($query['ok'] === false) {
                $message = $query['message'] ?? 'No se pudieron consultar los errores';
                if ($this->isProcessingMessage($message)) {
                    return [
                        'processing' => true,
                        'message' => $message,
                        'rows' => [],
                    ];
                }
                continue;
            }

            $found = $this->getNamedTableRecords(
                $query['data'],
                'TCUENTAFECHACONTABLE',
                [
                    'CCUENTA',
                    'CRESULTADO',
                    'TEXTOERROR',
                    'CCODIGOPROCESAR',
                    'CSUBSISTEMA',
                ]
            );
            foreach ($found as $row) {
                if (empty($row['CSUBSISTEMA'])) {
                    $row['CSUBSISTEMA'] = $subsystem;
                }
                $rows[] = $row;
            }
        }

        return ['rows' => $rows];
    }

    private function accountSubsystemsToQuery(array $step, array $logs)
    {
        $subsystems = [];
        if (!empty($step['errorAccountSubsystem'])) {
            $subsystems[] = (string) $step['errorAccountSubsystem'];
        }

        foreach ($logs as $log) {
            $code = trim((string) ($log['CSUBSISTEMA'] ?? ''));
            $errors = (int) ($log['CUENTASPROCESADASCONERROR'] ?? 0);
            if ($code !== '' && $errors > 0) {
                $subsystems[] = $code;
            }
        }

        return array_values(array_unique($subsystems));
    }

    private function firstNonEmptyDate($control, array $logs, $field)
    {
        $fromControl = trim((string) ($control[$field] ?? ''));
        if ($fromControl !== '') {
            return $fromControl;
        }

        foreach ($logs as $log) {
            $value = trim((string) ($log[$field] ?? ''));
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function allLogsFinished(array $logs)
    {
        foreach ($logs as $log) {
            if (trim((string) ($log['FREALFINALIZAPROCESO'] ?? '')) === '') {
                return false;
            }
        }

        return true;
    }

    private function joinedLogErrors(array $logs)
    {
        $messages = [];
        foreach ($logs as $log) {
            $text = trim((string) ($log['LOGERROR'] ?? ''));
            if ($text !== '' && !in_array($text, $messages, true)) {
                $messages[] = $text;
            }
        }

        return implode(' | ', $messages);
    }

    private function subsystemRows(array $logs)
    {
        $rows = [];
        foreach ($logs as $log) {
            $rows[] = [
                'CSUBSISTEMA' => (string) ($log['CSUBSISTEMA'] ?? ''),
                'started_at' => (string) ($log['FREALINICIOPROCESO'] ?? ''),
                'finished_at' => (string) ($log['FREALFINALIZAPROCESO'] ?? ''),
                'to_process' => $this->countValue($log['CUENTASAPROCESAR'] ?? null),
                'processed' => $this->countValue($log['CUENTASPROCESADAS'] ?? null),
                'ok' => $this->countValue(
                    $log['CUENTASPROCESADASCORRECTAMENTE'] ?? null
                ),
                'errors' => $this->countValue(
                    $log['CUENTASPROCESADASCONERROR'] ?? null
                ),
            ];
        }

        return $rows;
    }

    private function processCountsFromLogs(array $logs)
    {
        $sum = [
            'to_process' => 0,
            'processed' => 0,
            'ok' => 0,
            'errors' => 0,
        ];
        $hasValue = false;
        foreach ($logs as $log) {
            $row = $this->processCounts($log);
            if ($row === null) {
                continue;
            }
            $hasValue = true;
            $sum['to_process'] += (int) $row['to_process'];
            $sum['processed'] += (int) $row['processed'];
            $sum['ok'] += (int) $row['ok'];
            $sum['errors'] += (int) $row['errors'];
        }

        return $hasValue ? $sum : null;
    }

    private function persistStepResult($record, array $step, array $result)
    {
        $detail = $record->detail();
        if (!isset($detail['steps']) || !is_array($detail['steps'])) {
            $detail['steps'] = [];
        }
        $previous = isset($detail['steps'][$step['code']])
            && is_array($detail['steps'][$step['code']])
            ? $detail['steps'][$step['code']]
            : [];

        $detail['steps'][$step['code']] = [
            'ok' => $result['ok'],
            'message' => $result['message'],
            'process' => $result['process'],
            'subsystems' => $result['subsystems'] ?? [],
            'counts' => $result['counts']
                ?? $this->processCountsFromLogs(
                    $result['process']['logs'] ?? []
                ),
            'errors' => $result['errors'],
            'sent_at' => $previous['sent_at'] ?? Carbon::now()->toDateTimeString(),
        ];

        $record->detalle_json = json_encode($detail);
        $record->paso_actual = $step['code'];

        if (!empty($result['status']) && $result['status'] === 'procesando') {
            $record->estatus = CierreDiarioDia::STATUS_PROCESSING;
            $record->mensaje_error = null;
            $record->finished_at = null;
            $record->save();
            return;
        }

        if ($result['ok'] === true) {
            $completed = $record->completedSteps();
            $completed[] = $step['code'];
            $completed = array_values(array_unique($completed));
            $record->pasos_ok = json_encode($completed);
            $record->mensaje_error = null;

            if (count($completed) >= count($this->getSteps())) {
                $record->estatus = CierreDiarioDia::STATUS_CLOSED;
                $record->finished_at = Carbon::now();
            } else {
                $record->estatus = CierreDiarioDia::STATUS_PROCESSING;
            }
        } else {
            $record->estatus = CierreDiarioDia::STATUS_ERROR;
            $record->mensaje_error = $result['message'];
            $record->finished_at = Carbon::now();
        }

        $record->save();
    }

    private function serializeDay(CierreDiarioDia $record)
    {
        return [
            'id' => $record->id,
            'fecha_cierre' => $record->closeDateString(),
            'fecha_cierre_label' => $record->closeDateLabel(),
            'estatus' => $record->estatus,
            'paso_actual' => $record->paso_actual,
            'pasos_ok' => $record->completedSteps(),
            'mensaje_error' => $record->mensaje_error,
            'has_errors' => $record->hasErrors(),
            'errors' => $record->collectedErrors(),
            'user_nombre' => $record->user_nombre,
            'started_at' => optional($record->started_at)->format('Y-m-d H:i:s'),
            'finished_at' => optional($record->finished_at)->format('Y-m-d H:i:s'),
        ];
    }

    private function coreMessage($response)
    {
        if (!is_object($response) || !isset($response->GRS)) {
            return '';
        }

        return trim((string) $response->GRS->MSGU);
    }

    private function markStepSent($record, array $step)
    {
        if (!is_object($record)) {
            return;
        }

        $detail = $record->detail();
        if (!isset($detail['steps']) || !is_array($detail['steps'])) {
            $detail['steps'] = [];
        }
        if (!isset($detail['steps'][$step['code']])
            || !is_array($detail['steps'][$step['code']])
        ) {
            $detail['steps'][$step['code']] = [];
        }

        $detail['steps'][$step['code']]['sent_at'] = Carbon::now()
            ->toDateTimeString();
        $record->detalle_json = json_encode($detail);
        $record->save();
    }

    private function isWithinStartGrace($record, array $step)
    {
        if (!is_object($record)) {
            return true;
        }

        $detail = $record->detail();
        $sentAt = $detail['steps'][$step['code']]['sent_at'] ?? null;
        if ($sentAt === null) {
            return true;
        }

        return Carbon::parse($sentAt)->gte(Carbon::now()->subSeconds(45));
    }

    private function getControlValue($response, $name)
    {
        if (!is_object($response)) {
            return null;
        }

        $fields = $response->xpath('//CTL/CAM');
        if (!is_array($fields)) {
            return null;
        }

        foreach ($fields as $field) {
            if ((string) $field['name'] === $name && isset($field->VAL)) {
                return (string) $field->VAL;
            }
        }

        return null;
    }

    private function isGenericSuccessMessage($message)
    {
        $text = strtoupper((string) $message);

        return strpos($text, 'TRANSACCION REALIZADA CORRECTAMENTE') !== false
            || strpos($text, 'TRANSACCIÓN REALIZADA CORRECTAMENTE') !== false;
    }

    private function isProcessingMessage($message)
    {
        $text = strtoupper((string) $message);

        return strpos($text, 'BAT001') !== false
            || strpos($text, 'EJECUTANDO PROCESO') !== false;
    }

    private function isRealErrorMessage($message)
    {
        $text = trim((string) $message);
        if ($text === '' || $this->isProcessingMessage($text)) {
            return false;
        }

        return true;
    }

    private function isProcessingStatus($estado)
    {
        $estado = strtoupper(trim((string) $estado));

        return $estado === 'PROCESANDO' || $estado === 'EJECUTANDO';
    }

    private function isFinishedStatus($estado)
    {
        $estado = strtoupper(trim((string) $estado));

        return $estado === 'TERMINADO'
            || $estado === 'FINALIZADO'
            || $estado === 'FIN';
    }

    private function firstRecord($response, $tableName, array $fieldNames)
    {
        $records = $this->getNamedTableRecords($response, $tableName, $fieldNames);

        return $records[0] ?? null;
    }

    private function getNamedTableRecords($response, $tableName, array $fieldNames)
    {
        $records = [];
        if (!is_object($response)) {
            return $records;
        }

        $tables = $response->xpath('//TBL[@name="' . $tableName . '"]');
        if (!is_array($tables)) {
            return $records;
        }

        foreach ($tables as $table) {
            $registers = $table->xpath('REG');
            if (!is_array($registers)) {
                continue;
            }

            foreach ($registers as $register) {
                $row = array_fill_keys($fieldNames, null);
                $fields = $register->xpath('CAM');
                if (!is_array($fields)) {
                    continue;
                }

                foreach ($fields as $field) {
                    $name = (string) $field['name'];
                    if (!in_array($name, $fieldNames, true)) {
                        continue;
                    }
                    if (isset($field->VAL)) {
                        $row[$name] = (string) $field->VAL;
                    } elseif (!isset($field->DEP)) {
                        $text = trim((string) $field);
                        if ($text !== '') {
                            $row[$name] = $text;
                        }
                    }
                }
                if ($this->rowHasData($row)) {
                    $records[] = $row;
                }
            }
        }

        return $records;
    }

    private function rowHasData(array $row)
    {
        foreach ($row as $value) {
            if ($value !== null && $value !== '') {
                return true;
            }
        }

        return false;
    }

    private function formatDateTime($fecha)
    {
        return Carbon::parse($fecha)->format('Y-m-d 00:00:00.000');
    }

    private function daysTableExists()
    {
        return Schema::hasTable('cierre_diario_dias');
    }

    private function assertCloseDateAllowed($fecha)
    {
        $accountingDate = $this->getCoreAccountingDate();
        if ($accountingDate === null) {
            $blocked = $this->failResult(
                'No se pudo consultar la fecha contable del core. No se inicia el cierre.'
            );
            $blocked['blocked'] = true;
            return $blocked;
        }

        if ($fecha > $accountingDate) {
            $blocked = $this->failResult(
                'La fecha de cierre '
                . $this->formatDisplayDate($fecha)
                . ' es mayor a la fecha contable del core '
                . $this->formatDisplayDate($accountingDate)
                . '. No se inicia el cierre.'
            );
            $blocked['blocked'] = true;
            return $blocked;
        }

        return ['ok' => true];
    }

    private function resolveCoreAccountingDate()
    {
        $lookups = [
            ['TSUCURSALFECHACONTABLE', ['CSUCURSAL' => 1000, 'COFICINA' => 1]],
            ['TSUCURSALFECHACONTABLE', ['CSUCURSAL' => 1000]],
            ['TFECHASCONTABLES', []],
            ['TSUBSISTEMAFECHACONTABLE', ['CSUBSISTEMA' => '01']],
            ['TSUBSISTEMAFECHACONTABLE', ['CSUBSISTEMA' => '05']],
        ];

        foreach ($lookups as $lookup) {
            $date = $this->accountingDateFromControlTable($lookup[0], $lookup[1]);
            if ($date !== null) {
                return $date;
            }
        }

        $this->recordTrace('fecha contable no encontrada');

        return null;
    }

    private function accountingDateFromControlTable($table, array $filters)
    {
        $columns = $this->oracleColumnNames($table);
        if ($columns === [] || !in_array('FCONTABLE', $columns, true)) {
            return null;
        }

        $this->recordTrace('columnas ' . $table, $columns);

        $sql = 'SELECT MAX(FCONTABLE) AS FCONTABLE FROM ' . $table
            . ' WHERE 1 = 1';
        if (in_array('FHASTA', $columns, true)) {
            $sql .= ' AND FHASTA = FNCFHASTA()';
        }
        foreach ($filters as $column => $value) {
            if (!in_array($column, $columns, true)) {
                continue;
            }
            $sql .= ' AND ' . $column . ' = ' . $this->sqlLiteral($value);
        }

        $date = $this->accountingDateFromSql($sql);
        if (!$this->isPlausibleAccountingDate($date)) {
            $this->recordTrace('fecha descartada', [
                'table' => $table,
                'sql' => $sql,
                'fecha' => $date,
            ]);

            return null;
        }

        $this->recordTrace('fecha contable OK', [
            'table' => $table,
            'sql' => $sql,
            'fecha' => $date,
        ]);

        return $date;
    }

    private function oracleColumnNames($table)
    {
        try {
            $rows = DB::connection('oracle')->select(
                "SELECT COLUMN_NAME FROM ALL_TAB_COLUMNS WHERE TABLE_NAME = '"
                . $table . "'"
            );
        } catch (\Exception $e) {
            $this->recordTrace('columnas error', [
                'table' => $table,
                'error' => $e->getMessage(),
            ]);

            return [];
        }

        $names = [];
        foreach ($rows as $row) {
            $name = is_array($row)
                ? ($row['column_name'] ?? $row['COLUMN_NAME'] ?? '')
                : ($row->column_name ?? $row->COLUMN_NAME ?? '');
            if ($name !== '') {
                $names[] = strtoupper((string) $name);
            }
        }

        return array_values(array_unique($names));
    }

    private function sqlLiteral($value)
    {
        if (is_int($value) || ctype_digit((string) $value)) {
            return (string) $value;
        }

        return "'" . str_replace("'", "''", (string) $value) . "'";
    }

    private function isPlausibleAccountingDate($date)
    {
        if ($date === null) {
            return false;
        }

        $parsed = Carbon::parse($date)->startOfDay();
        $min = Carbon::now()->subYears(2)->startOfDay();
        $max = Carbon::now()->addYear()->startOfDay();

        return $parsed->gte($min) && $parsed->lte($max);
    }

    private function accountingDateFromSql($sql)
    {
        try {
            $rows = DB::connection('oracle')->select($sql);
            if (!isset($rows[0])) {
                return null;
            }

            return $this->extractDateValue($rows[0]);
        } catch (\Exception $e) {
            $this->recordTrace('fecha contable SQL', [
                'sql' => $sql,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private function extractDateValue($row)
    {
        if ($row === null) {
            return null;
        }

        if (is_array($row)) {
            $raw = $row['fcontable'] ?? $row['FCONTABLE'] ?? null;
        } else {
            $raw = $row->fcontable ?? $row->FCONTABLE ?? null;
        }

        return $this->normalizeCoreDate($raw);
    }

    private function normalizeCoreDate($raw)
    {
        if ($raw === null) {
            return null;
        }

        $text = trim((string) $raw);
        if ($text === '') {
            return null;
        }

        try {
            $date = Carbon::parse($text)->toDateString();
        } catch (\Exception $e) {
            return null;
        }

        if ($date === '2999-12-31' || $date === '1900-01-01') {
            return null;
        }

        return $date;
    }

    private function formatDisplayDate($fecha)
    {
        return Carbon::parse($fecha)->format('d/m/Y');
    }

    private function failResult($message)
    {
        return [
            'ok' => false,
            'stopped' => true,
            'finished' => true,
            'status' => 'error',
            'message' => $message,
            'process' => null,
            'counts' => null,
            'subsystems' => [],
            'errors' => [],
        ];
    }

    private function processCounts($log)
    {
        if (!is_array($log)) {
            return null;
        }

        $counts = [
            'to_process' => $this->countValue($log['CUENTASAPROCESAR'] ?? null),
            'processed' => $this->countValue($log['CUENTASPROCESADAS'] ?? null),
            'ok' => $this->countValue(
                $log['CUENTASPROCESADASCORRECTAMENTE'] ?? null
            ),
            'errors' => $this->countValue(
                $log['CUENTASPROCESADASCONERROR'] ?? null
            ),
        ];

        foreach ($counts as $value) {
            if ($value !== null) {
                return $counts;
            }
        }

        return null;
    }

    private function countValue($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }

    private function recordTrace($action, $detail = '')
    {
        $description = is_string($detail)
            ? $detail
            : json_encode($detail);

        Utils::MakeLog(
            'CierreDiario',
            $action,
            $description,
            Auth::id()
        );
    }
}
