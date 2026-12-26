<?php
declare(strict_types=1);

/*
 * Test de démarrage (smoke test) sur la librairie assemblée.
 *
 * Le build (prep_loop_code_master_php.sh) assemble lib_nebule.php en
 * concaténant toutes les sources lib_nebule/*.php dans l'ordre du shell :
 * chaque source sans ses 3 premières lignes (<?php, declare, namespace) et
 * sans les lignes 'use'. Le fichier produit est ensuite déplacé vers l'espace
 * code-master, il n'est donc pas disponible ici en permanence.
 *
 * Ce test réplique la recette d'assemblage à l'identique dans l'instance
 * jetable, charge ce fichier à la place des sources, puis démarre nebule
 * dessus. Il valide le point qui n'est couvert par aucun autre test : la
 * librairie assemblée se charge et démarre.
 *
 * Couverture :
 *   T1 - assemblage : fichier produit, taille, classes attendues déclarées ;
 *   T2 - chargement : include sans erreur ni avertissement ;
 *   T3 - démarrage : instanciation de nebule, services présents, mode RW,
 *        lecture de la configuration ;
 *   T4 - bout en bout : lecture des liens de l'entité fantôme (getIsEntity)
 *        avec la librairie assemblée.
 *
 * Exécution : php tests/900_bootstrap/test_bootstrap_smoke.php
 */

require_once __DIR__ . '/../harness.php';

nt_init_environment();

// Les sorties du test (PASS...) ne doivent pas précéder le démarrage de
// nebule : session_start() s'en plaindrait ("headers already sent"). Le
// tampon est vidé à la fin du script, au moment de l'affichage du bilan.
ob_start();

// ---------------------------------------------------------------------------
// T1 - Assemblage de la librairie, recette du build
// ---------------------------------------------------------------------------

$assembledFile = $GLOBALS['NT']['tmpInstanceDir'] . '/lib_nebule_assembled.php';
$handle = fopen($assembledFile, 'w');
fwrite($handle, "<?php\ndeclare(strict_types=1);\nnamespace Nebule\\Library;\n");

// Ordre du shell glob du build : tri lexicographique sur les noms de fichiers.
$files = glob(nt_repo_dir() . '/lib_nebule/*.php');
sort($files, SORT_STRING);

foreach ($files as $file) {
    $lines = file($file);
    fwrite($handle, "\n// =======================================================================\n");
    fwrite($handle, '// ' . basename($file) . "\n");
    // tail +4 : saute les 3 premières lignes (<?php, declare, namespace).
    for ($i = 3; $i < count($lines); $i++) {
        $line = $lines[$i];
        if (str_starts_with($line, 'use Nebule\\Library')
            || str_starts_with($line, 'use Nebule\\Application')
            || str_contains($line, '/** @noinspection ')
        ) {
            continue;
        }
        fwrite($handle, $line);
    }
}
fclose($handle);

nt_check('T1 - la librairie assemblée a une taille plausible',
    filesize($assembledFile) > 500000);

// ---------------------------------------------------------------------------
// T2 - Chargement de la librairie assemblée
// ---------------------------------------------------------------------------

nt_capture_warnings_start();
require_once $assembledFile;
$loadWarnings = nt_capture_warnings_stop();

nt_check_same('T2 - chargement sans avertissement', array(), $loadWarnings);

$expectedClasses = array(
    'Nebule\Library\nebule',
    'Nebule\Library\Functions',
    'Nebule\Library\Configuration',
    'Nebule\Library\ioDisk',
    'Nebule\Library\Node',
    'Nebule\Library\Entity',
    'Nebule\Library\LinkRegister',
    'Nebule\Library\Social',
    'Nebule\Library\App0',
    'Nebule\Library\AppPreload',
    'Nebule\Library\Module',
);
foreach ($expectedClasses as $class) {
    nt_check("T2 - la classe $class est déclarée", class_exists($class, false));
}

// ---------------------------------------------------------------------------
// T3 - Démarrage de nebule sur l'instance jetable
// ---------------------------------------------------------------------------

nt_capture_warnings_start();
$nebuleInstance = new \Nebule\Library\nebule();
$bootWarnings = nt_capture_warnings_stop();

nt_check('T3 - nebule démarre sans fatale', $nebuleInstance instanceof \Nebule\Library\nebule);
foreach ($bootWarnings as $warning) {
    echo "     (avertissement au démarrage) : $warning\n";
}

nt_check('T3 - instance io présente', $nebuleInstance->getIoInstance() !== null);
nt_check_same('T3 - localisation disque', 'file://', $nebuleInstance->getIoInstance()->getLocation());
nt_check_same('T3 - mode lecture-écriture sur l\'instance jetable',
    'RW', $nebuleInstance->getIoInstance()->getMode());
nt_check('T3 - instance de configuration présente',
    $nebuleInstance->getConfigurationInstance() !== null);
$socialDefaultProperty = new ReflectionProperty(\Nebule\Library\Social::class, '_defaultInstance');
$socialDefaultProperty->setAccessible(true);
nt_check_same('T3 - la classe sociale par défaut est authority',
    \Nebule\Library\SocialAuthority::class,
    get_class($socialDefaultProperty->getValue($nebuleInstance->getSocialInstance())));
nt_check('T3 - instance d\'autorités présente',
    $nebuleInstance->getAuthoritiesInstance() !== null);

// ---------------------------------------------------------------------------
// T4 - Bout en bout : lecture des liens de l'entité fantôme
// ---------------------------------------------------------------------------

$ghostEID = $nebuleInstance->getEntitiesInstance()->getGhostEntityEID();
nt_check('T4 - l\'entité fantôme a un EID valide',
    \Nebule\Library\Node::checkNID($ghostEID));

$ghostEntity = $nebuleInstance->getCacheInstance()->newEntity($ghostEID);
nt_check('T4 - l\'entité fantôme est reconnue comme entité via la librairie assemblée',
    $ghostEntity->getIsEntity());
nt_check('T4 - l\'entité fantôme a des liens lisibles',
    $ghostEntity->checkObjectHaveLinks());

nt_finish();
