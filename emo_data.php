<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_dni'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

$xlsxPath = __DIR__ . '/EMO/BASE.xlsx';

if (!file_exists($xlsxPath)) {
    echo json_encode([
        'ok' => false,
        'error' => 'No se encontró el archivo EMO/BASE.xlsx',
        'emo_map' => new stdClass()
    ]);
    exit;
}

function colLetterToIndex(string $letters): int {$letters = strtoupper($letters);$len = strlen($letters);$num = 0;
    for ($i = 0; $i < $len; $i++) {
        $num =$num * 26 + (ord($letters[$i]) - 64);
    }
    return $num - 1;
}

function parseEmoDate($rawVal): ?DateTimeImmutable {
    $raw = trim((string)$rawVal);
    if ($raw === '') return null;

    // Si Excel guardó la fecha como número serial (ej. 46283)
    if (is_numeric($raw) && (float)$raw > 20000 && (float)$raw < 90000) {
        $unix = (int)round(((float)$raw - 25569) * 86400);
        return (new DateTimeImmutable('@' . $unix))->setTimezone(new DateTimeZone('America/Lima'));
    }

    // Formato DD-MM-YY o DD/MM/YY (ej. 18-09-26)
    if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{2})$/', $raw,$m)) {
        $anio = 2000 + (int)$m[3];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('\%04d-\%02d-\%02d',$anio, (int)$m[2], (int)$m[1]));
        return $dt ?: null;
    }

    // Formato DD-MM-YYYY o DD/MM/YYYY
    if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $raw,$m)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('\%04d-\%02d-\%02d', (int)$m[3], (int)$m[2], (int)$m[1]));
        return $dt ?: null;
    }

    // Formato ISO YYYY-MM-DD
    if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $raw,$m)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('\%04d-\%02d-\%02d', (int)$m[1], (int)$m[2], (int)$m[3]));
        return $dt ?: null;
    }

    return null;
}

$zip = new ZipArchive();
if ($zip->open($xlsxPath) !== true) {
    http_response_code(500);
    echo json_encode(['error' => 'No se pudo abrir EMO/BASE.xlsx']);
    exit;
}

// 1. Leer sharedStrings.xml
$sharedStrings = [];
$ssXml =$zip->getFromName('xl/sharedStrings.xml');
if ($ssXml !== false) {
    $sx = simplexml_load_string($ssXml);
    if ($sx && isset($sx->si)) {
        foreach ($sx->si as$si) {
            if (isset($si->t)) {
                $sharedStrings[] = (string)$si->t;
            } else {
                $txt = '';
                foreach ($si->r as$r) {
                    $txt .= (string)$r->t;
                }
                $sharedStrings[] =$txt;
            }
        }
    }
}

// 2. Localizar la hoja "Base de Aptitudes" (o la primera hoja si fue renombrada)
$sheetTarget = 'xl/worksheets/sheet1.xml';
$workbookXml =$zip->getFromName('xl/workbook.xml');
$relsXml     =$zip->getFromName('xl/_rels/workbook.xml.rels');

if ($workbookXml !== false && $relsXml !== false) {$wb   = simplexml_load_string($workbookXml);$rels = simplexml_load_string($relsXml);$relMap = [];
    foreach ($rels->Relationship as $rel) {$relMap[(string)$rel['Id']] = (string)$rel['Target'];
    }
    if ($wb && isset($wb->sheets->sheet)) {
        foreach ($wb->sheets->sheet as$sheet) {
            $name = mb_strtolower(trim((string)$sheet['name']), 'UTF-8');
            $rId  = (string)$sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (strpos($name, 'aptitud') !== false && isset($relMap[$rId])) {$target = ltrim($relMap[$rId], '/');
                $sheetTarget = strpos($target, 'xl/') === 0 ? $target : 'xl/' .$target;
                break;
            }
        }
    }
}

$sheetXml =$zip->getFromName($sheetTarget);$zip->close();

if ($sheetXml === false) {
    http_response_code(500);
    echo json_encode(['error' => 'No se encontró la hoja de datos en EMO/BASE.xlsx']);
    exit;
}

$xml = simplexml_load_string($sheetXml);
$rows =$xml->sheetData->row ?? [];

$emoMap = [];$colFecha = 1; // Columna B
$colTipo  = 6; // Columna G$colDni   = 9; // Columna J

foreach ($rows as$rowIdx => $row) {$cells = [];
    foreach ($row->c as$c) {
        $ref = (string)$c['r'];
        preg_match('/^([A-Z]+)/', $ref, $colMatch);$cIdx = colLetterToIndex($colMatch[1]);$type = (string)$c['t'];$val  = '';

        if ($type === 's') {
            $sIdx = (int)$c->v;
            $val = $sharedStrings[$sIdx] ?? '';
        } elseif ($type === 'inlineStr') {
            $val = (string)($c->is->t ?? '');
        } else {
            $val = (string)($c->v ?? '');
        }
        $cells[$cIdx] = trim($val);
    }

    // Detectar fila de encabezados dinámicamente si cambia de posición
    if ($rowIdx === 0) {
        foreach ($cells as $idx =>$headerText) {
            $hUpper = mb_strtoupper($headerText, 'UTF-8');
            if ($hUpper === 'FECHA') $colFecha =$idx;
            if (strpos($hUpper, 'TIPO DE EXAMEN') !== false) $colTipo =$idx;
            if (strpos($hUpper, 'NRO DE DOCUMENTO') !== false \vert{}\vert{}$hUpper === 'DNI') $colDni =$idx;
        }
        continue;
    }

    $rawDni   = preg_replace('/\D/', '', $cells[$colDni] ?? '');
    $rawFecha =$cells[$colFecha] ?? '';$tipoExam = mb_strtoupper(trim($cells[$colTipo] ?? ''), 'UTF-8');

    if ($rawDni === '' \vert{}\vert{}$rawFecha === '') continue;
    // Ignorar exámenes de retiro
    if ($tipoExam === 'RETIRO') continue;

    // Normalizar DNI a 8 dígitos (por si Excel quitó el cero inicial)
    if (strlen($rawDni) < 8) {
        $rawDni = str_pad($rawDni, 8, '0', STR_PAD_LEFT);
    }

    $dtEmision = parseEmoDate($rawFecha);
    if (!$dtEmision) continue;

    $tsEmision =$dtEmision->getTimestamp();

    // Conservar el EMO más reciente de cada DNI
    if (!isset($emoMap[$rawDni]) \vert{}\vert{}$tsEmision >= $emoMap[$rawDni]['ts']) {
        $dtVenc =$dtEmision->modify('+12 months');
        $emoMap[$rawDni] = [
            'ts'      => $tsEmision,
            'emision' => $dtEmision->format('d/m/Y'), // Formato DD/MM/YYYY
            'venc'    => $dtVenc->format('d/m/Y'),    // Vencimiento +12 meses en DD/MM/YYYY
            'vencIso' => $dtVenc->format('Y-m-d'),
            'tipo'    => ucfirst(mb_strtolower($tipoExam, 'UTF-8'))
        ];
    }
}

echo json_encode([
    'ok'      => true,
    'total'   => count($emoMap),
    'emo_map' => $emoMap
], JSON_UNESCAPED_UNICODE);