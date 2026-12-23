<?php

namespace Luepow;

/**
 * Esta funcion, acepta un array, indexado por claves y dibuja la tabla automaticamente
 *
 * EJE:
 * $data = [];
 * $data[1]['titulo 1'] = $dato;
 * $data[1]['titulo 2'] = $dato;
 * $data[1]['titulo 3'] = $dato;
 * $data[1]['titulo 4'] = $dato;
 *
 * @param $array
 * @param bool $show
 * @param string $as
 * @return string
 */
function array_as_table($array, $show = true)
{
    $tempTO = "<table border = \"1\">\n";
    $tempTC = "</table>\n";
    $tempC = "";
    $arr = [];
    if (is_array($array)) {
        foreach ($array as $row) {
            $tempC .= "<tr>\n";
            foreach ($row as $h => $v) {
                $arr[$h] = (ucwords(strtolower(htmlentities($h, ENT_QUOTES | ENT_IGNORE, "UTF-8"))));
            }
            foreach ($row as $colum) {
                //   $colum = (is_numeric($colum))?round($colum,1):$colum;
                $tempC .= "<td>" . htmlentities($colum, ENT_QUOTES | ENT_IGNORE, "UTF-8") . "</td>\n";
            }
            $tempC .= "</tr>\n";
        }
        $tempH = "<tr>\n";
        foreach ($arr as $header) {
            $tempH .= "<th>" . $header . "</th>\n";
        }
        $tempH .= "</tr>\n";
    }
    if ($show) {
        echo $tempTO . $tempH . $tempC . $tempTC;
    } else {
        return $tempTO . $tempH . $tempC . $tempTC;
    }
}

