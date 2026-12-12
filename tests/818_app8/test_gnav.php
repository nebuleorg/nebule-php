<?php
declare(strict_types=1);

/*
 * Tests de l'application 8 (gnav) - lib_nebule/818_app8.php
 *
 * Reproduction de l'ancien gnav.php : graphe circulaire des liens d'un
 * nœud, peint dans un PNG sans dépendance à GD, stocké comme objet sans
 * lien.
 *
 * Couverture :
 *   T1 - _extractGraph : liens de l'entité fantôme, champs src/dst/met
 *        cohérents, nœuds déduits des liens ;
 *   T2 - _computeLayout : positions normalisées pour tous les nœuds,
 *        taille d'image dans les bornes ;
 *   T3 - _paintGraph : PNG valide (signature, dimensions, type RGBA),
 *        décodable sans GD via getimagesizefromstring ;
 *   T4 - _storeGraphImage : objet écrit dans /o, contenu identique,
 *        aucun fichier de liens pour l'objet image ;
 *   T5 - display : page HTML avec image référencée sur l'objet stocké ;
 *   T6 - _extractHistoryGraph : historique des liens générés (l/h),
 *        graphe complet et PNG rendu.
 *
 * Exécution : php tests/818_app8/test_gnav.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\nebule;
use Nebule\Library\App8;
use Nebule\Library\Node;

$nebuleInstance = nt_new_nebule();
$app = new App8($nebuleInstance);
$app->setEnvironmentLibrary($nebuleInstance);
$app->initialisation();

$ghost = $nebuleInstance->getEntitiesInstance()->getGhostEntityEID();
$node = new Node($nebuleInstance, $ghost);

$extract = new ReflectionMethod(App8::class, '_extractGraph');
$extract->setAccessible(true);
$computeLayout = new ReflectionMethod(App8::class, '_computeLayout');
$computeLayout->setAccessible(true);
$paintGraph = new ReflectionMethod(App8::class, '_paintGraph');
$paintGraph->setAccessible(true);
$storeGraphImage = new ReflectionMethod(App8::class, '_storeGraphImage');
$storeGraphImage->setAccessible(true);

// ---------------------------------------------------------------------------
// T1 - Extraction du graphe
// ---------------------------------------------------------------------------

$graph = $extract->invoke($app, $node);
nt_check('T1 - le graphe a des nœuds', count($graph['nodes']) > 0);
nt_check('T1 - le graphe a des liens', count($graph['links']) > 0);
nt_check('T1 - le graphe ne dépasse pas la limite de liens',
    count($graph['links']) <= App8::GRAPH_MAX_LINKS);

$nodesListed = array_flip($graph['nodes']);
$fieldsOk = true;
$reqOk = true;
foreach ($graph['links'] as $link) {
    if ($link['src'] === '0' || !isset($nodesListed[$link['src']])) {
        $fieldsOk = false;
    }
    if ($link['dst'] !== '0' && !isset($nodesListed[$link['dst']])) {
        $fieldsOk = false;
    }
    if ($link['met'] !== '0' && !isset($nodesListed[$link['met']])) {
        $fieldsOk = false;
    }
    if (strlen($link['req']) !== 1) {
        $reqOk = false;
    }
}
nt_check('T1 - chaque lien référence des nœuds listés', $fieldsOk);
nt_check('T1 - chaque lien a une requête d\'un caractère', $reqOk);

// ---------------------------------------------------------------------------
// T2 - Calcul des positions
// ---------------------------------------------------------------------------

$layout = $computeLayout->invoke($app, $graph);
nt_check_same('T2 - une position par nœud',
    count($graph['nodes']), count($layout['positions']));
nt_check('T2 - taille d\'image dans les bornes',
    $layout['size'] > 0 && $layout['size'] <= App8::GRAPH_MAX_IMAGE_SIZE);

$positionsOk = true;
foreach ($layout['positions'] as $position) {
    if ($position['x'] < 0 || $position['x'] > 1
        || $position['y'] < 0 || $position['y'] > 1
        || $position['atr'] < 0 || $position['atr'] > 1
    ) {
        $positionsOk = false;
    }
}
nt_check('T2 - positions et facteurs de rayon normalisés', $positionsOk);

// ---------------------------------------------------------------------------
// T3 - Rendu du PNG
// ---------------------------------------------------------------------------

$png = $paintGraph->invoke($app, $graph, $layout, $ghost);
nt_check('T3 - signature PNG',
    strncmp($png, "\x89PNG\r\n\x1a\n", 8) === 0);

$info = getimagesizefromstring($png);
nt_check('T3 - image décodable sans GD', $info !== false);
nt_check_same('T3 - type MIME image/png', 'image/png', $info['mime'] ?? '');
nt_check_same('T3 - largeur = taille + diamètre nœud',
    $layout['size'] + App8::GRAPH_NODE_DIAMETER, $info[0] ?? 0);
nt_check_same('T3 - hauteur = taille + diamètre nœud',
    $layout['size'] + App8::GRAPH_NODE_DIAMETER, $info[1] ?? 0);

// Décode le PNG pour vérifier que IDAT contient un flux zlib complet :
// en-tête zlib valide, Adler-32 correct, décompression possible avec
// gzuncompress (qui refuse le deflate brut). C'est ce que les navigateurs
// exigent : un flux sans en-tête zlib donne une image vide.
nt_check('T3 - IDAT présent dans le PNG', str_contains($png, 'IDAT'));
$pos = 8;
$idat = '';
while ($pos + 8 < strlen($png)) {
    $chunkLength = unpack('N', substr($png, $pos, 4))[1];
    $chunkType = substr($png, $pos + 4, 4);
    if ($chunkType === 'IDAT') {
        $idat .= substr($png, $pos + 8, $chunkLength);
    }
    $pos += 12 + $chunkLength;
}
$cmf = ord($idat[0]);
$flg = ord($idat[1]);
nt_check('T3 - IDAT démarre par un en-tête zlib valide',
    ($cmf & 0x0F) === 8 && (($cmf << 8) | $flg) % 31 === 0);
$rawScanlines = @gzuncompress($idat);
nt_check('T3 - IDAT se décompresse en flux zlib (deflate brut refusé)',
    $rawScanlines !== false);
nt_check_same('T3 - le checksum Adler-32 d\'IDAT correspond aux données',
    sprintf('%08x', unpack('N', substr($idat, -4))[1]), hash('adler32', (string)$rawScanlines));
nt_check_same('T3 - les scanlines décompressées ont la taille attendue',
    ($layout['size'] + App8::GRAPH_NODE_DIAMETER) * (($layout['size'] + App8::GRAPH_NODE_DIAMETER) * 4 + 1),
    strlen((string)$rawScanlines));

// ---------------------------------------------------------------------------
// T4 - Stockage comme objet sans lien
// ---------------------------------------------------------------------------

$oid = $storeGraphImage->invoke($app, $png);
nt_check('T4 - un OID est retourné', $oid !== '' && $oid !== '0');
nt_check('T4 - l\'objet image est présent dans /o', $oid !== '' && file_exists('o/' . $oid));
nt_check_same('T4 - le contenu de l\'objet est le PNG',
    $png, ($oid !== '') ? (string)file_get_contents('o/' . $oid) : '');
nt_check('T4 - l\'objet image n\'a aucun fichier de liens dans /l',
    $oid !== '' && !file_exists('l/' . $oid));

// ---------------------------------------------------------------------------
// T6 - Historique des liens générés (obj = h)
// ---------------------------------------------------------------------------

$extractHistoryGraph = new ReflectionMethod(App8::class, '_extractHistoryGraph');
$extractHistoryGraph->setAccessible(true);
$history = $extractHistoryGraph->invoke($app);
nt_check('T6 - l\'historique a des nœuds', count($history['nodes']) > 0);
nt_check('T6 - l\'historique a des liens', count($history['links']) > 0);
nt_check('T6 - l\'historique ne dépasse pas la limite de liens',
    count($history['links']) <= App8::GRAPH_MAX_LINKS);
$historyNodesListed = array_flip($history['nodes']);
$historyFieldsOk = true;
foreach ($history['links'] as $link) {
    if ($link['src'] === '0' || !isset($historyNodesListed[$link['src']])) {
        $historyFieldsOk = false;
    }
}
nt_check('T6 - chaque lien de l\'historique référence des nœuds listés', $historyFieldsOk);

$historyLayout = $computeLayout->invoke($app, $history);
$historyPng = $paintGraph->invoke($app, $history, $historyLayout, 'h');
nt_check('T6 - signature PNG de l\'historique',
    strncmp($historyPng, "\x89PNG\r\n\x1a\n", 8) === 0);
$historyInfo = getimagesizefromstring($historyPng);
nt_check('T6 - image de l\'historique décodable sans GD', $historyInfo !== false);
nt_check_same('T6 - dimensions de l\'historique cohérentes',
    $historyLayout['size'] + App8::GRAPH_NODE_DIAMETER, $historyInfo[0] ?? 0);

// ---------------------------------------------------------------------------
// T5 - Affichage complet de la page
// ---------------------------------------------------------------------------

// Le harnais ne charge pas la librairie procédurale du bootstrap, dont
// _htmlTop() a besoin. Pose des équivalents minimaux pour l'affichage.
if (!function_exists('Nebule\\Bootstrap\\ent_getFullName')) {
    eval('namespace Nebule\\Bootstrap; function ent_getFullName(string $nid): string { return $nid; }');
}
$GLOBALS['nebuleServerEntity'] = $ghost;

ob_start();
ob_start();
$app->display();
$html = (string)ob_get_clean();
while (ob_get_level() > 0) {
    ob_end_clean();
}
nt_check('T5 - la page contient une image', str_contains($html, '<img'));
nt_check('T5 - l\'image référence l\'objet stocké',
    str_contains($html, 'src="o/' . $oid . '"'));

nt_finish();
