<?php
declare(strict_types=1);

/*
 * Tests de la dissimulation de liens - lib_nebule/401_node.php
 * (Node::addLink, _setObfuscatedLink, _writeObfuscatedRegister,
 * _padObfuscatedRegister, _extractConcealedLinks, _dedupeConcealedLinks)
 * et lib_nebule/502_link_register.php (decrypt, getObfuscated, getExtracted).
 *
 * La marque de dissimulation, variante C « marque auto-porteuse » (cf LSD) :
 *   c > node marqué > REGISTRE_CHIFFRE > CLE_ENVELOPPEE > DESTINATAIRE > SUITE
 * La marque est indexée sur le nid1 du registre dissimulé ; le registre
 * dissimulé est chiffré (clé jetable, IV dérivé, bourré avant chiffrement) ;
 * seul le destinataire déverrouillé l'extrait à la lecture.
 *
 * Couverture :
 *   T1  - lien clair par défaut : aucun registre c, aucun indicateur ;
 *   T2  - addLink($rl, true) écrit une marque : rien en clair sur disque,
 *        indexation sur nid1 uniquement ;
 *   T3  - le destinataire (fantôme) voit le registre extrait ;
 *   T4  - un tiers voit la marque opaque, jamais le registre ;
 *   T5  - entité verrouillée : marque invisible, visible après déverrouillage ;
 *   T6  - option permitObfuscatedLink à faux : écriture refusée, lecture
 *        abandonnée ;
 *   T7  - lien x dissimulé supprime le lien dissimulé miroir ;
 *   T8  - rotation : deux marques d'un même registre dédoublonnées ;
 *   T9  - doublon clair et dissimulé : le plus récent l'emporte ;
 *   T10 - option permitObfuscatedLinkOnAllNids : marque posée sur tous les
 *        NID du registre dissimulé ;
 *   T11 - entité de recouvrement destinataire d'une marque.
 *
 * Exécution : php tests/401_node/test_obfuscated_links.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\Node;
use Nebule\Library\nebule;

// Les options de recouvrement ne sont pas modifiables à chaud : elles sont
// posées dans le fichier de configuration local de l'instance jetable, avant
// la création de l'instance nebule qui les lit à l'initialisation.
file_put_contents('c', "\npermitRecoveryEntities = true\npermitServerEntityAsRecovery = true\n", FILE_APPEND);

/**
 * Crée une entité déverrouillée, avec une clé RSA capable de chiffrer.
 */
function tol_new_unlocked_entity(nebule $nebuleInstance, string $name): Entity
{
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('rsa.2048');
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-' . $name);
    if ($entity->getID() === '0' || !$entity->getIsUnlocked()) {
        nt_abort("entité $name non créée ou verrouillée");
    }
    return $entity;
}

/**
 * Fabrique un NID de test unique : 64 hex + extension.
 */
function tol_nid(string $seed): string
{
    return hash('sha256', $seed) . '.sha2.256';
}

/**
 * Instance fraîche du nœud, pour ignorer les caches mémoire.
 */
function tol_fresh_node(nebule $nebuleInstance, string $nid): Node
{
    return new Node($nebuleInstance, $nid);
}

/**
 * Écrit un registre de lien sur le node $nid1, clair ou dissimulé, à la date
 * chronologique $chr donnée (format 0YYYMMDDhhmmss, préfixé du mode 0>).
 */
function tol_write_link(nebule $nebuleInstance, string $rl, bool $obfuscated, string $chr = ''): bool
{
    $parts = explode('>', $rl);
    $node = tol_fresh_node($nebuleInstance, $parts[1]);
    if ($chr === '') {
        return $node->addLink($rl, $obfuscated);
    }
    return $node->addLink($rl, $obfuscated, '0>' . $chr);
}

/**
 * Lit les liens du node $nid avec le filtre de requête $req.
 *
 * @return array \Nebule\Library\LinkRegister
 */
function tol_read_links(nebule $nebuleInstance, string $nid, string $req, bool $withLinkX = false): array
{
    $node = tol_fresh_node($nebuleInstance, $nid);
    $links = array();
    $node->getLinks($links, array('bl/rl/req' => $req), 'all', false, $withLinkX);
    return $links;
}

