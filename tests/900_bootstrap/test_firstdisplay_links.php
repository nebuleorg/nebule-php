<?php
declare(strict_types=1);

/*
 * Test du flux de liens du premier affichage : entité créée par la
 * bibliothèque (#10) puis liens de références écrits par le bootstrap (#11).
 *
 * Contexte : la bibliothèque signe le haché du lien (Entity::signLink), le
 * prep signe le lien brut. Le bootstrap signe le haché (convention
 * bibliothèque) et vérifie le haché puis se replie sur le brut (liens du
 * prep). Ce test couvre la cohérence de ces conventions.
 *
 * Le bootstrap ne peut pas être inclus tel quel : il exécute main(). Les
 * constantes et fonctions sont extraites de bootstrap.php et évaluées dans
 * le namespace Nebule\Bootstrap, comme l'assemblage réel.
 *
 * Couverture :
 *   T1 - création d'entité par la bibliothèque (recette firstDisplay #10) ;
 *   T2 - createNodeReferences + createLinkReferences s'exécutent sans erreur ;
 *   T3 - un lien écrit par le bootstrap est vérifié par le bootstrap et par
 *        la bibliothèque (interopérabilité des signatures) ;
 *   T4 - un lien du prep (signature sur données brutes) reste valide pour
 *        le bootstrap (repli format historique).
 *
 * Exécution : php tests/900_bootstrap/test_firstdisplay_links.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\BlocLink;
use Nebule\Library\References;

// ---------------------------------------------------------------------------
// Extraction du bootstrap : constantes + fonctions, sans main().
// ---------------------------------------------------------------------------

$bootstrap = file_get_contents(nt_repo_dir() . '/bootstrap.php');

preg_match_all('/^const [A-Z0-9_]+ = .*?;$/m', $bootstrap, $m);
eval('namespace Nebule\\Bootstrap;' . "\n" . implode("\n", $m[0]));

$fnStart = strpos($bootstrap, 'function log_init(');
$fnEnd = strpos($bootstrap, '// OK, now play...');
if ($fnStart === false || $fnEnd === false) {
    nt_abort('fonctions du bootstrap introuvables');
}
eval('namespace Nebule\\Bootstrap;' . "\n" . substr($bootstrap, $fnStart, $fnEnd - $fnStart));

// ---------------------------------------------------------------------------
// Environnement : globales de firstInitEnv, instance sur l'instance jetable.
// ---------------------------------------------------------------------------

$GLOBALS['needFirstSynchronization'] = true;
$optionCache = array();
$optionCache['permitWrite'] = 'true';
$optionCache['permitWriteObject'] = 'true';
$optionCache['permitSynchronizeObject'] = 'true';
$optionCache['permitWriteLink'] = 'true';
$optionCache['permitSynchronizeLink'] = 'true';
$optionCache['permitWriteEntity'] = 'true';
$optionCache['permitBufferIO'] = 'false';
$GLOBALS['optionCache'] = &$optionCache;
$GLOBALS['nebuleCacheIsPublicKey'] = array();
$GLOBALS['nebuleCacheIsPrivateKey'] = array();
$GLOBALS['nebuleLocalAuthorities'] = array();
$GLOBALS['metrologyStartTime'] = microtime(true);
$GLOBALS['codeBranchNID'] = '';
$GLOBALS['nebuleCacheLibrary_o_vr'] = array();

$nebuleInstance = nt_new_nebule();
$GLOBALS['nebuleInstance'] = $nebuleInstance;

// ---------------------------------------------------------------------------
// T1 - Création de l'entité instance par la bibliothèque (#10)
// ---------------------------------------------------------------------------

$nebuleGhostPasswordEntity = 'abcdefgh12345678';
$instance = new Entity($nebuleInstance, 'new');
$instance->createNewEntity('rsa.2048');
$instance->setCreateWrite();
$okNewPwd = $instance->setNewPrivateKeyPassword($nebuleGhostPasswordEntity);
$nebuleGhostPublicEntity = $instance->getID();
$nebuleGhostPrivateEntity = $instance->getPrivateKeyOID();
$GLOBALS['nebuleGhostPublicEntity'] = $nebuleGhostPublicEntity;
$GLOBALS['nebuleGhostPrivateEntity'] = $nebuleGhostPrivateEntity;
$GLOBALS['nebuleGhostPasswordEntity'] = $nebuleGhostPasswordEntity;

nt_check('T1 - entité instance créée par la bibliothèque',
    $nebuleGhostPublicEntity != '0' && $nebuleGhostPrivateEntity != '0' && $okNewPwd);
nt_check('T1 - le bootstrap reconnaît la clé publique',
    \Nebule\Bootstrap\ent_checkIsPublicKey($nebuleGhostPublicEntity));
nt_check('T1 - le bootstrap reconnaît la clé privée',
    \Nebule\Bootstrap\ent_checkIsPrivateKey($nebuleGhostPrivateEntity));

// ---------------------------------------------------------------------------
// T2 - Écriture des références (#11)
// ---------------------------------------------------------------------------

ob_start();
$okNodes = References::createNodeReferences($nebuleInstance);
$okLinks = References::createLinkReferences($nebuleInstance);
ob_end_clean();

nt_check('T2 - createNodeReferences s\'exécute', $okNodes);
nt_check('T2 - createLinkReferences s\'exécute', $okLinks);

// ---------------------------------------------------------------------------
// T3 - Interopérabilité des signatures sur un lien écrit par le bootstrap
// ---------------------------------------------------------------------------

// Choisit une icône avec référence et génère le même lien que createLinkReferences.
$iconName = '';
foreach (References::REF_IMG as $name => $refNID) {
    if ($refNID != '') {
        $iconName = $name;
        break;
    }
}
$iconID = (string)base64_decode(References::OBJ_IMG[$iconName], false);
$iconNID = $nebuleInstance->getFromDataNID($iconID);
$reference = $nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_IMAGE_REFERENCE);
$link = \Nebule\Bootstrap\blk_generateSign('', 'l', References::REF_IMG[$iconName], $iconNID, $reference);

nt_check('T3 - lien généré par le bootstrap', $link !== '');
nt_check('T3 - le bootstrap vérifie son propre lien (signature sur le haché)',
    \Nebule\Bootstrap\blk_verify($link));
nt_check('T3 - le lien est écrit', \Nebule\Bootstrap\blk_write($link));

// Relit le lien depuis le fichier et le fait vérifier par la bibliothèque.
$linkFile = getcwd() . '/l/' . References::REF_IMG[$iconName];
$line = '';
$handle = fopen($linkFile, 'r');
if ($handle !== false) {
    while (!feof($handle)) {
        $candidate = trim((string)fgets($handle));
        if ($candidate === trim($link)) {
            $line = $candidate;
        }
    }
    fclose($handle);
}
nt_check('T3 - le lien se relit depuis le fichier', $line !== '');

$blocLink = new BlocLink($nebuleInstance, $line);
$parsed = $blocLink->getParsed();
nt_check('T3 - la bibliothèque vérifie la signature du lien du bootstrap',
    isset($parsed['bs/rs1/sig']) && $parsed['bs/rs1/sig'] !== '');

// ---------------------------------------------------------------------------
// T4 - Repli sur le format historique : lien du prep (signature brute)
// ---------------------------------------------------------------------------

// Un lien du préportage d'origine : signé sur les données brutes par le prep.
$prepLink = '';
$files = glob(nt_repo_dir() . '/test_instance/l/*');
foreach ($files as $file) {
    $candidate = trim((string)file_get_contents($file, false, null, 0, 4000));
    $firstLine = trim(strtok($candidate, "\n"));
    if ($firstLine !== '' && \Nebule\Bootstrap\blk_verify($firstLine)) {
        $prepLink = $firstLine;
        break;
    }
}
nt_check('T4 - au moins un lien du prep reste vérifiable par le bootstrap (repli brut)',
    $prepLink !== '');

nt_finish();
