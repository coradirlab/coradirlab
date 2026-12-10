
<?php

// ==========================================
// CORADIRLAB - GENERADOR RSS MULTIFUENTE
// ==========================================

date_default_timezone_set('America/Argentina/Buenos_Aires');

$fuentes = [
    "Clarin" => "https://www.clarin.com/rss/lo-ultimo/",
    "Clarin Tecnologia" => "https://www.clarin.com/rss/tecnologia/",
    "La Nacion" => "https://www.lanacion.com.ar/arc/outboundfeeds/rss/",
    "Infobae Mundo" => "https://www.infobae.com/arc/outboundfeeds/rss/category/america/mundo/"
];

// Limpiar texto
function limpiarTexto($txt, $maxLen) {

    $txt = html_entity_decode(
        $txt,
        ENT_QUOTES | ENT_HTML5,
        'UTF-8'
    );

    $txt = strip_tags($txt);
    $txt = str_replace('|', ' ', $txt);
    $txt = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $txt);
    $txt = preg_replace('/\s+/u', ' ', $txt);
    $txt = trim($txt);

    if (function_exists('mb_strlen')) {
        if (mb_strlen($txt, 'UTF-8') > $maxLen) {
            $txt = mb_substr($txt, 0, $maxLen - 3, 'UTF-8') . "...";
        }
    } else {
        if (strlen($txt) > $maxLen) {
            $txt = substr($txt, 0, $maxLen - 3) . "...";
        }
    }

    return $txt;
}

// Descargar RSS
function descargarUrl($url) {

    if (!function_exists('curl_init')) {
        return false;
    }

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 12,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_USERAGENT => 'CoradirLab-Ginga/2.0',
        CURLOPT_ENCODING => ''
    ]);

    $res = curl_exec($ch);
    $codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($res !== false && $codigo == 200) {
        return $res;
    }

    return false;
}

// Reunir noticias
$noticias = [];
$fuentesOK = 0;

libxml_use_internal_errors(true);

foreach ($fuentes as $nombreFuente => $url) {

    $xmlRaw = descargarUrl($url);

    if (!$xmlRaw) {
        continue;
    }

    $xml = simplexml_load_string(
        $xmlRaw,
        'SimpleXMLElement',
        LIBXML_NOCDATA
    );

    if (!$xml) {
        continue;
    }

    $items = [];

    // RSS
    if (isset($xml->channel->item)) {
        $items = $xml->channel->item;
    }

    // Atom
    elseif (isset($xml->entry)) {
        $items = $xml->entry;
    }

    if (count($items) == 0) {
        continue;
    }

    $fuentesOK++;

    foreach ($items as $item) {

        $titulo = (string)$item->title;
        $detalle = (string)$item->description;

        if ($detalle == '') {
            $detalle = (string)$item->summary;
        }

        $fecha = (string)$item->pubDate;

        if ($fecha == '') {
            $fecha = (string)$item->published;
        }

        if ($fecha == '') {
            $fecha = (string)$item->updated;
        }

        $titulo = limpiarTexto($titulo, 95);
        $detalle = limpiarTexto($detalle, 320);

        if ($titulo == '') {
            continue;
        }

        $clave = strtolower($titulo);

        // Evitar titulares repetidos
        if (isset($noticias[$clave])) {
            continue;
        }

        $noticias[$clave] = [
            'titulo' => $titulo,
            'detalle' => $detalle,
            'fuente' => $nombreFuente,
            'fecha' => strtotime($fecha) ?: 0
        ];
    }
}

// Ordenar por fecha
$noticias = array_values($noticias);

usort($noticias, function($a, $b) {
    return $b['fecha'] <=> $a['fecha'];
});

// Limitar a 20 noticias
$noticias = array_slice($noticias, 0, 20);

// Construir archivo Ginga

/* ==========================================
   CORADIRLAB - CLIMA OPEN-METEO
   Comodoro Rivadavia
========================================== */

// Conservar el ultimo clima guardado
$climaTexto = "Clima no disponible";

$ruta = __DIR__ . "/ginga.txt";

if (file_exists($ruta)) {

    $anterior = file_get_contents($ruta);

    if (preg_match('/^CLIMA\|(.+)$/m', $anterior, $coincidencia)) {
        $climaTexto = trim($coincidencia[1]);
    }
}