// -------------------------------------------------------------------------------------------
// Instance de test.
// -------------------------------------------------------------------------------------------

$nebuleInstance = nt_new_nebule();

$entityG = tol_new_unlocked_entity($nebuleInstance, 'ghost');
$eidG = $entityG->getID();
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
$nebuleInstance->setCurrentEntityInstance($entityG);
nt_check('T* - ghost et entité courante positionnés sur G',
    $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() === $eidG
    && $nebuleInstance->getCurrentEntityEID() === $eidG);

// -------------------------------------------------------------------------------------------
// T1 - Lien clair par défaut.
// -------------------------------------------------------------------------------------------

$n1 = tol_nid('tol-t1-nid1');
$n2 = tol_nid('tol-t1-nid2');
$n3 = tol_nid('tol-t1-nid3');
nt_check('T1 - addLink clair retourne vrai', tol_write_link($nebuleInstance, 'l>' . $n1 . '>' . $n2 . '>' . $n3, false));
$links = tol_read_links($nebuleInstance, $n1, 'l');
nt_check_same('T1 - un seul lien l lu', 1, count($links));
$linkT1 = reset($links);
nt_check('T1 - lien clair non obfusqué', $linkT1->getObfuscated() === false);
nt_check('T1 - lien clair non extrait', $linkT1->getExtracted() === false);
nt_check_same('T1 - aucun registre c pour un lien clair', 0, count(tol_read_links($nebuleInstance, $n1, 'c')));

// -------------------------------------------------------------------------------------------
// T2 - Écriture d'un registre dissimulé : marque sur nid1, rien en clair.
// -------------------------------------------------------------------------------------------

$a1 = tol_nid('tol-t2-nid1');
$a2 = tol_nid('tol-t2-nid2');
$a3 = tol_nid('tol-t2-nid3');
$rlA = 'l>' . $a1 . '>' . $a2 . '>' . $a3;
nt_check('T2 - addLink dissimulé retourne vrai', tol_write_link($nebuleInstance, $rlA, true));
nt_check('T2 - le fichier de liens du nid1 existe', file_exists('l/' . $a1));
nt_check('T2 - aucun fichier de liens sur le nid2', !file_exists('l/' . $a2));
nt_check('T2 - aucun fichier de liens sur le nid3', !file_exists('l/' . $a3));
$rawMarks = (string)file_get_contents('l/' . $a1);
nt_check('T2 - le fichier porte un registre c', strpos($rawMarks, '/c>') !== false);
nt_check('T2 - le nid2 n\'apparaît pas en clair', strpos($rawMarks, $a2) === false);
nt_check('T2 - le nid3 n\'apparaît pas en clair', strpos($rawMarks, $a3) === false);
nt_check('T2 - le registre clair n\'apparaît pas', strpos($rawMarks, $rlA) === false);

// -------------------------------------------------------------------------------------------
// T3 - Le destinataire (fantôme G) voit le registre extrait.
// -------------------------------------------------------------------------------------------

$links = tol_read_links($nebuleInstance, $a1, 'l');
nt_check_same('T3 - un seul registre dissimulé extrait', 1, count($links));
$linkT3 = reset($links);
nt_check('T3 - registre extrait marqué obfusqué', $linkT3->getObfuscated() === true);
nt_check('T3 - registre extrait marqué extrait', $linkT3->getExtracted() === true);
$parsedT3 = $linkT3->getParsed();
nt_check_same('T3 - le registre extrait est le lien l', $rlA, $parsedT3['bl/rl']);
nt_check_same('T3 - le nid1 extrait est le bon', $a1, $parsedT3['bl/rl/nid1']);
nt_check_same('T3 - le nid2 extrait est le bon', $a2, $parsedT3['bl/rl/nid2']);
nt_check_same('T3 - le nid3 extrait est le bon', $a3, $parsedT3['bl/rl/nid3']);

// L'instance de test pose l'entité serveur comme entité de recouvrement :
// chaque écriture dissimulée porte aussi une marque pour elle, opaque pour G.
$eidServer = $nebuleInstance->getEntitiesInstance()->getServerEntityEID();
$links = tol_read_links($nebuleInstance, $a1, 'c');
nt_check_same('T3 - une seule marque opaque, celle du recouvrement', 1, count($links));
nt_check('T3 - la marque opaque est adressée à l\'entité de recouvrement',
    reset($links)->getParsed()['bl/rl/nid4'] === $eidServer);

