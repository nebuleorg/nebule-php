<?php
declare(strict_types=1);
namespace Nebule\Application\Modules;
use Nebule\Library\nebule;
use Nebule\Library\References;
use Nebule\Library\Metrology;
use Nebule\Library\Applications;
use Nebule\Library\Displays;
use Nebule\Library\Actions;
use Nebule\Library\Translates;
use Nebule\Library\ModuleInterface;
use Nebule\Library\Module;
use Nebule\Library\ModelModuleHelp;
use Nebule\Library\ModuleTranslates;

/**
 * Ce module permet de téléverser des liens et des objets.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleUpload extends Module {
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'upload';
    public const string MODULE_DEFAULT_VIEW = 'desc';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020261220';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = 'GNU GPL v3 2024-2026';
    public const string MODULE_LOGO = '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array('desc', 'link', 'linkparts', 'linksfile', 'object');
    public const array MODULE_REGISTERED_ICONS = array(
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 0 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 1 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 2 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 3 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 4 : Objet.
    );
    public const array MODULE_APP_TITLE_LIST = array();
    public const array MODULE_APP_ICON_LIST = array();
    public const array MODULE_APP_DESC_LIST = array();
    public const array MODULE_APP_VIEW_LIST = array();

    private const array LIST_REQUEST_TYPES = array('l', 'f', 'u', 'd', 'e', 'c', 'k', 's', 'x');

    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
        return array();
    }


    public function displayModule(): void {
        $this->_metrologyInstance->addLog('display upload', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'd5c2f3b1');
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();

        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[1]:
                $this->_displayUploadLink();
                $this->_displayUploadLinkResult();
                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayUploadLinkParts();
                $this->_displayUploadLinkPartsResult();
                break;
            case $this::MODULE_REGISTERED_VIEWS[3]:
                $this->_displayUploadLinksFile();
                $this->_displayUploadLinksFileResult();
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_displayUploadObject();
                $this->_displayUploadObjectResult();
                break;
            default:
                $this->_displayDesc();
                break;
        }
    }

    public function displayModuleInline(): void {
        // Nothing
    }


    /**
     * Affiche la vue de description : état de sécurité et de l'entité, et
     * boutons vers les vues de téléversement permises.
     */
    private function _displayDesc(): void {
        $this->_metrologyInstance->addLog('display desc', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'b9d6f0a1');
        $this->_displaySimpleTitle('::INFO');

        $permitLink = $this->_getPermitLink();
        $permitLinkParts = $this->_getPermitLinkParts();
        $permitLinksFile = $this->_getPermitLinksFile();
        $permitObjectUnlocked = $this->_getPermitObjectUnlocked();
        $permitObjectOnLinks = $this->_getPermitObjectOnLinks();
        $permitSomething = $permitLink || $permitLinkParts || $permitLinksFile || $permitObjectUnlocked || $permitObjectOnLinks;

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $this->_displayAddSecurity($instanceList);
        $this->_addBlankLine($instanceList);
        $this->_displayAddEntityState($instanceList);

        if (!$permitSomething) {
            $this->_displayAddOptionsStates($instanceList);
            $this->_addInfo($instanceList, '::err_NotPermit', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Final result of conditions');
        } else {
            $this->_addBlankLine($instanceList);
            if ($permitLink) {
                $this->_displayAddButton($instanceList, '::UploadLink', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]));
            }
            if ($permitLinkParts) {
                $this->_displayAddButton($instanceList, '::UploadLinkParts', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[2]));
            }
            if ($permitLinksFile) {
                $this->_displayAddButton($instanceList, '::UploadLinksFile', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[3]));
            }
            if ($permitObjectUnlocked || $permitObjectOnLinks) {
                $this->_displayAddButton($instanceList, '::UploadObject', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[4]));
            }
        }
        $instanceList->setOnePerLine();
        $instanceList->display();
    }


    /**
     * Retourne si le téléversement d'un lien d'un seul tenant est permis.
     * Nécessite les options du groupe GroupUploadLink et soit une option
     * publique, soit une entité déverrouillée.
     *
     * @return boolean
     */
    private function _getPermitLink(): bool {
        return $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            && ($this->_getPermitPublicLink() || $this->_unlocked);
    }

    /**
     * Retourne si le téléversement d'un lien morceau par morceau est permis.
     * Nécessite une entité déverrouillée, les options du groupe GroupCreateLink
     * et celles du groupe GroupUploadLink, dont permitUploadLink.
     *
     * @return boolean
     */
    private function _getPermitLinkParts(): bool {
        return $this->_unlocked
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink');
    }

    /**
     * Retourne si le téléversement d'un fichier de liens est permis.
     * Nécessite les options du groupe GroupUploadFileLinks et soit une option
     * publique, soit une entité déverrouillée.
     *
     * @return boolean
     */
    private function _getPermitLinksFile(): bool {
        return $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFileLinks')
            && ($this->_getPermitPublicLink() || $this->_unlocked);
    }

    /**
     * Retourne si le téléversement d'un objet avec une entité déverrouillée
     * est permis. Nécessite les options du groupe GroupUploadFile.
     *
     * @return boolean
     */
    private function _getPermitObjectUnlocked(): bool {
        return $this->_unlocked
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFile');
    }

    /**
     * Retourne si le téléversement d'un objet sans entité déverrouillée est
     * permis. Nécessite les options du groupe GroupUploadFileOnLinks.
     *
     * @return boolean
     */
    private function _getPermitObjectOnLinks(): bool {
        return !$this->_unlocked
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFileOnLinks');
    }

    /**
     * Retourne si une option publique de téléversement de liens est permise.
     *
     * @return boolean
     */
    private function _getPermitPublicLink(): bool {
        return $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
            || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink');
    }

    /**
     * Retourne l'URL d'une vue du module.
     *
     * @param string $view Nom de la vue, parmi MODULE_REGISTERED_VIEWS.
     * @return string
     */
    private function _getViewURL(string $view): string {
        return '/?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $view;
    }

    /**
     * Retourne l'URL d'action d'un formulaire de téléversement d'une vue.
     * Conserve le token d'action, l'application et la vue, afin que le
     * résultat du téléversement soit affiché sur sa propre vue.
     *
     * @param string $view Nom de la vue, parmi MODULE_REGISTERED_VIEWS.
     * @return string
     */
    private function _getActionURL(string $view): string {
        return '?' . References::COMMAND_TOKEN . '=' . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenValue()
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $view;
    }

    /**
     * Affiche la vue de téléversement d'un lien d'un seul tenant.
     * Le lien est donné sous sa forme complète. Avec une entité déverrouillée,
     * un lien signé et vérifiable est écrit tel quel, un lien non signé ou non
     * vérifiable est signé par l'entité. Sans entité déverrouillée, seuls les
     * liens pré-signés sont acceptés selon les options publiques.
     */
    private function _displayUploadLink(): void {
        $this->_metrologyInstance->addLog('display upload link', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a8f6d2e4');
        $this->_displaySimpleTitle('::UploadLink');

        if (!$this->_getPermitLink()) {
            $this->_displayNotPermitWithReturn();
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($this->_unlocked) {
            $this->_addInfo($instanceList, '::info_UnsignedLinkSigned', \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')) {
            $this->_addInfo($instanceList, '::info_OnlySignedLinks', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        } else {
            $this->_addInfo($instanceList, '::info_OnlyLinksFromCodeMaster', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        }
        $instanceList->setOnePerLine();
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_STRING,
            \Nebule\Library\ActionsLinks::SIGN1, '::RequestLink', '', array(),
            $this->_getActionURL($this::MODULE_REGISTERED_VIEWS[1]));
        if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
            && $this->_configurationInstance->getOptionAsBoolean('defaultObfuscateLinks')
        ) {
            $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_BOOLEAN,
                \Nebule\Library\ActionsLinks::SIGN1_OBFUSCATE, '::Obfuscate', 'y');
        }
        $this->_addQuerySubmit($instanceList);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setOnePerLine();
        $instanceList->display();
        $this->_displayReturnButton();
    }

    /**
     * Affiche la vue de téléversement d'un lien morceau par morceau.
     * La requête et les NID sont donnés séparément, puis le lien est signé
     * par l'entité déverrouillée. Nécessite une entité déverrouillée.
     */
    private function _displayUploadLinkParts(): void {
        $this->_metrologyInstance->addLog('display upload link parts', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '3b9c1f7d');
        $this->_displaySimpleTitle('::UploadLinkParts');

        if (!$this->_getPermitLinkParts()) {
            $this->_displayNotPermitWithReturn();
            return;
        }

        $listReq = array();
        foreach (self::LIST_REQUEST_TYPES as $req) {
            $listReq[$req] = $req . ' : ' . $this->getTranslate('::req_' . $req);
        }
        $maxNID = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
        if ($maxNID < 1) {
            $maxNID = 1;
        }
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_SELECT,
            \Nebule\Library\ActionsLinks::SIGN_RL_REQ, '::RequestType', '', $listReq,
            $this->_getActionURL($this::MODULE_REGISTERED_VIEWS[2]),
            \Nebule\Library\ActionsLinks::SIGN_RL, 'y');
        for ($i = 1; $i <= $maxNID; $i++) {
            $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_STRING,
                \Nebule\Library\ActionsLinks::SIGN_RL_NID . $i,
                $this->getTranslate('::RequestNID') . $i . ' :');
        }
        if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
            && $this->_configurationInstance->getOptionAsBoolean('defaultObfuscateLinks')
        ) {
            $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_BOOLEAN,
                \Nebule\Library\ActionsLinks::SIGN_RL_OBFUSCATE, '::Obfuscate', 'y');
        }
        $this->_addQuerySubmit($instanceList);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setOnePerLine();
        $instanceList->display();
        $this->_displayReturnButton();
    }

    /**
     * Affiche la vue de téléversement d'un fichier de liens.
     * Les blocs de liens pré-signés sont acceptés selon les options publiques,
     * et les liens non signés sont signés par l'entité déverrouillée.
     */
    private function _displayUploadLinksFile(): void {
        $this->_metrologyInstance->addLog('display upload links file', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'c2e4f6a8');
        $this->_displaySimpleTitle('::UploadLinksFile');

        if (!$this->_getPermitLinksFile()) {
            $this->_displayNotPermitWithReturn();
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($this->_unlocked) {
            $this->_addInfo($instanceList, '::info_UnsignedLinksSigned', \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')) {
            $this->_addInfo($instanceList, '::info_OnlySignedLinks', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        } else {
            $this->_addInfo($instanceList, '::info_OnlyLinksFromCodeMaster', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        }
        $instanceList->setOnePerLine();
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_FILE,
            \Nebule\Library\ActionsLinks::UPLOAD_FILE_LINKS, '::LinksFileLabel', '', array(),
            $this->_getActionURL($this::MODULE_REGISTERED_VIEWS[3]),
            'MAX_FILE_SIZE', (string)$this->_configurationInstance->getOptionUntyped('ioReadMaxData'));
        $this->_addQuerySubmit($instanceList);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setOnePerLine();
        $instanceList->display();
        $this->_displayReturnButton();
    }

    /**
     * Affiche la vue de téléversement d'un objet.
     * Avec une entité déverrouillée, l'objet est créé avec ses liens de type,
     * nom et suffixe. Sans entité déverrouillée, l'objet n'est accepté que si
     * des liens le référencent déjà, sur permis de l'option
     * permitUploadObjectOnLinks.
     */
    private function _displayUploadObject(): void {
        $this->_metrologyInstance->addLog('display upload object', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'e5a7c3d9');
        $this->_displaySimpleTitle('::UploadObject');

        $permitObjectUnlocked = $this->_getPermitObjectUnlocked();
        $permitObjectOnLinks = $this->_getPermitObjectOnLinks();
        if (!$permitObjectUnlocked && !$permitObjectOnLinks) {
            $this->_displayNotPermitWithReturn();
            return;
        }

        if (!$permitObjectUnlocked) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_addInfo($instanceList, '::info_ObjectOnLinksOnly', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addQueryField($instanceList, \Nebule\Library\DisplayQuery::QUERY_FILE,
            \Nebule\Library\ActionsObjects::UPLOAD_FILE, '::ObjectLabel', '', array(),
            $this->_getActionURL($this::MODULE_REGISTERED_VIEWS[4]),
            'MAX_FILE_SIZE', (string)$this->_configurationInstance->getOptionUntyped('ioReadMaxUpload'));
        $this->_addQuerySubmit($instanceList);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setOnePerLine();
        $instanceList->display();
        $this->_displayReturnButton();
    }


    /**
     * Affiche un message d'interdiction avec un bouton de retour à la vue de
     * description.
     *
     * @return void
     */
    private function _displayNotPermitWithReturn(): void {
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, '::err_NotPermit', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
        $this->_displayAddButton($instanceList, '::return', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[0]));
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Affiche un bouton de retour à la vue de description.
     *
     * @return void
     */
    private function _displayReturnButton(): void {
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_displayAddButton($instanceList, '::return', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK, $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[0]));
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Ajoute un bouton à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                     $message      Message ou clef de traduction.
     * @param string                     $type         Type d'icône du bouton.
     * @param string                     $link         URL cible du bouton.
     * @param string                     $title        Titre de l'icône, vide pour aucun.
     * @return void
     */
    private function _displayAddButton(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $link, string $title = ''): void {
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage($message);
        $instance->setSocial('all');
        $instance->setType($type);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setLink($link);
        if ($title !== '') {
            $instance->setIconText($title);
        }
        $instanceList->addItem($instance);
    }


    /**
     * Affiche l'état verrouillé ou déverrouillé de l'entité connectée.
     *
     * @param \Nebule\Library\DisplayList $instanceList
     * @return void
     */
    private function _displayAddEntityState(\Nebule\Library\DisplayList $instanceList): void {
        if ($this->_unlocked) {
            $this->_addInfo($instanceList, '::EntityUnlocked', \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Entity');
        } else {
            $this->_addInfo($instanceList, '::EntityLocked', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN, 'Entity');
        }
    }

    /**
     * Affiche l'état des options de configuration liées au téléversement.
     * N'est utilisé que lorsque aucun téléversement n'est permis, pour aider à
     * comprendre quelle option bloque.
     *
     * @param \Nebule\Library\DisplayList $instanceList
     * @return void
     */
    private function _displayAddOptionsStates(\Nebule\Library\DisplayList $instanceList): void {
        foreach (array(
                     'permitWrite',
                     'permitWriteLink',
                     'permitUploadLink',
                     'permitPublicUploadLink',
                     'permitPublicUploadCodeAuthoritiesLink',
                     'permitWriteObject',
                     'permitUploadObject',
                     'permitUploadObjectOnLinks',
                 ) as $option) {
            if ($this->_configurationInstance->getOptionAsBoolean($option)) {
                $this->_addInfo($instanceList, "$option true", \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Option');
            } else {
                $this->_addInfo($instanceList, "$option false", \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Option');
            }
        }
    }

    /**
     * Affiche le résultat du téléversement d'un lien d'un seul tenant.
     * Ne montre un résultat que si une action de signature a été demandée.
     *
     * @return void
     */
    private function _displayUploadLinkResult(): void {
        $instanceActionsLinks = $this->_applicationInstance->getActionInstance()->getInstanceActionsLinks();
        if ($instanceActionsLinks == null || !$instanceActionsLinks->getSignLinkDone()) {
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($instanceActionsLinks->getSignLinkError()) {
            $this->_addInfo($instanceList, '::err_UploadLink', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Link');
        } else {
            $this->_addInfo($instanceList, '::UploadedLinkOK', \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Link');
        }
        $this->_displaySimpleTitle('::UploadResult');
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Affiche le résultat du téléversement d'un lien morceau par morceau.
     * Ne montre un résultat que si une action de signature a été demandée.
     *
     * @return void
     */
    private function _displayUploadLinkPartsResult(): void {
        $instanceActionsLinks = $this->_applicationInstance->getActionInstance()->getInstanceActionsLinks();
        if ($instanceActionsLinks == null || !$instanceActionsLinks->getSignLinkDone()) {
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($instanceActionsLinks->getSignLinkError()) {
            $this->_addInfo($instanceList, '::err_UploadLink', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Link parts');
        } else {
            $this->_addInfo($instanceList, '::UploadedLinkPartsOK', \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Link parts');
        }
        $this->_displaySimpleTitle('::UploadResult');
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Affiche le résultat du téléversement d'un fichier de liens.
     * Ne montre un résultat que si un fichier a été transmis.
     *
     * @return void
     */
    private function _displayUploadLinksFileResult(): void {
        $instanceActionsLinks = $this->_applicationInstance->getActionInstance()->getInstanceActionsLinks();
        if ($instanceActionsLinks == null || !$instanceActionsLinks->getUploadFileSignedLinks()) {
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($instanceActionsLinks->getUploadFileLinksError()) {
            $this->_addInfo($instanceList, $instanceActionsLinks->getUploadFileLinksErrorMessage(), \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Links file');
        } else {
            $this->_addInfo($instanceList, '::UploadedLinksFileOK', \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Links file');
        }
        $this->_addInfo($instanceList,
            $this->getTranslate('::LinksFileWritten') . ' : '
                . $instanceActionsLinks->getUploadFileLinksWritten() . '/' . $instanceActionsLinks->getUploadFileLinksRead(),
            \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION, 'Links file');
        $this->_displaySimpleTitle('::UploadResult');
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Affiche le résultat du téléversement d'un objet.
     * Ne montre un résultat que si un fichier a été transmis.
     *
     * @return void
     */
    private function _displayUploadObjectResult(): void {
        $instanceActionsObjects = $this->_applicationInstance->getActionInstance()->getInstanceActionsObjects();
        if ($instanceActionsObjects == null || !$instanceActionsObjects->getUploadObject()) {
            return;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($instanceActionsObjects->getUploadObjectError()) {
            $this->_addInfo($instanceList, $instanceActionsObjects->getUploadObjectErrorMessage(), \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, 'Object');
        } else {
            $this->_addInfo($instanceList, $this->getTranslate('::UploadedObjectOK') . ' ' . $instanceActionsObjects->getUploadObjectID(), \Nebule\Library\DisplayItemIconMessage::TYPE_OK, 'Object');
        }
        $this->_displaySimpleTitle('::UploadResult');
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Ajoute une bulle de requête de formulaire à une liste d'affichage.
     * La bulle porte un champ de saisie ou de sélection. Si $link est donné,
     * la bulle ouvre le formulaire avec cette URL d'action et peut porter un
     * champ caché ; sinon elle est un champ au milieu du formulaire.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                      $type         Type de requête, parmi les DisplayQuery::QUERY_*.
     * @param string                      $name         Nom de l'argument d'entrée du champ.
     * @param string                      $label        Clef de traduction du libellé du champ.
     * @param string                      $value        Valeur du champ, vide pour aucun.
     * @param array                       $selectList   Liste de sélection, vide pour aucun champ select.
     * @param string                      $link         URL d'action du formulaire, vide pour un champ sans ouverture.
     * @param string                      $hiddenName   Nom d'un champ caché porté par la bulle, vide pour aucun.
     * @param string                      $hiddenValue  Valeur du champ caché.
     * @return void
     */
    private function _addQueryField(\Nebule\Library\DisplayList $instanceList, string $type, string $name, string $label, string $value = '', array $selectList = array(), string $link = '', string $hiddenName = '', string $hiddenValue = ''): void {
        $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
        $instance->setType($type);
        $instance->setInputName($name);
        $instance->setInputValue($value);
        $instance->setIconText($label);
        if ($type == \Nebule\Library\DisplayQuery::QUERY_BOOLEAN) {
            $instance->setMessage($label);
        }
        if (sizeof($selectList) > 0) {
            $instance->setSelectList($selectList);
        }
        if ($hiddenName != '') {
            $instance->setHiddenInput1($hiddenName, $hiddenValue);
        }
        if ($link != '') {
            $instance->setLink($link);
        }
        $instance->setWithFormOpen($link != '');
        $instance->setWithFormClose(false);
        $instance->setWithSubmit(false);
        $instanceList->addItem($instance);
    }

    /**
     * Ajoute une bulle de bouton d'envoi de formulaire à une liste
     * d'affichage. La bulle ferme le formulaire ouvert par _addQueryField().
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @return void
     */
    private function _addQuerySubmit(\Nebule\Library\DisplayList $instanceList): void {
        $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
        $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
        $instance->setMessage('::Submit');
        $instance->setIconText('::confirm');
        $instance->setWithFormOpen(false);
        $instance->setWithFormClose(true);
        $instance->setWithSubmit(true);
        $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
        $instanceList->addItem($instance);
    }

    /**
     * Ajoute un message d'information à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                     $message       Message ou clef de traduction.
     * @param string                     $type          Type d'icône du message.
     * @param string                     $title         Titre de l'icône, vide pour aucun.
     * @return void
     */
    private function _addInfo(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $title = ''): void {
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        if (str_starts_with($message, '::')) {
            $instance->setMessage($message);
        } else {
            $instance->setBrutMessage($message);
        }
        $instance->setSocial('all');
        $instance->setType($type);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        if ($title !== '') {
            $instance->setIconText($title);
        }
        $instanceList->addItem($instance);
    }

    /**
     * Ajoute l'encart de sécurité à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @return void
     */
    private function _displayAddSecurity(\Nebule\Library\DisplayList $instanceList): void {
        $instance = new \Nebule\Library\DisplaySecurity($this->_applicationInstance);
        $instance->setSocial('all');
        $instance->setDisplayOK(true);
        $instance->setDisplayFull(false);
        $instanceList->addItem($instance);
    }

    /**
     * Ajoute une ligne vide à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @return void
     */
    private function _addBlankLine(\Nebule\Library\DisplayList $instanceList): void {
        $instance = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
        $instanceList->addItem($instance);
    }

    public CONST array TRANSLATE_TABLE = [
        'fr-fr' => [
            '::ModuleName' => 'Module de téléversement',
            '::MenuName' => 'Téléversement',
            '::ModuleDescription' => "Module de téléversement de liens et d'objets",
            '::ModuleHelp' => "Ce module permet de téléverser des liens et des objets selon la configuration de l'instance.",
            '::info_OnlySignedLinks' => 'Uniquement des liens signés !',
            '::info_UnsignedLinkSigned' => "Un lien non signé ou non vérifiable sera signé par l'entité déverrouillée.",
            '::info_OnlyLinksFromCodeMaster' => 'Uniquement les liens signés du maître du code !',
            '::info_ObjectOnLinksOnly' => "Sans entité déverrouillée, l'objet n'est accepté que si des liens le référencent déjà !",
            '::info_UnsignedLinksSigned' => "Les liens non signés du fichier seront signés par l'entité déverrouillée.",
            '::err_NotPermit' => 'Non autorisé !',
            '::UploadLink' => "Téléversement d'un lien d'un seul tenant",
            '::UploadLinkParts' => "Téléversement d'un lien morceau par morceau",
            '::UploadLinksFile' => "Téléversement d'un fichier de liens",
            '::UploadObject' => "Téléversement d'un objet",
            '::UploadResult' => 'Résultat du téléversement',
            '::RequestLink' => 'Lien :',
            '::LinksFileLabel' => 'Fichier de liens :',
            '::ObjectLabel' => 'Objet :',
            '::confirm' => 'confirmer',
            '::RequestType' => 'Requête :',
            '::RequestNID' => 'NID',
            '::Obfuscate' => 'Dissimuler :',
            '::Submit' => 'Téléverser',
            '::EntityUnlocked' => 'Entité déverrouillée',
            '::EntityLocked' => 'Entité verrouillée',
            '::UploadedLinkOK' => 'Lien téléversé !',
            '::UploadedLinkPartsOK' => 'Lien créé et signé !',
            '::UploadedLinksFileOK' => 'Fichier de liens téléversé !',
            '::LinksFileWritten' => 'liens écrits',
            '::UploadedObjectOK' => 'Objet téléversé !',
            '::err_UploadLink' => "Échec du téléversement du lien !",
            '::req_l' => 'lien',
            '::req_f' => 'dérivation',
            '::req_u' => 'mise à jour',
            '::req_d' => 'suppression',
            '::req_e' => 'équivalence',
            '::req_c' => 'dissimulation',
            '::req_k' => 'chiffrement',
            '::req_s' => 'subdivision',
            '::req_x' => 'suppression de lien',
        ],
        'en-en' => [
            '::ModuleName' => 'Upload module',
            '::MenuName' => 'Upload',
            '::ModuleDescription' => 'Links and objects upload module',
            '::ModuleHelp' => 'This module permit to upload links and objects depending on the instance configuration.',
            '::info_OnlySignedLinks' => 'Only signed links!',
            '::info_UnsignedLinkSigned' => 'An unsigned or unverifiable link will be signed by the unlocked entity.',
            '::info_OnlyLinksFromCodeMaster' => 'Only links signed by the code master!',
            '::info_ObjectOnLinksOnly' => 'Without an unlocked entity, the object is accepted only if links already reference it!',
            '::info_UnsignedLinksSigned' => 'Unsigned links from the file will be signed by the unlocked entity.',
            '::err_NotPermit' => 'Not authorized!',
            '::UploadLink' => 'One link upload',
            '::UploadLinkParts' => 'Link upload piece by piece',
            '::UploadLinksFile' => "Links' file upload",
            '::UploadObject' => 'Object upload',
            '::UploadResult' => 'Upload result',
            '::RequestLink' => 'Link:',
            '::LinksFileLabel' => 'Links file:',
            '::ObjectLabel' => 'Object:',
            '::confirm' => 'confirm',
            '::RequestType' => 'Request:',
            '::RequestNID' => 'NID',
            '::Obfuscate' => 'Obfuscate:',
            '::Submit' => 'Upload',
            '::EntityUnlocked' => 'Entity unlocked',
            '::EntityLocked' => 'Entity locked',
            '::UploadedLinkOK' => 'Link uploaded!',
            '::UploadedLinkPartsOK' => 'Link created and signed!',
            '::UploadedLinksFileOK' => 'Links file uploaded!',
            '::LinksFileWritten' => 'links written',
            '::UploadedObjectOK' => 'Object uploaded!',
            '::err_UploadLink' => 'Link upload failed!',
            '::req_l' => 'link',
            '::req_f' => 'fork',
            '::req_u' => 'update',
            '::req_d' => 'delete',
            '::req_e' => 'equivalent',
            '::req_c' => 'concealed',
            '::req_k' => 'encrypted',
            '::req_s' => 'subdivision',
            '::req_x' => 'delete link',
        ],
        'es-co' => [
            '::ModuleName' => 'Módulo de subida',
            '::MenuName' => 'Subida',
            '::ModuleDescription' => 'Módulo de subida de enlaces y objetos',
            '::ModuleHelp' => 'Este módulo permite subir enlaces y objetos según la configuración de la instancia.',
            '::info_OnlySignedLinks' => 'Only signed links!',
            '::info_UnsignedLinkSigned' => 'An unsigned or unverifiable link will be signed by the unlocked entity.',
            '::info_OnlyLinksFromCodeMaster' => 'Only links signed by the code master!',
            '::info_ObjectOnLinksOnly' => 'Without an unlocked entity, the object is accepted only if links already reference it!',
            '::info_UnsignedLinksSigned' => 'Unsigned links from the file will be signed by the unlocked entity.',
            '::err_NotPermit' => 'Not authorized!',
            '::UploadLink' => 'Subida de un enlace entero',
            '::UploadLinkParts' => 'Subida de un enlace por trozos',
            '::UploadLinksFile' => 'Subida de un archivo de enlaces',
            '::UploadObject' => 'Subida de un objeto',
            '::UploadResult' => 'Resultado de la subida',
            '::RequestLink' => 'Enlace:',
            '::LinksFileLabel' => 'Archivo de enlaces:',
            '::ObjectLabel' => 'Objeto:',
            '::confirm' => 'confirmar',
            '::RequestType' => 'Petición:',
            '::RequestNID' => 'NID',
            '::Obfuscate' => 'Ocular:',
            '::Submit' => 'Subir',
            '::EntityUnlocked' => 'Entidad desbloqueada',
            '::EntityLocked' => 'Entidad bloqueada',
            '::UploadedLinkOK' => 'Enlace subido!',
            '::UploadedLinkPartsOK' => 'Enlace creado y firmado!',
            '::UploadedLinksFileOK' => 'Archivo de enlaces subido!',
            '::LinksFileWritten' => 'enlaces escritos',
            '::UploadedObjectOK' => 'Objeto subido!',
            '::err_UploadLink' => 'Fallo en la subida del enlace!',
            '::req_l' => 'enlace',
            '::req_f' => 'derivación',
            '::req_u' => 'actualización',
            '::req_d' => 'supresión',
            '::req_e' => 'equivalencia',
            '::req_c' => 'ocultación',
            '::req_k' => 'cifrado',
            '::req_s' => 'subdivisión',
            '::req_x' => 'supresión de enlace',
        ],
    ];
}
