<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['usuario_dni'])) {
    http_response_code(403);
    echo json_encode(['error' => 'No autorizado']);
    exit;
}

function findEmoFile(): ?string {
    $candidates = [
        __DIR__ . '/EMO/BASE.xlsx',
        __DIR__ . '/EMO/base.xlsx',
        __DIR__ . '/emo/BASE.xlsx',
        __DIR__ . '/emo/base.xlsx',
        dirname(__DIR__) . '/EMO/BASE.xlsx',
    ];
    foreach ($candidates as $path) {
        if (file_exists($path)) return $path;
    }
    $dirs = glob(__DIR__ . '/*', GLOB_ONLYDIR) ?: [];
    foreach ($dirs as $d) {
        if (strcasecmp(basename($d), 'emo') === 0) {
            $files = glob($d . '/*.xlsx') ?: [];
            foreach ($files as $f) {
                if (stripos(basename($f), 'base') !== false) return $f;
            }
            if (!empty($files)) return $files[0];
        }
    }
    return null;
}

$xlsxPath = findEmoFile();

if (!$xlsxPath) {
    echo json_encode([
        'ok'      => false,
        'error'   => 'No se encontró EMO/BASE.xlsx en ' . __DIR__,
        'emo_map' => new stdClass()
    ]);
    exit;
}

function colLetterToIndex(string $letters): int {
    $letters = strtoupper($letters);
    $len = strlen($letters);
    $num = 0;
    for ($i = 0; $i < $len; $i++) {
        $num = $num * 26 + (ord($letters[$i]) - 64);
    }
    return $num - 1;
}

