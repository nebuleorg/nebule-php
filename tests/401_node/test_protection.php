<?php
declare(strict_types=1);

/*
 * Tests de la protection des objets (chiffrement) - lib_nebule/401_node.php
 * (setProtected, setUnprotected, setProtectedTo, shareProtectionTo,
 * cancelShareProtectionTo, getProtectedTo, getMarkProtected,
 * getMarkProtectedFast, getProtectedID, getUnprotectedID, checkPresent,
 * getContent, _getProtectedContent) et lib_nebule/201_crypto.php (deriveIV).
 *
 * Le registre de protection et le registre de délégation :
 *   k > OID > CID > VID > ASSYM        (protection, contenu chiffré)
 *   k > VID > KID > EID > ASASYM       (délégation d'accès à la clé)
 * OID est l'objet en clair (ancre, contenu supprimé), CID l'objet chiffré,
 * VID le NID virtuel de la clé symétrique, KID la clé chiffrée pour l'entité
 * EID. L'IV n'est pas transporté : il est dérivé de la clé et de l'OID
 * (Crypto::deriveIV, HMAC avec label de séparation de domaine).
 *
 * Couverture POO bout en bout (vraies clés, vraies signatures, vrais liens) :
 *   T1  - objet non protégé par défaut ;
 *   T2  - setProtected écrit les registres, supprime l'objet clair ;
 *   T3  - getContent déchiffre et rend le contenu d'origine ;
 *   T4  - la suite symétrique est portée par le NID4 du registre ;
 *   T5  - getMarkProtectedFast voit la protection ;
 *   T6  - getProtectedTo liste les entités ayant une délégation ;
 *   T7  - shareProtectionTo délègue l'accès à une seconde entité ;
 *   T8  - l'entité bénéficiaire déchiffre après bascule de session ;
 *   T9  - cancelShareProtectionTo retire la délégation ciblée ;
 *   T10 - setUnprotected réécrit l'objet clair et annule le registre ;
 *   T11 - cycle re-protection après déprotection (rotation) ;
 *   T12 - setProtectedTo protège pour une autre entité sans accès pour soi ;
 *   T13 - deriveIV : déterministe, sensible au contexte, taille du bloc ;
 *   T14 - permitDeleteContentOnProtected : suppression du clair à la protection,
 *        à la lecture déchiffrée et à la lecture directe du clair.
 *
 * Exécution : php tests/401_node/test_protection.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\Node;
use Nebule\Library\References;
use Nebule\Library\nebule;

/**
 * Crée une entité déverrouillée, avec une clé RSA capable de chiffrer.
 */
function tp_new_unlocked_entity(nebule $nebuleInstance, string $name): Entity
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
 * Écrit un objet texte et retourne son OID.
 */
function tp_write_object(nebule $nebuleInstance, string $data): string
{
    $node = new Node($nebuleInstance, '0');
    if (!$node->setContent($data) || !$node->write()) {
        nt_abort('objet de test non créé');
    }
    return $node->getID();
}

/**
 * Instance fraîche du nœud, pour ignorer les caches mémoire.
 */
function tp_fresh_node(nebule $nebuleInstance, string $nid): Node
{
    return new Node($nebuleInstance, $nid);
}

// -------------------------------------------------------------------------------------------
// Instance de test.
// -------------------------------------------------------------------------------------------

$nebuleInstance = nt_new_nebule();

$entityG = tp_new_unlocked_entity($nebuleInstance, 'ghost');
$eidG = $entityG->getID();
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
$nebuleInstance->setCurrentEntityInstance($entityG);
nt_check('T* - ghost et entité courante positionnés sur G',
    $nebuleInstance->getEntitiesInstance()->getGhostEntityEID() === $eidG
    && $nebuleInstance->getCurrentEntityEID() === $eidG);

$entityB = tp_new_unlocked_entity($nebuleInstance, 'beneficiaire');
$eidB = $entityB->getID();

$secret = 'Le contenu secret de l\'objet protégé. ' . str_repeat('Nebule protection test. ', 12);
$oid = tp_write_object($nebuleInstance, $secret);

// T1 - Objet non protégé par défaut.
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T1 - objet non protégé, marque fausse', $node->getMarkProtected() === false);
nt_check('T1 - objet non protégé, marque rapide fausse', $node->getMarkProtectedFast() === false);
nt_check('T1 - contenu lisible en clair', $node->getContent() === $secret);
nt_check('T1 - objet clair présent', $nebuleInstance->getIoInstance()->checkObjectPresent($oid) === true);

// T2 - setProtected écrit les registres et supprime l'objet clair.
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T2 - setProtected retourne vrai', $node->setProtected() === true);
nt_check('T2 - re-protection immédiate sans effet, retourne vrai', $node->setProtected() === true);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T2 - marque protégé lue', $node->getMarkProtected() === true);
$cid = $node->getProtectedID();
nt_check('T2 - ID de l\'objet chiffré non nul et distinct de l\'ancre',
    $cid !== '0' && $cid !== '' && $cid !== $oid);
