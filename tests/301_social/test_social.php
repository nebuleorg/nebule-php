<?php
declare(strict_types=1);

/*
 * Tests des filtres sociaux - lib_nebule/301_social.php et classes Social*
 * (302 à 312).
 *
 * Principe table-driven : un petit jeu de liens aux signataires maîtrisés
 * (entité fantôme, autorité locale, entité quelconque, lien "self" dont le
 * premier NID du registre est le signataire), puis une table qui donne pour
 * chaque classe sociale le score attendu de chaque lien et les liens conservés
 * par arraySocialFilter().
 *
 * Repères de l'instance de test (fichier /c) :
 *   - l'entité par défaut (donc fantôme) est le puppetmaster f23c143... ;
 *   - c'est aussi une autorité locale, avec 8cb774... et ccf4cf... ;
 *   - la classe sociale par défaut est 'authority'.
 *
 * Comportements notés (voir discussion points de conception) :
 *   - SocialReputation::linkSocialScore() rend toujours 0 (TODO interne) ;
 *   - SocialUnreputation::linkSocialScore() rend toujours 1 dès que la liste
 *     est non vide (TODO interne) ;
 *   - un filtre OnList/OffList avec liste vide supprime tous les liens ;
 *   - setList() accepte aussi des instances Entity (corrigé : résolution du
 *     namespace et clef de tableau) ;
 *   - setList() remplace la liste précédente et échoue sur liste vide ou sans
 *     entrée valide, en laissant la liste précédente intacte (corrigé) ;
 *   - SocialReputation et SocialUnreputation sont des squelettes non
 *     développés : leurs scores sont des constantes (TODO internes).
 *
 * Exécution : php tests/301_social/test_social.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\nebule;
use Nebule\Library\BlocLink;
use Nebule\Library\LinkRegister;
use Nebule\Library\Social;
use Nebule\Library\SocialMySelf;
use Nebule\Library\SocialNotMyself;
use Nebule\Library\SocialSelf;
use Nebule\Library\SocialNotself;
use Nebule\Library\SocialAuthority;
use Nebule\Library\SocialAll;
use Nebule\Library\SocialNone;
use Nebule\Library\SocialOnList;
use Nebule\Library\SocialOffList;
use Nebule\Library\SocialReputation;
use Nebule\Library\SocialUnreputation;

$nebuleInstance = nt_new_nebule();

/**
 * Fabrique un bloc de liens brut : BH de version 2, un seul registre 'f',
 * un seul signataire (BS factice, la signature n'est pas vérifiée au parse).
 */
function nt_social_raw(string $chr, string $signer, string $nid1, string $nid2, string $nid3): string
{
    return 'nebule:link/2:0'
        . '_0>' . $chr . '/f>' . $nid1 . '>' . $nid2 . '>' . $nid3
        . '_' . $signer . '>00ff';
}

/**
 * Parse un bloc brut et rend l'unique lien produit.
 */
function nt_social_link(nebule $nebuleInstance, string $raw): LinkRegister
{
    $blocLink = new BlocLink($nebuleInstance, $raw);
    $links = $blocLink->getLinks();
    if (count($links) !== 1) {
        nt_abort("le bloc brut n'a pas produit un seul lien : $raw");
    }
    return $links[0];
}

/**
 * Fabrique une instance d'une classe sociale prête à l'emploi.
 */
function nt_social_instance(nebule $nebuleInstance, string $class): Social
{
    $instance = new $class($nebuleInstance);
    $instance->setEnvironmentLibrary($nebuleInstance);
    $instance->initialisation();
    return $instance;
}

// Acteurs : entité fantôme (= puppetmaster de l'instance de test),
// une autorité locale distincte, une entité quelconque.
// Les autorités de code ne sont plus des autorités locales (point 38) :
// une autorité locale distincte est promue par le test.
$ghost = $nebuleInstance->getEntitiesInstance()->getGhostEntityEID();
$localAuthorityEntity = new \Nebule\Library\Entity($nebuleInstance, 'new');
$localAuthorityEntity->createNewEntity('ed25519.256');
$localAuthorityEntity->setCreateWrite();
$localAuthorityEntity->setNewPrivateKeyPassword('motdepasse-social');
$nebuleInstance->getAuthoritiesInstance()->setDefaultEntityAsAuthorities($localAuthorityEntity);
$authorities = $nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID();
$authority = $localAuthorityEntity->getID();
if (!in_array($authority, $authorities, true)) {
    nt_abort('aucune autorité locale distincte de l\'entité fantôme.');
}
$other = str_repeat('dd', 32) . '.sha2.256';
$n1 = str_repeat('11', 32) . '.sha2.256';
$n2 = str_repeat('22', 32) . '.sha2.256';
$n3 = str_repeat('33', 32) . '.sha2.256';

