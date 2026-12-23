<?php

namespace App\Services;

use App\Extentions\UCIRest;
use App\Extentions\Utils;
use App\Mail\CambioTasaRegistrada;
use App\Models\TasaCambioDiaria;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class CambioTasaService
{
    const COMPANY_ID = 2;

    const EXCHANGE_TYPE = 'O';

    const CORE_MESSAGE_LIMIT = 500;

    const CORE_SUCCESS_MESSAGE = 'TRANSACCION REALIZADA CORRECTAMENTE';

    const CORE_SUCCESS_MESSAGE_ACCENTED = 'TRANSACCIÓN REALIZADA CORRECTAMENTE';

    public function listOfficialRates()
    {
        $rates = $this->fetchOfficialRates();
        $currencyNames = $this->fetchCurrencyNames();

        foreach ($rates as $index => $rate) {
            $rates[$index]['descripcion_moneda'] = $currencyNames[$rate['moneda']] ?? '';
            $rates[$index]['inicio_vigencia'] = $this->formatVigencia($rate['fdesde']);
            $rates[$index]['cotizacion_aplicar'] = $this->formatAppliedRate($rate['cotizacion_aplicar']);
        }

        return $rates;
    }

    public function registerDailyRates(array $requestedRates, $userId, array $image)
    {
        $currentRates = $this->fetchOfficialRates();
        $changedRates = $this->selectChangedRates($currentRates, $requestedRates);

        if (count($changedRates) === 0) {
            return $this->result(false, 'La cotización indicada es igual a la tasa vigente');
        }

        $coreResult = $this->acceptConfirmedCoreMessage($this->sendToCore($changedRates));
        $this->notifyWhenCoreConfirms($changedRates, $coreResult, [
            'user_id' => $userId,
            'image' => $image,
        ]);
        $message = $this->appendHistoryNotice(
            $coreResult['message'],
            $this->persistHistory($changedRates, $userId, $coreResult)
        );

        return $this->result($coreResult['ok'], $message, $coreResult['numero_mensaje']);
    }

    private function notifyWhenCoreConfirms(array $changedRates, array $coreResult, array $delivery)
    {
        if (!$this->coreConfirmedTransaction($coreResult)) {
            return;
        }

        $this->sendRegisteredRatesMail($changedRates, $coreResult, $delivery);
    }

    private function acceptConfirmedCoreMessage(array $coreResult)
    {
        if (!$this->coreMessageConfirms($coreResult['message'] ?? '')) {
            return $coreResult;
        }

        $coreResult['ok'] = true;

        return $coreResult;
    }

    private function coreConfirmedTransaction(array $coreResult)
    {
        return $coreResult['ok'] === true
            && $this->coreMessageConfirms($coreResult['message'] ?? '');
    }

    private function coreMessageConfirms($message)
    {
        $message = strtoupper((string) $message);

        return strpos($message, self::CORE_SUCCESS_MESSAGE) !== false
            || strpos($message, self::CORE_SUCCESS_MESSAGE_ACCENTED) !== false;
    }

    private function sendRegisteredRatesMail(array $changedRates, array $coreResult, array $delivery)
    {
        try {
            $recipients = $this->rateMailRecipients();
            if (!$this->rateMailIsConfigured($recipients)) {
                $this->logRateMailFailure(
                    'Faltan datos de conexión, remitente o destinatario',
                    $delivery['user_id']
                );
                return;
            }

            $this->sendWithRateMailer(
                $recipients,
                new CambioTasaRegistrada($changedRates, $coreResult, $delivery['image'])
            );
        } catch (\Exception $exception) {
            $this->logRateMailFailure($this->rateMailError($exception), $delivery['user_id']);
        }
    }

    private function sendWithRateMailer(array $recipients, CambioTasaRegistrada $mail)
    {
        $previousMailer = Mail::getSwiftMailer();
        $this->usePlainEmailValidator();
        Mail::setSwiftMailer($this->rateSwiftMailer());

        try {
            Mail::to($recipients)->send($mail);
        } finally {
            Mail::setSwiftMailer($previousMailer);
            $this->restoreEmailValidator();
        }
    }

    private function usePlainEmailValidator()
    {
        \Swift_DependencyContainer::getInstance()
            ->register('email.validator')
            ->asSharedInstanceOf(\App\Mail\PlainEmailValidator::class);
    }

    private function restoreEmailValidator()
    {
        \Swift_DependencyContainer::getInstance()
            ->register('email.validator')
            ->asSharedInstanceOf(\Egulias\EmailValidator\EmailValidator::class);
    }

    private function rateSwiftMailer()
    {
        $transport = new \Swift_SmtpTransport(
            config('cambio_tasa.mail_host'),
            (int) config('cambio_tasa.mail_port'),
            $this->rateMailEncryption()
        );
        $transport->setUsername(config('cambio_tasa.mail_username'));
        $transport->setPassword(config('cambio_tasa.mail_password'));

        return new \Swift_Mailer($transport);
    }

    private function rateMailEncryption()
    {
        $encryption = trim((string) config('cambio_tasa.mail_encryption'));
        if ($encryption === '') {
            return null;
        }

        return $encryption;
    }

    private function rateMailRecipients()
    {
        $recipients = explode(',', (string) config('cambio_tasa.mail_to'));

        return array_values(array_filter(array_map('trim', $recipients)));
    }

    private function rateMailIsConfigured(array $recipients)
    {
        return $this->configuredText('cambio_tasa.mail_host') !== ''
            && $this->configuredText('cambio_tasa.mail_username') !== ''
            && $this->configuredText('cambio_tasa.mail_password') !== ''
            && $this->configuredText('cambio_tasa.mail_from_address') !== ''
            && count($recipients) > 0;
    }

    private function configuredText($key)
    {
        return trim((string) config($key));
    }

    private function rateMailError(\Exception $exception)
    {
        return $exception->getMessage()
            . ' | file: ' . $exception->getFile()
            . ' | line: ' . $exception->getLine();
    }

    private function logRateMailFailure($message, $userId)
    {
        Utils::MakeLog('CambioTasa', 'Error al enviar correo de tasa', $message, $userId);
    }

    private function fetchOfficialRates()
    {
        $rows = DB::connection('oracle')
            ->table('TMONEDATIPOSCAMBIO')
            ->where('CTIPOCAMBIO', self::EXCHANGE_TYPE)
            ->where('CPERSONA_COMPANIA', self::COMPANY_ID)
            ->where(DB::raw('FHASTA'), DB::raw("'" . Utils::FNCFHASTA() . "'"))
            ->orderBy('CMONEDA')
            ->orderBy('SMONEDATIPOCAMBIO')
            ->get();

        $rates = [];
        foreach ($rows as $row) {
            $rates[] = $this->mapOfficialRate($row);
        }

        return $rates;
    }

    private function fetchCurrencyNames()
    {
        try {
            $rows = DB::connection('oracle')->select('
                SELECT TM.cmoneda, TM.descripcion
                FROM TMONEDAS TM
                WHERE FHASTA = FNCFHASTA()
            ');
        } catch (\Exception $exception) {
            return [];
        }

        $names = [];
        foreach ($rows as $row) {
            $data = array_change_key_case((array) $row, CASE_UPPER);
            $names[$this->textValue($data['CMONEDA'] ?? '')] = $this->textValue($data['DESCRIPCION'] ?? '');
        }

        return $names;
    }

    private function formatVigencia($value)
    {
        $text = $this->textValue($value);
        if ($text === '') {
            return '';
        }

        try {
            return Carbon::parse($text)->format('d-m-Y');
        } catch (\Exception $exception) {
            return $text;
        }
    }

    private function mapOfficialRate($row)
    {
        $data = array_change_key_case((array) $row, CASE_UPPER);

        return [
            'moneda' => $this->textValue($data['CMONEDA'] ?? ''),
            'fdesde' => $this->textValue($data['FDESDE'] ?? ''),
            'monto_minimo' => $this->textValue($data['MONTOMINIMO'] ?? ''),
            'monto_maximo' => $this->textValue($data['MONTOMAXIMO'] ?? ''),
            'cotizacion_compra' => $this->textValue($data['COTIZACIONCOMPRA'] ?? ''),
            'cotizacion_venta' => $this->textValue($data['COTIZACIONVENTA'] ?? ''),
            'cotizacion_aplicar' => $this->textValue($data['COTIZACIONAPLICAR'] ?? ''),
            'cpersona_compania' => $this->textValue($data['CPERSONA_COMPANIA'] ?? self::COMPANY_ID),
            'ctipo_cambio' => $this->textValue($data['CTIPOCAMBIO'] ?? self::EXCHANGE_TYPE),
            'smoneda_tipo_cambio' => $this->textValue($data['SMONEDATIPOCAMBIO'] ?? ''),
            'version_control' => $this->textValue($data['VERSIONCONTROL'] ?? ''),
        ];
    }

    private function selectChangedRates(array $currentRates, array $requestedRates)
    {
        $changedRates = [];
        foreach ($requestedRates as $requestedRate) {
            $currentRate = $this->findCurrentRate($currentRates, $requestedRate);
            if ($currentRate === null) {
                throw new \InvalidArgumentException(
                    'La moneda ' . $requestedRate['moneda'] . ' no tiene tasa oficial vigente'
                );
            }
            if ($this->ratesAreEqual($currentRate['cotizacion_aplicar'], $requestedRate['cotizacion_aplicar'])) {
                continue;
            }
            $changedRates[] = $this->buildChangedRate($currentRate, $requestedRate['cotizacion_aplicar']);
        }

        return $changedRates;
    }

    private function findCurrentRate(array $currentRates, array $requestedRate)
    {
        foreach ($currentRates as $currentRate) {
            if ($this->sameRateKey($currentRate, $requestedRate)) {
                return $currentRate;
            }
        }

        return null;
    }

    private function sameRateKey(array $currentRate, array $requestedRate)
    {
        return $currentRate['moneda'] === $requestedRate['moneda']
            && (string) $currentRate['cpersona_compania'] === (string) $requestedRate['cpersona_compania']
            && (string) $currentRate['smoneda_tipo_cambio'] === (string) $requestedRate['smoneda_tipo_cambio'];
    }

    private function buildChangedRate(array $currentRate, $newAppliedRate)
    {
        $currentRate['cotizacion_aplicar_anterior'] = $currentRate['cotizacion_aplicar'];
        $currentRate['cotizacion_aplicar'] = $this->formatAppliedRate($newAppliedRate);

        return $currentRate;
    }

    private function sendToCore(array $changedRates)
    {
        $response = UCIRest::enviarConsultaCore(
            'cambio_tasa_1012',
            'MAN',
            '12',
            '1012',
            ['{{det_body}}' => $this->buildMaintenanceBody($changedRates)]
        );

        if ($response['ok'] === false) {
            return [
                'ok' => false,
                'message' => $this->coreErrorMessage($response['message'] ?? ''),
                'numero_mensaje' => null,
            ];
        }

        return [
            'ok' => true,
            'message' => $this->readCoreMessage($response['data']),
            'numero_mensaje' => $this->readMessageNumber($response['data']),
        ];
    }

    private function buildMaintenanceBody(array $changedRates)
    {
        $rows = '';
        foreach ($changedRates as $index => $rate) {
            $rows .= $this->buildRateRow($rate, $index);
        }

        return '<TBL alias="tmonedastiposcambio" blq="0" mpg="0" name="TMONEDATIPOSCAMBIO" npg="1" nrg="10" ract="0">'
            . $this->buildCriteria()
            . $rows
            . '</TBL>'
            . $this->buildControl();
    }

    private function buildCriteria()
    {
        return '<CRI alias="tmonedastiposcambio" cond="=" name="CTIPOCAMBIO" val="O"/>'
            . '<CRI alias="tmonedastiposcambio" cond="LIKE" name="CMONEDA" ord="1" tipo="ORDER" val=""/>'
            . '<CRI alias="tmonedastiposcambio" cond="LIKE" name="CTIPOCAMBIO" ord="1" tipo="ORDER"/>'
            . '<CRI alias="tmonedastiposcambio" cond="LIKE" name="SMONEDATIPOCAMBIO" ord="1" tipo="ORDER"/>'
            . '<CRI alias="tmonedastiposcambio" cond="LIKE" name="CMONEDA" val=""/>';
    }

    private function buildRateRow(array $rate, $index)
    {
        $alias = 'tmonedastiposcambio';
        $fields = $this->buildField($alias, 'FDESDE', false, $rate['fdesde'], $rate['fdesde']);
        $fields .= $this->buildField($alias, 'CMONEDA', true, $rate['moneda'], $rate['moneda']);
        $fields .= $this->buildField($alias, 'MONTOMINIMO', false, $rate['monto_minimo'], $rate['monto_minimo']);
        $fields .= $this->buildField($alias, 'MONTOMAXIMO', false, $rate['monto_maximo'], $rate['monto_maximo']);
        $fields .= $this->buildField($alias, 'COTIZACIONCOMPRA', false, $rate['cotizacion_compra'], $rate['cotizacion_compra']);
        $fields .= $this->buildField($alias, 'COTIZACIONVENTA', false, $rate['cotizacion_venta'], $rate['cotizacion_venta']);
        $fields .= $this->buildField(
            $alias,
            'COTIZACIONAPLICAR',
            false,
            $rate['cotizacion_aplicar'],
            $rate['cotizacion_aplicar_anterior']
        );
        $fields .= $this->buildField($alias, 'CPERSONA_COMPANIA', true, $rate['cpersona_compania'], $rate['cpersona_compania']);
        $fields .= $this->buildField($alias, 'CTIPOCAMBIO', true, $rate['ctipo_cambio'], $rate['ctipo_cambio']);
        $fields .= $this->buildField($alias, 'SMONEDATIPOCAMBIO', true, $rate['smoneda_tipo_cambio'], $rate['smoneda_tipo_cambio']);
        $fields .= $this->buildField($alias, 'VERSIONCONTROL', false, $rate['version_control'], $rate['version_control']);

        return '<REG numero="' . (int) $index . '">' . $fields . '</REG>';
    }

    private function buildField($alias, $name, $isPrimaryKey, $value, $oldValue)
    {
        $primaryKey = $isPrimaryKey ? '1' : '0';

        return '<CAM alias="' . $alias . '" name="' . $name . '" pk="' . $primaryKey . '">'
            . '<VAL>' . $this->escapeXml($value) . '</VAL>'
            . '<OLDVAL>' . $this->escapeXml($oldValue) . '</OLDVAL>'
            . '</CAM>';
    }

    private function buildControl()
    {
        return '<CTL>'
            . '<CAM name="_REAL_CHANNEL" pk="0"><VAL>W3</VAL></CAM>'
            . '<CAM alias="" name="_DATE_TIME" pk="0"><VAL>2999-12-31 00:00:00.0</VAL></CAM>'
            . '<CAM alias="" name="FIT_PROFILES" pk="0"><VAL>1</VAL></CAM>'
            . '<CAM alias="" name="WORKFLOW_PREPROCESO" pk="0"><VAL>0</VAL></CAM>'
            . '</CTL>';
    }

    private function persistHistory(array $changedRates, $userId, array $coreResult)
    {
        try {
            foreach ($changedRates as $rate) {
                TasaCambioDiaria::create($this->historyRow($rate, $userId, $coreResult));
            }

            return null;
        } catch (\Exception $exception) {
            return $exception->getMessage();
        }
    }

    private function historyRow(array $rate, $userId, array $coreResult)
    {
        return [
            'fecha_registro' => Carbon::now()->toDateString(),
            'moneda' => $rate['moneda'],
            'cotizacion_compra' => $rate['cotizacion_compra'],
            'cotizacion_venta' => $rate['cotizacion_venta'],
            'cotizacion_aplicar_anterior' => $rate['cotizacion_aplicar_anterior'],
            'cotizacion_aplicar' => $rate['cotizacion_aplicar'],
            'monto_minimo' => $this->nullableNumber($rate['monto_minimo']),
            'monto_maximo' => $this->nullableNumber($rate['monto_maximo']),
            'cpersona_compania' => $rate['cpersona_compania'],
            'ctipo_cambio' => $rate['ctipo_cambio'],
            'smoneda_tipo_cambio' => $rate['smoneda_tipo_cambio'],
            'version_control' => $this->nullableNumber($rate['version_control']),
            'usuario_id' => $userId,
            'estado' => $coreResult['ok'] ? 'OK' : 'ERROR',
            'mensaje_core' => $this->limitText($coreResult['message'], self::CORE_MESSAGE_LIMIT),
            'numero_mensaje' => $this->limitText($coreResult['numero_mensaje'], 80),
        ];
    }

    private function readCoreMessage($response)
    {
        $message = trim((string) ($response->GRS->MSGU ?? ''));
        if ($message === '') {
            return 'Tasa diaria registrada correctamente';
        }

        return $message;
    }

    private function readMessageNumber($response)
    {
        $messageNumber = trim((string) ($response->GRQ->MSG ?? ''));
        if ($messageNumber === '') {
            return null;
        }

        return $messageNumber;
    }

    private function coreErrorMessage($message)
    {
        $message = trim((string) $message);
        if ($message === '') {
            return 'El core rechazó el cambio de tasa y no devolvió un mensaje';
        }

        return $message;
    }

    private function appendHistoryNotice($message, $historyError)
    {
        if ($historyError === null) {
            return $message;
        }

        return $message . ' No se guardó el historial: ' . $historyError;
    }

    private function ratesAreEqual($currentRate, $requestedRate)
    {
        return $this->formatAppliedRate($currentRate) === $this->formatAppliedRate($requestedRate);
    }

    private function formatAppliedRate($value)
    {
        return number_format((float) $value, 6, '.', '');
    }

    private function textValue($value)
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return trim((string) $value);
    }

    private function escapeXml($value)
    {
        return htmlspecialchars($this->textValue($value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function nullableNumber($value)
    {
        $text = $this->textValue($value);
        if ($text === '') {
            return null;
        }

        return $text;
    }

    private function limitText($value, $length)
    {
        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        return mb_substr($text, 0, $length);
    }

    private function result($ok, $message, $messageNumber = null)
    {
        return [
            'ok' => $ok,
            'message' => $message,
            'numero_mensaje' => $messageNumber,
        ];
    }
}
