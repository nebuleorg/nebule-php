<?php
declare(strict_types=1);

/*
 * Tests de l'option permitCheckSignOnlyOnWrite (vérification des signatures
 * à l'écriture seule) - lib_nebule/005_configuration.php, 501_bloclink.php et
 * bootstrap.php (blk_checkBS/blk_checkRS/blk_checkSIG/blk_write).
 *
 * L'option permitCheckSignOnVerify reste le maître : à faux, rien n'est
 * vérifié nulle part. À vrai avec permitCheckSignOnlyOnWrite à vrai, la
 * lecture des liens locaux ne vérifie que la structure (le stockage local
 * est réputé sain : tout lien écrit l'a été après vérification complète),
 * et l'écriture force la vérification cryptographique complète : un bloc
 * mal signé n'entre jamais dans les fichiers de liens.
 *
 * Couverture POO (501_bloclink.php, instance jetable du harnais) :
 *   T1 - défaut : un bloc à signature forgée mais structurellement valide
 *        est refusé à la lecture (vérification complète comme avant) ;
 *   T2 - mode écriture seule : le même bloc est accepté comme valide à la
 *        lecture (allègence assumée de la lecture) ;
 *   T3 - mode écriture seule : write() refuse le bloc forgé (porte forcée) ;
 *   T4 - mode écriture seule : write() refuse un bloc signé d'une entité
 *        réelle avec une signature invalide ;
 *   T5 - mode écriture seule : write() accepte un bloc correctement signé
 *        et l'écrit dans les fichiers de liens ;
 *   T6 - maître coupé : write() accepte le bloc forgé, comportement du
 *        permitCheckSignOnVerify = faux inchangé.
 *
 * Couverture procédurale (bootstrap.php, fonctions extraites par bornage) :
 *   P1 - défaut : blk_checkBS tente la vérification cryptographique ;
 *   P2 - mode écriture seule : blk_checkBS ne tente pas la vérification ;
 *   P3 - mode écriture seule + forçage : blk_checkBS la tente ;
 *   P4 - maître coupé + forçage : aucune vérification tentée ;
 *   P5 - forçage avec vérification réussie : blk_checkBS accepte.
 *
 * Exécution : php tests/501_bloclink/test_check_sign_only_on_write.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\BlocLink;
use Nebule\Library\Entity;
use Nebule\Library\nebule;

/**
 * Ajoute des options dans le fichier de configuration de l'instance jetable.
 * Le parseur s'arrête à la première ligne trouvée : n'ajouter ici que des
 * options absentes des lignes précédentes du fichier.
 */
function tcsow_add_config(array $options): void
{
    $lines = '';
    foreach ($options as $name => $value) {
        $lines .= $name . ' = ' . $value . "\n";
    }
    file_put_contents($GLOBALS['NT']['tmpInstanceDir'] . '/c', $lines, FILE_APPEND);
}

/**
 * Fabrique un bloc de liens brut signé par $eid avec $sig.
 * La structure du BS est valide pour des $sig au format hexa.algo.taille
 * suffisamment longs, ce qui isole les tests de la seule vérification
 * cryptographique.
 */
function tcsow_build_raw(string $eid, string $sig): string
{
    $nidA = str_repeat('aa', 32) . '.sha2.256';
    $nidB = str_repeat('bb', 32) . '.sha2.256';
    return 'nebule:link/2:0'
        . '_0>020260101000000/l>' . $nidA . '>' . $nidB
        . '_' . $eid . '>' . $sig;
}

$fakeEID = str_repeat('cc', 32) . '.sha2.256';
$fakeSig = str_repeat('ab', 64) . '.sha2.256';

// -------------------------------------------------------------------------------------------
// POO - lib_nebule/501_bloclink.php
// -------------------------------------------------------------------------------------------

$raw = tcsow_build_raw($fakeEID, $fakeSig);

// T1 - Défaut : signature forgée refusée à la lecture.
$nebuleInstance = nt_new_nebule();
$bloc = new BlocLink($nebuleInstance, $raw);
nt_check('T1 - défaut : structure du bloc forgé valide',
    $bloc->getValidStructure() === true);
nt_check('T1 - défaut : signature forgée non vérifiée à la lecture, bloc invalide',
    $bloc->getValid() === false);

