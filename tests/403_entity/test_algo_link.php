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
// le type de la clé publique est inconnu de l'extension PHP openssl. Seuls
// les algos PQC dont la signature tient dans le champ RS d'un lien peuvent
// signer des liens : mldsa.65 (6618 caractères hexa) passe, slhdsa.* non.
// Le test ne s'exécute que si l'algo est disponible sur cet hôte.
$registry = $nebuleInstance->getCryptoInstance()->getAlgorithmRegistry();
if (isset($registry['mldsa.65']) && $registry['mldsa.65']['impl'] === 'pqc') {
    $algoRead = nt_create_entity_and_read_algo($nebuleInstance, 'mldsa.65');
    nt_check('T6 - lien d\'algo mldsa.65 sur le nœud de clé', $algoRead === 'mldsa.65');
} else {
    nt_check('T6 - mldsa.65 absent de cet hôte : test entité PQC sauté', true);
}

nt_finish();