nt_check('T2 - ID de l\'objet non chiffré = ancre', $node->getUnprotectedID() === $oid);
nt_check('T2 - objet chiffré présent', $nebuleInstance->getIoInstance()->checkObjectPresent($cid) === true);
nt_check('T2 - objet clair supprimé', $nebuleInstance->getIoInstance()->checkObjectPresent($oid) === false);
nt_check('T2 - checkPresent vrai via l\'objet chiffré', $node->checkPresent() === true);

// T3 - getContent déchiffre et rend le contenu d'origine.
$node = tp_fresh_node($nebuleInstance, $oid);
$content = $node->getContent();
nt_check('T3 - contenu déchiffré identique à l\'origine', $content === $secret);

// T4 - Le registre de protection porte la suite en NID4.
$node = tp_fresh_node($nebuleInstance, $oid);
$links = array();
$node->getLinks($links, array(
    'bl/rl/req' => 'k',
    'bl/rl/nid1' => $oid,
), 'all', false);
$found = false;
foreach ($links as $link) {
    $parsed = $link->getParsed();
    if (($parsed['bl/rl/nid4'] ?? '') === References::RID_SUITE_AES_256_CTR
        && strpos($parsed['bl/rl/nid3'], '.none.') !== false
    ) {
        $found = true;
    }
}
nt_check('T4 - registre k > OID > CID > VID > suite, VID virtuel, suite aes.256.ctr', $found);

// T5 - getMarkProtectedFast voit la protection.
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T5 - marque rapide vraie', $node->getMarkProtectedFast() === true);

// T6 - getProtectedTo liste les entités ayant une délégation.
$node = tp_fresh_node($nebuleInstance, $oid);
$to = $node->getProtectedTo();
nt_check('T6 - l\'entité courante a une délégation', in_array($eidG, $to, true));
nt_check('T6 - le bénéficiaire n\'a pas encore de délégation', !in_array($eidB, $to, true));

// T7 - shareProtectionTo délègue l'accès à une seconde entité.
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T7 - shareProtectionTo retourne vrai', $node->shareProtectionTo($entityB) === true);
$node = tp_fresh_node($nebuleInstance, $oid);
$to = $node->getProtectedTo();
nt_check('T7 - le bénéficiaire a maintenant une délégation', in_array($eidB, $to, true));
nt_check('T7 - l\'entité d\'origine garde sa délégation', in_array($eidG, $to, true));

// T8 - Le bénéficiaire déchiffre après bascule de session.
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityB);
$nebuleInstance->setCurrentEntityInstance($entityB);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T8 - le bénéficiaire voit la protection', $node->getMarkProtected() === true);
$contentB = $node->getContent();
nt_check('T8 - le bénéficiaire déchiffre le contenu', $contentB === $secret);
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
$nebuleInstance->setCurrentEntityInstance($entityG);

// T9 - cancelShareProtectionTo retire la délégation ciblée.
// La chronologie des liens a une résolution d'une seconde : le x doit être
// postérieur au registre qu'il annule.
sleep(1);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T9 - cancelShareProtectionTo retourne vrai', $node->cancelShareProtectionTo($entityB) === true);
$node = tp_fresh_node($nebuleInstance, $oid);
$to = $node->getProtectedTo();
nt_check('T9 - la délégation du bénéficiaire est retirée', !in_array($eidB, $to, true));
nt_check('T9 - la délégation de l\'entité d\'origine survit', in_array($eidG, $to, true));
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T9 - le contenu reste déchiffrable pour l\'entité d\'origine', $node->getContent() === $secret);

// T10 - setUnprotected réécrit l'objet clair et annule le registre.
sleep(1);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T10 - setUnprotected retourne vrai', $node->setUnprotected() === true);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T10 - marque protégé retombée', $node->getMarkProtected() === false);
nt_check('T10 - objet clair de nouveau présent', $nebuleInstance->getIoInstance()->checkObjectPresent($oid) === true);
nt_check('T10 - contenu lisible en clair', $node->getContent() === $secret);

// T11 - Cycle re-protection après déprotection (rotation).
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T11 - seconde protection retourne vrai', $node->setProtected() === true);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T11 - marque protégé après rotation', $node->getMarkProtected() === true);
nt_check('T11 - contenu déchiffré après rotation', $node->getContent() === $secret);
sleep(1);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T11 - seconde déprotection retourne vrai', $node->setUnprotected() === true);
$node = tp_fresh_node($nebuleInstance, $oid);
nt_check('T11 - marque protégé retombée après second cycle', $node->getMarkProtected() === false);
nt_check('T11 - contenu clair après second cycle', $node->getContent() === $secret);

