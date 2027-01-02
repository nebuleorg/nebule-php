<?php
declare(strict_types=1);

/*
 * Tests du stockage disque - lib_nebule/102_io_disk.php
 *
 * Toutes les écritures se font sur l'instance jetable du harnais (copie de
 * test_instance/ dans /tmp), jamais sur l'instance de référence.
 *
 * Couverture :
 *   T1 - initialisation : chemins /l et /o, localisation, répertoires ;
 *   T2 - aller-retour liens : setBlockLink / getBlockLinks / checkLinkPresent,
 *        dédoublonnage, rejets (NID invalide, lien vide) ;
 *   T3 - mode RO : écriture refusée quand un dossier est inaccessible ;
 *   T4 - aller-retour objets : setObject / getObject / checkObjectPresent,
 *        taille max, absence d'écrasement, unsetObject ;
 *   T5 - liens dissimulés : l'ancienne API (clef de transcodage, fichiers
 *        {EID}-{SIGNER}, getObfuscatedLinks) est retirée ;
 *   T6 - liens de type 'c' : refus de l'OID en deux parts, aller-retour
 *        d'un registre c sur un NID simple ;
 *   T7 - lecture : getList, checkLinksRead/Write, checkObjectsRead/Write,
 *        getInstanceEntityID.
 *
 * Exécution : php tests/102_io_disk/test_io_disk.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\ioDisk;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();

/**
 * Fabrique une instance ioDisk prête à l'emploi, comme le fait io() en
 * production : constructeur, environnement, initialisation.
 */
function nt_new_iodisk(nebule $nebuleInstance): ioDisk
{
    $io = new ioDisk($nebuleInstance);
    $io->setEnvironmentLibrary($nebuleInstance);
    $io->initialisation();
    return $io;
}

$io = nt_new_iodisk($nebuleInstance);

$oidLinks = str_repeat('aa', 32) . '.sha2.256';
$oidObjects = str_repeat('bb', 32) . '.sha2.256';
$oidUnknown = str_repeat('ee', 32) . '.sha2.256';
$oidBad = 'zz';
$nidSign = str_repeat('11', 32) . '.sha2.256';
$nidDest = str_repeat('22', 32) . '.sha2.256';

// ---------------------------------------------------------------------------
// T1 - Initialisation et chemins
// ---------------------------------------------------------------------------

nt_check_same('T1 - liens rangés dans /l', 'l', $io->getLinksFolder());
nt_check_same('T1 - objets rangés dans /o', 'o', $io->getObjectsFolder());
nt_check_same('T1 - localisation', 'file://', $io->getLocation());
nt_check('T1 - répertoire des liens présent', $io->checkLinksDirectory());
nt_check('T1 - répertoire des objets présent', $io->checkObjectsDirectory());
nt_check_same('T1 - mode RW sur instance inscriptible', 'RW', $io->getMode());

// ---------------------------------------------------------------------------
// T2 - Aller-retour bloc de liens
// ---------------------------------------------------------------------------

$link1 = nt_build_raw_bloc_link('20260101000000');
$link2 = nt_build_raw_bloc_link('20260102000000');

nt_check('T2 - setBlockLink refuse un OID qui n\'est pas un NID',
    !$io->setBlockLink($oidBad, $link1));

$linkEmpty = '';
nt_check('T2 - setBlockLink refuse un lien vide',
    !$io->setBlockLink($oidLinks, $linkEmpty));

nt_check('T2 - setBlockLink écrit le premier lien', $io->setBlockLink($oidLinks, $link1));
nt_check('T2 - le fichier l/{OID} existe', file_exists('l/' . $oidLinks));
nt_check('T2 - checkLinkPresent voit le fichier', $io->checkLinkPresent($oidLinks));
nt_check_same('T2 - getBlockLinks rend le lien avec sa fin de ligne',
    array($link1 . "\n"), $io->getBlockLinks($oidLinks));

