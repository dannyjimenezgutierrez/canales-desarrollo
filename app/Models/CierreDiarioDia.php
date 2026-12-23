<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class CierreDiarioDia extends Model
{
    const STATUS_PROCESSING = 'procesando';
    const STATUS_CLOSED = 'cerrado';
    const STATUS_ERROR = 'error';

    protected $table = 'cierre_diario_dias';

    protected $fillable = [
        'fecha_cierre',
        'estatus',
        'paso_actual',
        'pasos_ok',
        'mensaje_error',
        'detalle_json',
        'user_id',
        'user_nombre',
        'started_at',
        'finished_at',
    ];

    protected $casts = [
        'fecha_cierre' => 'date',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function completedSteps()
    {
        $steps = json_decode($this->pasos_ok, true);

        return is_array($steps) ? $steps : [];
    }

    public function closeDateString()
    {
        $raw = $this->attributes['fecha_cierre'] ?? null;
        if ($raw instanceof \DateTimeInterface) {
            return $raw->format('Y-m-d');
        }

        return substr(trim((string) $raw), 0, 10);
    }

    public function closeDateLabel()
    {
        $date = $this->closeDateString();
        if (strlen($date) < 10) {
            return $date;
        }

        return substr($date, 8, 2)
            . '/' . substr($date, 5, 2)
            . '/' . substr($date, 0, 4);
    }

    public function collectedErrors()
    {
        $items = [];
        $detail = $this->detail();
        $steps = isset($detail['steps']) && is_array($detail['steps'])
            ? $detail['steps']
            : [];

        foreach ($steps as $code => $step) {
            if (!is_array($step)) {
                continue;
            }

            $rows = isset($step['errors']) && is_array($step['errors'])
                ? $step['errors']
                : [];
            $failed = isset($step['ok']) && $step['ok'] === false;
            if (!$failed && $rows === []) {
                continue;
            }

            $items[] = [
                'code' => (string) $code,
                'message' => $step['message'] ?? '',
                'counts' => $step['counts'] ?? $this->countsFromLog($step),
                'subsystems' => $step['subsystems'] ?? [],
                'errors' => $rows,
            ];
        }

        if ($items === [] && $this->mensaje_error) {
            $items[] = [
                'code' => (string) $this->paso_actual,
                'message' => $this->mensaje_error,
                'counts' => null,
                'subsystems' => [],
                'errors' => [],
            ];
        }

        return $items;
    }

    public function hasErrors()
    {
        return $this->collectedErrors() !== [];
    }

    public function detail()
    {
        $detail = json_decode($this->detalle_json, true);

        return is_array($detail) ? $detail : [];
    }

    private function countsFromLog(array $step)
    {
        $log = $step['process']['log'] ?? null;
        if (!is_array($log)) {
            return null;
        }

        $counts = [
            'to_process' => $this->intOrNull($log['CUENTASAPROCESAR'] ?? null),
            'processed' => $this->intOrNull($log['CUENTASPROCESADAS'] ?? null),
            'ok' => $this->intOrNull(
                $log['CUENTASPROCESADASCORRECTAMENTE'] ?? null
            ),
            'errors' => $this->intOrNull(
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

    private function intOrNull($value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        return (int) $value;
    }
}
