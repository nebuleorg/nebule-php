<?php
declare(strict_types=1);

/*
 * Tests du parseur de bloc de liens - lib_nebule/501_bloclink.php + 502_link_register.php
 *
 * Format v2 : BH_BL_BS (séparateur '_'), BL découpé en sections (séparateur
 * '/'), chaque section 'clef>valeur>valeur...'. Les registres de liens RL
 * référencent des NID ; BS porte les signatures.
 *
 * Comportements corrigés le 2026-11-30 (validation utilisateur) :
 *   - getRaw() rend la chaîne d'origine après un parse valide (vide si
 *     invalide) ;
 *   - getVersion() rend la version du BH ('2') sur le bloc et le lien ;
 *   - la limite linkMaxUIDbyRL (défaut 5 dans la configuration) est bien
 *     appliquée au parse : 6 NID rejetés.
 * Une signature factice suffit au parse : les liens sont créés, mais
 * getSigned() et getValid() rendent faux (T2).
 *
 * Exécution : php tests/501_bloclink/test_bloc_link.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\BlocLink;
use Nebule\Library\nebule;

$nebuleInstance = nt_new_nebule();

$nid1 = str_repeat('11', 32) . '.sha2.256';
$nid2 = str_repeat('22', 32) . '.sha2.256';
$nid3 = str_repeat('33', 32) . '.sha2.256';
$nid4 = str_repeat('44', 32) . '.sha2.256';
$nid5 = str_repeat('55', 32) . '.sha2.256';

/**
 * Vérifie qu'un bloc brut invalide est rejeté proprement : structure invalide,
 * aucun lien, aucune fatale.
 */
function blt_check_reject(nebule $nebuleInstance, string $label, string $raw): void
{
    $crashed = false;
    try {
        $bloc = new BlocLink($nebuleInstance, $raw);
        $structure = $bloc->getValidStructure();
        $links = count($bloc->getLinks());
    } catch (\Throwable $e) {
        $crashed = true;
        $structure = false;
        $links = 0;
    }
    nt_check("T3 - rejet de $label",
        $crashed === false && $structure === false && $links === 0);
}

// -------------------------------------------------------------------------------------------

// T1 - Parse d'un bloc valide.
$raw = nt_build_raw_bloc_link('020250101000000');
$bloc = new BlocLink($nebuleInstance, $raw);
nt_check('T1 - structure valide acceptée', $bloc->getValidStructure() === true);
nt_check('T1 - un lien extrait du bloc', count($bloc->getLinks()) === 1);
nt_check('T1 - getParsed()[link] conserve la chaîne d\'origine',
    $bloc->getParsed()['link'] === $raw);
nt_check('T1 - LID = hash de la chaîne brute',
    $bloc->getLID() === $nebuleInstance->getCryptoInstance()->hash($raw));
nt_check('T1 - getRaw() rend la chaîne d\'origine après un parse valide',
    $bloc->getRaw() === $raw);

// T2 - Contenu du registre de liens extrait.
$links = $bloc->getLinks();
$link = $links[0];
nt_check('T2 - RL brut du lien',
    $link->getRaw() === 'f>' . $nid1 . '>' . $nid2 . '>' . $nid3);
nt_check('T2 - date du lien', $link->getDate() === '020250101000000');
nt_check('T2 - getVersion() rend la version du BH ("2")',
    $link->getVersion() === '2');
$parsed = $link->getParsed();
nt_check('T2 - clef de requête du RL', $parsed['bl/rl/req'] === 'f');
nt_check('T2 - NID 1 du RL', $parsed['bl/rl/nid1'] === $nid1);
nt_check('T2 - NID 2 du RL', $parsed['bl/rl/nid2'] === $nid2);
nt_check('T2 - NID 3 du RL', $parsed['bl/rl/nid3'] === $nid3);
nt_check('T2 - le lien pointe vers son bloc d\'origine',
    $link->getBlocLink() === $bloc);
nt_check('T2 - structure du lien valide', $link->getValidStructure() === true);
nt_check('T2 - signature factice : lien non signé', $link->getSigned() === false);
nt_check('T2 - signature factice : lien non valide', $link->getValid() === false);

// T3 - Rejets propres des blocs malformés.
blt_check_reject($nebuleInstance, 'bloc vide', '');
blt_check_reject($nebuleInstance, 'BH seul', 'nebule:link/2:0');
blt_check_reject($nebuleInstance, 'BH+BL sans BS',
    'nebule:link/2:0_0>020250101000000/f>' . $nid1);
blt_check_reject($nebuleInstance, 'quatre sections (overflow)',
    $raw . '_xyz');
blt_check_reject($nebuleInstance, 'BH en version 1',
    str_replace('link/2:0', 'link/1:0', $raw));
blt_check_reject($nebuleInstance, 'BH invalide',
    str_replace('nebule:link/2:0', 'xxx', $raw));
blt_check_reject($nebuleInstance, 'BL de plus de 16384 caractères',
    'nebule:link/2:0_0>0/f>' . str_repeat('a', 16380) . '_' . $nid1 . '>00ff');

// RL de 57 NID : section plus longue que LINK_MAX_RL_SIZE (4096).
$rlOversize = '';
for ($i = 0; $i < 57; $i++)
    $rlOversize .= str_repeat(dechex($i), 32) . '.sha2.256>';
$rlOversize = rtrim($rlOversize, '>');
blt_check_reject($nebuleInstance, 'RL de plus de 4096 caractères',
    'nebule:link/2:0_0>020250101000000/f>' . $rlOversize . '_' . $nid1 . '>00ff');

blt_check_reject($nebuleInstance, 'RL avec valeurs vides',
    'nebule:link/2:0_0>020250101000000/x>>' . '_' . $nid1 . '>00ff');

// T4 - Limite linkMaxUIDbyRL : le défaut de configuration est 5, le parse
// accepte 5 NID et en rejette 6. Attention : AGENTS.md annonce un défaut de
// 4, la table de configuration vaut 5 (discordance à arbitrer).
$rl5 = $nid1 . '>' . $nid2 . '>' . $nid3 . '>' . $nid4 . '>' . $nid5;
$bloc5 = new BlocLink($nebuleInstance,
    'nebule:link/2:0_0>020250101000000/f>' . $rl5 . '_' . $nid1 . '>00ff');
nt_check('T4 - parse accepte un RL de 5 NID (défaut linkMaxUIDbyRL)',
    $bloc5->getValidStructure() === true);
$links5 = $bloc5->getLinks();
nt_check('T4 - les 5 NID du RL sont tous parsés',
    count($links5) === 1
    && $links5[0]->getParsed()['bl/rl/nid5'] === $nid5);

$nid6 = str_repeat('66', 32) . '.sha2.256';
$rl6 = $rl5 . '>' . $nid6;
$bloc6 = new BlocLink($nebuleInstance,
    'nebule:link/2:0_0>020250101000000/f>' . $rl6 . '_' . $nid1 . '>00ff');
nt_check('T4 - parse rejette un RL de 6 NID (défaut linkMaxUIDbyRL)',
    $bloc6->getValidStructure() === false);

// T5 - getRaw() rend '' sur un bloc invalide.
$blocBad = new BlocLink($nebuleInstance, 'xxx');
nt_check('T5 - getRaw() rend "" sur un parse invalide',
    $blocBad->getRaw() === '');
nt_check('T5 - getVersion() rend "" sur un parse invalide',
    $blocBad->getVersion() === '');

nt_finish();
