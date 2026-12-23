<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class GraphFileService
{
    const SMALL_FILE_THRESHOLD = 4194304;

    const CHUNK_SIZE = 3276800;

    const GRAPH_BASE = 'https://graph.microsoft.com/v1.0';
    const LOGIN_BASE = 'https://login.microsoftonline.com';

    private $driveId;

    private $rootFolder;

    private $strictBasePath;

    public function __construct()
    {
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('La extensión ext-curl es requerida por GraphFileService.');
        }

        $this->rootFolder     = trim((string) config('services.microsoft.root_folder'), '/');
        $this->strictBasePath = filter_var(config('services.microsoft.strict_base_path', false), FILTER_VALIDATE_BOOLEAN);
        $this->driveId        = $this->resolveDriveId();
    }

    public function getDriveId()
    {
        return $this->driveId;
    }

    public function getAccessToken()
    {
        return Cache::remember('ms_graph_access_token', 3500, function () {
            $tenant       = config('services.microsoft.tenant_id');
            $clientId     = config('services.microsoft.client_id');
            $clientSecret = config('services.microsoft.client_secret');

            if (empty($tenant) || empty($clientId) || empty($clientSecret)) {
                throw new \RuntimeException('Microsoft Graph: faltan credenciales (MS_TENANT_ID / MS_CLIENT_ID / MS_CLIENT_SECRET).');
            }

            $body = http_build_query([
                'client_id'     => $clientId,
                'client_secret' => $clientSecret,
                'scope'         => 'https://graph.microsoft.com/.default',
                'grant_type'    => 'client_credentials',
            ]);

            $resp = $this->request(
                'POST',
                self::LOGIN_BASE . "/{$tenant}/oauth2/v2.0/token",
                ['Content-Type: application/x-www-form-urlencoded'],
                $body,
                false
            );

            $json = json_decode($resp, true);
            if (empty($json['access_token'])) {
                throw new \RuntimeException('Microsoft Graph: respuesta inválida al solicitar token.');
            }
            return $json['access_token'];
        });
    }

    public function uploadTransactionFile($module, $clientFolder, $transactionId, UploadedFile $file, $prefix = '', $categoryFolder = '', $groupingFolder = '')
    {
        $name = $this->buildSafeFileName($prefix . $file->getClientOriginalName());
        $path = $this->buildPath($module, $clientFolder, $transactionId, $categoryFolder, $name, $groupingFolder);
        $size = (int) $file->getSize();

        if ($this->strictBasePath) {
            $this->assertBasePathExists($module);
            $this->ensureYearMonthPath($module);
            if ($groupingFolder !== '') {
                $monthPath = $this->buildMonthBasePath($module);
                $this->ensureFolderExists($monthPath, $this->sanitizePathSegment($groupingFolder));
            }
        }

        if ($size < self::SMALL_FILE_THRESHOLD) {
            $item = $this->putSmallFile($path, file_get_contents($file->getRealPath()), $file->getMimeType());
        } else {
            $item = $this->putLargeFile($path, $file);
        }

        return [
            'name'     => $name,
            'graph_id' => isset($item['id']) ? $item['id'] : null,
            'web_url'  => isset($item['webUrl']) ? $item['webUrl'] : null,
            'path'     => $path,
            'size'     => $size,
        ];
    }

    public function uploadTransactionFileToExistingFolder($transactionFolderPath, UploadedFile $file, $prefix = '', $categoryFolder = '')
    {
        $name = $this->buildSafeFileName($prefix . $file->getClientOriginalName());
        $path = $this->buildPathFromExistingFolder($transactionFolderPath, $categoryFolder, $name);
        $size = (int) $file->getSize();

        if ($size < self::SMALL_FILE_THRESHOLD) {
            $item = $this->putSmallFile($path, file_get_contents($file->getRealPath()), $file->getMimeType());
        } else {
            $item = $this->putLargeFile($path, $file);
        }

        return [
            'name'     => $name,
            'graph_id' => isset($item['id']) ? $item['id'] : null,
            'web_url'  => isset($item['webUrl']) ? $item['webUrl'] : null,
            'path'     => $path,
            'size'     => $size,
        ];
    }

    public function download($graphItemId)
    {
        if (empty($graphItemId)) {
            throw new \InvalidArgumentException('graph_item_id requerido para descargar.');
        }

        return $this->graphRequest(
            'GET',
            "/drives/{$this->driveId}/items/{$graphItemId}/content"
        );
    }

    public function exists($graphItemId)
    {
        if (empty($graphItemId)) {
            return false;
        }

        try {
            $this->graphRequest('GET', "/drives/{$this->driveId}/items/{$graphItemId}");
            return true;
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'HTTP 404') !== false) {
                return false;
            }

            Log::warning('GraphFileService::exists falló: ' . $e->getMessage());
            return true;
        }
    }

    public function delete($graphItemId)
    {
        if (empty($graphItemId)) {
            return;
        }
        try {
            $this->graphRequest('DELETE', "/drives/{$this->driveId}/items/{$graphItemId}");
        } catch (\Exception $e) {
            Log::warning('GraphFileService::delete falló: ' . $e->getMessage());
        }
    }

    public function getItemByPath($path)
    {
        $path = trim(str_replace('\\', '/', (string) $path), '/');
        if ($path === '') {
            return null;
        }

        try {
            $resp = $this->graphRequest(
                'GET',
                "/drives/{$this->driveId}/root:/" . $this->encodePath($path)
            );
            $json = json_decode($resp, true);

            return is_array($json) ? $json : null;
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'HTTP 404') !== false) {
                return null;
            }

            throw $e;
        }
    }

    public function moveItemToParent($itemId, $parentPath)
    {
        $parentPath = trim(str_replace('\\', '/', (string) $parentPath), '/');
        $parentItem = $this->getItemByPath($parentPath);

        if ($parentItem === null || empty($parentItem['id'])) {
            throw new \RuntimeException("No existe la carpeta destino en SharePoint: {$parentPath}");
        }

        $resp = $this->graphRequest(
            'PATCH',
            "/drives/{$this->driveId}/items/{$itemId}",
            ['Content-Type: application/json'],
            json_encode([
                'parentReference' => [
                    'id' => $parentItem['id'],
                ],
            ])
        );

        $json = json_decode($resp, true);

        return is_array($json) ? $json : [];
    }

    public function findTransactionFolderPathByPrefix($module, $transactionPrefix)
    {
        $transactionPrefix = trim((string) $transactionPrefix);
        if ($transactionPrefix === '') {
            return '';
        }

        try {
            $searchQuery = rawurlencode("'" . $transactionPrefix . "'");
            $resp = $this->graphRequest(
                'GET',
                "/drives/{$this->driveId}/root/search(q={$searchQuery})"
            );
            $json = json_decode($resp, true);
            $items = isset($json['value']) && is_array($json['value']) ? $json['value'] : [];
            $operationFolder = $this->resolveOperationFolder($module);

            foreach ($items as $item) {
                if (!isset($item['folder'])) {
                    continue;
                }

                $name = trim((string) ($item['name'] ?? ''));
                if ($name === '' || strpos($name, $transactionPrefix) !== 0) {
                    continue;
                }

                $parentPath = $this->extractRelativeGraphPath($item['parentReference']['path'] ?? '');
                if ($parentPath === '') {
                    continue;
                }

                if (strpos('/' . strtoupper($parentPath) . '/', '/' . $operationFolder . '/') === false) {
                    continue;
                }

                return trim($parentPath . '/' . $name, '/');
            }
        } catch (\Exception $e) {
            Log::warning('GraphFileService::findTransactionFolderPathByPrefix falló: ' . $e->getMessage());
        }

        return '';
    }

    public function sanitizePathSegment($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/[\\\\\\/:*?"<>|#%]+/', '_', $name);
        $name = preg_replace('/\s+/', '_', $name);
        $name = preg_replace('/_+/', '_', $name);

        return trim($name, "._ \t\n\r\0\x0B");
    }

    private function extractRelativeGraphPath($graphPath)
    {
        $graphPath = (string) $graphPath;
        $marker = 'root:/';
        $position = strpos($graphPath, $marker);

        if ($position === false) {
            return '';
        }

        $relativePath = substr($graphPath, $position + strlen($marker));

        return trim($relativePath, '/');
    }

    private function resolveDriveId()
    {
        $configured = config('services.microsoft.drive_id');
        if (!empty($configured)) {
            return $configured;
        }

        return Cache::remember('ms_graph_drive_id', 3600, function () {
            $hostname = config('services.microsoft.site_hostname');
            $sitePath = config('services.microsoft.site_path');
            if (empty($hostname) || empty($sitePath)) {
                throw new \RuntimeException('Microsoft Graph: configurar MS_SHAREPOINT_DRIVE_ID o (MS_SHAREPOINT_HOSTNAME y MS_SHAREPOINT_SITE_PATH).');
            }
            $sitePath = '/' . ltrim($sitePath, '/');

            $siteJson = json_decode($this->graphRequest('GET', "/sites/{$hostname}:{$sitePath}"), true);
            if (empty($siteJson['id'])) {
                throw new \RuntimeException('Microsoft Graph: no se pudo obtener el site id.');
            }
            $siteId = $siteJson['id'];

            $drivesJson = json_decode($this->graphRequest('GET', "/sites/{$siteId}/drives"), true);
            $drives = isset($drivesJson['value']) ? $drivesJson['value'] : [];
            if (empty($drives)) {
                throw new \RuntimeException('Microsoft Graph: el sitio no tiene drives asociados.');
            }
            return $drives[0]['id'];
        });
    }

    private function putSmallFile($path, $contents, $mime = null)
    {
        $headers = ['Authorization: Bearer ' . $this->getAccessToken()];
        if (!empty($mime)) {
            $headers[] = 'Content-Type: ' . $mime;
        } else {
            $headers[] = 'Content-Type: application/octet-stream';
        }

        $url  = self::GRAPH_BASE . "/drives/{$this->driveId}/root:/" . $this->encodePath($path) . ':/content';
        $resp = $this->request('PUT', $url, $headers, $contents, false);
        $json = json_decode($resp, true);
        return is_array($json) ? $json : [];
    }

    private function putLargeFile($path, UploadedFile $file)
    {
        $sessionResp = $this->graphRequest(
            'POST',
            "/drives/{$this->driveId}/root:/" . $this->encodePath($path) . ':/createUploadSession',
            ['Content-Type: application/json'],
            json_encode([
                'item' => [
                    '@microsoft.graph.conflictBehavior' => 'replace',
                    'name' => basename($path),
                ],
            ])
        );
        $session = json_decode($sessionResp, true);
        if (empty($session['uploadUrl'])) {
            throw new \RuntimeException('Microsoft Graph: no se pudo crear la upload session.');
        }
        $uploadUrl = $session['uploadUrl'];

        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw new \RuntimeException('No se pudo abrir el archivo para upload session.');
        }

        $totalSize = (int) $file->getSize();
        $start     = 0;
        $lastBody  = [];

        try {
            while (!feof($stream)) {
                $chunk    = fread($stream, self::CHUNK_SIZE);
                $chunkLen = strlen($chunk);
                if ($chunkLen === 0) {
                    break;
                }
                $end  = $start + $chunkLen - 1;
                $resp = $this->request(
                    'PUT',
                    $uploadUrl,
                    [
                        'Content-Length: ' . $chunkLen,
                        'Content-Range: bytes ' . $start . '-' . $end . '/' . $totalSize,
                    ],
                    $chunk,
                    false
                );
                $decoded  = json_decode($resp, true);
                $lastBody = is_array($decoded) ? $decoded : $lastBody;
                $start   += $chunkLen;
            }
        } finally {
            fclose($stream);
        }

        return $lastBody;
    }

    private function graphRequest($method, $endpoint, array $extraHeaders = [], $body = null)
    {
        $headers = array_merge(
            ['Authorization: Bearer ' . $this->getAccessToken()],
            $extraHeaders
        );
        return $this->request($method, self::GRAPH_BASE . $endpoint, $headers, $body, true);
    }

    private function request($method, $url, array $headers = [], $body = null, $followRedirects = true)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 120,
            CURLOPT_CONNECTTIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => $followRedirects,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }

        $resp = curl_exec($ch);
        $err  = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false) {
            throw new \RuntimeException('cURL hacia Microsoft Graph falló: ' . $err);
        }
        if ($code >= 400) {
            throw new \RuntimeException("Microsoft Graph respondió HTTP {$code}: " . $resp);
        }
        return $resp;
    }

    private function buildPath($module, $clientFolder, $transactionId, $categoryFolder, $fileName, $groupingFolder = '')
    {
        $yearFolder      = date('Y');
        $monthFolder     = $this->buildMonthFolder();
        $operationFolder = $this->resolveOperationFolder($module);
        $groupingSegment = $this->sanitizePathSegment($groupingFolder);

        $segments = array_filter([
            $this->getRootFolder(),
            $operationFolder,
            $this->buildSafeFolderName($yearFolder),
            $this->buildSafeFolderName($monthFolder),
            $groupingSegment !== '' ? $groupingSegment : null,
            $this->buildSafeFolderName($transactionId),
            $this->buildSafeFolderName($categoryFolder),
            $fileName,
        ], function ($v) {
            return $v !== null && $v !== '';
        });
        return implode('/', $segments);
    }

    private function buildPathFromExistingFolder($transactionFolderPath, $categoryFolder, $fileName)
    {
        $segments = array_filter([
            trim(str_replace('\\', '/', (string) $transactionFolderPath), '/'),
            $this->buildSafeFolderName($categoryFolder),
            $fileName,
        ], function ($value) {
            return $value !== null && $value !== '';
        });

        return implode('/', $segments);
    }

    private function buildMonthBasePath($module)
    {
        return implode('/', [
            $this->getRootFolder(),
            $this->resolveOperationFolder($module),
            date('Y'),
            $this->buildMonthFolder(),
        ]);
    }

    private function buildBasePath($module)
    {
        return implode('/', [
            $this->getRootFolder(),
            $this->resolveOperationFolder($module),
        ]);
    }

    private function getRootFolder()
    {
        $folder = $this->buildSafeFolderName($this->rootFolder);
        if ($folder === '') {
            throw new \RuntimeException('Microsoft Graph: configurar MS_SHAREPOINT_ROOT_FOLDER.');
        }

        return $folder;
    }

    private function ensureYearMonthPath($module)
    {
        $basePath   = $this->buildBasePath($module);
        $yearFolder = date('Y');
        $monthFolder = $this->buildMonthFolder();
        $yearPath   = $basePath . '/' . $yearFolder;

        $this->ensureFolderExists($basePath, $yearFolder);
        $this->ensureFolderExists($yearPath, $monthFolder);
    }

    public function ensureFolderExists($parentPath, $folderName)
    {
        $fullPath = trim($parentPath . '/' . $folderName, '/');

        try {
            $this->graphRequest(
                'GET',
                "/drives/{$this->driveId}/root:/" . $this->encodePath($fullPath)
            );
            return;
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'HTTP 404') === false) {
                throw $e;
            }
        }

        $this->graphRequest(
            'POST',
            "/drives/{$this->driveId}/root:/" . $this->encodePath($parentPath) . ':/children',
            ['Content-Type: application/json'],
            json_encode([
                'name' => $folderName,
                'folder' => (object) [],
                // '@microsoft.graph.conflictBehavior' => 'fail',
            ])
        );

        for ($attempt = 0; $attempt < 5; $attempt++) {
          try {
              $this->graphRequest(
                  'GET',
                  "/drives/{$this->driveId}/root:/" . $this->encodePath($fullPath)
              );
              return;
          } catch (\Exception $e) {
              if (strpos($e->getMessage(), 'HTTP 404') === false) {
                  throw $e;
              }
              usleep(250000);
          }
      }
      throw new \RuntimeException("No se pudo confirmar carpeta en SharePoint: {$fullPath}");
    }

    private function assertBasePathExists($module)
    {
        $basePath = $this->buildBasePath($module);

        try {
            $this->graphRequest(
                'GET',
                "/drives/{$this->driveId}/root:/" . $this->encodePath($basePath)
            );
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'HTTP 404') !== false) {
                throw new \RuntimeException("No existe la carpeta base en SharePoint: {$basePath}");
            }

            throw $e;
        }
    }

    private function resolveOperationFolder($module)
    {
        return strtolower((string) $module) === 'incoming' ? 'INCOMING' : 'OUTGOING';
    }

    private function buildMonthFolder()
    {
        $monthIndex = (int) date('n');
        $months = [
            1  => 'ENERO',
            2  => 'FEBRERO',
            3  => 'MARZO',
            4  => 'ABRIL',
            5  => 'MAYO',
            6  => 'JUNIO',
            7  => 'JULIO',
            8  => 'AGOSTO',
            9  => 'SEPTIEMBRE',
            10 => 'OCTUBRE',
            11 => 'NOVIEMBRE',
            12 => 'DICIEMBRE',
        ];

        return sprintf('%02d - %s', $monthIndex, $months[$monthIndex]);
    }

    private function encodePath($path)
    {
        $parts = array_map('rawurlencode', explode('/', $path));
        return implode('/', $parts);
    }

    private function buildSafeFileName($name)
    {
        $name = str_ireplace(' ', '', $name);
        $name = preg_replace('/[\\\\\\/:*?"<>|#%]+/', '_', $name);
        return $name;
    }

    private function buildSafeFolderName($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/[\\\\\\/:*?"<>|#%]+/', '_', $name);
        return trim($name);
    }
}
