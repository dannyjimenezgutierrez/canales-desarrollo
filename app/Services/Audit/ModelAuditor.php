<?php

namespace App\Services\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Observer de los modelos de config('audit.models').
 *
 * Solo ve lo que pasa por Eloquent (save, create, delete). Los DELETE o UPDATE
 * con SQL directo o con el query builder no disparan estos eventos.
 */
class ModelAuditor
{
    protected $audit;

    public function __construct(AuditLogger $audit)
    {
        $this->audit = $audit;
    }

    public static function register()
    {
        foreach (array_keys(config('audit.models', [])) as $class) {
            if (class_exists($class)) {
                $class::observe(static::class);
            }
        }
    }

    /**
     * Claves de texto de modelos sin $incrementing = false, guardadas antes del
     * insert: Eloquent las reemplaza por lastInsertId (0) antes de "created".
     *
     * @var array [spl_object_hash => clave]
     */
    protected static $pendingKeys = [];

    public function creating(Model $model)
    {
        try {
            if ($model->getIncrementing() && $model->getKeyType() === 'string' && $model->getKey() !== null) {
                static::$pendingKeys[spl_object_hash($model)] = $model->getKey();
            }
        } catch (\Throwable $e) {
        }
    }

    public function created(Model $model)
    {
        $attributes = $model->getAttributes();
        $key = null;
        $hash = spl_object_hash($model);

        if (isset(static::$pendingKeys[$hash])) {
            $key = static::$pendingKeys[$hash];
            $attributes[$model->getKeyName()] = $key;
            unset(static::$pendingKeys[$hash]);
        }

        $this->record($model, 'created', [], $attributes, $key);
    }

    public function updated(Model $model)
    {
        $after = $model->getChanges();

        $this->record($model, 'updated', array_intersect_key($model->getOriginal(), $after), $after);
    }

    public function deleted(Model $model)
    {
        $this->record($model, 'deleted', $model->getOriginal(), []);
    }

    /**
     * @param mixed $key clave del registro cuando $model->getKey() no es la real
     */
    protected function record(Model $model, $operation, array $before, array $after, $key = null)
    {
        try {
            $models = config('audit.models', []);
            $class = get_class($model);

            if (!isset($models[$class]) || $this->skipRoute()) {
                return;
            }

            $config = $models[$class];
            $ignore = array_merge(config('audit.models_ignore', []), Arr::get($config, 'ignore', []));
            $changes = AuditLogger::diff($this->flatten($before), $this->flatten($after), $ignore);

            if (empty($changes)) {
                return;
            }

            if ($this->isBulk($config)) {
                $this->audit->countBulk($model->getTable() . '.' . $operation);
                return;
            }

            $key = $key !== null ? $key : $model->getKey();
            $attributes = ($key !== null ? [$model->getKeyName() => $key] : []) + $model->getAttributes() + $model->getOriginal();
            $status = $this->statusChange($config, $operation, $changes);
            $event = $config['event'] . '.' . ($status !== null ? 'status_changed' : $operation);

            $entity = [
                'entity_type'    => $model->getTable(),
                'entity_id'      => $key,
                'cliente_id'     => $this->attribute($attributes, Arr::get($config, 'cliente')),
                'cuenta'         => $this->attribute($attributes, Arr::get($config, 'cuenta')),
                'amount'         => $this->amount($attributes, Arr::get($config, 'amount')),
                'currency'       => $this->attribute($attributes, Arr::get($config, 'currency')),
                'core_reference' => $this->attribute($attributes, Arr::get($config, 'core')),
                'requested_by'   => $this->userId($attributes, Arr::get($config, 'requested_by')),
                'approved_by'    => $this->approvedBy($config, $attributes, $status),
            ];

            $this->audit->log($event, $entity + [
                'description' => $this->describe($operation, $config, $key, $attributes, $changes, $status),
                'changes'     => $this->protect($config, $changes),
                'metadata'    => $status !== null ? $status : null,
            ]);

            $this->audit->noteEntity($entity);
        } catch (\Throwable $e) {
        }
    }

    protected function skipRoute()
    {
        return in_array($this->routeName(), config('audit.models_skip_routes', []), true);
    }

    /**
     * Modelos que se escriben por cientos en una sola peticion: solo se cuentan.
     */
    protected function isBulk(array $config)
    {
        return !empty($config['bulk']) || in_array($this->routeName(), Arr::get($config, 'bulk_routes', []), true);
    }

    protected function routeName()
    {
        if (app()->runningInConsole() || !app()->bound('request')) {
            return null;
        }

        $route = app('request')->route();

        return $route !== null ? $route->getName() : null;
    }

    /**
     * Los valores JSON se abren en claves "campo.subcampo" para que el diff
     * muestre solo lo que cambio adentro.
     *
     * @param array $values
     * @return array
     */
    protected function flatten(array $values)
    {
        $flat = [];

        foreach ($values as $key => $value) {
            $decoded = is_string($value) && preg_match('/^\s*[\[{]/', $value) ? json_decode($value, true) : null;

            if (is_array($decoded) && $decoded !== []) {
                foreach (Arr::dot($decoded, $key . '.') as $innerKey => $innerValue) {
                    $flat[$innerKey] = $this->normalize($innerValue);
                }
            } else {
                $flat[$key] = $this->normalize($value);
            }
        }

        return $flat;
    }

