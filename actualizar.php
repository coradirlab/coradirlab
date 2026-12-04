
<?php

// ==========================================
// CORADIRLAB - GENERADOR DE NOTICIAS GINGA
// ==========================================

$rssUrl = "https://www.clarin.com/rss/lo-ultimo/";

// Limpieza de texto UTF-8
function limpiarTexto($txt, $maxLen) {

    $txt = html_entity_decode($txt, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $txt = strip_tags($txt);
    $txt = str_replace('|', ' ', $txt);
    $txt = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $txt);
    $txt = preg_replace('/\s+/u', ' ', $txt);
    $txt = trim($txt);

    if (mb_strlen($txt, 'UTF-8') > $maxLen) {
        $txt = mb_substr($txt, 0, $maxLen - 3, 'UTF-8') . "...";
    }

    return $txt;
}

// Descargar RSS
function descargarUrl($url) {

    if (!function_exists('curl_init')) {
        return false;
    }

    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_USERAGENT, 'CoradirLab-Ginga/1.0');

    $res = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($res !== false && $codigo == 200) {
        return $res;
    }

    return false;
}

// Valores predeterminados
$not1 = "Sin conexion con fuente RSS";
$det1 = "El sistema reintentara obtener titulares.";
$not2 = "Cartelera informativa CoradirLab";
$det2 = "Actualizacion automatica de noticias.";

// Obtener noticias
$xmlRaw = descargarUrl($rssUrl);

if ($xmlRaw) {

    libxml_use_internal_errors(true);

    $xml = simplexml_load_string(
        $xmlRaw,
        'SimpleXMLElement',
        LIBXML_NOCDATA
    );

    if ($xml && isset($xml->channel->item[0])) {

        $not1 = limpiarTexto(
            (string)$xml->channel->item[0]->title,
            95
        );

        $det1 = limpiarTexto(
            (string)$xml->channel->item[0]->description,
            320
        );
    }

    if ($xml && isset($xml->channel->item[1])) {

        $not2 = limpiarTexto(
            (string)$xml->channel->item[1]->title,
            95
        );

        $det2 = limpiarTexto(
            (string)$xml->channel->item[1]->description,
            320
        );
    }
}

// Construir archivo Ginga
$contenido  = "CANAL|CoradirLab TV\n";
$contenido .= "CLIMA|18 C - Despejado - Viento 35 km/h SO\n";
$contenido .= "NOTICIA1|" . $not1 . "\n";
$contenido .= "DETALLE1|" . $det1 . "\n";
$contenido .= "NOTICIA2|" . $not2 . "\n";
$contenido .= "DETALLE2|" . $det2 . "\n";
$contenido .= "AVISO1|Servicio Tecnico PC - Diagnostico y reparacion en el dia\n";
$contenido .= "AVISO2|Publicita tu comercio aqui - Cartelera Digital Local\n";

// Guardar en el repositorio
$ruta = __DIR__ . "/ginga.txt";

if (file_put_contents($ruta, $contenido) === false) {
    die("ERROR: No se pudo escribir ginga.txt\n");
}

echo "OK - ginga.txt generado correctamente\n";

?>