// -------------------------------------------------------------------------------------------
// T4 - Un tiers voit la marque opaque, jamais le registre.
// Le fantôme passe de G à H, et l'entité courante à B : la marque adressée à G
// n'est plus destinée à aucun lecteur de la session.
// -------------------------------------------------------------------------------------------

$entityB = tol_new_unlocked_entity($nebuleInstance, 'beneficiaire');
$entityH = tol_new_unlocked_entity($nebuleInstance, 'fantome2');
$nebuleInstance->setCurrentEntityInstance($entityB);
nt_check('T4 - fantôme basculé sur H', $nebuleInstance->getEntitiesInstance()->setGhostEntity($entityH) === true);

$links = tol_read_links($nebuleInstance, $a1, 'c');
nt_check_same('T4 - le tiers lit les deux marques opaques', 2, count($links));
foreach ($links as $linkT4b) {
    nt_check('T4 - marque opaque non extraite', $linkT4b->getExtracted() === false);
    nt_check_same('T4 - la marque garde son type c', 'c', $linkT4b->getParsed()['bl/rl/req']);
}
nt_check_same('T4 - le registre l reste invisible pour le tiers', 0, count(tol_read_links($nebuleInstance, $a1, 'l')));

// Retour de la session sur G pour la suite.
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
$nebuleInstance->setCurrentEntityInstance($entityG);
nt_check_same('T4 - retour au fantôme G, registre de nouveau extrait', 1, count(tol_read_links($nebuleInstance, $a1, 'l')));

// -------------------------------------------------------------------------------------------
// T5 - Entité verrouillée : la marque adressée est invisible.
// -------------------------------------------------------------------------------------------

$b1 = tol_nid('tol-t5-nid1');
$b2 = tol_nid('tol-t5-nid2');
$rlB = 'l>' . $b1 . '>' . $b2;
nt_check('T5 - addLink dissimulé retourne vrai', tol_write_link($nebuleInstance, $rlB, true));
nt_check_same('T5 - registre extrait avant verrouillage', 1, count(tol_read_links($nebuleInstance, $b1, 'l')));

$entityG->unsetPrivateKeyPassword();
nt_check('T5 - entité G verrouillée', $entityG->getIsUnlocked() === false);
nt_check_same('T5 - registre invisible entité verrouillée', 0, count(tol_read_links($nebuleInstance, $b1, 'l')));
// La marque adressée à G disparaît, celle du recouvrement reste opaque.
$links = tol_read_links($nebuleInstance, $b1, 'c');
nt_check_same('T5 - seule la marque de recouvrement survit', 1, count($links));
nt_check('T5 - la marque survivante est celle du recouvrement',
    reset($links)->getParsed()['bl/rl/nid4'] === $eidServer);

$entityG->setPrivateKeyPassword('motdepasse-ghost');
nt_check('T5 - entité G déverrouillée', $entityG->getIsUnlocked() === true);
nt_check_same('T5 - registre de nouveau extrait après déverrouillage', 1, count(tol_read_links($nebuleInstance, $b1, 'l')));

// -------------------------------------------------------------------------------------------
// T6 - Option permitObfuscatedLink à faux : refus d'écriture, lecture abandonnée.
// -------------------------------------------------------------------------------------------

$config = $nebuleInstance->getConfigurationInstance();
nt_check('T6 - option permitObfuscatedLink désactivable', $config->setOptionCache('permitObfuscatedLink', 'false') === true);

$c1 = tol_nid('tol-t6-nid1');
$c2 = tol_nid('tol-t6-nid2');
nt_check('T6 - écriture dissimulée refusée', tol_write_link($nebuleInstance, 'l>' . $c1 . '>' . $c2, true) === false);
nt_check('T6 - aucun fichier de marque', !file_exists('l/' . $c1));
nt_check_same('T6 - registre c abandonné à la lecture', 0, count(tol_read_links($nebuleInstance, $a1, 'c')));
nt_check_same('T6 - registre l abandonné à la lecture', 0, count(tol_read_links($nebuleInstance, $a1, 'l')));
nt_check_same('T6 - registre déjà clair toujours lisible', 1, count(tol_read_links($nebuleInstance, $n1, 'l')));

