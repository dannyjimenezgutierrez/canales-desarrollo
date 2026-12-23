<?php

namespace App\Services\Audit;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Registro de eventos de auditoria en la tabla audit_events.
 *
 * Nunca lanza excepciones: si el insert falla, el evento se escribe
 * en el canal de respaldo y la peticion sigue normal.
 */
class AuditLogger
{
    const OUTCOME_SUCCESS = 'success';
    const OUTCOME_FAILURE = 'failure';
    const OUTCOME_DENIED = 'denied';

    /**
     * request_id para procesos sin peticion HTTP (cron, comandos).
     *
     * @var string|null
     */
    protected $processRequestId;

    /**
     * Nombres de grupos por users.id, para no consultarlos en cada evento.
     *
     * @var array
     */
    protected $groupsCache = [];

    /**
     * IP de la maquina, resuelta una sola vez. '' si no se pudo resolver.
     *
     * @var string|null
     */
    protected $hostIp;

    /**
     * Eventos insertados por este proceso.
     *
     * @var int
     */
    protected $eventCount = 0;

    /**
     * Primera entidad registrada por ModelAuditor en cada request_id.
     *
     * @var array
     */
    protected $entities = [];

    /**
     * Registros de modelos masivos por request_id: [request_id => ["tabla.operacion" => n]].
     *
     * @var array
     */
    protected $bulk = [];

    /**
     * Registra un evento.
     *
     * Claves aceptadas en $data: outcome, description, module, app_id, action_key,
     * entity_type, entity_id, cliente_id, cuenta, amount, currency, changes,
     * requested_by, approved_by, core_reference, http_status, duration_ms, metadata,
     * user, user_id, user_email, actor_type.
     *
     * @param string $eventType
     * @param array $data
     * @return void
     */
    public function log($eventType, array $data = [])
    {
        $row = null;

        try {
            if (!config('audit.enabled', true)) {
                return;
            }

            $row = $this->buildRow($eventType, $data);

            DB::connection(config('audit.connection'))
                ->table(config('audit.table'))
                ->insert($row);

            $this->eventCount++;
        } catch (\Throwable $e) {
            $this->fallback($eventType, $row, $e);
        }
    }

    /**
     * @return int
     */
    public function eventCount()
    {
        return $this->eventCount;
    }

    /**
     * Guarda la primera entidad (tabla, id, cliente, cuenta, monto...) que se
     * modifico en la peticion actual; las siguientes se ignoran.
     *
     * @param array $entity
     * @return void
     */
    public function noteEntity(array $entity)
    {
        try {
            $id = $this->requestId();

            if (!isset($this->entities[$id])) {
                $this->entities = [$id => array_filter($entity, function ($value) {
                    return $value !== null && $value !== '';
                })];
            }
        } catch (\Throwable $e) {
        }
    }

