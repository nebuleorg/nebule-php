<?php
declare(strict_types=1);

/*
 * Harnais de test de la librairie orientée objet nebule (lib_nebule/).
 *
 * Ce fichier est chargé par chaque script de test (tests/.../test_*.php) :
 *
 *     require_once __DIR__ . '/../harness.php';
 *     nt_init();
 *     // ... assertions avec nt_check() ...
 *     nt_finish();
 *
 * Rôle du harnais :
 *   - fournir les variables globales normalement posées par bootstrap.php ;
 *   - charger la librairie lib_nebule/ dans l'ordre des numéros de fichiers,
 *     avec la règle 802_app_preload en dernier (AppPreload étend App0) ;
 *   - travailler sur une copie jetable de test_instance/ dans un répertoire
 *     temporaire, pour ne jamais modifier l'instance de référence ;
 *   - offrir des fonctions d'assertion et des fabriques de liens de test.
 *
 * Les tests vivent hors de lib_nebule/ et applications/ : ils ne sont jamais
 * assemblés dans lib_nebule.php et n'ont aucun impact sur les hashs du build.
 *
 * Code retour d'un test : 0 si tout passe, 1 si un échec, 2 sur erreur interne.
 */

use Nebule\Library\Functions;
use Nebule\Library\nebule;

// État partagé du harnais (compteurs, instance temporaire, pile de captures).
$GLOBALS['NT'] = array(
    'init' => false,
    'pass' => 0,
    'fail' => 0,
    'tmpInstanceDir' => '',
    'warningStack' => array(),
);

/**
 * Retourne le répertoire racine du projet nebule-php.
 */
function nt_repo_dir(): string
{
    return dirname(__DIR__);
}

/**
 * Initialise l'environnement de test : erreurs, globales, instance jetable,
 * chargement de la librairie. Idempotent.
 */
function nt_init(): void
{
    nt_init_environment();
    nt_load_library_sources();
}

/**
 * Prépare l'environnement de test sans charger la librairie :
 * politique d'erreurs, globales du bootstrap, copie jetable de test_instance/
 * dans un répertoire temporaire. Idempotent.
 *
 * Les tests qui chargent la librairie par un autre moyen (tests de démarrage
 * sur la librairie assemblée) n'appellent que cette fonction.
 */
function nt_init_environment(): void
{
    if ($GLOBALS['NT']['init'])
        return;
    $GLOBALS['NT']['init'] = true;

    // Même politique d'erreurs que bootstrap : la librairie émet des
    // avertissements et des notices non bloquants en usage normal.
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

    // Globales normalement fournies par le bootstrap.
    $GLOBALS['metrologyStartTime'] = microtime(true);
    $GLOBALS['codeBranchNID'] = 'test';
    $GLOBALS['bootstrapLibraryIID'] = '';
    $GLOBALS['bootstrapLibraryOID'] = '';
    $GLOBALS['bootstrapLibrarySID'] = '';

    // Instance jetable : copie de test_instance/ dans un répertoire temporaire.
    $tmp = sys_get_temp_dir() . '/nebule-test-' . getmypid() . '-' . substr(md5((string)mt_rand()), 0, 8);
    nt_recursive_copy(nt_repo_dir() . '/test_instance', $tmp);
    $GLOBALS['NT']['tmpInstanceDir'] = $tmp;
    register_shutdown_function('nt_shutdown_cleanup');
    chdir($tmp);
}

/**
 * Charge la librairie par les sources lib_nebule/, triée par numéro de
 * fichier. La règle 802_app_preload en dernier est propre aux sources :
 * le build assemble dans l'ordre du shell et le test de démarrage couvre
 * le cas de l'assemblé.
 */
function nt_load_library_sources(): void
{
    $files = glob(nt_repo_dir() . '/lib_nebule/*.php');
    usort($files, function ($a, $b): int {
        return (int)basename($a) <=> (int)basename($b);
    });
    // 802_app_preload doit suivre les 81x car AppPreload étend App0.
    $preload = preg_grep('/802_app_preload/', $files);
    $files = array_merge(array_diff($files, $preload), array_values($preload));
    foreach ($files as $file)
        require_once $file;
}

/**
 * Fabrique une instance nebule complète sur l'instance jetable.
 * L'instance posée dans la globale $nebuleInstance est celle de la classe.
 */
function nt_new_nebule(): nebule
{
    return new nebule();
}

/**
 * Fabrique une instance de Functions avec son environnement posé.
 */
function nt_new_functions(nebule $nebuleInstance): Functions
{
    $functions = new Functions($nebuleInstance);
    $functions->setEnvironmentLibrary($nebuleInstance);
    return $functions;
}

/**
 * Fabrique un bloc de liens brut avec une date (chr) donnée.
 * BH = nebule:link/2:0 ; BL = 0>date/f>NID>NID>NID ; BS = signature factice.
 * La signature invalide suffit : les liens sont créés lors du parse du BL.
 */