// T2 - Mode écriture seule : le même bloc est valide à la lecture.
tcsow_add_config(array('permitCheckSignOnlyOnWrite' => 'true'));
$nebuleInstance = nt_new_nebule();
nt_check('T2 - option lue depuis la configuration de l\'instance',
    $nebuleInstance->getConfigurationInstance()->getOptionAsBoolean('permitCheckSignOnlyOnWrite') === true);
$bloc = new BlocLink($nebuleInstance, $raw);
nt_check('T2 - lecture allégée : le bloc forgé est accepté comme valide',
    $bloc->getValid() === true);

// T3 - Mode écriture seule : write() refuse le bloc forgé.
nt_check('T3 - write() refuse le bloc forgé (clé du signataire absente)',
    $bloc->write() === false);

// T4 - Mode écriture seule : bloc signé d'une entité réelle, signature invalide.
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('ed25519.256');
$entity->setCreateWrite();
$eid = $entity->getID();
nt_check('T4 - entité de test créée', $eid !== '0' && $eid !== '');
$rawForged = tcsow_build_raw($eid, $fakeSig);
$blocForged = new BlocLink($nebuleInstance, $rawForged);
nt_check('T4 - lecture allégée : le bloc forgé sur l\'entité réelle est valide',
    $blocForged->getValid() === true);
nt_check('T4 - write() refuse la signature invalide d\'une entité réelle',
    $blocForged->write() === false);

// T5 - Mode écriture seule : bloc correctement signé, écriture acceptée.
$entity->setNewPrivateKeyPassword('motdepasse-t5');
nt_check('T5 - entité déverrouillée', $entity->getIsUnlocked());
$blocSigned = new BlocLink($nebuleInstance, 'new');
nt_check('T5 - registre de lien ajouté',
    $blocSigned->addLink('l>' . str_repeat('aa', 32) . '.sha2.256>' . str_repeat('bb', 32) . '.sha2.256'));
nt_check('T5 - write() (via signWrite) accepte le bloc correctement signé',
    $blocSigned->signWrite($entity));
nt_check('T5 - le bloc signé est bien passé par la porte de write()',
    $blocSigned->getSigned() && $blocSigned->getValid());
nt_check('T5 - le lien est écrit dans les fichiers de liens',
    $nebuleInstance->getIoInstance()->checkLinkPresent(str_repeat('aa', 32) . '.sha2.256'));

// T6 - Maître coupé : aucune vérification nulle part, comportement inchangé.
tcsow_add_config(array('permitCheckSignOnVerify' => 'false'));
$nebuleInstance = nt_new_nebule();
$bloc = new BlocLink($nebuleInstance, $raw);
nt_check('T6 - lecture : bloc forgé valide sans aucune vérification',
    $bloc->getValid() === true);
nt_check('T6 - write() accepte le bloc forgé, maître coupé',
    $bloc->write() === true);

// -------------------------------------------------------------------------------------------
// Procédural - bootstrap.php : extraction de la chaîne de vérification BS.
// -------------------------------------------------------------------------------------------

$bootstrap = file_get_contents(nt_repo_dir() . '/bootstrap.php');

// Constantes nécessaires à blk_checkBS/blk_checkRS/blk_checkSIG.
$constStart = strpos($bootstrap, 'const LIB_NID_MIN_HASH_SIZE');
$constEnd = strpos($bootstrap, 'const LIB_FIRST_GENERATED_NAME_SIZE');
if ($constStart === false || $constEnd === false || $constEnd <= $constStart) {
    nt_abort('constantes introuvables dans bootstrap.php');
}
eval(substr($bootstrap, $constStart, $constEnd - $constStart));

// Extraction d'une fonction du bootstrap jusqu'au docblock suivant.
function tcsow_extract_function(string $bootstrap, string $name): string
{
    $start = strpos($bootstrap, 'function ' . $name);
    if ($start === false) {
        nt_abort("fonction $name introuvable dans bootstrap.php");
    }
    $end = strpos($bootstrap, '/**', $start);
    if ($end === false) {
        nt_abort("fin de la fonction $name introuvable dans bootstrap.php");
    }
    return substr($bootstrap, $start, $end - $start);
}