    /**
     * @return array
     */
    public function entityContext()
    {
        try {
            $id = $this->requestId();

            return isset($this->entities[$id]) ? $this->entities[$id] : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Cuenta un cambio de un modelo masivo (sin evento propio); el total va en
     * el resumen de la peticion o del comando.
     *
     * @param string $key "tabla.operacion"
     * @return void
     */
    public function countBulk($key)
    {
        try {
            $id = $this->requestId();

            if (!isset($this->bulk[$id])) {
                $this->bulk = [$id => []];
            }

            $this->bulk[$id][$key] = (isset($this->bulk[$id][$key]) ? $this->bulk[$id][$key] : 0) + 1;
        } catch (\Throwable $e) {
        }
    }

    /**
     * @return array ["tabla.operacion" => n] de la peticion o proceso actual
     */
    public function bulkCounts()
    {
        try {
            $id = $this->requestId();

            return isset($this->bulk[$id]) ? $this->bulk[$id] : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * request_id de la peticion actual, generado por AssignRequestId.
     *
     * @return string
     */
    public function requestId()
    {
        $request = $this->currentRequest();

        if ($request !== null) {
            $id = $request->attributes->get('request_id');

            if ($id === null) {
                $id = (string)Str::uuid();
                $request->attributes->set('request_id', $id);
            }

            return $id;
        }

        if ($this->processRequestId === null) {
            $this->processRequestId = (string)Str::uuid();
        }

        return $this->processRequestId;
    }

    /**
     * Campos que cambiaron entre dos estados de un registro, para la clave "changes".
     *
     * @param array $before
     * @param array $after
     * @param array $ignore
     * @return array
     */
    public static function diff(array $before, array $after, array $ignore = ['created_at', 'updated_at'])
    {
        $changes = [];

        foreach (array_unique(array_merge(array_keys($before), array_keys($after))) as $key) {
            if (in_array($key, $ignore, true)) {
                continue;
            }

            $old = array_key_exists($key, $before) ? $before[$key] : null;
            $new = array_key_exists($key, $after) ? $after[$key] : null;

            if ($old === null || $new === null) {
                $changed = ($old === null ? $new : $old) !== null && ($old === null ? $new : $old) !== '';
            } elseif (is_scalar($old) && is_scalar($new)) {
                $changed = (string)$old !== (string)$new;
            } else {
                $changed = $old != $new;
            }

            if ($changed) {
                $changes[$key] = ['before' => $old, 'after' => $new];
            }
        }

        return $changes;
    }

    /**
     * Cambio de una relacion que se reemplaza completa (grupos de un usuario,
     * aplicaciones de un grupo). Recibe [id => nombre] antes y despues y devuelve
     * listas "nombre (#id)"; added y removed vacios si no cambio nada.
     *
     * @param array $before
     * @param array $after
     * @return array ['before' => [], 'after' => [], 'added' => [], 'removed' => []]
     */
    public static function listDiff(array $before, array $after)
    {
        $format = function (array $items) {
            $list = [];
            foreach ($items as $id => $name) {
                $list[] = trim($name . ' (#' . $id . ')');
            }
            return $list;
        };

        return [
            'before'  => $format($before),
            'after'   => $format($after),
            'added'   => $format(array_diff_key($after, $before)),
            'removed' => $format(array_diff_key($before, $after)),
        ];
    }

    /**
     * c***@dominio.com
     *
     * @param string|null $email
     * @return string|null
     */
    public static function maskEmail($email)
    {
        if ($email === null || strpos($email, '@') === false) {
            return $email;
        }

        list($local, $domain) = explode('@', $email, 2);

        return mb_substr($local, 0, 1) . '***@' . $domain;
    }

    /**
     * ****1234
     *
     * @param string|null $value
     * @param int $visible
     * @return string|null
     */
    public static function maskTail($value, $visible = 4)
    {
        $value = trim((string)$value);

        if ($value === '') {
            return null;
        }

        if (mb_strlen($value) <= $visible) {
            return str_repeat('*', mb_strlen($value));
        }

        return '****' . mb_substr($value, -$visible);
    }

    /**
     * Quita de un texto los valores que la base copia en sus mensajes de error:
     * el SQL con parametros de Laravel ("(SQL: ...)"), los Bindings de Oracle y
     * hashes de clave. Ambos bloques van al final del mensaje, que puede venir recortado.
     *
     * @param mixed $text
     * @return mixed
     */
    public static function scrub($text)
    {
        if (!is_string($text) || $text === '') {
            return $text;
        }

        $text = preg_replace('/\s*\(SQL: .*/s', ' (SQL omitido)', $text);
        $text = preg_replace('/(Bindings\s*:).*/s', '$1 [omitidos]', $text);

        return preg_replace('/\$2[abxy]?\$\d{2}\$[.\/A-Za-z0-9]{1,53}/', '***', $text);
    }

    /**
     * @param string $eventType
     * @param array $data
     * @return array
     */
    protected function buildRow($eventType, array $data)
    {
        $request = $this->currentRequest();
        $user = array_key_exists('user', $data) ? $data['user'] : $this->currentUser();
        $metadata = isset($data['metadata']) ? $this->sanitize($data['metadata']) : null;
        $changes = isset($data['changes']) ? $this->sanitize($data['changes']) : null;
        $app = $request !== null ? $this->currentApp($request) : null;

        return [
            'occurred_at'    => Carbon::now()->format('Y-m-d H:i:s.u'),
            'request_id'     => $this->requestId(),
            'session_hash'   => $this->sessionHash($request),
            'actor_type'     => isset($data['actor_type']) ? $data['actor_type'] : $this->actorType($request, $user),
            'user_id'        => $this->value($data, 'user_id', $user ? $user->id : null),
            'user_email'     => $this->limit($this->value($data, 'user_email', $user ? $user->email : null), 255),
            'user_groups'    => $this->limit($user ? $this->groupsOf($user->id) : null, 255),
            'module'         => $this->limit($this->value($data, 'module', $app ? $app['module'] : null), 80),
            'app_id'         => $this->value($data, 'app_id', $app ? $app['app_id'] : null),
            'action_key'     => $this->limit($this->value($data, 'action_key'), 100),
            'event_type'     => $eventType,
            'outcome'        => isset($data['outcome']) ? $data['outcome'] : self::OUTCOME_SUCCESS,
            'description'    => $this->limit(self::scrub($this->value($data, 'description')), 255),
            'entity_type'    => $this->limit($this->value($data, 'entity_type'), 50),
            'entity_id'      => $this->limit($this->value($data, 'entity_id'), 50),
            'cliente_id'     => $this->limit($this->value($data, 'cliente_id'), 30),
            'cuenta'         => $this->limit($this->maskAccount($this->value($data, 'cuenta')), 40),
            'amount'         => $this->value($data, 'amount'),
            'currency'       => $this->limit($this->value($data, 'currency'), 3),
            'changes'        => $this->json($changes),
            'requested_by'   => $this->value($data, 'requested_by'),
            'approved_by'    => $this->value($data, 'approved_by'),
            'core_reference' => $this->limit($this->value($data, 'core_reference'), 80),
            'ip'             => $request !== null ? (string)$request->ip() : 'cli',
            'server_ip'      => $this->limit($this->serverIp($request), 45),
            'user_agent'     => $request !== null ? $this->limit($request->userAgent(), 512) : null,
            'http_method'    => $request !== null ? $request->getMethod() : null,
            'route'          => $request !== null ? $this->limit($this->routeName($request), 150) : $this->consoleCommand(),
            'http_status'    => $this->value($data, 'http_status'),
            'duration_ms'    => $this->value($data, 'duration_ms'),
            'metadata'       => $this->json($metadata),
        ];
    }

    /**
     * @return Request|null
     */
    protected function currentRequest()
    {
        if (app()->runningInConsole() || !app()->bound('request')) {
            return null;
        }

        return app('request');
    }

    protected function currentUser()
    {
        try {
            return Auth::user();
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function actorType($request, $user)
    {
        if ($request === null) {
            return 'sistema';
        }

        return $user ? 'operador' : 'anonimo';
    }

    /**
     * "Administracion, Tesoreria"
     *
     * @param int $userId
     * @return string|null
     */
    protected function groupsOf($userId)
    {
        if (!array_key_exists($userId, $this->groupsCache)) {
            try {
                $names = DB::table('users_groups as ug')
                    ->join('groups as g', 'g.id', '=', 'ug.group_id')
                    ->where('ug.user_id', $userId)
                    ->orderBy('g.nombre')
                    ->pluck('g.nombre')
                    ->all();

                $this->groupsCache[$userId] = empty($names) ? null : implode(', ', $names);
            } catch (\Throwable $e) {
                return null;
            }
        }

        return $this->groupsCache[$userId];
    }

    protected function currentApp(Request $request)
    {
        try {
            $route = $request->route();

            return $route ? app(ModuleResolver::class)->resolve($route->getName()) : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function maskAccount($value)
    {
        if ($value === null || strpos((string)$value, '*') !== false) {
            return $value;
        }

        return self::maskTail($value);
    }

    /**
     * SERVER_ADDR en peticiones HTTP; en consola, la IP del hostname de la maquina.
     *
     * @param Request|null $request
     * @return string|null
     */
    protected function serverIp($request)
    {
        if ($request !== null && $request->server('SERVER_ADDR')) {
            return $request->server('SERVER_ADDR');
        }

        if ($this->hostIp === null) {
            $host = gethostname();
            $ip = $host ? gethostbyname($host) : null;
            $this->hostIp = filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '';
        }

        return $this->hostIp === '' ? null : $this->hostIp;
    }

    protected function sessionHash($request)
    {
        if ($request === null || !$request->hasSession()) {
            return null;
        }

        $id = $request->session()->getId();

        return $id ? hash('sha256', $id) : null;
    }

    protected function routeName(Request $request)
    {
        $route = $request->route();

        if ($route === null) {
            return $request->path();
        }

        return $route->getName() ?: $route->uri();
    }

    protected function consoleCommand()
    {
        $argv = isset($_SERVER['argv']) ? $_SERVER['argv'] : [];

        return $this->limit(implode(' ', array_slice($argv, 1, 2)) ?: null, 150);
    }

    protected function json($value)
    {
        if (empty($value)) {
            return null;
        }

        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /**
     * Quita claves sensibles y recorta textos largos.
     *
     * @param mixed $value
     * @param int $depth
     * @return mixed
     */
    protected function sanitize($value, $depth = 0)
    {
        if ($depth > 5) {
            return '[...]';
        }

        if (is_array($value)) {
            $clean = [];
            foreach ($value as $key => $item) {
                $clean[$key] = $this->isSensitiveKey($key) ? '***' : $this->sanitize($item, $depth + 1);
            }
            return $clean;
        }

        if (is_string($value)) {
            return $this->limit(self::scrub($value), 1000);
        }

        if (is_object($value)) {
            return method_exists($value, '__toString') ? $this->limit((string)$value, 1000) : get_class($value);
        }

        return $value;
    }

    protected function isSensitiveKey($key)
    {
        if (!is_string($key)) {
            return false;
        }

        $key = strtolower($key);

        if (in_array($key, config('audit.sensitive_except', []), true)) {
            return false;
        }

        foreach (config('audit.sensitive_keys', []) as $needle) {
            if (strpos($key, $needle) !== false) {
                return true;
            }
        }

        return false;
    }

    protected function value(array $data, $key, $default = null)
    {
        return isset($data[$key]) ? $data[$key] : $default;
    }

    protected function limit($value, $length)
    {
        if ($value === null) {
            return null;
        }

        $value = (string)$value;

        return mb_strlen($value) > $length ? mb_substr($value, 0, $length) : $value;
    }

    protected function fallback($eventType, $row, \Throwable $e)
    {
        try {
            Log::channel(config('audit.fallback_channel'))->error('audit insert failed', [
                'event_type' => $eventType,
                'error'      => $e->getMessage(),
                'row'        => $row,
            ]);
        } catch (\Throwable $ignored) {
        }
    }
}