nt_check('T0 - l\'entité fantôme est une des autorités locales (repère)',
    in_array($ghost, $authorities, true));
nt_check('T0 - l\'autorité de test est distincte de la fantôme',
    $authority != $ghost && $authority != $other);

// Jeu de liens : dates au format chr (15 chiffres, '0' initial) toutes distinctes.
$links = array(
    'ghost' => nt_social_link($nebuleInstance, nt_social_raw('020261001000000', $ghost, $n1, $n2, $n3)),
    'authority' => nt_social_link($nebuleInstance, nt_social_raw('020261001000001', $authority, $n1, $n2, $n3)),
    'other' => nt_social_link($nebuleInstance, nt_social_raw('020261001000002', $other, $n1, $n2, $n3)),
    // Lien "self" : le premier NID du registre est aussi le signataire.
    'self' => nt_social_link($nebuleInstance, nt_social_raw('020261001000003', $other, $other, $n2, $n3)),
);

$rawByName = array();
foreach ($links as $name => $link) {
    $rawByName[$name] = $link->getRaw();
    nt_check_same("T0 - le lien '$name' a bien un signataire unique", 1, count($link->getSignersEID()));
}

// ---------------------------------------------------------------------------
// T1 - Table des scores et des filtres par classe sociale
// ---------------------------------------------------------------------------

$table = array(
    'myself (SocialMySelf)' => array(
        'class' => SocialMySelf::class,
        'scores' => array('ghost' => 1.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array('ghost'),
    ),
    'notmyself (SocialNotMyself)' => array(
        'class' => SocialNotMyself::class,
        'scores' => array('ghost' => 0.0, 'authority' => 1.0, 'other' => 1.0, 'self' => 1.0),
        'keeps' => array('authority', 'other', 'self'),
    ),
    'self (SocialSelf)' => array(
        'class' => SocialSelf::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 1.0),
        'keeps' => array('self'),
    ),
    'notself (SocialNotself)' => array(
        'class' => SocialNotself::class,
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 1.0, 'self' => 0.0),
        'keeps' => array('ghost', 'authority', 'other'),
    ),
    'authority (SocialAuthority)' => array(
        'class' => SocialAuthority::class,
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array('ghost', 'authority'),
    ),
    'all (SocialAll)' => array(
        'class' => SocialAll::class,
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 1.0, 'self' => 1.0),
        'keeps' => array('ghost', 'authority', 'other', 'self'),
    ),
    'none (SocialNone)' => array(
        'class' => SocialNone::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array(),
    ),
    'onlist (SocialOnList), liste fantôme+autorité' => array(
        'class' => SocialOnList::class,
        'list' => array($ghost, $authority),
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array('ghost', 'authority'),
    ),
    'onlist sans liste' => array(
        'class' => SocialOnList::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array(),
    ),
    'offlist (SocialOffList), liste autre entité' => array(
        'class' => SocialOffList::class,
        'list' => array($other),
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array('ghost', 'authority'),
    ),
    'offlist sans liste' => array(
        'class' => SocialOffList::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array(),
    ),
    'reputation (SocialReputation), TODO interne : score toujours 0' => array(
        'class' => SocialReputation::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        // Le filtre retire les scores >= 1 : tout est conservé.
        'keeps' => array('ghost', 'authority', 'other', 'self'),
    ),
    'unreputation (SocialUnreputation), TODO interne : score toujours 1' => array(
        'class' => SocialUnreputation::class,
        'list' => array($other),
        'scores' => array('ghost' => 1.0, 'authority' => 1.0, 'other' => 1.0, 'self' => 1.0),
        'keeps' => array('ghost', 'authority', 'other', 'self'),
    ),
    'unreputation sans liste' => array(
        'class' => SocialUnreputation::class,
        'scores' => array('ghost' => 0.0, 'authority' => 0.0, 'other' => 0.0, 'self' => 0.0),
        'keeps' => array(),
    ),
);

foreach ($table as $label => $row) {
    $instance = nt_social_instance($nebuleInstance, $row['class']);

    if (isset($row['list'])) {
        nt_check("$label - setList accepte la liste", $instance->setList($row['list']));
    }

    foreach ($links as $name => $link) {
        nt_check_same("$label - score du lien '$name'", $row['scores'][$name], $instance->linkSocialScore($link));
    }

    $work = $links;
    $instance->arraySocialFilter($work);
    $keptRaw = array();
    foreach ($work as $keptLink) {
        $keptRaw[] = $keptLink->getRaw();
    }
    $expectedRaw = array();
    foreach ($row['keeps'] as $keptName) {
        $expectedRaw[] = $rawByName[$keptName];
    }
    sort($keptRaw);
    sort($expectedRaw);
    nt_check_same("$label - liens conservés par le filtre", $expectedRaw, $keptRaw);

    if (isset($row['list'])) {
        nt_check("$label - unsetList vide la liste", $instance->unsetList());
    }
}

