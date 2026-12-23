<?php

namespace Luepow;

/**
 * Escribe los cabezales para hacer un html en excel
 *
 * @param string $nombre nombre del archivo
 */
function set_excel($nombre = null)
{
    if (empty($nombre))
        $nombre = date("dmy");
    header("Content-Type:   application/vnd.ms-excel; charset=utf-8");
    header("Content-type:   application/x-msexcel; charset=utf-8");
    header("Content-Disposition: attachment; filename=$nombre");
    header("Expires: 0");
    header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
    header("Cache-Control: private", false);

}