// T12 - setProtectedTo protège pour une autre entité sans accès pour soi.
$oid2 = tp_write_object($nebuleInstance, 'Second objet secret pour B.');
$node = tp_fresh_node($nebuleInstance, $oid2);
nt_check('T12 - setProtectedTo retourne vrai', $node->setProtectedTo($eidB) === true);
$node = tp_fresh_node($nebuleInstance, $oid2);
nt_check('T12 - marque protégé lue', $node->getMarkProtected() === true);
nt_check('T12 - pas de délégation pour l\'entité courante', $node->getProtectedID() !== '0');
$contentSelf = $node->getContent();
nt_check('T12 - l\'entité d\'origine ne peut plus déchiffrer', $contentSelf === null);
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityB);
$nebuleInstance->setCurrentEntityInstance($entityB);
$node = tp_fresh_node($nebuleInstance, $oid2);
nt_check('T12 - le bénéficiaire déchiffre le second objet', $node->getContent() === 'Second objet secret pour B.');
$nebuleInstance->getEntitiesInstance()->setGhostEntity($entityG);
$nebuleInstance->setCurrentEntityInstance($entityG);

// T13 - deriveIV : déterministe, sensible au contexte, taille du bloc.
$crypto = $nebuleInstance->getCryptoInstance();
$key = 'cle-de-test-pour-iv-derive';
$iv1 = $crypto->deriveIV($key, $oid);
$iv2 = $crypto->deriveIV($key, $oid);
$iv3 = $crypto->deriveIV($key, $oid2);
nt_check('T13 - IV déterministe (même entrée, même sortie)', $iv1 === $iv2 && $iv1 !== '');
nt_check('T13 - IV sensible au contexte (OID différent)', $iv1 !== $iv3 && $iv3 !== '');
nt_check('T13 - IV de la taille d\'un bloc AES', strlen($iv1) === 32);
nt_check('T13 - IV différent pour une clé différente', $crypto->deriveIV('autre-cle', $oid) !== $iv1);
nt_check('T13 - arguments invalides rejetés', $crypto->deriveIV('', $oid) === '' && $crypto->deriveIV($key, '') === '');

// T14 - Option permitDeleteContentOnProtected : suppression du clair à la protection et à la lecture.
$config = $nebuleInstance->getConfigurationInstance();
nt_check('T14 - option active par défaut', $config->getOptionAsBoolean('permitDeleteContentOnProtected') === true);
nt_check('T14 - option désactivable', $config->setOptionCache('permitDeleteContentOnProtected', 'false') === true);

$oid3 = tp_write_object($nebuleInstance, 'Troisieme objet secret pour T14.');
$node = tp_fresh_node($nebuleInstance, $oid3);
nt_check('T14 - protection posée, option inactive', $node->setProtected() === true);
nt_check('T14 - objet clair conservé quand l\'option est inactive', $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === true);
$node = tp_fresh_node($nebuleInstance, $oid3);
nt_check('T14 - marque protégé lue, option inactive', $node->getMarkProtected() === true);
nt_check('T14 - contenu déchiffré servi, clair conservé', $node->getContent() === 'Troisieme objet secret pour T14.'
    && $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === true);

nt_check('T14 - option réactivée', $config->setOptionCache('permitDeleteContentOnProtected', 'true') === true);
$node = tp_fresh_node($nebuleInstance, $oid3);
nt_check('T14 - lecture déchiffrée après réactivation', $node->getContent() === 'Troisieme objet secret pour T14.');
nt_check('T14 - clair résiduel supprimé à la lecture', $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === false);

// T14 - Conflit : le clair revient par un autre canal, la lecture le supprime de nouveau.
$clear = new Node($nebuleInstance, '0');
$data3 = 'Troisieme objet secret pour T14.';
nt_check('T14 - réécriture du clair (conflit de synchronisation)', $clear->setContent($data3) && $clear->write());
nt_check('T14 - clair de nouveau présent', $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === true);
$node = tp_fresh_node($nebuleInstance, $oid3);
nt_check('T14 - lecture après conflit déchiffre', $node->getContent() === 'Troisieme objet secret pour T14.');
nt_check('T14 - clair du conflit supprimé à la lecture', $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === false);

// T14 - Lecture directe du clair d'un objet protégé : bloquée et supprimée.
$clear = new Node($nebuleInstance, '0');
nt_check('T14 - seconde réécriture du clair', $clear->setContent($data3) && $clear->write());
$node = tp_fresh_node($nebuleInstance, $oid3);
nt_check('T14 - lecture du clair bloquée et supprimée', $node->getContentAsUnprotected() === null
    && $nebuleInstance->getIoInstance()->checkObjectPresent($oid3) === false);

nt_finish();