nt_check('T2 - setBlockLink re-écrit le même lien (dédoublonnage)',
    $io->setBlockLink($oidLinks, $link1));
nt_check_same('T2 - le lien identique n\'est pas dupliqué',
    array($link1 . "\n"), $io->getBlockLinks($oidLinks));

nt_check('T2 - setBlockLink écrit un second lien distinct',
    $io->setBlockLink($oidLinks, $link2));
nt_check_same('T2 - getBlockLinks rend les deux liens dans l\'ordre d\'écriture',
    array($link1 . "\n", $link2 . "\n"), $io->getBlockLinks($oidLinks));

nt_check_same('T2 - getBlockLinks sur un OID sans fichier rend un tableau vide',
    array(), $io->getBlockLinks($oidUnknown));
nt_check('T2 - getBlockLinks refuse un OID qui n\'est pas un NID',
    $io->getBlockLinks('zz') === array());
nt_check('T2 - checkLinkPresent refuse un OID qui n\'est pas un NID',
    !$io->checkLinkPresent('zz'));
nt_check('T2 - checkLinkPresent faux sur un OID sans fichier',
    !$io->checkLinkPresent($oidUnknown));

// ---------------------------------------------------------------------------
// T3 - Mode RO : écriture refusée
// ---------------------------------------------------------------------------

$ioRO = new ioDisk($nebuleInstance);
$ioRO->setEnvironmentLibrary($nebuleInstance);
$ioRO->initialisation();
// Dossier de liens inexistant : l'écriture de test échoue, le mode tombe à RO.
$ioRO->setLinksFolder('l_inaccessible');

nt_check_same('T3 - mode RO quand le dossier des liens est inaccessible',
    'RO', $ioRO->getMode());
$linkRO = nt_build_raw_bloc_link('20260103000000');
$dataRO = 'donnees';
nt_check('T3 - setBlockLink refusé en mode RO',
    !$ioRO->setBlockLink($oidLinks, $linkRO));
nt_check('T3 - setObject refusé en mode RO',
    !$ioRO->setObject($oidObjects, $dataRO));
nt_check('T3 - aucun fichier de lien écrit par l\'instance RO',
    !file_exists('l_inaccessible/' . $oidLinks));

// ---------------------------------------------------------------------------
// T4 - Aller-retour objet
// ---------------------------------------------------------------------------

$data = 'Bienvenue dans le projet nebule.';

nt_check('T4 - setObject refuse un OID qui n\'est pas un NID',
    !$io->setObject($oidBad, $data));

nt_check('T4 - setObject écrit l\'objet', $io->setObject($oidObjects, $data));
nt_check('T4 - le fichier o/{OID} existe', file_exists('o/' . $oidObjects));
nt_check('T4 - checkObjectPresent voit le fichier', $io->checkObjectPresent($oidObjects));
nt_check_same('T4 - getObject rend les données écrites', $data, $io->getObject($oidObjects));

$dataOther = 'autres donnees';
nt_check('T4 - setObject sur un objet existant rend vrai (aucun écrasement)',
    $io->setObject($oidObjects, $dataOther));
nt_check_same('T4 - le contenu initial est conservé',
    $data, $io->getObject($oidObjects));

nt_check_same('T4 - getObject respecte la taille maximale demandée',
    substr($data, 0, 5), $io->getObject($oidObjects, 5));
nt_check_same('T4 - getObject sur un OID sans fichier rend faux',
    false, $io->getObject($oidUnknown));
nt_check('T4 - getObject refuse un OID qui n\'est pas un NID',
    $io->getObject('zz') === false);

nt_check('T4 - unsetObject supprime l\'objet', $io->unsetObject($oidObjects));
nt_check_same('T4 - l\'objet n\'est plus lisible', false, $io->getObject($oidObjects));
nt_check('T4 - checkObjectPresent faux après suppression',
    !$io->checkObjectPresent($oidObjects));
