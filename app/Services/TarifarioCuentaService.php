<?php

namespace App\Services;

use App\Extentions\UCIRest;
use App\Models\TtarifarioCuenta;

class TarifarioCuentaService
{
    private $tableAlias = 'ttarifariocuenta1';
    private $subsystem = '04';
    private $tariffedTransaction = '2083';
    private $transactionVersion = '01';
    private $rubro = '4';
    private $channel = 'PC';
    private $companyPerson = '2';

    public function enableExternalCommission($accounts)
    {
        return $this->applyToEachAccount($accounts, function ($account) {
            return $this->expireAccountExemption($account);
        });
    }

    public function disableExternalCommission($accounts)
    {
        return $this->applyToEachAccount($accounts, function ($account) {
            return $this->tariffAccountExemption($account);
        });
    }

    private function applyToEachAccount($accounts, $operation)
    {
        $errors = [];

        foreach ($accounts as $account) {
            $result = $operation($account);
            if ($result['ok'] === false) {
                $errors[] = $account->ccuenta . ': ' . $result['message'];
            }
        }

        if ($errors !== []) {
            return [
                'ok' => false,
                'message' => implode(' | ', $errors),
            ];
        }

        return ['ok' => true];
    }

    private function expireAccountExemption($account)
    {
        return $this->expireFoundTariffs($account);
    }

    private function expireFoundTariffs($account, $tariffs = null)
    {
        $tariffs = $tariffs ?: $this->findActiveTariffs($account);

        if ($tariffs->isEmpty()) {
            return ['ok' => true];
        }

        foreach ($tariffs as $tariff) {
            $result = $this->sendExpireXml($account, $tariff);
            if ($result['ok'] === false) {
                return $result;
            }
        }

        return ['ok' => true];
    }

    private function tariffAccountExemption($account)
    {
        $expireResult = $this->expireFoundTariffs($account);
        if ($expireResult['ok'] === false) {
            return $expireResult;
        }

        return $this->sendTariffXml($account);
    }

    private function findActiveTariffs($account)
    {
        return TtarifarioCuenta::where('ccuenta', $account->ccuenta)
            ->where('ctransaccion', 2083)
            ->whereRaw('FHASTA = FNCFHASTA()')
            ->get();
    }

    private function sendTariffXml($account)
    {
        return $this->sendCoreXml(
            'tarifar_cuenta_0087',
            $this->buildTariffBody($account)
        );
    }

    private function sendExpireXml($account, $tariff)
    {
        return $this->sendCoreXml(
            'caducar_tarifario_cuenta_0087',
            $this->buildExpireBody($account, $tariff)
        );
    }

    private function sendCoreXml($templateName, $detBody)
    {
        $response = UCIRest::enviarConsultaCore(
            $templateName,
            'MAN',
            '00',
            '0087',
            ['{{det_body}}' => $detBody]
        );

        if ($response['ok'] === false) {
            return [
                'ok' => false,
                'message' => $response['message'] ?? 'Error en transaccion 00 0087',
            ];
        }

        return ['ok' => true];
    }

    private function buildTariffBody($account)
    {
        $currency = $account->cmoneda ?: 'USD';
        $status = $account->cestatuscuenta ?: '002';
        $subsystem = $account->csubsistema ?: $this->subsystem;
        $accountNumber = (string) $account->ccuenta;

        $fields = [
            $this->buildCam('CSUBSISTEMA_CUENTA', $subsystem, false),
            $this->buildCam('RUBRO', $this->rubro, false),
            $this->buildCam('CCANAL', $this->channel, false),
            $this->buildCam('CESTATUSCUENTA', $status, false),
            $this->buildCam('CMONEDA', $currency, false),
            $this->buildCam('PORCENTAJE', '', false),
            $this->buildCam('TASA', '', false),
            $this->buildCam('MONTOMINIMO', '0.00', false),
            $this->buildCam('MONTOMAXIMO', '999999999.00', false),
            $this->buildCam('COBROMINIMO', '0.00', false),
            $this->buildCam('COBROMAXIMO', '0.00', false),
            $this->buildCam('COMANDO', '', false),
            $this->buildCam('VALORADICIONAL', '', false),
            $this->buildCam('SECUENCIA', '', false),
            $this->buildCam('CSUBSISTEMA', $subsystem, false),
            $this->buildCam('CTRANSACCION', $this->tariffedTransaction, false),
            $this->buildCam('VERSIONTRANSACCION', $this->transactionVersion, false),
            $this->buildCam('CCUENTA', $accountNumber, false),
            $this->buildCam('CPERSONA_COMPANIA', $this->companyPerson, false),
        ];

        return $this->wrapTable($accountNumber, $fields);
    }