    /**
     * true/false contra el 1/0 que devuelve la base no debe contar como cambio.
     */
    protected function normalize($value)
    {
        if (is_bool($value)) {
            return (int)$value;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return $value;
    }

    /**
     * Estatus anterior y nuevo (con su nombre si el modelo tiene catalogo)
     * cuando una modificacion cambia el atributo "status" del modelo.
     *
     * @return array|null
     */
    protected function statusChange(array $config, $operation, array $changes)
    {
        $field = Arr::get($config, 'status');

        if ($operation !== 'updated' || $field === null || !isset($changes[$field])) {
            return null;
        }

        $catalog = Arr::get($config, 'statuses');
        $catalog = is_string($catalog) ? config('audit.statuses.' . $catalog, []) : (array)$catalog;
        $label = function ($code) use ($catalog) {
            return $code !== null && isset($catalog[(string)$code]) ? $catalog[(string)$code] : null;
        };

        return array_filter([
            'estatus_anterior'        => $changes[$field]['before'],
            'estatus_anterior_nombre' => $label($changes[$field]['before']),
            'estatus_nuevo'           => $changes[$field]['after'],
            'estatus_nuevo_nombre'    => $label($changes[$field]['after']),
        ], function ($value) {
            return $value !== null && $value !== '';
        });
    }

    /**
     * Cuentas, tarjetas e identificaciones solo con los ultimos 4 digitos (incluido
     * el atributo "cuenta" del modelo); "hide" no deja ver el valor. Las claves de
     * config('audit.sensitive_keys') ya las oculta AuditLogger.
     */
    protected function protect(array $config, array $changes)
    {
        $mask = array_merge(config('audit.models_mask', []), Arr::get($config, 'mask', []), array_filter([Arr::get($config, 'cuenta')]));
        $hide = Arr::get($config, 'hide', []);

        foreach ($changes as $key => $change) {
            $field = strtok($key, '.');

            if (in_array($field, $hide, true)) {
                $changes[$key] = ['before' => $change['before'] === null ? null : '***', 'after' => $change['after'] === null ? null : '***'];
            } elseif (in_array($field, $mask, true)) {
                $changes[$key] = ['before' => AuditLogger::maskTail($change['before']), 'after' => AuditLogger::maskTail($change['after'])];
            }
        }

        return $changes;
    }

    /**
     * Quien autorizo: el atributo "approved_by" del modelo o, si el estatus nuevo
     * es de aprobacion, el operador que hizo el cambio.
     */
    protected function approvedBy(array $config, array $attributes, $status)
    {
        $fromModel = $this->userId($attributes, Arr::get($config, 'approved_by'));

        if ($fromModel !== null) {
            return $fromModel;
        }

        if ($status === null || !isset($status['estatus_nuevo'])
            || !in_array((string)$status['estatus_nuevo'], array_map('strval', Arr::get($config, 'approve', [])), true)) {
            return null;
        }

        try {
            $user = Auth::user();
        } catch (\Throwable $e) {
            return null;
        }

        return $user ? $user->id : null;
    }

    protected function describe($operation, array $config, $key, array $attributes, array $changes, $status)
    {
        $verbs = ['created' => 'Creó', 'updated' => 'Modificó', 'deleted' => 'Eliminó'];
        $text = ($status !== null ? 'Cambió estatus de' : $verbs[$operation]) . ' ' . $config['label'] . ' #' . $key;
        $name = $this->attribute($attributes, Arr::get($config, 'name'));

        if ($name !== null) {
            $text .= ' (' . Str::limit($name, 60) . ')';
        }

        if ($status !== null) {
            $from = Arr::get($status, 'estatus_anterior_nombre', Arr::get($status, 'estatus_anterior', '-'));
            $to = Arr::get($status, 'estatus_nuevo_nombre', Arr::get($status, 'estatus_nuevo', '-'));

            return $text . ': ' . $from . ' → ' . $to;
        }

        if ($operation === 'updated') {
            $fields = array_unique(array_map(function ($key) {
                return strtok($key, '.');
            }, array_keys($changes)));

            $text .= ': ' . implode(', ', $fields);
        }

        return $text;
    }

    protected function attribute(array $attributes, $key)
    {
        if ($key === null || !isset($attributes[$key]) || is_array($attributes[$key])) {
            return null;
        }

        $value = trim((string)$attributes[$key]);

        return $value === '' ? null : $value;
    }

    /**
     * Montos guardados como texto con miles separados por coma ("1,250.00") a
     * numero; null si no es un monto reconocible.
     */
    protected function amount(array $attributes, $key)
    {
        $value = $this->attribute($attributes, $key);

        if ($value === null || is_numeric($value)) {
            return $value;
        }

        return preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $value) ? str_replace(',', '', $value) : null;
    }

    protected function userId(array $attributes, $key)
    {
        $value = $this->attribute($attributes, $key);

        return $value !== null && ctype_digit($value) ? (int)$value : null;
    }
}
