<?php
declare(strict_types=1);

/*
 * Tests de la vérification statique des NID - lib_nebule/401_node.php
 *
 * Un NID a la forme hash.algo.size (exactement 3 éléments) :
 *   - hash : hexadécimal, sa longueur * 4 donne la taille en bits, bornée
 *     entre NID_MIN_HASH_SIZE (64) et NID_MAX_HASH_SIZE (8192) ; pour les
 *     algos 'none' et 'string', le minimum tombe à NID_MIN_NONE_SIZE (8) ;
 *   - algo : alphanumérique de 2 à 12 caractères ;
 *   - size : numérique, égal à la taille en bits du hash.
 *
 * Un NID virtuel (checkVirtualNID) est un cas figé : exactement 36 octets
 * hachés en hexa (72 caractères), algo 'none', taille 288 bits.
 *
 * Ces tests sont purement statiques : aucune instance nebule n'est nécessaire.
 *
 * Exécution : php tests/401_node/test_checknid.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Node;

// ---------------------------------------------------------------------------
// T1 - checkNID : cas valides
// ---------------------------------------------------------------------------

$validNids = array(
    'sha2.256 classique (64 hexa)' => str_repeat('11', 32) . '.sha2.256',
    'sha2.512 (128 hexa)' => str_repeat('22', 64) . '.sha2.512',
    'hash majuscule accepté' => str_repeat('AB', 32) . '.sha2.256',
    'borne basse des hash 64 bits' => str_repeat('a', 16) . '.sha2.64',
    'borne haute des hash 8192 bits' => str_repeat('a', 2048) . '.sha2.8192',
    'none à la borne basse 8 bits' => str_repeat('a', 2) . '.none.8',
    'string à la borne basse 8 bits' => str_repeat('a', 2) . '.string.8',
    'algo de 2 caractères' => str_repeat('a', 16) . '.xx.64',
    'algo de 12 caractères' => str_repeat('a', 16) . '.123456789012.64',
    'taille none libre (288)' => str_repeat('ab', 36) . '.none.288',
);

foreach ($validNids as $label => $nid) {
    nt_check("T1 - checkNID accepte : $label", Node::checkNID($nid));
}

// ---------------------------------------------------------------------------
// T2 - checkNID : cas refusés
// ---------------------------------------------------------------------------

$invalidNids = array(
    'chaîne vide' => '',
    'zéro' => '0',
    'texte sans séparateur' => 'zz',
    'seulement 2 éléments' => str_repeat('a', 16) . '.sha2',
    '4 éléments' => str_repeat('a', 16) . '.sha2.64.256',
    'hash trop court (15 hexa, 60 bits)' => str_repeat('a', 15) . '.sha2.60',
    'taille non conforme au hash (32 hexa mais .256)' => str_repeat('a', 32) . '.sha2.256',
    'hash non hexadécimal' => str_repeat('g', 32) . '.sha2.256',
    'algo trop court (1 caractère)' => str_repeat('a', 16) . '.x.64',
    'algo trop long (13 caractères)' => str_repeat('a', 16) . '.1234567890123.64',
    'algo non alphanumérique' => str_repeat('a', 16) . '.sha-2.64',
    'taille non numérique' => str_repeat('a', 16) . '.sha2.64x',
    'taille none sous la borne (4 bits)' => 'a.none.4',
);

foreach ($invalidNids as $label => $nid) {
    nt_check("T2 - checkNID refuse : $label", !Node::checkNID($nid));
}

// ---------------------------------------------------------------------------
// T3 - checkNID : tolérances nul et zéro
// ---------------------------------------------------------------------------

$nidEmpty = '';
nt_check('T3 - vide refusé par défaut', !Node::checkNID($nidEmpty));
nt_check('T3 - vide accepté avec permitNull', Node::checkNID($nidEmpty, true));
$nidZero = '0';
nt_check('T3 - zéro refusé par défaut', !Node::checkNID($nidZero));
nt_check('T3 - zéro accepté avec permitZero', Node::checkNID($nidZero, false, true));

// ---------------------------------------------------------------------------
// T4 - checkVirtualNID : NID virtuels
// ---------------------------------------------------------------------------

$virtualValid = str_repeat('ab', 36) . '.none.288';
nt_check('T4 - checkVirtualNID accepte un NID virtuel complet',
    Node::checkVirtualNID($virtualValid));
nt_check('T4 - un NID virtuel est aussi un NID valide',
    Node::checkNID($virtualValid));

$virtualInvalid = array(
    'algo non none' => str_repeat('ab', 36) . '.sha2.288',
    'taille non 288' => str_repeat('ab', 36) . '.none.280',
    'hash trop court (34 octets)' => str_repeat('ab', 34) . '.none.288',
    'hash trop long (38 octets)' => str_repeat('ab', 38) . '.none.288',
);
foreach ($virtualInvalid as $label => $nid) {
    nt_check("T4 - checkVirtualNID refuse : $label", !Node::checkVirtualNID($nid));
}

$nidEmpty = '';
nt_check('T4 - checkVirtualNID refuse le vide', !Node::checkVirtualNID($nidEmpty));
nt_check('T4 - checkVirtualNID accepte le vide avec permitNull',
    Node::checkVirtualNID($nidEmpty, true));

nt_finish();
