<?php
declare(strict_types=1);

/*
 * Test du lien d'algo sur les nœuds de clé publique - lib_nebule/403_entity.php.
 *
 * Le nœud d'une entité est le nœud de sa clé publique : l'identifiant de
 * l'entité est l'empreinte du contenu de la clé. À la création, la
 * bibliothèque écrit sur ce nœud un lien d'algo vers la référence
 * 'nebule/objet/entite/algorithme', portant le nom canonique de l'algo
 * asymétrique ('rsa.2048', 'ed25519', 'mldsa.65'...). Ce lien permet de
 * déduire l'algo asymétrique d'une clé sans en lire le format, ce que la
 * détection par format ne peut pas faire pour les clés PQC.
 *
 * Exécution : php tests/403_entity/test_algo_link.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Entity;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();

/**
 * Crée une entité au niveau bibliothèque et relit son lien d'algo.
 */
function nt_create_entity_and_read_algo(nebule $nebuleInstance, string $algo): string
{
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity($algo);
    $eid = $entity->getID();
    if ($eid === '0') {
        return '(échec de création)';
    }
    $entity->setCreateWrite();
    $reread = new Entity($nebuleInstance, $eid);
    return $reread->getKeyType();
}

// -------------------------------------------------------------------------------------------

// T1 - Algo avec taille : le nom canonique complet est porté par le lien.
nt_check_same('T1 - lien d\'algo rsa.2048 sur le nœud de clé',
    'rsa.2048', nt_create_entity_and_read_algo($nebuleInstance, 'rsa.2048'));

// T2 - Algo avec taille et génération : la clé générée correspond à l'algo du lien.
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('rsa.4096');
$eid = $entity->getID();
$entity->setCreateWrite();
$reread = new Entity($nebuleInstance, $eid);
nt_check('T2 - lien d\'algo rsa.4096 sur le nœud de clé',
    $reread->getKeyType() === 'rsa.4096');
$res = openssl_pkey_get_public($reread->getPublicKey());
$details = ($res !== false) ? openssl_pkey_get_details($res) : false;
nt_check('T2 - la clé publique générée est bien une rsa.4096',
    $details !== false && $details['type'] === OPENSSL_KEYTYPE_RSA && $details['bits'] === 4096);

// T3 - Algo sans taille dans son nom canonique.
$algoRead = nt_create_entity_and_read_algo($nebuleInstance, 'ed25519.256');
nt_check('T3 - lien d\'algo ed25519.256 sur le nœud de clé', $algoRead === 'ed25519.256');

// T4 - Algo par défaut de createNewEntity() : rsa.2048.
$algoRead = nt_create_entity_and_read_algo($nebuleInstance, 'rsa');
nt_check('T4 - algo par défaut rsa complété en rsa.2048', $algoRead === 'rsa.2048');

// T5 - Le lien d'algo est signé par l'entité elle-même : le lien de type
// et le lien d'algo existent tous deux sur le nœud de clé publique.
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('rsa.2048');
$eid = $entity->getID();
$entity->setCreateWrite();
nt_check('T5 - entité créée avec un EID', $eid !== '0' && $eid !== '');
$type = new Entity($nebuleInstance, $eid);
nt_check('T5 - le nœud de clé publique contient bien une clé publique',
    $type->getIsPublicKey());
nt_check('T5 - algo présent via getKeyType()',
    $type->getKeyType() === 'rsa.2048');

// T6 - Entité PQC : le lien d'algo fonctionne aussi pour ML-DSA, alors que
// le type de la clé publique est inconnu de l'extension PHP openssl.
// Le test ne s'exécute que si l'algo est disponible sur cet hôte.
$registry = $nebuleInstance->getCryptoInstance()->getAlgorithmRegistry();
if (isset($registry['mldsa.65']) && $registry['mldsa.65']['impl'] === 'pqc') {
    $algoRead = nt_create_entity_and_read_algo($nebuleInstance, 'mldsa.65');
    nt_check('T6 - lien d\'algo mldsa.65 sur le nœud de clé', $algoRead === 'mldsa.65');
} else {
    nt_check('T6 - mldsa.65 absent de cet hôte : test entité PQC sauté', true);
}