// Consultar Open-Meteo
$urlClima = 'https://api.open-meteo.com/v1/forecast?latitude=-45.864&longitude=-67.496&current=temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m,wind_direction_10m&timezone=America%2FArgentina%2FBuenos_Aires';

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $urlClima,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_USERAGENT => 'CoradirLab/1.0'
]);

$respuestaClima = curl_exec($ch);
$codigoClima = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($respuestaClima !== false && $codigoClima == 200) {

    $datosClima = json_decode($respuestaClima, true);

    if (isset($datosClima['current'])) {

        $c = $datosClima['current'];

        $temperatura = $c['temperature_2m'];
        $codigoTiempo = $c['weather_code'];
        $viento = $c['wind_speed_10m'];
        $direccion = $c['wind_direction_10m'];

        // Descripcion meteorologica
        $descripciones = [
            0 => "Despejado",
            1 => "Mayormente despejado",
            2 => "Parcialmente nublado",
            3 => "Nublado",
            45 => "Niebla",
            48 => "Niebla",
            51 => "Llovizna",
            53 => "Llovizna",
            55 => "Llovizna intensa",
            56 => "Llovizna helada",
            57 => "Llovizna helada",
            61 => "Lluvia",
            63 => "Lluvia moderada",
            65 => "Lluvia intensa",
            66 => "Lluvia helada",
            67 => "Lluvia helada intensa",
            71 => "Nevada",
            73 => "Nieve moderada",
            75 => "Nieve intensa",
            77 => "Granizo de nieve",
            80 => "Chubascos",
            81 => "Chubascos moderados",
            82 => "Chubascos intensos",
            85 => "Chubascos de nieve",
            86 => "Chubascos de nieve intensos",
            95 => "Tormenta",
            96 => "Tormenta con granizo",
            99 => "Tormenta intensa con granizo"
        ];

        $descripcion = isset($descripciones[$codigoTiempo])
            ? $descripciones[$codigoTiempo]
            : "Tiempo variable";

        // Direccion del viento
        $puntosCardinales = [
            "N", "NE", "E", "SE",
            "S", "SO", "O", "NO"
        ];

        $indiceDireccion = (int) round($direccion / 45) % 8;
        $direccionTexto = $puntosCardinales[$indiceDireccion];

        // Construir texto para Ginga
        $climaTexto =
            $temperatura . " C - " .
            $descripcion . " - Viento " .
            $viento . " km/h " .
            $direccionTexto;
    }
}

$contenido = "";

$contenido .= "CANAL|CoradirLab TV\n";
$contenido .= "CLIMA|" . $climaTexto . "\n";

$contenido .= "ACTUALIZADO|" . date('Y-m-d H:i:s') . "\n";
$contenido .= "FUENTES_OK|" . $fuentesOK . "\n";
$contenido .= "TOTAL_NOTICIAS|" . count($noticias) . "\n";

// Generar titulares
if (count($noticias) > 0) {

    foreach ($noticias as $i => $noticia) {

        $numero = $i + 1;

        $contenido .= "NOTICIA" . $numero . "|" .
            $noticia['titulo'] . "\n";

        $contenido .= "DETALLE" . $numero . "|" .
            $noticia['detalle'] . "\n";

        $contenido .= "FUENTE" . $numero . "|" .
            $noticia['fuente'] . "\n";
    }

} else {

    $contenido .= "NOTICIA1|Sin conexion con fuentes RSS\n";
    $contenido .= "DETALLE1|El sistema reintentara obtener titulares.\n";

    $contenido .= "NOTICIA2|Cartelera informativa CoradirLab\n";
    $contenido .= "DETALLE2|Actualizacion automatica de noticias.\n";
}

// Avisos
$contenido .= "AVISO1|Servicio Tecnico PC - Diagnostico y reparacion en el dia\n";
$contenido .= "AVISO2|Publicita tu comercio aqui - Cartelera Digital Local\n";

// Guardar archivo
$ruta = __DIR__ . "/ginga.txt";

$tmp = $ruta . ".tmp";

if (file_put_contents($tmp, $contenido) === false) {
    die("ERROR: No se pudo generar archivo temporal\n");
}

if (!rename($tmp, $ruta)) {
    unlink($tmp);
    die("ERROR: No se pudo actualizar ginga.txt\n");
}

echo "OK - ginga.txt generado correctamente\n";
echo "Fuentes disponibles: " . $fuentesOK . "/4\n";
echo "Noticias obtenidas: " . count($noticias) . "\n";
echo "Actualizacion: " . date('H:i:s') . "\n";

?>
