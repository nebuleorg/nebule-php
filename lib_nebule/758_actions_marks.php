<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on marks for links and objects.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsMarks().
 * TODO must be refactored!
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsMarks extends Actions implements ActionsInterface {
    // WARNING: contents of constants for actions must be uniq for all actions classes!
    public const string MARK = 'actmarkobj';
    public const string UNMARK = 'actunmarkobj';
    public const string UNMARK_ALL = 'actunmarkallobj';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les marques d'objets.
     * Détecte chaque action par la présence de son argument d'entrée, puis
     * délègue à la fonction de traitement dédiée.
     */
    public function genericActions(): void {
        if ($this->getHaveInput(self::MARK)) {
            $this->_markObject();
        }
        if ($this->getHaveInput(self::UNMARK)) {
            $this->_unmarkObject();
        }
        if ($this->getHaveInput(self::UNMARK_ALL)) {
            $this->_unmarkAllObjects();
        }
    }
    /**
     * Traite les actions spéciales sur les marques d'objets.
     * Aucune action spéciale.
     */
    public function specialActions(): void {}



    protected string $_actionMarkObject = '';
    /**
     * Marque un objet pour l'application.
     * Lit l'ID de l'objet dans l'argument MARK ; si l'ID est valide,
     * ajoute la marque à la liste de l'application.
     */
    protected function _markObject(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $arg = $this->getFilterInput(self::MARK, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionMarkObject = $arg;

        // Demande de marquage de l'objet.
        $this->_applicationInstance->setMarkObject($this->_actionMarkObject);
    }

    protected string $_actionUnmarkObject = '';
    /**
     * Retire la marque d'un objet pour l'application.
     * Lit l'ID de l'objet dans l'argument UNMARK ; si l'ID est valide,
     * retire la marque de la liste de l'application.
     */
    protected function _unmarkObject(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $arg = $this->getFilterInput(self::UNMARK, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionUnmarkObject = $arg;

        // Demande de démarquage de l'objet.
        $this->_applicationInstance->setUnmarkObject($this->_actionUnmarkObject);
    }

    protected bool $_actionUnmarkAllObjects = false;
    /**
     * Retire les marques de tous les objets de l'application.
     * Détectée par la présence de l'argument UNMARK_ALL.
     */
    protected function _unmarkAllObjects(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // Demande de démarquage de tous les objets.
        $this->_applicationInstance->setUnmarkAllObjects();
    }

}