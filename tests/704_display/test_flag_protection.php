<?php
declare(strict_types=1);

/*
 * Tests du calcul du flag de protection des DisplayObject -
 * lib_nebule/704_display_object.php, 714_display_object_square.php.
 *
 * Le flag de protection est calcule depuis la marque de l'objet
 * (Node::getMarkProtected) au moment du rendu (getHTML), sauf si
 * l'appelant l'a explicitement pose via setFlagProtection() - cas des
 * entites dans module_option. Avant, il restait a sa valeur par defaut
 * faux : un objet protege s'affichait non protege (cas de la vue
 * gallery de ModuleGaleries, qui appelle setEnableFlagProtection(true)
 * sans poser le flag).
 *
 * Couverture :
 *   F1 - DisplayObjectSquare, objet non protege : flag faux ;
 *   F2 - DisplayObjectSquare, objet protege : flag vrai, texte protege ;
 *   F3 - DisplayObject, objet protege : flag vrai (meme helper) ;
 *   F4 - flag force par setFlagProtection : non recalcule au rendu.
 *
 * Execution : php tests/704_display/test_flag_protection.php
 */

namespace Nebule\Application\Flagtest {
    // Charge la librairie avant la declaration des classes de test.
    require_once __DIR__ . '/../harness.php';
    nt_init();

    class Application extends \Nebule\Library\Applications
    {
        public const string APPLICATION_NAME = 'flagtest';
    }

    class Display extends \Nebule\Library\Displays
    {
    }

    class Action extends \Nebule\Library\Actions
    {
    }

    class Translate extends \Nebule\Library\Translates
    {
    }
}

namespace {

    use Nebule\Library\DisplayObject;
    use Nebule\Library\DisplayObjectSquare;
    use Nebule\Library\Entity;
    use Nebule\Library\Node;
    use Nebule\Library\nebule;

    // Environnement web minimal pour _findURL() de l'application.
    $_SERVER['REQUEST_URI'] = '/';

    $nebuleInstance = nt_new_nebule();

    $app = new \Nebule\Application\Flagtest\Application($nebuleInstance);
    $app->setEnvironmentLibrary($nebuleInstance);
    $app->initialisation();

    $entity = new Entity($nebuleInstance, 'new');
    $entity->createNewEntity('rsa.2048');
    $entity->setCreateWrite();
    $entity->setNewPrivateKeyPassword('motdepasse-flag');
    nt_check('entite creee et deverrouillee', $entity->getID() !== '0' && $entity->getIsUnlocked());
    $nebuleInstance->getEntitiesInstance()->setGhostEntity($entity);
    $nebuleInstance->setCurrentEntityInstance($entity);

    $secret = 'Contenu secret pour le test du flag de protection. ' . str_repeat('nebule ', 20);
    $node = new Node($nebuleInstance, '0');
    nt_check('objet cree', $node->setContent($secret) && $node->write());
    $oid = $node->getID();

    /**
     * Rend un carre objet avec flags actives et retourne l'etat interne du
     * flag de protection apres getHTML : [flag, texte, html].
     */
    $render = function (Node $node, ?bool $forced = null): array {
        global $app;
        $square = new DisplayObjectSquare($app);
        $square->setNID($node);
        $square->setEnableFlags(true);
        $square->setEnableFlagProtection(true);
        if ($forced !== null) {
            $square->setFlagProtection($forced);
        }
        $html = $square->getHTML();
        $flag = new \ReflectionProperty(DisplayObject::class, '_flagProtection');
        $flag->setAccessible(true);
        $text = new \ReflectionProperty(DisplayObject::class, '_flagProtectionText');
        $text->setAccessible(true);
        return array($flag->getValue($square), $text->getValue($square), $html);
    };

    // F1 - Objet non protege : flag faux.
    list($flag, $text, $html) = $render(new Node($nebuleInstance, $oid));
    nt_check('F1 - HTML rendu pour un objet', $html !== '');
    nt_check('F1 - objet non protege, flag faux', $flag === false);
    nt_check('F1 - texte du flag non protege', $text === '::display:object:flag:unprotected');

    // Protection de l'objet.
    $node = new Node($nebuleInstance, $oid);
    nt_check('protection posee', $node->setProtected() === true);
    $node = new Node($nebuleInstance, $oid);
    nt_check('marque protege lue', $node->getMarkProtected() === true);

    // F2 - Objet protege : flag calcule au rendu.
    list($flag, $text, $html) = $render(new Node($nebuleInstance, $oid));
    nt_check('F2 - HTML rendu pour un objet protege', $html !== '');
    nt_check('F2 - objet protege, flag vrai', $flag === true);
    nt_check('F2 - texte du flag protege', $text === '::display:object:flag:protected');

    // F3 - DisplayObject (classe parente) : meme calcul.
    $instance = new DisplayObject($app);
    $instance->setNID(new Node($nebuleInstance, $oid));
    $instance->setEnableFlags(true);
    $instance->setEnableFlagProtection(true);
    $html = $instance->getHTML();
    $flagProp = new \ReflectionProperty(DisplayObject::class, '_flagProtection');
    $flagProp->setAccessible(true);
    nt_check('F3 - DisplayObject, objet protege, flag vrai', $flagProp->getValue($instance) === true);

    // F4 - Flag force par l'appelant : non recalcule au rendu.
    list($flag, $text, $html) = $render(new Node($nebuleInstance, $oid), false);
    nt_check('F4 - flag force faux, non recalcule', $flag === false);
    nt_check('F4 - texte du flag force non protege', $text === '::display:object:flag:unprotected');

    nt_finish();
}
