<?php

namespace App\Support;

class M365SharePointPathHelper
{
    public static function buildTransactionFolderName($prefix, $transactionId, $clientName, $amount, $currency)
    {
        $segments = [$prefix . $transactionId];

        $clientSegment = self::sanitizeSegment($clientName);
        if ($clientSegment !== '') {
            $segments[] = $clientSegment;
        }

        $amountSegment = self::normalizeAmount($amount);
        if ($amountSegment !== '') {
            $segments[] = $amountSegment;
        }

        $currencySegment = self::sanitizeSegment(strtoupper(trim((string) $currency)));
        if ($currencySegment !== '') {
            $segments[] = $currencySegment;
        }

        return implode('_', $segments);
    }

    public static function normalizeAmount($amount)
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        $normalized = preg_replace('/[^\d.,-]/', '', (string) $amount);
        $normalized = str_replace(',', '', $normalized);

        if ($normalized === '' || !is_numeric($normalized)) {
            return '';
        }

        return rtrim(rtrim(number_format((float) $normalized, 2, '.', ''), '0'), '.');
    }

    public static function sanitizeSegment($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/[\\\\\\/:*?"<>|#%]+/', '_', $name);
        $name = preg_replace('/\s+/', '_', $name);

        return trim($name, '_');
    }

    public static function extractTransactionFolderPathFromGraphPath($graphPath)
    {
        $normalizedPath = trim(str_replace('\\', '/', (string) $graphPath), '/');
        if ($normalizedPath === '') {
            return '';
        }

        $segments = explode('/', $normalizedPath);
        foreach ($segments as $index => $segment) {
            if (preg_match('/^CBP(IC|SD)/', $segment)) {
                return implode('/', array_slice($segments, 0, $index + 1));
            }
        }

        return '';
    }
}