// ---------------------------------------------------------------------------
// T2 - setList avec des instances Entity (clef corrigée)
// ---------------------------------------------------------------------------

$entityInstance = $nebuleInstance->getCacheInstance()->newEntity($ghost);
$onlist = nt_social_instance($nebuleInstance, SocialOnList::class);
nt_check('T2 - setList accepte une instance Entity sans fatale',
    $onlist->setList(array($entityInstance)));
nt_check_same('T2 - le lien signé par l\'entité de la liste a un score de 1',
    1.0, $onlist->linkSocialScore($links['ghost']));
nt_check_same('T2 - le lien d\'une entité hors liste a un score de 0',
    0.0, $onlist->linkSocialScore($links['other']));
$onlist->unsetList();

nt_check('T2 - setList refuse une liste vide',
    !nt_social_instance($nebuleInstance, SocialOnList::class)->setList(array()));
nt_check('T2 - setList échoue si aucune entrée n\'est un NID ni une Entity',
    !nt_social_instance($nebuleInstance, SocialOnList::class)->setList(array(42, null, 'zz')));

// setList remplace la liste précédente, il ne fait pas un ajout.
$onlistReplace = nt_social_instance($nebuleInstance, SocialOnList::class);
nt_check('T2 - première liste : l\'entité fantôme', $onlistReplace->setList(array($ghost)));
nt_check_same('T2 - avant remplacement, le lien fantôme a un score de 1',
    1.0, $onlistReplace->linkSocialScore($links['ghost']));
nt_check('T2 - deuxième liste : l\'autre entité remplace la précédente',
    $onlistReplace->setList(array($other)));
nt_check_same('T2 - après remplacement, le lien fantôme a un score de 0',
    0.0, $onlistReplace->linkSocialScore($links['ghost']));
nt_check_same('T2 - après remplacement, le lien de l\'autre entité a un score de 1',
    1.0, $onlistReplace->linkSocialScore($links['other']));

// Un setList qui échoue laisse la liste précédente intacte.
nt_check('T2 - setList avec une liste vide échoue',
    !$onlistReplace->setList(array()));
nt_check('T2 - la liste précédente est conservée après un échec',
    $onlistReplace->setList(array(42, 'zz')) === false
    && $onlistReplace->linkSocialScore($links['other']) === 1.0);
$onlistReplace->unsetList();

// ---------------------------------------------------------------------------
// T3 - Routeur Social (lib_nebule/301_social.php)
// ---------------------------------------------------------------------------

/** @var Social $router */
$router = $nebuleInstance->getSocialInstance();

$names = $router->getSocialNames();
nt_check_same('T3 - le routeur recense les 12 classes sociales', 12, count($names));
nt_check('T3 - les types myself, authority et code sont enregistrés',
    in_array('myself', $names, true) && in_array('authority', $names, true) && in_array('code', $names, true));

$work = $links;
$router->arraySocialFilter($work, 'myself');
nt_check_same('T3 - filtre routeur sur myself ne garde que la fantôme',
    array($rawByName['ghost']), array_map(function (LinkRegister $l): string {
        return $l->getRaw();
    }, array_values($work)));

$work = $links;
$router->arraySocialFilter($work);
nt_check_same('T3 - filtre routeur par défaut (authority) garde fantôme et autorité',
    2, count($work));

nt_check_same('T3 - score routeur avec classe explicite all',
    1.0, $router->linkSocialScore($links['other'], 'all'));
nt_check_same('T3 - score routeur avec classe explicite none',
    0.0, $router->linkSocialScore($links['other'], 'none'));
nt_check_same('T3 - score routeur par défaut (authority) sur un lien quelconque',
    0.0, $router->linkSocialScore($links['other']));

nt_check('T3 - setList via le routeur avec classe onlist',
    $router->setList(array($other), 'onlist'));
nt_check('T3 - setList via le routeur refuse une classe vide',
    !$router->setList(array($other), ''));
nt_check('T3 - setList via le routeur refuse une classe inconnue',
    !$router->setList(array($other), 'inconnu'));
nt_check('T3 - unsetList via le routeur avec classe onlist',
    $router->unsetList('onlist'));
nt_check('T3 - unsetList via le routeur refuse une classe vide',
    !$router->unsetList(''));

nt_finish();