function parseEmoDate($rawVal): ?DateTimeImmutable {
    // Limpiar espacios normales, no-break spaces (\xC2\xA0) y saltos de línea
    $raw = preg_replace('/[\s\xC2\xA0]+/u', '', (string)$rawVal);
    if ($raw === '') return null;

    // Número serial de Excel (ej. 46283)
    if (is_numeric($raw) && (float)$raw > 20000 && (float)$raw < 90000) {
        $unix = (int)round(((float)$raw - 25569) * 86400);
        return (new DateTimeImmutable('@' . $unix))->setTimezone(new DateTimeZone('UTC'));
    }

    // Formato DD-MM-YY o DD/MM/YY (ej. 18-09-26)
    if (preg_match('/^(\d{1,2})[-\/\.](\d{1,2})[-\/\.](\d{2})$/', $raw, $m)) {
        $anio = 2000 + (int)$m[3];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', $anio, (int)$m[2], (int)$m[1]));
        return $dt ?: null;
    }

    // Formato DD-MM-YYYY o DD/MM/YYYY
    if (preg_match('/^(\d{1,2})[-\/\.](\d{1,2})[-\/\.](\d{4})$/', $raw, $m)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', (int)$m[3], (int)$m[2], (int)$m[1]));
        return $dt ?: null;
    }

    // Formato ISO YYYY-MM-DD
    if (preg_match('/^(\d{4})[-\/\.](\d{1,2})[-\/\.](\d{1,2})/', $raw, $m)) {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', (int)$m[1], (int)$m[2], (int)$m[3]));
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
$ssXml = $zip->getFromName('xl/sharedStrings.xml');
if ($ssXml !== false) {
    $ssXml = preg_replace('/(<\/?)[a-zA-Z0-9]+:/', '$1', $ssXml);
    $sx = simplexml_load_string($ssXml);
    if ($sx && isset($sx->si)) {
        foreach ($sx->si as $si) {
            if (isset($si->t)) {
                $sharedStrings[] = (string)$si->t;
            } else {
                $txt = '';
                if (isset($si->r)) {
                    foreach ($si->r as $r) {
                        $txt .= (string)($r->t ?? '');
                    }
                }
                $sharedStrings[] = $txt;
            }
        }
    }
}

// 2. Localizar hoja "Base de Aptitudes"
$sheetTarget = 'xl/worksheets/sheet1.xml';
$workbookXml = $zip->getFromName('xl/workbook.xml');
$relsXml     = $zip->getFromName('xl/_rels/workbook.xml.rels');

if ($workbookXml !== false && $relsXml !== false) {
    $wbClean   = preg_replace('/(<\/?)[a-zA-Z0-9]+:/', '$1', $workbookXml);
    $relsClean = preg_replace('/(<\/?)[a-zA-Z0-9]+:/', '$1', $relsXml);
    $wb   = simplexml_load_string($wbClean);
    $rels = simplexml_load_string($relsClean);

    $relMap = [];
    if ($rels && isset($rels->Relationship)) {
        foreach ($rels->Relationship as $rel) {
            $relMap[(string)$rel['Id']] = (string)$rel['Target'];
        }
    }
    if ($wb && isset($wb->sheets->sheet)) {
        $firstTarget = null;
        foreach ($wb->sheets->sheet as $sheet) {
            $name = mb_strtolower(trim((string)$sheet['name']), 'UTF-8');
            $attrs = $sheet->attributes();
            $rId = (string)($attrs['id'] ?? '');
            if ($rId === '') {
                $rAttrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string)($rAttrs['id'] ?? '');
            }
            if ($rId !== '' && isset($relMap[$rId])) {
                $target = ltrim($relMap[$rId], '/');
                $fullTarget = strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
                if ($firstTarget === null) $firstTarget = $fullTarget;
                if (strpos($name, 'aptitud') !== false) {
                    $sheetTarget = $fullTarget;
                    break;
                }
            }
        }
        if ($zip->locateName($sheetTarget) === false && $firstTarget !== null) {
            $sheetTarget = $firstTarget;
        }
    }
}

$sheetXml = $zip->getFromName($sheetTarget);
$zip->close();

if ($sheetXml === false) {
    http_response_code(500);
    echo json_encode(['error' => 'No se encontró la hoja en EMO/BASE.xlsx']);
    exit;
}

$sheetXml = preg_replace('/(<\/?)[a-zA-Z0-9]+:/', '$1', $sheetXml);
$xml = simplexml_load_string($sheetXml);
$rows = $xml->sheetData->row ?? [];

$emoMap = [];
$colFecha      = 1; // Columna B
$colSubcontrata = 4; // Columna E
$colTipo       = 6; // Columna G
$colDni        = 9; // Columna J
$headerFound   = false;
$sampleRows    = [];

foreach ($rows as $row) {
    $cells = [];
    foreach ($row->c as $c) {
        $ref = (string)$c['r'];
        if (!preg_match('/^([A-Z]+)/', $ref, $colMatch)) continue;
        $cIdx = colLetterToIndex($colMatch[1]);
        $type = (string)$c['t'];
        $val  = '';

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

    if (count($sampleRows) < 5) {
        $sampleRows[] = $cells;
    }

    // Buscar fila de encabezados por contenido (sin depender del número de fila)
    if (!$headerFound) {
        $rowLine = mb_strtoupper(implode(' | ', $cells), 'UTF-8');
        if (strpos($rowLine, 'NRO DE DOCUMENTO') !== false || strpos($rowLine, 'FECHA') !== false) {
            foreach ($cells as $idx => $headerText) {
                $hUpper = mb_strtoupper($headerText, 'UTF-8');
                if ($hUpper === 'FECHA') $colFecha = $idx;
                if (strpos($hUpper, 'SUBCONTRATA') !== false) $colSubcontrata = $idx;
                if (strpos($hUpper, 'TIPO DE EXAMEN') !== false) $colTipo = $idx;
                if (strpos($hUpper, 'NRO DE DOCUMENTO') !== false || strpos($hUpper, 'DOCUMENTO') !== false || $hUpper === 'DNI') {
                    $colDni = $idx;
                }
            }
            $headerFound = true;
            continue;
        }
    }

    $rawDni   = preg_replace('/\D/', '', $cells[$colDni] ?? '');
    $rawFecha = $cells[$colFecha] ?? '';
    $tipoExam = mb_strtoupper(trim($cells[$colTipo] ?? ''), 'UTF-8');

    if ($rawDni === '' || $rawFecha === '') continue;
    if ($tipoExam === 'RETIRO') continue;

    if (strlen($rawDni) < 8) {
        $rawDni = str_pad($rawDni, 8, '0', STR_PAD_LEFT);
    }

    $dtEmision = parseEmoDate($rawFecha);
    if (!$dtEmision) continue;

    $tsEmision = $dtEmision->getTimestamp();

    if (!isset($emoMap[$rawDni]) || $tsEmision >= $emoMap[$rawDni]['ts']) {
        $dtVenc = $dtEmision->modify('+12 months');
        $emoMap[$rawDni] = [
            'ts'      => $tsEmision,
            'emision' => $dtEmision->format('d/m/Y'),
            'venc'    => $dtVenc->format('d/m/Y'),
            'vencIso' => $dtVenc->format('Y-m-d'),
            'tipo'    => ucfirst(mb_strtolower($tipoExam, 'UTF-8'))
        ];
    }
}

$response = [
    'ok'      => true,
    'archivo' => basename(dirname($xlsxPath)) . '/' . basename($xlsxPath),
    'total'   => count($emoMap),
    'emo_map' => $emoMap
];

if (isset($_GET['debug'])) {
    $response['debug'] = [
        'ruta_encontrada' => $xlsxPath,
        'hoja_leida'      => $sheetTarget,
        'header_found'    => $headerFound,
        'columnas'        => ['fecha' => $colFecha, 'tipo' => $colTipo, 'dni' => $colDni],
        'muestra_filas'   => $sampleRows
    ];
}

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);