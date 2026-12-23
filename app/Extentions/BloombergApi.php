<?php

namespace App\Extentions;

class BloombergApi
{
    public static function getISIN($isin)
    {
        try {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_PORT => "8080",
                CURLOPT_URL => env('URL_ISIN') . "/get/info/$isin",
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
            ));
            $response = curl_exec($curl);
            $err = curl_error($curl);
            curl_close($curl);
            if (!is_null($response)) {

                $response = json_decode($response, true, 512, JSON_INVALID_UTF8_IGNORE);
                return array_pop($response);
            }

        } catch (\Exception $e) {

        }

        return null;
    }


    public static function getISINArray($data)
    {
        try {
            $url = env('URL_ISIN') . "/get/precios/$data";

            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_PORT => "8080",
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "POST",
            ));
            $response = curl_exec($curl);

            curl_close($curl);

            if (!is_null($response)) {
                return json_decode($response, true, 512, JSON_INVALID_UTF8_IGNORE);
            }
        } catch (\Exception $e) {
            return null;
        }

        return null;
    }
}
