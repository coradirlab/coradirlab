
<?php

date_default_timezone_set('America/Argentina/Buenos_Aires');

$url = 'https://api.open-meteo.com/v1/forecast?latitude=-45.864&longitude=-67.496&current=temperature_2m,relative_humidity_2m,precipitation,weather_code,wind_speed_10m,wind_direction_10m&timezone=America%2FArgentina%2FBuenos_Aires';

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => $url,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_USERAGENT => 'CoradirLab/1.0'
]);

$respuesta = curl_exec($ch);
$codigo = curl_getinfo($ch, CURLINFO_HTTP_CODE);

curl_close($ch);

if ($respuesta === false || $codigo != 200) {
    exit("ERROR: No se pudo consultar Open-Meteo. HTTP: $codigo\n");
}

$datos = json_decode($respuesta, true);

if (!isset($datos['current'])) {
    exit("ERROR: No se recibieron datos meteorologicos.\n");
}

$c = $datos['current'];

echo "CORADIRLAB - PRUEBA METEOROLOGICA\n";
echo "Ciudad: Comodoro Rivadavia\n";
echo "Temperatura: " . $c['temperature_2m'] . " C\n";
echo "Humedad: " . $c['relative_humidity_2m'] . " %\n";
echo "Viento: " . $c['wind_speed_10m'] . " km/h\n";
echo "Direccion: " . $c['wind_direction_10m'] . " grados\n";
echo "Codigo meteorologico: " . $c['weather_code'] . "\n";
echo "Precipitacion: " . $c['precipitation'] . " mm\n";
echo "Hora de medicion: " . $c['time'] . "\n";

?>