// T7 - Entité PQC déverrouillable : une clé privée PQC est stockée sous la
// forme 'pqc1.<algo>.<mode>.<matériau>' (PEM codé en base64), sans entête
// PEM lisible dans l'objet. Elle doit pourtant être retrouvée et
// déverrouillable depuis une instance fraîche, comme une clé RSA.
if (isset($registry['mldsa.65']) && $registry['mldsa.65']['impl'] === 'pqc') {
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('mldsa.65');
    $eid = $entity->getID();
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-t7');
    $ghost = new Entity($nebuleInstance, $eid);
    nt_check('T7 - entité mldsa.65 relisible depuis une instance fraîche',
        $ghost->getID() === $eid);
    nt_check('T7 - clé privée mldsa.65 retrouvée depuis une instance fraîche',
        $ghost->getPrivateKeyOID() !== '0');
    nt_check('T7 - mot de passe de clé privée mldsa.65 accepté',
        $ghost->setPrivateKeyPassword('motdepasse-t7'));
    nt_check('T7 - entité mldsa.65 déverrouillée',
        $ghost->getIsUnlocked());
} else {
    nt_check('T7 - mldsa.65 absent de cet hôte : test déverrouillage sauté', true);
}

// T8 - Signature SLH-DSA sur les liens : les signatures slhdsa sont longues
// (15712 caractères hexa pour 128s), au-delà des anciens plafonds du champ
// RS. L'entité doit être créée et relisible de bout en bout.
if (isset($registry['slhdsa.sha2.128s']) && $registry['slhdsa.sha2.128s']['impl'] === 'pqc') {
    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('slhdsa.sha2.128s');
    $eid = $entity->getID();
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-t8');
    $reread = new Entity($nebuleInstance, $eid);
    nt_check('T8 - entité slhdsa.sha2.128s relisible', $reread->getID() === $eid);
    nt_check('T8 - lien d\'algo slhdsa.sha2.128s sur le nœud de clé',
        $reread->getKeyType() === 'slhdsa.sha2.128s');
    nt_check('T8 - entité slhdsa.sha2.128s déverrouillée',
        $reread->setPrivateKeyPassword('motdepasse-t8') && $reread->getIsUnlocked());
} else {
    nt_check('T8 - slhdsa.sha2.128s absent de cet hôte : test entité sauté', true);
}

// T9 - Entité ed25519 : la clé privée sodium est encapsulée
// 'sod1.ed25519.256.<mode>.<hex>' pour être reconnaissable comme clé
// privée (l'hexadécimal nu n'a aucun marqueur). Déverrouillage depuis
// une instance fraîche, comme pour les autres algos.
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('ed25519.256');
$eid = $entity->getID();
$entity->setCreateWrite();
$entity->setNewPrivateKeyPassword('motdepasse-t9');
$ghost = new Entity($nebuleInstance, $eid);
nt_check('T9 - entité ed25519.256 relisible', $ghost->getID() === $eid);
nt_check('T9 - noeud de clé publique ed25519.256 encapsulée reconnu',
    $ghost->getIsPublicKey());
nt_check('T9 - noeud d\'entité ed25519.256 reconnu comme entité',
    $ghost->getIsEntity('all'));
nt_check('T9 - clé privée ed25519.256 retrouvée',
    $ghost->getPrivateKeyOID() !== '0');
nt_check('T9 - noeud de clé privée ed25519.256 reconnu',
    (new Entity($nebuleInstance, $entity->getPrivateKeyOID()))->getIsPrivateKey());
nt_check('T9 - entité ed25519.256 déverrouillée',
    $ghost->setPrivateKeyPassword('motdepasse-t9') && $ghost->getIsUnlocked());

// T10 - Un algo de chiffrement seul ne peut pas être une entité :
// x25519.256 ne sait pas signer, la création est refusée d'emblée.
nt_check('T10 - x25519.256 déclaré de usage crypt',
    $nebuleInstance->getCryptoInstance()->getAlgorithmUsage('x25519.256') === \Nebule\Library\Crypto::USAGE_CRYPT);
nt_check('T10 - x25519.256 ne peut pas signer',
    $nebuleInstance->getCryptoInstance()->checkAlgorithmCanSign('x25519.256') === false);
$entity = new Entity($nebuleInstance, 'new');
$entity->createNewEntity('x25519.256');
nt_check('T10 - création d\'entité x25519.256 refusée', $entity->getID() === '0');

nt_finish();