nt_check('T6 - option permitObfuscatedLink réactivée', $config->setOptionCache('permitObfuscatedLink', 'true') === true);
nt_check_same('T6 - lecture rétablie', 1, count(tol_read_links($nebuleInstance, $a1, 'l')));

// -------------------------------------------------------------------------------------------
// T7 - Lien x dissimulé supprime le lien dissimulé miroir.
// -------------------------------------------------------------------------------------------

$d1 = tol_nid('tol-t7-nid1');
$d2 = tol_nid('tol-t7-nid2');
$d3 = tol_nid('tol-t7-nid3');
nt_check('T7 - lien l dissimulé écrit', tol_write_link($nebuleInstance, 'l>' . $d1 . '>' . $d2 . '>' . $d3, true, '02026010101001'));
nt_check('T7 - lien x dissimulé écrit', tol_write_link($nebuleInstance, 'x>' . $d1 . '>' . $d2 . '>' . $d3, true, '02026010101002'));
nt_check_same('T7 - le lien l dissimulé est supprimé', 0, count(tol_read_links($nebuleInstance, $d1, 'l')));
$links = tol_read_links($nebuleInstance, $d1, 'x', true);
nt_check_same('T7 - le lien x dissimulé reste lisible', 1, count($links));
nt_check('T7 - le lien x lu est extrait', reset($links)->getExtracted() === true);

// -------------------------------------------------------------------------------------------
// T8 - Rotation : deux marques d'un même registre dédoublonnées.
// -------------------------------------------------------------------------------------------

$e1 = tol_nid('tol-t8-nid1');
$e2 = tol_nid('tol-t8-nid2');
$rlE = 'l>' . $e1 . '>' . $e2;
nt_check('T8 - première marque écrite', tol_write_link($nebuleInstance, $rlE, true, '02026010101101'));
nt_check('T8 - seconde marque écrite (rotation)', tol_write_link($nebuleInstance, $rlE, true, '02026010101102'));
$links = tol_read_links($nebuleInstance, $e1, 'l');
nt_check_same('T8 - un seul registre après rotation', 1, count($links));
$linkT8 = reset($links);
nt_check('T8 - le registre retenu est extrait', $linkT8->getExtracted() === true);
nt_check_same('T8 - la chronologie la plus récente l\'emporte',
    '02026010101102', $linkT8->getBlocLink()->getParsed()['bl/rc/chr']);

// -------------------------------------------------------------------------------------------
// T9 - Doublon clair et dissimulé : le plus récent l'emporte.
// -------------------------------------------------------------------------------------------

// Clair puis dissimulé : le dissimulé, plus récent, l'emporte.
$f1 = tol_nid('tol-t9a-nid1');
$f2 = tol_nid('tol-t9a-nid2');
$rlF = 'l>' . $f1 . '>' . $f2;
nt_check('T9 - lien clair écrit', tol_write_link($nebuleInstance, $rlF, false, '02026010101201'));
nt_check('T9 - lien dissimulé écrit', tol_write_link($nebuleInstance, $rlF, true, '02026010101202'));
$links = tol_read_links($nebuleInstance, $f1, 'l');
nt_check_same('T9 - un seul registre après doublon clair+dissimulé', 1, count($links));
nt_check('T9 - le registre dissimulé, plus récent, l\'emporte', reset($links)->getExtracted() === true);

// Dissimulé puis clair : le clair, plus récent, l'emporte.
$g1 = tol_nid('tol-t9b-nid1');
$g2 = tol_nid('tol-t9b-nid2');
$rlG = 'l>' . $g1 . '>' . $g2;
nt_check('T9 - lien dissimulé écrit', tol_write_link($nebuleInstance, $rlG, true, '02026010101301'));
nt_check('T9 - lien clair écrit', tol_write_link($nebuleInstance, $rlG, false, '02026010101302'));
$links = tol_read_links($nebuleInstance, $g1, 'l');
nt_check_same('T9 - un seul registre après doublon dissimulé+clair', 1, count($links));
nt_check('T9 - le registre clair, plus récent, l\'emporte', reset($links)->getExtracted() === false);