    private function buildExpireBody($account, $tariff)
    {
        $currency = $tariff->cmoneda ?: ($account->cmoneda ?: 'USD');
        $status = $tariff->cestatuscuenta ?: '002';
        $subsystemAccount = $tariff->csubsistema_cuenta
            ?: ($account->csubsistema ?: $this->subsystem);
        $subsystem = $tariff->csubsistema ?: $this->subsystem;
        $channel = $tariff->ccanal ?: $this->channel;
        $rubro = $tariff->rubro !== null && $tariff->rubro !== ''
            ? (string) $tariff->rubro
            : $this->rubro;
        $version = $tariff->versiontransaccion ?: $this->transactionVersion;
        $company = $tariff->cpersona_compania ?: $this->companyPerson;
        $transaction = $tariff->ctransaccion ?: $this->tariffedTransaction;
        $accountNumber = (string) $account->ccuenta;
        $sequence = $tariff->secuencia !== null ? (string) $tariff->secuencia : '1';
        $minAmount = $this->formatAmount($tariff->montominimo, '0.00');
        $maxAmount = $this->formatAmount($tariff->montomaximo, '999999999.00');
        $minCharge = $this->formatAmount($tariff->cobrominimo, '0.00');
        $maxCharge = $this->formatAmount($tariff->cobromaximo, '0.00');

        $fields = [
            $this->buildCamWithOld('CSUBSISTEMA_CUENTA', $subsystemAccount, true),
            $this->buildCamWithOld('RUBRO', $rubro, true),
            $this->buildCamWithOld('CCANAL', $channel, true),
            $this->buildCamWithOld('CESTATUSCUENTA', $status, true),
            $this->buildCamWithOld('CMONEDA', $currency, false),
            $this->buildCam('PORCENTAJE', '', false),
            $this->buildCam('TASA', '', false),
            $this->buildCamWithOld('MONTOMINIMO', $minAmount, false),
            $this->buildCamWithOld('MONTOMAXIMO', $maxAmount, false),
            $this->buildCamWithOld('COBROMINIMO', $minCharge, false),
            $this->buildCamWithOld('COBROMAXIMO', $maxCharge, false),
            $this->buildCam('COMANDO', '', false),
            $this->buildCam('VALORADICIONAL', '', false),
            $this->buildCamWithOld('SECUENCIA', $sequence, true),
            $this->buildCamWithOld('CSUBSISTEMA', $subsystem, true),
            $this->buildCamWithOld('CTRANSACCION', $transaction, true),
            $this->buildCamWithOld('VERSIONTRANSACCION', $version, true),
            $this->buildCamWithOld('CCUENTA', $accountNumber, true),
            $this->buildCamWithOld('CPERSONA_COMPANIA', $company, true),
            $this->buildVersionControlCam(),
        ];

        return $this->wrapTable($accountNumber, $fields);
    }

