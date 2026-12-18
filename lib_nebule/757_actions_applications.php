<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on applications.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsApplications().
 * TODO must be refactored!
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsApplications extends Actions implements ActionsInterface {
    // WARNING: contents of constants for actions must be uniq for all actions classes!
    public const string SYNCHRONIZE = 'actsynapp';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les applications.
     * Détecte la synchronisation d'une application par la présence de
     * l'argument SYNCHRONIZE et délègue à la fonction de traitement dédiée.
     */
    public function genericActions(): void {
        if ($this->getHaveInput(self::SYNCHRONIZE)) {
            $this->_synchronizeApplication();
        }
    }
    /**
     * Traite les actions spéciales sur les applications.
     * Aucune action spéciale.
     */
    public function specialActions(): void {}



    protected ?Node $_actionSynchronizeApplicationInstance = null;
    public function getSynchronizeApplicationInstance(): ?Node
    {
        return $this->_actionSynchronizeApplicationInstance;
    }
    /**
     * Synchronise une application : ses liens, puis les liens et objets liés.
     * Lit l'ID de l'application dans l'argument SYNCHRONIZE ; si l'ID est
     * valide, synchronise l'objet et tous les objets des liens le référençant.
     * Nécessite l'option groupée GroupSynchronizeApplication et le droit
     * permitPublicSynchronizeApplication ou une entité déverrouillée.
     */
    protected function _synchronizeApplication(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeApplication')
            || !($this->_configurationInstance->getOptionAsBoolean('permitPublicSynchronizeApplication')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            return;
        }

        $arg = $this->getFilterInput(self::SYNCHRONIZE, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionSynchronizeApplicationInstance = $this->_cacheInstance->newNodeByType($arg);

        echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNOBJ') . $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeApplicationInstance);

        // Synchronisation des liens (l'objet est forcément présent).
        $this->_actionSynchronizeApplicationInstance->syncLinks();

        // Liste des liens l pour l'entité en NID1.
        $links = $this->_actionSynchronizeApplicationInstance->getLinksOnFields('', '', 'l', $this->_actionSynchronizeApplicationInstance->getID(), '', '');
        // Synchronise l'objet NID2.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        // Liste des liens l pour l'entité en NID2.
        $links = $this->_actionSynchronizeApplicationInstance->getLinksOnFields('', '', 'l', '', $this->_actionSynchronizeApplicationInstance->getID(), '');
        // Synchronise l'objet NID1.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid1']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        unset($links, $link, $object);
    }
}