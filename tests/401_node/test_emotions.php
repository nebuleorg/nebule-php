<?php
declare(strict_types=1);

/*
 * Tests des émotions sur les objets - lib_nebule/401_node.php
 * (setMarkEmotion, unsetMarkEmotion, getMarkEmotion, getMarkEmotionList,
 * getMarkEmotionSize).
 *
 * La marque d'une émotion est un lien de type l : l>émotion>objet>contexte,
 * le contexte n'étant présent que s'il est défini. La suppression est un lien
 * x en miroir exact du lien l. La lecture prend en compte les liens avec
 * contexte en priorité puis, s'il n'y en a pas, les liens sans contexte ;
 * sans contexte demandé, seuls les liens sans contexte sont lus.
 *
 * Couverture :
 *   T0 - entité déverrouillée et connectée ;
 *   T1 - écriture sans contexte, lecture directe, compteur, repli sur les
 *        liens sans contexte depuis une lecture avec contexte ;
 *   T2 - suppression miroir sans contexte annule la marque ;
 *   T3 - écriture avec contexte, lecture par le contexte, ni sans contexte
 *        ni par un autre contexte, nid3 du lien lu ;
 *   T4 - suppression miroir avec contexte annule la marque ;
 *   T5 - émotion inconnue refusée en écriture et en suppression.
 *
 * Exécution : php tests/401_node/test_emotions.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\nebule;
use Nebule\Library\References;

$nebuleInstance = nt_new_nebule();
$entities = $nebuleInstance->getEntitiesInstance();
$cache = $nebuleInstance->getCacheInstance();

// T0 - entité créée, déverrouillée, sélectionnée comme fantôme puis connectée.
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('ed25519.256');
$entity->setCreateWrite();
$entity->setNewPrivateKeyPassword('testpass');
$entities->setGhostEntity($entity);
$entities->setGhostEntityPassword('testpass');
nt_check('T0 - entité déverrouillée et connectée', $entities->getConnectedEntityIsUnlocked());

$object = $cache->newNode(str_repeat('7f', 32) . '.sha2.256');
$contextA = str_repeat('8e', 32) . '.sha2.256';
$contextB = str_repeat('9d', 32) . '.sha2.256';

// T1 - marque sans contexte.
nt_check('T1 - écrit joie sans contexte', $object->setMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE));
nt_check('T1 - lu sans contexte', $object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, 'myself'));
nt_check('T1 - compteur à 1', $object->getMarkEmotionSize(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, 'all') === 1);
nt_check('T1 - repli : lu avec contexte depuis lien sans contexte', $object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, 'myself', $contextA));

// T2 - suppression miroir sans contexte.
sleep(1);
nt_check('T2 - supprime joie sans contexte', $object->unsetMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE));
nt_check('T2 - lu sans contexte = false', !$object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, 'myself'));
nt_check('T2 - lu avec contexte = false (repli épuisé)', !$object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, 'myself', $contextA));

// T3 - marque avec contexte.
nt_check('T3 - écrit peur avec contexte', $object->setMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, false, $contextA));
nt_check('T3 - lu avec le contexte', $object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, 'myself', $contextA));
nt_check('T3 - non lu sans contexte', !$object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, 'myself'));
nt_check('T3 - non lu avec un autre contexte', !$object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, 'myself', $contextB));
$list = $object->getMarkEmotionList(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, 'myself', $contextA);
nt_check('T3 - le lien porte le contexte en nid3', count($list) === 1
    && reset($list)->getParsed()['bl/rl/nid3'] === $contextA);

// T4 - suppression miroir avec contexte.
sleep(1);
nt_check('T4 - supprime peur avec contexte', $object->unsetMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, false, $contextA));
nt_check('T4 - lu avec le contexte = false', !$object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, 'myself', $contextA));

// T5 - entrées refusées.
nt_check('T5 - émotion inconnue refusée en écriture', !$object->setMarkEmotion('nebule/objet/emotion/inconnue'));
nt_check('T5 - émotion inconnue refusée en suppression', !$object->unsetMarkEmotion('nebule/objet/emotion/inconnue'));

// T6 - pas d'interférence avec l'attachement des groupes : marquer une
//      émotion sur un objet avec lui-même en contexte ne doit produire aucun
//      lien f de membre (f>objet>x>objet, cf Group::getListTypedMembersLinks).
nt_check('T6 - écrit colère sur l\'objet avec lui-même en contexte', $object->setMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE, false, $object->getID()));
$memberLinks = array();
$object->getLinks($memberLinks, array(
    'bl/rl/req' => 'f',
    'bl/rl/nid1' => $object->getID(),
    'bl/rl/nid3' => $object->getID(),
    'bl/rl/nid4' => '',
), 'all');
nt_check('T6 - aucun lien de membre sur l\'objet', count($memberLinks) === 0);
nt_check('T6 - l\'émotion reste lisible', $object->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE, 'myself', $object->getID()));

nt_finish();