// -------------------------------------------------------------------------------------------
// T10 - Option permitObfuscatedLinkOnAllNids : marque posée sur tous les NID.
// -------------------------------------------------------------------------------------------

nt_check('T10 - option permitObfuscatedLinkOnAllNids activable',
    $config->setOptionCache('permitObfuscatedLinkOnAllNids', 'true') === true);

$h1 = tol_nid('tol-t10-nid1');
$h2 = tol_nid('tol-t10-nid2');
$h3 = tol_nid('tol-t10-nid3');
$rlH = 'l>' . $h1 . '>' . $h2 . '>' . $h3;
nt_check('T10 - lien dissimulé écrit', tol_write_link($nebuleInstance, $rlH, true));
nt_check('T10 - marque sur le nid1', file_exists('l/' . $h1));
nt_check('T10 - marque sur le nid2', file_exists('l/' . $h2));
nt_check('T10 - marque sur le nid3', file_exists('l/' . $h3));
$links = tol_read_links($nebuleInstance, $h2, 'l');
nt_check_same('T10 - le registre est lisible depuis le nid2', 1, count($links));
nt_check('T10 - le registre lu depuis le nid2 est extrait', reset($links)->getExtracted() === true);
$rawMarks = (string)file_get_contents('l/' . $h2);
nt_check('T10 - le fichier du nid2 porte un registre c', strpos($rawMarks, '/c>') !== false);
nt_check('T10 - le nid3 n\'apparaît pas en clair sur le nid2', strpos($rawMarks, $h3) === false);

nt_check('T10 - option permitObfuscatedLinkOnAllNids réactivée à faux',
    $config->setOptionCache('permitObfuscatedLinkOnAllNids', 'false') === true);

// -------------------------------------------------------------------------------------------
// T11 - Entité de recouvrement destinataire d'une marque.
// -------------------------------------------------------------------------------------------

$entityR = tol_new_unlocked_entity($nebuleInstance, 'recouvrement');
$nebuleInstance->getRecoveryInstance()->setServerEntityAsRecovery($entityR);
nt_check('T11 - entité de recouvrement enregistrée',
    $nebuleInstance->getRecoveryInstance()->getIsRecoveryEntity($entityR) === true);

$i1 = tol_nid('tol-t11-nid1');
$i2 = tol_nid('tol-t11-nid2');
$rlI = 'l>' . $i1 . '>' . $i2;
nt_check('T11 - lien dissimulé écrit avec marque de recouvrement', tol_write_link($nebuleInstance, $rlI, true));

// Session sur G : sa marque est extraite, celles du serveur et de R restent opaques.
$links = tol_read_links($nebuleInstance, $i1, 'l');
nt_check_same('T11 - le registre est extrait pour G', 1, count($links));
nt_check('T11 - le registre extrait est bien celui écrit', reset($links)->getParsed()['bl/rl'] === $rlI);
$links = tol_read_links($nebuleInstance, $i1, 'c');
nt_check_same('T11 - les marques de recouvrement restent opaques pour G', 2, count($links));
$markR = null;
foreach ($links as $linkT11) {
    if ($linkT11->getParsed()['bl/rl/nid4'] === $entityR->getID()) {
        $markR = $linkT11;
    }
}
nt_check('T11 - une marque opaque est adressée à R', $markR !== null);
nt_check('T11 - la marque de R n\'est pas extraite', $markR !== null && $markR->getExtracted() === false);

// Bascule de session sur l'entité de recouvrement : les marques de G et R
// s'extraient et se dédoublonnent sur le même registre, celle du serveur
// reste opaque.
$nebuleInstance->setCurrentEntityInstance($entityR);
$links = tol_read_links($nebuleInstance, $i1, 'l');
nt_check_same('T11 - le registre est extrait pour l\'entité de recouvrement', 1, count($links));
nt_check('T11 - le registre de recouvrement extrait est le bon', reset($links)->getParsed()['bl/rl'] === $rlI);
$links = tol_read_links($nebuleInstance, $i1, 'c');
nt_check_same('T11 - seule la marque du serveur reste opaque', 1, count($links));
nt_check('T11 - la marque résiduelle est celle du serveur',
    reset($links)->getParsed()['bl/rl/nid4'] === $eidServer);

nt_finish();
