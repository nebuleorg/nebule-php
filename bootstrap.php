<?php
declare(strict_types=1);
namespace Nebule\Bootstrap;
use Nebule\Library\Cache;
use Nebule\Library\Crypto;
use Nebule\Library\io;
use Nebule\Library\nebule;
use Nebule\Library\References;

#use Random\RandomException;

const BOOTSTRAP_NAME = 'bootstrap';
const BOOTSTRAP_SURNAME = 'nebule/bootstrap';
const BOOTSTRAP_AUTHOR = 'Project nebule';
const BOOTSTRAP_VERSION = '020261228';
const BOOTSTRAP_LICENCE = 'GNU GPL v3 2010-2026';
const BOOTSTRAP_WEBSITE = 'www.nebule.org';
const BOOTSTRAP_CODING = 'application/x-httpd-php';
const BOOTSTRAP_FUNCTION_VERSION = '020261212';
// ------------------------------------------------------------------------------------------



/*
|------------------------------------------------------------------------------------------------------------------------------------------------------
| /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING /// WARNING ///
|------------------------------------------------------------------------------------------------------------------------------------------------------
|
|  [DE] Jede Änderung dieses Codes führt zu einer Änderung seines Fingerabdrucks und führt daher automatisch zu seiner Ungültigkeit!
|  [EN] Any modification of this code will result in a modification of its hash digest and will therefore automatically result in its invalidation!
|  [ES] Cualquier cambio en el código causarán un cambio en su presencia y por lo tanto lugar automáticamente a su anulación!
|  [FR] Toute modification de ce code entraînera une modification de son empreinte et entraînera donc automatiquement son invalidation !
|  [IT] Ogni modifica di questo codice comporterà una modifica della sua impronta e quindi ne causerà automaticamente l'invalidazione!
|  [PL] Każda modyfikacja tego kodu spowoduje zmianę jego odcisku i automatycznie doprowadzi do jego unieważnienia!
|  [UA] Будь-яка модифікація цього коду призведе до зміни його відбитку пальця і, відповідно, автоматично призведе до його анулювання!
|
|------------------------------------------------------------------------------------------------------------------------------------------------------
*/



/*
 * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
 *   License as published by the Free Software Foundation, either version 3 of the License or (at your option) any
 *   later version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
 *   warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
 *   details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 *   See at the end of the file. If not, see https://www.gnu.org/licenses/.
 */



/*
 ==/ Table /===============================================================================
 PART1: Initialization of the bootstrap environment.
 PART2: Procedural PHP library for nebule (Lib PP) restricted for bootstrap usage.
 PART3: Manage PHP session and arguments.
 PART4: Find and load the object-oriented PHP library for nebule (Lib POO).
 PART5: Manage and display breaking bootstrap on problem or user ask.
 PART6: First synchronization of code and environment.
 PART7: Main display router.
 ------------------------------------------------------------------------------------------
*/



const PHP_VERSION_MINIMUM = '8.3.0';
if (version_compare(PHP_VERSION,PHP_VERSION_MINIMUM, '<')) {
    exit('Found PHP version ' . PHP_VERSION . ', need >= ' . PHP_VERSION_MINIMUM);
}



// Disable display until routing choice have been made.
ob_start();



/*
 *
 *
 *
 *

 ==/ 1 /===================================================================================
 PART1 - Initialization of the bootstrap environment.

 This part includes all default values for the procedural library (Lib PP).
 ------------------------------------------------------------------------------------------
 */

// Logs setting and initializing.
try {
    /** @noinspection PhpUnusedLocalVariableInspection */
    $loggerSessionID = bin2hex(random_bytes(6));
} catch (\Throwable $e) {
    /** @noinspection PhpUnusedLocalVariableInspection */
    $loggerSessionID = '0123456789ab';
}
$metrologyStartTime = (float)microtime(true);
$permitLogsOnDebugFile = false;

function log_init(string $name): void {
    global $loggerSessionID;
    openlog($name . '/' . $loggerSessionID, LOG_NDELAY, LOG_USER);
}

function log_reopen(string $name): void {
    closelog();
    log_init($name);
}

function log_initDebugFile(): void {
    global $metrologyStartTime, $permitLogsOnDebugFile;
    syslog(LOG_INFO, 'LogT=0.000000 LogT0=' . $metrologyStartTime . ' LogL="info" LogI="76941959" LogM="start ' . BOOTSTRAP_NAME . ' ' . date(DATE_ATOM) . '"');

    if (file_exists(LIB_LOCAL_OBJECTS_FOLDER . '/' . LIB_LOCAL_DEBUG_FILE)
        && !filter_has_var(INPUT_GET, LIB_ARG_INLINE_DISPLAY)
        //&& !filter_has_var(INPUT_POST, LIB_ARG_INLINE_DISPLAY)
    ) {
        unlink(LIB_LOCAL_OBJECTS_FOLDER . '/' . LIB_LOCAL_DEBUG_FILE);
    }

    if (lib_getOptionAsBool('permitLogsOnDebugFile'))
    {
        file_put_contents(LIB_LOCAL_OBJECTS_FOLDER . '/' . LIB_LOCAL_DEBUG_FILE, 'LogT=0.000000 LogT0=' . $metrologyStartTime . ' LogL="info" LogI="76941959" LogM="start ' . BOOTSTRAP_NAME . ' ' . date(DATE_ATOM) . "\"\n", FILE_APPEND);
        syslog(LOG_INFO, 'LogT=0.000000 LogL="info" LogI="50615f80" LogM="create debug file ' . LIB_LOCAL_OBJECTS_FOLDER . '/' . LIB_LOCAL_DEBUG_FILE . '"');
        $permitLogsOnDebugFile = true;
    }
}

function log_add(string $message, string $level = 'msg', string $function = '', string $id = '00000000'): void {
    global $metrologyStartTime, $permitLogsOnDebugFile;
    $timestamp = sprintf('%01.6f', microtime(true) - $metrologyStartTime);
    if ($level !== 'debug') {
        syslog(LOG_INFO, 'LogT=' . $timestamp . ' LogL="' . $level . '" LogI="' . $id . '" LogF="' . $function . '" LogM="' . $message . '"');
    }

    if ($permitLogsOnDebugFile) {
        file_put_contents(LIB_LOCAL_OBJECTS_FOLDER . '/' . LIB_LOCAL_DEBUG_FILE, 'LogT=' . $timestamp . ' LogL="' . $level . '" LogI="' . $id . '" LogF="' . $function . '" LogM="' . $message . "\"\n", FILE_APPEND);
    }
}


// Initialize logs.
log_init(BOOTSTRAP_NAME);



// ------------------------------------------------------------------------------------------
// Name of bootstrap file used by web server.
const BOOTSTRAP_FILE_NAME = 'index.php';

// FIXME to remove when all OK
// 1: old system
// 2: new system
const DEBUG_CRYPTO_SYSTEM = 1;

/**
 * Instance de la bibliothèque nebule en PHP orienté objet.
 *
 * @var nebule $nebuleInstance
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleInstance = null;

/**
 * Variable de raison d'interruption de chargement du bootstrap.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapBreak = array();

/**
 * Variable de détection de l'affichage inserré en ligne.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapInlineDisplay = false;

/**
 * Activation d'un nettoyage de session général.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapFlush = false;

/**
 * Activation d'une mise à jour des instances de bibliothèque et d'application.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapUpdate = false;

/**
 * ID of the last signer find on a link search by reference (app).
 * @noinspection PhpUnusedLocalVariableInspection
 */
$lastReferenceSID = '';

/**
 * ID (Intermediate) of the bootstrap.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapCodeIID = '';

/**
 * ID of the branch of the bootstrap.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapCodeBID = '';

/**
 * ID of the signer for the bootstrap.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapCodeSID = '';

/**
 * ID (Intermediate) de la bibliothèque mémorisée dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapLibraryIID = '';

/**
 * ID du code de la bibliothèque mémorisé dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapLibraryOID = '';

/**
 * ID of the signer for the library.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapLibrarySID = '';

/**
 * Instance non désérialisée de la bibliothèque mémorisée dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapLibraryState = array();

/**
 * ID of the signer of the application.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapApplicationSID = '';

/**
 * Instance non désérialisée de l'application mémorisée dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapApplicationInstanceSleep = '';

/**
 * Is the application have already been preloaded and on PHP session.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapApplicationInstancePreloaded = false;

/**
 * Instance non désérialisée des actions de l'application mémorisée dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapApplicationActionInstanceSleep = '';

/**
 * Instance non désérialisée des traductions de l'application mémorisée dans la session PHP.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapApplicationTranslateInstanceSleep = '';

/**
 * Demande de changement d'application.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$bootstrapSwitchApplication = '';

/**
 * Instance de l'application.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$applicationInstance = null;

/**
 * Name space of the application.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$applicationNameSpace = '';


/*
 *
 *
 *
 *

 ==/ 2 /===================================================================================
 PART2 : Procedural PHP library for nebule (Lib PP).

 This part is a self powered minimal library to manage links and objects.
 With this library, the bootstrap can find securely the up-to-date full library.
 ------------------------------------------------------------------------------------------
 */

const LIB_LINK_VERSION = '2:0';
const LIB_DEFAULT_PUPPETMASTER_EID = 'f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256';
const LIB_DEFAULT_PUPPETMASTER_LOCATION = 'http' . '://' . 'puppetmaster.nebule.org';
const LIB_RID_SECURITY_AUTHORITY = 'a4b210d4fb820a5b715509e501e36873eb9e27dca1dd591a98a5fc264fd2238adf4b489d.none.288';
const LIB_RID_CODE_AUTHORITY = '2b9dd679451eaca14a50e7a65352f959fc3ad55efc572dcd009c526bc01ab3fe304d8e69.none.288';
const LIB_RID_TIME_AUTHORITY = 'bab7966fd5b483f9556ac34e4fac9f778d0014149f196236064931378785d81cae5e7a6e.none.288';
const LIB_RID_DIRECTORY_AUTHORITY = '0a4c1e7930a65672379616a2637b84542049b416053ac0d9345300189791f7f8e05f3ed4.none.288';
const LIB_RID_CODE_BRANCH = '50e1d0348892e7b8a555301983bccdb8a07871843ed8f392d539d3d90f37ea8c2a54d72a.none.288';
const LIB_RID_INTERFACE_BOOTSTRAP = 'fc9bb365082ea3a3c8e8e9692815553ad9a70632fe12e9b6d54c8ae5e20959ce94fbb64f.none.288';
const LIB_RID_INTERFACE_LIBRARY = '780c5e2767e15ad2a92d663cf4fb0841f31fd302ea0fa97a53bfd1038a0f1c130010e15c.none.288';
const LIB_RID_INTERFACE_APPLICATIONS = '4046edc20127dfa1d99f645a7a4ca3db42e94feffa151319c406269bd6ede981c32b96e2.none.288';
const LIB_RID_INTERFACE_APPLICATIONS_DIRECT = 'f202ca455549a1ddd553251f9c1df49ec6541c3412e52ed5f2ce2adfd772d07d0bfc2d28.none.288';
const LIB_RID_INTERFACE_APPLICATIONS_ACTIVE = 'ae2b0dd506026c59b27ae93ef2d1ead7a2c893d2662d360c3937b699428010538b5c0af9.none.288';
const LIB_REF_CODE_ALGO = 'sha2.256';
const LIB_REF_DANGER = 'nebule/danger';
const LIB_LOCAL_ENVIRONMENT_FILE = 'c';
const LIB_LOCAL_ENTITY_FILE = 'e';
const LIB_LOCAL_LINKS_FOLDER = 'l';
const LIB_LOCAL_OBJECTS_FOLDER = 'o';
const LIB_LOCAL_HISTORY_FILE = 'h';
const LIB_LOCAL_DEBUG_FILE = 'debug';
const LIB_NID_MIN_HASH_SIZE = 64;
const LIB_NID_MIN_NONE_SIZE = 8;
const LIB_NID_MAX_HASH_SIZE = 8192;
const LIB_NID_MIN_ALGO_SIZE = 2;
const LIB_NID_MAX_ALGO_SIZE = 12;
// Tailles maximales des parties d'un lien, alignées sur la bibliothèque
// (blocLink). Préparent le support des signatures PQC : jusqu'à 99712
// caractères hexadécimaux pour slhdsa.256f.
const LIB_NID_MAX_SIG_SIZE = 102400;
const LIB_LINK_MAX_BL_SIZE = 16384;
const LIB_LINK_MAX_BS_SIZE = 102400;
const LIB_LINK_MAX_RL_SIZE = 4096;
const LIB_LINK_MAX_RS_SIZE = 102400;
const LIB_LINK_MAX_SIZE = LIB_LINK_MAX_BL_SIZE + LIB_LINK_MAX_BS_SIZE + 64;
// Plafond mémoire (octets) du cache par requête des fichiers de liens lus.
const LIB_CACHE_READ_MAX_BYTES = 33554432;
// Bibliothèques cryptographiques détectables et encapsulation des clés
// sodium 'sod1.<algo>.<mode>.<hex>' (mêmes formats que la bibliothèque).
const LIB_CRYPTO_LIBRARY_OPENSSL = 'openssl';
const LIB_CRYPTO_LIBRARY_SODIUM = 'sodium';
const LIB_CRYPTO_KEY_PREFIX = 'sod1.';
const LIB_CRYPTO_ALGORITHM_ED25519 = 'ed25519.256';
const LIB_CRYPTO_KEY_MODE_PUB = 'pub';
const LIB_CRYPTO_KEY_MODE_RAW = 'raw';
const LIB_CRYPTO_KEY_MODE_WRAPPED = 'wrapped';
// Encapsulation des clés PQC 'pqc1.<algo>.<mode>.<matériau>' (même format
// que la bibliothèque, cf. CryptoPqc). Le préfixe est neutre : l'algo est
// canonique au sens du registre ('slhdsa.sha2.192s'), indépendant du
// driver qui sert l'opération. Le bootstrap ne fait que vérifier des
// signatures PQC (puppetmaster) : seules les clés publiques en mode 'pub'
// y sont traitées, la signature reste ed25519.
const LIB_CRYPTO_PQC_KEY_PREFIX = 'pqc1.';
const LIB_CRYPTO_PQC_KEY_MODE_PUB = 'pub';
const LIB_CRYPTO_PQC_KEY_MODE_PEM = 'pem';
const LIB_CRYPTO_PQC_KEY_MODE_PEMENC = 'pemenc';
const LIB_CRYPTO_PQC_KEY_MODE_RAW = 'raw';
const LIB_CRYPTO_PQC_KEY_MODE_WRAPPED = 'wrapped';
// Vecteur de sonde PQC : clé publique SLH-DSA-SHA2-192s de référence,
// données et signature valides, générés une fois par 'openssl genpkey' et
// 'openssl pkeyutl'. Matériel public uniquement. Il sert à sonder, une
// fois par requête et sans générer de clé, le chemin de vérification
// utilisable : natif via l'extension PHP openssl (PHP 8.6+ avec OpenSSL
// 3.5+ ; en 8.4/8.5 l'extension refuse tout digest pour ces clés), puis
// repli sur le binaire openssl (>= 3.5) par pkeyutl -rawin.
const LIB_CRYPTO_PQC_PROBE_DATA = 'nebule-pqc-probe-v1';
const LIB_CRYPTO_PQC_PROBE_PUBLIC_KEY = '-----BEGIN PUBLIC KEY-----
MEAwCwYJYIZIAWUDBAMWAzEAgVZPvs/QZvZVchqRRn48gFhAXa/V3N/j5pZk0ovW
jvSpdCZe3S55FyLcaArWtwZA
-----END PUBLIC KEY-----';
const LIB_CRYPTO_PQC_PROBE_SIGNATURE = '278b37cb5df14ff86337b9097af1bb1fdfb417553785d8971f3aa450cbcb2318559d3eabb1a7d75db01278711b810445e9f6fd73a37fb7021c3d94d64dd04bcc7293ec8191ad6e7da6701edbd7deb545fbd9be427e930ee0e5c778307a1c3b5a994983d01f183a91dfa7634131cef4cbd13000b0aa6b048db68df55d1225b7ce3aafd1723a7acc01558b0b317f920d27415cf5ac9f4c46534d74613d8bfd9704ae0900474ea5cfae52663c3bf94f6024f5b27a2d07198da1fc7d8a580f45c4fd928152e6dcc54383ddfa1f4113ee6a87a35ee6e1cb3b295cebd734e05d7228a1be86d2e1e5a88a2029c43f3d1cf51ceca54863239e2498a469ba1566c8de815d833c50f5c84e87379983aec12665b51b4b05a7b4e0aa042c79ee1eaafc5f2cba929ac0a5cc630cab95397f7a49819ea2c90765c07199d5d1c9a439effac9ec15e07fcdbc2a9041207e8b16516192bfa5e96066e9e479a3a961a87a21dddabd807498f803c54e80ac9a087491c54790caf630b2d6aea3da9800cbca5ed6f3745498b6c83fcbf0ba64b2c2e528753b69ab423e7627f87ebe9805ce26166a43763f4b834f4c7ad9f8bbd4e82f2f3e39605ff2f8a3b1c9df5f11cce8070b0bdc17495e57d7190be3ef18070db93924b79e437fffee8845e8c8eb1603a614d4d4df381931724676bdd8693f58507f76013b239ad01c08a555ac3e1985b96b26c440b6c6b2f8de78b2e79db0dab94a11101e498ef22fce7598da20e54269bf08efebc47130003350ab7fb6114d693fbffdc5943628ea23d3d3a23749eee977270ff1cc6ac8d2349587b762990754c11e01c473260526bb0836f5c4017293045ed2969971e50a04f1df3857b8deeed73a8ed97a046c6082dfc0625d93c8061db76784392efc7a6e88ca819937749489710a95690e14303bd8b6d1bc418c5094a4cb1f30b6c4323cb68ed3fb5900406d0cd39057a751e254a719193a7b89e4dbcd910b803314720f5c3fb50cd96717df48ab7cff06238b921906f75c3326dd242962a0e6fe31688079e8619d4fd481b34b284c789d3871e43ac5c475c68f571e8f080ba6028356005d1f69c2ceea806a43ae0e765c69f1d132346b5ae7a89fb029e664ef7ae1dd3158df37784de8e38bdaaf64e136210f77899a819ccdce1b61eb37bfd09a1b90302d2a808f7e80e16085c9755bf0a082f384144af76c727d4eb4aaf9e3ba74aad3e445512e6c9d1188f6b1dc15ee37acd60321c45505ae0cc3c7b68b7edd34ee11e264638f7a8ebd43b8e9ac1be421a5c8826cde089e8e5853945e8be3423b0470661b030ab766f21c88ca497f9ad65640bb5f1ae65130b8789e555e5831bc0ff4cdb36d27dc48095d8c134626bab21aeeb60f7f211dfc844f7dfdb7c6905dff8feba613144b8b86e1c5f1a897f65432f0a9488627849d1d572d87ebc365b9bbd2dfbe8f4773b02f4fe4fd6350904696338ba007f2667e0f973fbcb0ce6ab4e84dc5996a8eb6f5f4740167899efc39b9b86594276d51233478941a69454b19c2982e583d20c5cbd70327683be8117d7882e5f777815936ad2875ba3a9bf30feb4f18be1ad112d6787f7ac3b81d1e299e7e298bc9e37e44bffd8bb8dc2c6ddaf910ec33a7f631cc81b5f85d54951b11be5650bf18fb607a56f09e1c079deeb59aca119dc81346a3b869667a2aeeb7953b462667a01336c57fa17b5a2440a5a8e6650fb0c27d789a55f9329e910b8c96f6c36914f02e01bf0af9d9c9e9d1cd7fa79ca78b0e57987105214de3ccab0e808554826fc82964d5de6b0c0792c6c06c106159f791578d10de4fc454257f590c08735b11045b69e76826f14cd79d4dc24c2c781c29b680e14de4c762d96bed91a21a6a778897c764df02d27f32f16ce9323714763b1aeb2233df73f311de1a722b5463fa774894890a8805e1410f2140be06bc299e4f10a22e7d7d3608986dc0d970516ca6ed2e674a12f28609e7dd45eaf594ba9af6572591bd0dbd2dc37305051d511658d00269d7ba4f2504888e9184493f7cb7dc158fe4231432f2d650717fc4e8863ed58d128f5c2aa27f65c311c73449efca6c6053025cafc250ae94f59cd21e89d80da520585565d860a9f44b71f07977455580d73867e72c14f05e1d8f0015ea30a16320a8e3edd64718177460ea2d73b37064e4c731cdcc0c98bd58a6a052e11faa1dcab870e8e4149486ca464d02c73efc15737d084f89177102c46167389399839b48c9fc6c6a167b9dff7d4892e45ed94cb810d2aa166a57898102f951479c998defd2745d7759668afa8c874c9b50a01d5c3bc68401977def74ec194f695bf8ce2e4353ec6e46316b64438a79fe18083240a61862a3a23265604011c1b30d06219bfe558540c746f3bf853d2303466f272cdb552528928b4913ba3953534f9162df5c8b0cf3986085b7badf9ee2e4776673062a4e1badc87d995b6661dd87fc40a94f3a071bde61186b2bca431ae6f9d500a27a8c1bd83c1faab5dbb24812bc3caf47693d49bdf29797b25a76d1d3ced58d76788f570319f290bfb47d13182efe96378207d470684a5cecef5af79628c39ebf5da586880921add5390c16ee4e2e2348305398da64b28257fcdb85174af57b7353778274111348357bbc170e3d95417b953301880a3880c997e9fb411f189a826038319eec0fff71e989ccd01c77a8a966cf8c0cc2d6327b9ca152ea1ada44379fdf0e3c1a1c449904c28142c9a59c1d7452453630216cf8ea083bd46ec3d28412328cbab9e1762197f87cf643314729a0dcb30e2a9c0f4ea3e4571e83b0fb3516ed6955ea805f3443f3081ed68004d981d808fe5dd0fa3bfe09f3c2b8dbc88685afe3f1655309706a663ea34b725dbfb52a2b17e9ac7350d659948e143b17803f3d885404c9a289e96eb4afeb88ebc58f7e4566fb5003f0d3f2cc499b923f394404d08495194cd4c45e5277bb8e2d439a8447a530a5154413568485b5bb7f1fbd3b524901cf829c373f7bdc85bd3d4805a327337797fd4045b9a70407672f9ffc827f71930e854b3b52c3e417e6b7d0378af9c7878b76763b7b4724b5de42929d9cd12f66a12448c9ec68f5d81cc1248aebaaf71aba98e876df0d54ee769984c83c47dd37a168d55058392d3ba3b3201d914fcbbaf7c4c27a6e48d606a5e3d2463030e71772e0ac50a35e7d9502266b648bcc41ea22791efdcedb57b832f108a3824d39b0250c77e6b96b3e4752a613427fdc3006608524eaa84d13d73dcd50205d0cbde9c5381b03681a019c9e145d963d6637c17168eac7216bbbd84432ac7ee17c1fc63834a772c864b3de51ed2aa432ebac0f2096b898873d53de3b8cab73160112d006b37b5347a5a4aef2e22c3d9276ef12fbf110b5c372b423fd74b2d2d82f3fd279f66f24ce05d4ca6f095cff4474791cce0f806751c9e61965366290d4d68160476e20cb89db21e658590cd3dab93c72b2111ffb40f6cf0ad5bb539e25750d1c0c088c11ac45e2d368c4502e3aac9cca51aeed81757eaa85fc897d1aba18c8b840660336694d4271211edb3748bef00c063b02d5c61b3b3a213a3d4b1642a700319028c0d3aa1c041586af1371d6b23d8bed54a325474ff0bcd19b5a1d44cf6e3bbfbc1cf8399da7bbe6d9c067e1bdd99382fb54fabc87e3fb9819bc9c91ccfcc4fe650664d0131e673c7421510b2df104fa93678c966e419e656f5b9c61999795eb549614b4bcc9445f9a85848e0dae660de0bd773864ad411472e6b4eca08fd91b42c29d47f659ff5570f9548b3992ef03484c3f74091034fa359615606a28fb09fc4d17c2149eda296e24411066e278ca3b68f7190c6bf2aa9e1714507da8cdd5ee277ac0c3a8331add91ef4182572edf2d0b317da99e8aa0f588c03e475ecbbd45c41966fab021430205b0cd87d2946de5215ef497d749c6a0f6dab4a3b41dfd448c1622334f03195230a73ee76b24e7ef86d07e9969dc1f573d4514764d2e791132474e57a5672aed246abb100fd876903f60f8d27d62b894a188685323c369b97dde16b48c383a7de923cf066b8dfa1eeeca02efc16bff1182166b85e01fe32a63a749889755d670aa6964b9085029cf0d36f15b5380821c5eeed70451930e0a880ba43853b7e70839ed36d208b2ffee9533fecdd67e6ad1fc48e728a6b8f344e2c39760941d34a2885d7c69d740a89263896974a4b7a01ff3968609b54e86b6f62b911f232154ea470f3105253c0ef0fc7a7cd081bc80a87beb95deeacddbb1dccd4f6758df7b022a7f830d1d9927a82514e78fb5585210dac61bd58bf5e1454cf719d0a69760efeaf215a6d1fb5c33f2e4ee589615ca075c427fd5a7033329f5c092791fcef751aa667321f3f6cc5929ce7610f56706bf2048ad51ba0a23c54f368aa12ab6d0b9f859bbb933f2f3bcbfa1c1b3913fe62505d552eb7bd96039cdc6ee37034d1a42efb57bdb4671ce5bedc1f42c8eeb4752540d2cb9ec7b4d5ee80d147cfa1720cd05d4cca85218626b0e35dda042f6f1de4e90be48b8cc332e812d6cc29e859ad8bd873fcf64f4adb5fbd388bc1dee1475c1450aa2de425548e8c1d4c6398caef0da0352b1e6158c5a294d618372b2045179ef723bd5132cef884a442d64346fc579af9cc91d352297e468e775bc99a478e5f8b47b66af14738df2c4ac7459f7e0f6a3cf8f0836097c04a80027cb1841c0e03db2934e53a9d62ffd221fe9f739ac69f502070a43ed9f474b6c0fc12fbe5733be571de5e45622f8a401a8ee1c440c5ff30e6de7f4acab529a2e6faa93f25f8ebe13d925eebdaee3d4b619201c811cff4c31669994e97e5c982863366eff62b08c46f4b5da6b3c33f052276e7e36cc5b4132fbfb12a63189185c7a4d3fef930815ed5afb420d6f44134804f12e09291b5168e104a4af1f6920c7ee59639a547fc973964a4991c53af6988d49d40ac04ce09f2dcb0261d43e928df1cf5d8884c488c9db9ade1965452d141fd04760c076df3ea440980818a0ce412f86b62a51d07283ca59dc7e94cea61be13e9567f84fd76765bf77fefea846a1a691e48fc09afeb6f412894c72fbb192899116f578c64f3db1c5da77cd4dc74e71e97129632b0b9ec42e656b60e5e7fea06a39b9ccbeb27fa36a57a654310429fdbb86aca1accfabc194ab01f9bf81b5b47fb5cbab4bc5b069b89c4028c5f4802ba3e47fe7733dc955e12d43442c541850174dc6bf1f9e1acc2a3e50fa233c144039dbfd204f190e5829ae44ddc4249f03eb74b95675f5617d7a774ba82c8c5a4d8dc15eaf4527100343804bc49b3e33adeb5ef058c56ed10e2ba259ec4c3e865cb747c2c91e23377dec67ab504b62d962786dfad9e95a9fc2edfbea422d61cdc77cd9fcae8a262a8ef8abdc5183c7e888d539f0dec7e185c598787b8a69e36dce2f5ed4d737dfb4d62a53df8f8854ed58891ada5db2801bdc2de6a24b8ace4602fd76f8c9397d26e89cda6c5cd04ccc0df75ddf946fb9a9da1821e32e85a60ad0a74fbeb87e659252898214d76817f32c942a6fbb94da7674dc69f1149072e316a1d063d7777d851b15000533c2f73ceb5a4c2f4f30be4e70961b0b121ea42aedbe85c987d8c67d7c1c0cdbe1576f64eed11349b68e87e48a40eb57cd71ca450bc1a491a6c274bc0c423df80604486a4e5442ece142972b7db373fb9673bd88e207167013674d0bfd51b207288846acf4fa368a83fa2261df0b98727f132edebe91a46f57d7ab32a91c5c9d7c91490e9bbf409dba9c1ca49286b77d97cbd3550b011774697b87ea2ef235d03edf9a6a43fd074c1db2245a4f2ea89f5b5d2b52d510f4a66a0d2dbd91d8b6420fb8df4f4e627efe28e8db9f5c9f74f15c8b30f6d0d2754f7eb9d5d8127c0dfa7e916c724b584dac79d50ca4376087bd8885458e1aa5ebb4f64979749c80d658bbf0cd769925b54ca603481c7d14a15b5367935956e2db2da68cfd7b0d87a5f450acb662942af309e38000e247eba2455f154ae1b12658380f254a0d5380ef94fd001661526b5ac2cdee2b5251c91e4818af8d77c36235d32097d9ca7b3ebb06a8b78111b0526ea795708bf6bbd1e5a8dbd0ceacaf3e95618817b5345c5fb1c73f7c5b6614c2bbaa932062ef5c92acf149099646b82537f220852e7d699c9dc7a35e8c680ec1c8a4286cc1522c54fc9e4cd46c4fa23a85fc5399901c49cc6a88e0b1e6ef7f7dd569b1d06cb89f06c65498a9e661c280966a7d46d58928236af462772b6a420b143f3a21c05504c9848c6cfb07ebcb770a2f80386b12ea9eb12b5614f25178e61a6aea88a4f76c02f4f6dcbe38c88aede4960b998fc164b5bddfcb4be4dc444a0521ff25a789550f85a23be3de94d6b074965dde9a7ebe7c676f9f5d79526704128ad9bd6bc4b55fa796ce8153b607ef7178ad19b09ac8a34449eccadbe641418d41aa33958c8398672a08666f9a30d9cf6b08f4acbdde2fbd47c6107749615e347607ee075623288bb12b47a709d69095a7928a8b55fa04ac7ad4a73f6e9bb2e0ff73f0eecc8181b8d73d2a08535d9e48d5c07863d8a3fa4bca03cd4397e982f1c0923baea7d4bc043fb5e3b5a1e23ef9f7f1e6ea7edaf9523d3c0729dc1b19c44bcc504da5341b7690293ab488d20c4865e4960d5a9f3e082ee8070985bac7dd1bfd66b617c65fdc42ddc64e93768b19699dc0941322dee009269f7ed14685439bbd4509522d44c7fb8cb5b3a996c7aeb8b1ee5ecf985552b2783fabb1eae26c0eca2ef8025d7515a29749fff36f2ec244b3ce8dd82deff3d08b04252485f69460166f15a917cbaee28394261974b0762c654e07d64bb29e04b61702d262b1cc59d2e024615622b50a539f986b0480266334ed4bbac0cd9e748dc61a615343d6f6f3202f45d2d55e26c896cdfae8f177e2ce18028c4500fb0c34fe058e9b735ffbba0139ebd8ac0411bd5ff71bffaa40d53bb98061f799128c149acae04b0acfd085c68d3fefddec02b31ed914c97628053c918385920f7d6f92673e7deaf7c9c2a4c95407d29100d559bfe395c45610b5d2c177db01b6fe71ac69813a63ba5b7852a2f018caf4c8aa81e59fd1132b82532fcb1f3bc115be79f331bd30788d2f8ee52b12414c320b8b31d1fbef8714ce18e13a87aed5a2b4dc182de4dcdcf44642da5d482c4a8320a3ec5a1f05b5387fbefc51a83a5c7ccad6577cb98705c9a58f97b9c8eacc997f7cd7456e13b803a6d74ebc789f5a6fe3aa21b5b6d6c7eb885f97e9fb8acfb6dd118ef925a81f0de678cfd74ab709a8af82c9dc0721a8075a17106e18c836db5551791a7e71e315488151e876fed8d72e95da1d18665e2accd8723923a6725578231d4d738a1e1d7e2ab5b2f44b714c2b7998488301421ffd60aefa7a46ebb912109915af33eb896b29336b57c4f7e63ccb14c3df2314ad6fc2fde54ad78195dfe9ea7cd4879206908b9249e8356912ed2bdd19e56e1ae5f5c6e67434642a20ba78551e6caa3c3c589e8e525fea32f4c80169d0e446360eb47ecb54997ae7575da4f048f9cb8bf33e408671ae8cee05187e755dc3c636a9fd6c0de4799a189fb5b79acf81cf0cfe81217127f46f90ceb7e48ff46efacc6ff7d361c7826064f82197b69d15c8f1c0740235bddaa0d8a1c32f4fd007e7c485fd41c9c08a57af6ab12d774297a095c3b15f14da08a62c9bbb623900264d2aab0d3778c74151ba804175448312385057d5240878e2461437a96257a8001e31d77c846c162d696a32782e00253d05206a4352c7433675f32421dfec4f1a15bda40f87652681be51dbdb0fe64b267c3f0641bee67b552f1bc4bbcdd2d0b5a6499f654189526fe6c35a9fe294fd7dc53c0fad3c7623d2fdea162a3861c5bfc6498e8a1d989d955f9f5412ad1fc09bf01278d10b5f2eb70fc7b86bfa01bf0d31b3ad9062063d545c06d67e6514c9e83c6570fa979cb357e520eefa5a857336c031410e55acd9351d445ed9113fa19c5f6e115671e28e06009e0acecee90ac6be1f3a311a1a85731a051c9e25d9e1e8b3e48b04b1078389202cc249ca856f6e1f72bc07c631b528e342b5b23586830954be5d4a1158fbc13af44ec3878aed1503425452c4ab5cc2acdb83eac459980eb5f036ad204399d3d38b83d560f46fbd4637c841417fe3ef1c5906bd01e7f59f54b283e3f20500f006986c09f28c36823e6d263e05a45551b09f480afffba30ed8c4b46520334f259400fbbf2f39cf244b9ee191f43ff3e4ac7f9eeac87c2d9364a3ebc2bc3a8cc2d466c5d8a1812b9e6ba9ba3bf2709a9826163eddc2e5925adafe1b267be18c8be3e07324aa5a06520cdcd00db14d81513408b38f5d2d5e15507fc9dc763926616468e9d7477811ab4af93d10608b0dfa168124d600817a9f4860b69440507cdd49ab2ec41845204274206453621c0ef4d9ccfac43155b3437ffdeddfe81687850ff9a1ec2ee66e18f601877e2e90988de23a514f71c431ae978bf2b9db29ddf16d2f98a1bb9b3fdc08af4890020ea30e1bc566b48900bcb91a653b18be9d45d2a24d273c597199e952fedb1b2e6b0eab8d14df10bf1da8c55b67b19eda186037d07951bc7d4a3edb4a9c9aaba39de141c00bdd89bf0de7b6cd070d24c731d3185e27b484516817d836fe98df669e168b40d70d4b73cdb530a9c7f90f075ad65e16241a9bba5b8cc3e6aa03b7bfd8e12eec4dfa760315e96341f8b7b293dbb5ea418adebd5565111792430af7eec479fdc80c6b553a95f0baad1ce994123c8e2eba465b89a3efd10865d96e3880c543b36ac357d6010f881115bfd2100ed545646d663383286465b194ad1560c05ff91e8a9b5de248583bf267d26e16ab7456133ddfaf51cefecb53a71bc572efa0ffcd5231e46a4f57e6bc2693282ec4cddcaff32d844aa499c3bf8af374f879f221371470a5ce02b5f1f62f587de0b8cdb3b799dfb02f4da56ce961b0266ade2797c73baffd635497c43bd19ee388d30737a112984e4c5786929919329f2bcf13c127597fdfa485920b0e896e31fa6d6113c91955a9c81e684178bb96b17e55517fe42700ddc1b3c4cc5b59e8b90611e8f1214cb55a98e2d6141ae461b9d51eeac038cc4e7e49da7245d45fc8ce3f42962dfcbd92d0267b62e5f8cda73cbdfbba75d0906c24f5bb973cfefce65b79a2273606874309c278d0b35541034178050c7b99f957f7ee60e30d03a6f39bd45dc0689a144b1209f7b8d1ce59075b0452ba00f09f21dc27d81b17d05b6bf367d89aff1ba1334c2a5629be322e508806844caa58124e840645477d9ad087d944756829f31235ab7df95e1b6fed55af122d8c32e28d4f8361e482902d38c2c316cbb40e43320f2a58995960c0e14bb04e6a0e7ab01fcd580321aaee616a9043164aa31d3d6a15fa863da31305a0a39a2d9f49ae28f54991bc47f624d5461cd4b41bed41c80ee767bea5b8f44e76a7cc86e75b826a644e53241950f4abff445593c4a4b4937a0fadb91dce0edbda2bbad996ab64ce80f02b35fe7e065ea67a5baf29db668526d49b7d77ecaaf1577426aa0622d10606221b90fd8ecc2b312595e840bee806159bc69b5d5bd5f591852e41e21f5e07ed5f0da5b4ec6a0a6610448612574d0e9d162676a6210cdcab6b10bb9b28ec7a626063ec2b87617dd17bfd59cfd1fbfbe959530d213579557f6e9d5ef675f8ae62516f111de2334bce72c579aedb7232bf45f10dce26dba6cafb5bfc6158333076788ee8ebd2e2d6f780a1157da1d3302db25b10caab3f6ac10d950050a9d28a0d14f82003c75c4e45d268535dd7908e0edfb34b128336ef081db931d740fc6e8ed6a452fd7d258cfc43af4d55c5e9b5988997ff5bedfcba734c621204e12f398f8c9ca2bf5fe3a011e90a9752c9d5172dfa3294ae6c9fe028eb146045639c13a11dfd46d4f5cd83890e90505369869f2d6f06021a9d01755fa0137d7176b1495002273e8d914540670bdbeed094a77be62c1c3cb08a50fbf9bfda8b3bc69c26517f7b5faf52ae1d9cad706d280aff82144449847d0946f767fb0035e6caecfe5cdad95d71b76b7e3e99273a6f51e8f2da4b43c733e197238d2e2dbb4d26c54c466f6d5f5fa00021778c0a83e21d0f9b6d0f82e7cda921d3c9ca2569bc55e6f9dd726879a4385cf1718aa1ad8bfcd22fb6cf183d8569a04aa2de019c15b7259da7bb6081c88a8e638d0ddcd0f05e6ac44bfe4a19b0acfb778a5f70d2f31eb680005a8434283c3d9be479d7bc9592d382a70a4852d7c2228659c9e676706b32f9a268f523aa5ee5aa905c6afba8dcd72ce9fc738cfc1bb208085b9da5a2eeec8942f9ba5ad84285a5fb276713e8a2403131174dd333c16d347ddad27f6352b99136344033f9318ccb2473dccb71005bd953b3a2fad38fea133547c4aad6a167783e301ba2d04f9fef543c20a7d4ecaf802eff2b32b451b720d4b5cb250da9d2b6b7cda94f468f4023336f94dfeb9696096214e1601c30779f576418e22c012f46de9999db9d7e8ad6c0f13d5f9db95be221d14a614de840e4ba4ba0ba78b97a45aaedaaa86d521f0eb70d95f95ada3b06df443e9718807405db8472e160fe0b5cfbdf03fdd4fa6ffd1818a8aab5a0a5e734d5de52c32d87800797c758f90894609ef570073ccf1ad10bdd6f86cf50a327cf6e026a9a9213a8cee45702f2492dd3a3db7eadea416c2dbbdad3411f5a1477fe7cefcf99fbf81eff2a7798ba3299643f01d5c093fde17a63acd15fb59af82d6ded7fc3d0de2a52675007bcd7b7e076899be69733df1705a45a55081fbab74dadb993b20b6b937f9790d7c19ea8f23f6b40459cc4303ebf4e195f0b1375149e7aa6c0b05cf379981c5525161005f0a50ce70e98269057a2577f6351142e2347d747bb4ec99ac9de2cf5e5deffb4485930600e8a398e4faba80bdb56a86b2cb2f217c6d06a3e437f828be973845a6cb70ec88dbcb2cca0f1d13345bdadb01bf5501393d021e1ce9dc0ed111ad79afb81aa1d469f65c9efce9e779feed45d34a3a6627f44f9809f14e2bb18426c577fd46584a500e1c51597343f7b5a2c3cd42ab88d3e4fde7896fa670cded35f480cd66163093da64a71539f0e4b42c5fb4d6c5e96b031c3b18f14fc3de0c605d408d194f8e2456c85c025af015b96ca0a67f54abe994d7e220cd90c84133ea0a6af1005cd7598180f5500991ec453f7bdee02547e3f9584e11cc809e28055d8fbca88590920c1e72745f9cbe8a17e133772d16b22583489528079a6f87ef86b24c51ec2efbb0823917b5de5c9d034073827bf3c464bd73a8dd8bda079fa68f80d7804fdbe26acc7a01081763ae2e0adbfb3d466265aa41a3be66e4eff7b7314541b5af263020deeea6b59da4c8275fd3d944b22528c3d07fc7ed423e1ecae228cb098b4000ccf8f06ea550bff5a60e23760f8260b55d9d52240de3720e22d97239a598c90b9f58e29e6b1d76c4eee553e7673e10184f464bb7665df6bbad81fa941a0355d4e45b845cb052b5f46274156bcf104d50627b8d12c6dc7038afe4d85be71e38ac565d5f9faf8510edf1ee8ca6a334c05c8b37b9c20f776646241718447e56d3d13380ee3c96ff2e9429ed8ebbe79e5cecde2c6fde27c689e4b93d83ed62225a4929542cbc57ad394f17977418d4966ced051e041e6c1e361d164c104d1c9f72dcd828c4abac74d5bf2db50b6b18b27df67a8a2e93fc1fb42bf3b553bfb04d7e72e143987f65337de05b798842b4241e9c93bf3c22f4fc84b3815709543a4491d2b79df7a403f391ba3384058d3c52e86df46c8382a54f651b0fb0158c81488edcc914ba58a3b9e35743932002d5230bfca01da0b24103b76d2741ee611c8b6e64d0328f8835c3a6a73ee40ccb88fece4d784e0023759fe9804a04481fce9e47d9c2e9cb1a9c0fc499fd0d3cd208dc4ae8dee0a21588022129ba5024b1bb62bc3dce386b701c478574c3349622e87f8dd95d0ae4316a53cba2a57cad2926bd2f6119faa2f319b22d18c5601a8016fdb6d02f3c39c6c18f34421fe1b6db3220ffe23f611378cc0a0a1f0b26e2eec7765041220a3a4b1b57c84df5cb4814451747e1173eb1542e508ebfc7e2d9832e556a732deb24f8d5a80c32876774b79300360299a576c40e72c1a4b360effaa31179ae97f1da34a6378b2222ac917b4f0f461e25266352096d6389b186e56509c13cbf3f5a0c19995c61d3c18c6cdb14389af2012d5af43b47dadd05eec954c8d933e5b1b2d21b6d700475ddd48bda51469899b24bde6bf7e6843c1087c2f1ee131a90d4bd033842548dba18d2e79002720a487e1edbb7bd82dc26b3d82f274a0184ecde9a9b3407fea3d12115dcb95cfdc134af7b1e7e4d219c6c3d0b94bde51eed6b593e5f9026cc7f24d784fc0527055a284ec4b35213564fb91901e0836ee96b89a41103ea69e3b996c86f786a81dbaa9ef827fb95b61c7203f80fc5273d31df3eb2970fb35468f8e546e68aa82989f1cadcea407a23318cbe9449b5776883d31c02bb2b17bcc43b1da2325797b55b12ed38101db067b30ef41e1cfb5a5967797d45fc2763e75f01814c58760df6bacfa2fd33d29143e4c4060575ca20e65daf08ed509c97da969aa0707bd3538adf89100fb143ff03de9ff77871fd75975270f30ec55481fb8aa51e1cd367591dbfb3f01e67bbc8c68e0e180b7a6fbf76c604775d3d9e95e3e023a0f2c4ac415fb995cb246d17b72d3738bfa80ad4b201dce67925767efac3af1f594a17fa717b68e79fb8782949962f293f7653057b2ac582e0ebc61d6ff364a37742433c02fae2a298bf9a5f278ceda8351954449bdca3b14206254dd30a6fdec6a951afb76151788258cc12f726f3399b96b1b47b7f9c0b2ee18e6c4fb11ac91f23d3d3c48726f64c05729d9b31b0a497463325e362286b67e058444de8b2d0a494154f6beaa86296528e9483268b207af197d53250bf4c9f802202be3244553ed5d1cd3eb84a5467ca49f4030d6db5b472c90c07d7b1d3636fe2b4d3cc79e9ad318e44fa8490cd7290fb2f041d271cf7ffc0b2d64d61f6830935271b1403757cfc94ccb287cdb84871485c721166ee1b9bce4d622cafb5a94b1ab229fe3cd41056969ab4c702f1069e34f9e40af65d6f6f179a186167d84fc6121cfc56dc8cb85980ed2e29b14b4d98e791c01bedca3060587b924968388d98c6b61ee0dba53c4acfb94ea5814d50edff9e48159385b9368cd3dcf485d9a73d4fc9e67ac314528b5bf1d3a68f0cb7757fc37084fe9348157200a344038949c9b6fd920086e2081b40afe7039db3f6c5096d89c02ff44a54a3b6d589eecbfd76461659d097069d68f8384977ba138505c6bafd29e0038b1e2919f23ea72c9917004dedfdcb86ecca1cb838699ea073c0de06e4c30e46d051c737f0cc3571caabc8aae1da6aa1ca6fe9d581ab878a0493d0dcd9af96874ed7ab8baa8cb0ebf9911da15c08276504f511795de14da34937955179d8ce1d41ea271ed0463cf860a0f96642e56d80c2d7c7ad24763a045d5e22495581fd0d267189cc6315a8615bb9f0bb8b58db132493f840ed9c5c8574b5242896d9a6b4aee8e9bc32dbfd7d868d7cbc279ae8d9887d27860f1cde5377fb60a516ce3384b53efa90de6a0de36e77048f09992584528303cfcf14db5e5d3144293ffbabe86277af50f101c5e18745073184e181f3ac450b5603323de4eb9d2253f0621463199e6aef4c81535c760295174308daaba6ab84dfa7e9ee554ba196ad8cd6aff032b016c1b288d2c1324b4c14c8f68dfedecc045a049acec8fbf530e9784fc9613dc9dd98d1a7f84fe261a3c7d083e5ee65036ca75296115198ab5b2bf0509d613f9c313f31f1fafe84597d298f7da6ff8c164b704c5c6caae46b407d17a9b4a1e7107c5c206b157161966d55a03b0ae850eae299808dce852c1db17cf0f6fae4f6180d4693e59945c9b3054c5c9fbb89a7f1def2e3c3f417decbde492199ef6b387d59008f7490224788f575033020207cd68e4f273a7549c103898efcd18ae8569459ca6a21df74006a217f7ae6a6d9d33b9892afd95e6adbad382dd0758476825e5173b6f4773e8a915e558bac82766af09f10993683bd0d6e1132c86daf04e98381ba8b6907019a5bb9d509fe629ca26e3637e7414bbcaf2d8e537ea1b41850c961d926d82f5b83ff94ca0137b9c5c8b4eba5c9cd53dc3181843a4089e47f597a73811352a0cd56b2f74edd3e48c4dc057d220772ebc76eae42520d6d6c6989f93e722f4f56c8c13b2341e41ede34c5528b7ca8de7646ca46b0387db516c5d02e8f6bc327d9d20f4ad0e10becb91f6e4f3f6935f98f0e14e479cff3858fbceab83e5ba0be83f13e078424f9bbc2f22f19f5eae96dead5629b232c41bd8b984e323623f61f373528372e22ed262d8d38bec91200c6b68bf6f71663d49a8246d351298d0a2d8aca06cb655d3ef1a12fff82f65090693ef6af14e159241a591e8adf9061336ebaeafa919c19191d21e0961cede85b2d513bf56c10745241faf9e813021485df2f35004988be72e1e7b24f7181002c647eaab866494faadc7be8a92e960a1f951289347d9273b06a637c1710b03addbf4a79a309b83b51a2ca6370f797c5b96e91958c7507b3c720f76e52a028789e08efbe8d5a01b0e6110b53748b40b80a3dc2bde561d2e2b78575080b26710b13022523e48972fab4788b70024b37708c8b23d264506ba4e6d78f84fa54ec3c98a45be88a95064b42795c1726680e7733cff533efb2947301fe8f6bc39c7669b90aa82cd0cd78e3559b2204570380a5ad3b39722acbfb5e281e9fa1b2a37ae618bfe09a8a148985c39a9d596fb766eb3790138570796b9714bf894e3990bc5b1ac6a4eed9576f65302cc23cab002f48db89b45a0cba07118e3214abd4495724997e7d5f34355872ee035c9e10b3df82d1d2a563dcf04b05d5561c8d3fab65c56ba32498592e3206088fac4480743eee1f4a7d76145f65230f5b4c9ceb49d6ab03be356679c71f6c206e26ef64125cff1518bdde852478ced465483b4c317f2219d9ca9c2989a371c9464175863344bbe79899911e87f963079a5af82bd4b1bc108785638c76434794a3cb6d718c9ab9ac57768073e9174547c949216d3115e493b967f0b7c273f779d00d5920ad83b46916377a98f5b6c82702efb9cd25687eb42d4270a8907863cfd93a85458020534a23db626c825bbc5b88cf220d67c2f44566d9e70020d2d404f48988f8771e965a5ae8e3743a4e40109c7ff25bfc242d7258ad6e372528f8b2830667e268df9efb4fb7ba23887e81e49faf89eb904d5bf09df748be31b1177e71a2e166e67298dbc80bb4d2ef199a19539a463b43ad7a83161e657def640d22e3008b8ac37465c9ac935d319e354d3b567b5d755aabb12735f1e66bec05b98a2c809432208ed0ac79e6225060c8e494e4db8dec4942576037e734223a9220a7867f5383a7f190f304ee3ce99318c1d9589a9788f17ef3ed9265e6e0f13e4545600c1072a19ef25734efb6c55eeb65c7d74c3c4598ddac7db768974fdf7592e27158cad80a9a609f3cb5a2da93ee0edf5a6542553a901f3821e243103e5c62df85c4042f5d42d058819150e6fd3eb00258b3694d9013c96a968c005a37799e22aaf8523d476355fd43248d0cd0e15c8a3242e534257ca8abc4658b589906188fb6ff8d94eb45da62bb7737e6eb44613329f171143277fff56818a48f4d0a0589c44a55ce610b8f28ed0c937aa76353aac38b09fd4a77d6e1d4825e94f150983c966ac81ffec14fa964cea3b1fa484eda6f1b9e9766fc2bac736751a7c42da36729b90eabe85e40882ebb5908e37d9cb24dcf050d856b5e2817f210c96ddf551195489ad8c197678faaff1ef8a80dfdb0fbc6c743a02680cea1ad582349fc52d88ab463bd923f97eaf3fd8560805d9ca4c97bdb1a530cb13071e1febd63f11ee7b444566e77b4f69b96f1494b7c5ec620c41a1d8858ac8fcad264b900c51ae7ab0e9dc83bd5da25c9ea1694509bc9b246163ae14fc6fb66e6b0799eeb55e0d96fb130241a9822a1bf97238380b6cacd09c9248a643925d173ff103ae764faa08d797282082dae48fc573e9ebbb48a4665db9aff8205d8117401c310fc48c7971563a0536e0a3bf56234b809aad36bacb9fea3d1adce151c896e8936f857c23fab324ae680b89693f10af1be929d54dafedabf6ef2a174fbcb548d3f233e350c20328ee49e66391729342d05d935331a79a1c748d7f9345cb0d2a3892e6929321ff4fb050ea67a9f9cc0b53630407690215487055af4030c05565beef4528afcd85d3aa7580c3183005730cc6d14ba0b1965daa47759aeb79110668c03f2cbfe544bf594f3c380d13f8bad63739ea67b8acdb242497defcbcc4b63f698d39513b6b9abf0caf58e54dfbdfdb5209a7e08398da9d91401daa112c9d6bcb8b217245b909bd9287df004b0acdcad334a901da45254fa6e8a318a1c75843720021959e0d8540f15d4f907953e98906490da7a77d99ea1dd78ba1603ccae1f71e23771ed2eb35442ac7876695d07fd75ec394f712212f95c69be5fd744481443f00472a6671d6322f5fa9920948f1a5c35883c92ee26a4aaa7cb753acaaacb7fdc95e75f5e63d6c3dec067df8774fa3826c2768c0fef01656addd59d248f0f7d6e3fa44145b28aae656176bff1bc82a30328e0522ab44da833db008ff46ff595c02b357499c94ebf19b783316fac0557ff15b2a82052601f907ca8e1edcf42d9a2d49ececfe12bcc8792868e92c21d1eb522c5eacb8e96f7d3755e34b1e8ad8eb3d05e85a71eb406440a888c35dd1b02e655814df0a733d047cabb6eeaaa27208fd9950874d673e876f8e72f9803cd1cc558e20b848ff192c4ac17fd4aa3dcd3392fdf2ce3ae8b3a1295a9b85b33841b32e9e454be7aa1bcbad9fb858c823cd9fe50ad2c330b826b7a1ebfe4e035221152306c968937a3f88f611f232a9bcfd6a515add46995dd036a6699f6f55bcec141af4844575bbd2fc18189e155efeb80b18effe4e6946f8250618a6feb6c11a1cc0e0d6d128824ba89ea134ead768d75919f23f4288b7ea6efa181d24f7a88d355898fc3a18b5e538102f00b10ef8b665fb778f1ca0b3e82bcdc651f2ffe0272693799ccc36afaca8c3db022f8e29caf3722c44f1a09b857405e8e293f35f22ff27f171fe28de6b704e8e97b584826fbc2512883324f0a6e29ae67809da6d8d692bc27e5d81165487d10a4e936338cc65abc1f64109d9225319baff3c4cdb05a6b7a4cf06e23368a2ffe87fdefb893f5c1884a12c35d4a87a51e346d3976e6f81fadfeb7aa277b7957ae9f2ab5caf9db9dc337fca9252f1378f580d714daf83295a33984d5a33a9106760bf0a0725c1d16e5973f632f25875f776572cf07611f0ac67b446cf89279058ec32f97b87a57da055fc65d0b7821c95458802a5d376109b8155943e08934eea6ad03c58bbbb7c82d07ccdacf1282a773978d50083e33f2ddbb910e7b3bb63a29f810fc02f2e4cfa8a2b1161328b6d2730dded5e0e06b4af2b6e91b45930e90cacb046163b089fd40c099edb85f4b69bb720b04c6321c2172e91f75864182e921c3f7f11ef14b7c55d2825303cb065443949491744e022ced2ea389cd3806c53671d25cf5ad654692f477d8f29579bf047706622cc315771e39221b7e90133d186074e9b1e9dd65d0fdde992e05d45503db23e9aab81cec0f5a3d8bf222ffc5ce076776910572c984a9a4cc88ab7c4940a3c7b76551d0e26c6ee92fbfeaaa168bbb57526b9c609187cde61202b31d33f4292baff21060ff5bd2b2a13cdbb42e74759d9fd8288af91845efbab7ae6b3185732623445e5cf7f53142789eb4c834b7a3a00538128ed9d5331bfd4cebee40f8fe581dc75a5b24123adb1b13fa4050246528b35bafc17f8592df447ae2b0031695806013e9a87c6df1b3fa1dadb1bb23d1c0267eb8d67c747fea2a58b8bb3a5642128bf45e002d655603def7d30f2e33a7877cc06617ab855cf9328681b86055f03a38da3d3c8933a8a12c23be5d9aa0da617e05c3db5906fc44dde68c24bc30e9267474998720278d235e1fdc810292e8d48f85826ece54f1c7abaad27578261978a8c6e73f9f16fe68739fb39eaa80513fa7846842a1f4954d48e70cfec006d5efa60135c7b0067cd7d2fac66f5816422e4167bcb91bd71056c3dee7c4d792d68beb31f714e380e0bcb08c7f73717804363fd82e926e7b26e71072d18d404fcbbbd5c04e226d41a34c1bf198b03ec9aeac5cb4b01fa3373bb07e471e646ea51a5988467b083d465c5dc7db31b1274a2884eb4c75a872a8602efee55a8fe5261c4bdab89526dbc18fb4379c8d69fabb48acb737f094a1d12088a52e0976daac66aacdf7f3dc1761d1ed48f60371448610514957a40c52d09f519816363420ad3c57eab2a5dadf24b1719f705f4cd479e5f7f83e174a33a4b8db7710373c50862c7a919c93a521a0e51fb5a6dd6430aeae14370841dfccd01fef57a07419971c6c8b5ed8512dbc06451c8fc937d151691b08377b868cd554528274abd51e0ff970ff997d263eea54a0a8759e76008a4a4cc3404cf73776099bff70b75ee2b9ef4ec04abe276be0eed89a729bb178ed937d4765a9c66948cb67c9a1f9098efa671045d4613c22f4336adf51225330889fbc1cc130f8f13a2895fd6ce5bd09b0eb44ebde04e48ac20dc433740ee1e7d451c20063d17cb69b16742a15ab87fba581c00bff9a594d765faa0faa31057a7d408a79a494ea1880a0342d0b7777f275f549dcccee91296d434584163d22fbc630a44545c1c252136a6ae6d6c655aa3ced29d9988b8efa063fcec7fd47e5bcf9ddc3b2c4b736d2a4f1cf78bb01d0acaca6edcbd6062aec7e7a95348da35bf77f8f9025fc7912b33292ca775a97efafd8650c809719f6cb04c2b1a24f652984b734bb7a85bbdcaff18926cbb45aa35abe69c38cdc8abc8eb318c7e91392a20c5203029d3baf73f4e42d3a69c8e772cdd6458b7d71bbf59667c3ce330e4ccece9d94dbd813c2667b0a28c4c47b3feb147bb300823ddcdd8838fea53feb96af5be351c878141613b36fc1d60f5ae3dc788fb656caa6a29505d3fdef40d561797ff91120516bfe8bf180546ce4e793c2f8315399af054be16757ba17822b272af8aaf3ce6fb8506784a71893d57b98ce1c9dafbf8be56a08e4eade303979f17f76bb5ddbfda82e40abc784ddd6e4de0350297d7bd5ea08c7d931004ced0cf48b3712820705418c98fbd7992865a39a5b5523110b1698ed18433a976383adf98e7e2675abf94d44ac9d220f5e9071b94c9a5fbdbfbdf90fd62e143ebe68382f574cbba3ca091ae065bee0f4dbc4b1a9f430c2a0bb0636583cbd3a3cfad19f9a6f95a5a1e257ba24d1cb8d93048f880b8837625093bc5bcdab220cf02f3c4860c90c94652a4e5d318c5dbad5c0994f4defb51f4a2da47834ee1658ee81b5e0bb17252cd2c3a5188fa17d7b1a709057f84bad9587228099ae3a4e757b5f6bd652dc1f5efa480a89973b7109d2a68d34926717c3e4b8dd9330be3701a5ac04cae6b2b813bff585f3adc33efbd9b1fde4f676db4e881c8749abde0742a6ab6b1256f839fb583d2ae27df1b0b56f571e0c64afc9481a07f789cc41358e4e31f2ac9375217cb9aa5d7a80b975820eb831a8cfed02840f31be684c8839e10232f28b7746af446568c15a7b878bdb487c3931ada35b6fd509549dac02047ba31f81d26b5b22411d65f9811031829af9a8441b939043b24d19891888ff0ab3abc3e91e4000509a0b71f4290e8ebfae8bfff2621b652ef8ac68889ca57cb672151b517005a1ebfa30c991b3f4bd4bb3a9bff322900d3b4de9c7844b1ec08d21a13c1054319f95843d313b72748847177c182fccda391eca3cffc2c5b157c5be04b8fe4456a334104d8a62de3f2dee34bc9871f97fe122855cc0f10affc9a66012ec84590a1deb83536834d895d6f4eac0094ceb11db828ccc7adf11a4dcc43fc8430aeb2e3daceda57bd3cc126856b76cd4f5bd913ee3809ab9cb9d6c5c46e90a4a3cef1c0971a454748b8c7c87a64fd0fbd4560dc7b24bd42e4eedc2853e02b33135ba987659ffec1bd4403db88fee84d07e470ba09b439421a5f235c3c3b353e7698f24e7d8e9b0a593b48e33e2c7c7e1e55c2b64a50ddb21e8abc624a031b0a114d104bf60a7ba57f4a35b84c812c0eb532a102d1ee17f38bfdc40e4a0069417010326c5538ca055ef85020788451241f8d9a6e24d0b43ddb3f274f7b152880074cb469cb4e7bdb982881d825468273079b9c239c6081479806cb1384b8e31a3aabc82732a88a06cb7df8b0d3422d271a088beceed8ad1f1fd51d91a821fcd169f5cab233999366b97920a28577e6e34694fc295cdf66e9a3407ae48432dc8ad5a3e618b3f02130af5bd6287d4216616c7117443168f6f650a9c24aab93328b24405c429047d364e4a200903807ced58cb2640e9ea245e79e59083efc7d527d8fbbb28a14adf3037e9b2b3f7db59416c38258200b7e3c3e61657478d05436675e23fbdba8ca895677c2c184ac631b10a2c1bcdb3e8e07380c7539cbcfecd87e6c44adac5cc8788154329a15859367776c9425189cd6bcc7b90a8345959f34e97db708c0ee05ec811069d1d19be4220e5084f44741dfa9ca61535ceee5f7d4d7904c80daa33c9063b7459617a05c415d1f6cffdfb9c5f285ac092be9b400eabb66dc0d5add34684de0c2adc35a737c9677ce2c560c2b63a3a4eee2900f268964baffc54f024e10eeb83895860d12c7fe6cf843819a606e892d3f24b78330ea99812f3a17f0f068bedb7f8c27cd2fdde454d48bed3976516a8ca1f167cd775664b375e3624a0596e14596cdbc09a055fef3b1de32c15c9fd740ec3d69d183abe4757d8ad07ffd41c6e9df5750fcfe0c2c147097e1619ff943a1da61b007ae4c2fe7f2834ecb5c218d7f11f5393e3fbbd9d599be063425410a73c2c7c16e1ea4bad632843b615a692695b5b9370bfc1eb874b335c1ecea6bba7dedcf706b6743a733101029f6284b1713d84558aa61856a7db4b3a55d1891eec1c3384cb2932e6e9e131ea85f49c12534efe15f7d99b77667e9ba3716e81e77621dc1ba6e498a84520b235226869cea7bdfa262e7a3d11961f0e5c09ae78fea28751a078df2e385934d2bead796f9600358b00dfca17ab2dd9ab0963cc65e8be24cd14e3e2721c9dd8554955df5c78af2d5589ebd6f952167f549cfe8d185a637d2185d893c891aa8f0b43c5d92460887218ce2ed0a865b41af1a86f2e353d1196ff86cb56788e50f630ffd0eaff939365b7bd00ebf26a7d6ef1ea581ede485f4bbf7b803e9fe93419ab0f9534ad88d521b8fbe69b5ac5bfcae7358b2eeb09d967276c74d5e402bbbf53bd1947a0c735d95c8df6e48d2c0048cc0f3a1f9b3fb735a0d55cd604f3e4ebae21626165d19dac6a07f62f389c114500e876b3d0b60f04cadcffe1967402a1a6973992a716b6f1aef64f91fc11f23ed9829400b179dbbd7345ad27c9e42fea37fcc8a3b630bc2cfc554f755dd87780b77d59905d2b409075aa96d1a11463718be521675a52ec55a8b3da5cd1e3792f70ea76813636f6024f8a32adb4f1e51ad2cff626ad32deb88e4dcc6c51e4e6469a08d9ad9dbe397e81686372775b72d5a12aa39681cdae0b99ffd44c719015a84ee86ba36d932e5624bbca24d3f27965966456ea348dbba0cf082e15b38f166aad6f3a3611a46113e1c725e0c319d1d6f0cf23b49738f8575156c98ae5ae4b52c96dc939bf029cace83b457b7adcf04f952f65df381d29e680925a836ace561115e0195d1174b80c595d2ba92cf44b90a6dbc4737082e4cea7fcff2dc01ac9892c86574df6ce0a6593b1c072ff91deabfcd971face5c6abace9eaafe0e732576ae636fbc880d1bf47562eeab2f14a470bf8db18b73057e610a406aaa0c2fc07a7ab538cb837d1ac921b6fc2ae3c987caeab790444eaa4b4aa6a9e96c7cb2783217d061547976b6b42addbec5487efac42d979041f8e78d73a827de5fcf3d3c8b6f42f8886501399881365efed272e392960c409290d297e59c5bbc239b14a80a5af6029277069c593b1e0b72fc2e215b4b3bc1b2a7ab1e5bb0982096a96f5680d41c47d54c37e295fbe4eeeac9069e87b65030f7f47da19e444d382ea68174bd97f1c7e0fc686a53539732a58cc0d150ffe39ed16461948b7481d82708c35f3bf858c69526595cd1042470f8695ef9ab0865b31e0f5b207fdb6c7fa34d9d06087fe2777355b73933674c120b317a9723a85a34de43aed07e801108f18e82a0be842c1854ffdd752ce2075f0287d2a4199152376a1e497e9f777238eccc0bed66cf988c90c5d165f71987f51e3c9cd7e4ffb9860d18bffcbc0502142ddbc9cd5735730ef0536f99307f2e564502ffc689aa98254b18a5ff9016b41471a9e56460ed8384945671f8ffb877cd87d4dd2f64460a8b60e74eb6b63236593d858f045665c3e8f99345b63821916f9788e5fd9b74ca0c9953dc1f6efae740d20d3353c2d7977e49b0496a57f3bdf9c7a73c9f231161676be946accb2c752b3b19c8828cca2edc6b590049b9f088eaf2b69e5609a1bae6beb63a49a8df92b150fb12f6865e6f337a72c03fda65664e90dddf40e92be689608d36af8dab9b1971769562da2245600e597b22c335acd6882b4fc8e4cb90c423db425d3756f194a5dec8568607014abc02e9eb1a5acd547c05c81d01095d3e20762331ede3540c7743f1bfddedde1eceb74085d1adbee85bec054b363f7a09047111bcedd5b92eb95';
const LIB_FIRST_GENERATED_NAME_SIZE = 6;
const LIB_FIRST_GENERATED_PASSWORD_SIZE = 16;
const LIB_FIRST_RELOAD_DELAY = 3000;
const LIB_FIRST_LOCALISATIONS = array(
    'http' . '://' . 'puppetmaster.nebule.org',
    'http' . '://' . 'security.master.nebule.org',
    'http' . '://' . 'code.master.nebule.org',
    'http' . '://' . 'time.master.nebule.org',
    'http' . '://' . 'directory.master.nebule.org',
);
const LIB_FIRST_AUTHORITIES_PUBLIC_KEY = array(
    '-----BEGIN PUBLIC KEY-----
MIICIjANBgkqhkiG9w0BAQEFAAOCAg8AMIICCgKCAgEAsFQS1dkAkclJBGvlyT8j
2sftPIjjdy7gtU9ha4Kf6ieZ4niHBtqgc+dVukkgSvDFloYOIFgklh6xncr/NzbS
y7/CCwtRqVoduNDq/pRdKvZRbEBFV6I+V4RUiMO1oviRAX3r9yIl8pP5e+S9j4HH
/P0IdEF5Na/RoQ+wUKNwMz1Bd4vT+vqVVIMtiOQdhQnXBxiJPfpkMU7aFvpdR0Kp
e6o26GL6fBb+UGhvTn8FEvh8LWdRaAIvQj8RIjWEsbTH93egdQj+UKG1oZ6EeT90
8Y37OizJXOQkjkeLmyZnudbyFduPhWibcjPXprtaQxH8JDMYif6qwXFr94oyZPrk
3PDHyT3rTs5Jg0cY8Hp7Hm100qTRB5OuCV130eiT6ENGhii3Jyw0QD/6ihmZv1Ng
9Mc4dp5AIpndshOf5+50xI9wXlMM8mfwlG0KJRiVx+5GxWW/oNO09DA58aANkYdp
EPZhSJezzbXTKQ5zUAn42h187tMbPuMffL9oJQn75jaAPjv1mDDshHE5erTwizkX
Lup9Ce6ZhGpUJuxU3Zd/9vnUQ6ocMCJYHoTDjYnXaZfL89r18KEs1AA+Q5RJJimz
OgmryhTHKQICkcdVFjhP6rgZE3of9qnKHTpP0SHAThdU2C2aIxRHxuaueWXAb/iH
KNZFiRQIf1OHoIH7FkIYvNkCAwEAAQ==
-----END PUBLIC KEY-----',
    '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAzyIY5n7WfDQ1pwOMjAVo
2lum3wC8K49bsT4wbw9JV89gp2z6RfvKtduwP7lo0QdusoIYi3OsTCQcadkbsWLw
3ALmV9sQZDNYs73qRnHc/YqceY8qCbZFX3DoBEPHs8q+kBeSWJssKpFXRsJIBGce
qze0pBnAuxsZksxJrqmQoILa95NW3usBUf6Yv/Y/A+kFXNgvZWUvWxJtzuUuz8a8
Tv3U6LExWs0mIV5+hJUVSTwhzS8FtbWjzFl3CPJ4mVgWGeoOKiZm5leuzYezZ/s7
Y9S8hijRYSa/VcOatLvcWEQudzkpEFxLR+JpOXRhwpsEyQBiQoCgaCBeQz471jKq
8QIDAQAB
-----END PUBLIC KEY-----',
    '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEA4mq5QMvAsvSbYljC3CWV
IAzALzPgBmrzW3KfarDxLoADEaP+LhaDIphn3/Ad3Ubo+jIjB+GdKL+c0276qWoT
5g7NKmMdCezy1coaWRr2uAib0XYoBUiL7GOAKm93Dwx/vfaEsQMJHhG6THsxKA3U
FsPlwCxfJ6qLUTRg+iLgctUe77K92dCfM13m5DLZO/5bd9Pzh4QZghfSlk33Dsni
JK1mjXYaQCa+SjHHtUL0wWxPNMpVhw/dfsbO960EAGvh/fOEOAL5upwkbby4BkrR
qU6yfqEI/rB8KhVQI+juvOHiZ5XI/XYtJ2x29eIR49aC4T9D1TcA0QSOUwuC0BF9
gwIDAQAB
-----END PUBLIC KEY-----',
    '-----BEGIN PUBLIC KEY-----
MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC+JHMHSWlRsAOhrtD6ko4RPlJ4
5qNiRE7HVJs+8UlHx/SzkPSR+3MAFWUeaaAdVpx0+CSPSO+kv5aq4RoskFg7ycm8
5UxycWpsEVyX2LJErwZy9HTJwod9CHn9a1L9j7PBu5HuiTt7dNPdi9CBjJqaG/Af
Inj6lo30ZskFHHgsEQIDAQAB
-----END PUBLIC KEY-----',
    '-----BEGIN PUBLIC KEY-----
MIIBIjANBgkqhkiG9w0BAQEFAAOCAQ8AMIIBCgKCAQEAkaDOi1ymiuNMHUDNUMKb
+fDCmqAVnEdEsryl1shovJiV8+CoIClM9hjJkJSNvY3nZNCf0InaPCo1NJ1zeE+c
phc56MYZgkVqdoCjNx8RoC64zuBUO7IEoeTUMtx+UW53I/EjS7zyhPYDo/KaHnCo
4JelsFbC4g0Zc4M/9tYhB5kFi8sHlgo2ltyfs+9CwWALVyHcrmhZSU/0mwpHu9e8
h/Q7buOL0xLRYtkLdoTlkYc+4B+lRvXdc41o7Km8DIrtFsjLcrDb0Tnh8IwX7Hef
qycYIJV5lNhkKVylzaG2F2Ye/kHwIzYTr/XQPXyM8BljcjkFVE9Mu2NKd8UciAE2
DQIDAQAB
-----END PUBLIC KEY-----',
);
const LIB_FIRST_LINKS = array(
    'nebule:link/2:0_0>020261030154441/l>f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>970bdb5df1e795929c71503d578b1b6bed601bb65ed7b8e4ae77dd85125d7864.sha2.256>5312dedbae053266a3556f44aba2292f24cdf1c3213aa5b4934005dd582aefa0.sha2.256_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>402d2bee2894cd14b346fc1572603b14c3a4c2846d4d23ef94d60e05d14c69be724c9e168198caeb3d16c380135c5b049cc34b0d089016032b28fa4d4957b39296b34e5b183c5cf5025b4040e84b71cb25f3e95153900b1998ce2811058c4afbbf78b45004a53f10566d5cd1b96cff05073b3b1c4ec7dae676966c0617a7ae694f9e533511e856f2b41be2c971aaa938db104b6d6628c6821db93d1d51ec776d2070a6833fc7e59ac70e1eebe7f56d6bf27b4a99adf440ddd9d28c7cb31125d062b2593f17b20dcf0193349d9c81ce1ee1f1e9a4e3fcbdd8e2a1c66256b8fe1e358b6c044d8692b259de4681ae2b4eb747660787807ed72e0851229b023af62f953a71ae0ce73ea35583aea2fb02e8345dbf72730db5bfbc851ddb47e9a846272043105e7eb286b4b50cece8d405d192bd33e6333b8062a14af7ac015577e5a5cccff66136312161dba7ee723dae123965b1591c3094068af64fb981c2efe21607e0e087d345a346f8644bc159bf3fc62c678e42f664bb9150dad5aa0ab4892a8fe8383f11012e32d056b545e10f2e73a41593d45e1357aea2d3ce53390ef639ca86028bc80627e44e57253b3102b49380800e1ed10fd2b9948e18a7ed4f0d64c867e66db28191873f9b6479b61b4e3dd9217727d0ddbb392d9cc7db5561f7bcf0dd6ee44531fefbc9f00ade10a595cb2b57c22bde0528e1f353b7027f87b57b.sha2.512',
    'nebule:link/2:0_0>020261030154441/f>f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>cb16fdb911a0213eaf4edaafcf8033d2c60ba9c21841c0fedf8676705c61e080.sha2.256>7325ff7a9a788b34f7f631b0ddc8508bbb3e1194466e5653ee521435b4f39cf2.sha2.256_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>76a98ed6f0aaddf14e63a18dcb9fc8376fafd900387a3b476246db815e81de1cb2426b0dea97ea8309f80542b748faa79cfa177019454e3066f1d3a983659db6783d6ccb016b9a624ecc7173a42c2e5ca17fdde07ae90d7a8438fa5966b38b16b4d5bc7c25ac9708bf04f345e16d90a32e92c9136091709a5237754cf38485025935c8b72ec64a6d98a5236f9ceccc2da038813fe53175f8f27ffa298b3a703cddc875f771a79feb811bec05267ba9878718ee7863f1ae8fef3164cc8e788f2b069f9582a9f969d7fa264d385c2cb79d8207f959547a500fa005905ee2943d0af192dd4fd673b94871d4e0cd765f26d1d6a03edb3ff7ca35d1a357db0a56f86bad55689389025e19f4b59ff772c3c22b9b1ebf823a8fed0e40f330fa34174029d4a31df74bb995a83c675074e6b2839bef87ec2e36be1610ec3cff1990592bec9fbcdc09e2b915ddfcade7e9cd4c5c28e667d8e8baca8ad10069786b3bbbed9660a561bcb2caecad49094a406b4692511b9f0b4d0aff75466d92e714c1841ec9f319b11f2ef8e7a0c90847d67c05cddadb9d50184e44cc80505cddc2bad1b0214ee77bf89c8bde66da1af7d036ff59168e89ae3f254e0031150476e7187babc4613c750f807db762e2b595d4983d7a41d2e2e81a3a31d643f88e7086bad9aa5fec8b4fd643d60eb7fa79faf6598cdcb481d6b89564117e6562327feed6e74b74.sha2.512',
    'nebule:link/2:0_0>020261030154441/l>f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>f976f916d794ad6384c9084cef7f2515305c464b2ab541142d952126ca9367e3.sha2.256>940c75a60c14a24e5f8bda796f72bef57ab1f64713a6fefd9a4097be95a9e96a.sha2.256_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>1d2ac581a6bab3d2eaa063cc40eae95f7f3caf6b75d523dd936435fae35dc99b940a366d508e8c6bf581241dada3751683a4a610550058b23d27a1cf344f27d1da845d48ea3ca7bc7ec73bc820226704c323afda9d9115be1d419930ce6719ef925ca972701b81e68e1a8421aa5f4a1618964d3cd187a4e529ce5226dc1ab6c99d34a068d149f51956538e828b57d701e535794acd9a499b7597b6d6783f68bff2687f1b4a07a2c73d617f0ebb5c4e09194a40406daa4e26bac4011ff987d294f99672fc25bdfd2dbf27952b1b4bb58013cdb9858b311ce508557ce49e20a962b3f7c7a0c19dba3a447095db887c4545b2e48fe1d4c06e4b8c02ff295074eb6a846d64c20439c5513bceb3df7a5456e20d9ff83c7856c6b3618a16d12e9ebc9b97d59c5ca4b9f7744242000bd5392cbd80a1ce2a9cfde2b502bc8dd5a37be03927d2cd7a3c824703b38c78bdc2a883e8f0f246a6f0b6b6454b15b0ed5f7a62dbd081a96ef26ea4dbaf98e77681a7f2376355acbbc508d72f2eed7592eee951654696f522f0d047a0a424f0dbb17ee3e03ea1870eae713a69565db51c67b356c1fb65f73128a53b8661a87705b33d998be111a106209cbb439236f092cd88348d338f57e0baa05a386d5c38b57c12435e65d81aa1f53a0e61efde0b69428a5d87f777e278c4fb3c0e09fd1ddc8e2e1681c7aec3d943e8c8016ccd2a37fd62a057.sha2.512',
    'nebule:link/2:0_0>020261030154441/l>f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>90f1075d96b6d74e3b69bc96448993f9f3a02f593ad0795d5b02e992bacf5b39.sha2.256>0f183d69e06108ac3791eb4fe5bf38beec824db0a2d9966caffcfef5bc563355.sha2.256_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>3456d5971d573ced9868af60b02b00dbbc2830d1b4fec34901d6a89c56981de86c3ed07adb34a59f7c757cac012dfcfceb5073c35383afd3bc5cf6d4fe860d3012d79bac5a0f0c9cfbf736ab857aedcc941b59d871635224234bf5cb5248b6a3cc12355908adf00d5e92c60272d63bd91a1eacc1b92db9fc4c2f98038ae0a37a524c269ca6c4485063e60b89aa4216e39dde1fd369f12c6b1cc695dbf84355b86111ad65f61a0227b6a9536c9c5f024c3d28c83277c5fdeca22debc80e9ba19768bc12c84d0a0b44fdb600221ed0d0c77ad195c8921f199ac201ac50fb42b1f771a09213c89381b65b38a2f00183a4898212f8c32243cb883a5c96dbe8899bc4379700fde3e056ec9a06e6936c919aee4884e49ad91194fca6a499711b1f1310e7f82683e0b31b821ca7d7a3e49770fd657391a699b1738e7a6d8af192256bfd7c7578adf42145873280e1c244cbffc46c17f14a3b41573576f47e51885bf07cc5d1dcad95345efcb192ceb33557320a05bb2b2cfb289e2d5852cd09a48261eabf1fd0706729d39ba6956f1204ca150b8dee1f125b3803faa3955e4ecccd3f90f54af4869d03f85cb727a979ddca3efb3031a1a729ac4ddebd4e62bf2e53b28ef623463214ad0bfba856784cc3de0fab8d6715fada779b500f2ee1879977eac5f373e5c35b7a0049071d0f7516a97a3660e452f527ee7c276aeb8f1d644311dc.sha2.512',
    'nebule:link/2:0_0>020261030154441/l>f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>403c366ab9334fb162516c364914eb20006fe49d678ed1a4e6177c9e90d996a9.sha2.256>0d17289573913da90c0dfad8557bd559d657adf10ebd73fbf3f5a41ad9784069.sha2.256_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>1c878ce363f3c4903edc1c3d512a481e06860215580e5b9318d1732e150f709c026f9a713286430f8ddc24ba76857e7adace0a508d403746d86f6e1b8c910ebc07387386c1d151eb695abf382ad8e0c61203e875b9de28c834d32b72f97b110d6e7baeef1e9d94550e3d3cb000dd450bcab26fa579f72ce896f1118d42b83a5dc1d43fb34e7662ddffed86f4723aa438a001541cf740b1e68a2ccfa1c11a38904e389431fb5b0fe3210443e99630e9dc61a3078171f54496c27492a493e8487440f5fe1510bf4deb52a02c7ae083962001373ce51218e30db2a29a6294f4469fbeaf7eb8c852d8c0f9c78893145cdab2629766863cee8ebe447bba75fb735fdd8c72e4a71b43570acf1ed89c7564ae9e15d8c3ed105ced23a24e8439f32e7bc7497176a9069f1fdcd66cce1e540dc3c98f1d60298a2002f8b70c04d3b945172055a35bdbd6e5b9035669b50d9e0bc77a3167c7e3617cab63d3d6dcd8c613b0bd4bed1d34d15e04be80a7ded0e7e0ff55b80f2f2c1e1a491095cd1908eff998017b3b61f3a9533d1703c53d1a89e3cb5ee879437895aed48c8f20a41cd79470d3a933937e673f6b3ea226604a2d6f025c6db559c1d6d37188951e40207ab718e9841f12b5c1b1778c3a9b3a7546e49d87f3d6702024507de775cf52a623bd4ec54222a5a6f0dbfd5079979b8467ffc61462fbcfc9373e0d7e2e149de744a1496e.sha2.512',
    'nebule:link/2:0_0>020261030160704/l>a4b210d4fb820a5b715509e501e36873eb9e27dca1dd591a98a5fc264fd2238adf4b489d.none.288>f0ea9673dfe701da751ea7d977b6bfce0256f4cc7c8a9b5c34817ccbca1e0020.sha2.256>a4b210d4fb820a5b715509e501e36873eb9e27dca1dd591a98a5fc264fd2238adf4b489d.none.288_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>4cb27f18b4e6e1e13e00966d694b000f877a481c2bd590084d88f9486a89d163d303ded9cc032cfc9ec96582d1529142e6e5b591ffb6e8da2a80434149896bf1d48ce92af73b9cfd6715feb08f945d50cc0d8182ceb90ba6695162fe2e9511137d54c4f81c3284a16de60a3a7ba219b5ee85b1302d5d7fbea226f9a8f25eb728f809dd942274b4a3f9eb23fff2cf528db09feb836ae8e30219a42b8e8ae8bd6164ea6b234eab270e76209c0af9cd551c674e1f0b183b4bd05a18648a92705ab32ccd974e7455871067dcbee203acb82556a7dff5ed9232c84370c384c75fd423907b8e237e770ed993dec77e9fa03e65eea19913e7edf3d537384841b32bfe20c0d1a3fe6f27107d5e4feb0147aefedc9034298de3a3909c8f5a629c39cd9ffe764400fe4fd95a633cf90cdc1020ec118b71d46a95ea5016d06476911c7bfb2fefa63700e255bc696329a06f1a0bd6c742b92653c360b395a1891af2eb45efdeabd0f7ea4a3f64137490547d03da57dac4d05a06c69093f02020fb00f3cc592480d1fb0e19141f0533555d498999464d140834cd10faa5f60f080367f4993678eb930913987c410dfa3a21f5385144dbed2f17104fd9f5cafb862c653539d79bc1e19e048f591bd597425ff856ec30b2e56de447e50cccb2009314bf4333c2fa09de15be9e0ebc9c6f6d3ff2313688adb62f332a579205b3a8dd5547ce4f705f.sha2.512',
    'nebule:link/2:0_0>020261030160704/l>2b9dd679451eaca14a50e7a65352f959fc3ad55efc572dcd009c526bc01ab3fe304d8e69.none.288>f0b9d32fc64fdb7a7d93881e4ecfb1a7e696565bc1989443a4257cc4188d05cf.sha2.256>2b9dd679451eaca14a50e7a65352f959fc3ad55efc572dcd009c526bc01ab3fe304d8e69.none.288_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>64797e4da61b42e158d6a69b7a3627fed21fa226173565d53c5c0149af12594ad5d9f26c9255b74079ddefa498659de369ae4a5ce46855e4b11790494e5592a3fae53c4be210261f56a447e6c132ddfe7cf63d8453f94487b7c7dd561fee58c72352f23111e209eb6da80a0b2643cb4cbfaeb4275975fd7398601eeeefa40367b9bd8491fb3153a8c9a645b9525a12c5b544f537a4be1f9d3e19ba903cc6e066b349108a0187c4c3f2d42f58b3ecca36d538c3e94263b57596531d8fddc486368dddeb8ffbe88be7a1ffbdf7bf840a9762a7194fe011598ba078c7d86c528d11575d4eff1b8ec1c60f5b07beaf5b8e5777048cf2c527212219a427e74bdbdd3ff1001ec2b72ce092f4a5a77c12fe8c08697fb07ca6c74a44be38d29a4ba16babbecc50c24323ca0b6daf273154dfc6c5b693d6ee0ac1a581f2a8c3e5597aea6a69405d8abed94bbec6de83d3b2400d915a5df8892bbbb17f1bad60ed9158ac9efa741c59c1725e25219146d787015b82c48885214c82e0dda48f92e2de28b12d1b9090130f3625a55f3902fea2c741344a18117a3a6c405fae4c94316b8689adc4e5fc746586f86a7993b8474c2f8f100e479c85aad8c880479ca88d6ee218e9e446cd7b009a0f9392b4d783a31111efe169018a3bc8b084cbc755ca7a4e96ae6d376c0047af6e6cc2ec68617183ba8964516ff4411b8d07f50633d21ce8781e.sha2.512',
    'nebule:link/2:0_0>020261030160704/l>bab7966fd5b483f9556ac34e4fac9f778d0014149f196236064931378785d81cae5e7a6e.none.288>f0c2b3f6644eb74323b51c949272fc7d55904370e7ef304a4228f3c54d1dcd2f.sha2.256>bab7966fd5b483f9556ac34e4fac9f778d0014149f196236064931378785d81cae5e7a6e.none.288_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>3866609a59cbb5e540477254f725311ecf70d0749bffd4d598b189b606da85da89ff8b8d8741b5c5ebc5ed977cceae2decf42cf4579c47565e85d03c9e272970c47d462005a7070c0299d539ff2224355461a0f8ea7be3b65f44d070a6671b99e5e780ab5dbd15c12f143e4b52ed528a711e46cf2a1ef237ebbd709a7fff9236b2915894d91ce94dc059ae6cbb177a2dcece7d443c7af9bc363d93b42f625b1a1a838d1a324cc7e5ebca1ace9dc09fc7205b97e41fe53cd3185e77c8d60720fe1c717004871dc20d63aadd22eaf08744d2c91ff02948ff3846da0492a464f1ab8f55c3952e36aac830e3704ff617f9ef4e7214f365ed0277800fbcd2f68cbb8b6e81cd717e968853d989948d3b27174ff8100d25abee4ef3acec1ff4cba376f70e168f119c5fa65bc90bbe5835eaa68537b820eb349507f4bdce397c7e17b6dcf1b7e1190f2bff030390475ca2c7fdbcbd559d033225a1db80d6020a3d8d48744d6197d598c858ffccc54314ca0319f3b0504f36be4df33af58f923e3afab817b515577659fe04ede573a133896a2033ae44398706532d348597a9d1405a8f03cccc134dfbb17b805e48da1305aaeed0dbf27ddc280ace2657acf11663c7fb4224569d6a8747d4c9838b73b83053efd8f6f737863274fc63bd1f9e0afd713a6079d5ab4c8adb91d76d3870c0fd58db68692642623f0fbe68e85cbd58dcaf1562.sha2.512',
    'nebule:link/2:0_0>020261030160704/l>0a4c1e7930a65672379616a2637b84542049b416053ac0d9345300189791f7f8e05f3ed4.none.288>f093f55ed33c45a935230a2dae214633b0645fd86219e514595b98e19982a2e9.sha2.256>0a4c1e7930a65672379616a2637b84542049b416053ac0d9345300189791f7f8e05f3ed4.none.288_f1091995974eafb5a4668d348eec0b3c34c84754d04aed48e8577fc34f29b0f4.sha2.256>7fb10f4173cf541f23b6e734cd2ca17eb7b971d2cabde5dbcb64e3f23a5492f13873cd0e786eb9607b13d4dc338999dfad755b1f616e52fe9a40b94cbac9535866ac40d06c13dfb7ca61fd85320514592931443c424270341d599ef6fecff7d82e04b2942e46b6f76ad9816020265ca8cc72656adaee0ad25df25e29e9031a958f1aefc10ce47325873de6d2a8efb4e1aa088e0e0f49a5f52c96912f98266b4bf464404a5534a77d3b0034423d33409b7da1d4092d6691b11e7161d8ec1bdadfcf3fffb4b94d90c8b821a1470bc480f84a30e26bea05bbe40a66938ffe185b7dcf16139e475beec5ce1e01d61700d40bb209ff728a9dfdf667f9c2ec50ccfe088f059ed6af4717c88b7d1091da078eb68c5699385277789ede7da5d9cc28ffba5cd724c7a0fda0071c910e50fd3a8b6582cb4d7727bd6ec02ab98a8d762253c3e6e4355690762d2f307d9bd61084b54765004a53d1c04582157dbf3700919cf5887ff43d4c7c059a960b317e76032d21d311fc449369c8d36991566ae35d02b536a6d1d078a9ca0e2ceed84d8845347a138b1eb0641029f4ac02aa6a12bf144e05b343e58da66354dbb4a5b1078a25fbed3c78762f0d3e07995d812af8df0211307bbce207743701ee7a514a72f9f9e33717502380a82b20e9b72af24ac218b23fcf0c1a62a3dd19c5dfebc1575ff38a49fb03f11040a32855f7fb8c414df6ea.sha2.512',
);
const LIB_FIRST_RESERVED_OBJECTS = array(
    'nebule/objet',
    'nebule/objet/hash',
    'nebule/objet/homomorphe',
    'nebule/objet/type',
    'nebule/objet/localisation',
    'nebule/objet/taille',
    'nebule/objet/prenom',
    'nebule/objet/nom',
    'nebule/objet/surnom',
    'nebule/objet/prefix',
    'nebule/objet/suffix',
    'nebule/objet/lien',
    'nebule/objet/date',
    'nebule/objet/entite',
    'nebule/objet/entite/prive',
    'nebule/objet/entite/maitre',
    'nebule/objet/entite/maitre/securite',
    'nebule/objet/entite/maitre/code',
    'nebule/objet/entite/maitre/annuaire',
    'nebule/objet/entite/maitre/temps',
    'nebule/objet/entite/autorite/locale',
    'nebule/objet/entite/recouvrement',
    'nebule/objet/interface/web/php/bootstrap',
    'nebule/objet/interface/web/php/bibliotheque',
    'nebule/objet/interface/web/php/applications',
    'nebule/objet/interface/web/php/applications/modules',
    'nebule/objet/interface/web/php/applications/direct',
    'nebule/objet/interface/web/php/applications/active',
    'nebule/option',
    'nebule/danger',
    'nebule/warning',
    'nebule/reference',
    'puppetmaster',
    'cerberus',
    'bachue',
    'kronos',
    'asabiyya',
    'application/x-pem-file',
    'application/octet-stream',
    'application/x-httpd-php',
    'text/plain',
    'sha224',
    'sha256',
    'sha384',
    'sha512',
    'sha2.224',
    'sha2.256',
    'sha2.384',
    'sha2.512',
    'rsa.1024',
    'rsa.2048',
    'rsa.4096',
    'dsa.2048',
    'ec.256',
    'ec.384',
    'ec.521',
    'ed25519.256',
    'x25519.256',
    'mldsa.44',
    'mldsa.65',
    'mldsa.87',
    'slhdsa.sha2.128s',
    'slhdsa.sha2.128f',
    'slhdsa.sha2.192s',
    'slhdsa.sha2.192f',
    'slhdsa.sha2.256s',
    'slhdsa.sha2.256f',
    'slhdsa.shake.128s',
    'slhdsa.shake.128f',
    'slhdsa.shake.192s',
    'slhdsa.shake.192f',
    'slhdsa.shake.256s',
    'slhdsa.shake.256f',
);

const HASH_MAP = [
        'sha2.256' => 'sha256',
        'sha2.384' => 'sha384',
        'sha2.512' => 'sha512',
];
const DEFAULT_FALLBACK_HASH = 'sha256';

// Command line args.
const LIB_ARG_BOOTSTRAP_BREAK = 'b';
const LIB_ARG_FLUSH_SESSION = 'f';
const LIB_ARG_UPDATE_APPLICATION = 'u';
const LIB_ARG_SWITCH_APPLICATION = 'a';
const LIB_ARG_LINK = 'lnk';
const LIB_ARG_RESCUE_MODE = 'r';
const LIB_ARG_INLINE_DISPLAY = 'di';
const LIB_ARG_FIRST_PUPPETMASTER_EID = 'bootstrapfirstpuppetmastereid';
const LIB_ARG_FIRST_PUPPETMASTER_LOCATION = 'bootstrapfirstpuppetmasterlocation';
const LIB_ARG_FIRST_SUBORDINATION_EID = 'bootstrapfirstsubordinationeid';
const LIB_ARG_FIRST_SUBORDINATION_LOCATION = 'bootstrapfirstsubordinationlocation';

const BREAK_DESCRIPTIONS = array(
    '00' => 'unknown buggy interrupt reason',
    '11' => 'user interrupt',
    '21' => 'library init error',
    '22' => "library i/o : link's folder error",
    '23' => "library i/o : link's folder error",
    '24' => "library i/o : object's folder error",
    '25' => "library i/o : object's folder error",
    '31' => 'library load : finding library IID error',
    '32' => 'library load : finding library OID error',
    '41' => 'library load : find code error',
    '42' => 'library load : include code error',
    '43' => 'library load : functional version too old',
    '44' => 'library load : load error',
    '45' => 'application : find code error',
    '46' => 'application : include code error',
    '47' => 'application : load error',
    '51' => 'unknown bootstrap hash',
    '61' => 'no local server entity',
    '62' => 'local server entity error',
    '71' => 'need sync puppetmaster',
    '72' => 'need sync authorities of security',
    '73' => 'need sync authorities of security',
    '74' => 'need sync authorities of code',
    '75' => 'need sync authorities of code',
    '76' => 'need sync authorities of time',
    '77' => 'need sync authorities of time',
    '78' => 'need sync authorities of directory',
    '79' => 'need sync authorities of directory',
    '81' => 'library init : I/O open error',
    '82' => 'library init : puppetmaster error',
    '83' => 'library init : security authority error',
    '84' => 'library init : code authority error',
    '85' => 'library init : time authority error',
    '86' => 'library init : directory authority error',
);

/**
 * List of options types.
 * Supported types:
 * - string
 * - boolean
 * - integer
 */
// Options lues par le bootstrap. La liste complète des options de la
// configuration vient de la bibliothèque (Configuration::OPTIONS_LIST) :
// seules les options utilisées par le bootstrap figurent ici.
const LIB_CONFIGURATIONS_TYPE = array(
    'puppetmaster' => 'string',
    'permitWrite' => 'boolean',
    'permitWriteObject' => 'boolean',
    'permitSynchronizeObject' => 'boolean',
    'permitWriteLink' => 'boolean',
    'permitSynchronizeLink' => 'boolean',
    'permitObfuscatedLink' => 'boolean',
    'permitListInvalidLinks' => 'boolean',
    'permitHistoryLinksSign' => 'boolean',
    'permitServerEntityAsAuthority' => 'boolean',
    'permitDefaultEntityAsAuthority' => 'boolean',
    'permitAddLinkToSigner' => 'boolean',
    'permitOnlineRescue' => 'boolean',
    'permitLogsOnDebugFile' => 'boolean',
    'permitCheckSignOnVerify' => 'boolean',
    'permitCheckSignOnlyOnWrite' => 'boolean',
    'permitBufferIO' => 'boolean',
    'modeRescue' => 'boolean',
    'codeBranch' => 'string',
    'cryptoHashAlgorithm' => 'string',
    'cryptoAsymmetricAlgorithm' => 'string',
    'ioReadMaxLinks' => 'integer',
    'ioReadMaxData' => 'integer',
    'linkMaxUIDbyRL' => 'integer',
    'defaultEntity' => 'string',
    'defaultApplication' => 'string',
    'permitApplication1' => 'boolean',
    'subordinationEntity' => 'string',
);

/**
 * Default options values if not defined in the option file.
 * Limitées aux options lues par le bootstrap.
 */
const LIB_CONFIGURATIONS_DEFAULT = array(
    'puppetmaster' => LIB_DEFAULT_PUPPETMASTER_EID,
    'permitWrite' => 'true',
    'permitWriteObject' => 'true',
    'permitSynchronizeObject' => 'true',
    'permitWriteLink' => 'true',
    'permitSynchronizeLink' => 'true',
    'permitObfuscatedLink' => 'true',
    'permitListInvalidLinks' => 'false',
    'permitHistoryLinksSign' => 'false',
    'permitServerEntityAsAuthority' => 'false',
    'permitDefaultEntityAsAuthority' => 'false',
    'permitAddLinkToSigner' => 'true',
    'permitOnlineRescue' => 'false',
    'permitLogsOnDebugFile' => 'false',
    'permitCheckSignOnVerify' => 'true',
    'permitCheckSignOnlyOnWrite' => 'false',
    'permitBufferIO' => 'true',
    'modeRescue' => 'false',
    'codeBranch' => 'develop',
    'cryptoHashAlgorithm' => 'sha2.256',
    'cryptoAsymmetricAlgorithm' => 'rsa.2048',
    'ioReadMaxLinks' => '2000',
    'ioReadMaxData' => '10000',
    'linkMaxUIDbyRL' => '5',
    'defaultEntity' => LIB_DEFAULT_PUPPETMASTER_EID,
    'defaultApplication' => '1',
    'permitApplication1' => 'true',
    'subordinationEntity' => '',
);

const LIB_BOOTSTRAP_ICON = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQAAAAEACAYAAABccqhmAAARoElEQVR42u2dbbCc
ZX2Hrz1JMBSUAoEECCiVkLAEEgKkSBAwgFgGwZFb6NBOSVJn0H5peXXqSwVrdQZF6Cd0RiQ4kiH415ZpOlUECpKABBLewkIAayFAAgRCGxBylJx+2KdDwHCS
7Ov9PHtdMzt8IGf32f/ev+v+388riIiIiIiIiIiIiIhINalZgvKTUtoTmFy89gUmAXsDewC7F69dgV2AnYGdgLFb/P4jwO+BYeAN4HVgI/AqsAF4BXgRWAc8
DzwLrImIV6y+ApDehHx/4LDiVQemAR8G9uzzpr0M/Bp4HGgAjwCPRMQafzUFIK2F/XDgOGB28TrkXf9kJMPfbmvb9BiwvHgtjYiH/XUVgLwz7GOBU4GTgZOK
GT7noLcrhkeA24BbgVsi4neOAgUwaKE/ETgTOB04aMDL8RSwBLg5Iu5wdCiAKgb+j4BzgXOKmV7em1uBG4FFEfGG5VAAZQ39B4AFwHnAzAq19L1cMjwA/BC4
NiI2WhoFUIbg/zXwOeAoQ99RGdwPfDcirrUsCiC30M8BLgQ+beh7IoOfAFdFxDLLogD6FfoacBFwCc2Tbgx972XwInAF8J2IGLEsCqAXwd8fuByY72yfVVdw
HfBVT0BSAN0K/mzgm8Bcq5E1twN/HxHLLYUC6ETw5wJXAYc725eqK3gYuCAibrckCqCV4J8IXEPznHuDX14RPA583pOMFMD2Bn9msZ6cafArJYIHgfkR8aAl
UQBbC/5EYCHwCYNfaRH8DJgXES9YEhiyBJBS+mea17qfqhgrP9mdCqxLKV1tSQZ8oKeU/qJo98c5FAaSYWBBRNygAAYr+PvRvALNdb7LghrNaw4+GRHPuQSo
fvgvp3lLqxl2QXbAxX9nAs+mlC6zA6hu8A+meSOKyY57GYVngZMi4gk7gOqE/zJgNbCf41u2wX7A6kHpBmoVD/6ewDJgquNaWmA1cGyV7348VOHwnw2sBw52
HEuLHAy8XIwlBVCi8N8ALMY9/NJ+hzwCLC7GlEuAzIM/geYhHXf0STdYA8yKiPV2APmF/3jgJdzRJ91jMvBSMdYUQEbh/wJwpy2/9GhJcGdK6VKXAHmE/ybg
M45N6QM/joizFUB/gl8DHuKdT9IR6TUPAzPLek/CWknDvxvNY7R72/JLnxkBXgCmRsT/KoDuh38y8AQw3vBLRhJ4E5hStguKhkoW/jrwjOGXDCfS8cCalNIh
CqA74T8SeLTMSxepvAQAGimlWQqgs+E/huajoTzMJ7lLYARYkVL6U/cBdC789xh+Kdk+gRpwTETcqwDaa/ud+aXMEjgqIlYogB0Pf71Y8xt+KbsE6hHxmALY
/vBPprm3H8MvFZAAwAER8awC2Hb4P0DzxIr3GX6pkAQ2ARNzO1loKLPw12ie4Wf4pUrUijG9uhjjCuA9eACYaPilohKYWIxxBbCV2X8xzVt1G36psgRmpJRu
zGWDxmQS/i8Af+v4kAFher1e/22j0bg7ByP1O/zH07yZh8igcXxE3DWwAiju4fcSHuuXweP/x/yEiHh5UPcBrDD8MsD7A0aAlf3ciL4JoLjN8gGGXwZcAgek
lH7Urw0Y06fwnwNc7u8vAsDh9Xr9sUaj8Wjl9wEUj+tab+sv0v/9Af1YAtxt+EW2uj9gWaWXAMUTV88y/CJblcCEer1Oo9G4s5cf2qvwT6F5M08RGZ0pEfFU
1ZYAt/H2pZEi8t77A26v1BKgaP3PyKH1r9VcfViLrOtRA3br1VKg1oPwT6b5VNVsmDBhAuvXr3fEA6eddhrjx48f+DoMDw+zZMmS3DZrcrefMzC2B1/i38hs
r/+JJ57I0qVLWbdu3cAP/HHjxjFu3Dj77pHsVqcjRXa6eovxru4DSCmdC8wks73+b731FieccAKTJk2yBZBsVyTAEUWGyikAYCEZ7/hTApJ7Y1JkqHwCSCld
DYwj82P+SkAy7wLGpZSuKpUAUkoTKdENPpSAZM7fFZkqTQdwHSU75q8EJPOlwA9KIYCU0gzgzyjh6b5KQDJeCpxWZCv7DqB0s78SkEHtAjoqgOL+fkdQ8ot9
lIBk2gXMKjKWbQfwPSpyvr8SkEy7gO9mKYCU0seAaVToUl8lIBl2AYeklE7MsQO4igpe7acEJMMu4OqsBJBSmk2Fn+qjBCSzLmBGkblsOoBvUvFr/ZWAZNYF
fCMLAaSU9gfmMgC3+VICklEXcFJxqX3fO4DLBqnySkAy4vK+CqB41vmCQau6EpBMWNBXAQAXDmrllYDkQErpon4K4FIG+EafSkD6zAhwSV8EkFL6CLA3A36P
fyUgfaQGTEwpHdOPDuBCvM23EpAcuoAL+yGAhE/4UQKSQxfwmZ4KIKU037orAcmHlNK8XnYAn7P9VwKS1TLg8z0RQEppV2C27b8SkKyWAbNTSrv0ogNYYL2V
gGTJgl4IYJ7tvxKQLJcB87oqgJTSeCpwyy8lIBVdBswqMtq1DuBc66wEJGvO7aYA/tz2XwlI1suAs7spgFNs/5WAZL0MOLUrAujkjQiVgBKQ7rEjtw7fkQ7g
DEurBKQUnNkNAXzSuioBKQWnd1QAKaWxwEHWVQlIKTg4pTSmkx3AKdZUCUip+HgnBXCy9VQCUirmdlIAJ1lPJSCl4uROCmCG9VQCUipmdkQAKaVDraUSkPKR
UjqsEx3AcZZSCUgpmdMJARyD5/8rASkbI0V22xbAUXj+vxKQslEDju6EAKZbSyUgpaTelgBSSvtZQyUg5SWltG87HYCH/5SAlJsZ7QjAQ4BKQMrN9HYEUMcj
AEpAysrItvYDbEsA0/AIgBKQslIDprYjgCnWUAlIqZnSjgD2tH5KQErNhJYEkFLa3dopASk/KaU/bqUDOMDSKQGpBB9sRQCTrZsSkEowuRUBeBagEpBqsG8r
Apho3ZSAVIKJrQhgb+umBKT0jIyW5dEE4CFAJSDlpzZalkcTgIcBlYBUg91bEcBu1k0JSCVo6TyA91s3JSCVYNdWBLCLdVMCUgl2aUUA462bEpBKsHMrAtjJ
uikBqQQ7tSKAcdZNCUglGNuKAIasW7UlsNdeezE05M88AAwZcvkD5syZw1133WUhNMNW2Wx5qs3IyAjr16/njjvusBjVZnMrAviddRsMXnjhBSVQbX7figCG
rZsSkEow3IoA3rRuSkAqwRutCOB166YEpBK83ooANlo3JSCV4LVWBPA/1k0JSCV4tRUBbLBuSkAJVIINrQjgZesmSqD0jIyW5dEE8KK1EyVQemqjZXk0Aayz
dqIEKsG6VgTwvHUTJVAJ1rYigGetmyiBSrCmFQE8Y91ECVSCZ3ZYABHhYUBRAhUgIlo6DwBgveUTJVBqXhrtf25LAE9aP1ECpeapdgSwmuaJBCJKoHyMAI+3
I4AGzRMJRJRA+agVGW5ZAKusoSiBUrOqHQE8ZP1ECZSah1oWQER4NqAogRITEWvb6QBcBogSKC+Nbf2D7RHAfXgkQJRA2RgBlndCAL/CIwGiBMpGrchu2wJY
Zi1FCZSSZW0LICIetY6iBMpHRKxqWwAFD1pOUQKl4oHt+UfbK4BbracogVJxWycFcLv1FCUwuAK4xXqKEigVt3RMABHxFvCENRUlUApWR8TmTnYAAEusqyiB
UrDdWd0RAdxsXUUJlIJ/7bgAIuKX1lWUQP5ExNJudAAAP8frAkQJ5MoI8LMd+YMdFcBivC5AlECu1IqMdk0Ai6yxKIGsWdQ1AUTEJmCFywBRAlm2//dHxHA3
OwCAhS4DRAlk2f4v3NE/akUAP7DWogSy5LquCyAifgvc6zJAlEBW7f+vimx2vQMAuMZlgCiBrNr/a1r5w5YEEBHXW3NRAvkQET/smQAKfuwyQJRAFu3/Ta3+
cTsCuNJlgCiBLNr/K3sugIi4F1hnFyBKoK+z/9qIWN5zARRcYRcgSqCvs/+32nmDtgQQEVc5DEUJ9I92MzjUgW241mEoSqAvfL/dN+iEAL7qEBQl0Bcu67sA
IuI54Be4M1CUQK8YAW4pstf3DgDgS7gzUJRAr6gBX+zEG3VEABFxH80nkdgFiBLo/uy/MiJWZCOAggvsAkQJ9GT2v6BTb9YxAUTEnUDDLkCUQFdn/0Ynb9A7
1OENPN8uQJRAV2f/8zv5hh0VQHE74pV2AaIEujL7r9iRW373owMAmG8XIEqgK7P/vE6/accFEBEPA/9uFyBKoKOz/5KIWJW9AAoW2AWIEujo7L+gG2/cFQFE
xIvAdxxuogQ6wpUR8VJpBFBI4CJgk0sBUQJttf6bIuLibn3AUJe/wDyXAqIE2mr9z+vmB3RVABFxI3C/XYDkLoExY8bkOPvfFxGLu/khY3vwRc4EnsupssPD
w45865B7J1ArstP1D+k6KaWvAF/Loqq1GiMjNiTWI/tafCUivl4JARQSeBrY330CItts/Z+JiA/14sOGevjF5hp+ke2alOf26sN6tuej0WhsqNfrm4GP+RuL
jNr639xL2/SUlFIDmGY3IPIHrf9jEXFoLz90qA9fdE4Rfvc8ibwd/lqRDSotgIjYACQ7AJF3dOJnRcSrvf7gvpz90Gg0HqvX638CzPC3F+H6iPhmv8zTN1JK
/w0cYDcgA9z6Px0RB/ZrA4b6XIAjtyiEyKCFf8sMDJ4AIuJl4KO4U1AGL/w14KMR8Uo/N6TvV0A0Go019Xr9NeBUx4UMCDXg4m5f6FMKARQSuKder08FDnNs
yACwqJvX+O+oibIhpbQSOMLxIRXmgYiYlVMrQmYSeA7YB48MSPXW/WsjYr+cNmoow0JNA97EnYJSrfC/CUzNbcOyE0BEbAQOAjYrAalI+EeAD0fEawpg+yTw
PFDHw4NS/vDXgGkRsTbHDRzKtXIR8QQwUwlIycM/MyKezHUjh3KuYEQ8BMxWAlLS8B9djOFsKcWe9pTS0cDyLQorUobw35/7xpYmTCmlmcADSkBKEP4jIuLB
MmxwqYKUUpoKNIrtVgKSW/g3A4dGxOqybHTpQpRS2gf4NTBeCUhG4X8DmFIcwSoNQ2WrdHE4ZW9greNOMgn/88DEsoW/lB3Au7oBrx2QfpPVuf2V7wDe1Q3M
AhZtYWKRXs36ADeUOfyQyeXA7dBoNH66xf0EPEIgvQh/DbgoIi4p+5epTFhSSscCS6v2vSTLmf+4iLi7Cl+oUkFJKe0BrAA+5FiVLvAb4Mji1vYogHxFsBA4
zyWBdLDlXxgR86v25SobjpTSp4GfKAHpQPjPioifVvELVjoYKaXdgWXAIY5laYEGMKcfT+xRAJ0VwZeAr9sNyA7M+l+OiH+q+pcdmDCklA4E/hP4oGNcRuFp
YG5E/NcgfNmBmw1TSl8G/tFuQAZ11h9oARQS2Be4GThKERh84D7gU2U8l18BtCeCc4DrgfeZhYFkE/BXEXHToBbAma8pgiuAS+wGBmrW/1ZEXDroxXCwvy2B
CcC1wBmKoNLBvxn4bESstyQO8q2JYDqwkOZjmxVBdYK/AjgvIh61JApge0QwB/gecKgiKHXwHwXOj4hllkQBtCKC44GrgFmKoFTBXwlcEBG/tCQKoBMiOBL4
BvBxq5E1Pwe+GBErLYUC6IYI9gG+Bnz2XTOO9G+2B/g+8A+5PoJLAVRTBhcAFwP7KoK+BH8tcEVEXG1JFEA/RXA0cBFwjl1BT2b7xcC3y/DkHQUweDL4S+Bv
gI8og46G/m7gmoj4kWVRAGUQwc7AAmA+zXMKlMGOh34FcB1wbUS8aWkUQFllsBNwbrFE+IQVGZX/AG4CFkXEsOVQAFUUwnHAp4DTgakDXo7VwBLgXzxZRwEM
ogyGgFOAucDJNE84okJLhnd/h5XArcDtwC8iYrOjQAHIO6UwneZOxGOB2UB9G6HKMejQvKfecpo78O6JiFX+ugpAWpPCJGAGMJ3m9QlTgGnAhD5v2nrgceBJ
mufdrwIeioh1/moKQHojh/cDBwL70zwpaRLNJyjvAexevHYFdqF585Odildti9l7uHhtAl4HNgKvAhuAV4AXgXU0n4S7BvhNRGy0+iIiIiIiIiIiIiIiIjny
f9eV8VcbpfPFAAAAAElFTkSuQmCC";

const LIB_APPLICATION_LOGO_LIGHT = "data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAQAAAAEACAYAAABccqhmAAAAAXNSR0IArs
4c6QAAEz5JREFUeNrtnX2wVdV5h59zqgaDJkVQLFyMNvIhYkFESoAxiBrTjqk29hWLyYj0j6QznTZ+ZqaNE9PptDMag/kr6Uz8nMCIb01jYyetSqxWVFRAFF
GMNZXvKIItWhVTbv/Y6+Lpjdx7zj77nLPW3r9n5o4yguz97vU+633XXntvEEIIIYQQQgghhBBCCCFEOakpBOnj7qOBvvAzDjgeOA44BhgVfo4CRgJHAkcAhz
Vc/37gV8B+4F3gHWAf8BawF9gDvA7sAnYA24CtZrZH0ZcARGeSGjNr/PUE4LTwMxWYAnwaGN3jQ30T+A/gJWAT8DzwvJltPdS5CAlADJ3svwPMB2aHn1MG/Z
H+CK/dRx3Ti8BT4ecxM3tOUpAAlPANg9/dDwPOB84FzgkzfMyJ3q4YngdWAQ8BD5jZBxKCBFC1pF8AXAhcAJxc8dC8AtwP3Gdm/yYZSABlTP6PA4uBRWGmF4
fmIeBuYIWZvatwSACpJv0ngKXA5cCMEpX03WwZ1gN3Abea2T6FRgKIurx3d4A/Ab4KzFLSFyqDZ4Dvm9mtahMkgNgEMA+4Cviikr4rMrgXWGZmqxUWCaBXs3
0NuBq4lmzTjZK++zJ4HbgR+I6Z9asqaJ26QtB84gcmuPttwAHgJuBYybRnE9exwLeBA+GaTBh0rYQEUFjiz3b3VcAW4ApVUdFVsFcAW8I1mi0RSABFJf5Cd9
8ArAHOVmSi52xgTbhmCyUCCSBv4i9w9xfJdq2dptk+uargNGBVuIYLJAIJoNnEn+Hu64GHgclK/ORFMBl4OFzTGRKBBHCoxB/r7j8l23wyXYlfOhFMB9aHaz
xWItAAb5TAd4E/R7fyqsDANf6umX1NAqjorB/u5V8G3A4crryoJPuBpWa2vKp7CKoqgPFkT6DN0KyvaiC0fV8ws+1aAyh5r+/u3yJ7pZX6fDFw7WcA29z9hq
qtDdQqJIBJZLf0+jTuxRBsA84xs5dVAZRn1r8B2AyM1/gWwzAe2FyVaqBWcgGMBlbz4f18IVphMzC3zG8/rpcw6Qf+eQmwG5ikcSxyMgl4M4ylUlYD9bIlf7
i9txxYiVb4RfsVcj+w0t2XN7z0RS1ApAIYQ3ZLRwt9ohNsBWaa2W5VAPEl/1nAG2ihT3SOPuCNMNYkgIj6/a8Dj6jkF11qCR5x9+vKsC5QSzn5Q092D6D3QI
meDEMzuyTlbcS1VJM/HPsG/v+XdIToNs8RtpSnKIFaosn/SbJ7tMep5Bc9ph/4Jdlek/9OTQK1BJO/D3gZGKHkFxFJ4D1gIrA9JQmktgg4leylnEp+EdtEOo
LsNuEpKR14MgJw9zOAF1JtXUQlJACwyd1nSgDFJv8csk9D6TafiF0C/cBad/9drQEUl/xPKPlFYmsCNWCOma2RANor+zXzi5QlMMvM1koArSU+ZAt+Lyj5RQ
kkMBV4Mca7A7VIk7+PbLUfJb8ogQQATgC2xSaBWoTJ/wmyjRUfU/KLEkngfbLvEUS1WageWfLXyHb4KflFmaiFMb0ZqMX0AFE9luQPVlwfLKnkF2WUwFhgfU
wvFokm0dx9JXCJxomoACvN7FJVAB8m/9eV/KJCLHL3a1UBcPBNPo9oTIgKcpaZ/XslBRB6oDFkr/HSvX5RNQbG/BjgzV7dGaj3KvnDCa9V8ouKMvDcwLpeLg
r2sgJYDizWOBCC5Wb2pcoIwN0XAXfrugtxkEVmdk+pBRDKnNFkX+xR6S9Ej9cDuroGEE7scSW/EB+5HrC624uBXRVA+OLqJCW/EB8pgcnu/s3StQCh9J9I9j
JPIcTQTARe6UY10LWZ2N23kD3mq9lfiKHXA7aZ2QmlaQFC6T8hkuTv1xhTLCKORw2Y0K1WoNbhxCfM+lsju9CPA3M13gGYAuxSGDgGeDWyY+qjw98Z6PiM7O
7rgemRlf4jgR8D52ncM87MdlY9CO4+cHs6pmrkWTPr6CvG6x0O6mKy76bF1vcfaWafAx5U/otIqQGnhxxKSwAN+5rviLXPDM8jSAIi9jWJOwblVPwCCA833A
IcTqSr/gMPYEgCIvIq4HB3X9apdYDCBeDuuPtY4C9ij64kIBLha+4+thNVQL0TSQXcTiK3mCQBkUgrcFsnqoBCBRBm/+nA75HQhh9JQCTQCvy+u08vugqoF5
1IKc3+koCoehVQmADC7H8WcDqJbveVBETkVcBMdz+ryCqgXmTyAH9P4ttLJQEReRXw/SKrgEIEEGb/s8m2lSb/sI8kICKuAk5x9wVFVQH1ohIGWEaJHi6RBE
TEVcAtRVUBbQsgzP6ziW+/vyQgyloFTHf32UVUAfUikgT4O0r6aKkkICKtAv62iCqgLQGE2X8CsJASv+hDEhARVgHnuHtfu1VAvd3EAG6oQsQlAREh32q3Cm
i3AqgBS6sSbUlARMbSnlYAwFVVi7gkICLj6l4K4Doq+F45SUBEQj9wbdcFEBb/PgMcR0Xf8isJiAioAWPdfU7eVqCed/CH8r/Sb5WVBEQkVcBVeRcD22kB/g
i9418SEDFUAblvBbQsgFD+X6G4SwIiHtx9SZ42oJ5nsANfRR+VkARETG3An+ZpA/JUAEcBs1X+SwIiqjZgtruP7MYawFLFWxIQUbK0GwJYovJfEhBRtgFLOi
oAdx9Bwq/8kgREyduAmSFHixdAWGFcrDhLAiJqFrdyN6DeymAGLlX5LwmIqNuAS1q5G9DqGsB5Kv8lARF1G3B+4S1A2PyzQPGVBET8tPLq8Hqzgxf4A4VWEh
BJcGGzbUArLcAXFFdJQCTBBUW3AIcBJyuukoBIgknu/huFCCD0EucpppKASIrPNbMOUG9moALnKp6SgEiKhc2sAzS7BnCO4ikJiKRoatJuVgDTFU9JQCTFjK
LWAE5VLCUBkR7uflpbAgiLCPMVSklAJMm84RYC68MNSGAO2v8vCYjU6AfmDLcQ2MwawCy0/18SEKlRA85sew0AmKZYSgIiSaa2uwYwXjGUBES6uPu4dioA3f
6TBETaTG9HALoFKAmItJnWjgCmojsAkoBIlf7h1gGGE8AUdAdAEhCpUgMmtyOAiYqhJCCSZmI7Ahit+EkCImnG5BKAu49S7CQBkT7u/pt5KoATFDpJQJSCT+
URQJ/iJgmIUtCXRwDaBSgJiHIwLo8AxipukoAoBWPzCOA4xU0SEMnTP1QuDyUA3QKUBET61IbK5aEEoNuAkoAoB6PyCOCTipskIEpBrn0ARytukoAoBUflEc
BIxU0SEKVgZB4BjFDcJAFRCo7MI4AjFDdJQJSCI/II4HDFTRIQpeCwPAKoK26ll8Bq4INmviIrkqauJBe/JgHgD4GfNPxayAwHOaDwlFsCoTSc4+6rJIFScy
CPAD5Q3CrDQkmg1PwqjwD2K26SgCgF+/MI4D3FTRIQpeDdPAJ4R3GTBEQpeCePAPYpbpKAJFAK3s4jgP9S3CQBSaAUvJVHAHsVN0lAEigFe/MI4E3FTUgCyd
M/VC4PJYDXFTshCSRPbahcHkoAuxQ7IQmUgl15BLBDcROSQCnYmUcA2xQ3IQmUgq15BLBFcROSQCnY0rIAzEy3AYUkUALMLNc+AIDdCp+QBJLmjaH+43AC+L
niJySBpHmlHQFsJttIIIQkkB79wEvtCGAT2UYCISSB9KiFHM4tgI2KoZAEkmZjOwLYoPgJSSBpNuQWgJlpN6CQBBLGzHa2UwGoDRCSQLpsGu43NCOAp9GdAC
EJpEY/8FRbAggX7Ul0J0BIAqlRA54cLubDrQFA9vkoISSB9Fgdcjh/C2BmLyiOQhJIDzMbdv2u2W8DPqtwCkkgKdY385uaFcBDiqeQBJJiVSECCBfpZ4qnkA
TSEkAzsW1mDQDgAcVTSAJJ8cBwC4BNtwBm9r/Ay4qpkASSYLOZHShyDQDgfsVVSAJJ0HSuNiWAcGHuU1yFJJAEP242js22AJjZo4qrkATix8wea6b/b7UFAP
hX9FyAkARipR/4l1b+QNMCCBdkJXouQEgCsVIDVrYSt6YFEEqKFYqxkASiZkWz5X/LLYCZvQ+sVRsgJIEoy/9nzGx/R1qABu5QGyAkgSjL/zta/UN5BHCbYi
0kgSi5veMCMLP/AdaoDRCSQFTl/5MhNzsrgHABvqc2QEgCUZX/38sTlzwVAGZ2p2IuJIF4MLO7Wln9b2cN4GAxoDZASAJRlP/35P3DuQQQAn+z2gAhCURR/t
+cNw65BBDagDXALlUBQhLo6ey/08yeylP+t9sCANyoKkBIAj2d/W9q53/QrgCWaQwKSaCnLOuZAELZcavGoJAEesIP8pb+hQggBPubGn9CEugJN7R7rm1XAG
a2HXgQLQYKSaBb9JO99HN7TyuAhirgr9BioJAEukUN+Msizq9tAYQq4GmyL5GoChCSQOdn/3Vmtrbd2b8QATRUAVeqChCSQFdm/yuLOqdCBBCqgEeATaoChC
TQ0dl/k5k9WsTsX5gAGqqAr6gKEJJAR2f/rxR5HoUJIFQBjwHrVAUISaAjs//aVl753VUBNFQBV6gKEJJAR2b/JUUfe6ECCFXAc8A/qwoQkkChs//9ZraxyN
m/cAE0VAFLVQUISaDQ2X9pJ463cAGEKuB14Dsaa0ISKISbzeyNomf/jghgoAows6uB99UKCEmgrdL/fTO7plPH2BEBNJhqiVoBkYIEIi79Lx+UU/ELoEEEdw
PPqAoQsUsAeC/C2f9pM1vZacN0jFC2jAO2RxbcScBejX3GAhsVBgCeBOZEdkzjyF75laYAGkRwPfDXEZlVbYniEXssrjezv+lGj0GXJPAaMEGDTYhhJbTFzE
7sxl9W71LyAyxU8gvR1KS8sFt3JrqakJG1AkLESFdK/54IIEhgEzBF1YAQv1b6v2hmp3a73Ohm8gOMAvagxSchGpO/FnLjrW7uS+hJArr7xcA/6LoLcZCLze
xH3f5L6704UzO7F7hL11wIAO7sRfL3TADhWYHLgdfQLkFR7dL/P81sSa+eR+hZDx5OeDTwRq+PRYgeJT/AGGBPr55H6HnSufs84DG0KCiqlfw1YL6Zre7lgd
R7HYkQgGuU/KJC1IBrep38UZXd7r4C+GONDVEBVpjZZTEcSD2S5MfMFpN9XUiIMrPezC6L5SUkMVUAA/+6HfgttQSihH3/TmB8aH0lgENI4Gjgl8AISUCUKP
nfA44D3o7pDUT1mKIUArMPOBk4gPYIiHIkfz/w6diSPzoBNEhgBzA1VACSgEg5+WtkD7/tjPHdg1GX2O4+HXgW7REQ6Sb/DDPbEOtB1mOOYAjcbFUCItHkPz
Pm5I++AmioBM4EnlIlIBJL/mdiP9hkksndZ5DtE5AEROzJf7qZPZvCASeVSO4+GdgUjlsSELEl/wHgVDPbnMpB1xML8magj+yeqtYEREzJ/y5wQhijSAAdIN
xG2Um2oWKnxp2IJPl3kH1kZUfEnxkrRQUwIIG3zWw8enZA9J5nzayPCDf5lFIAAxIIDxDNBFY0mFiIbs36AMvNbGYYi0meSD3VK9Aggcv48H0CkoDoRvLXgK
vN7EspJz+UaCXd3eeSvVmoVOclopz555vZ42U4oVIlirsfA6wFTtRYFR3gF8AZZlaaL0vXS3aB9pjZScCdWhcQBc/6d5jZb1Oyz8qXrlQe6Mnc/YvAvWjnoG
i/37/YzH6Uer9fCQEMksEoYDVwisayyMEmYJ6ZvVXWE6yX/ALuNbOpwDfUEogWS/5vhA91vlXmk61MaezuJwEPA5/SGBdD8Bqw0MxercLJ1it0YX9hZicC16
saEEPM+icCr1blxCu5OObu44D7gFlokbDqiV8DngYuMrMdVQtAvaIXfoeZnQlcCuxXHlSW/cAiM5tN9kBP5dDMl1UENwLXqhqo1Kx/k5ldV/Vg1JX8ThgIxw
I/0fpA6fv8fwKONbPrYvk6jwTQQxo2duw2swuB04B1EkHpEn8dMM3MLgJ2D7r2EoBEcHAwbDSzWcB8so0gEkHaib+J7OGdWcALSnwJoFkRrDazacBn+fDFIx
JBOom/HvhsuIarlfgSQF4RPGpmZ5DdMnxQkYmeB8ie2DsDeFSJLwEUJYK1ZnY+MA74wUfMOKJ3sz3hmowzs8+Hfl+J3wS65dUijU+EufuVZG8jGoduIXY78W
tkL4a90cxuGXxthATQTSmcCVwNLBo0QEXxSQ+wEvh2Cl/eUQtQDZ42s0vNrAZ8GXhSLULhJf4TwJfNrGZmlwJKfgkgunUCgB+a2Vzg48Cf8eGeAsmg9aRfF2
J4pJnNA354iJgLtQBRtwhHAItDi/B5RWRIfgrcA6wwMz2nIQGURgKNi4fzgYuAC4DJFQ/NZuB+4B/NbPXgWAkJoOwyqAPnAQuBc4GZg8rh1K/R4HNYBzwE/A
x40MwOKOklAAmhYfC7+zTgM8BcYDYwdZikijHRIduG+xTwOPCEmW081DkLCUAMLYXjgenANOBUYCIwBRjT40PdDbwE/Jxsr/1GYIOZ7VKySwCiO7I4GjgJmE
C2Kel4si8oHwOMCj9HASOBjwFHhJ9aw+y9P/y8D7wD7CN7IeZeYA/wOrCL7MUZW8lesbZP0RdCCCGEEEIIIYQQQgghhIiR/wMLunxvKj8tigAAAABJRU5Erk
Jggg==";

/**
 * Result of Lib PP initialisation.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$libraryPPCheckOK = false;

/**
 * Activate rescue mode to recovery code problems.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$libraryRescueMode = false;

/**
 * Buffer of option's values.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$optionCache = array();

/**
 * ID authorities of security.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleSecurityAuthorities = array();

/**
 * ID authorities of code.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleCodeAuthorities = array();

/**
 * ID authorities of directory.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleDirectoryAuthorities = array();

/**
 * ID authorities of time.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleTimeAuthorities = array();

/**
 * ID de l'entité locale du serveur.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleServerEntity = '';

/**
 * ID de l'entité par défaut.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleDefaultEntity = '';

/**
 * ID de l'entité en cours.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleGhostPublicEntity = '';

/**
 * Clé privée de l'entité en cours.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleGhostPrivateEntity = '';

/**
 * Mot de passe de l'entité en cours.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleGhostPasswordEntity = '';

/**
 * Liste des entités autorités locale.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleLocalAuthorities = array();

/**
 * Current code branch name (from config) used to find different apps codes.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$codeBranchName = '';

/**
 * Current code branch name used as RID to find different apps codes.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$codeBranchNameRID = '';

/**
 * Current code branch RID (reference) used to find different apps codes.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$codeBranchRID = '';

/**
 * Current code branch NID (node) used to find different apps codes.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$codeBranchNID = '';

/**
 * Metrology - Library PP link read counter.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleMetrologyLinkRead = 0;

/**
 * Metrology - Library PP link verify counter.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleMetrologyLinkVerify = 0;

/**
 * Metrology - Library PP object read counter.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleMetrologyObjectRead = 0;

/**
 * Metrology - Library PP object verify counter.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleMetrologyObjectVerify = 0;

/**
 * Metrology - Library PP timers.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$nebuleMetrologyTimers = array();

/**
 * First run - EID of an alternative puppetmaster.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$firstPuppetmasterEid = '';

/**
 * First run - EID of optional subordination.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$firstSubordinationEID = '';

/**
 * Remember on a local entity file if we are on the first launch.
 * @noinspection PhpUnusedLocalVariableInspection
 */
$needFirstSynchronization = false;

// Cache of many search results and content.
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadObjText1line = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadObjName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadObjSize = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityType = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityLoc = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityFName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityPName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntitySName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadBlocLinks = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadBlocLinksSize = 0;
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadEntityFullName = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheFindObjType = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadObjTypeMime = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheReadObjTypeHash = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsText = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsBanned = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsSuppr = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsPublicKey = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsPrivateKey = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheIsEncrypt = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheFindPrivKey = '';
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheLibrary_o_vr = array();
/** @noinspection PhpUnusedLocalVariableInspection */
$nebuleCacheLibrary_l_grx = array();

function lib_getOptionAsString(string $name): string {
    global $optionCache;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($name === '' || !isset(LIB_CONFIGURATIONS_TYPE[$name]) || LIB_CONFIGURATIONS_TYPE[$name] !== 'string') {
        return '';
    }

    if (isset($optionCache[$name])) {
        return $optionCache[$name];
    }

    $result = lib_getOptionFromFile($name);
    if ($result === '' && isset(LIB_CONFIGURATIONS_DEFAULT[$name])) {
        $result = LIB_CONFIGURATIONS_DEFAULT[$name];
    }

    $optionCache[$name] = $result;
    return $result;
}

function lib_getOptionAsBool(string $name): bool {
    global $optionCache;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($name === '' || !isset(LIB_CONFIGURATIONS_TYPE[$name]) || LIB_CONFIGURATIONS_TYPE[$name] !== 'boolean') {
        return false;
    }

    if (isset($optionCache[$name])) {
        return $optionCache[$name];
    }

    $value = lib_getOptionFromFile($name);
    if ($value === '' && isset(LIB_CONFIGURATIONS_DEFAULT[$name])) {
        $value = LIB_CONFIGURATIONS_DEFAULT[$name];
    }

    $result = $value === 'true';

    $optionCache[$name] = $result;
    return $result;
}

function lib_getOptionAsInt(string $name): int {
    global $optionCache;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($name === '' || !isset(LIB_CONFIGURATIONS_TYPE[$name]) || LIB_CONFIGURATIONS_TYPE[$name] !== 'integer') {
        return 0;
    }

    if (isset($optionCache[$name])) {
        return $optionCache[$name];
    }

    $value = lib_getOptionFromFile($name);
    if ($value === '' && isset(LIB_CONFIGURATIONS_DEFAULT[$name])) {
        $value = LIB_CONFIGURATIONS_DEFAULT[$name];
    }

    $result = (int)$value;

    $optionCache[$name] = $result;
    return $result;
}

function lib_getOptionFromFile(string $name): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (file_exists(LIB_LOCAL_ENVIRONMENT_FILE)) {
        $file = file(LIB_LOCAL_ENVIRONMENT_FILE, FILE_SKIP_EMPTY_LINES | FILE_IGNORE_NEW_LINES);
        if ($file !== false) {
            foreach ($file as $line) {
                $line = trim((string)htmlspecialchars($line));

                if ($line === '' || $line[0] === "#" || !str_contains($line, '=')) {
                    continue;
                }

                if (trim((string)strtok($line, '=')) === $name) {
                    return trim((string)strtok('='));
                }
            }
        }
    }
    return '';
}

/**
 * Metrology - Incrementing one stat counter.
 *
 * @param string $type
 * @return void
 */
function lib_incrementMetrology(string $type): void {
    global $nebuleMetrologyLinkRead, $nebuleMetrologyLinkVerify, $nebuleMetrologyObjectRead, $nebuleMetrologyObjectVerify;
    log_add('track functions type=' . $type, 'debug', __FUNCTION__, '1111c0de');

    switch ($type) {
        case 'lr':
            $nebuleMetrologyLinkRead++;
            break;
        case 'lv':
            $nebuleMetrologyLinkVerify++;
            break;
        case 'or':
            $nebuleMetrologyObjectRead++;
            break;
        case 'ov':
            $nebuleMetrologyObjectVerify++;
            break;
    }
}

/**
 * Metrology - Return one stat counter.
 *
 * @param string $type
 * @return string
 */
function lib_getMetrology(string $type): string {
    global $nebuleMetrologyLinkRead, $nebuleMetrologyLinkVerify, $nebuleMetrologyObjectRead, $nebuleMetrologyObjectVerify;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $return = '';
    switch ($type) {
        case 'lr':
            $return = (string)$nebuleMetrologyLinkRead;
            break;
        case 'lv':
            $return = (string)$nebuleMetrologyLinkVerify;
            break;
        case 'or':
            $return = (string)$nebuleMetrologyObjectRead;
            break;
        case 'ov':
            $return = (string)$nebuleMetrologyObjectVerify;
            break;
    }
    return $return;
}

/**
 * Metrology - Set one stat timer.
 *
 * @param string $type
 * @return void
 */
function lib_setMetrologyTimer(string $type): void {
    global $nebuleMetrologyTimers, $metrologyStartTime;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $nebuleMetrologyTimers[$type] = sprintf('%01.4fs', microtime(true) - $metrologyStartTime);
}

/**
 * Metrology - Get one stat timer.
 *
 * @param string $type
 * @return string
 */
function lib_getMetrologyTimer(string $type): string {
    global $nebuleMetrologyTimers;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    return $nebuleMetrologyTimers[$type] ?? '';
}

/**
 * Initialize nebule procedural library.
 *
 * @return boolean
 */
function lib_init(): bool {
    global $nebuleLocalAuthorities, $libraryPPCheckOK, $libraryRescueMode, $needFirstSynchronization;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // Détecte la bibliothèque cryptographique disponible (openssl, sodium).
    crypto_detectLibrary();

    // Initialize i/o.
    if (!io_open()) {
        bootstrap_setBreak('81', __FUNCTION__);
        return false;
    }

    // Pour la suite, seul le puppetmaster est enregistré.
    // Une fois les autres entités trouvées, ajoute les autres autorités.
    // Cela empêche qu'une entité compromise ne génère un lien qui passerait avant le puppetmaster
    //   dans la recherche par référence nebFindByRef.
    $puppetmaster = lib_getOptionAsString('puppetmaster');
    if (!ent_checkPuppetmaster($puppetmaster)) {
        bootstrap_setBreak('82', __FUNCTION__);
        $needFirstSynchronization = true;
        return false;
    }
    $nebuleLocalAuthorities = array($puppetmaster);

    // Search and check global authorities.
    $nebuleSecurityAuthorities = ent_getSecurityAuthorities(false);
    if (!ent_checkSecurityAuthorities($nebuleSecurityAuthorities)) {
        $nebuleSecurityAuthorities = ent_getSecurityAuthorities(true);
        if (!ent_checkSecurityAuthorities($nebuleSecurityAuthorities)) {
            // Fetch the designated authorities keys and links, and clear the
            // public/private key caches before checking again.
            ent_syncAuthorities($nebuleSecurityAuthorities);
            if (!ent_checkSecurityAuthorities($nebuleSecurityAuthorities)) {
                bootstrap_setBreak('83', __FUNCTION__);
                $needFirstSynchronization = true;
                return false;
            }
        }
    }
    $nebuleCodeAuthorities = ent_getCodeAuthorities(false);
    if (!ent_checkCodeAuthorities($nebuleCodeAuthorities)) {
        $nebuleCodeAuthorities = ent_getCodeAuthorities(true);
        if (!ent_checkCodeAuthorities($nebuleCodeAuthorities)) {
            ent_syncAuthorities($nebuleCodeAuthorities);
            if (!ent_checkCodeAuthorities($nebuleCodeAuthorities)) {
                bootstrap_setBreak('84', __FUNCTION__);
                $needFirstSynchronization = true;
                return false;
            }
        }
    }
    // Les autorités de code ne sont pas des autorités locales : leurs liens
    // de code sont reconnus par leur rôle propre, via lib_getCodeSigners().

    $nebuleTimeAuthorities = ent_getTimeAuthorities(false);
    if (!ent_checkTimeAuthorities($nebuleTimeAuthorities)) {
        $nebuleTimeAuthorities = ent_getTimeAuthorities(true);
        if (!ent_checkTimeAuthorities($nebuleTimeAuthorities)) {
            ent_syncAuthorities($nebuleTimeAuthorities);
            if (!ent_checkTimeAuthorities($nebuleTimeAuthorities)) {
                bootstrap_setBreak('85', __FUNCTION__);
                $needFirstSynchronization = true;
                return false;
            }
        }
    }

    $nebuleDirectoryAuthorities = ent_getDirectoryAuthorities(false);
    if (!ent_checkDirectoryAuthorities($nebuleDirectoryAuthorities)) {
        $nebuleDirectoryAuthorities = ent_getDirectoryAuthorities(true);
        if (!ent_checkDirectoryAuthorities($nebuleDirectoryAuthorities)) {
            ent_syncAuthorities($nebuleDirectoryAuthorities);
            if (!ent_checkDirectoryAuthorities($nebuleDirectoryAuthorities)) {
                bootstrap_setBreak('86', __FUNCTION__);
                $needFirstSynchronization = true;
                return false;
            }
        }
    }

    $libraryRescueMode = lib_getModeRescue();

    lib_setServerEntity($libraryRescueMode);
    lib_setDefaultEntity($libraryRescueMode);
    lib_setPublicEntity();

    $libraryPPCheckOK = true;
    return true;
}

/**
 * Get and check local server entity.
 * If not found, use puppetmaster for temporary replacement.
 *
 * @param bool $rescueMode
 * @return void
 */
function lib_setServerEntity(bool $rescueMode): void {
    global $nebuleServerEntity, $nebuleLocalAuthorities, $needFirstSynchronization;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (file_exists(LIB_LOCAL_ENTITY_FILE) && is_file(LIB_LOCAL_ENTITY_FILE))
    {
        $nebuleServerEntity = htmlspecialchars(strtok(trim((string)file_get_contents(LIB_LOCAL_ENTITY_FILE, false, null, 0, LIB_NID_MAX_HASH_SIZE)), "\n"), FILTER_FLAG_ENCODE_LOW);
        if (!ent_checkIsPublicKey($nebuleServerEntity))
        {
            bootstrap_setBreak('62', __FUNCTION__);
            $nebuleServerEntity = '';
            $needFirstSynchronization = true;
        }
    } else {
        bootstrap_setBreak('61', __FUNCTION__);
        $nebuleServerEntity = '';
        $needFirstSynchronization = true;
    }

    if ($nebuleServerEntity === '') {
        $nebuleServerEntity = lib_getOptionAsString('puppetmaster');
    }

    if (lib_getOptionAsBool('permitServerEntityAsAuthority') && !$rescueMode) {
        $nebuleLocalAuthorities[] = $nebuleServerEntity;
    }
}

/**
 * Get and check default entity.
 *
 * @param bool $rescueMode
 * @return void
 */
function lib_setDefaultEntity(bool $rescueMode): void {
    global $nebuleDefaultEntity, $nebuleServerEntity, $nebuleLocalAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $nebuleDefaultEntity = lib_getOptionAsString('defaultEntity');
    if (!ent_checkIsPublicKey($nebuleDefaultEntity)) {
        $nebuleDefaultEntity = $nebuleServerEntity;
    }

    if (lib_getOptionAsBool('permitDefaultEntityAsAuthority') && !$rescueMode) {
        $nebuleLocalAuthorities[] = $nebuleDefaultEntity;
    }
}

function lib_setPublicEntity(): void {
    global $nebuleGhostPublicEntity, $nebuleDefaultEntity;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!ent_checkIsPublicKey($nebuleGhostPublicEntity)) {
        $nebuleGhostPublicEntity = $nebuleDefaultEntity;
    }
}

function lib_getModeRescue(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $askRescue = false;
    if (filter_has_var(INPUT_GET, LIB_ARG_RESCUE_MODE)
        || filter_has_var(INPUT_POST, LIB_ARG_RESCUE_MODE)) {
        log_add('input ' . LIB_ARG_RESCUE_MODE . ' ask rescue mode', 'info', __FUNCTION__, 'a94208b9');
        $askRescue = true;
    }

    if (lib_getOptionAsBool('modeRescue') === true
        || (lib_getOptionAsBool('permitOnlineRescue') === true
            && $askRescue
        )
    ) {
        log_add('lib init : rescue mode activated', 'warn', __FUNCTION__, 'ad7056e9');
        return true;
    }
    return false;
}



/**
 * I/O - Start I/O subsystem with checks.
 *
 * @return boolean
 */
function io_open(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return !(!io_checkLinkFolder() || !io_checkObjectFolder());
}

/**
 * I/O - Check folder status and writeability for links.
 *
 * @return boolean
 */
function io_checkLinkFolder(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!file_exists(LIB_LOCAL_LINKS_FOLDER)) {
        io_createLinkFolder();
    }
    if (!file_exists(LIB_LOCAL_LINKS_FOLDER) || !is_dir(LIB_LOCAL_LINKS_FOLDER)) {
        bootstrap_setBreak('22', __FUNCTION__);
        return false;
    }

    if (lib_getOptionAsBool('permitWrite') && lib_getOptionAsBool('permitWriteLink')) {
        $data = crypto_getPseudoRandom(2048);
        $name = LIB_LOCAL_LINKS_FOLDER . '/writest' . bin2hex(crypto_getPseudoRandom(8));
        if (file_put_contents($name, $data) === false) {
            bootstrap_setBreak('23', __FUNCTION__);
            return false;
        }
        if (!file_exists($name) || !is_file($name)) {
            bootstrap_setBreak('23', __FUNCTION__);
            return false;
        }
        $read = file_get_contents($name, false, null, 0, 2400);
        if ($data !== $read) {
            bootstrap_setBreak('23', __FUNCTION__);
            return false;
        }
        if (!unlink($name)) {
            bootstrap_setBreak('23', __FUNCTION__);
            return false;
        }
    }

    return true;
}

/**
 * I/O - Check folder status and writeability for objects.
 *
 * @return boolean
 */
function io_checkObjectFolder(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!file_exists(LIB_LOCAL_OBJECTS_FOLDER)) {
        io_createObjectFolder();
    }
    if (!file_exists(LIB_LOCAL_OBJECTS_FOLDER) || !is_dir(LIB_LOCAL_OBJECTS_FOLDER)) {
        bootstrap_setBreak('24', __FUNCTION__);
        return false;
    }

    if (lib_getOptionAsBool('permitWrite') && lib_getOptionAsBool('permitWriteObject')) {
        $data = crypto_getPseudoRandom(2048);
        $name = LIB_LOCAL_OBJECTS_FOLDER . '/writest' . bin2hex(crypto_getPseudoRandom(8));
        if (file_put_contents($name, $data) === false) {
            bootstrap_setBreak('25', __FUNCTION__);
            return false;
        }
        if (!file_exists($name) || !is_file($name)) {
            bootstrap_setBreak('25', __FUNCTION__);
            return false;
        }
        $read = file_get_contents($name, false, null, 0, 2400);
        if ($data !== $read) {
            bootstrap_setBreak('25', __FUNCTION__);
            return false;
        }
        if (!unlink($name)) {
            bootstrap_setBreak('25', __FUNCTION__);
            return false;
        }
    }

    return true;
}

/**
 * I/O - Try to create folder for links.
 *
 * @return boolean
 */
function io_createLinkFolder(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (lib_getOptionAsBool('permitWrite')
        && lib_getOptionAsBool('permitWriteLink')
        && !file_exists(LIB_LOCAL_LINKS_FOLDER)
    ) {
        return mkdir(LIB_LOCAL_LINKS_FOLDER);
    }

    return false;
}

/**
 * I/O - Try to create folder for objects.
 *
 * @return boolean
 */
function io_createObjectFolder(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (lib_getOptionAsBool('permitWrite')
        && lib_getOptionAsBool('permitWriteObject')
        && !file_exists(LIB_LOCAL_OBJECTS_FOLDER)
    ) {
        return mkdir(LIB_LOCAL_OBJECTS_FOLDER);
    }

    return false;
}

/**
 * I/O - Check if node link's file is present, which mean node have one or more links.
 *
 * @param string $nid
 * @return boolean
 */
function io_checkNodeHaveLink(string $nid): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (file_exists(LIB_LOCAL_LINKS_FOLDER . '/' . $nid)) {
        return true;
    }
    return false;
}

/**
 * I/O - Check if node object's content is present, which mean node is an object with a content.
 *
 * @param string $nid
 * @return boolean
 */
function io_checkNodeHaveContent(string $nid): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (file_exists(LIB_LOCAL_OBJECTS_FOLDER . '/' . $nid)) {
        return true;
    }
    return false;
}

/**
 * I/O - Read object's links.
 * Return array of links, one string per link, maybe empty.
 *
 * @param string  $nid
 * @param array   $lines
 * @param integer $maxLinks
 * @return array
 */
function io_blockLinksRead(string $nid, array &$lines, int $maxLinks = 0): array {
    // Per-request cache of block link files, keyed by node ID.
    // Kept coherent with writes by io_blockLinkWrite().
    // The maxLinks argument is ignored on a cache hit.
    // The total cached volume is capped by LIB_CACHE_READ_MAX_BYTES.
    global $nebuleCacheReadBlocLinks, $nebuleCacheReadBlocLinksSize;
    if (isset($nebuleCacheReadBlocLinks[$nid])) {
        foreach ($nebuleCacheReadBlocLinks[$nid] as $i => $line) {
            $lines[$i] = $line;
        }
        return $lines;
    }

    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $count = 0;

    if (!nod_checkNID($nid) || !io_checkNodeHaveLink($nid)) {
        return $lines;
    }
    if ($maxLinks === 0) {
        $maxLinks = lib_getOptionAsInt('ioReadMaxLinks');
    }

    $links = file(LIB_LOCAL_LINKS_FOLDER . '/' . $nid);
    if ($links !== false) {
        foreach ($links as $link) {
            $lines [$count] = $link;
            lib_incrementMetrology('lr');
            $count++;
            if ($count > $maxLinks) {
                break 1;
            }
        }
    }

    $size = 0;
    foreach ($lines as $line) {
        $size += strlen((string)$line);
    }
    if ($nebuleCacheReadBlocLinksSize + $size <= LIB_CACHE_READ_MAX_BYTES) {
        $nebuleCacheReadBlocLinksSize += $size;
        $nebuleCacheReadBlocLinks[$nid] = $lines;
    }
    return $lines;
}

/**
 * I/O - Write a link to a node.
 *
 * @param string $nid
 * @param string $block
 * @return boolean
 */
function io_blockLinkWrite(string $nid, string &$block): bool {
    global $nebuleCacheReadBlocLinks;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteLink')
        || $nid === ''
    ) {
        return false;
    }

    // Check if link not already present on file, using the read cache if loaded.
    if (isset($nebuleCacheReadBlocLinks[$nid])) {
        foreach ($nebuleCacheReadBlocLinks[$nid] as $k) {
            if (trim((string)$k) === trim($block)) {
                return true;
            }
        }
    } elseif (file_exists(LIB_LOCAL_LINKS_FOLDER . '/' . $nid)) {
        $l = file(LIB_LOCAL_LINKS_FOLDER . '/' . $nid, FILE_SKIP_EMPTY_LINES);
        if ($l !== false) {
            foreach ($l as $k) {
                if (trim((string)$k) === trim($block)) {
                    return true;
                }
            }
        }
    }

    // Write link on file.
    $result = file_put_contents(LIB_LOCAL_LINKS_FOLDER . '/' . $nid, "$block\n", FILE_APPEND) !== false;

    // Keep the read cache coherent with the file.
    if ($result && isset($nebuleCacheReadBlocLinks[$nid])) {
        $nebuleCacheReadBlocLinks[$nid][] = "$block\n";
    }

    return $result;
}

/**
 * I/O - Synchronize links from another location.
 *
 * @param string $nid
 * @param string $location
 * @return bool
 */
function io_blockLinkSynchronize(string $nid, string $location): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteLink')
        || !lib_getOptionAsBool('permitSynchronizeLink')
        || !nod_checkNID($nid)
        || $location === ''
        //|| !is_string($location) // TODO renforcer la vérification de l'URL.
        || nod_checkBanned($nid)
    ) {
        return false;
    }

    log_add('ressource=' . $location . '/l/' . $nid, 'info', __FUNCTION__, '00000000');
    if (!io_checkExistOverHTTP($location . '/l/' . $nid)) {
        return false;
    }

    $ressource = @fopen($location . '/l/' . $nid, 'rb');
    if ($ressource) {
        while (($line = fgets($ressource)) !== false) {
            blk_write(trim($line));
        }
        fclose($ressource);
    }
    return true;
}

/**
 * I/O - Read object content.
 * Return the read data from an object.
 *
 * @param string  $nid
 * @param integer $maxData
 * @return string
 */
function io_objectRead(string $nid, int $maxData = 0): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($maxData === 0) {
        $maxData = lib_getOptionAsInt('ioReadMaxData');
    }
    if (!nod_checkNID($nid) || !io_checkNodeHaveContent($nid)) {
        return '';
    }

    $result = file_get_contents(LIB_LOCAL_OBJECTS_FOLDER . '/' . $nid, false, null, 0, $maxData);
    if ($result === false) {
        $result = '';
    }
    lib_incrementMetrology('or');

    return $result;
}

/**
 * I/O - Write object content.
 * This function do not verify data and OID correlation.
 *
 * @param string $data
 * @param string $oid
 * @return boolean
 */
function io_objectWrite(string &$data, string $oid = '0'): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($data === ''
        || !lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteObject')
    ) {
        return false;
    }

    if (strlen($oid) < LIB_NID_MIN_NONE_SIZE) {
        return false;
    }

    if (io_checkNodeHaveContent($oid)) {
        return true;
    }

    if (file_put_contents(LIB_LOCAL_OBJECTS_FOLDER . '/' . $oid, $data) === false) {
        return false;
    }
    return true;
}

/**
 * I/O - Synchronize object content from other location.
 *
 * @param string $nid
 * @param string $location
 * @return bool
 */
function io_objectSynchronize(string $nid, string $location): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteObject')
        || !lib_getOptionAsBool('permitSynchronizeObject')
        || !nod_checkNID($nid)
        || $location === ''
        //|| !is_string($location) // TODO renforcer la vérification de l'URL.
        || nod_checkBanned($nid)
    ) {
        return false;
    }

    if (io_checkNodeHaveContent($nid)) {
        return true;
    }

    if (!io_checkExistOverHTTP($location . '/o/' . $nid)) {
        return false;
    }

    // Téléchargement de l'objet via un fichier temporaire.
    $tmpId = bin2hex(crypto_getPseudoRandom(8));
    $tmpIdName = 'io_objectSynchronize' . $tmpId . '-' . $nid;
    $distobj = fopen($location . '/o/' . $nid, 'rb');
    if ($distobj) {
        $localobj = fopen(LIB_LOCAL_OBJECTS_FOLDER . '/' . $tmpIdName, 'wb');
        if ($localobj) {
            while (($line = fgets($distobj, lib_getOptionAsInt('ioReadMaxData'))) !== false) {
                fwrite($localobj, $line);
            }
            fclose($localobj);
            $algo = nod_getAlgo($nid);
            log_add('nid=' . $nid . ' algo=' . $algo, 'warn', __FUNCTION__, '00000000');
            if ($algo !== '') {
                $hash = crypto_getFileHash($tmpIdName, crypto_getTranslatedHashAlgo($algo));
            } else {
                $hash = 'invalid';
            }

            if ($hash . '.' . $algo === $nid) {
                rename(LIB_LOCAL_OBJECTS_FOLDER . '/' . $tmpIdName, LIB_LOCAL_OBJECTS_FOLDER . '/' . $nid);
            } else {
                unlink(LIB_LOCAL_OBJECTS_FOLDER . '/' . $tmpIdName);
            }
        }
        fclose($distobj);
    }

    if (io_checkNodeHaveContent($nid)) {
        return true;
    }
    return false;
}

/**
 * I/O - Suppress object content.
 *
 * @param string $nid
 * @return boolean
 */
function io_objectDelete(string $nid): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite') || !lib_getOptionAsBool('permitWriteObject') || $nid === '') {
        return false;
    }
    if (!io_checkNodeHaveContent($nid)) {
        return true;
    }

    if (!unlink(LIB_LOCAL_OBJECTS_FOLDER . '/' . $nid)) {
        log_add('Unable to delete file.', 'error', __FUNCTION__, '991b11a1');
        return false;
    }
    return true;
}

/**
 * Vérifie la présence d'un fichier ou dossier via HTTP.
 *
 * @param string $location
 * @return boolean
 */
function io_checkExistOverHTTP(string $location): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $url = parse_url($location);

    $handle = fsockopen($url['host'], 80, $errno, $errstr, 1);
    if ($handle === false) {
        return false;
    }

    $out = "HEAD " . $url['path'] . " HTTP/1.1\r\n" . "Host: " . $url['host'] . "\r\n" . "Connection: Close\r\n\r\n";
    $response = '';

    fwrite($handle, $out);
    while (!feof($handle)) {
        $response .= fgets($handle, 20);
        if ($response !== '') {
            break;
        }
    }
    fclose($handle);

    $pos = strpos($response, ' ');
    if ($pos === false) {
        return false;
    }

    $code = substr($response, $pos + 1, 3);
    return $code === '200';
}

/**
 * I/O - Include code from object.
 *
 * @param string $nid
 * @return boolean
 */
function io_objectInclude(string $nid): bool {
    /** @noinspection PhpUnusedLocalVariableInspection */
    global $loggerSessionID, // Used by lib include.
           $metrologyStartTime; // Used by lib include.
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!nod_checkNID($nid)
        || !io_checkNodeHaveContent($nid)
    ) {
        return false;
    }

    $result = true;
    log_add('include code NID=' . $nid, 'info', __FUNCTION__, 'ec10ca1d');
    try {
        include_once(LIB_LOCAL_OBJECTS_FOLDER . '/' . $nid);
    } catch (\Throwable $e) {
        log_add('error include code NID=' . $nid .' ('  . $e->getCode() . ') : ' . $e->getFile()
            . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
            . $e->getTraceAsString(), 'error', __FUNCTION__, 'fa2f570a');
        $result = false;
    }
    return $result;
}

/**
 * I/O - End of work on the I/O subsystem.
 *
 * @return void
 */
function io_close(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    // Nothing to do for the local filesystem.
}

/**
 * Crypto - Translate a library algo name into an OpenSSL algo name.
 *
 * @param string $algo
 * @return string
 */
function crypto_getTranslatedHashAlgo(string $algo): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($algo === '') {
        $algo = lib_getOptionAsString('cryptoHashAlgorithm');
    }

    $translatedAlgo = HASH_MAP[$algo] ?? '';

    if ($translatedAlgo === '') {
        log_add('hash algo have an unknown value (' . $algo . ')', 'error', __FUNCTION__, 'b7627066');
        $algo = LIB_CONFIGURATIONS_DEFAULT['cryptoHashAlgorithm'];
        $translatedAlgo = HASH_MAP[$algo] ?? '';
    }
    if ($translatedAlgo === '') {
        log_add('invalid default cryptoHashAlgorithm configuration (' . $algo . ')', 'error', __FUNCTION__, 'ad728da9');
        $translatedAlgo = DEFAULT_FALLBACK_HASH;
    }

    return $translatedAlgo;
}

/**
 * Crypto - Calculate hash of data with algo.
 * Use OpenSSL library.
 *
 * @param string $algo
 * @param string $data
 * @return string
 */
function crypto_getDataHash(string &$data, string $algo = ''): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return hash(crypto_getTranslatedHashAlgo($algo), $data);
}

/**
 * Crypto - Calculate hash of file data with algo.
 * File must be on the objects folder.
 * Use OpenSSL library.
 *
 * @param string $algo
 * @param string $file
 * @return string
 */
function crypto_getFileHash(string $file, string $algo = ''): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return hash_file(crypto_getTranslatedHashAlgo($algo), LIB_LOCAL_OBJECTS_FOLDER . '/' . $file);
}

/**
 * Crypto - Generate pseudo random number
 * Use the PHP core CSPRNG (random_bytes), no crypto library needed.
 *
 * @param int $count
 * @return string
 */
function crypto_getPseudoRandom(int $count = 32): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($count <= 0) {
        return '';
    }
    try {
        return random_bytes($count);
    } catch (\Throwable $e) {
        log_add('random bytes generation failed', 'error', __FUNCTION__, '5f607182');
        return '';
    }
}

/**
 * Crypto - Detect the available cryptographic library.
 * Priorité à OpenSSL (RSA, DSA, EC), repli sur Sodium (ed25519, x25519).
 * Le résultat est mis en cache pour la requête en cours.
 *
 * @return string
 */
function crypto_detectLibrary(): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    static $library = null;

    if ($library !== null) {
        return $library;
    }
    if (extension_loaded(LIB_CRYPTO_LIBRARY_OPENSSL)) {
        $library = LIB_CRYPTO_LIBRARY_OPENSSL;
    } elseif (extension_loaded(LIB_CRYPTO_LIBRARY_SODIUM)) {
        $library = LIB_CRYPTO_LIBRARY_SODIUM;
    } else {
        $library = '';
        log_add('no crypto library available (openssl, sodium)', 'error', __FUNCTION__, '4d5e6f70');
    }
    if ($library !== '') {
        log_add('crypto library detected: ' . $library, 'info', __FUNCTION__, '5e6f7081');
    }
    return $library;
}

/**
 * Crypto - Parse an encapsulated sodium key 'sod1.<algo>.<mode>.<hex>'.
 *
 * @param string $key
 * @return array|false
 */
function crypto_sodium_parseKey(string $key): array|false {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!str_starts_with(trim($key), LIB_CRYPTO_KEY_PREFIX)) {
        return false;
    }
    // 'sod1.<algo>.<mode>.<hex>' où <algo> peut contenir des points
    // ('ed25519.256') : hex et mode se prennent depuis la fin.
    $parts = explode('.', trim($key));
    if (count($parts) < 4) {
        return false;
    }
    $hex = (string)array_pop($parts);
    $mode = (string)array_pop($parts);
    array_shift($parts);
    $algo = implode('.', $parts);
    if ($algo === ''
        || !ctype_xdigit($hex)
    ) {
        return false;
    }
    return array('algo' => $algo, 'mode' => $mode, 'hex' => $hex);
}

/**
 * Crypto - Unwrap a sodium secret key from a password protected envelope.
 *
 * @param string $privateKeyHex
 * @param string $password
 * @return string|false
 */
function crypto_sodium_unwrapSecretKey(string $privateKeyHex, string $password): string|false {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    try {
        $bin = hex2bin($privateKeyHex);
        if ($bin === false) {
            return false;
        }
        $saltLength = \SODIUM_CRYPTO_PWHASH_SALTBYTES;
        $nonceLength = \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
        if (strlen($bin) <= $saltLength + $nonceLength) {
            return false;
        }
        $salt = substr($bin, 0, $saltLength);
        $nonce = substr($bin, $saltLength, $nonceLength);
        $ciphertext = substr($bin, $saltLength + $nonceLength);
        $key = \sodium_crypto_pwhash(
            \SODIUM_CRYPTO_SECRETBOX_KEYBYTES,
            $password,
            $salt,
            \SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
            \SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE
        );
        $secret = \sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
        \sodium_memzero($key);
        return $secret;
    } catch (\Throwable $e) {
        log_add('unwrap secret key failed', 'debug', __FUNCTION__, 'b4c5d6e7');
        return false;
    }
}

/**
 * Crypto - Sign data with a sodium private key 'sod1.<algo>.<mode>.<hex>'.
 *
 * @param string $data
 * @param string $privateKey
 * @param string $password
 * @return string
 * @throws \SodiumException
 */
function crypto_sodium_sign(string $data, string $privateKey, string $password): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!extension_loaded(LIB_CRYPTO_LIBRARY_SODIUM)) {
        log_add('sodium library unavailable to sign', 'error', __FUNCTION__, '708192a3');
        return '';
    }
    $parsedKey = crypto_sodium_parseKey($privateKey);
    if ($parsedKey === false
        || $parsedKey['algo'] !== LIB_CRYPTO_ALGORITHM_ED25519
        || !in_array($parsedKey['mode'], array(LIB_CRYPTO_KEY_MODE_RAW, LIB_CRYPTO_KEY_MODE_WRAPPED), true)
    ) {
        log_add('private key not usable to sign with sodium', 'error', __FUNCTION__, '8192a3b4');
        return '';
    }

    if ($parsedKey['mode'] === LIB_CRYPTO_KEY_MODE_RAW) {
        $secretKeyBin = hex2bin($parsedKey['hex']);
    } else {
        if ($password === '') {
            log_add('empty password to unwrap private key', 'error', __FUNCTION__, '6f708192');
            return '';
        }
        $secretKeyBin = crypto_sodium_unwrapSecretKey($parsedKey['hex'], $password);
    }
    if ($secretKeyBin === false || $secretKeyBin === '') {
        log_add('unable to read private key to sign with sodium', 'error', __FUNCTION__, '92a3b4c5');
        return '';
    }

    try {
        $signatureBin = \sodium_crypto_sign_detached($data, $secretKeyBin);
    } catch (\Throwable $e) {
        \sodium_memzero($secretKeyBin);
        log_add('sodium sign failed', 'error', __FUNCTION__, 'a3b4c5d6');
        return '';
    }
    \sodium_memzero($secretKeyBin);
    return bin2hex($signatureBin);
}

/**
 * Crypto - Verify a sodium signature with a public key 'sod1.<algo>.pub.<hex>'.
 *
 * @param string $sign
 * @param string $data
 * @param string $publicKey
 * @return bool
 */
function crypto_sodium_verify(string $sign, string $data, string $publicKey): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!extension_loaded(LIB_CRYPTO_LIBRARY_SODIUM)) {
        log_add('sodium library unavailable to verify', 'error', __FUNCTION__, 'f8091ab2');
        return false;
    }
    $parsedKey = crypto_sodium_parseKey($publicKey);
    if ($parsedKey === false
        || $parsedKey['algo'] !== LIB_CRYPTO_ALGORITHM_ED25519
        || $parsedKey['mode'] !== LIB_CRYPTO_KEY_MODE_PUB
    ) {
        log_add('public key not usable to verify with sodium', 'error', __FUNCTION__, '0a1b2c3d');
        return false;
    }
    $publicKeyBin = hex2bin($parsedKey['hex']);
    $signBin = pack('H*', $sign);
    if ($publicKeyBin === false || $publicKeyBin === '') {
        return false;
    }

    try {
        $verifyOK = \sodium_crypto_sign_verify_detached($signBin, $data, $publicKeyBin);
    } catch (\Throwable $e) {
        log_add('sodium verify failed', 'error', __FUNCTION__, '1a2b3c4d');
        return false;
    }
    if ($verifyOK) {
        log_add('ok sign', 'debug', __FUNCTION__, '2b3c4d5e');
    } else {
        log_add('invalid sign', 'error', __FUNCTION__, '3c4d5e6f');
    }
    return $verifyOK;
}

/**
 * Crypto - Parse an encapsulated PQC key 'pqc1.<algo>.<mode>.<material>'.
 * Same format as the library (CryptoPqc::KEY_PREFIX). The <algo> can carry
 * dots ('slhdsa.sha2.192s') : mode and material are taken from the end.
 * The material format depends on the mode and is checked by the caller.
 *
 * @param string $key
 * @return array|false
 */
function crypto_pqc_parseKey(string $key): array|false {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!str_starts_with(trim($key), LIB_CRYPTO_PQC_KEY_PREFIX)) {
        return false;
    }
    $parts = explode('.', trim($key));
    if (count($parts) < 4) {
        return false;
    }
    $material = (string)array_pop($parts);
    $mode = (string)array_pop($parts);
    array_shift($parts);
    $algo = implode('.', $parts);
    if ($algo === ''
        || $material === ''
    ) {
        return false;
    }
    return array('algo' => $algo, 'mode' => $mode, 'material' => $material);
}

/**
 * Crypto - Detect the usable path to verify PQC signatures (ML-DSA, SLH-DSA).
 * Probed once per request with the embedded SLH-DSA-SHA2-192s test vector :
 *  - 'native' : the PHP openssl extension does the one-shot verification.
 *    Available from PHP 8.6 with OpenSSL 3.5+ ; on PHP 8.4/8.5 the extension
 *    refuses any digest for these keys ('invalid digest'), the probe fails ;
 *  - 'cli' : the openssl binary (>= 3.5) verifies by 'pkeyutl -rawin' ;
 *  - '' : nothing usable, PQC signatures can not be verified on this host.
 *
 * @return string
 */
function crypto_pqc_detectVerifyPath(): string {
    static $path = null;
    if ($path !== null) {
        return $path;
    }

    $path = '';
    $probeSign = pack('H*', LIB_CRYPTO_PQC_PROBE_SIGNATURE);

    // Chemin natif : l'extension openssl de PHP, sans digest (one-shot).
    if (extension_loaded(LIB_CRYPTO_LIBRARY_OPENSSL)) {
        $probeKey = openssl_pkey_get_public(LIB_CRYPTO_PQC_PROBE_PUBLIC_KEY);
        if ($probeKey !== false
            && openssl_verify(LIB_CRYPTO_PQC_PROBE_DATA, $probeSign, $probeKey) === 1
        ) {
            $path = 'native';
        }
    }

    // Repli : le binaire openssl du système.
    if ($path === '' && function_exists('proc_open')) {
        if (crypto_pqc_cliVerify(LIB_CRYPTO_PQC_PROBE_PUBLIC_KEY, LIB_CRYPTO_PQC_PROBE_DATA, $probeSign)) {
            $path = 'cli';
        }
    }

    if ($path === '') {
        log_add('no PQC sign verification path available on this host', 'warning', __FUNCTION__, '7a1c3e5a');
    } else {
        log_add('PQC sign verification path detected: ' . $path, 'info', __FUNCTION__, '7a1c3e59');
    }
    return $path;
}

/**
 * Crypto - Verify a PQC signature with a public PEM key via the openssl CLI.
 * The data and the key transit by 0600 temporary files, erased after use.
 * No shell interpretation : the arguments go by array to proc_open.
 *
 * @param string $publicPem
 * @param string $data
 * @param string $signatureBin
 * @return boolean
 */
function crypto_pqc_cliVerify(string $publicPem, string $data, string $signatureBin): bool {
    $files = array();
    foreach (array($publicPem, $data, $signatureBin) as $content) {
        $file = tempnam(sys_get_temp_dir(), 'nebule-pqc-');
        if ($file === false
            || file_put_contents($file, $content) === false
        ) {
            foreach ($files as $written) {
                @unlink($written);
            }
            log_add('temporary file unavailable for PQC cli verify', 'error', __FUNCTION__, '7a1c3e5c');
            return false;
        }
        chmod($file, 0600);
        $files[] = $file;
    }
    list($pubFile, $dataFile, $sigFile) = $files;

    $descriptors = array(
        0 => array('pipe', 'r'),
        1 => array('pipe', 'w'),
        2 => array('pipe', 'w'),
    );
    $args = array('openssl', 'pkeyutl', '-verify', '-pubin', '-inkey', $pubFile,
        '-rawin', '-in', $dataFile, '-sigfile', $sigFile);
    $process = proc_open($args, $descriptors, $pipes);
    if (!is_resource($process)) {
        foreach ($files as $file) {
            @unlink($file);
        }
        log_add('proc_open failed for PQC cli verify', 'error', __FUNCTION__, '7a1c3e5b');
        return false;
    }
    fclose($pipes[0]);

    $deadline = time() + 30;
    while (is_resource($pipes[1]) || is_resource($pipes[2])) {
        $read = array();
        foreach (array(1, 2) as $i) {
            if (is_resource($pipes[$i])) {
                $read[] = $pipes[$i];
            }
        }
        if ($read === array()) {
            break;
        }
        $write = null;
        $except = null;
        $ready = stream_select($read, $write, $except, 1, 0);
        if ($ready === false) {
            break;
        }
        foreach ($read as $pipe) {
            $chunk = stream_get_contents($pipe, 8192);
            if ($chunk === false || $chunk === '') {
                fclose($pipe);
            }
        }
        if (time() > $deadline) {
            proc_terminate($process);
            log_add('openssl cli timeout on PQC verify', 'error', __FUNCTION__, '7a1c3e63');
            break;
        }
    }
    $exit = proc_close($process);
    foreach ($files as $file) {
        @unlink($file);
    }
    return $exit === 0;
}

/**
 * Crypto - Verify an asymmetric PQC sign with a public key
 * 'pqc1.<algo>.pub.<base64 PEM>'.
 * The key carries the asymmetric algorithm : the $algo of the RS field is
 * not used, ML-DSA and SLH-DSA sign the raw data. Only the CLI driver keys
 * (material = base64 of a PEM) are handled : the bootstrap has no in-process
 * PQC driver, it signs with ed25519. If no verification path is available
 * on this host, the sign is refused.
 *
 * @param string $sign
 * @param string $data
 * @param string $publicKey
 * @return boolean
 */
function crypto_pqc_verify(string $sign, string $data, string $publicKey): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $parsedKey = crypto_pqc_parseKey($publicKey);
    if ($parsedKey === false
        || $parsedKey['mode'] !== LIB_CRYPTO_PQC_KEY_MODE_PUB
    ) {
        log_add('key not usable to verify PQC sign', 'error', __FUNCTION__, '7a1c3e5d');
        return false;
    }
    $pem = base64_decode($parsedKey['material'], true);
    if ($pem === false
        || !str_starts_with($pem, '-----BEGIN')
    ) {
        // Le mode 'pub' du driver func porte de l'hexa : sans driver en
        // processus, le bootstrap ne sait pas le vérifier.
        log_add('PQC public key material is not a PEM', 'error', __FUNCTION__, '7a1c3e5e');
        return false;
    }
    if (!ctype_xdigit($sign)) {
        log_add('PQC sign is not hexadecimal', 'error', __FUNCTION__, '7a1c3e64');
        return false;
    }
    $signBin = pack('H*', $sign);

    $path = crypto_pqc_detectVerifyPath();
    if ($path === '') {
        log_add('PQC sign not verifiable on this host', 'error', __FUNCTION__, '7a1c3e5f');
        return false;
    }

    if ($path === 'cli') {
        $verifyOK = crypto_pqc_cliVerify($pem, $data, $signBin);
    } else {
        $publicKeyBin = openssl_pkey_get_public($pem);
        if ($publicKeyBin === false) {
            log_add('invalid PQC public key', 'error', __FUNCTION__, '7a1c3e62');
            return false;
        }
        lib_incrementMetrology('lv');
        $verifyOK = (openssl_verify($data, $signBin, $publicKeyBin) === 1);
    }
    if ($verifyOK) {
        log_add('ok sign', 'debug', __FUNCTION__, '7a1c3e60');
    } else {
        log_add('invalid sign', 'error', __FUNCTION__, '7a1c3e61');
    }
    return $verifyOK;
}

/**
 * Crypto - Encrypt data with private asymmetric key.
 * Use OpenSSL library.
 *
 * @param string $data
 * @param string $privateOid
 * @param string $password
 * @param bool $entityCheck
 * @return string
 * @throws \SodiumException
 */
function crypto_asymmetricEncrypt(string $data, string $privateOid = '', string $password = '', bool $entityCheck = true): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($privateOid === ''
        || ($entityCheck && !ent_checkIsPrivateKey($privateOid))
        || $password === ''
        || $data === ''
    ) {
        return '';
    }

    $signatureBin = '';
    $privateCertificat = io_objectRead($privateOid, 10000);
    $algo = lib_getOptionAsString('cryptoHashAlgorithm');

    // Même convention que la bibliothèque (Entity::signLink) : la signature
    // porte sur le haché des données, pas sur les données brutes.
    $dataToSign = crypto_getDataHash($data, $algo);

    // Dispatch selon le format de la clé privée : sod1 (sodium) ou PEM (openssl).
    if (str_starts_with($privateCertificat, LIB_CRYPTO_KEY_PREFIX)) {
        return crypto_sodium_sign($dataToSign, $privateCertificat, $password);
    }
    if (!extension_loaded(LIB_CRYPTO_LIBRARY_OPENSSL)) {
        log_add('openssl library unavailable to sign', 'error', __FUNCTION__, '1c2d3e4f');
        return '';
    }

    $privateKeyBin = openssl_pkey_get_private($privateCertificat, $password);
    if ($privateKeyBin === false) {
        return '';
    }

    switch ($algo) {
        case 'sha2.256' :
            $opensslAlgo = OPENSSL_ALGO_SHA256;
            break;
        case 'sha2.384' :
            $opensslAlgo = OPENSSL_ALGO_SHA384;
            break;
        case 'sha2.512' :
            $opensslAlgo = OPENSSL_ALGO_SHA512;
            break;
        default:
            log_add('invalid algo ' . $algo . ' in config file', 'error', __FUNCTION__, '9f9200a4');
            return '';
    }
    log_add('data=' . $data, 'debug', __FUNCTION__, '88dd4ac6');

    if (openssl_sign($dataToSign, $signatureBin, $privateKeyBin, $opensslAlgo)) {
        unset($privateKeyBin);
        log_add('ok sign' . bin2hex($signatureBin), 'debug', __FUNCTION__, '051b7e5e');
        return bin2hex($signatureBin);
    }
    unset($privateKeyBin);
    log_add('unable to sign', 'error', __FUNCTION__, '40a79ccb');
    while ($msg = openssl_error_string()) {
        log_add('openssl error : ' . $msg, 'debug', __FUNCTION__, 'a16933a4');
    }
    return '';
}


/**
 * Crypto - Decrypt and verify asymmetric sign.
 * Use OpenSSL library.
 *
 * @param string $sign
 * @param string $data
 * @param string $nid
 * @param string $algo
 * @return boolean
 */
function crypto_asymmetricVerify(string $sign, string $data, string $nid, string $algo): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $cert = io_objectRead($nid, 10000);

    // Dispatch selon le format de la clé publique : sod1 (sodium), pqc1 (PQC)
    // ou PEM (openssl).
    if (str_starts_with($cert, LIB_CRYPTO_KEY_PREFIX)) {
        return crypto_sodium_verify($sign, $data, $cert);
    }
    if (str_starts_with($cert, LIB_CRYPTO_PQC_KEY_PREFIX)) {
        return crypto_pqc_verify($sign, $data, $cert);
    }
    if (!extension_loaded(LIB_CRYPTO_LIBRARY_OPENSSL)) {
        log_add('openssl library unavailable to verify', 'error', __FUNCTION__, '2d3e4f50');
        return false;
    }

    $publicKeyBin = openssl_pkey_get_public($cert);
    if ($publicKeyBin === false) {
        log_add('invalid public key ' . $nid, 'error', __FUNCTION__, '4fd1e35c');
        return false;
    }
    lib_incrementMetrology('lv');
    $signBin = pack('H*', $sign);

    switch ($algo) {
        case 'sha2.256' :
            $opensslAlgo = OPENSSL_ALGO_SHA256;
            break;
        case 'sha2.384' :
            $opensslAlgo = OPENSSL_ALGO_SHA384;
            break;
        case 'sha2.512' :
            $opensslAlgo = OPENSSL_ALGO_SHA512;
            break;
        default:
            log_add('invalid bloc link algo ' . $algo, 'error', __FUNCTION__, 'e1c518c0');
            return false;
    }
    log_add('data=' . $data, 'debug', __FUNCTION__, '3400a2f2');
    $decodeOK = openssl_verify($data, $signBin, $publicKeyBin, $opensslAlgo);
    if ($decodeOK === 1) {
        log_add('ok sign', 'debug', __FUNCTION__, 'b71fa6b7');
        return true;
    }
    log_add('invalid sign', 'error', __FUNCTION__, 'c0e97f3b');
    while ($msg = openssl_error_string()) {
        log_add('openssl error : ' . $msg, 'debug', __FUNCTION__, 'b2371b6f');
    }
    return false;
}



/**
 * Link - Generate a new link
 * Use OpenSSL library.
 *
 * @param string $rc
 * @param string $req
 * @param string $nid1
 * @param string $nid2
 * @param string $nid3
 * @param string $nid4
 * @return string
 */
function blk_generate(string $rc, string $req, string $nid1, string $nid2 = '', string $nid3 = '', string $nid4 = ''): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($req === ''
        || !nod_checkNID($nid1)
        || !nod_checkNID($nid2, true)
        || !nod_checkNID($nid3, true)
        || !nod_checkNID($nid4, true)
    ) {
        return '';
    }

    $bh = 'nebule:link/' . LIB_LINK_VERSION;

    if ($rc === '' || !lnk_checkRC($rc)) {
        $rc = '0>0' . date('YmdHis');
    }

    $rl = $req . '>' . $nid1;
    if ($nid2 !== '' && $nid2 !== '0') {
        $rl .= '>' . $nid2;
    }
    if ($nid3 !== '' && $nid3 !== '0') {
        $rl .= '>' . $nid3;
    }
    if ($nid4 !== '' && $nid4 !== '0') {
        $rl .= '>' . $nid4;
    }
    $bl = $rc . '/' . $rl;

    return $bh . '_' . $bl;
}

/**
 * Link - Generate a valid sign for a link.
 *
 * @param string $bh_bl
 * @return string
 */
function blk_sign(string $bh_bl): string {
    global $nebuleGhostPublicEntity, $nebuleGhostPrivateEntity, $nebuleGhostPasswordEntity;
    log_add('track functions bh_bl=' . $bh_bl, 'debug', __FUNCTION__, '1111c0de');

    if ($bh_bl === '') {
        return '';
    }

    if (!ent_checkIsPublicKey($nebuleGhostPublicEntity)) {
        log_add('invalid current entity (public) ' . $nebuleGhostPublicEntity, 'error', __FUNCTION__, '70e110d7');
        return '';
    }
    if (!ent_checkIsPrivateKey($nebuleGhostPrivateEntity)) {
        log_add('invalid current entity (private) ' . $nebuleGhostPrivateEntity, 'error', __FUNCTION__, 'ca23fd57');
        return '';
    }
    if ($nebuleGhostPasswordEntity === '') {
        log_add('invalid current entity (password)', 'error', __FUNCTION__, '331e1fab');
        return '';
    }

    $sign = crypto_asymmetricEncrypt($bh_bl, $nebuleGhostPrivateEntity, $nebuleGhostPasswordEntity, true);
    if ($sign === '') {
        return '';
    }

    $bs = $nebuleGhostPublicEntity . '>' . $sign . '.' . lib_getOptionAsString('cryptoHashAlgorithm');
    return $bh_bl . '_' . $bs;
}

/**
 * Link - Generate and sign a new link
 * Use OpenSSL library.
 *
 * @param string $rc
 * @param string $req
 * @param string $nid1
 * @param string $nid2
 * @param string $nid3
 * @param string $nid4
 * @return string
 */
function blk_generateSign(string $rc, string $req, string $nid1, string $nid2 = '', string $nid3 = '', string $nid4 = ''): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $bh_bl = blk_generate($rc, $req, $nid1, $nid2, $nid3, $nid4);
    if ($bh_bl === '') {
        return '';
    }

    return blk_sign($bh_bl);
}

/**
 * Link - Read links, parse and filter each links.
 *
 * @param string $nid
 * @param array  $links
 * @param array  $filter
 * @param bool   $withInvalidLinks
 * @param string $addSigner
 * @return void
 */
function lnk_getList(string $nid, array &$links, array $filter, bool $withInvalidLinks = false, string|array $addSigner = ''): void {
    global $nebuleLocalAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($nid === '0' || !io_checkNodeHaveLink($nid)) {
        return;
    }

    // TODO as _lnkGetListFilterNid()
    // If not permitted, do not list invalid links.
    if (!lib_getOptionAsBool('permitListInvalidLinks')) {
        $withInvalidLinks = false;
    }

    $lines = array();
    io_blockLinksRead($nid, $lines);
    foreach ($lines as $line) {
        $link = blk_parse($line);

        // Filter on structure before the expensive signature verification.
        if (!blk_filterStructure($link, $filter)) {
            continue;
        }
        if (!$withInvalidLinks && !blk_verify($line)) {
            continue;
        }
        if (lnk_checkNotSuppressed($link, $lines)) {
            $links[] = $link;
        }
    }

    $validSigners = $nebuleLocalAuthorities;
    if (is_string($addSigner)) {
        if ($addSigner !== '' && nod_checkNID($addSigner, false)) {
            $validSigners[] = $addSigner;
        }
    } elseif (is_array($addSigner)) {
        foreach ($addSigner as $signer) {
            if (is_string($signer) && $signer !== '' && nod_checkNID($signer, false)) {
                $validSigners[] = $signer;
            }
        }
    }

    // Social filter.
    if (!$withInvalidLinks) {
        blk_filterBySigners($links, $validSigners);
    }
}


/**
 * Link - Check if block link already exist in complete form.
 *
 * @param string $link
 * @return boolean
 */
function blk_checkExist(string $link): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $linkParsed = blk_parse($link);
    $nid = $linkParsed['bl/rl/nid1'];

    $lines = array();
    io_blockLinksRead($nid, $lines);
    if (in_array($link, $lines, true)) {
        return true;
    }
    return false;
}

/**
 * Link - Test if link have been marked as suppressed with a link type x.
 *
 * Les signataires d'un lien logique — même RL, même chronologie — porté par
 * un ou plusieurs blocs de liens sont agrégés : la répartition en blocs,
 * séparés ou fusionnés, ne change pas le résultat. Le signataire du lien x
 * doit être habilité à supprimer le lien antérieur : un signataire du lien
 * d'origine ou une autorité locale. La multi-signature d'un bloc n'est pas
 * lue ici (BS limité à un registre de signature en procédural) et l'entité
 * ghost n'est volontairement pas prise en compte dans les lectures
 * procédurales.
 *
 * @param array $link
 * @param array $lines
 * @return bool
 */
function lnk_checkNotSuppressed(array &$link, array &$lines): bool {
    global $nebuleLocalAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    // Filtre rapide : la ligne doit porter la suite des NID du lien.
    $nids = substr($link['bl/rl'], 1);

    // Signataires logiques du lien cible : le sien plus ceux des blocs porteurs.
    $targetSigners = array();
    if ($link['bs/rs1/eid'] !== '') {
        $targetSigners[] = $link['bs/rs1/eid'];
    }
    $xSignersList = array();
    foreach ($lines as $line) {
        if (!str_contains($line, $nids)) {
            continue;
        }
        $linkCompare = blk_parse($line);
        // Instances du même lien logique que la cible : agrégation des signataires.
        if ($linkCompare['bl/rl'] === $link['bl/rl']
            && $linkCompare['bl/rc/mod'] === $link['bl/rc/mod']
            && $linkCompare['bl/rc/chr'] === $link['bl/rc/chr']
        ) {
            if ($linkCompare['bs/rs1/eid'] !== '' && blk_verify($line)) {
                $targetSigners[] = $linkCompare['bs/rs1/eid'];
            }
            continue;
        }
        // Liens de suppression x postérieurs au lien cible, avec le même miroir de NID.
        if ($linkCompare['bl/rl/req'] !== 'x'
            || substr($linkCompare['bl/rl'], 1) !== $nids
            || lnk_dateCompare($link['bl/rc/mod'], $link['bl/rc/chr'], $linkCompare['bl/rc/mod'], $linkCompare['bl/rc/chr']) >= 0
        ) {
            continue;
        }
        if (blk_verify($line)) {
            $key = $linkCompare['bl/rl'] . '|' . $linkCompare['bl/rc/mod'] . '>' . $linkCompare['bl/rc/chr'];
            if (!isset($xSignersList[$key])) {
                $xSignersList[$key] = array();
            }
            if ($linkCompare['bs/rs1/eid'] !== '') {
                $xSignersList[$key][] = $linkCompare['bs/rs1/eid'];
            }
        }
    }

    $targetSigners = array_unique($targetSigners);
    foreach ($xSignersList as $xSigners) {
        $xSigners = array_unique($xSigners);
        // Le signataire du lien X doit être habilité à supprimer le lien :
        // tous les signataires du lien logique d'origine, ou une autorité locale.
        if (count($targetSigners) !== 0
            && count(array_diff($targetSigners, $xSigners)) === 0
        ) {
            return false;
        }
        if (count(array_intersect($xSigners, $nebuleLocalAuthorities)) > 0) {
            return false;
        }
    }
    return true;
}

/**
 * Link - Compare if date 1 is lower, greater or equal to date 2.
 * Return -1 if lower, +1 if greater and 0 if equal.
 * FIXME Only support date in mode 0!
 *
 * @param string $mod1
 * @param string $chr1
 * @param string $mod2
 * @param string $chr2
 * @return int
 */
function lnk_dateCompare(string $mod1, string $chr1, string $mod2, string $chr2): int {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    // Convert first date.
    if ($mod1 === '0') {
        $numChr1 = (double)$chr1;
    } else {
        $numChr1 = (int)$chr1;
    }

    // Convert second date.
    if ($mod2 === '0') {
        $numChr2 = (double)$chr2;
    } else {
        $numChr2 = (int)$chr2;
    }

    // Comparing
    if ($numChr1 < $numChr2) {
        return -1;
    }
    if ($numChr1 > $numChr2) {
        return 1;
    }
    return 0;
}

/**
 * Link - Test if a link match a filter.
 * Filtering on have bl/rl/req, bl/rl/nid1, bl/rl/nid2, bl/rl/nid3, bl/rl/nid4, bl/rl/nid*, bs/rs1/eid, or not have.
 * TODO revoir pour les liens de type x...
 *
 * @param array $block
 * @param array $filter
 * @return bool
 */
function blk_filterStructure(array $block, array $filter): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    foreach ($filter as $n => $f)
    {
        $a = $f;
        if (is_string($f)) {
            $a = array($f);
        }
        foreach ($a as $v)
        {
            if ((isset($block[$n]) && $block[$n] !== $v)
                || ($v === '' && !isset($block[$n]))
            ) {
                return false;
            }
        }
    }
    return true;
}

/**
 * List the signers recognized for the code structure links: the code
 * authorities and the local authorities. The code master is not a local
 * authority, its code links are recognized by its own role; the local
 * authorities remain entitled to sign code, it is the mechanism by which
 * an instance locally adopts its software structure.
 *
 * @return array
 */
function lib_getCodeSigners(): array {
    global $nebuleLocalAuthorities, $nebuleCodeAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $signers = $nebuleCodeAuthorities;
    foreach ($nebuleLocalAuthorities as $authority) {
        $signers[] = $authority;
    }
    return $signers;
}

/**
 * Filter links by signers (BS/RS1/EID) of the links.
 *
 * @param array $blocks
 * @param array $signers
 */
function blk_filterBySigners(array &$blocks, array $signers): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (count($blocks) == 0 || count($signers) == 0) {
        return;
    }

    foreach ($blocks as $i => $block) {
        $ok = false;
        foreach ($signers as $authority) {
            if ($block['bs/rs1/eid'] === $authority) {
                $ok = true;
            }
        }
        if (!$ok) {
            unset($blocks[$i]);
        }
    }
}



/**
 * Link - Download node's links on web locations.
 * Only valid links are writen on local filesystem.
 *
 * @param string $nid
 * @param array  $locations
 * @return bool
 */
function lnk_getDistantOnLocations(string $nid, array $locations = array()): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteLink')
        || !lib_getOptionAsBool('permitSynchronizeLink')
        || !nod_checkNID($nid, false)
        || nod_checkBanned($nid)
    ) {
        return false;
    }

    if (count($locations) === 0) {
        $locations = LIB_FIRST_LOCALISATIONS;
    }

    foreach ($locations as $location) {
        log_add('get nid=' . $nid . ' on ' . $location, 'audit', __FUNCTION__, '5bddc746');
        io_blockLinkSynchronize($nid, $location);
    }
    return true;
}

/**
 * Link - Check block BH on link.
 *
 * @param string $bh
 * @return bool
 */
function blk_checkBH(string &$bh): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($bh) > 15) {
        return false;
    }

    $rf = strtok($bh, '/');
    if (is_bool($rf)) {
        return false;
    }
    $rv = strtok('/');
    if (is_bool($rv)) {
        return false;
    }

    // Check bloc overflow
    if (strtok('/') !== false) {
        return false;
    }

    // Check RF and RV.
    //if (!lnk_checkRF($rf)) log_add('check link BH/RF failed '.$bh, 'error', __FUNCTION__, '3c0b5c4f');
    if (!blk_checkRF($rf)) {
        return false;
    }
    //if (!lnk_checkRV($rv)) log_add('check link BH/RV failed '.$bh, 'error', __FUNCTION__, '80c5975c');
    if (!blk_checkRV($rv)) {
        return false;
    }

    return true;
}

/**
 * Link - Check block RF on link.
 *
 * @param string $rf
 * @return bool
 */
function blk_checkRF(string &$rf): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($rf) > 11) {
        return false;
    }

    // Check items from RF : APP:TYP
    $app = strtok($rf, ':');
    if (is_bool($app)) {
        return false;
    }
    if ($app !== 'nebule') {
        return false;
    }
    $typ = strtok(':');
    if (is_bool($typ)) {
        return false;
    }
    if ($typ !== 'link') {
        return false;
    }

    // Check registry overflow
    if (strtok(':') !== false) {
        return false;
    }

    return true;
}

/**
 * Link - Check block RV on link.
 *
 * @param string $rv
 * @return bool
 */
function blk_checkRV(string &$rv): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($rv) > 3) {
        return false;
    }

    // Check items from RV : VER:SUB
    $ver = strtok($rv, ':');
    if (is_bool($ver)) {
        return false;
    }
    $sub = strtok(':');
    if (is_bool($sub)) {
        return false;
    }
    if ("$ver:$sub" !== LIB_LINK_VERSION) {
        return false;
    }

    // Check registry overflow
    if (strtok(':') !== false) {
        return false;
    }

    return true;
}

/**
 * Link - Check block BL on link.
 *
 * @param string $bl
 * @return bool
 */
function blk_checkBL(string &$bl): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($bl) > LIB_LINK_MAX_BL_SIZE) {
        return false;
    } // TODO à revoir.

    $rc = strtok($bl, '/');
    if (is_bool($rc)) {
        return false;
    }
    $rl = strtok('/');
    if (is_bool($rl)) {
        return false;
    }

    // Check bloc overflow
    if (strtok('/') !== false) {
        return false;
    }

    // Check RC and RL.
    //if (!lnk_checkRC($rc)) log_add('check link BL/RC failed '.$bl, 'error', __FUNCTION__, '86a58996');
    if (!lnk_checkRC($rc)) {
        return false;
    }
    //if (!lnk_checkRL($rl)) log_add('check link BL/RL failed '.$bl, 'error', __FUNCTION__, 'd865ee87');
    if (!lnk_checkRL($rl)) {
        return false;
    }

    return true;
}

/**
 * Link - Check block RC on link.
 * MOD must be 0 for now.
 * CHR must begin with 0, only contain digits and no more than 15 digits (020211018195523 or 020211018, etc...).
 *
 * @param string $rc
 * @return bool
 */
function lnk_checkRC(string &$rc): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($rc) > 27) {
        return false;
    }

    // Check items from RC : MOD>CHR
    $mod = strtok($rc, '>');
    if ($mod !== '0') {
        return false;
    }
    $chr = strtok('>');
    if (is_bool($chr)) {
        return false;
    }
    if (strlen($chr) > 15) {
        return false;
    }
    if (!ctype_digit($chr)) {
        return false;
    }
    if ($chr[0] !== '0') {
        return false;
    }
    // TODO faire un filtrage plus fin...

    // Check registry overflow
    if (strtok('>') !== false) {
        return false;
    }

    return true;
}

/**
 * Link - Check block RL on link.
 *
 * @param string $rl
 * @return bool
 */
function lnk_checkRL(string &$rl): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $linkMaxUIDbyRL = lib_getOptionAsInt('linkMaxUIDbyRL');
    if (strlen($rl) > LIB_LINK_MAX_RL_SIZE) {
        return false;
    } // TODO à revoir.

    // Extract items from RL 1 : REQ>NID>NID>NID>...
    $req = strtok($rl, '>');
    if (!lnk_checkREQ($req)) {
        return false;
    }

    $rl1nid = strtok('>');
    if ($rl1nid === false) {
        $rl1nid = '';
    }
    if (!nod_checkNID($rl1nid, false)) {
        return false;
    }
    $i = 1;
    while (($rl1nid = strtok('>')) !== false) {
        $i++;
        if ($i > $linkMaxUIDbyRL) {
            return false;
        }
        if (!nod_checkNID($rl1nid, true)) {
            return false;
        }
    }

    return true;
}

/**
 * Link - Check block REQ on link.
 *
 * @param string $req
 * @return bool
 */
function lnk_checkREQ(string &$req): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return !($req !== 'l'
            && $req !== 'f'
            && $req !== 'u'
            && $req !== 'd'
            && $req !== 'e'
            && $req !== 'c'
            && $req !== 'k'
            && $req !== 's'
            && $req !== 'x');
}

/**
 * Link - Check block BS on link.
 * TODO make a loop on many RS avoid attack on link signs fusion.
 *
 * @param string $bh
 * @param string $bl
 * @param string $bs
 * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
 *                               option permitCheckSignOnlyOnWrite.
 * @return bool
 */
function blk_checkBS(string &$bh, string &$bl, string &$bs, bool $forceSignCheck = false): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($bs) > LIB_LINK_MAX_BS_SIZE) {
        return false;
    } // TODO à revoir.

    $rs = strtok($bs, '/');
    if (is_bool($rs)) {
        return false;
    }

    // Check bloc overflow
    if (strtok('/') !== false) {
        return false;
    }

    // Check content RS 1 NID 1 : hash.algo.size
    if (!blk_checkRS($rs, $bh, $bl, $forceSignCheck)) {
        log_add('check link BS/RS failed '.$bs, 'error', __FUNCTION__, '0690f5ac');
        return false;
    }

    return true;
}

/**
 * Link - Check block RS on link.
 *
 * @param string $rs
 * @param string $bh
 * @param string $bl
 * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
 *                               option permitCheckSignOnlyOnWrite.
 * @return bool
 */
function blk_checkRS(string &$rs, string &$bh, string &$bl, bool $forceSignCheck = false): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($rs) > LIB_LINK_MAX_RS_SIZE) {
        return false;
    } // TODO à revoir.

    // Extract items from RS : NID>SIG
    $nid = strtok($rs, '>');
    if (is_bool($nid)) {
        return false;
    }
    $sig = strtok('>');
    if (is_bool($sig)) {
        return false;
    }

    // Check registry overflow
    if (strtok('>') !== false) {
        return false;
    }

    // --- --- --- --- --- --- --- --- ---
    // Check content RS 1 NID 1 : hash.algo.size
    if (!nod_checkNID($nid, false)) {
        log_add('check link bs/rs1/eid failed '.$rs, 'error', __FUNCTION__, '6e1150f9');
        return false;
    }
    if (!blk_checkSIG($bh, $bl, $sig, $nid, $forceSignCheck)) {
        log_add('check link BS/RS1/SIG failed '.$rs, 'error', __FUNCTION__, 'e99ec81f');
        return false;
    }

    return true;
}

/**
 * Link - Check block SIG on link.
 *
 * @param string $bh
 * @param string $bl
 * @param string $sig
 * @param string $nid
 * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
 *                               option permitCheckSignOnlyOnWrite.
 * @return boolean
 */
function blk_checkSIG(string &$bh, string &$bl, string &$sig, string &$nid, bool $forceSignCheck = false): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($sig) > LIB_LINK_MAX_RS_SIZE) {
        return false;
    }

    $sign = strtok($sig, '.');
    if (is_bool($sign)) {
        return false;
    }
    $algo = strtok('.');
    if (is_bool($algo)) {
        return false;
    }
    $size = strtok('.');
    if (is_bool($size)) {
        return false;
    }

    // Check item overflow
    if (strtok('.') !== false) {
        return false;
    }

    // Check hash value.
    if (strlen($sign) < LIB_NID_MIN_HASH_SIZE) {
        return false;
    }
    // La partie hexadécimale de la signature est bornée par LIB_NID_MAX_SIG_SIZE
    // et non LIB_NID_MAX_HASH_SIZE : les signatures PQC sont plus longues.
    if (strlen($sign) > LIB_NID_MAX_SIG_SIZE) {
        return false;
    }
    if (!ctype_xdigit($sign)) {
        return false;
    }

    // Check algo value.
    if (strlen($algo) < LIB_NID_MIN_ALGO_SIZE) {
        return false;
    }
    if (strlen($algo) > LIB_NID_MAX_ALGO_SIZE) {
        return false;
    }
    if (!ctype_alnum($algo)) {
        return false;
    }

    // Check size value.
    if (!ctype_digit($size)) {
        return false;
    } // Check content before!
    if ((int)$size < LIB_NID_MIN_HASH_SIZE) {
        return false;
    }
    if ((int)$size > LIB_NID_MAX_HASH_SIZE) {
        return false;
    }
    //if ((strlen($sign) * 4) != (int)$size) return false;
    //if (strlen($sign) != (int)$size) return false; // TODO can't be checked ?

    if (!lib_getOptionAsBool('permitCheckSignOnVerify')) {
        return true;
    }
    // Mode vérification à l'écriture seule : à la lecture, seule la
    // structure est vérifiée, pas la signature. L'écriture force la
    // vérification complète (blk_write()).
    if (!$forceSignCheck
        && lib_getOptionAsBool('permitCheckSignOnlyOnWrite')
    ) {
        return true;
    }
    if (obj_checkContent($nid)) {
        $data = $bh . '_' . $bl;
        $algoFull = $algo . '.' . $size;
        // Signature au format de la bibliothèque (Entity::signLink) : porte
        // sur le haché des données.
        $hash = crypto_getDataHash($data, $algoFull);
        if (crypto_asymmetricVerify($sign, $hash, $nid, $algoFull)) {
            return true;
        }
        // Repli format historique (liens du prep) : signature sur les données brutes.
        log_add('retry sign verify on raw data', 'debug', __FUNCTION__, '6e7f8190');
        return crypto_asymmetricVerify($sign, $data, $nid, $algoFull);
    }

    return false;
}

/**
 * Link - Verify link consistency.
 * Results are cached for the current request, keyed by hash of the block.
 *
 * @param string $block
 * @return boolean
 */
function blk_verify(string $block): bool {
    static $verifyCache = array();
    $cacheKey = hash('sha256', $block);
    if (isset($verifyCache[$cacheKey])) {
        return $verifyCache[$cacheKey];
    }
    $result = blk_verifyOne($block);
    $verifyCache[$cacheKey] = $result;
    return $result;
}

/**
 * Link - Verify one link consistency. Uncached, see blk_verify().
 * Limites :
 * L : 1 BH + 1 BL + 1 BS
 * BH : 1 RF + 1 RV
 * BL : 1 RC + 1 RL
 * BS : 1 RS
 * RF : 1 APP + 1 TYP
 * APP : 'nebule'
 * TYP : 'link'
 * MOD : '0'
 *
 * @param string $block
 * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
 *                               option permitCheckSignOnlyOnWrite.
 * @return boolean
 */
function blk_verifyOne(string $block, bool $forceSignCheck = false): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($block) > LIB_LINK_MAX_SIZE) {
        return false; // TODO à revoir.
    }
    if (strlen($block) == 0) {
        return false;
    }

    // Extract blocs from link L : BH_BL_BS
    $bh = strtok(trim($block), '_');
    if (is_bool($bh)) {
        return false;
    }
    $bl = strtok('_');
    if (is_bool($bl)) {
        return false;
    }
    $bs = strtok('_');
    if (is_bool($bs)) {
        return false;
    }

    // Check link overflow
    if (strtok('_') !== false) {
        return false;
    }

    // Check BH, BL and BS.
    if (!blk_checkBH($bh)) {
        log_add('check link BH failed '.$bh, 'error', __FUNCTION__, '80cbba4b');
        return false;
    }
    if (!blk_checkBL($bl)) {
        log_add('check link BL failed '.$bl, 'error', __FUNCTION__, 'c5d22fda');
        return false;
    }
    if (!blk_checkBS($bh, $bl, $bs, $forceSignCheck)) {
        log_add('check link BS failed '.$bs, 'error', __FUNCTION__, '2828e6ae');
        return false;
    }

    return true;
}

/**
 * Link - Explode link and it's values into array.
 *
 * @param string $block
 * @return array
 */
function blk_parse(string $block): array {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    // Extract blocs from link L : BH_BL_BS
    $bh = strtok(trim($block), '_');
    $bl = strtok('_');
    $bs = strtok('_');

    $bh_rf = strtok($bh, '/');
    $bh_rv = strtok('/');

    // Check items from RF : APP:TYP
    $bh_rf_app = strtok($bh_rf, ':');
    $bh_rf_typ = strtok(':');

    // Check items from RV : VER:SUB
    $bh_rv_ver = strtok($bh_rv, ':');
    $bh_rv_sub = strtok(':');

    $bl_rc = strtok($bl, '/');
    $bl_rl = strtok('/');

    // Check items from RC : MOD>CHR
    $bl_rc_mod = strtok($bl_rc, '>');
    $bl_rc_chr = strtok('>');

    // Extract items from RL 1 : REQ>NID>NID>NID>NID
    $bl_rl_req = strtok($bl_rl, '>');
    $bl_rl_nid1 = strtok('>');
    $bl_rl_nid2 = strtok('>');
    if ($bl_rl_nid2 === false) {
        $bl_rl_nid2 = '';
    }
    $bl_rl_nid3 = strtok('>');
    if ($bl_rl_nid3 === false) {
        $bl_rl_nid3 = '';
    }
    $bl_rl_nid4 = strtok('>');
    if ($bl_rl_nid4 === false) {
        $bl_rl_nid4 = '';
    }

    $bs_rs1 = strtok($bs, '/');

    // Extract items from RS : NID>SIG
    $bs_rs1_eid = strtok($bs_rs1, '>');
    $bs_rs1_sig = strtok('>');

    // Check hash value.
    $bs_rs1_sig_sign = strtok((string)$bs_rs1_sig, '.');

    // Check algo value.
    $bs_rs1_sig_algo = strtok('.');

    // Check size value.
    $bs_rs1_sig_size = strtok('.');

    return array(
        'link' => $block, // original link
        'bh' => $bh,
        'bh/rf' => $bh_rf,
        'bh/rf/app' => $bh_rf_app,
        'bh/rf/typ' => $bh_rf_typ,
        'bh/rv' => $bh_rv,
        'bh/rv/ver' => $bh_rv_ver,
        'bh/rv/sub' => $bh_rv_sub,
        'bl' => $bl,
        'bl/rc' => $bl_rc,
        'bl/rc/mod' => $bl_rc_mod,
        'bl/rc/chr' => $bl_rc_chr,
        'bl/rl' => $bl_rl,
        'bl/rl/req' => $bl_rl_req,
        'bl/rl/nid1' => $bl_rl_nid1,
        'bl/rl/nid2' => $bl_rl_nid2,
        'bl/rl/nid3' => $bl_rl_nid3,
        'bl/rl/nid4' => $bl_rl_nid4,
        'bs' => $bs,
        'bs/rs' => $bs_rs1,
        'bs/rs1/eid' => $bs_rs1_eid,
        'bs/rs1/sig' => $bs_rs1_sig,
        'bs/rs1/sig/sign' => $bs_rs1_sig_sign,
        'bs/rs1/sig/algo' => $bs_rs1_sig_algo,
        'bs/rs1/sig/size' => $bs_rs1_sig_size,
    );
}

/**
 * Link - Check and write link into parts files.
 *
 * @param $block
 * @return boolean
 */
function blk_write($block): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteLink')
        // Mode permitCheckSignOnlyOnWrite : les signatures ne sont pas
        // vérifiées à la lecture, elles le sont entièrement ici, avant toute
        // écriture. Appel non mis en cache : le cache de blk_verify() peut
        // contenir un résultat calculé sans vérification cryptographique.
        || !blk_verifyOne($block, true)
    ) {
        return false;
    }

    // Extract link parts.
    $linkParsed = blk_parse($block);

    // Write link into parts files.
    if ($linkParsed['bl/rl/req'] == 'c') {
        // Registre de dissimulation : refusé si l'option est inactive ; la
        // marque est indexée sur son nid1 (le node marqué) uniquement, les
        // autres champs sont des pseudo-NID sans fichier de liens.
        if (!lib_getOptionAsBool('permitObfuscatedLink')) {
            log_add('can not write concealed link, permitObfuscatedLink=false', 'error', __FUNCTION__, 'c5e8a3f1');
            return false;
        }
        $result = io_blockLinkWrite($linkParsed['bl/rl/nid1'], $block);
    } else {
        $result = io_blockLinkWrite($linkParsed['bl/rl/nid1'], $block);
        if ($linkParsed['bl/rl/nid2'] != '') {
            $result = io_blockLinkWrite($linkParsed['bl/rl/nid2'], $block) && $result;
        }
        if ($linkParsed['bl/rl/nid3'] != '') {
            $result = io_blockLinkWrite($linkParsed['bl/rl/nid3'], $block) && $result;
        }
        if ($linkParsed['bl/rl/nid4'] != '') {
            $result = io_blockLinkWrite($linkParsed['bl/rl/nid4'], $block) && $result;
        }
    }

    // Write link for signer if needed.
    if (lib_getOptionAsBool('permitAddLinkToSigner')) {
        $result = io_blockLinkWrite($linkParsed['bs/rs1/eid'], $block) && $result;
    }

    // Write link to history if needed.
    $histFile = LIB_LOCAL_HISTORY_FILE;
    if (lib_getOptionAsBool('permitHistoryLinksSign')) {
        $result = io_blockLinkWrite($histFile, $block) && $result;
    }

    return $result;
}




/**
 * Find firstname to the NID.
 *
 * @param string $nid
 * @return string
 */
function nod_getFirstname(string $nid): string {
    global $nebuleCacheReadEntityFName;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadEntityFName [$nid])) {
        return $nebuleCacheReadEntityFName [$nid];
    }

    $type = nod_getByType($nid, obj_getNID('nebule/objet/prenom', lib_getOptionAsString('cryptoHashAlgorithm')));
    $text = obj_getAsText1line($type, 128);

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheReadEntityFName [$nid] = $text;
    }
    return $text;
}

/**
 * Find name to the NID.
 *
 * @param string $nid
 * @return string
 */
function nod_getName(string $nid): string {
    global $nebuleCacheReadEntityName;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadEntityName[$nid])) {
        return $nebuleCacheReadEntityName[$nid];
    }

    $type = nod_getByType($nid, obj_getNID('nebule/objet/nom'));
    $text = obj_getAsText1line($type, 128);

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheReadEntityName[$nid] = $text;
    }
    return $text;
}

/**
 * Find post name to the NID.
 *
 * @param string $nid
 * @return string
 */
function nod_getPostName(string $nid): string {
    global $nebuleCacheReadEntityPName;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadEntityPName [$nid])) {
        return $nebuleCacheReadEntityPName [$nid];
    }

    $type = nod_getByType($nid, obj_getNID('nebule/objet/postnom', lib_getOptionAsString('cryptoHashAlgorithm')));
    $text = obj_getAsText1line($type, 128);

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheReadEntityPName [$nid] = $text;
    }
    return $text;
}


/**
 * Find OID with content for the type of the NID.
 *
 * @param string $nid
 * @param string $rid
 * @return string
 */
function nod_getByType(string $nid, string $rid): string {
    global $nebuleCacheFindObjType;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $links = array();
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $nid,
        'bl/rl/nid3' => $rid,
        'bl/rl/nid4' => '',
    );
    lnk_getList($nid, $links, $filter, false);

    foreach ($links as $link) {
        if (lib_getOptionAsBool('permitBufferIO')) {
            $nebuleCacheFindObjType [$nid] [$rid] = $link['bl/rl/nid2'];
            return $link['bl/rl/nid2'];
        }
    }
    return '';
}

/**
 * Node - Extract algo parts from NID.
 *
 * @param $nid
 * @return string
 */
function nod_getAlgo(&$nid): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    strtok($nid, '.');
    $a = strtok('.');
    $s = strtok('.');
    if ($a === '' || $s === '') {
        return '';
    }
    return $a . '.' . $s;
}

/**
 * Object - Verify name structure of the node : hash.algo.size
 *
 * @param string  $nid
 * @param boolean $permitNull
 * @return boolean
 */
function nod_checkNID(string $nid, bool $permitNull = false): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    // May be null in some case.
    if ($permitNull && $nid === '') {
        return true;
    }

    $hash = strtok($nid, '.');
    if ($hash === false) {
        return false;
    }
    $algo = strtok('.');
    if ($algo === false) {
        return false;
    }
    $size = strtok('.');
    if ($size === false) {
        return false;
    }

    // Check item overflow
    if (strtok('.') !== false) {
        return false;
    }

    if ($algo === 'none' || $algo === 'string') {
        $minSize = LIB_NID_MIN_NONE_SIZE;
    } else {
        $minSize = LIB_NID_MIN_HASH_SIZE;
    }

    // Check hash value.
    if ((strlen($hash) * 4) < $minSize) {
        return false;
    }
    if ((strlen($hash) * 4) > LIB_NID_MAX_HASH_SIZE) {
        return false;
    }
    if (!ctype_xdigit($hash)) {
        return false;
    }

    // Check algo value.
    if (strlen($algo) < LIB_NID_MIN_ALGO_SIZE) {
        return false;
    }
    if (strlen($algo) > LIB_NID_MAX_ALGO_SIZE) {
        return false;
    }
    if (!ctype_alnum($algo)) {
        return false;
    }

    // Check size value.
    if (!ctype_digit($size)) {
        return false; // Check content before!
    }
    if ((int)$size < $minSize) {
        return false;
    }
    if ((int)$size > LIB_NID_MAX_HASH_SIZE) {
        return false;
    }
    if ((strlen($hash) * 4) != (int)$size) {
        return false;
    }

    return true;
}

/**
 * Object - Check with links if a node is marked as dangerous.
 * A node is marked as dangerous by a group link with the danger reference,
 * l>rid>node>rid, only signed by a security authority or a local authority.
 * The ghost entity is not taken into account to not disturb the instance loading.
 *
 * @param string $nid
 * @return boolean
 */
function nod_checkBanned(string &$nid): bool {
    global $nebuleSecurityAuthorities, $nebuleLocalAuthorities, $nebuleCacheIsBanned;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($nid === '0' || $nid === '') {
        return false;
    }

    if (isset($nebuleCacheIsBanned[$nid])) {
        return $nebuleCacheIsBanned[$nid];
    }

    // Compute the NID of the danger reference with the configured hash algorithm.
    $algo = lib_getOptionAsString('cryptoHashAlgorithm');
    $reference = LIB_REF_DANGER;
    $dangerNID = crypto_getDataHash($reference, $algo) . '.' . $algo;

    // Find the links that mark this node as dangerous.
    // The mark is a group link: the RID is the group, the node is a member.
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $dangerNID,
        'bl/rl/nid2' => $nid,
        'bl/rl/nid3' => $dangerNID,
        'bl/rl/nid4' => '',
    );
    $links = array();
    lnk_getList($nid, $links, $filter, false, $nebuleSecurityAuthorities);

    // Only the security authorities and the local authorities can mark a node as dangerous.
    $markingEntities = array_merge($nebuleSecurityAuthorities, $nebuleLocalAuthorities);
    $ok = false;
    foreach ($links as $link) {
        if (in_array($link['bs/rs1/eid'], $markingEntities, true)) {
            $ok = true;
            log_add('node ' . $nid . ' banned by ' . $link['bs/rs1/eid'], 'warn', __FUNCTION__, 'a9668cd0');
            break;
        }
    }

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheIsBanned[$nid] = $ok;
    }

    return $ok;
}

/**
 * Object - Read one line of object content as printable text.
 *
 * @param string  $oid
 * @param integer $maxData
 * @return string
 */
function obj_getAsText1line(string &$oid, int $maxData = 0): string {
    global $nebuleCacheReadObjText1line;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadObjText1line[$oid])) {
        return $nebuleCacheReadObjText1line[$oid];
    }

    if ($maxData === 0) {
        $maxData = lib_getOptionAsInt('ioReadMaxData');
    }

    $data = '';
    obj_getLocalContent($oid, $data, $maxData + 1);
    $data = strtok(htmlspecialchars($data), "\n");
    if (!is_string($data)) {
        return '';
    }

    $data = trim($data);
    $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\x9F]/u', '', htmlspecialchars($data));

    if (extension_loaded('mbstring')) {
        $data = mb_convert_encoding($data, 'UTF-8');
    } else {
        log_add('mbstring extension not installed or activated!', 'warn', __FUNCTION__, 'c2becfad');
    }

    if (strlen($data) > $maxData) {
        $data = substr($data, 0, ($maxData - 3)) . '...';
    }

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheReadObjText1line [$oid] = $data;
    }

    return $data;
}

/**
 * Object - Read object content as printable text.
 *
 * @param string  $oid
 * @param integer $maxData
 * @return string
 */
function obj_getAsText(string &$oid, int $maxData = 0): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($maxData === 0) {
        $maxData = lib_getOptionAsInt('ioReadMaxData');
    }

    $data = '';
    obj_getLocalContent($oid, $data, $maxData + 1);
    $data = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x80-\x9F]/u', '', htmlspecialchars($data));

    if (strlen($data) > $maxData) {
        $data = substr($data, 0, ($maxData - 3)) . '...';
    }

    return $data;
}

/**
 * Get type Mime to the node (object) from his links.
 * The type mime asked is converted as NID and may not have object.
 *
 * @param string $nid
 * @param string $typeMime
 * @param string $addSigner
 * @return bool
 */
function obj_checkTypeMime(string $nid, string $typeMime, string $addSigner = ''): bool {
    global $nebuleLocalAuthorities, $nebuleCacheReadObjTypeMime, $nebuleServerEntity;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadObjTypeMime [$nid])) {
        return $nebuleCacheReadObjTypeMime [$nid] === $typeMime;
    }

    if (!nod_checkNID($nid)) {
        return false;
    }

    $typeRID = obj_getNID('nebule/objet/type', lib_getOptionAsString('cryptoHashAlgorithm'));
    $hashTypeAsked = obj_getNID($typeMime, lib_getOptionAsString('cryptoHashAlgorithm'));
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $nid,
        'bl/rl/nid2' => $hashTypeAsked,
        'bl/rl/nid3' => $typeRID,
        'bl/rl/nid4' => '',
    );
    $links = array();
    lnk_getList($nid, $links, $filter, false, $addSigner);
    $signers = $nebuleLocalAuthorities;
    $signers[] = $nid;
    blk_filterBySigners($links, $signers);

    return count($links) !== 0;
}


/**
 * Object - Read object content and push on $data.
 *
 * @param string  $nid
 * @param string  $data
 * @param int $maxData
 * @return boolean
 */
function obj_getLocalContent(string $nid, string &$data, int $maxData = 0): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (obj_checkContent($nid)) {
        $data = io_objectRead($nid, $maxData);
        return true;
    }
    return false;
}

/**
 * Object - Download node content (object) on web locations.
 * Only valid content are written on local filesystem.
 *
 * @param string $nid
 * @param array  $locations
 * @return boolean
 */
function obj_getDistantContent(string $nid, array $locations = array()): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteObject')
        || !lib_getOptionAsBool('permitSynchronizeObject')
        || !nod_checkNID($nid, false)
        || nod_checkBanned($nid)
    ) {
        return false;
    }

    if (io_checkNodeHaveContent($nid)) {
        return true;
    }

    if (count($locations) == 0) {
        $locations = LIB_FIRST_LOCALISATIONS;
    }

    foreach ($locations as $location) {
        log_add('try location ' . $location . ' for ' . $nid, 'audit', __FUNCTION__, '76b5ee5f');
        if (io_objectSynchronize($nid, $location)) {
            return true;
        }
    }
    return false;
}

/**
 * Object - Vérifie la consistance d'un objet. Si l'objet est corrompu, il est supprimé.
 * If there's no content, this assumed as false.
 * TODO refaire avec i/o
 *
 * @param string $nid
 * @return boolean
 */
function obj_checkContent(string $nid): bool {
    global $nebuleCacheLibrary_o_vr;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    lib_incrementMetrology('ov');

    if (!nod_checkNID($nid) || !io_checkNodeHaveContent($nid)) {
        return false;
    }

    if (isset($nebuleCacheLibrary_o_vr[$nid])) {
        return true;
    }

    $hash = '';
    $algo = nod_getAlgo($nid);
    if ($algo != '') {
        $hash = crypto_getFileHash($nid, $algo);
    }

    // If invalid, delete file of the object.
    if ($hash . '.' . $algo != $nid) {
        io_objectDelete($nid);
    }

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheLibrary_o_vr[$nid] = true;
    }

    return true;
}

/**
 * Object - Calculate NID for data with hash algo.
 *
 * @param string $data
 * @param string $algo
 * @return string
 */
function obj_getNID(string $data, string $algo = ''): string {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($algo === '') {
        $algo = lib_getOptionAsString('cryptoHashAlgorithm');
    }
    return crypto_getDataHash($data, $algo) . '.' . $algo;
}

/**
 * Object - Write object content.
 *
 * @param string $data
 * @param string $oid
 * @return bool
 */
function obj_setContent(string &$data, string $oid = '0'): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (strlen($data) == 0
        || !lib_getOptionAsBool('permitWrite')
        || !lib_getOptionAsBool('permitWriteObject')
    ) {
        return false;
    }

    $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
    if ($oid === '0') {
        $oid = $hash;
    } elseif ($oid != $hash) {
        return false;
    }

    if (io_objectWrite($data, $oid)) {
        return true;
    }
    return false;
}

/**
 * Find full name to the NID.
 *
 * @param string $nid
 * @return string
 */
function ent_getFullName(string $nid): string {
    global $nebuleCacheReadEntityFullName;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheReadEntityFullName[$nid])) {
        return $nebuleCacheReadEntityFullName[$nid];
    }

    $firstName = nod_getFirstname($nid);
    $name = nod_getName($nid);
    $postName = nod_getPostName($nid);
    if ($name == '') {
        $fullName = "$nid";
    } else {
        $fullName = $name;
    }
    if ($firstName != '') {
        $fullName = "$firstName $fullName";
    }
    if ($postName != '') {
        $fullName = "$fullName $postName";
    }

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheReadEntityFullName[$nid] = $fullName;
    }
    return $fullName;
}

/**
 * Get asked authorities list.
 * Make a search for global entities and for code branch specific entities.
 *
 * @param string $refNid
 * @param array  $result
 * @param bool   $synchronize
 * @return array
 */
function ent_getAskedAuthorities(string $refNid, array &$result, bool $synchronize): array {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($synchronize) {
        // Retry: the cached list may be non-empty but stale or unverifiable
        // (designation links without locally present public keys). Fetch the
        // reference object and its links again, then rescan from scratch and
        // replace the previous list.
        log_add('resync authorities for nid=' . $refNid, 'info', __FUNCTION__, '9d6b3e21');
        $result = array();
        obj_getDistantContent($refNid, array());
        lnk_getDistantOnLocations($refNid, array());
    } elseif (count($result) != 0) {
        return $result;
    }

    $lnkList = array();
    $entList = array();
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $refNid,
        'bl/rl/nid3' => $refNid,
        'bl/rl/nid4' => '',
        'bs/rs1/eid' => lib_getOptionAsString('puppetmaster'),
    );
    lnk_getList($refNid, $lnkList, $filter);

    // Extract uniques entities
    foreach ($lnkList as $lnk) {
        $entList[$lnk['bl/rl/nid2']] = $lnk['bl/rl/nid2'];
    }
    log_add('find authority size=' . count($entList) . ' for nid=' . $refNid, 'error', __FUNCTION__, '00000000');
    foreach ($entList as $ent) {
        log_add('find authority eid=' . $ent . ' for nid=' . $refNid, 'error', __FUNCTION__, '00000000');
    }
    foreach ($entList as $ent) {
        $result[] = $ent;
    }

    return $result;
}

/**
 * Get authorities of security IDs.
 * Update global list on the same time.
 *
 * @param bool $synchronize
 * @return array
 */
function ent_getSecurityAuthorities(bool $synchronize = false): array {
    global $nebuleSecurityAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return ent_getAskedAuthorities(LIB_RID_SECURITY_AUTHORITY, $nebuleSecurityAuthorities, $synchronize);
}

/**
 * Get authorities of code IDs.
 * Update global list on the same time.
 *
 * @param bool $synchronize
 * @return array
 */
function ent_getCodeAuthorities(bool $synchronize = false): array {
    global $nebuleCodeAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return ent_getAskedAuthorities(LIB_RID_CODE_AUTHORITY, $nebuleCodeAuthorities, $synchronize);
}

/**
 * Get authorities of time IDs.
 * Update global list on the same time.
 *
 * @param bool $synchronize
 * @return array
 */
function ent_getTimeAuthorities(bool $synchronize = false): array {
    global $nebuleTimeAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return ent_getAskedAuthorities(LIB_RID_TIME_AUTHORITY, $nebuleTimeAuthorities, $synchronize);
}

/**
 * Get authorities of directory IDs.
 * Update global list on the same time.
 *
 * @param bool $synchronize
 * @return array
 */
function ent_getDirectoryAuthorities(bool $synchronize = false): array {
    global $nebuleDirectoryAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    return ent_getAskedAuthorities(LIB_RID_DIRECTORY_AUTHORITY, $nebuleDirectoryAuthorities, $synchronize);
}

/**
 * Check puppetmaster entity.
 *
 * @param string $oid
 * @return bool
 */
function ent_checkPuppetmaster(string $oid): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!ent_checkIsPublicKey($oid)) {
        bootstrap_setBreak('71', __FUNCTION__);
        return false;
    }
    return true;
}

/**
 * Check authorities of security entities.
 *
 * @param array $oidList
 * @return bool
 */
function ent_checkSecurityAuthorities(array $oidList): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (count($oidList) == 0) {
        bootstrap_setBreak('72', __FUNCTION__);
        return false;
    }
    foreach ($oidList as $nid) {
        if (!ent_checkIsPublicKey($nid)) {
            bootstrap_setBreak('73', __FUNCTION__);
            return false;
        }
    }
    return true;
}

/**
 * Check authorities of code entities.
 *
 * @param array $oidList
 * @return bool
 */
function ent_checkCodeAuthorities(array $oidList): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (count($oidList) == 0) {
        bootstrap_setBreak('74', __FUNCTION__);
        return false;
    }
    foreach ($oidList as $nid) {
        if (!ent_checkIsPublicKey($nid)) {
            bootstrap_setBreak('75', __FUNCTION__);
            return false;
        }
    }
    return true;
}

/**
 * Check authorities of time entities.
 *
 * @param array $oidList
 * @return bool
 */
function ent_checkTimeAuthorities(array $oidList): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (count($oidList) == 0) {
        bootstrap_setBreak('76', __FUNCTION__);
        return false;
    }
    foreach ($oidList as $nid) {
        if (!ent_checkIsPublicKey($nid)) {
            bootstrap_setBreak('77', __FUNCTION__);
            return false;
        }
    }
    return true;
}

/**
 * Check authorities of directory entities.
 *
 * @param array $oidList
 * @return bool
 */
function ent_checkDirectoryAuthorities(array $oidList): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (count($oidList) == 0) {
        bootstrap_setBreak('78', __FUNCTION__);
        return false;
    }
    foreach ($oidList as $nid) {
        if (!ent_checkIsPublicKey($nid)) {
            bootstrap_setBreak('79', __FUNCTION__);
            return false;
        }
    }
    return true;
}

/**
 * Synchronize puppetmaster from central location.
 * Specifically for puppetmaster, first contents are locally generated.
 *
 * @param string $oid
 * @return void
 */
function ent_syncPuppetmaster(string $oid): void {
    global $optionCache;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (strlen($oid) < LIB_NID_MIN_HASH_SIZE || !nod_checkNID($oid, false)) {
        $oid = LIB_DEFAULT_PUPPETMASTER_EID;
        $optionCache['puppetmaster'] = LIB_DEFAULT_PUPPETMASTER_EID;
    }

    if ($oid === LIB_DEFAULT_PUPPETMASTER_EID) {
        log_add('Write default puppetmaster', 'info', __FUNCTION__, '555ec326');
        foreach (LIB_FIRST_AUTHORITIES_PUBLIC_KEY as $data)
        {
            $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
            io_objectWrite($data, $hash);
        }
        foreach (LIB_FIRST_LINKS as $link) {
            blk_write($link);
        }
    }

    ent_syncAuthorities(array($oid));
}

/**
 * Synchronize authorities from central locations.
 *
 * @param array $oidList
 * @return void
 */
function ent_syncAuthorities(array $oidList): void {
    global $nebuleCacheIsPublicKey, $nebuleCacheIsPrivateKey;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    foreach ($oidList as $nid) {
        log_add('Sync authority entity ' . $nid, 'info', __FUNCTION__, '92e0483f');
        obj_getDistantContent($nid, array());
        lnk_getDistantOnLocations($nid, array());
    }

    $nebuleCacheIsPublicKey = array();
    $nebuleCacheIsPrivateKey = array();
}

/**
 * Verify node is an object and is a valid entity public key.
 *
 * @param string $nid
 * @return boolean
 */
function ent_checkIsPublicKey(string $nid): bool {
    global $nebuleCacheIsPublicKey;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheIsPublicKey[$nid])) {
        return $nebuleCacheIsPublicKey[$nid];
    }

    if (strlen($nid) < LIB_NID_MIN_HASH_SIZE
        || !nod_checkNID($nid, false)
        || !obj_checkContent($nid)
        || !io_checkNodeHaveLink($nid)
    ) {
        log_add('not a valid object for a key ' . $nid, 'warn', __FUNCTION__, '9c268f6a');
        return false;
    }

    if (!obj_checkTypeMime($nid, 'application/x-pem-file', $nid)) {
        log_add('not marked as key ' . $nid, 'warn', __FUNCTION__, 'e040a140');
        return false;
    }

    $line = obj_getAsText($nid, 10000);
    if (str_contains($line, 'BEGIN PUBLIC KEY')) {
        $result = true;
    } elseif (str_starts_with($line, LIB_CRYPTO_KEY_PREFIX)) {
        // Clé publique sodium encapsulée 'sod1.<algo>.pub.<hex>'.
        $parsedKey = crypto_sodium_parseKey($line);
        $result = ($parsedKey !== false
            && $parsedKey['algo'] !== ''
            && $parsedKey['mode'] === LIB_CRYPTO_KEY_MODE_PUB);
    } elseif (str_starts_with($line, LIB_CRYPTO_PQC_KEY_PREFIX)) {
        // Clé publique PQC encapsulée 'pqc1.<algo>.pub.<base64 PEM>'.
        $parsedKey = crypto_pqc_parseKey($line);
        $result = ($parsedKey !== false
            && $parsedKey['algo'] !== ''
            && $parsedKey['mode'] === LIB_CRYPTO_PQC_KEY_MODE_PUB);
    }
    else
    {
        $result = false;
        log_add('NID do not provide a public key', 'warn', __FUNCTION__, '25743bf3');
    }

    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheIsPublicKey[$nid] = $result;
    }
    return $result;
}

/**
 * Verify node is an object and is a valid entity private key.
 *
 * @param $nid
 * @return bool
 */
function ent_checkIsPrivateKey(&$nid): bool {
    global $nebuleCacheIsPrivateKey;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (isset($nebuleCacheIsPrivateKey[$nid])) {
        return $nebuleCacheIsPrivateKey[$nid];
    }

    if ($nid === '0'
        || strlen($nid) < LIB_NID_MIN_HASH_SIZE
        || !nod_checkNID($nid)
        || !obj_checkContent($nid)
        || !io_checkNodeHaveLink($nid)
    ) {
        return false;
    }

    //if (!obj_checkTypeMime($nid, 'application/x-pem-file'))
    //    return false;

    $line = obj_getAsText($nid, 10000);
    $result = false;
    if (str_contains($line, 'BEGIN ENCRYPTED PRIVATE KEY')) {
        $result = true;
    } elseif (str_starts_with($line, LIB_CRYPTO_KEY_PREFIX)) {
        // Clé privée sodium encapsulée 'sod1.<algo>.raw|wrapped.<hex>'.
        $parsedKey = crypto_sodium_parseKey($line);
        $result = ($parsedKey !== false
            && $parsedKey['algo'] !== ''
            && in_array($parsedKey['mode'], array(LIB_CRYPTO_KEY_MODE_RAW, LIB_CRYPTO_KEY_MODE_WRAPPED), true));
    } elseif (str_starts_with($line, LIB_CRYPTO_PQC_KEY_PREFIX)) {
        // Clé privée PQC 'pqc1.<algo>.pem|pemenc|raw|wrapped.<matériau>'.
        // Le mode 'pub' est une clé publique, pas une clé privée.
        $parsedKey = crypto_pqc_parseKey($line);
        $result = ($parsedKey !== false
            && $parsedKey['algo'] !== ''
            && in_array($parsedKey['mode'], array(
                LIB_CRYPTO_PQC_KEY_MODE_PEM,
                LIB_CRYPTO_PQC_KEY_MODE_PEMENC,
                LIB_CRYPTO_PQC_KEY_MODE_RAW,
                LIB_CRYPTO_PQC_KEY_MODE_WRAPPED,
            ), true));
    }
    if (lib_getOptionAsBool('permitBufferIO')) {
        $nebuleCacheIsPrivateKey[$nid] = $result;
    }
    return $result;
}

/**
 * Application - Get if an application is activated.
 *
 * @param string $nid
 * @return bool
 */
function app_getActivate(string $nid): bool {
    global $nebuleCodeAuthorities;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // Check for defaults app.
    if (strlen($nid) === 1
        || $nid === lib_getOptionAsString('defaultApplication')
    ) {
        return true;
    }

    // Check with links.
    $links = array();
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $nid,
        'bl/rl/nid2' => LIB_RID_INTERFACE_APPLICATIONS_ACTIVE,
        'bl/rl/nid3' => '',
        'bl/rl/nid4' => '',
    );
    lnk_getList($nid, $links, $filter, false, $nebuleCodeAuthorities);
    $codeSigners = lib_getCodeSigners();
    foreach ($links as $link) {
        if (in_array($link['bs/rs1/eid'], $codeSigners, true)) {
            return true;
        }
    }

    return false;
}

/**
 * Retrieves links for code branches.
 *
 * @param string $rid The RID to search from
 * @param array $signers Array of authorized signers to filter by
 * @return array Filtered links
 */
function app_getCodeBranchLinks(string $rid, array $signers): array {
    $links = array();
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid1' => $rid,
        'bl/rl/nid3' => $rid,
        'bl/rl/nid4' => '',
    );
    lnk_getList($rid, $links, $filter, false, $signers);
    blk_filterBySigners($links, $signers);
    return $links;
}

/**
 * Retrieves links for nodes with a specific name.
 *
 * @param string $nameRID The name RID to search for
 * @param array $signers Array of authorized signers to filter by
 * @return array Filtered links
 */
function app_getNamedNodeLinks(string $nameRID, array $signers): array {
    $links = array();
    $filter = array(
        'bl/rl/req' => 'l',
        'bl/rl/nid2' => $nameRID,
        'bl/rl/nid3' => obj_getNID('nebule/objet/nom', LIB_REF_CODE_ALGO),
        'bl/rl/nid4' => '',
    );
    lnk_getList($nameRID, $links, $filter, false, $signers);
    blk_filterBySigners($links, $signers);
    return $links;
}

/**
 * Finds the most recent link from an array of links.
 *
 * @param array $links Array of links to search through
 * @param array $validNIDs Array of valid NIDs to match against bl/rl/nid2
 * @return string The NID of the most recent matching link, or empty string
 */
function app_findMostRecentLink(array $links, array $validNIDs): string {
    $bl_rc_mod = '0';
    $bl_rc_chr = '0';
    $foundNID = '';

    foreach ($links as $link) {
        if (isset($validNIDs[$link['bl/rl/nid2']]) 
            && lnk_dateCompare($bl_rc_mod, $bl_rc_chr, $link['bl/rc/mod'], $link['bl/rc/chr']) < 0) {
            $bl_rc_mod = $link['bl/rc/mod'];
            $bl_rc_chr = $link['bl/rc/chr'];
            $foundNID = $link['bl/rl/nid2'];
        }
    }

    return $foundNID;
}

/**
 * Retrieves the current code branch NID based on configuration.
 *
 * @return string The current code branch NID, or empty string if not found
 */
function app_getCurrentBranch(): string {
    global $codeBranchName, $codeBranchNameRID, $codeBranchRID, $codeBranchNID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // Return cached value if available
    if ($codeBranchNID !== '') {
        log_add('returning cached branch: ' . $codeBranchNID, 'debug', __FUNCTION__, '7f3a8e2d');
        return $codeBranchNID;
    }

    // Get code branch name from configuration
    $codeBranchName = lib_getOptionAsString('codeBranch');
    if ($codeBranchName === '') {
        $codeBranchName = LIB_CONFIGURATIONS_DEFAULT['codeBranch'];
    }

    if ($codeBranchName === '') {
        log_add('error: no code branch found in configuration', 'error', __FUNCTION__, '83af2589');
        return '';
    }

    log_add('looking for code branch: ' . $codeBranchName, 'info', __FUNCTION__, 'd7aa7cac');

    // Check if it's a direct NID
    if (nod_checkNID($codeBranchName, false) && io_checkNodeHaveLink($codeBranchName)) {
        $codeBranchRID = $codeBranchName;
        $codeBranchNID = $codeBranchName;
        log_add('found direct code branch NID: ' . $codeBranchNID, 'info', __FUNCTION__, 'd8570c45');
        return $codeBranchNID;
    }

    // Search for branch by name
    $codeBranchRID = LIB_RID_CODE_BRANCH;

    // Get all code branch links
    $bLinks = app_getCodeBranchLinks($codeBranchRID, lib_getCodeSigners());

    if (empty($bLinks)) {
        log_add('warning: no code branch links found', 'warning', __FUNCTION__, '83af258a');
        return '';
    }

    // Get name RID for filtering
    $codeBranchNameRID = obj_getNID($codeBranchName, LIB_REF_CODE_ALGO);
    log_add('searching for branch with name RID: ' . $codeBranchNameRID, 'debug', __FUNCTION__, 'bfcb9967');

    // Get all nodes with the matching name
    $nLinks = app_getNamedNodeLinks($codeBranchNameRID, lib_getCodeSigners());

    // Build map of valid NIDs for O(1) lookup
    $validNIDs = array();
    foreach ($nLinks as $nLink) {
        $validNIDs[$nLink['bl/rl/nid1']] = true;
    }

    // Find the most recent branch with matching name
    $foundNID = app_findMostRecentLink($bLinks, $validNIDs);

    if ($foundNID !== '') {
        $codeBranchRID = $foundNID;
        $codeBranchNID = $foundNID;
        log_add('found code branch NID: ' . $codeBranchNID, 'info', __FUNCTION__, '9f1bf579');
    } else {
        log_add('warning: no matching code branch found for name: ' . $codeBranchName, 'warning', __FUNCTION__, '83af258b');
    }

    return $codeBranchNID;
}

/**
 * Find a valid application OID from an RID for current code branch.
 * Return a IID (Intermediate ID).
 * Can be used both for library and application.
 *
 * @param string $rid
 * @return string
 */
function app_getByRef(string $rid): string {
    global $nebuleCodeAuthorities, $codeBranchNID, $lastReferenceSID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($codeBranchNID === '') {
        $codeBranchNID = app_getCurrentBranch();
    }

    $phpNID = obj_getNID(BOOTSTRAP_CODING, LIB_REF_CODE_ALGO);

    // Get current version of code
    $links = array();
    $filter = array(
        'bl/rl/req' => 'f',
        'bl/rl/nid1' => $rid,
        'bl/rl/nid3' => $phpNID,
        'bl/rl/nid4' => $codeBranchNID,
    );
    lnk_getList($rid, $links, $filter, false, $nebuleCodeAuthorities);
    blk_filterBySigners($links, lib_getCodeSigners());

    if (count($links) === 0) {
        return '';
    }

    // Get newest link
    $resultLink=$links[0];
    foreach ($links as $link)
    {
        if (lnk_dateCompare($link['bl/rc/mod'],$link['bl/rc/chr'],$resultLink['bl/rc/mod'],$resultLink['bl/rc/chr']) > 0) {
            $resultLink = $link;
        }
    }

    $lastReferenceSID = $resultLink['bs/rs1/eid'];
    return $resultLink['bl/rl/nid2'];
}

/**
 * Find a list of valid application IID from an RID for current code branch.
 * Check or not if app is tagged as activated.
 * Return a list of IID (Intermediate ID).
 * Can be used both for library and application.
 *
 * @param string $rid
 * @param bool   $activated
 * @param bool   $allBranches
 * @return array
 */
function app_getList(string $rid, bool $activated = true, bool $allBranches=false): array {
    global $nebuleCodeAuthorities, $codeBranchNID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($codeBranchNID === '') {
        $codeBranchNID = app_getCurrentBranch();
    }

    $phpNID = obj_getNID(BOOTSTRAP_CODING, LIB_REF_CODE_ALGO);

    // Get current version of code
    $links = array();
    $filter = array(
        'bl/rl/req' => 'f',
        'bl/rl/nid1' => $rid,
        'bl/rl/nid3' => $phpNID,
    );
    if (!$allBranches) {
        $filter['bl/rl/nid4'] = $codeBranchNID;
    }
    lnk_getList($rid, $links, $filter, false, $nebuleCodeAuthorities);
    blk_filterBySigners($links, lib_getCodeSigners());

    if (count($links) === 0) {
        return $links;
    }

    $resultLinks = array();

    foreach ($links as $link)
    {
        if (!isset($link['bl/rl/nid2']) || $link['bl/rl/nid2'] == '') {
            continue;
        }
        $oid = $link['bl/rl/nid2'];
        log_add('oid=' . $oid, 'debug', __FUNCTION__, 'e5edd766');
        if (!$activated || app_getActivate($oid)) {
            $resultLinks[$oid] = $oid;
        }
    }

    return $resultLinks;
}

function app_getCodeList(string $iid, array &$links): void {
    global $nebuleCodeAuthorities, $codeBranchNID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if ($codeBranchNID === '') {
        $codeBranchNID = app_getCurrentBranch();
    }

// Get current version of code
    $filter = array(
        'bl/rl/req' => 'f',
        'bl/rl/nid1' => $iid,
        'bl/rl/nid3' => $codeBranchNID,
        'bl/rl/nid4' => '',
    );
    lnk_getList($iid, $links, $filter, false, $nebuleCodeAuthorities);
    blk_filterBySigners($links, lib_getCodeSigners());
}

/**
 * Find a valid application code from an IID for current code branch.
 * Return a OID containing the code.
 * Can be used both for library and application.
 *
 * @param string $iid
 * @return string
 */
function app_getCode(string $iid): string {
    global $lastReferenceSID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // Get list of codes objects for the app IID.
    $links = array();
    app_getCodeList($iid, $links);

    if (count($links) === 0) {
        return '';
    }

    // Get newest link
    // TODO inverser la liste
    $resultLink = array();
    foreach ($links as $link)
    {
        if (obj_checkTypeMime($link['bl/rl/nid2'], BOOTSTRAP_CODING)
            && ($resultLink === array()
                || lnk_dateCompare($link['bl/rc/mod'],$link['bl/rc/chr'],$resultLink['bl/rc/mod'],$resultLink['bl/rc/chr']) > 0
            )
        ) {
            $resultLink = $link;
        }
    }
    if ($resultLink === array())
    {
        // Sur une installation vierge, aucun des OID candidats n'est encore
        // synchronisé : le type MIME ne peut pas être vérifié localement et le
        // filtre ci-dessus les élimine tous. Repli sur le lien le plus récent,
        // le type sera vérifié après la synchronisation de l'objet choisi.
        $resultLink = $links[0];
        foreach ($links as $link)
        {
            if (lnk_dateCompare($link['bl/rc/mod'],$link['bl/rc/chr'],$resultLink['bl/rc/mod'],$resultLink['bl/rc/chr']) > 0)
            {
                $resultLink = $link;
            }
        }
    }

    $lastReferenceSID = $resultLink['bs/rs1/eid'];
    return $resultLink['bl/rl/nid2'];
}



/*
 *
 *
 *
 *

 ==/ 3 /===================================================================================
 PART3 : Manage PHP session and arguments.

 The PHP's session start on the first launch.
 One argument can interact with the session state:
 - f: Flush the PHP's session and create a new one. All buffers are cleaned and all user's secrets are forgotten.
 ------------------------------------------------------------------------------------------
 */

/**
 * Get on args if user want to flush session and restart a new one.
 * If session already empty, do not flush.
 *
 * @return void
 */
function bootstrap_getFlushSession(): void {
    global $bootstrapFlush;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $askFlush = false;
    if (filter_has_var(INPUT_GET, LIB_ARG_FLUSH_SESSION)
        || filter_has_var(INPUT_POST, LIB_ARG_FLUSH_SESSION)
    ) {
        log_add('input ' . LIB_ARG_FLUSH_SESSION . ' ask flush session', 'warn', __FUNCTION__, '4abe475a');
        $askFlush = true;
    }

    session_start();
    if (($askFlush)) { #} && (isset($_SESSION['sessionOk']) || bootstrap_getUserBreak())) {
        $bootstrapFlush = true;
        session_unset();
        session_destroy();
        session_write_close();
        setcookie(session_name(), '', 0, '/');
        session_regenerate_id(true);
        session_start();
    } else {
        $_SESSION['sessionOk'] = true;
    }

    session_write_close();

    session_cache_limiter('');
    ini_set('session.use_cookies', '0');
    ini_set('session.use_only_cookies', '0');
    ini_set('session.use_trans_sid', '0');
}

/**
 * Write the user session track on logs.
 *
 * @return void
 */
function bootstrap_logUserSession(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $sessionId = session_id();
    log_add('session hash id ' . crypto_getDataHash($sessionId), 'info', __FUNCTION__, '36ebd66b');
}

/**
 * Activate the capability to open PHP code on other file.
 *
 * @return void
 */
function bootstrap_setPermitOpenFileCode(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    ini_set('allow_url_fopen', '1');
    ini_set('allow_url_include', '1');
}



/*
 *
 *
 *
 *

 ==/ 4 /===================================================================================
 PART4 : Load object oriented PHP library for nebule (Lib POO).

 TODO.
 ------------------------------------------------------------------------------------------
 */

/**
 * Try to find nebule Lib POO.
 *
 * @param array $bootstrapLibraryState
 * @return void
 */
function bootstrap_findLibraryPOO(array &$bootstrapLibraryState): void {
    global $libraryPPCheckOK, $bootstrapLibraryIID, $bootstrapLibraryOID, $bootstrapLibrarySID, $lastReferenceSID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!$libraryPPCheckOK) {
        return;
    }

    // Try to find on session as JSON state.
    session_start();
    $sessionState = json_decode((string)($_SESSION['bootstrapLibraryState'] ?? ''), true);
    if (is_array($sessionState)
        && isset($sessionState['iid'], $sessionState['oid'])
        && is_string($sessionState['iid']) && is_string($sessionState['oid'])
        && nod_checkNID($sessionState['iid'])
        && io_checkNodeHaveLink($sessionState['iid'])
        && nod_checkNID($sessionState['oid'])
        && io_checkNodeHaveLink($sessionState['oid'])
        && obj_checkContent($sessionState['oid'])
    ) {
        log_add('load library state from session',
            'info', __FUNCTION__, '0a485dce');
        $bootstrapLibraryIID = $sessionState['iid'];
        $bootstrapLibraryOID = $sessionState['oid'];
        $bootstrapLibrarySID = (string)($sessionState['sid'] ?? '');
        $bootstrapLibraryState = $sessionState;
    }
    session_abort();

    // Try to find with links.
    if ($bootstrapLibraryIID === ''
        || $bootstrapLibraryOID === ''
    ) {
        $bootstrapLibraryIID = app_getByRef(LIB_RID_INTERFACE_LIBRARY);
        $bootstrapLibrarySID = $lastReferenceSID;

        if (nod_checkNID($bootstrapLibraryIID, false)
            && io_checkNodeHaveLink($bootstrapLibraryIID)
        ) {
            $bootstrapLibraryOID = app_getCode($bootstrapLibraryIID);

            if (nod_checkNID($bootstrapLibraryOID, false)
                && io_checkNodeHaveLink($bootstrapLibraryOID)
                && obj_checkContent($bootstrapLibraryOID)
            ) {
                log_add('find nebule library (' . $bootstrapLibraryIID . ')',
                    'info', __FUNCTION__, '90ee41fc');
            } else {
                $bootstrapLibraryIID = '';
                $bootstrapLibraryOID = '';
                $bootstrapLibrarySID = '';
                $bootstrapLibraryState = array();
                bootstrap_setBreak('32', __FUNCTION__);
            }
        } else {
            $bootstrapLibraryIID = '';
            $bootstrapLibraryOID = '';
            $bootstrapLibrarySID = '';
            $bootstrapLibraryState = array();
            bootstrap_setBreak('31', __FUNCTION__);
        }
    }
}

/**
 * Include nebule Library POO code.
 *
 * @return void
 */
function bootstrap_includeLibraryPOO(): void {
    global $bootstrapLibraryOID, $libraryPPCheckOK;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!$libraryPPCheckOK) {
        return;
    }

    if ($bootstrapLibraryOID === '') {
        log_reopen(BOOTSTRAP_NAME); // TODO vérifier si nécessaire.
        bootstrap_setBreak('41', __FUNCTION__);
    } elseif (!io_objectInclude($bootstrapLibraryOID)) {
        log_reopen(BOOTSTRAP_NAME); // TODO vérifier si nécessaire.
        bootstrap_setBreak('42', __FUNCTION__);
        $bootstrapLibraryOID = '';
    }
}

/**
 * Load and initialize nebule Library POO.
 *
 * @param array $bootstrapLibraryState
 * @return void
 */
function bootstrap_loadLibraryPOO(array &$bootstrapLibraryState): void {
    global $nebuleInstance, $bootstrapLibraryIID, $libraryPPCheckOK;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!$libraryPPCheckOK) {
        return;
    }

    if ($bootstrapLibraryIID !== '') {
        try {
            if (class_exists(nebule::class, false)) {
                log_add('find class \Nebule\Library\nebule to instancing',
                    'info', __FUNCTION__, 'daff566b');
                if ((float)\Nebule\Library\nebule::NEBULE_FUNCTION_VERSION >= (float)BOOTSTRAP_FUNCTION_VERSION) {
                    log_add('instancing new class \Nebule\Library\nebule',
                        'info', __FUNCTION__, '79835c0f');

                    // Restore previous state from session if saved with the same library version.
                    // The state is injected by the constructor before the current
                    // objects and entities selection.
                    $stateToRestore = array();
                    if (isset($bootstrapLibraryState['v'])
                        && $bootstrapLibraryState['v'] === \Nebule\Library\nebule::NEBULE_FUNCTION_VERSION
                        && isset($bootstrapLibraryState['state'])
                        && is_array($bootstrapLibraryState['state'])
                    ) {
                        log_add('restore library state from session',
                            'info', __FUNCTION__, 'de329729');
                        $stateToRestore = $bootstrapLibraryState['state'];
                    }

                    log_reopen(\Nebule\Library\nebule::NEBULE_NAME);
                    new nebule($stateToRestore);
                    $bootstrapLibraryState = array();
                    log_reopen(BOOTSTRAP_NAME);
                } else {
                    bootstrap_setBreak('43', __FUNCTION__);
                }
            } else {
                log_add('no class \Nebule\Library\nebule to instancing',
                        'error', __FUNCTION__, '60a345b8');
            }
        } catch (\Throwable $e) {
            log_reopen(BOOTSTRAP_NAME);
            log_add('Library nebule load error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), 'error', __FUNCTION__, '959c188b');
            bootstrap_setBreak('44', __FUNCTION__);
        }
    }
}

/**
 * Save nebule Library POO state on session as JSON.
 *
 * @return void
 */
function bootstrap_saveLibraryPOO(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (!$nebuleInstance instanceof \Nebule\Library\nebule) {
        return;
    }

    $encoded = bootstrap_getLibraryPOOState();

    session_start();
    // Remove the old serialized format if present.
    unset($_SESSION['bootstrapLibraryIID'], $_SESSION['bootstrapLibraryOID'],
        $_SESSION['bootstrapLibrarySID'], $_SESSION['bootstrapLibraryInstances']);
    if (is_string($encoded) && $encoded !== '') {
        log_add('save library state on session', 'info', __FUNCTION__, '01fc1f8f');
        $_SESSION['bootstrapLibraryState'] = $encoded;
    } else {
        log_add('save library state on session failed', 'error', __FUNCTION__, '4f5e6d7c');
    }
    session_write_close();
}

/**
 * Build the library POO state as JSON for the session.
 * Used to save the state at the end of bootstrap load, and by the first
 * synchronization display to persist the state while the session is still
 * open, before the streamed display closes it.
 *
 * @return string JSON encoded state, or '' on error
 */
function bootstrap_getLibraryPOOState(): string {
    global $nebuleInstance, $bootstrapLibraryIID, $bootstrapLibraryOID, $bootstrapLibrarySID;
    log_add('track functions', 'debug', __FUNCTION__, '3c1a7e2b');

    if (!$nebuleInstance instanceof \Nebule\Library\nebule) {
        return '';
    }

    $state = array(
        'v' => \Nebule\Library\nebule::NEBULE_FUNCTION_VERSION,
        'iid' => $bootstrapLibraryIID,
        'oid' => $bootstrapLibraryOID,
        'sid' => $bootstrapLibrarySID,
        'state' => $nebuleInstance->getSessionState(),
    );
    return (string)json_encode($state);
}



/*
 *
 *
 *
 *

 ==/ 5 /===================================================================================
 PART5 : Manage and display breaking bootstrap on problem or user ask.

 TODO.
 ------------------------------------------------------------------------------------------
 */
function bootstrap_setBreak(string $errorCode, string $function): void {
    global $bootstrapBreak;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $errorDesc = BREAK_DESCRIPTIONS['00'];
    if (isset(BREAK_DESCRIPTIONS[$errorCode])) {
        $errorDesc = BREAK_DESCRIPTIONS[$errorCode];
    }

    $bootstrapBreak[$errorCode] = $errorDesc;
    log_add('bootstrap break code=' . $errorCode . ' : ' . $errorDesc, 'error', $function, '100000' . $errorCode);
}

function bootstrap_getUserBreak(): bool {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (filter_has_var(INPUT_GET, LIB_ARG_BOOTSTRAP_BREAK)
        || filter_has_var(INPUT_POST, LIB_ARG_BOOTSTRAP_BREAK)
    ) {
        log_add('input ' . LIB_ARG_BOOTSTRAP_BREAK . ' ask bootstrap break', 'info', __FUNCTION__, '5d008c11');
        bootstrap_setBreak('11', __FUNCTION__);
        return true;
    }
    return false;
}

function bootstrap_getInlineDisplay(): void {
    global $bootstrapInlineDisplay;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    if (filter_has_var(INPUT_GET, LIB_ARG_INLINE_DISPLAY)
        || filter_has_var(INPUT_POST, LIB_ARG_INLINE_DISPLAY)
    ) {
        log_add('ask inline display', 'info', __FUNCTION__, '82311cae');
        $bootstrapInlineDisplay = true;
    }
}

function bootstrap_checkFingerprint(): bool {
    global $nebuleCodeAuthorities, $codeBranchNID, $bootstrapCodeIID, $bootstrapCodeBID, $bootstrapCodeSID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $data = file_get_contents(BOOTSTRAP_FILE_NAME);
    $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
    unset($data);

    if ($codeBranchNID === '') {
        $codeBranchNID = app_getCurrentBranch();
    }

    $bootstrapListIID = app_getList(LIB_RID_INTERFACE_BOOTSTRAP, false, true);

    $links = array();
    $filter = array(
        'bl/rl/req' => 'f',
        //'bl/rl/nid1' => LIB_RID_INTERFACE_BOOTSTRAP,
        'bl/rl/nid2' => $hash,
        //'bl/rl/nid3' => $codeBranchNID,
        'bl/rl/nid4' => '',
    );
    lnk_getList($hash, $links, $filter, false, $nebuleCodeAuthorities);
    blk_filterBySigners($links, lib_getCodeSigners());

    $result = false;
    foreach ($links as $link) {
        if (isset($bootstrapListIID[$link['bl/rl/nid1']]))
        {
            $bootstrapCodeIID = $link['bl/rl/nid1'];
            $bootstrapCodeBID = $link['bl/rl/nid3'];
            $bootstrapCodeSID = $link['bs/rs1/eid'];
            $result = true;
        }
    }
    return $result;
}

function bootstrap_getCheckFingerprint(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!bootstrap_checkFingerprint()) {
        bootstrap_setBreak('51', __FUNCTION__);
    }
}



// ------------------------------------------------------------------------------------------
/**
 * Display starting a new HTML page.
 *
 * @param string $title
 * @param bool   $refresh
 * @param int    $refreshTimer
 * @param string $refreshLink
 * @return void
 */
function bootstrap_htmlHeader(string $title = '', bool $refresh = false, int $refreshTimer = 0, string $refreshLink = ''):void {
    global $bootstrapFlush, $libraryRescueMode;
log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    ?>
<!DOCTYPE html>
<html lang="">
<head>
    <meta http-equiv="content-type" content="text/html; charset=utf-8"/>
    <title><?php echo BOOTSTRAP_NAME;
        if ($title !== '') {
            echo ' - ' . $title;
        }
        if ($bootstrapFlush) {
            echo ' - flush mode';
        }
        if ($libraryRescueMode) {
            echo ' - rescue mode';
        } ?></title>
    <link rel="icon" type="image/png" href="favicon.png"/>
    <?php if ($refresh) { ?>
    <meta http-equiv="refresh" content="<?php echo $refreshTimer; ?>; url=<?php echo $refreshLink; ?>">
    <?php } ?>
    <meta name="author"
          content="<?php echo BOOTSTRAP_AUTHOR . ' - ' . BOOTSTRAP_WEBSITE . ' - ' . BOOTSTRAP_VERSION; ?>"/>
    <meta name="licence" content="<?php echo BOOTSTRAP_LICENCE . ' ' . BOOTSTRAP_AUTHOR; ?>"/>
    <style>
        /* CSS reset. http://meyerweb.com/eric/tools/css/reset/ v2.0 20110126. Public domain */
        * {
            margin: 0;
            padding: 0;
        }

        html, body, div, span, applet, object, iframe, h1, h2, h3, h4, h5, h6, p, blockquote, pre,
        a, abbr, acronym, address, big, cite, code, del, dfn, em, img, ins, kbd, q, s, samp,
        small, strike, strong, sub, sup, tt, var, b, u, i, center, dl, dt, dd, ol, ul, li,
        fieldset, form, label, legend, table, caption, tbody, tfoot, thead, tr, th, td,
        article, aside, canvas, details, embed, figure, figcaption, footer, header, hgroup,
        menu, nav, output, ruby, section, summary, time, mark, audio, video {
            border: 0;
            font: inherit;
            font-size: 100%;
            vertical-align: baseline;
        }

        article, aside, details, figure, figcaption, footer, header, hgroup, menu, nav, section {
            display: block;
        }

        body {
            line-height: 1;
        }

        ol, ul {
            list-style: none;
        }

        blockquote, q {
            quotes: none;
        }

        blockquote:before, blockquote:after, q:before, q:after {
            content: none;
        }

        table {
            border-collapse: collapse;
            border-spacing: 0;
        }

        /* Balises communes. */
        html {
            height: 100%;
            width: 100%;
        }

        body {
            color: #ababab;
            font-family: monospace;
            background: #454545;
            height: 100%;
            width: 100%;
            min-height: 480px;
            min-width: 640px;
        }

        img, embed, canvas, video, audio, picture {
            max-width: 100%;
            height: auto;
        }

        img {
            border: 0;
            vertical-align: middle;
        }

        a:link, a:visited {
            font-weight: bold;
            text-decoration: none;
            color: #ababab;
        }

        a:hover, a:active {
            font-weight: bold;
            text-decoration: underline;
            color: #ffffff;
        }

        input {
            background: #ffffff;
            color: #000000;
            margin: 0;
            margin-top: 5px;
            border: 0;
            box-shadow: none;
            padding: 5px;
            background-origin: border-box;
        }

        input[type=submit] {
            font-weight: bold;
        }

        input[type=password], input[type=text], input[type=email] {
            padding: 6px;
        }

        /* Le bloc d'entête */
        .layout-header {
            position: fixed;
            top: 0;
            width: 100%;
            text-align: center;
        }

        .layout-header {
            height: 68px;
            background: #ababab;
            border-bottom-style: solid;
            border-bottom-color: #c8c8c8;
            border-bottom-width: 1px;
        }

        .header-left {
            height: 64px;
            width: 64px;
            margin: 2px;
            float: left;
        }

        .header-left img {
            height: 64px;
            width: 64px;
        }

        .header-right {
            height: 64px;
            width: 64px;
            margin: 2px;
            float: right;
        }

        .header-center {
            height: 100%;
            display: inline-flex;
        }

        .header-center p {
            margin: auto 3px 3px 3px;
            overflow: hidden;
            white-space: nowrap;
            color: #454545;
            text-align: center;
        }

        /* Le bloc de bas de page */
        .layout-footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
        }

        .layout-footer {
            height: 68px;
            background: #ababab;
            border-top-style: solid;
            border-top-color: #c8c8c8;
            border-top-width: 1px;
        }

        .footer-center p {
            margin: 3px;
            overflow: hidden;
            white-space: nowrap;
            color: #454545;
            text-align: center;
        }

        .footer-center a:link, .footer-center a:visited {
            font-weight: normal;
            text-decoration: none;
            color: #454545;
        }

        .footer-center a:hover, .footer-center a:active {
            font-weight: normal;
            text-decoration: underline;
            color: #ffffff;
        }

        /*
        * CSS from <?= basename(str_replace('\\', '/', __CLASS__)) ?>::<?= __FUNCTION__ ?>() on nebule library.
        *
        * (c) <?= BOOTSTRAP_LICENCE ?> <?= BOOTSTRAP_AUTHOR ?> - <?php echo BOOTSTRAP_WEBSITE . "\n"; ?>
        *
        * This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
        *   License as published by the Free Software Foundation, either version 3 of the License or (at your option) any
        *   later version.
        *
        * This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
        *   warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
        *   details.
        *
        * You should have received a copy of the GNU General Public License along with this program.
        *   See at the end of the code file. If not, see https://www.gnu.org/licenses/.
        */
        .layout-main {
            width: 100%;
            height: 100%;
            display: flex;
        }

        /* Le centre de la page avec le contenu utile. Centrage vertical */
        .layout-content {
            margin: auto;
            padding: 74px 0 74px 0;
        }

        /* Spécifique bootstrap et app 0. */
        .parts {
            margin-bottom: 12px;
        }

        .partstitle {
            font-weight: bold;
        }

        #sync {
            clear: both;
            width: 100%;
            height: 50px;
        }

        #footer {
            position: fixed;
            bottom: 0;
            text-align: center;
            width: 100%;
            padding: 3px;
            background: #ababab;
            border-top-style: solid;
            border-top-color: #c8c8c8;
            border-top-width: 1px;
            margin: 0;
        }

        .error, .important {
            color: #ffffff;
            font-weight: bold;
        }

        .diverror {
            color: #ffffff;
            padding-top: 6px;
            padding-bottom: 6px;
        }

        .diverror pre {
            padding-left: 6px;
            margin: 3px;
            border-left-style: solid;
            border-left-color: #ababab;
            border-left-width: 1px;
        }

        #reload {
            padding-top: 32px;
            clear: both;
        }

        #reload a {
            color: #ffffff;
            font-weight: bold;
        }

        .important {
            background: #ffffff;
            color: #000000;
            font-weight: bold;
            margin: 10px;
            padding: 10px;
        }
    </style>
    <script language="javascript" type="text/javascript">
        <!--
        function replaceInlineContentFromURL(id, url) {
            document.getElementById(id).innerHTML = '<object class="inline" type="text/html" data="' + url + '" ></object>';
        }

        function followHref(url) {
            window.location.href = url;
        }

        //-->
    </script>
</head>
<?php
}



// ------------------------------------------------------------------------------------------
/**
 * Affichage de l'entête, du logo et du bas de page.
 *
 * @return void
 */
function bootstrap_htmlTop():void {
    global $nebuleServerEntity;
log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $name = ent_getFullName($nebuleServerEntity);
    if ($name === $nebuleServerEntity) {
        $name = '/';
    }
    $defaultApp = '0';
    if (lib_getOptionAsBool('permitApplication1')) {
        $defaultApp = '1';
    }

    ?>
<body>
<div class="layout-header">
    <div class="header-left">
        <a href="/?<?php echo LIB_ARG_SWITCH_APPLICATION . '=' . $defaultApp; ?>">
            <img title="App switch" alt="[]" src="<?php echo LIB_BOOTSTRAP_ICON; ?>"/>
        </a>
    </div>
    <div class="header-right">
        &nbsp;
    </div>
    <div class="header-center">
        <p>
            <?php echo $name . '<br />' . $nebuleServerEntity; ?>
        </p>
    </div>
</div>
<div class="layout-footer">
    <div class="footer-center">
        <p>
            <?php echo BOOTSTRAP_NAME; ?><br/>
            <?php echo BOOTSTRAP_VERSION; ?><br/>
            (c) <?php echo BOOTSTRAP_LICENCE . ' ' . BOOTSTRAP_AUTHOR; ?> - <a
                    href="http://<?php echo BOOTSTRAP_WEBSITE; ?>" target="_blank"
                    style="text-decoration:none;"><?php echo BOOTSTRAP_WEBSITE; ?></a>
        </p>
    </div>
</div>

    <?php
    echo '<div class="layout-main">' . "\n"; // TODO à revoir...
    echo '    <div class="layout-content">';
}

// ------------------------------------------------------------------------------------------
/**
 * Affichage de la fermeture de la page HTML.
 *
 * @return void
 */
function bootstrap_htmlBottom():void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    echo '    </div>' . "\n";
    echo '</div>';
    ?>

</body>
</html>
    <?php
}



// ------------------------------------------------------------------------------------------
/**
 * bootstrapNormalDisplayOnBreak()
 * La fonction bootstrapNormalDisplayOnBreak affiche l'écran du bootstrap en cas d'interruption.
 * L'interruption peut être appelée par l'utilisateur ou provoqué par une erreur lors des
 * vérifications de bon fonctionnement. Les vérifications ont lieu à chaque chargement de
 * page. Au cours de l'affichage de la page du bootstrap, les vérifications de bon
 * fonctionnement sont refait un par un avec affichage en direct du résultat.
 *
 * @return void
 */
function bootstrap_displayOnBreak(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    bootstrap_htmlHeader('break');
    bootstrap_htmlTop();
    bootstrap_breakDisplay1OnError();
    bootstrap_breakDisplay2Bootstrap();
    bootstrap_breakDisplay3LibraryPP();
    bootstrap_breakDisplay4LibraryPOO();
    bootstrap_breakDisplay5Application();
    bootstrap_breakDisplay6End();
    bootstrap_htmlBottom();
}

/**
 * Cette fonction affiche l'écran du bootstrap en cas d'interruption.
 * L'interruption peut être appelée par l'utilisateur ou provoqué par une erreur lors des
 * vérifications de bon fonctionnement. Les vérifications ont lieu à chaque chargement de
 * page. L'affichage est minimum, il est destiné à apparaître dans une page web déjà ouverte.
 *
 * @return void
 */
function bootstrap_inlineDisplayOnBreak(): void {
    global $nebuleInstance, $bootstrapBreak, $libraryRescueMode, $bootstrapLibraryIID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    ob_end_flush();

    echo "<div class=\"bootstrapErrorDiv\"><p>\n";
    echo '&gt; ' . BOOTSTRAP_NAME . ' ' . BOOTSTRAP_VERSION . "<br />\n";

    ksort($bootstrapBreak);
    echo 'Bootstrap break on : ';
    foreach ($bootstrapBreak as $number => $message) {
        echo '- [' . $number . '] ' . $message . "<br />\n";
    }
    if ($libraryRescueMode) {
        echo "RESCUE<br />\n";
    }

    echo 'nebule loading library : ' . $bootstrapLibraryIID . "<br />\n";
    echo 'Application loading : ' . $nebuleInstance->getRouterInstance()->getApplicationOID() . "<br />\n";
    echo 'tB=' . lib_getMetrologyTimer('tB') . "<br />\n";
    echo "</p></div>\n";
}

function bootstrap_breakDisplay1OnError(): void {
    global $bootstrapBreak, $libraryRescueMode, $bootstrapFlush;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    log_add('1: on error', 'info', __FUNCTION__, 'df175c8c');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#1 ' . BOOTSTRAP_NAME . ' break on</span><br/>' . "\n";

    ksort($bootstrapBreak);
    foreach ($bootstrapBreak as $number => $message) {
        echo '- [' . $number . '] <span class="error">' . $message . '</span>' . "<br />\n";
    }
    echo 'tB=' . lib_getMetrologyTimer('tB') . "<br />\n";
    if ($libraryRescueMode) {
        echo "RESCUE mode<br />\n";
    }
    if ($bootstrapFlush) {
        echo "FLUSH<br />\n";
    }
    if (count($bootstrapBreak) !== 0 && isset($bootstrapBreak[12])) {
        echo "<a href=\"?a=0\">? Return to application 0</a><br />\n";
    }
    $sessionId = session_id();
    echo '<a href="?f">? Flush PHP session</a> (' . substr(crypto_getDataHash($sessionId), 0, 6) . ')' . "\n";

    echo '</div>' . "\n";
}

function bootstrap_breakDisplay2Bootstrap(): void {
    global $bootstrapCodeIID, $bootstrapCodeBID, $bootstrapCodeSID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    log_add('2: bootstrap', 'info', __FUNCTION__, 'a844ce2c');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#2 bootstrap</span><br/>' . "\n";

    $data = file_get_contents(BOOTSTRAP_FILE_NAME);
    $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
    unset($data);

    bootstrap_echoLineTitle('bootstrap RID');
    bootstrap_echoLinkNID(LIB_RID_INTERFACE_BOOTSTRAP);
    echo "<br />\n";
    bootstrap_echoLineTitle('bootstrap BID');
    bootstrap_echoLinkNID($bootstrapCodeBID);
    echo "<br />\n";
    bootstrap_echoLineTitle('bootstrap CID');
    bootstrap_echoLinkNID(obj_getNID(BOOTSTRAP_CODING, LIB_REF_CODE_ALGO));
    echo "<br />\n";
    bootstrap_echoLineTitle('bootstrap IID');
    bootstrap_echoLinkNID($bootstrapCodeIID);
    echo "<br />\n";
    bootstrap_echoLineTitle('bootstrap OID');
    bootstrap_echoLinkNID($hash);
    echo ' ';
    bootstrap_echoEndLineTest(bootstrap_checkFingerprint());
    bootstrap_echoLineTitle('bootstrap SID');
    bootstrap_echoLinkNID($bootstrapCodeSID);
    echo "<br />\n";

    echo '</div>' . "\n";
}

function bootstrap_breakDisplay3LibraryPP(): void {
    global $nebuleSecurityAuthorities, $nebuleCodeAuthorities, $nebuleDirectoryAuthorities, $nebuleTimeAuthorities,
           $nebuleServerEntity, $nebuleDefaultEntity, $nebuleGhostPublicEntity, $codeBranchNID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    log_add('3: library PP', 'info', __FUNCTION__, '76c10058');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#3 nebule library PP</span><br/>' . "\n";

    bootstrap_echoLineTitle('library version');
    echo BOOTSTRAP_VERSION . "<br/>\n";

    bootstrap_echoLineTitle('puppetmaster');
    bootstrap_echoLinkNID(lib_getOptionAsString('puppetmaster'));
    echo "<br/>\n";

    foreach ($nebuleSecurityAuthorities as $m)
    {
        bootstrap_echoLineTitle('security authority');
        bootstrap_echoLinkNID($m);
        echo "<br/>\n";
    }

    foreach ($nebuleCodeAuthorities as $m)
    {
        bootstrap_echoLineTitle('code authority');
        bootstrap_echoLinkNID($m);
        echo "<br/>\n";
    }

    foreach ($nebuleDirectoryAuthorities as $m)
    {
        bootstrap_echoLineTitle('directory authority');
        bootstrap_echoLinkNID($m);
        echo "<br/>\n";
    }

    foreach ($nebuleTimeAuthorities as $m)
    {
        bootstrap_echoLineTitle('time authority');
        bootstrap_echoLinkNID($m);
        echo "<br/>\n";
    }

    bootstrap_echoLineTitle('server entity');
    bootstrap_echoLinkNID($nebuleServerEntity);
    echo "<br/>\n";

    bootstrap_echoLineTitle('default entity');
    bootstrap_echoLinkNID($nebuleDefaultEntity);
    echo "<br/>\n";

    bootstrap_echoLineTitle('ghost entity');
    bootstrap_echoLinkNID($nebuleGhostPublicEntity);
    echo "<br/>\n";

    bootstrap_echoLineTitle('code type');
    echo nebule::NEBULE_CODING . "<br/>\n";

    $codeBranchName = lib_getOptionAsString('codeBranch');
    if ($codeBranchName === '') {
        $codeBranchName = LIB_CONFIGURATIONS_DEFAULT['codeBranch'];
    }
    bootstrap_echoLineTitle('code branch');
    bootstrap_echoLinkNID($codeBranchNID);
    echo ' (' . $codeBranchName . ")<br />\n";

    bootstrap_echoLineTitle('php version');
    echo 'found ' . phpversion() . ', need >= ' . PHP_VERSION_MINIMUM;

    echo '</div>' . "\n";
}

function bootstrap_breakDisplay4LibraryPOO(): void {
    global $nebuleInstance, $bootstrapLibraryIID, $bootstrapLibraryOID, $bootstrapLibrarySID;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    log_add('4: library POO', 'info', __FUNCTION__, '811b1513');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#4 nebule library POO</span><br/>';
    flush();

    echo "tL=" . lib_getMetrologyTimer('tL') . "<br />\n";

    bootstrap_echoLineTitle('library RID');
    bootstrap_echoLinkNID(LIB_RID_INTERFACE_LIBRARY);
    echo "<br />\n";
    bootstrap_echoLineTitle('library IID');
    bootstrap_echoLinkNID($bootstrapLibraryIID);
    echo "<br />\n";
    bootstrap_echoLineTitle('library OID');
    bootstrap_echoLinkNID($bootstrapLibraryOID);
    if ($nebuleInstance->getRouterInstance()->getApplicationOID() !== '') {
        echo ' version ' . nebule::NEBULE_VERSION;
    }
    echo "<br />\n";

    if ($nebuleInstance instanceof \Nebule\Library\nebule) {
        bootstrap_echoLineTitle('library SID');
        bootstrap_echoLinkNID($bootstrapLibrarySID);
        echo "<br />\n";
        bootstrap_echoLineTitle('functional level');
        echo 'found ' . \Nebule\Library\nebule::NEBULE_FUNCTION_VERSION . ', need >= ' . BOOTSTRAP_FUNCTION_VERSION;
        echo "<br />\n";
        if ($nebuleInstance->getLoadingStatus()) {
            bootstrap_breakDisplay41LibraryEntities();
            bootstrap_breakDisplay42LibraryCryptography();
            bootstrap_breakDisplay43LibraryIO();
            bootstrap_breakDisplay44LibrarySocial();
            bootstrap_breakDisplay45LibraryStats();
        } else {
            bootstrap_echoLineTitle('library status');
            echo '<span class="error">Loading failed</span>' . "\n";
        }
    } else {
        bootstrap_echoLineTitle('library status');
        echo '<span class="error">Not loaded</span>' . "\n";
    }

    echo '</div>' . "\n";
}

function bootstrap_breakDisplay41LibraryEntities(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $nebuleInstanceCheck = $nebuleInstance->checkInstances();

    bootstrap_breakDisplay411DisplayEntity('puppetmaster',
        array($nebuleInstance->getAuthoritiesInstance()->getPuppetmasterEID() => $nebuleInstance->getAuthoritiesInstance()->getPuppetmasterEID()),
        array($nebuleInstance->getAuthoritiesInstance()->getPuppetmasterEID() => $nebuleInstance->getAuthoritiesInstance()->getPuppetmasterInstance()),
        $nebuleInstanceCheck > 10);

    bootstrap_breakDisplay411DisplayEntity('security authority',
        $nebuleInstance->getAuthoritiesInstance()->getSecurityAuthoritiesEID(),
        $nebuleInstance->getAuthoritiesInstance()->getSecurityAuthoritiesInstance(),
        $nebuleInstanceCheck > 20);

    bootstrap_breakDisplay411DisplayEntity('code authority',
        $nebuleInstance->getAuthoritiesInstance()->getCodeAuthoritiesEID(),
        $nebuleInstance->getAuthoritiesInstance()->getSecurityAuthoritiesInstance(),
        $nebuleInstanceCheck > 30);

    bootstrap_breakDisplay411DisplayEntity('directory authority',
        $nebuleInstance->getAuthoritiesInstance()->getDirectoryAuthoritiesEID(),
        $nebuleInstance->getAuthoritiesInstance()->getDirectoryAuthoritiesInstance(),
        $nebuleInstanceCheck > 40);

    bootstrap_breakDisplay411DisplayEntity('time authority',
        $nebuleInstance->getAuthoritiesInstance()->getTimeAuthoritiesEID(),
        $nebuleInstance->getAuthoritiesInstance()->getTimeAuthoritiesInstance(),
        $nebuleInstanceCheck > 50);

    bootstrap_breakDisplay411DisplayEntity('server entity',
        array($nebuleInstance->getEntitiesInstance()->getServerEntityEID() => $nebuleInstance->getEntitiesInstance()->getServerEntityEID()),
        array($nebuleInstance->getEntitiesInstance()->getServerEntityEID() => $nebuleInstance->getEntitiesInstance()->getServerEntityInstance()),
        $nebuleInstanceCheck > 60);

    bootstrap_breakDisplay411DisplayEntity('default entity',
        array($nebuleInstance->getEntitiesInstance()->getDefaultEntityEID() => $nebuleInstance->getEntitiesInstance()->getDefaultEntityEID()),
        array($nebuleInstance->getEntitiesInstance()->getDefaultEntityEID() => $nebuleInstance->getEntitiesInstance()->getDefaultEntityInstance()),
        $nebuleInstanceCheck > 70);

    bootstrap_breakDisplay411DisplayEntity('ghost entity',
        array($nebuleInstance->getEntitiesInstance()->getGhostEntityEID() => $nebuleInstance->getEntitiesInstance()->getGhostEntityEID()),
        array($nebuleInstance->getEntitiesInstance()->getGhostEntityEID() => $nebuleInstance->getEntitiesInstance()->getGhostEntityInstance()),
        $nebuleInstanceCheck > 80);

    bootstrap_breakDisplay411DisplayEntity('connected entity',
        array($nebuleInstance->getEntitiesInstance()->getConnectedEntityEID() => $nebuleInstance->getEntitiesInstance()->getConnectedEntityEID()),
        array($nebuleInstance->getEntitiesInstance()->getConnectedEntityEID() => $nebuleInstance->getEntitiesInstance()->getConnectedEntityInstance()),
        $nebuleInstanceCheck > 80);

    $entity = lib_getOptionAsString('subordinationEntity');
    if ($entity !== '') {
        $instance = $nebuleInstance->getCacheInstance()->newNodeByType($entity, Cache::TYPE_ENTITY);
        bootstrap_breakDisplay411DisplayEntity('subordination',
            array($entity => $entity),
            array($entity => $instance),
            $nebuleInstanceCheck > 80);
    } else {
        bootstrap_echoLineTitle('subordination');
        echo "none<br />\n";
    }


    if ($nebuleInstanceCheck !== 128) {
        bootstrap_echoLineTitle('entities error level');
        echo (string)$nebuleInstanceCheck . "<br />\n";
    }
}

function bootstrap_breakDisplay411DisplayEntity(string $title, array $listEID, array $listInstances, bool $ok): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    foreach ($listEID as $eid) {
        bootstrap_echoLineTitle($title);

        $name = $eid;
        if (isset($listInstances[$eid]) && $listInstances[$eid] instanceof \Nebule\Library\Entity) {
            $name = $listInstances[$eid]->getName();
        }

        if ($ok) {
            bootstrap_echoLinkNID($eid, $name);
            echo ' OK';
            if ($nebuleInstance->getAuthoritiesInstance()->getIsLocalAuthorityEID($eid)) {
                echo ' (local authority)';
            }
            if ($nebuleInstance->getAuthoritiesInstance()->getIsGlobalAuthorityEID($eid)) {
                echo ' (global authority)';
            }
            if (isset($listInstances[$eid]) && $listInstances[$eid] instanceof \Nebule\Library\Entity && $listInstances[$eid]->getHavePrivateKeyPassword()) {
                echo ' (unlocked)';
            }
        } else {
            echo '<span class="error">ERROR!</span>';
        }
        echo  "<br />\n";
    }
}

function bootstrap_breakDisplay42LibraryCryptography(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $_cryptoInstance = $nebuleInstance->getCryptoInstance();
    $_configurationInstance = $nebuleInstance->getConfigurationInstance();

    bootstrap_echoLineTitle('cryptography class');
    if (is_object($_cryptoInstance)) {
        echo $_cryptoInstance->getCryptoInstanceName() . "<br />\n";

        bootstrap_echoLineTitle('cryptography');
        echo 'hash ' . $_configurationInstance->getOptionAsString('cryptoHashAlgorithm') . ' ';
        bootstrap_echoEndLineTest($_cryptoInstance->checkFunction($_configurationInstance->getOptionAsString('cryptoHashAlgorithm'), Crypto::TYPE_HASH));

        bootstrap_echoLineTitle('cryptography');
        echo 'symmetric ' .  $_configurationInstance->getOptionAsString('cryptoSymmetricAlgorithm') . ' ';
        bootstrap_echoEndLineTest($_cryptoInstance->checkFunction($_configurationInstance->getOptionAsString('cryptoSymmetricAlgorithm'), Crypto::TYPE_SYMMETRIC));

        bootstrap_echoLineTitle('cryptography');
        echo 'asymmetric ' .  $_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm') . ' ';
        bootstrap_echoEndLineTest($_cryptoInstance->checkFunction($_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm'), Crypto::TYPE_ASYMMETRIC));

        $random = $_cryptoInstance->getRandom(2048, Crypto::RANDOM_PSEUDO);
        $entropy = (string)$_cryptoInstance->getEntropy($random);
        bootstrap_echoLineTitle('cryptography');
        echo 'pseudo-random entropy ' . $entropy . '/8 ';
        bootstrap_echoEndLineTest($entropy > 7.85);
    } else {
        bootstrap_echoEndLineTest(false);
    }
}

function bootstrap_breakDisplay43LibraryIO(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $ioInstance = $nebuleInstance->getIoInstance();

    bootstrap_echoLineTitle('i/o class');
    if (is_object($ioInstance)) {
        echo get_class($ioInstance);
        echo "<br />\n";

        // Afficher la configuration des stockages si disponible
        if (method_exists($ioInstance, 'getStorageConfiguration')) {
            $storageConfig = $ioInstance->getStorageConfiguration();
            if (!empty($storageConfig)) {
                bootstrap_echoLineTitle('i/o configuration');
                echo '<pre>' . htmlspecialchars(json_encode($storageConfig, JSON_PRETTY_PRINT)) . '</pre>';
                echo "<br />\n";
            }
        }

        // Afficher les instances de stockage
        if (method_exists($ioInstance, 'getStorageInstances')) {
            $storageInstances = $ioInstance->getStorageInstances();
            foreach ($storageInstances as $name => $storage) {
                bootstrap_echoLineTitle('storage: ' . htmlspecialchars($name));
                if ($storage instanceof \Nebule\Library\io) {
                    echo get_class($storage) . ' (' . $storage->getMode() . ') ' . $storage->getLocation() . ', links ';
                    if (!$storage->checkLinksDirectory()) {
                        echo 'directory <span class="error">ERROR!</span>';
                    } else if (!$storage->checkLinksRead()) {
                        echo 'read <span class="error">ERROR!</span>';
                    } else if ($storage->getMode() === 'RO') {
                        echo 'OK no write.';
                    } elseif ($storage->checkLinksWrite()) {
                        echo 'OK';
                    } else {
                        echo 'write <span class="error">ERROR!</span>';
                    }
                    echo ', objects ';
                    if (!$storage->checkObjectsDirectory()) {
                        echo 'directory <span class="error">ERROR!</span>';
                    } else if (!$storage->checkObjectsRead()) {
                        echo 'read <span class="error">ERROR!</span>';
                    } else if ($storage->getMode() === 'RO') {
                        echo 'OK no write.';
                    } elseif ($storage->checkObjectsWrite()) {
                        echo 'OK';
                    } else {
                        echo 'write <span class="error">ERROR!</span>';
                    }
                    // Afficher les chemins spécifiques pour ioDisk
                    if ($storage instanceof \Nebule\Library\ioDisk) {
                        if (method_exists($storage, 'getLinksFolder')) {
                            echo ', linksFolder=' . htmlspecialchars($storage->getLinksFolder());
                        }
                        if (method_exists($storage, 'getObjectsFolder')) {
                            echo ', objectsFolder=' . htmlspecialchars($storage->getObjectsFolder());
                        }
                    }
                } else {
                    echo get_class($storage) . ' error';
                }
                echo "<br />\n";
            }
        }
        
        // Afficher l'ancienne liste des modules pour compatibilité
        $list = $ioInstance->getModulesList();
        if (!empty($list)) {
            bootstrap_echoLineTitle('legacy i/o modules');
            foreach ($list as $class) {
                $module = $ioInstance->getModuleByType($class);
                echo get_class($module) . "<br />\n";
            }
        }
    } else {
        bootstrap_echoEndLineTest(false);
    }
}

function bootstrap_breakDisplay44LibrarySocial(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $socialInstance = $nebuleInstance->getSocialInstance();
    if (is_object($socialInstance)) {
        foreach ($socialInstance->getSocialInstances() as $moduleInstance) {
            bootstrap_echoLineTitle('social');
            if ($moduleInstance instanceof \Nebule\Library\Social) {
                echo get_class($moduleInstance);
                bootstrap_echoEndLineTest(true);
            } else {
                bootstrap_echoEndLineTest(false);
            }
        }
    } else {
        bootstrap_echoEndLineTest(false);
    }
}

function bootstrap_breakDisplay45LibraryStats(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    bootstrap_echoLineTitle('metrology inputs');
    echo 'Lr=' . lib_getMetrology('lr') . '+' . $nebuleInstance?->getMetrologyInstance()->getLinkRead() . ' ';
    echo 'Lv=' . lib_getMetrology('lv') . '+' . $nebuleInstance?->getMetrologyInstance()->getLinkVerify() . ' ';
    echo 'Or=' . lib_getMetrology('or') . '+' . $nebuleInstance?->getMetrologyInstance()->getObjectRead() . ' ';
    echo 'Ov=' . lib_getMetrology('or') . '+' . $nebuleInstance?->getMetrologyInstance()->getObjectVerify() . " (PP+POO)<br />\n";
    bootstrap_echoLineTitle('metrology buffers');
    echo 'Lc=' . $nebuleInstance?->getCacheInstance()->getCacheLinkSize() . ' ';
    echo 'Oc=' . $nebuleInstance?->getCacheInstance()->getCacheObjectSize() . ' ';
    echo 'Ec=' . $nebuleInstance?->getCacheInstance()->getCacheEntitySize() . ' ';
    echo 'Gc=' . $nebuleInstance?->getCacheInstance()->getCacheGroupSize() . ' ';
    echo 'Cc=' . $nebuleInstance?->getCacheInstance()->getCacheConversationSize() . ' ';
    echo 'CUc=' . $nebuleInstance?->getCacheInstance()->getCacheCurrencySize() . ' ';
    echo 'CPc=' . $nebuleInstance?->getCacheInstance()->getCacheTokenPoolSize() . ' ';
    echo 'CTc=' . $nebuleInstance?->getCacheInstance()->getCacheTokenSize() . ' ';
    echo 'CWc=' . $nebuleInstance?->getCacheInstance()->getCacheWalletSize();
}

function bootstrap_breakDisplay5Application(): void {
    global $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    log_add('5: application', 'info', __FUNCTION__, '7f1941a1');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#5 application</span><br/>' . "\n";

    bootstrap_echoLineTitle('name space');
    bootstrap_echoLinkNID($nebuleInstance->getRouterInstance()->getApplicationNameSpace());
    echo "<br />\n";
    bootstrap_echoLineTitle('application RID');
    bootstrap_echoLinkNID(LIB_RID_INTERFACE_APPLICATIONS);
    echo "<br />\n";
    bootstrap_echoLineTitle('application IID');
    bootstrap_echoLinkNID($nebuleInstance->getRouterInstance()->getApplicationIID());
    echo ' <a href="/?' . LIB_ARG_SWITCH_APPLICATION . '=' . $nebuleInstance->getRouterInstance()->getApplicationIID()  . '">load</a><br/>' . "\n";
    bootstrap_echoLineTitle('application OID');
    bootstrap_echoLinkNID($nebuleInstance->getRouterInstance()->getApplicationOID());
    echo "<br />\n";
    $ok = false;
    foreach ($nebuleInstance->getRouterInstance()->getApplicationSID() as $m) {
        bootstrap_echoLineTitle('application SID');
        bootstrap_echoLinkNID($m);
        echo '<br />';
        $ok = true;
    }
    if (!$ok) {
        bootstrap_echoLineTitle('application SID');
        bootstrap_echoLinkNID('/');
        echo '<br />';
    }
    echo "\n";

    echo '</div>' . "\n";
}

function bootstrap_breakDisplay6End(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    lib_setMetrologyTimer('tE');

    log_add('6: end', 'info', __FUNCTION__, '03a39126');
    echo '<div class="parts">' . "\n" . '<span class="partstitle">#6 end ' . BOOTSTRAP_NAME . '</span><br/>' . "\n";

    echo 'tE=' . lib_getMetrologyTimer('tE') . '<br/>' . "\n";

    echo '</div>' . "\n";
}

function bootstrap_echoLineTitle(string $title): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    $maxSize = 20;
    $title = trim($title);
    if (strlen($title) > $maxSize) {
        $title = substr($title, 0, $maxSize);
    }
    $c = strlen($title);
    while ($c <= $maxSize)
    {
        $title .= '&nbsp;';
        $c++;
    }
    echo $title . ' : ';
}

function bootstrap_echoEndLineTest(bool $test, string $suffix = ''): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($test) {
        echo ' OK ' . $suffix;
    } else {
        echo ' <span class="error">ERROR!</span>';
    }

    echo "<br />\n";
}

function bootstrap_echoLinkNID(string $nid, string $name = ''): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if ($name === '') {
        $name = $nid;
    }
    if (nod_checkNID($nid)) {
        echo '<a href="?' . LIB_ARG_SWITCH_APPLICATION . '=4&' . LIB_ARG_LINK . '=' . $nid . '">' . $name . '</a>';
    } else {
        echo $name;
    }
}



/*
 *
 *
 *
 *

 ==/ 6 /===================================================================================
 PART6 : First synchronization of code and environment.

 TODO.
 ------------------------------------------------------------------------------------------
 */

// ------------------------------------------------------------------------------------------
/**
 * Affichage de l'initialisation de l'entité locale instance du serveur.
 *
 * @return void
 */
function bootstrap_displayApplicationFirst(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // Ouvre la session PHP ici : l'affichage en flux du premier chargement
    // envoie les en-têtes HTTP dès les premiers flush(). La session peut
    // être refermée en cours d'affichage (session_abort() de
    // bootstrap_findLibraryPOO() à l'étape 8) ; la persistance de l'entité
    // instance du serveur déverrouillée à l'étape 10 passe donc par un
    // cycle explicite d'ouverture, écriture, fermeture, qui ne dépend pas
    // de la session restant active.
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    bootstrap_firstInitEnv();
    bootstrap_htmlHeader('first');
    bootstrap_htmlTop();
    bootstrap_firstDisplay1Breaks();
    $ok = bootstrap_firstDisplay2Folders();
    if ($ok) {
        $ok = bootstrap_firstDisplay3ReservedObjects();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay4Puppetmaster();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay5SyncAuthorities();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay6SyncObjects();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay7Subordination();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay8LibraryPOO();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay9OptionsFile();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay10LocaleEntity();
    }
    if ($ok) {
        $ok = bootstrap_firstDisplay11NeededObjects();
    }

    echo '<div id="parts">';
    if ($ok) {
        echo '&nbsp;&nbsp;OK finished!' . "\n";
    } else {
        echo '&gt; <span class="error">ERROR!</span>' . "\n";
    }
    echo '<br />? <span id="reload"><a href="">When ready, reload</a></span></div>' . "\n";

    bootstrap_htmlBottom();
}

function bootstrap_firstInitEnv(): void {
    global $optionCache, $nebuleCacheIsPublicKey;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $optionCache['permitWrite'] = true;
    $optionCache['permitWriteObject'] = true;
    $optionCache['permitSynchronizeObject'] = true;
    $optionCache['permitWriteLink'] = true;
    $optionCache['permitSynchronizeLink'] = true;
    $optionCache['permitWriteEntity'] = true;
    $optionCache['permitBufferIO'] = false;
    $nebuleCacheIsPublicKey = array();

    log_reopen('first');
    log_add('Loading', 'info', __FUNCTION__, '529d21e0');

    ob_end_clean();
}

/**
 * Only display multiples reasons of the break and detection of the first run.
 *
 * @return void
 */
function bootstrap_firstDisplay1Breaks(): void {
    global $bootstrapBreak, $libraryRescueMode;
    log_add('track functions', 'info', __FUNCTION__, 'b93c1dd2');

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#1 ' . BOOTSTRAP_NAME . ' break on (need first init)</span><br/>' . "\n";
    ksort($bootstrapBreak);
    foreach ($bootstrapBreak as $number => $message) {
        echo '- [' . $number . '] <span class="error">' . $message . '</span>' . "<br />\n";
    }

    echo 'tB=' . lib_getMetrologyTimer('tB') . "<br />\n";
    echo 'nebule library : ' . BOOTSTRAP_VERSION . ' PHP PP' . "<br />\n";
    if ($libraryRescueMode) {
        echo "RESCUE<br />\n";
    }
    echo "</div>\n";
}

/**
 * Display on first run the check of objects and links folders.
 *
 * @return bool
 */
function bootstrap_firstDisplay2Folders(): bool {
    log_add('track functions', 'info', __FUNCTION__, 'e0a8d6a5');
    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#2 folders</span><br/>' . "\n";

    if (!io_checkLinkFolder()) {
        log_add('error links folder', 'error', __FUNCTION__, 'f1d49c43');
        $ok = false;
        echo '<div class="diverror">' . "\n";
        ?>
        Unable to create folder <b><?php echo LIB_LOCAL_LINKS_FOLDER; ?></b> for links.<br/>
        On the same path as <b>index.php</b>, please create folder manually,<br/>
        and give it to web server process.<br/>
        As <i>root</i>, run :<br/>
        <pre>cd <?php echo getenv('DOCUMENT_ROOT'); ?>

mkdir <?php echo LIB_LOCAL_LINKS_FOLDER; ?>

chown <?php echo getenv('APACHE_RUN_USER') . '.' . getenv('APACHE_RUN_GROUP') . ' ' . LIB_LOCAL_LINKS_FOLDER; ?>

chmod 755 <?php echo LIB_LOCAL_LINKS_FOLDER; ?></pre>

        <?php
        echo "</div>\n";
    }

    if (!io_checkObjectFolder()) {
        log_add('error objects folder', 'error', __FUNCTION__, 'dc0c86a4');
        $ok = false;
        echo '<div class="diverror">' . "\n";
        ?>
        Unable to create folder <b><?php echo LIB_LOCAL_OBJECTS_FOLDER; ?></b> for objects.<br/>
        On the same path as <b>index.php</b>, please create folder manually,<br/>
        and give it to web server process.<br/>
        As <i>root</i>, run :<br/>
        <pre>cd <?php echo getenv('DOCUMENT_ROOT'); ?>

mkdir <?php echo LIB_LOCAL_OBJECTS_FOLDER; ?>

chown <?php echo getenv('APACHE_RUN_USER') . '.' . getenv('APACHE_RUN_GROUP') . ' ' . LIB_LOCAL_OBJECTS_FOLDER; ?>

chmod 755 <?php echo LIB_LOCAL_OBJECTS_FOLDER; ?></pre>

        <?php
        echo "</div>\n";
    }

    if ($ok) {
        log_add('ok folders', 'info', __FUNCTION__, '68c50ba0');
        echo " ok\n";
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Create if not present reserved objects needed by nebule.
 *
 * @return bool
 */
function bootstrap_firstDisplay3ReservedObjects(): bool {
    global $nebuleInstance;
    log_add('track functions', 'info', __FUNCTION__, 'bfe82100');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#3 reserved objects</span><br/>' . "\no: ";

    foreach (LIB_FIRST_LOCALISATIONS as $data) {
        $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
        if (io_checkNodeHaveContent($hash)) {
            echo '.';
        } else {
            log_add('need create objects ' . $hash . '(' . $data . ')', 'warn', __FUNCTION__, 'ca195598');
            if (io_objectWrite($data, $hash)) {
                echo '+';
            } else {
                $ok = false;
                log_add('error create object ' . $hash . '(' . $data . ')', 'error', __FUNCTION__, 'db5f45c3');
                echo 'E';
            }
        }
    }
    if ($nebuleInstance instanceof \Nebule\Library\nebule) {
        foreach (\Nebule\Library\References::RESERVED_OBJECTS as $data) {
            $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
            if (io_checkNodeHaveContent($hash)) {
                echo '.';
            } else {
                log_add('need create objects ' . $hash . '(' . $data . ')', 'warn', __FUNCTION__, 'ca99e341');
                if (io_objectWrite($data, $hash)) {
                    echo '+';
                } else {
                    $ok = false;
                    log_add('error create object ' . $hash . '(' . $data . ')', 'error', __FUNCTION__, 'aa35c67b');
                    echo 'E';
                }
            }
        }
    } else {
        foreach (LIB_FIRST_RESERVED_OBJECTS as $data) {
            $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
            if (io_checkNodeHaveContent($hash)) {
                echo '.';
            } else {
                log_add('need create objects ' . $hash . '(' . $data . ')', 'warn', __FUNCTION__, 'fc68d2ff');
                if (io_objectWrite($data, $hash)) {
                    echo '+';
                } else {
                    $ok = false;
                    log_add('error create object ' . $hash . '(' . $data . ')', 'error', __FUNCTION__, 'ad34de77');
                    echo 'E';
                }
            }
        }
    }
    foreach (LIB_FIRST_AUTHORITIES_PUBLIC_KEY as $data)
    {
        $hash = obj_getNID($data, lib_getOptionAsString('cryptoHashAlgorithm'));
        if (io_checkNodeHaveContent($hash)) {
            echo '.';
        } else {
            log_add('need create objects ' . $hash . '(' . $data . ')', 'warn', __FUNCTION__, '6a7b99a6');
            if (io_objectWrite($data, $hash)) {
                echo '+';
            } else {
                $ok = false;
                log_add('error create object ' . $hash . '(' . $data . ')', 'error', __FUNCTION__, 'bf5ebfff');
                echo 'E';
            }
        }
    }
    foreach (LIB_FIRST_LINKS as $link)
    {
        $algo = 'sha2.256';
        if (blk_checkExist($link)) {
            echo '.';
        } else {
            $hash = hash(crypto_getTranslatedHashAlgo($algo), $link);
            log_add('need create link ' . $hash . '(' . $link . ')', 'warn', __FUNCTION__, '8d9c24e2');
            if (blk_write($link)) {
                echo '+';
            } else {
                $ok = false;
                log_add('error create link ' . $hash . '(' . $link . ')', 'error', __FUNCTION__, '0df95565');
                echo 'E';
            }
        }
    }

    echo '<br />';
    if ($ok) {
        log_add('ok objects', 'info', __FUNCTION__, '5c7be016');
        echo " ok\n";
    } else {
        echo ' <span class=\"error\">nok</span>' . "\n";
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Ask for subordination of the puppetmaster.
 * - If a configuration file is present, extract puppetmaster eid as option.
 * - Else, if user gives argument with puppetmaster eid, extract and check:
 *   - If eid already locally present, use eid.
 *   - Else, if user gives argument with location, try to download eid object and links.
 *   - Else, use default puppetmaster eid.
 * - Else, ask user the puppetmaster eid and location by web form.
 * @return bool
 */
function bootstrap_firstDisplay4Puppetmaster(): bool {
    global $firstPuppetmasterEid;
    log_add('track functions', 'info', __FUNCTION__, 'c43675e6');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#4 puppetmaster</span><br/>' . "\n";

    if (file_exists(LIB_LOCAL_ENVIRONMENT_FILE)) {
        $firstPuppetmasterEid = lib_getOptionAsString('puppetmaster');
        bootstrap_echoLineTitle('puppetmaster');
        echo $firstPuppetmasterEid . "\n";
        log_add('get puppetmaster by config eid=' . $firstPuppetmasterEid, 'audit', __FUNCTION__, 'bf4b0577');
    } elseif (filter_has_var(INPUT_GET, LIB_ARG_FIRST_PUPPETMASTER_EID)) {
        $argEID = trim((string)filter_input(INPUT_GET, LIB_ARG_FIRST_PUPPETMASTER_EID, FILTER_SANITIZE_STRING, FILTER_FLAG_ENCODE_LOW));
        bootstrap_echoLineTitle('try puppetmaster');
        echo $argEID;
        log_add('input ' . LIB_ARG_FIRST_PUPPETMASTER_EID . ' ask define alternative puppetmaster eid=' . $argEID, 'audit', __FUNCTION__, '10a0bd6d');
        if (ent_checkIsPublicKey($argEID)) {
            echo " ok\n";
            $firstPuppetmasterEid = $argEID;
        } elseif (filter_has_var(INPUT_GET, LIB_ARG_FIRST_PUPPETMASTER_LOCATION)) {
            echo "<br/>\n";
            $argLocation = trim((string)filter_input(INPUT_GET, LIB_ARG_FIRST_PUPPETMASTER_LOCATION, FILTER_SANITIZE_STRING, FILTER_FLAG_ENCODE_LOW));
            bootstrap_echoLineTitle('try location');
            echo $argLocation . "<br/>\n";
            log_add('input ' . LIB_ARG_FIRST_PUPPETMASTER_LOCATION . ' ask define alternative puppetmaster location=' . $argLocation, 'audit', __FUNCTION__, '6d54e19e');
            echo 'verify... ';
            if (nod_checkNID($argEID, false)) {
                if (strlen($argLocation) !== 0 && filter_var($argLocation, FILTER_VALIDATE_URL) !== false) {
                    echo 'sync... ';
                    if (obj_getDistantContent($argEID, array($argLocation))
                        && lnk_getDistantOnLocations($argEID, array($argLocation))
                    ) {
                        echo 'ok ';
                        log_add('ok sync', 'normal', __FUNCTION__, '549a608d');
                    } else {
                        echo '<span class="error">cannot sync!</span> ';
                        log_add('error sync', 'error', __FUNCTION__, '4f4de95a');
                    }
                } else {
                    echo '<span class="error">not a node!</span> ';
                    log_add('eid ' . $argEID . ' is not node', 'warn', __FUNCTION__, '00000000');
                }
            }
            if (ent_checkIsPublicKey($argEID)) {
                $firstPuppetmasterEid = $argEID;
                echo 'ok';
                log_add('ok find alternative puppetmaster eid=' . $firstPuppetmasterEid, 'audit', __FUNCTION__, '5592ee60');
            } else {
                $firstPuppetmasterEid = LIB_DEFAULT_PUPPETMASTER_EID;
                echo '<span class="error">invalid!</span>';
                log_add('unable to find alternative puppetmaster eid=' . $firstPuppetmasterEid, 'error', __FUNCTION__, '102c9011');
            }
            echo "\n";
        } else {
            echo " <span class=\"error\">invalid!</span><br/>\n";
            bootstrap_echoLineTitle('puppetmaster');
            echo LIB_ARG_FIRST_PUPPETMASTER_EID . "\n";
            $firstPuppetmasterEid = LIB_DEFAULT_PUPPETMASTER_EID;
        }
    } else {
        log_add('query puppetmaster eid', 'info', __FUNCTION__, '70a99b83');
        ?>
        <form action="" method="get">
            <div>
                <label for="oid">EID &nbsp;&nbsp;&nbsp;&nbsp; :</label>
                <input type="text" id="eid" name="<?php echo LIB_ARG_FIRST_PUPPETMASTER_EID; ?>"
                       value="<?php echo LIB_DEFAULT_PUPPETMASTER_EID; ?>"/>
            </div>
            <div>
                <label for="loc">Location :</label>
                <input type="text" id="loc" name="<?php echo LIB_ARG_FIRST_PUPPETMASTER_LOCATION; ?>"
                       value="<?php echo LIB_DEFAULT_PUPPETMASTER_LOCATION; ?>"/>
            </div>
            <div class="button">
                <button type="submit">Submit</button>
            </div>
        </form>

        <?php
        $ok = false;
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Synchronize the entities needed by nebule.
 *
 * @return bool
 */
function bootstrap_firstDisplay5SyncAuthorities(): bool {
    global $nebuleLocalAuthorities;
    log_add('track functions', 'info', __FUNCTION__, 'f060a74c');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#5 synchronizing authorities</span><br/>' . "\n";

    $puppetmaster = lib_getOptionAsString('puppetmaster');

    bootstrap_echoLineTitle('puppetmaster');
    if (!ent_checkPuppetmaster($puppetmaster)) {
        echo 'sync... ';
        ent_syncPuppetmaster($puppetmaster);
    }
    if (ent_checkPuppetmaster($puppetmaster)) {
        echo $puppetmaster . ' ';
        echo 'ok';
    } else {
        echo " <span class=\"error\">invalid!</span>\n";
    }
    echo "<br/>\n";
    flush();

    // Activate as a local authority.
    $nebuleLocalAuthorities[0] = $puppetmaster;

    echo 'sync for authorities references';
    lnk_getDistantOnLocations(LIB_RID_SECURITY_AUTHORITY, array());
    echo '.';
    lnk_getDistantOnLocations(LIB_RID_CODE_AUTHORITY, array());
    echo '.';
    lnk_getDistantOnLocations(LIB_RID_TIME_AUTHORITY, array());
    echo '.';
    lnk_getDistantOnLocations(LIB_RID_DIRECTORY_AUTHORITY, array());
    echo '.';
    echo "<br/>\n";
    flush();

    // Try to find others authorities.
    $securityAuthorities = ent_getSecurityAuthorities(true);
    $codeAuthorities = ent_getCodeAuthorities(true);
    $timeAuthorities = ent_getTimeAuthorities(true);
    $directoryAuthorities = ent_getDirectoryAuthorities(true);

    bootstrap_echoLineTitle('security authority');
    if (count($securityAuthorities) !== 0) {
        if (!ent_checkSecurityAuthorities($securityAuthorities)) {
            echo 'sync... ';
            ent_syncAuthorities($securityAuthorities);
        }
        if (ent_checkSecurityAuthorities($securityAuthorities)) {
            // Active les autorités locales comme lib_init(), qui ne peut pas
            // les trouver au premier chargement sur une instance vierge.
            foreach ($securityAuthorities as $authority) {
                $nebuleLocalAuthorities[] = $authority;
            }
            $i=0;
            foreach ($securityAuthorities as $authority) {
                if ($i != 0) {
                    bootstrap_echoLineTitle('security authority');
                }
                echo $authority . ' ';
                echo 'ok';
                echo "<br/>\n";
                $i++;
            }
        } else {
            echo " <span class=\"error\">invalid!</span>\n<br/>\n";
            $ok = false;
        }
    } else {
        echo " <span class=\"error\">empty!</span>\n<br/>\n";
        $ok = false;
    }
    flush();

    bootstrap_echoLineTitle('code authority');
    if (count($codeAuthorities) !== 0) {
        if (!ent_checkCodeAuthorities($codeAuthorities)) {
            echo 'sync... ';
            ent_syncAuthorities($codeAuthorities);
        }
        if (ent_checkCodeAuthorities($codeAuthorities)) {
            // Active les autorités locales comme lib_init(), qui ne peut pas
            // les trouver au premier chargement sur une instance vierge.
            // Sans elles, les liens de code (branche, IID, OID) seraient
            // rejetés par le filtre social à l'étape suivante.
            foreach ($codeAuthorities as $authority) {
                $nebuleLocalAuthorities[] = $authority;
            }
            $i=0;
            foreach ($codeAuthorities as $authority) {
                if ($i !== 0) {
                    bootstrap_echoLineTitle('code authority');
                }
                echo $authority . ' ';
                echo 'ok';
                echo "<br/>\n";
                $i++;
            }
        } else {
            echo " <span class=\"error\">invalid!</span>\n<br/>\n";
            $ok = false;
        }
    } else {
        echo " <span class=\"error\">empty!</span>\n<br/>\n";
        $ok = false;
    }
    flush();

    bootstrap_echoLineTitle('time authority');
    if (count($timeAuthorities) !== 0) {
        if (!ent_checkTimeAuthorities($timeAuthorities)) {
            echo 'sync... ';
            ent_syncAuthorities($timeAuthorities);
        }
        if (ent_checkTimeAuthorities($timeAuthorities)) {
            $i=0;
            foreach ($timeAuthorities as $authority) {
                if ($i != 0) {
                    bootstrap_echoLineTitle('time authority');
                }
                echo $authority . ' ';
                echo 'ok';
                echo "<br/>\n";
                $i++;
            }
        } else {
            echo " <span class=\"error\">invalid!</span>\n<br/>\n";
            $ok = false;
        }
    } else {
        echo " <span class=\"error\">empty!</span>\n<br/>\n";
        $ok = false;
    }
    flush();

    bootstrap_echoLineTitle('directory authority');
    if (count($directoryAuthorities) !== 0) {
        if (!ent_checkDirectoryAuthorities($directoryAuthorities)) {
            echo 'sync... ';
            ent_syncAuthorities($directoryAuthorities);
        }
        if (ent_checkDirectoryAuthorities($directoryAuthorities)) {
            $i=0;
            foreach ($directoryAuthorities as $authority) {
                if ($i !== 0) {
                    bootstrap_echoLineTitle('directory authority');
                }
                echo $authority . ' ';
                echo 'ok';
                echo "<br/>\n";
                $i++;
            }
        } else {
            echo " <span class=\"error\">invalid!</span>\n<br/>\n";
            $ok = false;
        }
    } else {
        echo " <span class=\"error\">empty!</span>\n<br/>\n";
        $ok = false;
    }
    flush();

    if ($ok) {
        log_add('ok sync authority', 'info', __FUNCTION__, 'c5b55957');
    } else {
        log_add('error sync authority', 'error', __FUNCTION__, '68292d6d');
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Synchronisation des objets sur internet pour fonctionner.
 *
 * @return bool
 */
function bootstrap_firstDisplay6SyncObjects(): bool {
    global $codeBranchName, $codeBranchNameRID, $codeBranchRID, $codeBranchNID;
    log_add('track functions', 'info', __FUNCTION__, '75d12813');

    $ok = true;
    $refAppsID = LIB_RID_INTERFACE_APPLICATIONS;
    $refLibID = LIB_RID_INTERFACE_LIBRARY;
    $libIID = app_getByRef($refLibID);
    $libOID = app_getCode($libIID);
    $refBootID = LIB_RID_INTERFACE_BOOTSTRAP;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#6 synchronizing objets</span><br/>' . "\n";

    lnk_getDistantOnLocations(LIB_RID_CODE_BRANCH, LIB_FIRST_LOCALISATIONS);
    lnk_getDistantOnLocations($libOID, LIB_FIRST_LOCALISATIONS);

    app_getCurrentBranch();
    if ($codeBranchName === '') {
        $codeBranchName = LIB_CONFIGURATIONS_DEFAULT['codeBranch'];
    }
    echo 'code branch name &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $codeBranchName . "<br />\n";
    flush();

    lnk_getDistantOnLocations($codeBranchNameRID, LIB_FIRST_LOCALISATIONS);
    lnk_getDistantOnLocations(obj_getNID('nebule/objet/nom', LIB_REF_CODE_ALGO), LIB_FIRST_LOCALISATIONS);
    app_getCurrentBranch();
    echo 'code branch name RID &nbsp;: ' . $codeBranchNameRID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($codeBranchRID, LIB_FIRST_LOCALISATIONS);
    app_getCurrentBranch();
    echo 'code branch RID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $codeBranchRID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($codeBranchNID, LIB_FIRST_LOCALISATIONS);
    app_getCurrentBranch();
    echo 'code branch NID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $codeBranchNID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($refBootID, LIB_FIRST_LOCALISATIONS);
    echo 'bootstrap RID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $refBootID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($refLibID, LIB_FIRST_LOCALISATIONS);
    echo 'library RID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $refLibID . "<br />\n";
    flush();

    $libIID = app_getByRef($refLibID);
    lnk_getDistantOnLocations($libIID, LIB_FIRST_LOCALISATIONS);
    $libOID = app_getCode($libIID);
    echo 'library IID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $libIID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($libOID, LIB_FIRST_LOCALISATIONS);
    obj_getDistantContent($libOID, LIB_FIRST_LOCALISATIONS);
    echo 'library OID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $libOID . "<br />\n";
    flush();

    lnk_getDistantOnLocations($refAppsID, LIB_FIRST_LOCALISATIONS);
    echo 'applications RID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . $refAppsID . "<br />\n";
    flush();

    // Synchronise le code et les noms des applications.
    // Les liens arrivent avec les nœuds, mais le contenu des objets (code de
    // l'application, textes des noms) doit être téléchargé.
    $appIIDs = app_getList($refAppsID, false, true);
    foreach ($appIIDs as $appIID) {
        lnk_getDistantOnLocations($appIID, LIB_FIRST_LOCALISATIONS);

        // Code de l'application : le nœud de l'OID apporte les liens de type
        // MIME, le contenu de l'OID est le code lui-même.
        $appOIDs = array();
        $codeLinks = array();
        $filterCode = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => $appIID,
            'bl/rl/nid3' => $codeBranchNID,
            'bl/rl/nid4' => '',
        );
        lnk_getList($appIID, $codeLinks, $filterCode, false);
        foreach ($codeLinks as $codeLink) {
            $appOIDs[$codeLink['bl/rl/nid2']] = $codeLink['bl/rl/nid2'];
        }
        foreach ($appOIDs as $appOID) {
            lnk_getDistantOnLocations($appOID, LIB_FIRST_LOCALISATIONS);
            obj_getDistantContent($appOID, LIB_FIRST_LOCALISATIONS);
        }

        // Noms et surnoms.
        foreach (array('nebule/objet/nom', 'nebule/objet/surnom') as $nameType) {
            $nameNID = obj_getNID($nameType, LIB_REF_CODE_ALGO);
            $nameLinks = array();
            $filterName = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $appIID,
                'bl/rl/nid3' => $nameNID,
                'bl/rl/nid4' => '',
            );
            lnk_getList($appIID, $nameLinks, $filterName, false);
            foreach ($nameLinks as $nameLink) {
                obj_getDistantContent($nameLink['bl/rl/nid2'], LIB_FIRST_LOCALISATIONS);
            }
        }
    }
    echo 'applications OID &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ' . count($appIIDs) . " apps<br />\n";
    flush();

    /*if (!io_checkNodeHaveLink($refAppsID)
        || !io_checkNodeHaveLink($refLibID)
        || !io_checkNodeHaveLink($libIID)
        || !io_checkNodeHaveLink($libOID)
        || !io_checkNodeHaveLink($refBootID)
        || $libOID == ''
    ) {
        log_add('need sync reference objects', 'warn', __FUNCTION__, '0f21ad26');
    }*/


    if (io_checkNodeHaveLink($refAppsID)
        && io_checkNodeHaveLink($refLibID)
        && io_checkNodeHaveLink($libIID)
        && io_checkNodeHaveLink($libOID)
        && io_checkNodeHaveLink($refBootID)
        && $libOID !== ''
    ) {
        log_add('ok sync objects', 'info', __FUNCTION__, '4473358f');
        echo "ok\n";
    } else {
        $ok = false;
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Ask for subordination of the local entity.
 *
 * @return bool
 */
function bootstrap_firstDisplay7Subordination(): bool {
    global $firstPuppetmasterEid, $firstSubordinationEID;
    log_add('track functions', 'info', __FUNCTION__, 'bc32d2f4');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#7 subordination</span><br/>' . "\n";

    if (!file_exists(LIB_LOCAL_ENVIRONMENT_FILE)) {
        if (!filter_has_var(INPUT_GET, LIB_ARG_FIRST_SUBORDINATION_EID)) {
            log_add('query subordination eid', 'info', __FUNCTION__, '213a735c');
            ?>
            <form action="" method="get">
                <div>
                    <label for="oid">EID &nbsp;&nbsp;&nbsp;&nbsp; :</label>
                    <input type="text" id="eid" name="<?php echo LIB_ARG_FIRST_SUBORDINATION_EID; ?>"/>
                </div>
                <div>
                    <label for="loc">Location :</label>
                    <input type="text" id="loc" name="<?php echo LIB_ARG_FIRST_SUBORDINATION_LOCATION; ?>"/>
                    <input type="hidden" id="puppetmaster" name="<?php echo LIB_ARG_FIRST_PUPPETMASTER_EID; ?>"
                           value="<?php echo $firstPuppetmasterEid; ?>"/>
                </div>
                <div class="button">
                    <button type="submit">Submit</button>
                </div>
            </form>

            <?php
            $ok = false;
        } else {
            $argEID = trim((string)filter_input(INPUT_GET, LIB_ARG_FIRST_SUBORDINATION_EID, FILTER_SANITIZE_STRING, FILTER_FLAG_ENCODE_LOW));
            log_add('input ' . LIB_ARG_FIRST_SUBORDINATION_EID . ' ask define subordination eid=' . $argEID, 'warn', __FUNCTION__, 'a875618e');
            if (nod_checkNID($argEID, false)) {
                echo 'try alternative subordination eid : ' . $argEID . ' ';
                $firstSubordinationEID = $argEID;
                $argLocation = trim((string)filter_input(INPUT_GET, LIB_ARG_FIRST_SUBORDINATION_LOCATION, FILTER_SANITIZE_STRING, FILTER_FLAG_ENCODE_LOW));
                log_add('input ' . LIB_ARG_FIRST_SUBORDINATION_LOCATION . ' ask define subordination location=' . $argLocation, 'info', __FUNCTION__, 'c1c943a5');
                if ($argLocation !== '' && filter_var($argLocation, FILTER_VALIDATE_URL) !== false) {
                    echo 'sync...';
                    obj_getDistantContent($argEID, array($argLocation));
                    lnk_getDistantOnLocations($argEID, array($argLocation));
                }
            } else {
                log_add('unable to find subordination eid', 'error', __FUNCTION__, '5cd18917');
                echo " <span class=\"error\">invalid!</span>\n";
                $argLocation = '';
                $firstSubordinationEID = '';
            }
            echo "<br />\n";
            echo 'subordination to : ' . $firstSubordinationEID . "<br />\n";
            echo 'location on &nbsp;&nbsp;&nbsp;&nbsp; : ' . $argLocation . "\n";
        }
    } else {
        $firstSubordinationEID = lib_getOptionAsString('subordinationEntity');
        bootstrap_echoLineTitle('subordination to');
        echo $firstSubordinationEID . "\n";
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Charge la bibliothèque nebule.
 * Les étapes précédentes ont synchronisé les objets de code : la bibliothèque
 * est maintenant trouvable même si le premier chargement de main() a échoué.
 * Les étapes suivantes s'appuient sur la bibliothèque : génération du fichier
 * des options depuis Configuration::OPTIONS_LIST, génération de l'entité
 * instance locale.
 *
 * @return bool
 */
function bootstrap_firstDisplay8LibraryPOO(): bool {
    global $nebuleInstance, $libraryPPCheckOK;
    log_add('track functions', 'info', __FUNCTION__, '1e2a3b4c');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#8 library loading</span><br/>' . "\n";

    if (!$nebuleInstance instanceof \Nebule\Library\nebule) {
        // Si la première initialisation a échoué, le chargement de la
        // bibliothèque est resté désactivé. Les objets sont maintenant
        // synchronisés, on réactive et on retente le chargement.
        $libraryPPCheckOK = true;
        $bootstrapLibraryState = array();
        bootstrap_findLibraryPOO($bootstrapLibraryState);
        bootstrap_includeLibraryPOO();
        bootstrap_loadLibraryPOO($bootstrapLibraryState);
    }

    if ($nebuleInstance instanceof \Nebule\Library\nebule) {
        log_add('ok load library', 'info', __FUNCTION__, '2e3a4b5c');
        echo "ok\n";
    } else {
        log_add('error load library', 'error', __FUNCTION__, '3e4a5b6c');
        echo '<span class="error">ERROR!</span><br />' . "\n";
        echo '<div class="diverror">' . "\n";
        echo 'Unable to load the nebule library.<br/>' . "\n";
        echo 'Check the synchronization with the puppetmaster.' . "\n";
        echo "</div>\n";
        $ok = false;
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Crée le fichier des options par défaut.
 *
 * @return bool
 */
function bootstrap_firstDisplay9OptionsFile(): bool {
    global $firstPuppetmasterEid, $firstSubordinationEID;
    log_add('track functions', 'info', __FUNCTION__, '82655082');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#9 options file</span><br/>' . "\n";

    $defaultOptions = "# Generated by the " . BOOTSTRAP_NAME . ", part of the " . BOOTSTRAP_AUTHOR . ".\n";
    $defaultOptions .= "# " . BOOTSTRAP_SURNAME . "\n";
    $defaultOptions .= "# Version : " . BOOTSTRAP_VERSION . "\n";
    $defaultOptions .= "# http" . "://" . BOOTSTRAP_WEBSITE . "\n";
    $defaultOptions .= "\n";
    $defaultOptions .= "# nebule php\n";
    $defaultOptions .= "# Options written here are write-protected for the library and all applications.\n";
    // La liste des options vient de la bibliothèque, source de vérité unique.
    // La bibliothèque est chargée par l'étape précédente.
    foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $option) {
        $value = \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option] ?? '';
        $prefix = '#';
        if ($option === 'puppetmaster' && $firstPuppetmasterEid !== '') {
            $value = $firstPuppetmasterEid;
            $prefix = '';
        }
        if ($option === 'subordinationEntity' && $firstSubordinationEID !== '') {
            $value = $firstSubordinationEID;
            $prefix = '';
        }
        $defaultOptions .= $prefix . $option . ' = ';
        if ((\Nebule\Library\Configuration::OPTIONS_TYPE[$option] ?? '') === 'boolean' && $value !== 'true') {
            $defaultOptions .= 'false';
        } else {
            $defaultOptions .= $value;
        }
        $defaultOptions .= "\n";
    }

    if (!file_exists(LIB_LOCAL_ENVIRONMENT_FILE)) {
        log_add('need create options file', 'warn', __FUNCTION__, '58d07f71');
        echo "creating<br />\n";
        file_put_contents(LIB_LOCAL_ENVIRONMENT_FILE, $defaultOptions);
    }

    if (!file_exists(LIB_LOCAL_ENVIRONMENT_FILE)) {
        echo ' <span class="error">ERROR!</span><br />' . "\n";
        echo '<div class="diverror">' . "\n";
        ?>
        Unable to create options file <b><?php echo LIB_LOCAL_ENVIRONMENT_FILE; ?></b> .<br/>
        On the same path as <b>index.php</b>, please create file manually.<br/>
        As <i>root</i>, run :<br/>
        <pre>cd <?php echo getenv('DOCUMENT_ROOT'); ?>

cat &gt; <?php echo LIB_LOCAL_ENVIRONMENT_FILE; ?> &lt;&lt; EOF
<?php echo $defaultOptions; ?>
EOF

chmod 644 <?php echo LIB_LOCAL_ENVIRONMENT_FILE; ?>
</pre>

        <?php
        echo "</div>\n";
        $ok = false;
    } else {
        log_add('ok have options file', 'info', __FUNCTION__, '91e9b5bd');
        echo "ok\n";
    }

    echo "</div>\n";

    return $ok;
}

/**
 * Crée l'entité locale instance du serveur.
 * La génération des clés et des liens est déléguée à la bibliothèque.
 *
 * @return bool
 * @throws /Random/RandomException
 */
function bootstrap_firstDisplay10LocaleEntity(): bool {
    global $nebuleInstance, $nebuleGhostPublicEntity, $nebuleGhostPrivateEntity, $nebuleGhostPasswordEntity;
    log_add('track functions', 'info', __FUNCTION__, '2afa52df');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#10 local entity for server</span><br/>' . "\n";

    if ($nebuleInstance instanceof \Nebule\Library\nebule) {
        if (file_put_contents(LIB_LOCAL_ENTITY_FILE, '0') !== false) {
            echo 'new server entity<br/>' . "\n";

            $nebuleGhostPasswordEntity = '';
            try {
                $newPasswd = random_bytes(LIB_FIRST_GENERATED_PASSWORD_SIZE * 20);
            } catch (\Throwable $e) {
                $newPasswd = 'ERROR GEN RANDOM ';
            }
            $nebuleGhostPasswordEntity .= preg_replace('/[^a-zA-Z0-9,;:*&#+=_-]/', '', $newPasswd);
            $nebuleGhostPasswordEntity = (string)substr($nebuleGhostPasswordEntity, 0, LIB_FIRST_GENERATED_PASSWORD_SIZE);
            /** @noinspection PhpUnusedLocalVariableInspection */
            $newPasswd = '0123456789012345678901234567890123456789012345678901234567890123456789012345678901234567890123456789';
            /** @noinspection PhpUnusedLocalVariableInspection */
            $newPasswd = null;

            $nebuleGhostPublicEntity = '0';
            $nebuleGhostPrivateEntity = '0';
            // Génère une nouvelle entité avec la bibliothèque.
            $createAlgo = lib_getOptionAsString('cryptoAsymmetricAlgorithm');
            // Sur une instance vierge, aucune entité connectée n'est déverrouillée :
            // la bibliothèque n'autorise la création d'une entité que par l'option
            // publique. Le forçage en cache ne dure que le temps de la requête de
            // premier chargement ; il ne modifie ni le fichier d'options, ni la
            // posture de l'instance une fois installée.
            $nebuleInstance->getConfigurationInstance()->setOptionCache('permitPublicCreateEntity', 'true');
            $instance = new \Nebule\Library\Entity($nebuleInstance, 'new');
            $instance->createNewEntity($createAlgo);
            $generateOK = false;
            if (is_a($instance, '\Nebule\Library\Entity')
                && $instance->getID() != '0'
            ) {
                // Écrit les objets et liens de la clé publique, puis re-chiffre
                // la clé privée avec le mot de passe affiché (écrit aussi son
                // objet, son lien de type et le lien 'f' vers la clé publique).
                $instance->setCreateWrite();
                $generateOK = $instance->setNewPrivateKeyPassword($nebuleGhostPasswordEntity);
            }
            if (!$generateOK) {
                log_add('error generate local entity', 'error', __FUNCTION__, '4f506172');
                echo '<span class="error">ERROR!</span><br />' . "\n";
                echo '<div class="diverror">' . "\n";
                echo 'Unable to generate the local entity keys.<br/>' . "\n";
                echo 'Check the availability of a crypto library (openssl or sodium).' . "\n";
                echo "</div>\n";
                $ok = false;
                echo "</div>\n";
                return $ok;
            }
            $nebuleGhostPublicEntity = $instance->getID();
            $nebuleGhostPrivateEntity = $instance->getPrivateKeyOID();
            log_add('switch to new entity ' . $nebuleGhostPublicEntity, 'warn', __FUNCTION__, '94c27df0');

            // Définit l'entité comme entité instance du serveur.
            file_put_contents(LIB_LOCAL_ENTITY_FILE, $nebuleGhostPublicEntity);
            // L'instance vient du cache : seules les entités du cache ont
            // leur état sauvegardé dans l'état de session de la bibliothèque,
            // puis restauré au chargement suivant.
            $ghost = $nebuleInstance->getCacheInstance()->newEntity($nebuleGhostPublicEntity);
            if (!$ghost->setPrivateKeyPassword($nebuleGhostPasswordEntity)) {
                log_add('error unlock new server entity', 'error', __FUNCTION__, '1f0e9d74');
                echo '<span class="error">Unlock new server entity ERROR!</span><br />' . "\n";
            }
            // Persiste le déverrouillage : l'état de la bibliothèque porte
            // l'entité déverrouillée, et les slots désignent l'entité comme
            // fantôme et connectée. La session ouverte au début du premier
            // chargement a pu être refermée depuis par le session_abort() de
            // bootstrap_findLibraryPOO() appelé à l'étape 8 : une écriture
            // directe dans $_SESSION serait alors perdue à la réouverture
            // suivante, qui relit le contenu sauvegardé. On passe donc par
            // un cycle complet d'ouverture, écriture, fermeture. Avec
            // session.use_cookies=0, l'ouverture ne transmet pas d'en-tête
            // et réussit même après les flush() de l'affichage en flux.
            $encodedLibraryState = bootstrap_getLibraryPOOState();
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            if (session_start()) {
                $_SESSION['bootstrapLibraryState'] = $encodedLibraryState;
                $_SESSION['Options']['nebuleGhostEntityInstance'] = $nebuleGhostPublicEntity;
                $_SESSION['Options']['nebuleConnectedEntityInstance'] = $nebuleGhostPublicEntity;
                session_write_close();
            } else {
                log_add('error persist library state on session', 'error', __FUNCTION__, '4e9f2d0e');
            }
            $nebuleInstance->getEntitiesInstance()->setGhostEntity($ghost);
            $nebuleInstance->getEntitiesInstance()->setGhostEntityPassword($nebuleGhostPasswordEntity);

            // Calcul le nom.
            $hexValue = preg_replace('/[[:^xdigit:]]/', '', $nebuleGhostPublicEntity);
            $genName = hex2bin($hexValue . $hexValue);
            $name = '';
            // Filtrage des caractères du nom dans un espace restreint.
            for ($i = 0, $iMax = strlen($genName); $i < $iMax; $i++) {
                $a = ord($genName[$i]);
                if (($a > 96 && $a < 123)) {
                    $name .= $genName[$i];
                    // Insertion de voyelles.
                    if (($i % 3) === 0) {
                        $car = hexdec(bin2hex(random_bytes(1))) % 14;
                        switch ($car) {
                            case 0 :
                            case 6 :
                                $name .= 'a';
                                break;
                            case 1 :
                            case 7 :
                            case 11 :
                            case 13 :
                                $name .= 'e';
                                break;
                            case 2 :
                            case 8 :
                                $name .= 'i';
                                break;
                            case 3 :
                            case 9 :
                                $name .= 'o';
                                break;
                            case 4 :
                            case 10 :
                            case 12 :
                                $name .= 'u';
                                break;
                            case 5 :
                                $name .= 'y';
                                break;
                        }
                    }
                }
            }
            $name = substr($name . 'robott', 0, LIB_FIRST_GENERATED_NAME_SIZE);

            // Écrit le nom de l'entité comme propriété signée par elle-même.
            $instance->setSelfProperty(\Nebule\Library\References::REFERENCE_NEBULE_OBJET_NOM, $name);

            bootstrap_echoLineTitle('public ID');
            echo $nebuleGhostPublicEntity . '<br/>' . "\n";
            bootstrap_echoLineTitle('private ID');
            echo $nebuleGhostPrivateEntity . '<br/>' . "\n";
            ?>

            <div class="important">
                name &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <?php echo $name; ?><br/>
                public ID : <?php echo $nebuleGhostPublicEntity; ?><br/>
                password &nbsp;: <?php echo htmlspecialchars($nebuleGhostPasswordEntity); ?><br/>
                Please keep and save securely these private information!
            </div>
            <?php
        } else {
            file_put_contents(LIB_LOCAL_ENTITY_FILE, '0');
            echo '<span class="error">ERROR!</span><br />' . "\n";
            echo '<div class="diverror">' . "\n";
            ?>
            Unable to create local entity file <b><?php echo LIB_LOCAL_ENTITY_FILE; ?></b> .<br/>
            On the same path as <b>index.php</b>, please create file manually.<br/>
            As <i>root</i>, run :<br/>
            <pre>cd <?php echo getenv('DOCUMENT_ROOT'); ?>

touch <?php echo LIB_LOCAL_ENTITY_FILE; ?>

chown <?php echo getenv('APACHE_RUN_USER') . '.' . getenv('APACHE_RUN_GROUP') . ' ' . LIB_LOCAL_ENTITY_FILE; ?>

chmod 644 <?php echo LIB_LOCAL_ENTITY_FILE; ?>
</pre>

            <?php
            echo "</div>\n";
        }
    } else {
        echo '<span class="error">ERROR cannot load library!</span><br />' . "\n";
        $ok = false;
    }
    echo "</div>\n";

    return $ok;
}

/**
 * Create if not present objects needed by nebule.
 *
 * @return bool
 */
function bootstrap_firstDisplay11NeededObjects(): bool {
    global $nebuleInstance, $nebuleGhostPasswordEntity;
    log_add('track functions', 'info', __FUNCTION__, '3da38181');

    $ok = true;

    echo '<div class="parts">' . "\n";
    echo '<span class="partstitle">#11 needed objects</span><br/>' . "\n";

    if (is_a($nebuleInstance, nebule::class)
        && \Nebule\Library\References::createNodeReferences($nebuleInstance)
        && \Nebule\Library\References::createLinkReferences($nebuleInstance)
    ) {
        log_add('ok objects', 'info', __FUNCTION__, 'ba3772d3');
        echo " ok\n";
    } else {
        $ok = false;
        echo ' <span class="error">nok</span>' . "\n";
    }

    echo "</div>\n";

    $nebuleGhostPasswordEntity = '0123456789012345678901234567890123456789012345678901234567890123456789012345678901234567890123456789';
    //$nebuleGhostPasswordEntity = null;

    return $ok;
}



/*
 *
 *
 *
 *

 ==/ 7 /===================================================================================
 PART7 : Main display router.

 TODO.
 ------------------------------------------------------------------------------------------
 */

function bootstrap_displayRouter(): void {
    global $bootstrapBreak, $needFirstSynchronization, $bootstrapInlineDisplay, $nebuleInstance;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    // End of Web page buffering with a buffer erased before display important things.
    echo 'Display test of erased buffer - must not be prompted!';
    ob_end_clean();


    if ($needFirstSynchronization && !$bootstrapInlineDisplay) { // Break on the first run, many things to do before continue.
        log_add('load first', 'info', __FUNCTION__, '63d9bc00');
        bootstrap_displayApplicationFirst();
    } elseif (count($bootstrapBreak) > 0) { // Break on problems on bootstrap load or on the user query.
        log_add('load break', 'info', __FUNCTION__, '4abf554b');
        if ($bootstrapInlineDisplay) {
            bootstrap_inlineDisplayOnBreak();
        } else {
            bootstrap_displayOnBreak();
        }
    } else {
        io_close();
        $nebuleInstance->getRouterInstance()->router();
        log_reopen(BOOTSTRAP_NAME);
    }
}

function bootstrap_logMetrology(): void {
    global $nebuleInstance, $nebuleMetrologyTimers;
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');

    $timers = '';
    foreach ($nebuleMetrologyTimers as $i => $v) {
        $timers .= " $i=$v";
    }

    if ($nebuleInstance instanceof \Nebule\Library\nebule) {
        $caches = ' Lr=' . lib_getMetrology('lr') . '+' . $nebuleInstance?->getMetrologyInstance()->getLinkRead()
            . ' Lv=' . lib_getMetrology('lv') . '+' . $nebuleInstance?->getMetrologyInstance()->getLinkVerify()
            . ' Or=' . lib_getMetrology('or') . '+' . $nebuleInstance?->getMetrologyInstance()->getObjectRead()
            . ' Ov=' . lib_getMetrology('ov') . '+' . $nebuleInstance?->getMetrologyInstance()->getObjectVerify()
            . ' (PP+POO) -'
            . ' LC=' . $nebuleInstance?->getCacheInstance()->getCacheLinkSize()
            . ' OC=' . $nebuleInstance?->getCacheInstance()->getCacheObjectSize()
            . ' EC=' . $nebuleInstance?->getCacheInstance()->getCacheEntitySize()
            . ' GC=' . $nebuleInstance?->getCacheInstance()->getCacheGroupSize()
            . ' CC=' . $nebuleInstance?->getCacheInstance()->getCacheConversationSize();
    } else {
        $caches = ' Lr=' . lib_getMetrology('lr') . ' Lv=' . lib_getMetrology('lv')
            . ' Or=' . lib_getMetrology('or') . ' Ov=' . lib_getMetrology('ov') . ' (PP)';
    }

    $memory = ' Mp=' . sprintf('%01.3f', memory_get_peak_usage() / 1024 / 1024) . '/' . ini_get('memory_limit') . 'B';

    log_add('end bootstrap' . $memory . $timers . $caches, 'info', 'end', '11111111');
}

function main(): void {
    log_add('track functions', 'debug', __FUNCTION__, '1111c0de');
    if (!lib_init()) {
        bootstrap_setBreak('21', __FUNCTION__);
    }

    bootstrap_getUserBreak();
    bootstrap_getInlineDisplay();
    bootstrap_getCheckFingerprint();
    bootstrap_getFlushSession();
    bootstrap_logUserSession();
    bootstrap_setPermitOpenFileCode();
    lib_setMetrologyTimer('tB');
    $bootstrapLibraryState = array();
    bootstrap_findLibraryPOO($bootstrapLibraryState);
    bootstrap_includeLibraryPOO();
    bootstrap_loadLibraryPOO($bootstrapLibraryState);
    bootstrap_saveLibraryPOO();
    lib_setMetrologyTimer('tL');
    bootstrap_displayRouter();
    lib_setMetrologyTimer('tA');
    bootstrap_logMetrology();
}

// OK, now play...
log_initDebugFile();
main();



/*
 *                     GNU GENERAL PUBLIC LICENSE
 *                        Version 3, 29 June 2007
 *
 *  Copyright (C) 2007 Free Software Foundation, Inc. <https://fsf.org/>
 *  Everyone is permitted to copy and distribute verbatim copies
 *  of this license document, but changing it is not allowed.
 *
 *                             Preamble
 *
 *   The GNU General Public License is a free, copyleft license for
 * software and other kinds of works.
 *
 *   The licenses for most software and other practical works are designed
 * to take away your freedom to share and change the works.  By contrast,
 * the GNU General Public License is intended to guarantee your freedom to
 * share and change all versions of a program--to make sure it remains free
 * software for all its users.  We, the Free Software Foundation, use the
 * GNU General Public License for most of our software; it applies also to
 * any other work released this way by its authors.  You can apply it to
 * your programs, too.
 *
 *   When we speak of free software, we are referring to freedom, not
 * price.  Our General Public Licenses are designed to make sure that you
 * have the freedom to distribute copies of free software (and charge for
 * them if you wish), that you receive source code or can get it if you
 * want it, that you can change the software or use pieces of it in new
 * free programs, and that you know you can do these things.
 *
 *   To protect your rights, we need to prevent others from denying you
 * these rights or asking you to surrender the rights.  Therefore, you have
 * certain responsibilities if you distribute copies of the software, or if
 * you modify it: responsibilities to respect the freedom of others.
 *
 *   For example, if you distribute copies of such a program, whether
 * gratis or for a fee, you must pass on to the recipients the same
 * freedoms that you received.  You must make sure that they, too, receive
 * or can get the source code.  And you must show them these terms so they
 * know their rights.
 *
 *   Developers that use the GNU GPL protect your rights with two steps:
 * (1) assert copyright on the software, and (2) offer you this License
 * giving you legal permission to copy, distribute and/or modify it.
 *
 *   For the developers' and authors' protection, the GPL clearly explains
 * that there is no warranty for this free software.  For both users' and
 * authors' sake, the GPL requires that modified versions be marked as
 * changed, so that their problems will not be attributed erroneously to
 * authors of previous versions.
 *
 *   Some devices are designed to deny users access to install or run
 * modified versions of the software inside them, although the manufacturer
 * can do so.  This is fundamentally incompatible with the aim of
 * protecting users' freedom to change the software.  The systematic
 * pattern of such abuse occurs in the area of products for individuals to
 * use, which is precisely where it is most unacceptable.  Therefore, we
 * have designed this version of the GPL to prohibit the practice for those
 * products.  If such problems arise substantially in other domains, we
 * stand ready to extend this provision to those domains in future versions
 * of the GPL, as needed to protect the freedom of users.
 *
 *   Finally, every program is threatened constantly by software patents.
 * States should not allow patents to restrict development and use of
 * software on general-purpose computers, but in those that do, we wish to
 * avoid the special danger that patents applied to a free program could
 * make it effectively proprietary.  To prevent this, the GPL assures that
 * patents cannot be used to render the program non-free.
 *
 *   The precise terms and conditions for copying, distribution and
 * modification follow.
 *
 *                        TERMS AND CONDITIONS
 *
 *   0. Definitions.
 *
 *   "This License" refers to version 3 of the GNU General Public License.
 *
 *   "Copyright" also means copyright-like laws that apply to other kinds of
 * works, such as semiconductor masks.
 *
 *   "The Program" refers to any copyrightable work licensed under this
 * License.  Each licensee is addressed as "you".  "Licensees" and
 * "recipients" may be individuals or organizations.
 *
 *   To "modify" a work means to copy from or adapt all or part of the work
 * in a fashion requiring copyright permission, other than the making of an
 * exact copy.  The resulting work is called a "modified version" of the
 * earlier work or a work "based on" the earlier work.
 *
 *   A "covered work" means either the unmodified Program or a work based
 * on the Program.
 *
 *   To "propagate" a work means to do anything with it that, without
 * permission, would make you directly or secondarily liable for
 * infringement under applicable copyright law, except executing it on a
 * computer or modifying a private copy.  Propagation includes copying,
 * distribution (with or without modification), making available to the
 * public, and in some countries other activities as well.
 *
 *   To "convey" a work means any kind of propagation that enables other
 * parties to make or receive copies.  Mere interaction with a user through
 * a computer network, with no transfer of a copy, is not conveying.
 *
 *   An interactive user interface displays "Appropriate Legal Notices"
 * to the extent that it includes a convenient and prominently visible
 * feature that (1) displays an appropriate copyright notice, and (2)
 * tells the user that there is no warranty for the work (except to the
 * extent that warranties are provided), that licensees may convey the
 * work under this License, and how to view a copy of this License.  If
 * the interface presents a list of user commands or options, such as a
 * menu, a prominent item in the list meets this criterion.
 *
 *   1. Source Code.
 *
 *   The "source code" for a work means the preferred form of the work
 * for making modifications to it.  "Object code" means any non-source
 * form of a work.
 *
 *   A "Standard Interface" means an interface that either is an official
 * standard defined by a recognized standards body, or, in the case of
 * interfaces specified for a particular programming language, one that
 * is widely used among developers working in that language.
 *
 *   The "System Libraries" of an executable work include anything, other
 * than the work as a whole, that (a) is included in the normal form of
 * packaging a Major Component, but which is not part of that Major
 * Component, and (b) serves only to enable use of the work with that
 * Major Component, or to implement a Standard Interface for which an
 * implementation is available to the public in source code form.  A
 * "Major Component", in this context, means a major essential component
 * (kernel, window system, and so on) of the specific operating system
 * (if any) on which the executable work runs, or a compiler used to
 * produce the work, or an object code interpreter used to run it.
 *
 *   The "Corresponding Source" for a work in object code form means all
 * the source code needed to generate, install, and (for an executable
 * work) run the object code and to modify the work, including scripts to
 * control those activities.  However, it does not include the work's
 * System Libraries, or general-purpose tools or generally available free
 * programs which are used unmodified in performing those activities but
 * which are not part of the work.  For example, Corresponding Source
 * includes interface definition files associated with source files for
 * the work, and the source code for shared libraries and dynamically
 * linked subprograms that the work is specifically designed to require,
 * such as by intimate data communication or control flow between those
 * subprograms and other parts of the work.
 *
 *   The Corresponding Source need not include anything that users
 * can regenerate automatically from other parts of the Corresponding
 * Source.
 *
 *   The Corresponding Source for a work in source code form is that
 * same work.
 *
 *   2. Basic Permissions.
 *
 *   All rights granted under this License are granted for the term of
 * copyright on the Program, and are irrevocable provided the stated
 * conditions are met.  This License explicitly affirms your unlimited
 * permission to run the unmodified Program.  The output from running a
 * covered work is covered by this License only if the output, given its
 * content, constitutes a covered work.  This License acknowledges your
 * rights of fair use or other equivalent, as provided by copyright law.
 *
 *   You may make, run and propagate covered works that you do not
 * convey, without conditions so long as your license otherwise remains
 * in force.  You may convey covered works to others for the sole purpose
 * of having them make modifications exclusively for you, or provide you
 * with facilities for running those works, provided that you comply with
 * the terms of this License in conveying all material for which you do
 * not control copyright.  Those thus making or running the covered works
 * for you must do so exclusively on your behalf, under your direction
 * and control, on terms that prohibit them from making any copies of
 * your copyrighted material outside their relationship with you.
 *
 *   Conveying under any other circumstances is permitted solely under
 * the conditions stated below.  Sublicensing is not allowed; section 10
 * makes it unnecessary.
 *
 *   3. Protecting Users' Legal Rights From Anti-Circumvention Law.
 *
 *   No covered work shall be deemed part of an effective technological
 * measure under any applicable law fulfilling obligations under article
 * 11 of the WIPO copyright treaty adopted on 20 December 1996, or
 * similar laws prohibiting or restricting circumvention of such
 * measures.
 *
 *   When you convey a covered work, you waive any legal power to forbid
 * circumvention of technological measures to the extent such circumvention
 * is effected by exercising rights under this License with respect to
 * the covered work, and you disclaim any intention to limit operation or
 * modification of the work as a means of enforcing, against the work's
 * users, your or third parties' legal rights to forbid circumvention of
 * technological measures.
 *
 *   4. Conveying Verbatim Copies.
 *
 *   You may convey verbatim copies of the Program's source code as you
 * receive it, in any medium, provided that you conspicuously and
 * appropriately publish on each copy an appropriate copyright notice;
 * keep intact all notices stating that this License and any
 * non-permissive terms added in accord with section 7 apply to the code;
 * keep intact all notices of the absence of any warranty; and give all
 * recipients a copy of this License along with the Program.
 *
 *   You may charge any price or no price for each copy that you convey,
 * and you may offer support or warranty protection for a fee.
 *
 *   5. Conveying Modified Source Versions.
 *
 *   You may convey a work based on the Program, or the modifications to
 * produce it from the Program, in the form of source code under the
 * terms of section 4, provided that you also meet all of these conditions:
 *
 *     a) The work must carry prominent notices stating that you modified
 *     it, and giving a relevant date.
 *
 *     b) The work must carry prominent notices stating that it is
 *     released under this License and any conditions added under section
 *     7.  This requirement modifies the requirement in section 4 to
 *     "keep intact all notices".
 *
 *     c) You must license the entire work, as a whole, under this
 *     License to anyone who comes into possession of a copy.  This
 *     License will therefore apply, along with any applicable section 7
 *     additional terms, to the whole of the work, and all its parts,
 *     regardless of how they are packaged.  This License gives no
 *     permission to license the work in any other way, but it does not
 *     invalidate such permission if you have separately received it.
 *
 *     d) If the work has interactive user interfaces, each must display
 *     Appropriate Legal Notices; however, if the Program has interactive
 *     interfaces that do not display Appropriate Legal Notices, your
 *     work need not make them do so.
 *
 *   A compilation of a covered work with other separate and independent
 * works, which are not by their nature extensions of the covered work,
 * and which are not combined with it such as to form a larger program,
 * in or on a volume of a storage or distribution medium, is called an
 * "aggregate" if the compilation and its resulting copyright are not
 * used to limit the access or legal rights of the compilation's users
 * beyond what the individual works permit.  Inclusion of a covered work
 * in an aggregate does not cause this License to apply to the other
 * parts of the aggregate.
 *
 *   6. Conveying Non-Source Forms.
 *
 *   You may convey a covered work in object code form under the terms
 * of sections 4 and 5, provided that you also convey the
 * machine-readable Corresponding Source under the terms of this License,
 * in one of these ways:
 *
 *     a) Convey the object code in, or embodied in, a physical product
 *     (including a physical distribution medium), accompanied by the
 *     Corresponding Source fixed on a durable physical medium
 *     customarily used for software interchange.
 *
 *     b) Convey the object code in, or embodied in, a physical product
 *     (including a physical distribution medium), accompanied by a
 *     written offer, valid for at least three years and valid for as
 *     long as you offer spare parts or customer support for that product
 *     model, to give anyone who possesses the object code either (1) a
 *     copy of the Corresponding Source for all the software in the
 *     product that is covered by this License, on a durable physical
 *     medium customarily used for software interchange, for a price no
 *     more than your reasonable cost of physically performing this
 *     conveying of source, or (2) access to copy the
 *     Corresponding Source from a network server at no charge.
 *
 *     c) Convey individual copies of the object code with a copy of the
 *     written offer to provide the Corresponding Source.  This
 *     alternative is allowed only occasionally and noncommercially, and
 *     only if you received the object code with such an offer, in accord
 *     with subsection 6b.
 *
 *     d) Convey the object code by offering access from a designated
 *     place (gratis or for a charge), and offer equivalent access to the
 *     Corresponding Source in the same way through the same place at no
 *     further charge.  You need not require recipients to copy the
 *     Corresponding Source along with the object code.  If the place to
 *     copy the object code is a network server, the Corresponding Source
 *     may be on a different server (operated by you or a third party)
 *     that supports equivalent copying facilities, provided you maintain
 *     clear directions next to the object code saying where to find the
 *     Corresponding Source.  Regardless of what server hosts the
 *     Corresponding Source, you remain obligated to ensure that it is
 *     available for as long as needed to satisfy these requirements.
 *
 *     e) Convey the object code using peer-to-peer transmission, provided
 *     you inform other peers where the object code and Corresponding
 *     Source of the work are being offered to the general public at no
 *     charge under subsection 6d.
 *
 *   A separable portion of the object code, whose source code is excluded
 * from the Corresponding Source as a System Library, need not be
 * included in conveying the object code work.
 *
 *   A "User Product" is either (1) a "consumer product", which means any
 * tangible personal property which is normally used for personal, family,
 * or household purposes, or (2) anything designed or sold for incorporation
 * into a dwelling.  In determining whether a product is a consumer product,
 * doubtful cases shall be resolved in favor of coverage.  For a particular
 * product received by a particular user, "normally used" refers to a
 * typical or common use of that class of product, regardless of the status
 * of the particular user or of the way in which the particular user
 * actually uses, or expects or is expected to use, the product.  A product
 * is a consumer product regardless of whether the product has substantial
 * commercial, industrial or non-consumer uses, unless such uses represent
 * the only significant mode of use of the product.
 *
 *   "Installation Information" for a User Product means any methods,
 * procedures, authorization keys, or other information required to install
 * and execute modified versions of a covered work in that User Product from
 * a modified version of its Corresponding Source.  The information must
 * suffice to ensure that the continued functioning of the modified object
 * code is in no case prevented or interfered with solely because
 * modification has been made.
 *
 *   If you convey an object code work under this section in, or with, or
 * specifically for use in, a User Product, and the conveying occurs as
 * part of a transaction in which the right of possession and use of the
 * User Product is transferred to the recipient in perpetuity or for a
 * fixed term (regardless of how the transaction is characterized), the
 * Corresponding Source conveyed under this section must be accompanied
 * by the Installation Information.  But this requirement does not apply
 * if neither you nor any third party retains the ability to install
 * modified object code on the User Product (for example, the work has
 * been installed in ROM).
 *
 *   The requirement to provide Installation Information does not include a
 * requirement to continue to provide support service, warranty, or updates
 * for a work that has been modified or installed by the recipient, or for
 * the User Product in which it has been modified or installed.  Access to a
 * network may be denied when the modification itself materially and
 * adversely affects the operation of the network or violates the rules and
 * protocols for communication across the network.
 *
 *   Corresponding Source conveyed, and Installation Information provided,
 * in accord with this section must be in a format that is publicly
 * documented (and with an implementation available to the public in
 * source code form), and must require no special password or key for
 * unpacking, reading or copying.
 *
 *   7. Additional Terms.
 *
 *   "Additional permissions" are terms that supplement the terms of this
 * License by making exceptions from one or more of its conditions.
 * Additional permissions that are applicable to the entire Program shall
 * be treated as though they were included in this License, to the extent
 * that they are valid under applicable law.  If additional permissions
 * apply only to part of the Program, that part may be used separately
 * under those permissions, but the entire Program remains governed by
 * this License without regard to the additional permissions.
 *
 *   When you convey a copy of a covered work, you may at your option
 * remove any additional permissions from that copy, or from any part of
 * it.  (Additional permissions may be written to require their own
 * removal in certain cases when you modify the work.)  You may place
 * additional permissions on material, added by you to a covered work,
 * for which you have or can give appropriate copyright permission.
 *
 *   Notwithstanding any other provision of this License, for material you
 * add to a covered work, you may (if authorized by the copyright holders of
 * that material) supplement the terms of this License with terms:
 *
 *     a) Disclaiming warranty or limiting liability differently from the
 *     terms of sections 15 and 16 of this License; or
 *
 *     b) Requiring preservation of specified reasonable legal notices or
 *     author attributions in that material or in the Appropriate Legal
 *     Notices displayed by works containing it; or
 *
 *     c) Prohibiting misrepresentation of the origin of that material, or
 *     requiring that modified versions of such material be marked in
 *     reasonable ways as different from the original version; or
 *
 *     d) Limiting the use for publicity purposes of names of licensors or
 *     authors of the material; or
 *
 *     e) Declining to grant rights under trademark law for use of some
 *     trade names, trademarks, or service marks; or
 *
 *     f) Requiring indemnification of licensors and authors of that
 *     material by anyone who conveys the material (or modified versions of
 *     it) with contractual assumptions of liability to the recipient, for
 *     any liability that these contractual assumptions directly impose on
 *     those licensors and authors.
 *
 *   All other non-permissive additional terms are considered "further
 * restrictions" within the meaning of section 10.  If the Program as you
 * received it, or any part of it, contains a notice stating that it is
 * governed by this License along with a term that is a further
 * restriction, you may remove that term.  If a license document contains
 * a further restriction but permits relicensing or conveying under this
 * License, you may add to a covered work material governed by the terms
 * of that license document, provided that the further restriction does
 * not survive such relicensing or conveying.
 *
 *   If you add terms to a covered work in accord with this section, you
 * must place, in the relevant source files, a statement of the
 * additional terms that apply to those files, or a notice indicating
 * where to find the applicable terms.
 *
 *   Additional terms, permissive or non-permissive, may be stated in the
 * form of a separately written license, or stated as exceptions;
 * the above requirements apply either way.
 *
 *   8. Termination.
 *
 *   You may not propagate or modify a covered work except as expressly
 * provided under this License.  Any attempt otherwise to propagate or
 * modify it is void, and will automatically terminate your rights under
 * this License (including any patent licenses granted under the third
 * paragraph of section 11).
 *
 *   However, if you cease all violation of this License, then your
 * license from a particular copyright holder is reinstated (a)
 * provisionally, unless and until the copyright holder explicitly and
 * finally terminates your license, and (b) permanently, if the copyright
 * holder fails to notify you of the violation by some reasonable means
 * prior to 60 days after the cessation.
 *
 *   Moreover, your license from a particular copyright holder is
 * reinstated permanently if the copyright holder notifies you of the
 * violation by some reasonable means, this is the first time you have
 * received notice of violation of this License (for any work) from that
 * copyright holder, and you cure the violation prior to 30 days after
 * your receipt of the notice.
 *
 *   Termination of your rights under this section does not terminate the
 * licenses of parties who have received copies or rights from you under
 * this License.  If your rights have been terminated and not permanently
 * reinstated, you do not qualify to receive new licenses for the same
 * material under section 10.
 *
 *   9. Acceptance Not Required for Having Copies.
 *
 *   You are not required to accept this License in order to receive or
 * run a copy of the Program.  Ancillary propagation of a covered work
 * occurring solely as a consequence of using peer-to-peer transmission
 * to receive a copy likewise does not require acceptance.  However,
 * nothing other than this License grants you permission to propagate or
 * modify any covered work.  These actions infringe copyright if you do
 * not accept this License.  Therefore, by modifying or propagating a
 * covered work, you indicate your acceptance of this License to do so.
 *
 *   10. Automatic Licensing of Downstream Recipients.
 *
 *   Each time you convey a covered work, the recipient automatically
 * receives a license from the original licensors, to run, modify and
 * propagate that work, subject to this License.  You are not responsible
 * for enforcing compliance by third parties with this License.
 *
 *   An "entity transaction" is a transaction transferring control of an
 * organization, or substantially all assets of one, or subdividing an
 * organization, or merging organizations.  If propagation of a covered
 * work results from an entity transaction, each party to that
 * transaction who receives a copy of the work also receives whatever
 * licenses to the work the party's predecessor in interest had or could
 * give under the previous paragraph, plus a right to possession of the
 * Corresponding Source of the work from the predecessor in interest, if
 * the predecessor has it or can get it with reasonable efforts.
 *
 *   You may not impose any further restrictions on the exercise of the
 * rights granted or affirmed under this License.  For example, you may
 * not impose a license fee, royalty, or other charge for exercise of
 * rights granted under this License, and you may not initiate litigation
 * (including a cross-claim or counterclaim in a lawsuit) alleging that
 * any patent claim is infringed by making, using, selling, offering for
 * sale, or importing the Program or any portion of it.
 *
 *   11. Patents.
 *
 *   A "contributor" is a copyright holder who authorizes use under this
 * License of the Program or a work on which the Program is based.  The
 * work thus licensed is called the contributor's "contributor version".
 *
 *   A contributor's "essential patent claims" are all patent claims
 * owned or controlled by the contributor, whether already acquired or
 * hereafter acquired, that would be infringed by some manner, permitted
 * by this License, of making, using, or selling its contributor version,
 * but do not include claims that would be infringed only as a
 * consequence of further modification of the contributor version.  For
 * purposes of this definition, "control" includes the right to grant
 * patent sublicenses in a manner consistent with the requirements of
 * this License.
 *
 *   Each contributor grants you a non-exclusive, worldwide, royalty-free
 * patent license under the contributor's essential patent claims, to
 * make, use, sell, offer for sale, import and otherwise run, modify and
 * propagate the contents of its contributor version.
 *
 *   In the following three paragraphs, a "patent license" is any express
 * agreement or commitment, however denominated, not to enforce a patent
 * (such as an express permission to practice a patent or covenant not to
 * sue for patent infringement).  To "grant" such a patent license to a
 * party means to make such an agreement or commitment not to enforce a
 * patent against the party.
 *
 *   If you convey a covered work, knowingly relying on a patent license,
 * and the Corresponding Source of the work is not available for anyone
 * to copy, free of charge and under the terms of this License, through a
 * publicly available network server or other readily accessible means,
 * then you must either (1) cause the Corresponding Source to be so
 * available, or (2) arrange to deprive yourself of the benefit of the
 * patent license for this particular work, or (3) arrange, in a manner
 * consistent with the requirements of this License, to extend the patent
 * license to downstream recipients.  "Knowingly relying" means you have
 * actual knowledge that, but for the patent license, your conveying the
 * covered work in a country, or your recipient's use of the covered work
 * in a country, would infringe one or more identifiable patents in that
 * country that you have reason to believe are valid.
 *
 *   If, pursuant to or in connection with a single transaction or
 * arrangement, you convey, or propagate by procuring conveyance of, a
 * covered work, and grant a patent license to some of the parties
 * receiving the covered work authorizing them to use, propagate, modify
 * or convey a specific copy of the covered work, then the patent license
 * you grant is automatically extended to all recipients of the covered
 * work and works based on it.
 *
 *   A patent license is "discriminatory" if it does not include within
 * the scope of its coverage, prohibits the exercise of, or is
 * conditioned on the non-exercise of one or more of the rights that are
 * specifically granted under this License.  You may not convey a covered
 * work if you are a party to an arrangement with a third party that is
 * in the business of distributing software, under which you make payment
 * to the third party based on the extent of your activity of conveying
 * the work, and under which the third party grants, to any of the
 * parties who would receive the covered work from you, a discriminatory
 * patent license (a) in connection with copies of the covered work
 * conveyed by you (or copies made from those copies), or (b) primarily
 * for and in connection with specific products or compilations that
 * contain the covered work, unless you entered into that arrangement,
 * or that patent license was granted, prior to 28 March 2007.
 *
 *   Nothing in this License shall be construed as excluding or limiting
 * any implied license or other defenses to infringement that may
 * otherwise be available to you under applicable patent law.
 *
 *   12. No Surrender of Others' Freedom.
 *
 *   If conditions are imposed on you (whether by court order, agreement or
 * otherwise) that contradict the conditions of this License, they do not
 * excuse you from the conditions of this License.  If you cannot convey a
 * covered work so as to satisfy simultaneously your obligations under this
 * License and any other pertinent obligations, then as a consequence you may
 * not convey it at all.  For example, if you agree to terms that obligate you
 * to collect a royalty for further conveying from those to whom you convey
 * the Program, the only way you could satisfy both those terms and this
 * License would be to refrain entirely from conveying the Program.
 *
 *   13. Use with the GNU Affero General Public License.
 *
 *   Notwithstanding any other provision of this License, you have
 * permission to link or combine any covered work with a work licensed
 * under version 3 of the GNU Affero General Public License into a single
 * combined work, and to convey the resulting work.  The terms of this
 * License will continue to apply to the part which is the covered work,
 * but the special requirements of the GNU Affero General Public License,
 * section 13, concerning interaction through a network will apply to the
 * combination as such.
 *
 *   14. Revised Versions of this License.
 *
 *   The Free Software Foundation may publish revised and/or new versions of
 * the GNU General Public License from time to time.  Such new versions will
 * be similar in spirit to the present version, but may differ in detail to
 * address new problems or concerns.
 *
 *   Each version is given a distinguishing version number.  If the
 * Program specifies that a certain numbered version of the GNU General
 * Public License "or any later version" applies to it, you have the
 * option of following the terms and conditions either of that numbered
 * version or of any later version published by the Free Software
 * Foundation.  If the Program does not specify a version number of the
 * GNU General Public License, you may choose any version ever published
 * by the Free Software Foundation.
 *
 *   If the Program specifies that a proxy can decide which future
 * versions of the GNU General Public License can be used, that proxy's
 * public statement of acceptance of a version permanently authorizes you
 * to choose that version for the Program.
 *
 *   Later license versions may give you additional or different
 * permissions.  However, no additional obligations are imposed on any
 * author or copyright holder as a result of your choosing to follow a
 * later version.
 *
 *   15. Disclaimer of Warranty.
 *
 *   THERE IS NO WARRANTY FOR THE PROGRAM, TO THE EXTENT PERMITTED BY
 * APPLICABLE LAW.  EXCEPT WHEN OTHERWISE STATED IN WRITING THE COPYRIGHT
 * HOLDERS AND/OR OTHER PARTIES PROVIDE THE PROGRAM "AS IS" WITHOUT WARRANTY
 * OF ANY KIND, EITHER EXPRESSED OR IMPLIED, INCLUDING, BUT NOT LIMITED TO,
 * THE IMPLIED WARRANTIES OF MERCHANTABILITY AND FITNESS FOR A PARTICULAR
 * PURPOSE.  THE ENTIRE RISK AS TO THE QUALITY AND PERFORMANCE OF THE PROGRAM
 * IS WITH YOU.  SHOULD THE PROGRAM PROVE DEFECTIVE, YOU ASSUME THE COST OF
 * ALL NECESSARY SERVICING, REPAIR OR CORRECTION.
 *
 *   16. Limitation of Liability.
 *
 *   IN NO EVENT UNLESS REQUIRED BY APPLICABLE LAW OR AGREED TO IN WRITING
 * WILL ANY COPYRIGHT HOLDER, OR ANY OTHER PARTY WHO MODIFIES AND/OR CONVEYS
 * THE PROGRAM AS PERMITTED ABOVE, BE LIABLE TO YOU FOR DAMAGES, INCLUDING ANY
 * GENERAL, SPECIAL, INCIDENTAL OR CONSEQUENTIAL DAMAGES ARISING OUT OF THE
 * USE OR INABILITY TO USE THE PROGRAM (INCLUDING BUT NOT LIMITED TO LOSS OF
 * DATA OR DATA BEING RENDERED INACCURATE OR LOSSES SUSTAINED BY YOU OR THIRD
 * PARTIES OR A FAILURE OF THE PROGRAM TO OPERATE WITH ANY OTHER PROGRAMS),
 * EVEN IF SUCH HOLDER OR OTHER PARTY HAS BEEN ADVISED OF THE POSSIBILITY OF
 * SUCH DAMAGES.
 *
 *   17. Interpretation of Sections 15 and 16.
 *
 *   If the disclaimer of warranty and limitation of liability provided
 * above cannot be given local legal effect according to their terms,
 * reviewing courts shall apply local law that most closely approximates
 * an absolute waiver of all civil liability in connection with the
 * Program, unless a warranty or assumption of liability accompanies a
 * copy of the Program in return for a fee.
 *
 *                      END OF TERMS AND CONDITIONS
 *
 *             How to Apply These Terms to Your New Programs
 *
 *   If you develop a new program, and you want it to be of the greatest
 * possible use to the public, the best way to achieve this is to make it
 * free software which everyone can redistribute and change under these terms.
 *
 *   To do so, attach the following notices to the program.  It is safest
 * to attach them to the start of each source file to most effectively
 * state the exclusion of warranty; and each file should have at least
 * the "copyright" line and a pointer to where the full notice is found.
 *
 *     <one line to give the program's name and a brief idea of what it does.>
 *     Copyright (C) <year>  <name of author>
 *
 *     This program is free software: you can redistribute it and/or modify
 *     it under the terms of the GNU General Public License as published by
 *     the Free Software Foundation, either version 3 of the License, or
 *     (at your option) any later version.
 *
 *     This program is distributed in the hope that it will be useful,
 *     but WITHOUT ANY WARRANTY; without even the implied warranty of
 *     MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *     GNU General Public License for more details.
 *
 *     You should have received a copy of the GNU General Public License
 *     along with this program.  If not, see <https://www.gnu.org/licenses/>.
 *
 * Also add information on how to contact you by electronic and paper mail.
 *
 *   If the program does terminal interaction, make it output a short
 * notice like this when it starts in an interactive mode:
 *
 *     <program>  Copyright (C) <year>  <name of author>
 *     This program comes with ABSOLUTELY NO WARRANTY; for details type `show w'.
 *     This is free software, and you are welcome to redistribute it
 *     under certain conditions; type `show c' for details.
 *
 * The hypothetical commands `show w' and `show c' should show the appropriate
 * parts of the General Public License.  Of course, your program's commands
 * might be different; for a GUI interface, you would use an "about box".
 *
 *   You should also get your employer (if you work as a programmer) or school,
 * if any, to sign a "copyright disclaimer" for the program, if necessary.
 * For more information on this, and how to apply and follow the GNU GPL, see
 * <https://www.gnu.org/licenses/>.
 *
 *   The GNU General Public License does not permit incorporating your program
 * into proprietary programs.  If your program is a subroutine library, you
 * may consider it more useful to permit linking proprietary applications with
 * the library.  If this is what you want to do, use the GNU Lesser General
 * Public License instead of this License.  But first, please read
 * <https://www.gnu.org/licenses/why-not-lgpl.html>.
 */
?>