function nt_build_raw_bloc_link(string $chr): string
{
    $nid1 = str_repeat('11', 32) . '.sha2.256';
    $nid2 = str_repeat('22', 32) . '.sha2.256';
    $nid3 = str_repeat('33', 32) . '.sha2.256';
    return 'nebule:link/2:0'
        . '_0>' . $chr
        . '/f>' . $nid1 . '>' . $nid2 . '>' . $nid3
        . '_' . $nid1 . '>00ff';
}

/**
 * Crée un lien depuis un bloc de liens brut à la date donnée.
 * Aborted (exit 2) si le bloc ne produit pas exactement un seul lien.
 *
 * @return \Nebule\Library\LinkRegister
 */
function nt_build_link(nebule $nebuleInstance, string $chr)
{
    $blocLink = new \Nebule\Library\BlocLink($nebuleInstance, nt_build_raw_bloc_link($chr));
    $links = $blocLink->getLinks();
    if (count($links) !== 1) {
        nt_abort("le bloc à la date $chr n'a pas produit un seul lien.");
    }
    return $links[0];
}

/**
 * Assertion : enregistre un PASS si la condition est vraie, un FAIL sinon.
 */
function nt_check(string $label, bool $condition): void
{
    if ($condition) {
        $GLOBALS['NT']['pass']++;
        echo "PASS : $label\n";
    } else {
        $GLOBALS['NT']['fail']++;
        echo "FAIL : $label\n";
    }
}

/**
 * Assertion d'égalité stricte (===).
 */
function nt_check_same(string $label, $expected, $actual): void
{
    nt_check($label . ' [' . var_export($actual, true) . ' attendu ' . var_export($expected, true) . ']', $expected === $actual);
}

/**
 * Démarre la capture des erreurs PHP (avertissements, notices...) émises
 * après l'appel. Les erreurs capturées n'apparaissent plus sur la sortie.
 */
function nt_capture_warnings_start(): void
{
    $GLOBALS['NT']['warningStack'][] = array();
    set_error_handler(function (int $errno, string $errstr): bool {
        $stack = &$GLOBALS['NT']['warningStack'];
        $stack[count($stack) - 1][] = $errstr;
        return true;
    });
}

/**
 * Arrête la dernière capture démarrée et rend la liste des messages capturés.
 *
 * @return array
 */
function nt_capture_warnings_stop(): array
{
    if (count($GLOBALS['NT']['warningStack']) === 0) {
        nt_abort('nt_capture_warnings_stop() sans nt_capture_warnings_start().');
    }
    restore_error_handler();
    return array_pop($GLOBALS['NT']['warningStack']);
}

/**
 * Termine le test : affiche le bilan et rend le code retour au shell.
 * Un test sans aucune assertion est un échec.
 */
function nt_finish(): never
{
    if ($GLOBALS['NT']['fail'] > 0) {
        echo "\n" . $GLOBALS['NT']['fail'] . " test(s) en échec.\n";
        exit(1);
    }
    if ($GLOBALS['NT']['pass'] === 0) {
        echo "\nAucune assertion exécutée : le test est considéré en échec.\n";
        exit(1);
    }
    echo "\nTous les tests passent (" . $GLOBALS['NT']['pass'] . " assertions).\n";
    exit(0);
}

/**
 * Interrompt le test sur erreur interne du harnais ou de la fabrique.
 */
function nt_abort(string $message): never
{
    fwrite(STDERR, "ERREUR : $message\n");
    exit(2);
}

/**
 * Copie récursive d'un répertoire.
 */
function nt_recursive_copy(string $src, string $dst): void
{
    if (!is_dir($dst))
        mkdir($dst, 0777, true);
    $dir = opendir($src);
    while (($entry = readdir($dir)) !== false) {
        if ($entry === '.' || $entry === '..')
            continue;
        $s = $src . '/' . $entry;
        $d = $dst . '/' . $entry;
        if (is_dir($s))
            nt_recursive_copy($s, $d);
        else
            copy($s, $d);
    }
    closedir($dir);
}

/**
 * Suppression récursive d'un répertoire.
 */
function nt_recursive_delete(string $dir): void
{
    if (!is_dir($dir))
        return;
    foreach (scandir($dir) as $entry) {
        if ($entry === '.' || $entry === '..')
            continue;
        $path = $dir . '/' . $entry;
        if (is_dir($path) && !is_link($path))
            nt_recursive_delete($path);
        else
            unlink($path);
    }
    rmdir($dir);
}

/**
 * Nettoyage à l'arrêt : supprime l'instance jetable, uniquement si elle est
 * bien dans le répertoire temporaire du système.
 */
function nt_shutdown_cleanup(): void
{
    $tmp = $GLOBALS['NT']['tmpInstanceDir'];
    if ($tmp !== '' && str_starts_with($tmp, sys_get_temp_dir() . '/'))
        nt_recursive_delete($tmp);
}