nt_check('T4 - unsetObject sur un objet absent rend vrai', $io->unsetObject($oidObjects));
nt_check('T4 - unsetObject refuse un OID qui n\'est pas un NID',
    !$io->unsetObject('zz'));

// ---------------------------------------------------------------------------
// T5 - Liens dissimulés : l'ancienne API est retirée
// ---------------------------------------------------------------------------

// La dissimulation des liens repose désormais sur des marques de type 'c'
// stockées comme des liens normaux, cf LSD. L'ancien mécanisme — clef de
// transcodage des noms de fichiers, fichiers {EID}-{SIGNER}, lecture dédiée —
// est retiré de l'interface d'entrées/sorties.
nt_check('T5 - plus de lecture dédiée aux liens dissimulés',
    !method_exists($io, 'getObfuscatedLinks'));
nt_check('T5 - plus de clef de transcodage posable',
    !method_exists($io, 'setFilesTranscodeKey'));
nt_check('T5 - plus de clef de transcodage supprimable',
    !method_exists($io, 'unsetFilesTranscodeKey'));

// ---------------------------------------------------------------------------
// T6 - Liens de type 'c' : stockage comme un lien normal
// ---------------------------------------------------------------------------

// Une marque de dissimulation vit dans le fichier de liens du node marqué :
// un NID simple, jamais un OID en deux parts « NID-NID ».
$linkC = 'nebule:link/2:0'
    . '_0>20260107000000/c>' . $nidSign . '>' . $nidDest
    . '_' . $nidSign . '>00ff';

$oidCouple = $nidSign . '-' . $nidDest;
nt_check('T6 - setBlockLink refuse un OID en deux parts',
    !$io->setBlockLink($oidCouple, $linkC));
nt_check('T6 - aucun fichier {NID}-{NID} créé',
    !file_exists('l/' . $oidCouple));

$nidMarked = str_repeat('77', 32) . '.sha2.256';
nt_check('T6 - setBlockLink écrit un registre c sur un NID simple',
    $io->setBlockLink($nidMarked, $linkC));
nt_check('T6 - le bloc au registre c est relu tel quel',
    in_array($linkC . "\n", $io->getBlockLinks($nidMarked), true));

// ---------------------------------------------------------------------------
// T7 - Points de lecture
// ---------------------------------------------------------------------------

$list = $io->getList();
nt_check('T7 - getList contient le fichier de liens écrit', in_array($oidLinks, $list, true));
nt_check('T7 - getList ne contient pas les entrées . et ..',
    !in_array('.', $list, true) && !in_array('..', $list, true));

// Le puppetmaster est configuré par le fichier /c de l'instance de test et
// ses fichiers existent déjà dans l/ et o/ : la lecture est possible d'emblée.
$puppetmaster = $nebuleInstance->getConfigurationInstance()->getOptionAsString('puppetmaster');
nt_check('T7 - le fichier puppetmaster de liens existe dans l/',
    file_exists('l/' . $puppetmaster));
nt_check('T7 - checkLinksRead vrai (fichier puppetmaster présent)',
    $io->checkLinksRead());
nt_check('T7 - checkObjectsRead vrai (fichier puppetmaster présent)',
    $io->checkObjectsRead());
nt_check('T7 - checkLinksWrite vrai', $io->checkLinksWrite());
nt_check('T7 - checkObjectsWrite vrai', $io->checkObjectsWrite());

$eidLocal = str_repeat('99', 32) . '.sha2.256';
file_put_contents('e', $eidLocal);
nt_check_same('T7 - getInstanceEntityID rend le contenu du fichier /e',
    $eidLocal, $io->getInstanceEntityID());
nt_check('T7 - le fichier puppetmaster de test est bien dans l\'instance jetable',
    str_starts_with(getcwd(), sys_get_temp_dir()));

nt_finish();