eval(tcsow_extract_function($bootstrap, 'blk_checkBS'));
eval(tcsow_extract_function($bootstrap, 'blk_checkRS'));
eval(tcsow_extract_function($bootstrap, 'blk_checkSIG'));

// Stubs des dépendances des fonctions extraites.
$GLOBALS['TCSOW'] = array(
    'options' => array(),
    'verifyCalls' => 0,
    'verifyResult' => false,
);
function log_add(string $message, string $level = '', string $function = '', string $id = ''): void {}
function lib_getOptionAsBool(string $name): bool {
    return $GLOBALS['TCSOW']['options'][$name] ?? false;
}
function nod_checkNID(string $nid, bool $withPrefix = true): bool {
    return true;
}
function obj_checkContent(string $nid): bool {
    return true;
}
function crypto_getDataHash(string $data, string $algo = 'sha2.256'): string {
    return 'hash';
}
function crypto_asymmetricVerify(string $sign, string $data, string $nid, string $algo = ''): bool {
    $GLOBALS['TCSOW']['verifyCalls']++;
    return $GLOBALS['TCSOW']['verifyResult'];
}

$bh = 'nebule:link/2:0';
$bl = '0>020260101000000/l>' . str_repeat('aa', 32) . '.sha2.256>' . str_repeat('bb', 32) . '.sha2.256';
$bs = $fakeEID . '>' . $fakeSig;

// P1 - Défaut : la vérification cryptographique est tentée et échoue.
$GLOBALS['TCSOW']['options'] = array('permitCheckSignOnVerify' => true);
$GLOBALS['TCSOW']['verifyCalls'] = 0;
nt_check('P1 - défaut : blk_checkBS refuse la signature invalide',
    blk_checkBS($bh, $bl, $bs) === false);
nt_check('P1 - défaut : la vérification cryptographique a été tentée',
    $GLOBALS['TCSOW']['verifyCalls'] >= 1);

// P2 - Mode écriture seule : pas de vérification à la lecture.
$GLOBALS['TCSOW']['options'] = array('permitCheckSignOnVerify' => true, 'permitCheckSignOnlyOnWrite' => true);
$GLOBALS['TCSOW']['verifyCalls'] = 0;
nt_check('P2 - écriture seule : blk_checkBS accepte à la lecture',
    blk_checkBS($bh, $bl, $bs) === true);
nt_check('P2 - écriture seule : aucune vérification cryptographique à la lecture',
    $GLOBALS['TCSOW']['verifyCalls'] === 0);

// P3 - Mode écriture seule + forçage : la vérification est tentée.
$GLOBALS['TCSOW']['verifyCalls'] = 0;
nt_check('P3 - écriture seule + forçage : blk_checkBS refuse la signature invalide',
    blk_checkBS($bh, $bl, $bs, true) === false);
nt_check('P3 - écriture seule + forçage : la vérification a été tentée',
    $GLOBALS['TCSOW']['verifyCalls'] >= 1);

// P4 - Maître coupé : aucune vérification, même forcée.
$GLOBALS['TCSOW']['options'] = array('permitCheckSignOnVerify' => false, 'permitCheckSignOnlyOnWrite' => true);
$GLOBALS['TCSOW']['verifyCalls'] = 0;
nt_check('P4 - maître coupé + forçage : blk_checkBS accepte',
    blk_checkBS($bh, $bl, $bs, true) === true);
nt_check('P4 - maître coupé + forçage : aucune vérification tentée',
    $GLOBALS['TCSOW']['verifyCalls'] === 0);

// P5 - Forçage avec vérification réussie : accepté.
$GLOBALS['TCSOW']['options'] = array('permitCheckSignOnVerify' => true, 'permitCheckSignOnlyOnWrite' => true);
$GLOBALS['TCSOW']['verifyCalls'] = 0;
$GLOBALS['TCSOW']['verifyResult'] = true;
nt_check('P5 - écriture seule + forçage : blk_checkBS accepte la signature valide',
    blk_checkBS($bh, $bl, $bs, true) === true);
nt_check('P5 - écriture seule + forçage : la vérification a été tentée',
    $GLOBALS['TCSOW']['verifyCalls'] === 1);

nt_finish();
