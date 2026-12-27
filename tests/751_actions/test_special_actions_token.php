<?php
declare(strict_types=1);

/*
 * Tests du contrôle anti-rejeu du dispatch des actions spéciales - lib_nebule/751_actions.php
 *
 * Actions::specialActions() refuse toutes les actions spéciales si un ticket
 * d'action (argument t, Tokenize) est présent dans l'URL mais invalide :
 * inconnu ou déjà consommé, c'est un rejeu (typiquement un rafraîchissement
 * de page rejouant une URL d'action). Sans ticket, les actions spéciales
 * restent permises selon leurs propres droits : les appels sans session,
 * comme la réplication inter-instances, ne doivent pas être cassés.
 *
 * Le parse réel de l'argument t par Tokenize n'est pas rejouable ici : en
 * CLI, filter_has_var/filter_input ne lisent pas un $_GET posé à la main.
 * Le test cible donc le garde-fou du dispatch : la présence du ticket est
 * simulée par une surcharge de getHaveInput() et l'état du ticket par un
 * Tokenize factice injecté dans l'instance d'actions. L'observable est le
 * fichier debug de l'instance jetable : le refus tracé (e7a9c2f4) et le
 * dispatch vers la sous-classe des liens (435ee7f6) s'y retrouvent.
 *
 * Exécution : php tests/751_actions/test_special_actions_token.php
 */

require_once __DIR__ . '/../harness.php';

nt_init();

use Nebule\Library\Actions;
use Nebule\Library\nebule;
use Nebule\Library\References;
use Nebule\Library\Tokenize;

/** Simule la présence de l'argument t dans l'URL pour le garde-fou du dispatch. */
class TestActions extends Actions
{
    public bool $haveToken = false;

    public function getHaveInput(string $name): bool
    {
        if ($name === References::COMMAND_TOKEN) {
            return $this->haveToken;
        }
        return parent::getHaveInput($name);
    }
}

/** Simule l'état du ticket d'action analysé à l'initialisation. */
class TestTokenize extends Tokenize
{
    public bool $valid = false;

    public function checkActionToken(): bool
    {
        return $this->valid;
    }
}

/**
 * Fabrique une instance nebule neuve et un dispatch d'actions complet avec
 * ses sous-classes instanciées, puis lui injecte le Tokenize factice.
 *
 * @return array [nebule, TestActions, TestTokenize]
 */
function sat_new_actions(): array
{
    $nebuleInstance = nt_new_nebule();
    $actions = new TestActions($nebuleInstance);
    $actions->setEnvironmentLibrary($nebuleInstance);
    $actions->initialisation();
    $tokenize = new TestTokenize($nebuleInstance);
    $tokenize->setEnvironmentLibrary($nebuleInstance);
    $property = new \ReflectionProperty(Actions::class, '_tokenizeInstance');
    $property->setAccessible(true);
    $property->setValue($actions, $tokenize);
    return array($nebuleInstance, $actions, $tokenize);
}

/**
 * Rend la taille courante du fichier debug de l'instance jetable.
 */
function sat_logs_offset(): int
{
    $file = $GLOBALS['NT']['tmpInstanceDir'] . '/o/debug';
    if (!is_file($file)) {
        return 0;
    }
    return (int)filesize($file);
}

/**
 * Rend les lignes de log ajoutées au fichier debug depuis un décalage donné.
 */
function sat_logs_since(int $offset): string
{
    $file = $GLOBALS['NT']['tmpInstanceDir'] . '/o/debug';
    if (!is_file($file)) {
        return '';
    }
    $content = (string)file_get_contents($file, false, null, $offset);
    return $content === false ? '' : $content;
}

/** Marqueur de log : dispatch vers la sous-classe des actions sur les liens. */
const SAT_LOG_DISPATCH_LINKS = '435ee7f6';
/** Marqueur de log : refus des actions spéciales sur ticket invalide ou rejeté. */
const SAT_LOG_REFUSED = 'e7a9c2f4';

/**
 * Exécute un scénario : dispatch des actions spéciales avec une présence et
 * un état de ticket donnés, puis vérifie le refus et le dispatch dans les logs.
 */
function sat_scenario(string $label, bool $haveToken, bool $validToken): void
{
    list($nebuleInstance, $actions, $tokenize) = sat_new_actions();
    $actions->haveToken = $haveToken;
    $tokenize->valid = $validToken;
    $offset = sat_logs_offset();
    $actions->specialActions();
    $logs = sat_logs_since($offset);
    $refused = str_contains($logs, SAT_LOG_REFUSED);
    $dispatched = str_contains($logs, SAT_LOG_DISPATCH_LINKS);
    if ($haveToken && !$validToken) {
        nt_check($label . ' - le rejeu est tracé comme refus', $refused);
        nt_check($label . ' - aucune action spéciale n\'est dispatchée', !$dispatched);
    } else {
        nt_check($label . ' - les actions spéciales sont dispatchées', $dispatched);
        nt_check($label . ' - aucun refus', !$refused);
    }
}

// -------------------------------------------------------------------------------------------

// T1 - Aucun ticket dans l'URL : les actions spéciales sont dispatchées.
sat_scenario('T1 - sans ticket', false, false);

// T2 - Ticket présent et valide : les actions spéciales sont dispatchées.
sat_scenario('T2 - ticket valide', true, true);

// T3 - Rejeu : ticket présent mais déjà consommé, comme un rafraîchissement de page.
sat_scenario('T3 - ticket rejoué', true, false);

// T4 - Ticket présent mais inconnu de la session.
sat_scenario('T4 - ticket inconnu', true, false);

// T5 - Sans ticket après des scénarios de rejeu : le chemin public reste ouvert.
sat_scenario('T5 - sans ticket après rejeu', false, false);

// -------------------------------------------------------------------------------------------

nt_finish();
