<?php

namespace App\Services;

use App\Extentions\Constants;
use App\Models\incoming;
use App\Models\M365TransactionAttachment;
use App\Models\tbl_itt_personas;
use App\Models\tbl_sol_transf;
use Illuminate\Support\Facades\Log;

class SharePointComplianceRelocationService
{
    private $graph;

    public function __construct(GraphFileService $graph)
    {
        $this->graph = $graph;
    }

    public function relocateTransferOnCompliance(tbl_sol_transf $transfer, $previousStatus)
    {
        if (!$this->isComplianceStatus($transfer->tran_status)) {
            return;
        }

        $groupingName = $this->resolveOutgoingGroupingName($transfer);
        if ($groupingName === '') {
            return;
        }

        $this->relocateAttachments(
            M365TransactionAttachment::MODULE_TRANSFERENCIAS,
            $transfer->tran_cod,
            $groupingName
        );
    }

    public function relocateIncomingOnCompliance(incoming $incoming, $previousStatus)
    {
        if (!$this->isComplianceStatus($incoming->ic_status)) {
            return;
        }

        $groupingName = $this->resolveIncomingGroupingName($incoming);
        if ($groupingName === '') {
            return;
        }

        $this->relocateAttachments(
            M365TransactionAttachment::MODULE_INCOMING,
            $incoming->id,
            $groupingName
        );
    }

    public function resolveOutgoingGroupingName(tbl_sol_transf $transfer)
    {
        if (empty($transfer->tran_icustodio)) {
            return '';
        }

        $persona = tbl_itt_personas::find($transfer->tran_icustodio);
        $grouping = $this->graph->sanitizePathSegment($persona ? $persona->per_sncorto : '');

        return $grouping !== '' ? $grouping : ('CUSTODIO_' . $transfer->tran_icustodio);
    }

    public function resolveIncomingGroupingName(incoming $incoming)
    {
        $bankName = trim((string) $incoming->ic_bco_benef_otro);
        if ($bankName === '') {
            $bankName = trim((string) $incoming->ic_bco_benef);
        }

        return $this->graph->sanitizePathSegment($bankName);
    }

    private function isComplianceStatus($status)
    {
        return $status === Constants::ESTATUS_TBL_SOL_TRANSF_COMPLIANCE;
    }

    private function relocateAttachments($module, $transactionId, $groupingName)
    {
      $attachments = M365TransactionAttachment::query()
      ->where('module', $module)
      ->where('transaction_id', $transactionId)
      ->whereIn('document_type', [
          M365TransactionAttachment::DOCUMENT_TYPE_SOPORTE_ADICIONAL,
          M365TransactionAttachment::DOCUMENT_TYPE_DEBIDA_DILIGENCIA,
      ])
      ->get();
      if ($attachments->isEmpty()) {
          return;
      }
      $safeGrouping = $this->graph->sanitizePathSegment($groupingName);
      if ($safeGrouping === '') {
          return;
      }
      $sources = [];
      foreach ($attachments as $attachment) {
          $path = trim((string) $attachment->graph_path);
          if ($path === '') {
              continue;
          }
          $parsed = $this->parseTransactionPath($path);
          if ($parsed === null) {
              continue;
          }
          $sources[$parsed['source_folder_path']] = $parsed;
      }
      if (empty($sources)) {
          $sourcePath = $this->resolveSourceFolderPath($module, $transactionId, $attachments);
          if ($sourcePath === '') {
              return;
          }
          $parsed = $this->parseTransactionPath($sourcePath);
          if ($parsed === null) {
              return;
          }
          $sources[$parsed['source_folder_path']] = $parsed;
      }
      foreach ($sources as $parsed) {
          $monthPath         = $parsed['month_path'];
          $transactionFolder = $parsed['transaction_folder'];
          $sourceFolderPath  = $parsed['source_folder_path'];
          $targetParentPath  = $monthPath . '/' . $safeGrouping;
          if ($parsed['current_parent_path'] === $targetParentPath) {
              continue;
          }
          $this->graph->ensureFolderExists($monthPath, $safeGrouping);
          $folderItem = $this->graph->getItemByPath($sourceFolderPath);
          if ($folderItem === null || empty($folderItem['id'])) {
              Log::warning('SharePointComplianceRelocation: carpeta de transacción no encontrada: ' . $sourceFolderPath);
              continue;
          }
          $this->graph->moveItemToParent($folderItem['id'], $targetParentPath);
          $oldPrefix = $sourceFolderPath;
          $newPrefix = $targetParentPath . '/' . $transactionFolder;
          $folderMoved = false;
          for ($attempt = 0; $attempt < 5; $attempt++) {
              $movedFolder = $this->graph->getItemByPath($newPrefix);
              if ($movedFolder !== null && !empty($movedFolder['id'])) {
                  $folderMoved = true;
                  break;
              }
              usleep(300000);
          }
          if (!$folderMoved) {
              Log::warning(
                  'SharePointComplianceRelocation: carpeta no visible en destino, no se actualiza BD: ' . $newPrefix
              );
              continue;
          }
          foreach ($attachments as $attachment) {
              $currentPath = trim((string) $attachment->graph_path);
              if ($currentPath === '' || strpos($currentPath, $oldPrefix) !== 0) {
                  continue;
              }
              $newPath = $newPrefix . substr($currentPath, strlen($oldPrefix));
              $item = $this->graph->getItemByPath($newPath);
              if ($item === null) {
                  Log::warning(
                      'SharePointComplianceRelocation: archivo no encontrado en destino, se mantiene ruta anterior: '
                      . $newPath
                  );
                  continue;
              }
              $attachment->graph_path = $newPath;
              if (!empty($item['id'])) {
                  $attachment->graph_item_id = $item['id'];
              }
              if (!empty($item['webUrl'])) {
                  $attachment->graph_web_url = $item['webUrl'];
              }
              $attachment->save();
          }
      }
    }

    private function resolveSourceFolderPath($module, $transactionId, $attachments)
    {
        if (!$attachments->isEmpty()) {
            $path = trim((string) $attachments->first()->graph_path);
            if ($path !== '') {
                return $path;
            }
        }

        $prefix = $this->buildTransactionPrefix($module, $transactionId);

        return $this->graph->findTransactionFolderPathByPrefix($module, $prefix);
    }

    private function buildTransactionPrefix($module, $transactionId)
    {
        if ($module === M365TransactionAttachment::MODULE_INCOMING) {
            return 'CBPIC' . $transactionId;
        }

        return 'CBPSD' . $transactionId;
    }

    private function parseTransactionPath($graphPath)
    {
        $parts = explode('/', str_replace('\\', '/', $graphPath));
        $transactionIndex = null;

        foreach ($parts as $index => $part) {
            if (preg_match('/^CBP(IC|SD)/', $part)) {
                $transactionIndex = $index;
                break;
            }
        }

        if ($transactionIndex === null || $transactionIndex < 4) {
            return null;
        }

        $sourceFolderPath = implode('/', array_slice($parts, 0, $transactionIndex + 1));
        $currentParentPath = implode('/', array_slice($parts, 0, $transactionIndex));

        return [
            'month_path'         => implode('/', array_slice($parts, 0, 4)),
            'transaction_folder' => $parts[$transactionIndex],
            'source_folder_path' => $sourceFolderPath,
            'current_parent_path' => $currentParentPath,
        ];
    }
}