    private function wrapTable($accountNumber, array $fields)
    {
        $escapedAccount = htmlspecialchars(
            $accountNumber,
            ENT_XML1 | ENT_QUOTES,
            'UTF-8'
        );
        $alias = $this->tableAlias;

        return '
        <TBL alias="' . $alias . '" blq="0" mpg="0" name="TTARIFARIOCUENTA"
            npg="1" nrg="10" ract="0">
            <CRI alias="' . $alias . '" cond="LIKE" name="CSUBSISTEMA" val="'
            . $this->subsystem . '"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CTRANSACCION" val="'
            . $this->tariffedTransaction . '"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="VERSIONTRANSACCION" val="'
            . $this->transactionVersion . '"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CCUENTA" val="'
            . $escapedAccount . '"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CPERSONA_COMPANIA" val="'
            . $this->companyPerson . '"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CCUENTA" ord="1" tipo="ORDER"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CSUBSISTEMA" ord="1" tipo="ORDER"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CTRANSACCION" ord="1" tipo="ORDER"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="VERSIONTRANSACCION" ord="1" tipo="ORDER"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="RUBRO" ord="1" tipo="ORDER" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CCANAL" ord="1" tipo="ORDER" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CSUBSISTEMA_CUENTA" ord="1" tipo="ORDER" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CESTATUSCUENTA" ord="1" tipo="ORDER" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="SECUENCIA" ord="1" tipo="ORDER"/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CSUBSISTEMA_CUENTA" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="RUBRO" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CCANAL" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CESTATUSCUENTA" val=""/>
            <CRI alias="' . $alias . '" cond="LIKE" name="CMONEDA" val=""/>
            <REG numero="0">
                ' . implode("\n                ", $fields) . '
            </REG>
        </TBL>
        ' . $this->getMaintenanceCtl();
    }

    private function getMaintenanceCtl()
    {
        return '
        <CTL>
            <CAM name="__JOIN_QUIRK__" pk="0">
                <VAL>true</VAL>
            </CAM>
            <CAM name="_REAL_CHANNEL" pk="0">
                <VAL>W3</VAL>
            </CAM>
            <CAM alias="" name="_DATE_TIME" pk="0">
                <VAL>2999-12-31 00:00:00.0</VAL>
            </CAM>
            <CAM alias="" name="FIT_PROFILES" pk="0">
                <VAL>{{uci_profiles}}</VAL>
            </CAM>
            <CAM alias="" name="CUSUARIOREAL" pk="0"/>
            <CAM alias="" name="USR" pk="0">
                <VAL>{{uci_user}}</VAL>
            </CAM>
            <CAM alias="" name="DIASVIGENCIA" pk="0">
                <VAL>960</VAL>
            </CAM>
            <CAM alias="" name="CPERSONA_USUARIO" pk="0">
                <VAL>{{uci_persona}}</VAL>
            </CAM>
            <CAM alias="" name="_ClientName" pk="0">
                <VAL>{{uci_client_name}}</VAL>
            </CAM>
            <CAM alias="" name="WORKFLOW_PREPROCESO" pk="0">
                <VAL>0</VAL>
            </CAM>
            <CAM alias="" name="CODIGO_FLUJO_WORKFLOW_INSTANCIA" pk="0"/>
            <CAM alias="" name="KEEP_WORKFLOW_BPM" pk="0"/>
            <CAM alias="" name="__BPM_CALL_" pk="0"/>
        </CTL>';
    }

    private function buildCam($name, $value, $isPrimaryKey)
    {
        $pk = $isPrimaryKey ? '1' : '0';
        $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<CAM alias="' . $this->tableAlias . '" name="' . $name
            . '" pk="' . $pk . '"><VAL>' . $escaped . '</VAL></CAM>';
    }

    private function buildCamWithOld($name, $value, $isPrimaryKey)
    {
        $pk = $isPrimaryKey ? '1' : '0';
        $escaped = htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return '<CAM alias="' . $this->tableAlias . '" name="' . $name
            . '" pk="' . $pk . '"><VAL>' . $escaped . '</VAL><OLDVAL>'
            . $escaped . '</OLDVAL></CAM>';
    }

    private function buildVersionControlCam()
    {
        return '<CAM alias="' . $this->tableAlias
            . '" name="VERSIONCONTROL" pk="0"><VAL>-1</VAL>'
            . '<OLDVAL>0</OLDVAL></CAM>';
    }

    private function formatAmount($value, $fallback)
    {
        if ($value === null || $value === '') {
            return $fallback;
        }

        return (string) $value;
    }
}
