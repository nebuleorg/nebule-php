<?php
declare(strict_types=1);
namespace Nebule\Application\Modules;
use Nebule\Library\DisplayObject;
use Nebule\Library\Entity;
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
 * Ce module permet d'afficher la configuration courante de l'instance :
 * options, applications, autorités globales et locales, et entités de
 * recouvrement. Les autorités locales peuvent modifier une partie de cette
 * configuration.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleOption extends Module {
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'option';
    public const string MODULE_DEFAULT_VIEW = 'menu';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020270102';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = 'GNU GPL v3 2016-2027';
    public const string MODULE_LOGO = '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array('menu', 'opts', 'gauth', 'lauth', 'apps', 'recv', 'subs',
        'optglobal', 'optobjects', 'optlinks', 'optentities', 'optgroups', 'optconversations',
        'optcurrencies', 'optapplications', 'optlogs', 'optcryptography', 'optio',
        'optdisplay');

    // Vues des options par catégorie : nom de vue => catégorie de Configuration::OPTIONS_CATEGORIES.
    // Les catégories sont affichées traduites via les clefs '::OptionCategory*', voir _getOptionCategoryKey().
    public const array MODULE_OPTIONS_CATEGORY_VIEWS = array(
        'optglobal' => 'Global',
        'optobjects' => 'Objects',
        'optlinks' => 'Links',
        'optentities' => 'Entities',
        'optgroups' => 'Groups',
        'optconversations' => 'Conversations',
        'optcurrencies' => 'Currencies',
        'optapplications' => 'Applications',
        'optlogs' => 'Logs',
        'optcryptography' => 'Cryptography',
        'optio' => 'I/O',
        'optdisplay' => 'Display',
    );

    public const array MODULE_REGISTERED_ICONS = array(
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 0 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 1 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 2 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 3 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 4 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 5 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 6 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 7 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 8 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 9 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 10 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 11 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 12 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 13 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 14 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 15 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 16 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 17 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 18 : Objet.
    );
    public const array MODULE_APP_TITLE_LIST = array();
    public const array MODULE_APP_ICON_LIST = array();
    public const array MODULE_APP_DESC_LIST = array();
    public const array MODULE_APP_VIEW_LIST = array();

    // Arguments d'entrée du changement de la valeur d'une option.
    public const string COMMAND_OPTION_NAME = 'name';
    public const string COMMAND_OPTION_VALUE = 'value';

    // Arguments d'entrée du pilotage des options d'une entité subordonnée :
    // sélection de l'entité cible, synchronisation de ses liens d'options
    // vers ses localisations, et synchronisation des liens d'options de
    // l'entité locale depuis les localisations de l'entité de subordination.
    public const string COMMAND_OPTION_TARGET = 'subtarget';
    public const string COMMAND_SYNC_PUSH = 'subsyncpush';
    public const string COMMAND_SYNC_PULL = 'subsyncpull';

    // Argument d'entrée de la désignation d'une entité subordonnée par son
    // empreinte, pour les entités absentes de la liste des entités connues.
    public const string COMMAND_OPTION_SUBORDINATE = 'subadd';

    // Application de référence pour l'authentification.
    public const string REFERENCE_AUTHENTICATION_APPLICATION = '2';

    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
        return array();
    }


    public function displayModule(): void {
        $this->_metrologyInstance->addLog('display option', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '7c4e2a9b');
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();

        // Vérifie les tests de sécurité. Pas d'affichage de la configuration si problème.
        if ($this->_applicationInstance->getCheckSecurityAll() !== 'OK') {
            $this->_displayChecks();
            return;
        }

        if ($this->_rescueInstance->getModeRescue()) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_addInfo($instanceList, '::RESCUE', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[1]:
                $this->_displayOptions();
                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayGlobalAuthorities();
                break;
            case $this::MODULE_REGISTERED_VIEWS[3]:
                $this->_displayLocalAuthorities();
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_displayApplications();
                break;
            case $this::MODULE_REGISTERED_VIEWS[5]:
                $this->_displayRecoveryEntities();
                break;
            case $this::MODULE_REGISTERED_VIEWS[6]:
                $this->_displaySubordinations();
                break;
            default:
                $view = $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView();
                if (isset($this::MODULE_OPTIONS_CATEGORY_VIEWS[$view])) {
                    $this->_displayOptionsCategory($this::MODULE_OPTIONS_CATEGORY_VIEWS[$view]);
                } else {
                    $this->_displayMenu();
                }
                break;
        }
    }

    public function displayModuleInline(): void {
        // Nothing
    }


    /**
     * Traite l'action de changement de la valeur d'une option locale.
     * Le dispatch de la bibliothèque a déjà validé le token d'action. Le
     * changement d'option nécessite de plus une entité connectée déverrouillée
     * qui est dans la liste des entités autorisées : l'entité locale de serveur
     * ou l'entité de subordination désignée par l'option 'subordinationEntity'
     * pour les options de l'entité locale, ou une entité qui a désigné une
     * entité subordonnée à piloter ; et les droits d'écriture.
     * Traite aussi la synchronisation des liens d'options : le tirage depuis
     * les localisations de l'entité de subordination, et la poussée vers les
     * localisations d'une entité subordonnée.
     */
    public function actions(): void {
        $this->_metrologyInstance->addLog('generic actions', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '1f5dd135');

        // Synchronisations des liens d'options.
        $this->_extractActionSyncOptions();
        $this->_actionSyncOptionsPull();
        $this->_actionSyncOptionsPush();

        // Désignation d'une entité subordonnée par son empreinte.
        $this->_extractActionSubordinate();
        if ($this->_actionSubordinateTarget !== '')
            $this->_actionSubordinate();

        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))) {
            return;
        }

        $this->_extractActionChangeOption();
        if ($this->_actionOptionName !== '')
            $this->_actionChangeOption();

        $this->_metrologyInstance->addLog('generic actions end', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'bb221384');
    }


    protected string $_actionOptionName = '';
    protected string $_actionOptionValue = '';
    protected string $_actionOptionTarget = '';

    protected function _extractActionChangeOption(): void {
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))
            && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            $this->_metrologyInstance->addLog('extract action change option', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '62a03a08');

            $argName = $this->getFilterInput(self::COMMAND_OPTION_NAME);
            $argValue = $this->getFilterInput(self::COMMAND_OPTION_VALUE);
            $argTarget = $this->getFilterInput(self::COMMAND_OPTION_TARGET, FILTER_FLAG_ENCODE_LOW);

            $okOption = false;
            foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $option) {
                if ($argName === $option) {
                    $okOption = true;
                    break;
                }
            }

            if ($argName !== ''
                && $argValue !== ''
                && $okOption
                && \Nebule\Library\Node::checkNID($argTarget, false, false)
            ) {
                $this->_actionOptionName = $argName;
                $this->_actionOptionValue = $argValue;
                $this->_actionOptionTarget = $argTarget;
            }
        }
    }


    protected function _actionChangeOption(): void {
        if ($this->_actionOptionName !== ''
            && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))
            && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            && $this->_getConnectedEntityPermitChangeOptionOnTarget($this->_actionOptionTarget)
        ) {

            $listOptionsType = \Nebule\Library\Configuration::getListOptionsType();
            $okOption = false;
            $okValue = '';
            $type = $listOptionsType[$this->_actionOptionName];
            if ($type === 'string') {
                $okValue = $this->_actionOptionValue;
                $okOption = true;
            } elseif ($type === 'boolean') {
                $okValue = 'false';
                if ($this->_actionOptionValue === 'true') {
                    $okValue = 'true';
                }
                $okOption = true;
            } elseif ($type === 'integer' && is_numeric($this->_actionOptionValue)) {
                $okValue = (string)$this->_actionOptionValue;
                $okOption = true;
            } else {
                $this->_metrologyInstance->addLog('action unknown option type', Metrology::LOG_LEVEL_ERROR, __METHOD__, '0db1fc8f');
            }

            if ($okOption && $okValue !== '') {
                $this->_metrologyInstance->addLog('action change option ' . $this->_actionOptionName . ' = ' . $this->_actionOptionValue . ' on ' . ($this->_actionOptionTarget != '' ? $this->_actionOptionTarget : 'local entity'), Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'ae2be3f7');
                $this->_configurationInstance->setOptionEnvironment($this->_actionOptionName, $okValue, null, $this->_actionOptionTarget);
            }
        }
    }


    protected bool $_actionSyncOptionsPull = false;
    protected bool $_actionSyncOptionsPush = false;
    protected string $_actionSyncOptionsTarget = '';
    protected string $_actionSyncOptionsMessage = '';

    /**
     * Extrait les arguments des synchronisations des liens d'options : le
     * tirage depuis l'entité de subordination, et la poussée vers une entité
     * subordonnée sélectionnée.
     */
    protected function _extractActionSyncOptions(): void {
        if ($this->getFilterInput(self::COMMAND_SYNC_PULL, FILTER_FLAG_ENCODE_LOW) === 'y') {
            $this->_actionSyncOptionsPull = true;
        }
        if ($this->getFilterInput(self::COMMAND_SYNC_PUSH, FILTER_FLAG_ENCODE_LOW) === 'y') {
            $this->_actionSyncOptionsPush = true;
            $this->_actionSyncOptionsTarget = $this->getFilterInput(self::COMMAND_OPTION_TARGET, FILTER_FLAG_ENCODE_LOW);
        }
    }

    /**
     * Synchronise par tirage les liens d'options de l'entité locale depuis les
     * localisations de l'entité de subordination désignée par l'option
     * 'subordinationEntity'. Les objets valeurs manquants référencés par les
     * liens d'options sont aussi récupérés.
     * Nécessite les options du groupe GroupSynchronizeObjectLinks.
     */
    protected function _actionSyncOptionsPull(): void {
        if (!$this->_actionSyncOptionsPull
            || !$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObjectLinks')
        ) {
            return;
        }
        $this->_metrologyInstance->addLog('action sync options pull', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb451a76');

        $subInstance = $this->_nebuleInstance->getSubordinationEntity();
        if (!$subInstance instanceof \Nebule\Library\Entity
            || $subInstance->getID() === '0'
        ) {
            $this->_actionSyncOptionsMessage = '::NoSubordinationEntity';
            return;
        }

        $locations = $subInstance->getLocations('all');
        if (count($locations) === 0) {
            $this->_actionSyncOptionsMessage = '::SubordinationNoLocation';
            return;
        }

        $localInstance = $this->_entitiesInstance->getServerEntityInstance();
        if (!$localInstance instanceof \Nebule\Library\Entity) {
            return;
        }

        // Tire les liens de l'entité locale depuis les localisations.
        $ok = $localInstance->syncLinksFromLocations($locations);

        // Récupère les objets valeurs des liens d'options manquants.
        $linksList = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $localInstance->getID(),
            'bl/rl/nid3' => $this->_getListOptionsRID(),
        );
        $localInstance->getLinks($linksList, $filter, 'all', false);
        $listMissingValueID = array();
        foreach ($linksList as $link) {
            $nid2 = $link->getParsed()['bl/rl/nid2'];
            if ($nid2 !== '' && $nid2 !== '0'
                && !isset($listMissingValueID[$nid2])
                && !$this->_nebuleInstance->getIoInstance()->checkObjectPresent($nid2)
            ) {
                $listMissingValueID[$nid2] = $nid2;
            }
        }
        foreach ($listMissingValueID as $nid2) {
            $valueInstance = $this->_cacheInstance->newNode($nid2);
            $valueInstance->syncObjectFromLocations($locations);
        }

        if ($ok) {
            $this->_actionSyncOptionsMessage = '::SyncPullDone';
        } else {
            $this->_actionSyncOptionsMessage = '::SyncPullNoLinks';
        }
    }

    /**
     * Synchronise par poussée les liens d'options d'une entité subordonnée,
     * signés de l'entité connectée, vers les localisations de cette entité.
     * Chaque bloc de liens est envoyé avec son objet valeur vers le point
     * d'entrée de téléversement de liens pré-signés de chaque localisation.
     * Nécessite une entité connectée déverrouillée, et les droits de
     * synchronisation de liens.
     */
    protected function _actionSyncOptionsPush(): void {
        if (!$this->_actionSyncOptionsPush
            || !$this->_entitiesInstance->getConnectedEntityIsUnlocked()
            || !$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitSynchronizeLink'))
        ) {
            return;
        }
        $this->_metrologyInstance->addLog('action sync options push', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb451a76');

        $target = $this->_actionSyncOptionsTarget;
        if (!\Nebule\Library\Node::checkNID($target, false, false)
            || !$this->_getEntityIsSubordinatedByConnected($target)
        ) {
            $this->_actionSyncOptionsMessage = '::PushTargetNotSubordinated';
            return;
        }

        $targetInstance = $this->_cacheInstance->newEntity($target);
        $locations = $targetInstance->getLocations('all');
        if (count($locations) === 0) {
            $this->_actionSyncOptionsMessage = '::SubordinatedNoLocation';
            return;
        }

        // Liste les blocs de liens d'options pour l'entité cible, signés de
        // l'entité connectée, avec leur objet valeur.
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        $linksList = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $target,
            'bl/rl/nid3' => $this->_getListOptionsRID(),
            'bs/rs1/eid' => $connectedEID,
        );
        $targetInstance->getLinks($linksList, $filter, 'all', false);
        if (count($linksList) === 0) {
            $this->_actionSyncOptionsMessage = '::PushNoLinksToSync';
            return;
        }

        $listBlocs = array();
        foreach ($linksList as $link) {
            $listBlocs[$link->getBlocLink()->getRaw()] = $link->getParsed()['bl/rl/nid2'];
        }

        $count = 0;
        foreach ($listBlocs as $bloc => $nid2) {
            $value = '';
            if ($nid2 !== '' && $nid2 !== '0'
                && $this->_nebuleInstance->getIoInstance()->checkObjectPresent($nid2)
            ) {
                $valueInstance = new \Nebule\Library\Node($this->_nebuleInstance, $nid2);
                $value = (string)$valueInstance->getContent(0);
            }
            foreach ($locations as $location) {
                if ($this->_pushOptionLinkToLocation($bloc, $value, $location)) {
                    $count++;
                }
            }
        }

        if ($count !== 0) {
            $this->_actionSyncOptionsMessage = '::SyncPushDone';
        } else {
            $this->_actionSyncOptionsMessage = '::SyncPushFail';
        }
    }

    /**
     * Pousse un bloc de liens d'option et son objet valeur vers le point
     * d'entrée de téléversement de liens pré-signés d'une localisation.
     * Le bloc est envoyé en POST avec son contenu de valeur : la localisation
     * ne l'accepte que si ses options le permettent, typiquement
     * permitPublicUploadLink. Retourne si l'envoi a abouti.
     *
     * @param string $bloc     Bloc de liens pré-signé.
     * @param string $value    Contenu de l'objet valeur du lien, vide pour aucun.
     * @param string $location Localisation destination.
     * @return boolean
     */
    private function _pushOptionLinkToLocation(string $bloc, string $value, string $location): bool {
        $this->_metrologyInstance->addLog('push option link to ' . $location, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb451a76');

        $url = rtrim($location, '/') . '/';
        $postData = http_build_query(array(
            \Nebule\Library\ActionsLinks::UPLOAD_SIGNED => $bloc,
            \Nebule\Library\ActionsLinks::UPLOAD_SIGNED_VALUE => $value,
        ));
        $context = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => $postData,
                'timeout' => (float)$this->_configurationInstance->getOptionAsString('ioTimeout'),
            ),
        ));
        $result = @file_get_contents($url, false, $context);
        if ($result === false) {
            $this->_metrologyInstance->addLog('push option link to ' . $location . ' failed', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'cb451a76');
            return false;
        }
        $this->_metrologyInstance->addLog('push option link to ' . $location . ' done', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb451a76');
        return true;
    }


    protected string $_actionSubordinateTarget = '';
    protected string $_actionSubordinateMessage = '';
    protected string $_actionSubordinateMessageLevel = \Nebule\Library\DisplayItemIconMessage::TYPE_WARN;

    /**
     * Extrait l'empreinte de l'entité à désigner comme subordonnée depuis
     * l'argument COMMAND_OPTION_SUBORDINATE. L'empreinte doit être valide
     * et différente de l'entité connectée.
     */
    protected function _extractActionSubordinate(): void {
        $arg = $this->getFilterInput(self::COMMAND_OPTION_SUBORDINATE, FILTER_FLAG_ENCODE_LOW);
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        if ($arg !== ''
            && \Nebule\Library\Node::checkNID($arg, false, false)
            && $arg !== $connectedEID
        ) {
            $this->_actionSubordinateTarget = $arg;
        }
    }

    /**
     * Désigne une entité comme subordonnée de l'entité connectée par un lien
     * f signé, désigné par son empreinte. Sert pour les entités absentes de
     * la liste des entités connues localement. Nécessite une entité connectée
     * déverrouillée et l'option groupée GroupCreateLink.
     */
    protected function _actionSubordinate(): void {
        if (!$this->_entitiesInstance->getConnectedEntityIsUnlocked()
            || !$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
        ) {
            $this->_actionSubordinateMessage = '::err_NotPermit';
            $this->_actionSubordinateMessageLevel = \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR;
            return;
        }
        $this->_metrologyInstance->addLog('action subordinate entity', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f7b9e4d2');

        $target = $this->_actionSubordinateTarget;
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        if ($this->_getEntityIsSubordinatedByConnected($target)) {
            $this->_actionSubordinateMessage = '::SubordinateAlready';
            return;
        }

        $refSub = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_SUBORDINATION);
        $blocLink = new \Nebule\Library\BlocLink($this->_nebuleInstance, 'new');
        $blocLink->addLink('f>' . $connectedEID . '>' . $target . '>' . $refSub);
        $ok = $blocLink->signWrite();
        unset($this->_subordinatedListCache[$connectedEID]);

        if ($ok) {
            $this->_metrologyInstance->addLog('subordinate entity ' . $target, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'f7b9e4d2');
            $this->_actionSubordinateMessage = '::SubordinateDone';
            $this->_actionSubordinateMessageLevel = \Nebule\Library\DisplayItemIconMessage::TYPE_OK;
        } else {
            $this->_actionSubordinateMessage = '::SubordinateNotDone';
            $this->_actionSubordinateMessageLevel = \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR;
        }
    }


    /**
     * Affiche la vue de menu : état de sécurité et de l'entité, et boutons
     * vers les vues de configuration.
     */
    private function _displayMenu(): void {
        $this->_metrologyInstance->addLog('display menu', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '9b3d6f1e');
        $this->_displaySimpleTitle('::INFO');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $this->_displayAddSecurity($instanceList);
        $this->_addBlankLine($instanceList);
        $this->_displayAddEntityState($instanceList);

        $this->_addBlankLine($instanceList);
        $this->_displayAddButton($instanceList, '::Options', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]));
        $this->_displayAddButton($instanceList, '::Applications', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[4]));
        $this->_displayAddButton($instanceList, '::GlobalAuthorities', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[2]));
        $this->_displayAddButton($instanceList, '::LocalAuthorities', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[3]));
        $this->_displayAddButton($instanceList, '::LocalRecovery', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[5]));
        $this->_displayAddButton($instanceList, '::Subordinations', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[6]));

        $this->_addInfo($instanceList, '::MenuInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);

        $instanceList->setOnePerLine();
        $instanceList->display();
    }


    /**
     * Affiche la vue d'index des options de configuration : un bouton par
     * catégorie, vers la vue dédiée à cette catégorie.
     */
    private function _displayOptions(): void {
        $this->_metrologyInstance->addLog('display options', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '3f8a1c5d');
        $this->_displaySimpleTitle('::Options');

        // Contexte de subordination : entité locale pilotée, entités
        // subordonnées sélectionnables, et synchronisations des liens d'options.
        $this->_displaySubordinationsContext();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($this::MODULE_OPTIONS_CATEGORY_VIEWS as $viewName => $optionCategory) {
            $this->_displayAddButton($instanceList, $this->_getOptionCategoryKey($optionCategory), \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
                $this->_getViewURL($viewName) . $this->_getTargetCommand());
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setPageColumns(3);
        $instanceList->display();
        unset($instanceList);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        $instanceMessage1 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage1->setMessage('::OptionsTypeInfo');
        $instanceMessage1->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceMessage1->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $instanceList->addItem($instanceMessage1);

        $instanceMessage2 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage2->setMessage('::OptionsStatusInfo');
        $instanceMessage2->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceMessage2->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $instanceList->addItem($instanceMessage2);

        $instanceMessage3 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage3->setMessage('::OptionsProtectionInfo');
        $instanceMessage3->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceMessage3->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $instanceList->addItem($instanceMessage3);

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des options d'une catégorie de configuration.
     *
     * @param string $optionCategory Nom de la catégorie d'options.
     * @return void
     */
    private function _displayOptionsCategory(string $optionCategory): void {
        $this->_metrologyInstance->addLog('display options category ' . $optionCategory, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'c4a9e2f7');
        $this->_displaySimpleTitle($this->_getOptionCategoryKey($optionCategory));

        // Contexte de subordination : entité locale pilotée, entité
        // subordonnée pilotée, et synchronisations des liens d'options.
        $this->_displaySubordinationsContext();

        foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $optionName) {
            if (\Nebule\Library\Configuration::OPTIONS_CATEGORY[$optionName] !== $optionCategory) {
                continue;
            }
            $this->_displayOneOption($optionName, $optionCategory);
        }

        // Bouton de retour à l'index des options.
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_displayAddButton($instanceList, '::OptionsList', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]) . $this->_getTargetCommand());
        $instanceList->setOnePerLine();
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche une option de configuration : état, catégorie, type, formulaire
     * de changement et valeurs courante et par défaut.
     *
     * @param string $optionName    Nom de l'option.
     * @param string $optionCategory Catégorie de l'option.
     * @return void
     */
    private function _displayOneOption(string $optionName, string $optionCategory): void {
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        // Valeur courante de l'option : pour l'entité locale, la valeur
        // effectivement utilisée par l'instance ; pour une entité subordonnée
        // pilotée, la valeur du dernier lien d'option connu localement et
        // signé de l'entité connectée.
        $target = $this->_getSelectedOptionTarget();
        if ($target === '') {
            $currentValue = $this->_configurationInstance->getOptionAsString($optionName);
        } else {
            $currentValue = $this->_getOptionValueFromTarget($target, $optionName);
        }

        $instanceID = $this->_cacheInstance->newNodeByType('0');
        $instanceID->setContent($optionName);
        $instanceOption = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instanceOption->setNID($instanceID);
        $instanceOption->setEnableNID(false);
        $instanceOption->setEnableName(true);
        $instanceOption->setName($optionName);
        $instanceOption->setEnableColor(true);
        $instanceOption->setEnableIcon(false);
        $instanceOption->setEnableLink(false);
        $instanceOption->setEnableJS(false);
        $instanceOption->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->addItem($instanceOption);

        $instanceState = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $criticality = $this->_getTranslate('::optCrit' . ucfirst(\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName]));
        if ($currentValue === \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName]) {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
            $instanceState->setMessage('::optStateDefault', $criticality);
        } elseif (\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] === 'critical') {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            $instanceState->setMessage('::optStateChanged', $criticality);
        } elseif (\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] === 'careful') {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceState->setMessage('::optStateChanged', $criticality);
        } else {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instanceState->setMessage('::optStateChanged', $criticality);
        }
        $instanceState->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceState->setIconText('::Status');
        $instanceList->addItem($instanceState);

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            $this->_getOptionCategoryKey($optionCategory),
            \Nebule\Library\DisplayItem::RATIO_SHORT,
            '::Category'));

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            \Nebule\Library\Configuration::OPTIONS_TYPE[$optionName],
            \Nebule\Library\DisplayItem::RATIO_SHORT,
            '::Type'));

        if (!\Nebule\Library\Configuration::OPTIONS_WRITABLE[$optionName]) {
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceQuery->setMessage('::optNotWriteable');
        } elseif ($target === ''
            && \Nebule\Library\Configuration::getOptionFromEnvironmentAsStringStatic($optionName) !== '' // FIXME ne fonctionne pas
        ) {
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceQuery->setMessage('::optForcedOnConfigFile');
        } elseif ($this->_unlocked
            && $this->_getConnectedEntityPermitChangeOptionOnTarget($target)
        ) {
            $instanceQuery = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instanceQuery->setLink('?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
                . $this->_getTargetCommand()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            $instanceQuery->setHiddenInput1(self::COMMAND_OPTION_NAME, $optionName);
            $instanceQuery->setInputName(self::COMMAND_OPTION_VALUE);
            $instanceQuery->setInputValue($currentValue);
            $instanceQuery->setMessage('::ChangeValue');
        } else {
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
            $instanceQuery->setLink('?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . self::REFERENCE_AUTHENTICATION_APPLICATION
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_applicationInstance::APPLICATION_NODE);
            $instanceQuery->setMessage('::NotConnected');
        }
        $instanceQuery->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceQuery->setIconText('::ChangeValue');
        $instanceList->addItem($instanceQuery);

        if ($currentValue === \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName]) {
            $instanceList->addItem($this->_addInfoShort(
                \Nebule\Library\DisplayItemIconMessage::TYPE_OK,
                '::optIsDefaultValue',
                \Nebule\Library\DisplayItem::RATIO_SHORT,
                '::CurrentValue'));
        } else {
            $instanceList->addItem($this->_addInfoShort(
                \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION,
                '"' . $currentValue . '"',
                \Nebule\Library\DisplayItem::RATIO_LONG,
                '::CurrentValue'));
        }

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            '"' . \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName] . '"',
            \Nebule\Library\DisplayItem::RATIO_LONG,
            '::DefaultValue'));

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            \Nebule\Library\Configuration::OPTIONS_DESCRIPTION[$optionName],
            \Nebule\Library\DisplayItem::RATIO_LONG,
            '::Description'));

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setPageColumns(4);
        $instanceList->setListSize(40);
        $instanceList->display();
    }


    /**
     * Affiche la vue des autorités globales.
     * Ces autorités sont définies par le maître du tout puppetmaster, et par le code.
     */
    private function _displayGlobalAuthorities(): void {
        $this->_metrologyInstance->addLog('display global authorities', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '6e1f3b8a');
        $this->_displaySimpleTitle('::GlobalAuthorities');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $this->_setCommonEntityFlags($instanceEntity, $this->_authoritiesInstance->getPuppetmasterInstance());
        $instanceEntity->setFlagProtection(true);
        $instanceEntity->setEnableRefs(false);
        $instanceList->addItem($instanceEntity);
        foreach (array_merge($this->_authoritiesInstance->getSecurityAuthoritiesInstance(), $this->_authoritiesInstance->getCodeAuthoritiesInstance()) as $instance)
        {
            $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $this->_setCommonEntityFlags($instanceEntity, $instance);
            $instanceEntity->setEnableRefs(true);
            $instanceEntity->setRefs(array('0' => $this->_authoritiesInstance->getPuppetmasterInstance(),));
            $instanceList->addItem($instanceEntity);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, "::GlobalAuthoritiesInfo", \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des autorités locales.
     * Ces autorités sont soit forcées par la configuration (marqueur « is forced »),
     *   soit désignées par des liens signés par l'entité serveur ou l'entité par défaut.
     */
    private function _displayLocalAuthorities(): void {
        $this->_metrologyInstance->addLog('display local authorities', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a5c7e2f0');
        $this->_displaySimpleTitle('::LocalAuthorities');

        $refAuthority = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_AUTORITE_LOCALE, References::REFERENCE_CRYPTO_HASH_ALGORITHM);

        // Les entités à rôle global ne sont pas affichées dans cette liste.
        $listOkEntities = array(
            $this->_authoritiesInstance->getPuppetmasterEID() => true,
        );
        foreach (array_merge(
                     $this->_authoritiesInstance->getSecurityAuthoritiesEID(),
                     $this->_authoritiesInstance->getCodeAuthoritiesEID(),
                     $this->_authoritiesInstance->getDirectoryAuthoritiesEID(),
                     $this->_authoritiesInstance->getTimeAuthoritiesEID()) as $id) {
            $listOkEntities[$id] = true;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitLocalSecondaryAuthorities')) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            foreach ($this->_authoritiesInstance->getLocalAuthoritiesInstance() as $instance) {
                if (!isset($listOkEntities[$instance->getID()])
                    && $instance->getType('all') === \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setCommonEntityFlags($instanceEntity, $instance);
                    $instanceEntity->setFlagProtection(true);
                    $instanceEntity->setEnableFlagForced(true);
                    $forced = $this->_authoritiesInstance->getIsForcedLocalAuthority($instance);
                    $instanceEntity->setFlagForced($forced);
                    $authoritySigner = $this->_authoritiesInstance->getLocalAuthoritiesSigners()[$instance->getID()] ?? '0';
                    if ($forced) {
                        // Autorité locale définie par la configuration : non supprimable.
                        $instanceEntity->setEnableRefs(false);
                    } else {
                        // Autorité locale désignée par un lien : supprimable.
                        $instanceEntity->setEnableRefs(true);
                        if ($authoritySigner !== '0') {
                            $instanceEntity->setRefs(array($authoritySigner));
                        }
                        if ($this->_permitAction($instance)
                            && $authoritySigner === $this->_entitiesInstance->getGhostEntityEID()
                        ) {
                            $list = array();
                            $list[0]['name'] = '::Remove';
                            $list[0]['icon'] = Displays::DEFAULT_ICON_LX;
                            $list[0]['link'] = '/?'
                                . \Nebule\Library\ActionsLinks::SIGN1 . '=x>' . $this->_entitiesInstance->getServerEntityEID() . '>' . $instance->getID() . '>' . $refAuthority
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                            $instanceEntity->setSelfHookList($list);
                        }
                    }
                    $instanceList->addItem($instanceEntity);
                }
                $listOkEntities[$instance->getID()] = true;
            }
            if ($this->_unlocked) {
                $this->_addInfo($instanceList, '::AuthorityReloadInfo',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
            }
            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
        } else {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_addInfo($instanceList, '::err_NotPermit', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        // Affiche les entités à ajouter.
        if ($this->_permitAction($this->_entitiesInstance->getGhostEntityInstance())
            && $this->_configurationInstance->getOptionAsBoolean('permitLocalSecondaryAuthorities')
        ) {
            $this->_displaySimpleTitle('::AddEntitiesAsLocalAuthority', Displays::DEFAULT_ICON_ADD);

            // Lister les entités.
            $listEntities = $this->_entitiesInstance->getListEntitiesInstances();

            // Affiche les entités à ajouter.
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            foreach ($listEntities as $instance) {
                $id = $instance->getID();
                if (!isset($listOkEntities[$id])
                    && $instance->getType('all') === \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setAddEntityFlags($instanceEntity, $instance, true);

                    if ($this->_unlocked
                        && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitUploadLink'))
                    ) {
                        $list = array();
                        $list[0]['name'] = '::Add';
                        $list[0]['icon'] = Displays::DEFAULT_ICON_LL;
                        $list[0]['link'] = '/?'
                            . \Nebule\Library\ActionsLinks::SIGN1 . '=f>' . $this->_entitiesInstance->getServerEntityEID() . '>' . $id . '>' . $refAuthority
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                        $instanceEntity->setSelfHookList($list);
                    }

                    // Marque comme vu.
                    $listOkEntities[$id] = true;
                    $instanceList->addItem($instanceEntity);
                }
            }
            unset($id);

            if ($this->_unlocked) {
                // Ajoute le message.
                $this->_addInfo($instanceList, '::NewAuthorityReloadInfo',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
            }

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
            unset($listEntities);
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, '::LocalAuthoritiesInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::LocalAuthoritiesOrigins',
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::LocalAuthoritiesRemoval',
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des applications reconnues par les autorités du code et
     * par les entités locales de serveur ou par défaut.
     */
    private function _displayApplications(): void {
        $this->_metrologyInstance->addLog('display applications', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'd2b8e4c6');
        $this->_displaySimpleTitle('::Applications');

        $referencePHP = $this->getNidFromData(References::REFERENCE_OBJECT_APP_PHP, References::REFERENCE_CRYPTO_HASH_ALGORITHM);

        $instanceAppsID = $this->_cacheInstance->newNodeByType(References::RID_INTERFACE_APPLICATIONS);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        $appListed = array();
        $linksList = array();
        foreach ($this->_authoritiesInstance->getCodeAuthoritiesEID() as $eid) {
            $linksList = $instanceAppsID->getLinksOnFields($eid, '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP, '', 'code');
            foreach ($linksList as $link) {
                $hashTarget = $link->getParsed()['bl/rl/nid2'];
                if (isset($appListed[$hashTarget])) {
                    continue;
                }
                $appListed[$hashTarget] = true;
                $this->_displayAddApplication($instanceList, $hashTarget, $eid);
            }
        }

        // Liste les applications reconnues par l'entité instance du serveur, si autorité locale et pas en mode de récupération.
        if ($this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority')
            && !$this->_rescueInstance->getModeRescue()
        ) {
            $linksList = $instanceAppsID->getLinksOnFields($this->_entitiesInstance->getServerEntityEID(), '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP, '', 'code');
            foreach ($linksList as $link) {
                $hashTarget = $link->getParsed()['bl/rl/nid2'];
                if (isset($appListed[$hashTarget])) {
                    continue;
                }
                $appListed[$hashTarget] = true;
                $this->_displayAddApplication($instanceList, $hashTarget, $this->_entitiesInstance->getServerEntityEID());

                //$instanceLB = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
                //$instanceList->addItem($instanceLB);
            }
        }

        // Liste les applications reconnues par l'entité par défaut, si autorité locale et pas en mode de récupération.
        if ($this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsAuthority')
            && !$this->_rescueInstance->getModeRescue()
        ) {
            $linksList = $instanceAppsID->getLinksOnFields($this->_entitiesInstance->getDefaultEntityEID(), '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP, '', 'code');
            foreach ($linksList as $link) {
                $hashTarget = $link->getParsed()['bl/rl/nid2'];
                if (isset($appListed[$hashTarget])) {
                    continue;
                }
                $appListed[$hashTarget] = true;
                $this->_displayAddApplication($instanceList, $hashTarget, $this->_entitiesInstance->getDefaultEntityEID());

                //$instanceLB = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
                //$instanceList->addItem($instanceLB);
            }
        }

        // Liste les applications reconnues par les autorités locales secondaires, désignées par des liens.
        // Le routeur accepte leurs déclarations comme celles de toute autorité locale.
        if ($this->_configurationInstance->getOptionAsBoolean('permitLocalSecondaryAuthorities')) {
            foreach ($this->_authoritiesInstance->getLocalAuthoritiesID() as $eid) {
                if (in_array($eid, $this->_authoritiesInstance->getCodeAuthoritiesEID(), true)
                    || $eid === $this->_entitiesInstance->getServerEntityEID()
                    || $eid === $this->_entitiesInstance->getDefaultEntityEID()
                ) {
                    continue; // Déjà listé ci-dessus.
                }
                $linksList = $instanceAppsID->getLinksOnFields($eid, '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP, '', 'code');
                foreach ($linksList as $link) {
                    $hashTarget = $link->getParsed()['bl/rl/nid2'];
                    if (isset($appListed[$hashTarget])) {
                        continue;
                    }
                    $appListed[$hashTarget] = true;
                    $this->_displayAddApplication($instanceList, $hashTarget, $eid);

                    //$instanceLB = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
                    //$instanceList->addItem($instanceLB);
                }
            }
        }
        unset($linksList);

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setPageColumns(6);
        $instanceList->setListSize(48);
        $instanceList->display();

        /* TODO synchro all apps updates
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject',
                    'permitWriteLink', 'permitSynchronizeObject', 'permitSynchronizeLink',
                    'permitSynchronizeApplication', 'permitPublicSynchronizeApplication'))
                || $this->_entitiesInstance->getCurrentEntityIsUnlocked()
        ) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_displayAddButton($instanceList, 'Synchronize all applications',
                \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, '/?' . \Nebule\Library\ActionsApplications::SYNCHRONIZE . '=0'
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            $instanceList->setOnePerLine();
            $instanceList->display();
        }*/

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, '::ApplicationsListInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::ApplicationsActivationInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::ApplicationsSyncInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::ApplicationsDeclarationInfo', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des entités de recouvrement.
     */
    private function _displayRecoveryEntities(): void {
        $this->_metrologyInstance->addLog('display recovery entities', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f7a9d3e1');
        $this->_displaySimpleTitle('::LocalRecovery');

        $listAuthorities = $this->_authoritiesInstance->getAuthoritiesID();
        $listOkEntities = array();
        foreach ($listAuthorities as $eid) {
            $listOkEntities[$eid] = true;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')) {
            $refRecovery = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_RECOUVREMENT, References::REFERENCE_CRYPTO_HASH_ALGORITHM);

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            foreach ($this->_recoveryInstance->getRecoveryEntitiesInstance() as $instance) {
                if (!isset($listOkEntities[$instance->getID()])
                    && $instance->getType('all') === \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setCommonEntityFlags($instanceEntity, $instance);
                    $instanceEntity->setFlagProtection(true);
                    $recoverySigner = $this->_recoveryInstance->getRecoveryEntitiesSigners()[$instance->getID()] ?? '0';
                    if ($recoverySigner !== '0') {
                        $instanceEntity->setEnableRefs(true);
                        $instanceEntity->setRefs(array($recoverySigner));
                    }
                    if ($this->_permitAction($instance)
                        && $recoverySigner === $this->_entitiesInstance->getGhostEntityEID()
                    ) {
                        $list = array();
                        $list[0]['name'] = '::Remove';
                        $list[0]['icon'] = Displays::DEFAULT_ICON_LX;
                        $list[0]['link'] = '/?'
                            . \Nebule\Library\ActionsLinks::SIGN1 . '=x>' . $this->_entitiesInstance->getServerEntityEID() . '>' . $instance->getID() . '>' . $refRecovery
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                        $instanceEntity->setSelfHookList($list);
                    }
                    $instanceList->addItem($instanceEntity);
                }
                $listOkEntities[$instance->getID()] = true;
            }
            if ($this->_unlocked) {
                $this->_addInfo($instanceList, '::RecoveryReloadInfo',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
            }
            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
        } else {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_addInfo($instanceList, '::err_NotPermit', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        // Affiche les entités à ajouter.
        if ($this->_permitAction($this->_entitiesInstance->getGhostEntityInstance())
            && $this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')
        ) {
            $this->_displaySimpleTitle('::AddEntitiesAsRecovery', Displays::DEFAULT_ICON_ADD);

            // Lister les entités.
            $listEntities = $this->_entitiesInstance->getListEntitiesInstances();

            // Affiche les entités.
            $refRecovery = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_RECOUVREMENT, References::REFERENCE_CRYPTO_HASH_ALGORITHM);
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            foreach ($listEntities as $instance) {
                $id = $instance->getID();
                if (!isset($listOkEntities[$id])
                    && $instance->getType('all') === \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setAddEntityFlags($instanceEntity, $instance, false);

                    if ($this->_unlocked
                        && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitUploadLink'))
                    ) {
                        $list = array();
                        $list[0]['name'] = '::Add';
                        $list[0]['icon'] = Displays::DEFAULT_ICON_LL;
                        $list[0]['link'] = '/?'
                            . \Nebule\Library\ActionsLinks::SIGN1 . '=f>' . $this->_entitiesInstance->getServerEntityEID() . '>' . $id . '>' . $refRecovery
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                        $instanceEntity->setSelfHookList($list);
                    }

                    // Marque comme vu.
                    $listOkEntities[$id] = true;
                    $instanceList->addItem($instanceEntity);
                }
            }
            unset($instance, $id);

            // Ajoute le message.
            $this->_addInfo($instanceList, '::NewRecoveryReloadInfo',
                \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
            unset($listEntities);
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, '::RecoveryUnprotectInfo',
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, '::RecoveryShareInfo',
            \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $this->_addInfo($instanceList, '::RecoveryAddRemoveInfo',
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des subordinations : les entités subordonnées désignées
     * par l'entité connectée, les entités à désigner, et l'état de
     * subordination de cette instance.
     */
    private function _displaySubordinations(): void {
        $this->_metrologyInstance->addLog('display subordinations', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f7b9e4d2');
        $this->_displaySimpleTitle('::Subordinations');

        // Message de résultat d'une désignation.
        if ($this->_actionSubordinateMessage !== '') {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $this->_addInfo($instanceList, $this->_actionSubordinateMessage, $this->_actionSubordinateMessageLevel);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }

        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        $refSub = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_SUBORDINATION);

        // Les entités déjà désignées comme subordonnées par l'entité connectée.
        $listSubordinated = $this->_getSubordinatedEntitiesID($connectedEID);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($listSubordinated as $subEID) {
            $instance = $this->_cacheInstance->newEntity($subEID);
            // Une entité subordonnée désignée par son empreinte n'est pas
            // forcément connue localement : elle est affichée même sans clé
            // publique présente, avec son empreinte comme nom.
            $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $this->_setCommonEntityFlags($instanceEntity, $instance, false);
            $instanceEntity->setFlagProtection(true);
            $instanceEntity->setEnableRefs(true);
            $instanceEntity->setRefs(array($connectedEID));

            if ($this->_unlocked
                && $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
            ) {
                $list = array();
                $list[0]['name'] = '::Remove';
                $list[0]['desc'] = '::RemoveSubordinationDesc';
                $list[0]['icon'] = Displays::DEFAULT_ICON_LX;
                $list[0]['link'] = '/?'
                    . \Nebule\Library\ActionsLinks::SIGN1 . '=x>' . $connectedEID . '>' . $subEID . '>' . $refSub
                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[6]
                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                $list[1]['name'] = '::Options';
                $list[1]['desc'] = '::EditSubordinatedOptionsDesc';
                $list[1]['icon'] = Displays::DEFAULT_ICON_LL;
                $list[1]['link'] = $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1])
                    . '&' . self::COMMAND_OPTION_TARGET . '=' . $subEID;
                $instanceEntity->setSelfHookList($list);
            }
            $instanceList->addItem($instanceEntity);
        }
        unset($instance);

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setEnableWarnIfEmpty(true);
        $instanceList->setPageColumns(3);
        $instanceList->display();

        // Affiche les entités à désigner comme subordonnées.
        if ($this->_unlocked
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
        ) {
            $this->_displaySimpleTitle('::AddEntitiesAsSubordinated', Displays::DEFAULT_ICON_ADD);

            $listEntities = $this->_entitiesInstance->getListEntitiesInstances();
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            foreach ($listEntities as $instance) {
                $id = $instance->getID();
                if (isset($listSubordinated[$id])
                    || $id === $connectedEID
                    || !$instance->getIsPublicKey()
                ) {
                    continue;
                }
                $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $this->_setAddEntityFlags($instanceEntity, $instance, false, false);

                $list = array();
                $list[0]['name'] = '::Add';
                $list[0]['desc'] = '::DesignateSubordinatedDesc';
                $list[0]['icon'] = Displays::DEFAULT_ICON_LL;
                $list[0]['link'] = '/?'
                    . \Nebule\Library\ActionsLinks::SIGN1 . '=f>' . $connectedEID . '>' . $id . '>' . $refSub
                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[6]
                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
                $instanceEntity->setSelfHookList($list);

                $listSubordinated[$id] = $id;
                $instanceList->addItem($instanceEntity);
            }
            unset($id, $listEntities);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->setPageColumns(3);
            $instanceList->display();

            // Désignation d'une entité par son empreinte, pour les entités
            // absentes de la liste des entités connues localement.
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $instanceForm = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instanceForm->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instanceForm->setInputValue('');
            $instanceForm->setInputName(self::COMMAND_OPTION_SUBORDINATE);
            $instanceForm->setLink('/?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[6]
                . '&' . self::COMMAND_OPTION_SUBORDINATE . '=y'
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            $instanceForm->setWithFormOpen(true);
            $instanceForm->setWithFormClose(false);
            $instanceForm->setWithSubmit(false);
            $instanceForm->setIconText('::EntityID');
            $instanceList->addItem($instanceForm);

            $instanceForm = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instanceForm->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instanceForm->setMessage('::DesignateAsSubordinated');
            $instanceForm->setInputValue('');
            $instanceForm->setInputName($this->_getTranslate('::DesignateAsSubordinated'));
            $instanceForm->setWithFormOpen(false);
            $instanceForm->setWithFormClose(true);
            $instanceForm->setWithSubmit(true);
            $instanceList->addItem($instanceForm);
            $instanceList->setPageColumns(2);
            $instanceList->display();
        }

        // État de subordination de cette instance.
        $subInstance = $this->_nebuleInstance->getSubordinationEntity();
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($subInstance instanceof \Nebule\Library\Entity
            && $subInstance->getID() !== '0'
        ) {
            $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $this->_setCommonEntityFlags($instanceEntity, $subInstance, false);
            $instanceEntity->setFlagProtection(true);
            $instanceList->addItem($instanceEntity);
            $this->_addInfo($instanceList, '::InstanceSubordinatedInfo',
                \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        } else {
            $this->_addInfo($instanceList, '::InstanceNotSubordinatedInfo',
                \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, '::SubordinationDesignationInfo',
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche le contexte de subordination en tête des vues d'options :
     * l'entité concernée par les changements d'options, la sélection d'une
     * entité subordonnée à piloter, et les boutons de synchronisation des
     * liens d'options dans les deux sens.
     */
    private function _displaySubordinationsContext(): void {
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setPageColumns(2);

        // Message de résultat d'une synchronisation.
        if ($this->_actionSyncOptionsMessage !== '') {
            $this->_addInfo($instanceList, $this->_actionSyncOptionsMessage, \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        }

        $target = $this->_getSelectedOptionTarget();
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();

        if ($target !== '') {
            // Pilotage d'une entité subordonnée.
            $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $targetInstance = $this->_cacheInstance->newEntity($target);
            $this->_setCommonEntityFlags($instanceEntity, $targetInstance, false);
            $instanceEntity->setFlagProtection(true);
            $instanceList->addItem($instanceEntity);

            $this->_addInfo($instanceList, '::PilotedEntityInfo',
                \Nebule\Library\DisplayItemIconMessage::TYPE_WARN, '::PilotedEntity');

            // Bouton de retour aux options de l'entité locale.
            $this->_displayAddButton($instanceList, '::LocalOptions', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK,
                $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]));

            // Bouton de synchronisation vers les localisations de l'entité pilotée.
            $locations = $targetInstance->getLocations('self');
            if (count($locations) > 0) {
                $this->_displayAddButton($instanceList, '::SyncOptionsLinksToLocations',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
                    $this->_getViewURL($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView())
                    . $this->_getTargetCommand()
                    . '&' . self::COMMAND_SYNC_PUSH . '=y'
                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            }
        } else {
            // Options de l'entité locale.
            if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                $this->_addInfo($instanceList, '::EditedLocalEntityInfo',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_OK, '::EditedEntity');
            }

            // Bouton de synchronisation depuis les localisations de l'entité de subordination.
            $subInstance = $this->_nebuleInstance->getSubordinationEntity();
            if ($subInstance instanceof \Nebule\Library\Entity
                && $subInstance->getID() !== '0'
            ) {
                $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $this->_setCommonEntityFlags($instanceEntity, $subInstance, false);
                $instanceEntity->setFlagProtection(true);
                $instanceList->addItem($instanceEntity);

                $locations = $subInstance->getLocations('self');
                if (count($locations) > 0) {
                    $this->_displayAddButton($instanceList, '::SyncOptionsLinksFromLocations',
                        \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
                        $this->_getViewURL($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView())
                        . '&' . self::COMMAND_SYNC_PULL . '=y'
                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
                }
            }

            // Sélection des entités subordonnées désignées par l'entité connectée.
            $listSubordinated = $this->_getSubordinatedEntitiesID($connectedEID);
            foreach ($listSubordinated as $subEID) {
                $subInstance = $this->_cacheInstance->newEntity($subEID);
                $this->_displayAddButton($instanceList, $this->_getTranslate('::PilotOptionsOf') . ' ' . $subInstance->getName(),
                    \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
                    $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]) . '&' . self::COMMAND_OPTION_TARGET . '=' . $subEID);
            }
        }

        $instanceList->display();
    }


    /**
     * Affiche les résultats des tests de sécurité en cas de problème.
     * Remplace toute autre vue tant qu'un test n'est pas OK.
     */
    private function _displayChecks(): void {
        $this->_metrologyInstance->addLog('display checks', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '8d5f0c32');
        $this->_displaySimpleTitle('::SecurityChecks');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        $checks = array(
            array($this->_applicationInstance->getCheckSecurityCryptoHash(), $this->_applicationInstance->getCheckSecurityCryptoHashMessage()),
            array($this->_applicationInstance->getCheckSecurityCryptoSym(), $this->_applicationInstance->getCheckSecurityCryptoSymMessage()),
            array($this->_applicationInstance->getCheckSecurityCryptoAsym(), $this->_applicationInstance->getCheckSecurityCryptoAsymMessage()),
            array($this->_applicationInstance->getCheckSecurityBootstrap(), $this->_applicationInstance->getCheckSecurityBootstrapMessage()),
            array($this->_applicationInstance->getCheckSecuritySign(), $this->_applicationInstance->getCheckSecuritySignMessage()),
            array($this->_applicationInstance->getCheckSecurityURL(), $this->_applicationInstance->getCheckSecurityURLMessage()),
        );
        foreach ($checks as $check) {
            if ($check[0] === 'WARN') {
                $this->_addInfo($instanceList, $check[1], \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            }
            if ($check[0] === 'ERROR') {
                $this->_addInfo($instanceList, $check[1], \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            }
        }
        if (!$this->_configurationInstance->getOptionAsBoolean('permitWrite')) {
            $this->_addInfo($instanceList, '::warn_ServNotPermitWrite', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        }
        if ($this->_nebuleInstance->getCacheInstance()->getFlushCache()) {
            $this->_addInfo($instanceList, '::warn_flushSessionAndCache', \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        }

        $instanceList->setOnePerLine();
        $instanceList->display();
    }


    /**
     * Ajoute une application à une liste d'affichage, avec son entité
     * signataire et ses états de préchargement et d'activation.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                      $hashTarget   Empreinte de l'application.
     * @param string                      $eid          Empreinte de l'entité signataire.
     * @return void
     */
    private function _displayAddApplication(\Nebule\Library\DisplayList $instanceList, string $hashTarget, string $eid): void {
        $hashTargetInstance = new \Nebule\Library\Node($this->_nebuleInstance, $hashTarget);

        $instanceApplication = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instanceApplication->setNID($hashTargetInstance);
        // Les propriétés d'une application (nom, type, couleur) sont portées par
        // des liens signés d'un maître de code ou d'une autorité locale, comme
        // toute la structure de code ; la classe sociale par défaut 'authority'
        // ne reconnaît plus les maîtres de code.
        $instanceApplication->setSocial('code');
        $instanceApplication->setName($hashTargetInstance->getProperty(References::REFERENCE_NEBULE_OBJET_NOM,'code'));
        $instanceApplication->setEnableNID(false);
        $instanceApplication->setEnableName(true);
        $instanceApplication->setEnableColor(true);
        $instanceApplication->setEnableIcon(false);
        $instanceApplication->setEnableLink(false);
        $instanceApplication->setEnableJS(false);
        $instanceApplication->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->addItem($instanceApplication);

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            $eid,
            \Nebule\Library\DisplayItem::RATIO_SHORT,
            '::SignerEID'));
        $instanceList->addItem($this->_getInfoAppNoPreload($hashTarget));
        $activated = $this->_getIsApplicationActivated($hashTarget);

        // Avec une autorité locale comme entité connectée et déverrouillée, l'état
        // d'activation peut être changé directement ; sinon il est seulement affiché.
        // Les autorités locales incluent les autorités de code, l'entité serveur,
        // l'entité par défaut et les autorités locales secondaires déclarées par liens.
        if ($this->_authoritiesInstance->getIsLocalAuthorityEID($this->_entitiesInstance->getConnectedEntityEID())
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
        ) {
            $instanceActivation = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            if ($activated) {
                // Désactivation : un lien x > application > RID d'activation, plus récent,
                // supprime les liens d'activation existants.
                $instanceActivation->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
                $instanceActivation->setMessage('::Deactivate');
                $request = 'x';
            } else {
                // Activation : un lien l > application > RID d'activation signé de l'entité.
                $instanceActivation->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
                $instanceActivation->setMessage('::Activate');
                $request = 'l';
            }
            $instanceActivation->setLink('?'
                . \Nebule\Library\ActionsLinks::SIGN_RL . '=y'
                . '&' . \Nebule\Library\ActionsLinks::SIGN_RL_REQ . '=' . $request
                . '&' . \Nebule\Library\ActionsLinks::SIGN_RL_NID . '1=' . $hashTarget
                . '&' . \Nebule\Library\ActionsLinks::SIGN_RL_NID . '2=' . References::RID_INTERFACE_APPLICATIONS_ACTIVE
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            $instanceActivation->setIconText('::Activation');
            $instanceList->addItem($instanceActivation);
        } else {
            $instanceList->addItem($this->_getInfoAppActivated($hashTarget, $activated));
        }

        // Une application non activée est refusée par le routeur.
        $instanceOpen = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceOpen->setType($activated
            ? \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY
            : \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $instanceOpen->setLink('?' . References::COMMAND_SWITCH_APPLICATION . '=' . $hashTarget);
        $instanceOpen->setLinkEnable($activated);
        $instanceOpen->setMessage($activated ? '::OpenApp' : '::NotActivated');
        $instanceOpen->setIconText('::Open');
        $instanceList->addItem($instanceOpen);

        // La synchronisation n'est permise que si les options le permettent :
        // permitSynchronizeApplication (via le groupe GroupSynchronizeApplication)
        // et permitPublicSynchronizeApplication ou une entité déverrouillée.
        $permitSynchronize = $this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeApplication')
            && ($this->_configurationInstance->getOptionAsBoolean('permitPublicSynchronizeApplication')
                || $this->_unlocked
            );
        $instanceSync = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceSync->setType($permitSynchronize
            ? \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY
            : \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $instanceSync->setLink('?' . \Nebule\Library\ActionsApplications::SYNCHRONIZE . '=' . $hashTarget
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
        $instanceSync->setLinkEnable($permitSynchronize);
        $instanceSync->setMessage($permitSynchronize ? '::SynchronizeApp' : '::NotPermit');
        $instanceSync->setIconText('::Synchronize');
        $instanceList->addItem($instanceSync);
    }


    /**
     * Retourne si l'entité connectée est dans la liste des entités autorisées
     * à changer les options : l'entité locale de serveur, ou l'entité de
     * subordination désignée par l'option 'subordinationEntity'.
     *
     * @return boolean
     */
    private function _getConnectedEntityPermitChangeOption(): bool {
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        if ($connectedEID === $this->_entitiesInstance->getServerEntityEID()) {
            return true;
        }
        $subInstance = $this->_nebuleInstance->getSubordinationEntity();
        return ($subInstance instanceof \Nebule\Library\Entity
            && $subInstance->getID() !== '0'
            && $connectedEID === $subInstance->getID());
    }


    /**
     * Retourne si l'entité connectée est autorisée à changer les options de
     * l'entité cible : pour l'entité locale (cible vide), la liste des entités
     * autorisées, c'est-à-dire l'entité locale de serveur ou l'entité de
     * subordination ; pour une autre cible, une entité subordonnée désignée
     * par l'entité connectée.
     *
     * @param string $targetEID Entité cible, vide pour l'entité locale.
     * @return boolean
     */
    private function _getConnectedEntityPermitChangeOptionOnTarget(string $targetEID): bool {
        if ($targetEID === '') {
            return $this->_getConnectedEntityPermitChangeOption();
        }
        return $this->_getEntityIsSubordinatedByConnected($targetEID);
    }

    /**
     * Retourne la liste des entités désignées comme subordonnées par une
     * entité. La désignation est un lien f > pilote > subordonnée > référence
     * de subordination, signé de l'entité pilote ; un lien x plus récent la
     * révoque. Le résultat est mis en cache pour la durée de la requête.
     *
     * @param string $pilotEID Entité qui pilote.
     * @return array
     */
    private array $_subordinatedListCache = array();
    private function _getSubordinatedEntitiesID(string $pilotEID): array {
        if ($pilotEID === '' || $pilotEID === '0') {
            return array();
        }
        if (isset($this->_subordinatedListCache[$pilotEID])) {
            return $this->_subordinatedListCache[$pilotEID];
        }

        $list = array();
        $pilotInstance = $this->_cacheInstance->newEntity($pilotEID);
        if ($pilotInstance instanceof \Nebule\Library\Entity) {
            $refSub = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_SUBORDINATION);
            $linksList = $pilotInstance->getLinksOnFields($pilotEID, '', 'f',
                $pilotEID, '', $refSub, '', 'self');
            foreach ($linksList as $link) {
                $nid2 = $link->getParsed()['bl/rl/nid2'];
                if ($nid2 !== '' && $nid2 !== '0') {
                    $list[$nid2] = $nid2;
                }
            }
        }
        $this->_subordinatedListCache[$pilotEID] = $list;
        return $list;
    }

    /**
     * Retourne si une entité est désignée comme subordonnée par l'entité
     * connectée.
     *
     * @param string $targetEID Entité cible.
     * @return boolean
     */
    private function _getEntityIsSubordinatedByConnected(string $targetEID): bool {
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        if ($connectedEID === '0') {
            return false;
        }
        $list = $this->_getSubordinatedEntitiesID($connectedEID);
        return isset($list[$targetEID]);
    }

    /**
     * Retourne l'entité subordonnée sélectionnée pour le pilotage des
     * options, parmi celles désignées par l'entité connectée. Retourne une
     * chaine vide pour les options de l'entité locale. Le résultat est mis en
     * cache pour la durée de la requête.
     *
     * @return string
     */
    private string $_selectedOptionTarget = '';
    private bool $_selectedOptionTargetLoaded = false;
    private function _getSelectedOptionTarget(): string {
        if ($this->_selectedOptionTargetLoaded) {
            return $this->_selectedOptionTarget;
        }
        $this->_selectedOptionTargetLoaded = true;

        $arg = $this->getFilterInput(self::COMMAND_OPTION_TARGET, FILTER_FLAG_ENCODE_LOW);
        if ($arg !== ''
            && \Nebule\Library\Node::checkNID($arg, false, false)
            && $this->_getEntityIsSubordinatedByConnected($arg)
        ) {
            $this->_selectedOptionTarget = $arg;
        }
        return $this->_selectedOptionTarget;
    }

    /**
     * Retourne l'argument URL de sélection de l'entité subordonnée, avec le
     * préfixe de séparation, ou une chaine vide pour l'entité locale.
     *
     * @return string
     */
    private function _getTargetCommand(): string {
        $target = $this->_getSelectedOptionTarget();
        if ($target === '') {
            return '';
        }
        return '&' . self::COMMAND_OPTION_TARGET . '=' . $target;
    }

    /**
     * Retourne la valeur d'une option pour une entité pilotée : le contenu de
     * l'objet valeur du lien d'option le plus récent, signé de l'entité
     * connectée, trouvé localement pour cette entité. Retourne une chaine
     * vide si aucun lien n'est connu.
     *
     * @param string $targetEID  Entité pilotée.
     * @param string $optionName Nom de l'option.
     * @return string
     */
    private function _getOptionValueFromTarget(string $targetEID, string $optionName): string {
        $targetInstance = $this->_cacheInstance->newEntity($targetEID);
        if (!$targetInstance instanceof \Nebule\Library\Entity) {
            return '';
        }
        $rid = $this->getNidFromData(References::REFERENCE_NEBULE_OPTION . '/' . $optionName);
        $connectedEID = $this->_entitiesInstance->getGhostEntityEID();
        $linksList = $targetInstance->getLinksOnFields($connectedEID, '', 'l',
            $targetEID, '', $rid, '', 'all');

        $newest = null;
        $newestDate = '';
        foreach ($linksList as $link) {
            $date = $link->getDate();
            if ($newest === null || strcmp($date, $newestDate) > 0) {
                $newest = $link;
                $newestDate = $date;
            }
        }
        if ($newest === null) {
            return '';
        }
        $valueInstance = new \Nebule\Library\Node($this->_nebuleInstance, $newest->getParsed()['bl/rl/nid2']);
        return trim($valueInstance->readOneLineAsText());
    }

    /**
     * Retourne la liste des références d'options, une par option déclarée.
     * Le résultat est mis en cache pour la durée de la requête.
     *
     * @return array
     */
    private ?array $_listOptionsRIDCache = null;
    private function _getListOptionsRID(): array {
        if ($this->_listOptionsRIDCache !== null) {
            return $this->_listOptionsRIDCache;
        }
        $list = array();
        foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $optionName) {
            $list[] = $this->getNidFromData(References::REFERENCE_NEBULE_OPTION . '/' . $optionName);
        }
        $this->_listOptionsRIDCache = $list;
        return $list;
    }


    /**
     * Retourne si une action locale de gestion des autorités ou du
     * recouvrement est permise pour l'entité donnée.
     *
     * @param \Nebule\Library\Entity $eid
     * @return boolean
     */
    private function _permitAction(\Nebule\Library\Entity $eid): bool {
        if ($this->_unlocked
            && (
                ($eid->getID() === $this->_entitiesInstance->getServerEntityEID()
                    && $this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority')
                )
                ||
                ($eid->getID() === $this->_entitiesInstance->getDefaultEntityEID()
                    && $this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsAuthority')
                )
            )
            && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitUploadLink'))
        ) {
            return true;
        }
        return false;
    }


    /**
     * Positionne les drapeaux d'affichage communs à une entité.
     *
     * @param DisplayObject $instance Item d'affichage à compléter.
     * @param Entity $eid Entité à afficher.
     * @param bool $setEnableFlags
     * @return void
     */
    private function _setCommonEntityFlags(\Nebule\Library\DisplayObject $instance, \Nebule\Library\Entity $eid, bool $setEnableFlags = true): void {
        $instance->setNID($eid);
        $instance->setEnableNID(false);
        $instance->setEnableName(true);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableRefs(false);
        $instance->setEnableFlags($setEnableFlags);
        if ($setEnableFlags) {
            $instance->setEnableFlagProtection(true);
            $instance->setEnableFlagObfuscate(false);
            $instance->setEnableFlagUnlocked(true);
            $instance->setEnableFlagState(true);
            $instance->setEnableFlagEmotions(false);
        }
        $instance->setEnableStatus(true);
        $instance->setEnableContent(false);
        $instance->setEnableActions(true);
        $instance->setEnableJS(false);
        $instance->setEnableLink2Refs(false);
        $instance->setEnableLink(true);
        $instance->setStatus('');
        $instance->setFlagMessage($this->_getIsInstanceOrDefault($eid)); // FIXME ne fonctionne pas
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
    }

    /**
     * Positionne les drapeaux d'affichage d'une entité candidate à un ajout
     * comme autorité locale ou comme entité de recouvrement.
     *
     * @param \Nebule\Library\DisplayObject $instance    Item d'affichage à compléter.
     * @param \Nebule\Library\Entity        $eid         Entité à afficher.
     * @param boolean                        $enableRefs Affiche le lien vers l'entité signataire.
     * @return void
     */
    private function _setAddEntityFlags(\Nebule\Library\DisplayObject $instance, \Nebule\Library\Entity $eid, bool $enableRefs, bool $setEnableFlags = true): void {
        $instance->setNID($eid);
        $instance->setEnableNID(false);
        $instance->setEnableName(true);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableRefs($enableRefs);
        $instance->setEnableFlags($setEnableFlags);
        if ($setEnableFlags) {
            $instance->setEnableFlagProtection(false);
            $instance->setEnableFlagObfuscate(false);
            $instance->setEnableFlagUnlocked(true);
            $instance->setEnableFlagState(true);
            $instance->setEnableFlagEmotions(false);
        }
        $instance->setEnableStatus(false);
        $instance->setEnableContent(false);
        $instance->setEnableActions(true);
        $instance->setEnableJS(false);
        $instance->setEnableLink(true);
        $instance->setStatus('');
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
    }


    /**
     * Retourne le marqueur d'entité instance du serveur ou par défaut.
     *
     * @param \Nebule\Library\Entity $eid
     * @return string
     */
    private function _getIsInstanceOrDefault(\Nebule\Library\Entity $eid): string {
        $message = '';
        if ($eid->getID() === $this->_entitiesInstance->getServerEntityEID()) {
            $message = $this->_getTranslate('::InstanceEntity');
        }
        if ($eid->getID() === $this->_entitiesInstance->getDefaultEntityEID()) {
            if ($message !== '') {
                $message .= ', ';
            }
            $message .= $this->_getTranslate('::DefaultEntity');
        }
        return $message;
    }


    /**
     * Retourne l'état de préchargement d'une application.
     * Suit la sémantique du routeur (014_router.php::_getApplicationRelatedLink) :
     * un lien l > IID > RID_INTERFACE_APPLICATIONS_DIRECT signé d'un maître
     * de code ou d'une autorité locale désigne une application sans préchargement.
     *
     * @param string $application Empreinte de l'application.
     * @return \Nebule\Library\DisplayInformation
     */
    private function _getInfoAppNoPreload(string $application): \Nebule\Library\DisplayInformation {
        $instance = new \Nebule\Library\Node($this->_nebuleInstance, $application);
        $linksList = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $application,
            'bl/rl/nid2' => References::RID_INTERFACE_APPLICATIONS_DIRECT,
            'bl/rl/nid3' => '',
            'bl/rl/nid4' => '',
        );
        $instance->getLinks($linksList, $filter, 'code');
        if (count($linksList) > 0) {
            return $this->_addInfoShort(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY, '::NoPreload', \Nebule\Library\DisplayItem::RATIO_SHORT, 'Preload');
        }
        return $this->_addInfoShort(\Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION, '::OkPreload', \Nebule\Library\DisplayItem::RATIO_SHORT, 'Preload');
    }

    /**
     * Retourne l'item d'affichage de l'état d'activation d'une application.
     *
     * @param string $application Empreinte de l'application.
     * @param bool $activated Etat d'activation, calculé par _getIsApplicationActivated().
     * @return \Nebule\Library\DisplayInformation
     */
    private function _getInfoAppActivated(string $application, bool $activated): \Nebule\Library\DisplayInformation {
        if ($activated) {
            return $this->_addInfoShort(\Nebule\Library\DisplayItemIconMessage::TYPE_OK, '::Activated', \Nebule\Library\DisplayItem::RATIO_SHORT, 'Activation');
        }
        return $this->_addInfoShort(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, '::NotActivated', \Nebule\Library\DisplayItem::RATIO_SHORT, 'Activation');
    }

    /**
     * Retourne si l'application est activée par un lien signé d'une autorité.
     * Suit la sémantique du routeur (014_router.php::_getApplicationRelatedLink) :
     * un lien l > IID > RID_INTERFACE_APPLICATIONS_ACTIVE signé d'un maître
     * de code ou d'une autorité locale active l'application ; sans lien,
     * l'application n'est pas activée.
     *
     * @param string $application Empreinte de l'application.
     * @return boolean
     */
    private function _getIsApplicationActivated(string $application): bool {
        $instance = new \Nebule\Library\Node($this->_nebuleInstance, $application);
        $linksList = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $application,
            'bl/rl/nid2' => References::RID_INTERFACE_APPLICATIONS_ACTIVE,
            'bl/rl/nid3' => '',
            'bl/rl/nid4' => '',
        );
        $instance->getLinks($linksList, $filter, 'code');
        return count($linksList) > 0;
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
     * Retourne la traduction d'un message par l'instance de traduction de
     * l'application, avec repli sur la langue par défaut. À utiliser pour les
     * libellés passés à des fonctions d'affichage qui ne traduisent pas.
     *
     * @param string $text Message ou clef de traduction.
     * @return string
     */
    private function _getTranslate(string $text): string {
        if ($this->_translateInstance === null) {
            $this->_translateInstance = $this->_applicationInstance->getTranslateInstance();
        }
        return $this->_translateInstance->getTranslate($text);
    }


    /**
     * Retourne la clef de traduction du nom d'une catégorie d'options.
     * Les catégories sont les valeurs brutes de Configuration::OPTIONS_CATEGORIES,
     * reprises dans MODULE_OPTIONS_CATEGORY_VIEWS ; les clefs de traduction sont
     * de la forme '::OptionCategory<Category>'.
     *
     * @param string $optionCategory Nom de catégorie brute, comme 'Global' ou 'I/O'.
     * @return string
     */
    private function _getOptionCategoryKey(string $optionCategory): string {
        return '::OptionCategory' . str_replace('/', '', $optionCategory);
    }


    /**
     * Affiche un bouton de retour à la vue de menu.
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
     * Affiche un bouton à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                      $message      Message ou clef de traduction.
     * @param string                      $type         Type d'icône du bouton.
     * @param string                      $link         URL cible du bouton.
     * @return void
     */
    private function _displayAddButton(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $link): void {
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage($message);
        $instance->setSocial('all');
        $instance->setType($type);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setLink($link);
        $instanceList->addItem($instance);
    }


    /**
     * Retourne un item d'information à ajouter à une liste d'affichage.
     *
     * @param string $type     Type d'icône du message.
     * @param string $message  Message ou clef de traduction.
     * @param string $ratio    Ratio d'affichage.
     * @param string $iconText Titre de l'icône.
     * @return \Nebule\Library\DisplayInformation
     */
    private function _addInfoShort(string $type, string $message, string $ratio, string $iconText): \Nebule\Library\DisplayInformation {
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setType($type);
        if (str_starts_with($message, '::')) {
            $instance->setMessage($message);
        } else {
            $instance->setBrutMessage($message);
        }
        $instance->setRatio($ratio);
        $instance->setIconText($iconText);
        return $instance;
    }


    /**
     * Ajoute un message d'information à une liste d'affichage.
     *
     * @param \Nebule\Library\DisplayList $instanceList Liste à compléter.
     * @param string                      $message      Message ou clef de traduction.
     * @param string                      $type         Type d'icône du message.
     * @param string                      $title        Titre de l'icône, vide pour aucun.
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
     * @param \Nebule\Library\DisplayList $instanceList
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
     * @param \Nebule\Library\DisplayList $instanceList
     * @return void
     */
    private function _addBlankLine(\Nebule\Library\DisplayList $instanceList): void {
        $instance = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
        $instanceList->addItem($instance);
    }


    public CONST array TRANSLATE_TABLE = [
        'fr-fr' => [
            '::ModuleName' => "Module d'options",
            '::MenuName' => 'Options',
            '::ModuleDescription' => "Module d'affichage de la configuration de l'instance",
            '::ModuleHelp' => "Ce module affiche la configuration courante de l'instance : options, applications, autorités et entités de recouvrement. Les autorités locales peuvent modifier une partie de cette configuration.",
            '::NoPreload' => 'Non préchargé',
            '::OkPreload' => 'Préchargé',
            '::Activated' => 'Activé',
            '::NotActivated' => 'Désactivé',
            '::NotPermit' => 'Non autorisé',
            '::Activate' => 'Activer',
            '::Deactivate' => 'Désactiver',
            '::Open' => 'Lancer',
            '::OpenApp' => "Lancer l'application",
            '::Synchronize' => 'Synchroniser',
            '::SynchronizeApp' => "Synchroniser l'application",
            '::EntityUnlocked' => 'Entité déverrouillée',
            '::EntityLocked' => 'Entité verrouillée',
            '::SubordinateAlready' => "Cette entité est déjà désignée comme subordonnée par l'entité connectée.",
            '::SubordinateDone' => 'Entité désignée comme subordonnée.',
            '::SubordinateNotDone' => "Impossible de désigner l'entité comme subordonnée.",
            '::Options' => 'Options',
            '::GlobalAuthorities' => 'Autorités globales',
            '::LocalAuthorities' => 'Autorités locales',
            '::Applications' => 'Applications',
            '::LocalRecovery' => 'Recouvrement local',
            '::Subordinations' => 'Subordinations',
            '::MenuInfo' => "L'application « option » affiche les configurations courantes comme les options, les applications et les entités aux capacités particulières. Les autorités locales peuvent modifier une partie de ces configurations.",
            '::OptionCategoryGlobal' => 'Global',
            '::OptionCategoryObjects' => 'Objets',
            '::OptionCategoryLinks' => 'Liens',
            '::OptionCategoryEntities' => 'Entités',
            '::OptionCategoryGroups' => 'Groupes',
            '::OptionCategoryConversations' => 'Conversations',
            '::OptionCategoryCurrencies' => 'Monnaies',
            '::OptionCategoryApplications' => 'Applications',
            '::OptionCategoryLogs' => 'Journaux',
            '::OptionCategoryCryptography' => 'Cryptographie',
            '::OptionCategoryIO' => 'E/S',
            '::OptionCategoryDisplay' => 'Affichage',
            '::OptionsList' => 'Liste des options',
            '::OptionsTypeInfo' => "Le type d'une option peut être « string », « boolean » ou « integer ». Le type est défini à la construction et ne peut pas être changé.<br/>&nbsp;",
            '::OptionsStatusInfo' => "L'état d'une option peut être :<br/>- utile : sa valeur doit être changée pour un fonctionnement normal.<br/>- prudence : sa valeur peut être changée pour un fonctionnement normal, mais attention, cela peut réduire la disponibilité ou la stabilité.<br/>- critique : sa valeur ne devrait pas être changée pour un fonctionnement normal, elle est critique pour la sécurité. Être sûr que ce n'est pas une erreur.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "La protection d'une option peut être :<br/>- inscriptible : la valeur peut être changée par un lien.<br/>- forcée : la valeur a été changée dans le fichier d'environnement local. Elle ne peut pas être changée par lien.<br/>- verrouillée : l'option est définie comme non modifiable par lien. Elle peut être surchargée dans le fichier d'environnement local.<br/>&nbsp;",
            '::Status' => 'État',
            '::Category' => 'Catégorie',
            '::Type' => 'Type',
            '::ChangeValue' => 'Changer la valeur',
            '::NotConnected' => 'Non connecté',
            '::CurrentValue' => 'Valeur courante',
            '::DefaultValue' => 'Valeur par défaut',
            '::Description' => 'Description',
            '::optNotWriteable' => 'Non inscriptible',
            '::optForcedOnConfigFile' => 'Forcée sur le fichier de configuration',
            '::optIsDefaultValue' => 'Est la valeur par défaut',
            '::optCritUseful' => 'utile',
            '::optCritCareful' => 'prudence',
            '::optCritCritical' => 'critique',
            '::optStateDefault' => '%s, par défaut',
            '::optStateChanged' => '%s, modifiée',
            '::GlobalAuthoritiesInfo' => "Les autorités globales sont des entités avec des capacités particulières sur les choses communes comme le code. Les autorités globales ne peuvent pas être supprimées ou désactivées.",
            '::Remove' => 'Supprimer',
            '::Add' => 'Ajouter',
            '::AuthorityReloadInfo' => "Sur la suppression d'une autorité, un second rechargement de la page est nécessaire pour mettre à jour la liste.",
            '::AddEntitiesAsLocalAuthority' => 'Ajouter des entités comme autorité locale',
            '::NewAuthorityReloadInfo' => "Sur l'ajout d'une nouvelle autorité, un second rechargement de la page est nécessaire pour mettre à jour la liste.",
            '::LocalAuthoritiesInfo' => "Les autorités locales sont des entités avec des capacités particulières sur le serveur local.",
            '::LocalAuthoritiesOrigins' => "Les autorités locales ont deux origines :<br />1 : Autorités forcées, définies par les options de configuration. Elles sont marquées comme « forcée ».<br />2 : Autorités désignées par des liens signés par l'entité serveur ou l'entité par défaut.",
            '::LocalAuthoritiesRemoval' => "Une autorité désignée par un lien peut être supprimée.<br />Les autorités forcées ne peuvent pas être supprimées, elles sont définies par deux options du fichier d'environnement : « permitServerEntityAsAuthority » et « permitDefaultEntityAsAuthority ».",
            '::SignerEID' => 'EID signataire',
            '::Activation' => 'Activation',
            '::ApplicationsListInfo' => "Différentes applications peuvent être utilisées. L'application à utiliser peut être sélectionnée depuis la liste sur l'<a href=\"?a=1\">application 1</a> ou ici sur cette liste.<br/>À tout moment, il est possible de basculer vers une autre application et de revenir plus tard à la première sans perdre le travail en cours ou l'authentification.",
            '::ApplicationsActivationInfo' => "Une application peut être activée ou désactivée.<br/>Pour être utilisable, chaque application doit être activée sur la liste ici. Sans activation, l'amorçage refuse de charger une application.<br/>Pour être activée, une application doit l'être avec un lien généré par une autorité locale.<br/>Par défaut, l'application « option » est automatiquement activée et ne peut pas être désactivée.",
            '::ApplicationsSyncInfo' => "Toutes les applications peuvent être synchronisées pour récupérer les dernières mises à jour.<br/>La synchronisation doit être permise avec l'option <i>permitSynchronizeApplication</i> et si nécessaire avec l'option <i>permitPublicSynchronizeApplication</i>.",
            '::ApplicationsDeclarationInfo' => "Chaque application est déclarée par le <a href=\"http://code.master.nebule.org\">maître du code</a> ou par une autorité locale et peut être mise à jour par une autorité locale.<br/>Au premier chargement d'une application, un préchargement permet d'améliorer l'expérience utilisateur. Le préchargement peut être désactivé pour une application par le maître du code ou par une autorité locale.",
            '::RecoveryReloadInfo' => "Sur la suppression d'une entité de recouvrement, un second rechargement de la page est nécessaire pour mettre à jour la liste.",
            '::AddEntitiesAsRecovery' => 'Ajouter des entités comme entité de recouvrement',
            '::NewRecoveryReloadInfo' => "Sur l'ajout d'une nouvelle entité de recouvrement, un second rechargement de la page est nécessaire pour mettre à jour la liste.",
            '::RecoveryUnprotectInfo' => "Les entités de recouvrement peuvent, si nécessaire, déprotéger un objet. Cela peut être un choix de sécurité en entreprise ou une contrainte légale dans certains pays.",
            '::RecoveryShareInfo' => "Quelle que soit l'entité qui protège un objet, la protection est automatiquement et silencieusement partagée avec les entités de recouvrement. Toutes les entités de recouvrement sont affichées ici, aucune n'est cachée.",
            '::RecoveryAddRemoveInfo' => "Une entité peut être ajoutée comme entité de recouvrement et ensuite supprimée. Les entités marquées comme entité instance ou entité par défaut ne peuvent pas être supprimées, elles sont forcées par deux options du fichier d'environnement : « permitServerEntityAsRecovery » et « permitDefaultEntityAsRecovery ».",
            '::RemoveSubordinationDesc' => "Supprimer la subordination de cette entité par l'entité connectée.",
            '::EditSubordinatedOptionsDesc' => "Éditer les options de cette entité subordonnée.",
            '::AddEntitiesAsSubordinated' => 'Ajouter des entités comme subordonnées',
            '::DesignateSubordinatedDesc' => "Désigner cette entité comme subordonnée par l'entité connectée.",
            '::EntityID' => "Empreinte de l'entité",
            '::DesignateAsSubordinated' => 'Désigner comme subordonnée',
            '::InstanceSubordinatedInfo' => "Cette instance est subordonnée à cette entité, désignée par l'option « subordinationEntity » du fichier d'environnement. Ses liens d'options ont priorité sur ceux de l'entité locale.",
            '::InstanceNotSubordinatedInfo' => "Cette instance n'est pas subordonnée. Pour être pilotée, une entité doit être désignée par l'option « subordinationEntity » du fichier d'environnement.",
            '::SubordinationDesignationInfo' => "Toute entité peut désigner des entités subordonnées par des liens. Les liens d'options qu'elle écrit pour une entité subordonnée ne sont appliqués par une instance que si celle-ci la désigne par l'option « subordinationEntity » de son fichier d'environnement.",
            '::SubordinatedNoLocation' => "L'entité subordonnée n'a pas de localisation.",
            '::PilotedEntity' => 'Entité pilotée',
            '::PilotedEntityInfo' => "Les options sont éditées pour cette entité subordonnée, pas pour l'entité locale. Les liens sont appliqués par l'instance de cette entité si elle désigne l'entité connectée par son option « subordinationEntity ».",
            '::LocalOptions' => 'Options locales',
            '::SyncOptionsLinksToLocations' => "Synchroniser les liens d'options vers les localisations",
            '::EditedEntity' => 'Entité éditée',
            '::EditedLocalEntityInfo' => "Les options sont éditées pour l'entité locale de cette instance.",
            '::SyncOptionsLinksFromLocations' => "Synchroniser les liens d'options depuis les localisations",
            '::PilotOptionsOf' => 'Piloter les options de',
            '::InstanceEntity' => 'Entité instance',
            '::DefaultEntity' => 'Entité par défaut',
            '::NoSubordinationEntity' => "Aucune entité de subordination désignée dans le fichier d'environnement.",
            '::SubordinationNoLocation' => "L'entité de subordination n'a pas de localisation.",
            '::SyncPullDone' => "Liens d'options synchronisés depuis les localisations de subordination. Un second rechargement de la page est nécessaire pour mettre à jour les options.",
            '::SyncPullNoLinks' => "Aucun lien d'options trouvé sur les localisations de subordination.",
            '::PushTargetNotSubordinated' => "L'entité sélectionnée n'est pas désignée comme subordonnée par l'entité connectée.",
            '::PushNoLinksToSync' => "Aucun lien d'options à synchroniser pour cette entité subordonnée.",
            '::SyncPushDone' => "Liens d'options synchronisés vers les localisations subordonnées.",
            '::SyncPushFail' => "Impossible de synchroniser les liens d'options vers les localisations subordonnées.",
        ],
        'en-en' => [
            '::ModuleName' => 'Option module',
            '::MenuName' => 'Options',
            '::ModuleDescription' => 'Instance configuration display module',
            '::ModuleHelp' => "This module displays the current instance configuration: options, applications, authorities and recovery entities. Local authorities can modify part of this configuration.",
            '::NoPreload' => 'Not preloaded',
            '::OkPreload' => 'Preloaded',
            '::Activated' => 'Activated',
            '::NotActivated' => 'Not activated',
            '::NotPermit' => 'Not permitted',
            '::Activate' => 'Activate',
            '::Deactivate' => 'Deactivate',
            '::Open' => 'Open',
            '::OpenApp' => 'Open application',
            '::Synchronize' => 'Synchronize',
            '::SynchronizeApp' => 'Synchronize application',
            '::EntityUnlocked' => 'Entity unlocked',
            '::EntityLocked' => 'Entity locked',
            '::SubordinateAlready' => 'This entity is already designated as subordinated by the connected entity.',
            '::SubordinateDone' => 'Entity designated as subordinated.',
            '::SubordinateNotDone' => 'Unable to designate the entity as subordinated.',
            '::Options' => 'Options',
            '::GlobalAuthorities' => 'Global authorities',
            '::LocalAuthorities' => 'Local authorities',
            '::Applications' => 'Applications',
            '::LocalRecovery' => 'Local recovery',
            '::Subordinations' => 'Subordinations',
            '::MenuInfo' => "The 'option' application display current configurations such as options, applications and entities with special capabilities. Local authorities can modify some of those configurations.",
            '::OptionCategoryGlobal' => 'Global',
            '::OptionCategoryObjects' => 'Objects',
            '::OptionCategoryLinks' => 'Links',
            '::OptionCategoryEntities' => 'Entities',
            '::OptionCategoryGroups' => 'Groups',
            '::OptionCategoryConversations' => 'Conversations',
            '::OptionCategoryCurrencies' => 'Currencies',
            '::OptionCategoryApplications' => 'Applications',
            '::OptionCategoryLogs' => 'Logs',
            '::OptionCategoryCryptography' => 'Cryptography',
            '::OptionCategoryIO' => 'I/O',
            '::OptionCategoryDisplay' => 'Display',
            '::OptionsList' => 'Options list',
            '::OptionsTypeInfo' => "The type of option can be 'string', 'boolean' or 'integer'. The type is defined by construct and can't be changed.<br/>&nbsp;",
            '::OptionsStatusInfo' => "Status of an option can be :<br/>- useful : it's value have to be changed for normal operation.<br/>- careful : it's value can be changed for normal operation but be careful this may reduce availability or stability.<br/>- critical : it's value should not be changed for normal operation, it's critical for the security. Be sure it's not an error.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "Protection of an option can be :<br/>- writable : the value can be changed with a link.<br/>- forced : the value have been changed in the local environment file. It can't be changed by link.<br/>- locked : the option is defined as it's value can't be changed by link. It can be overridden in the local environment file.<br/>&nbsp;",
            '::Status' => 'Status',
            '::Category' => 'Category',
            '::Type' => 'Type',
            '::ChangeValue' => 'Change value',
            '::NotConnected' => 'Not connected',
            '::CurrentValue' => 'Current value',
            '::DefaultValue' => 'Default value',
            '::Description' => 'Description',
            '::optNotWriteable' => 'Not writeable',
            '::optForcedOnConfigFile' => 'Forced on config file',
            '::optIsDefaultValue' => 'Is default value',
            '::optCritUseful' => 'useful',
            '::optCritCareful' => 'careful',
            '::optCritCritical' => 'critical',
            '::optStateDefault' => '%s, by default',
            '::optStateChanged' => '%s, changed',
            '::GlobalAuthoritiesInfo' => "The global authorities are entities with specials capabilities on common things like code. Global authorities can't be removed or disabled.",
            '::Remove' => 'Remove',
            '::Add' => 'Add',
            '::AuthorityReloadInfo' => 'On authority removing, need a second page reload to update the list.',
            '::AddEntitiesAsLocalAuthority' => 'Add entities as local authority',
            '::NewAuthorityReloadInfo' => 'On new authority add, need a second page reload to update the list.',
            '::LocalAuthoritiesInfo' => 'The local authorities are entities with specials capabilities on local server.',
            '::LocalAuthoritiesOrigins' => "Local authorities have two origins:<br />1: Forced authorities, set by configuration options. They are marked as 'is forced'.<br />2: Authorities designated by links signed by the server entity or the default entity.",
            '::LocalAuthoritiesRemoval' => "An authority designated by a link can be removed.<br />Forced authorities can't be removed, they are set by two options on the environment file : 'permitServerEntityAsAuthority' and 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'Signer EID',
            '::Activation' => 'Activation',
            '::ApplicationsListInfo' => 'Many different applications can be used. The application to use can be selected from the list on <a href="?a=1">application 1</a> or here on this list.<br/>At any time you can switch to another application and come back later to the first one without losing work in progress or authentication.',
            '::ApplicationsActivationInfo' => "An application can be enabled or disabled.<br/>To be usable, each application have to be enabled on the list here. Without activation, the bootstrap refuse to load an application.<br/>To be enabled, an application have to be activated with a link generated by a local authority.<br/>By default, the application 'option' is automatically enabled and can't be disabled.",
            '::ApplicationsSyncInfo' => 'All applications can be synchronized to get last updates.<br/>Synchronization must be enabled with the option <i>permitSynchronizeApplication</i> and if needed with the option <i>permitPublicSynchronizeApplication</i>.',
            '::ApplicationsDeclarationInfo' => 'Each application is declared by the <a href="http://code.master.nebule.org">code master</a> or by a local authority and can be updated by a local authority.<br/>On first loading of an application, a preload permit to enhance the user experience. The preload can be disabled for an application by the code master or by a local authority.',
            '::RecoveryReloadInfo' => 'On recovery removing, need a second page reload to update the list.',
            '::AddEntitiesAsRecovery' => 'Add entities as recovery',
            '::NewRecoveryReloadInfo' => 'On new recovery add, need a second page reload to update the list.',
            '::RecoveryUnprotectInfo' => 'The recovery entities can, if needed, unprotect an object. This can be a security choose in an enterprise or legal contraint in some countries.',
            '::RecoveryShareInfo' => 'Whatever the entity that protect an object, the protection is automatically and silently shared with recovery entities. All recovery entities are displayed here, none are hidden.',
            '::RecoveryAddRemoveInfo' => "An entity can be added as recovery entity and later can be removed. Entities marqued as instance entity or default entity can't be removed, they are forced by two options on the environment file : 'permitServerEntityAsRecovery' and 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Remove the subordination of this entity by the connected entity.',
            '::EditSubordinatedOptionsDesc' => 'Edit the options of this subordinated entity.',
            '::AddEntitiesAsSubordinated' => 'Add entities as subordinated',
            '::DesignateSubordinatedDesc' => 'Designate this entity as subordinated by the connected entity.',
            '::EntityID' => 'Entity ID',
            '::DesignateAsSubordinated' => 'Designate as subordinated',
            '::InstanceSubordinatedInfo' => "This instance is subordinated to this entity, designated by the option 'subordinationEntity' on the environment file. Its options links have priority over the local entity's ones.",
            '::InstanceNotSubordinatedInfo' => "This instance is not subordinated. To be piloted, an entity has to be designated by the option 'subordinationEntity' on the environment file.",
            '::SubordinationDesignationInfo' => "Any entity can designate subordinated entities with links. The options links it writes for a subordinated entity are only applied by an instance if this instance designates it by the option 'subordinationEntity' on its environment file.",
            '::SubordinatedNoLocation' => 'The subordinated entity has no location.',
            '::PilotedEntity' => 'Piloted entity',
            '::PilotedEntityInfo' => "The options are edited for this subordinated entity, not for the local entity. The links are applied by the instance of this entity if it designates the connected entity by its option 'subordinationEntity'.",
            '::LocalOptions' => 'Local options',
            '::SyncOptionsLinksToLocations' => 'Synchronize options links to locations',
            '::EditedEntity' => 'Edited entity',
            '::EditedLocalEntityInfo' => 'The options are edited for the local entity of this instance.',
            '::SyncOptionsLinksFromLocations' => 'Synchronize options links from locations',
            '::PilotOptionsOf' => 'Pilot options of',
            '::InstanceEntity' => 'Instance entity',
            '::DefaultEntity' => 'Default entity',
            '::NoSubordinationEntity' => 'No subordination entity designated on the environment file.',
            '::SubordinationNoLocation' => 'The subordination entity has no location.',
            '::SyncPullDone' => 'Options links synchronized from the subordination locations. Need a second page reload to update options.',
            '::SyncPullNoLinks' => 'No options links found on the subordination locations.',
            '::PushTargetNotSubordinated' => 'The selected entity is not designated as subordinated by the connected entity.',
            '::PushNoLinksToSync' => 'No options links to synchronize for this subordinated entity.',
            '::SyncPushDone' => 'Options links synchronized to the subordinated locations.',
            '::SyncPushFail' => 'Unable to synchronize options links to the subordinated locations.',
        ],
        'es-co' => [
            '::ModuleName' => 'Módulo de opciones',
            '::MenuName' => 'Opciones',
            '::ModuleDescription' => 'Módulo de visualización de la configuración de la instancia',
            '::ModuleHelp' => 'Este módulo muestra la configuración actual de la instancia: opciones, aplicaciones, autoridades y entidades de recuperación. Las autoridades locales pueden modificar parte de esta configuración.',
            '::NoPreload' => 'Sin precarga',
            '::OkPreload' => 'Precargada',
            '::Activated' => 'Activada',
            '::NotActivated' => 'No activada',
            '::NotPermit' => 'No permitido',
            '::Activate' => 'Activar',
            '::Deactivate' => 'Desactivar',
            '::Open' => 'Abrir',
            '::OpenApp' => 'Abrir la aplicación',
            '::Synchronize' => 'Sincronizar',
            '::SynchronizeApp' => 'Sincronizar la aplicación',
            '::EntityUnlocked' => 'Entidad desbloqueada',
            '::EntityLocked' => 'Entidad bloqueada',
            '::SubordinateAlready' => 'Esta entidad ya está designada como subordinada por la entidad conectada.',
            '::SubordinateDone' => 'Entidad designada como subordinada.',
            '::SubordinateNotDone' => 'No se puede designar la entidad como subordinada.',
            '::Options' => 'Opciones',
            '::GlobalAuthorities' => 'Autoridades globales',
            '::LocalAuthorities' => 'Autoridades locales',
            '::Applications' => 'Aplicaciones',
            '::LocalRecovery' => 'Recuperación local',
            '::Subordinations' => 'Subordinaciones',
            '::MenuInfo' => "La aplicación 'option' muestra las configuraciones actuales como las opciones, las aplicaciones y las entidades con capacidades especiales. Las autoridades locales pueden modificar parte de estas configuraciones.",
            '::OptionCategoryGlobal' => 'Global',
            '::OptionCategoryObjects' => 'Objetos',
            '::OptionCategoryLinks' => 'Enlaces',
            '::OptionCategoryEntities' => 'Entidades',
            '::OptionCategoryGroups' => 'Grupos',
            '::OptionCategoryConversations' => 'Conversaciones',
            '::OptionCategoryCurrencies' => 'Monedas',
            '::OptionCategoryApplications' => 'Aplicaciones',
            '::OptionCategoryLogs' => 'Registros',
            '::OptionCategoryCryptography' => 'Criptografía',
            '::OptionCategoryIO' => 'E/S',
            '::OptionCategoryDisplay' => 'Visualización',
            '::OptionsList' => 'Lista de opciones',
            '::OptionsTypeInfo' => "El tipo de una opción puede ser 'string', 'boolean' o 'integer'. El tipo se define en la construcción y no se puede cambiar.<br/>&nbsp;",
            '::OptionsStatusInfo' => "El estado de una opción puede ser :<br/>- útil : su valor debe cambiarse para un funcionamiento normal.<br/>- cuidado : su valor puede cambiarse para un funcionamiento normal, pero cuidado, esto puede reducir la disponibilidad o la estabilidad.<br/>- crítico : su valor no debería cambiarse para un funcionamiento normal, es crítico para la seguridad. Estar seguro de que no es un error.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "La protección de una opción puede ser :<br/>- escribible : el valor puede cambiarse con un enlace.<br/>- forzada : el valor ha sido cambiado en el archivo de entorno local. No puede cambiarse por enlace.<br/>- bloqueada : la opción se define con un valor que no puede cambiarse por enlace. Puede sobrescribirse en el archivo de entorno local.<br/>&nbsp;",
            '::Status' => 'Estado',
            '::Category' => 'Categoría',
            '::Type' => 'Tipo',
            '::ChangeValue' => 'Cambiar el valor',
            '::NotConnected' => 'No conectado',
            '::CurrentValue' => 'Valor actual',
            '::DefaultValue' => 'Valor por defecto',
            '::Description' => 'Descripción',
            '::optNotWriteable' => 'No escribible',
            '::optForcedOnConfigFile' => 'Forzada en el archivo de configuración',
            '::optIsDefaultValue' => 'Es el valor por defecto',
            '::optCritUseful' => 'útil',
            '::optCritCareful' => 'cuidado',
            '::optCritCritical' => 'crítico',
            '::optStateDefault' => '%s, por defecto',
            '::optStateChanged' => '%s, modificada',
            '::GlobalAuthoritiesInfo' => "Las autoridades globales son entidades con capacidades especiales sobre las cosas comunes como el código. Las autoridades globales no se pueden quitar ni desactivar.",
            '::Remove' => 'Quitar',
            '::Add' => 'Añadir',
            '::AuthorityReloadInfo' => 'Al quitar una autoridad, se necesita una segunda recarga de la página para actualizar la lista.',
            '::AddEntitiesAsLocalAuthority' => 'Añadir entidades como autoridad local',
            '::NewAuthorityReloadInfo' => 'Al añadir una nueva autoridad, se necesita una segunda recarga de la página para actualizar la lista.',
            '::LocalAuthoritiesInfo' => 'Las autoridades locales son entidades con capacidades especiales sobre el servidor local.',
            '::LocalAuthoritiesOrigins' => "Las autoridades locales tienen dos orígenes:<br />1: Autoridades forzadas, definidas por las opciones de configuración. Están marcadas como 'forzada'.<br />2: Autoridades designadas por enlaces firmados por la entidad servidor o la entidad por defecto.",
            '::LocalAuthoritiesRemoval' => "Una autoridad designada por un enlace se puede quitar.<br />Las autoridades forzadas no se pueden quitar, están definidas por dos opciones del archivo de entorno : 'permitServerEntityAsAuthority' y 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'EID firmante',
            '::Activation' => 'Activación',
            '::ApplicationsListInfo' => 'Se pueden usar muchas aplicaciones diferentes. La aplicación a usar se puede seleccionar desde la lista de la <a href="?a=1">aplicación 1</a> o aquí en esta lista.<br/>En cualquier momento se puede cambiar a otra aplicación y volver más tarde a la primera sin perder el trabajo en curso o la autenticación.',
            '::ApplicationsActivationInfo' => "Una aplicación se puede activar o desactivar.<br/>Para ser utilizable, cada aplicación tiene que estar activada en la lista de aquí. Sin activación, el arranque se niega a cargar una aplicación.<br/>Para estar activada, una aplicación tiene que activarse con un enlace generado por una autoridad local.<br/>Por defecto, la aplicación 'option' se activa automáticamente y no se puede desactivar.",
            '::ApplicationsSyncInfo' => 'Todas las aplicaciones se pueden sincronizar para obtener las últimas actualizaciones.<br/>La sincronización debe permitirse con la opción <i>permitSynchronizeApplication</i> y si es necesario con la opción <i>permitPublicSynchronizeApplication</i>.',
            '::ApplicationsDeclarationInfo' => 'Cada aplicación es declarada por el <a href="http://code.master.nebule.org">maestro del código</a> o por una autoridad local y puede ser actualizada por una autoridad local.<br/>En la primera carga de una aplicación, una precarga permite mejorar la experiencia del usuario. La precarga se puede desactivar para una aplicación por el maestro del código o por una autoridad local.',
            '::RecoveryReloadInfo' => 'Al quitar una entidad de recuperación, se necesita una segunda recarga de la página para actualizar la lista.',
            '::AddEntitiesAsRecovery' => 'Añadir entidades como entidad de recuperación',
            '::NewRecoveryReloadInfo' => 'Al añadir una nueva entidad de recuperación, se necesita una segunda recarga de la página para actualizar la lista.',
            '::RecoveryUnprotectInfo' => 'Las entidades de recuperación pueden, si es necesario, desproteger un objeto. Esto puede ser una elección de seguridad en una empresa o una obligación legal en algunos países.',
            '::RecoveryShareInfo' => 'Sea cual sea la entidad que protege un objeto, la protección se comparte automática y silenciosamente con las entidades de recuperación. Todas las entidades de recuperación se muestran aquí, ninguna está oculta.',
            '::RecoveryAddRemoveInfo' => "Una entidad se puede añadir como entidad de recuperación y más tarde se puede quitar. Las entidades marcadas como entidad instancia o entidad por defecto no se pueden quitar, están forzadas por dos opciones del archivo de entorno : 'permitServerEntityAsRecovery' y 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Quitar la subordinación de esta entidad por la entidad conectada.',
            '::EditSubordinatedOptionsDesc' => 'Editar las opciones de esta entidad subordinada.',
            '::AddEntitiesAsSubordinated' => 'Añadir entidades como subordinadas',
            '::DesignateSubordinatedDesc' => 'Designar esta entidad como subordinada por la entidad conectada.',
            '::EntityID' => 'ID de entidad',
            '::DesignateAsSubordinated' => 'Designar como subordinada',
            '::InstanceSubordinatedInfo' => "Esta instancia está subordinada a esta entidad, designada por la opción 'subordinationEntity' del archivo de entorno. Sus enlaces de opciones tienen prioridad sobre los de la entidad local.",
            '::InstanceNotSubordinatedInfo' => "Esta instancia no está subordinada. Para ser pilotada, una entidad tiene que ser designada por la opción 'subordinationEntity' del archivo de entorno.",
            '::SubordinationDesignationInfo' => "Cualquier entidad puede designar entidades subordinadas con enlaces. Los enlaces de opciones que escribe para una entidad subordinada solo los aplica una instancia si esta la designa por la opción 'subordinationEntity' de su archivo de entorno.",
            '::SubordinatedNoLocation' => 'La entidad subordinada no tiene localización.',
            '::PilotedEntity' => 'Entidad pilotada',
            '::PilotedEntityInfo' => "Las opciones se editan para esta entidad subordinada, no para la entidad local. Los enlaces los aplica la instancia de esta entidad si designa a la entidad conectada por su opción 'subordinationEntity'.",
            '::LocalOptions' => 'Opciones locales',
            '::SyncOptionsLinksToLocations' => 'Sincronizar los enlaces de opciones hacia las localizaciones',
            '::EditedEntity' => 'Entidad editada',
            '::EditedLocalEntityInfo' => 'Las opciones se editan para la entidad local de esta instancia.',
            '::SyncOptionsLinksFromLocations' => 'Sincronizar los enlaces de opciones desde las localizaciones',
            '::PilotOptionsOf' => 'Pilotar las opciones de',
            '::InstanceEntity' => 'Entidad instancia',
            '::DefaultEntity' => 'Entidad por defecto',
            '::NoSubordinationEntity' => 'Ninguna entidad de subordinación designada en el archivo de entorno.',
            '::SubordinationNoLocation' => 'La entidad de subordinación no tiene localización.',
            '::SyncPullDone' => 'Enlaces de opciones sincronizados desde las localizaciones de subordinación. Se necesita una segunda recarga de la página para actualizar las opciones.',
            '::SyncPullNoLinks' => 'No se han encontrado enlaces de opciones en las localizaciones de subordinación.',
            '::PushTargetNotSubordinated' => 'La entidad seleccionada no está designada como subordinada por la entidad conectada.',
            '::PushNoLinksToSync' => 'No hay enlaces de opciones que sincronizar para esta entidad subordinada.',
            '::SyncPushDone' => 'Enlaces de opciones sincronizados hacia las localizaciones subordinadas.',
            '::SyncPushFail' => 'No se pueden sincronizar los enlaces de opciones hacia las localizaciones subordinadas.',
        ],
        'de-de' => [
            '::ModuleName' => 'Optionsmodul',
            '::MenuName' => 'Optionen',
            '::ModuleDescription' => 'Modul zur Anzeige der Instanzkonfiguration',
            '::ModuleHelp' => 'Dieses Modul zeigt die aktuelle Konfiguration der Instanz: Optionen, Anwendungen, Autoritäten und Wiederherstellungs-Entitäten. Lokale Autoritäten können einen Teil dieser Konfiguration ändern.',
            '::NoPreload' => 'Nicht vorgeladen',
            '::OkPreload' => 'Vorgeladen',
            '::Activated' => 'Aktiviert',
            '::NotActivated' => 'Nicht aktiviert',
            '::NotPermit' => 'Nicht erlaubt',
            '::Activate' => 'Aktivieren',
            '::Deactivate' => 'Deaktivieren',
            '::Open' => 'Öffnen',
            '::OpenApp' => 'Anwendung öffnen',
            '::Synchronize' => 'Synchronisieren',
            '::SynchronizeApp' => 'Anwendung synchronisieren',
            '::EntityUnlocked' => 'Entität entriegelt',
            '::EntityLocked' => 'Entität gesperrt',
            '::SubordinateAlready' => 'Diese Entität ist bereits von der verbundenen Entität als untergeordnet gekennzeichnet.',
            '::SubordinateDone' => 'Entität als untergeordnet gekennzeichnet.',
            '::SubordinateNotDone' => 'Die Entität kann nicht als untergeordnet gekennzeichnet werden.',
            '::Options' => 'Optionen',
            '::GlobalAuthorities' => 'Globale Autoritäten',
            '::LocalAuthorities' => 'Lokale Autoritäten',
            '::Applications' => 'Anwendungen',
            '::LocalRecovery' => 'Lokale Wiederherstellung',
            '::Subordinations' => 'Unterordnungen',
            '::MenuInfo' => "Die Anwendung 'option' zeigt aktuelle Konfigurationen wie Optionen, Anwendungen und Entitäten mit besonderen Fähigkeiten. Lokale Autoritäten können einen Teil dieser Konfigurationen ändern.",
            '::OptionCategoryGlobal' => 'Global',
            '::OptionCategoryObjects' => 'Objekte',
            '::OptionCategoryLinks' => 'Verknüpfungen',
            '::OptionCategoryEntities' => 'Entitäten',
            '::OptionCategoryGroups' => 'Gruppen',
            '::OptionCategoryConversations' => 'Unterhaltungen',
            '::OptionCategoryCurrencies' => 'Währungen',
            '::OptionCategoryApplications' => 'Anwendungen',
            '::OptionCategoryLogs' => 'Protokolle',
            '::OptionCategoryCryptography' => 'Kryptographie',
            '::OptionCategoryIO' => 'E/A',
            '::OptionCategoryDisplay' => 'Anzeige',
            '::OptionsList' => 'Optionsliste',
            '::OptionsTypeInfo' => "Der Typ einer Option kann 'string', 'boolean' oder 'integer' sein. Der Typ ist konstruktionsbedingt festgelegt und kann nicht geändert werden.<br/>&nbsp;",
            '::OptionsStatusInfo' => 'Der Status einer Option kann sein:<br/>- nützlich: ihr Wert muss für den normalen Betrieb geändert werden.<br/>- vorsichtig: ihr Wert kann für den normalen Betrieb geändert werden, aber Vorsicht, dies kann die Verfügbarkeit oder Stabilität verringern.<br/>- kritisch: ihr Wert sollte für den normalen Betrieb nicht geändert werden, er ist kritisch für die Sicherheit. Sicher sein, dass es kein Fehler ist.<br/>&nbsp;',
            '::OptionsProtectionInfo' => 'Der Schutz einer Option kann sein:<br/>- schreibbar: der Wert kann mit einer Verknüpfung geändert werden.<br/>- erzwungen: der Wert wurde in der lokalen Umgebungsdatei geändert. Er kann nicht per Verknüpfung geändert werden.<br/>- gesperrt: die Option ist so definiert, dass ihr Wert nicht per Verknüpfung geändert werden kann. Sie kann in der lokalen Umgebungsdatei außer Kraft gesetzt werden.<br/>&nbsp;',
            '::Status' => 'Status',
            '::Category' => 'Kategorie',
            '::Type' => 'Typ',
            '::ChangeValue' => 'Wert ändern',
            '::NotConnected' => 'Nicht verbunden',
            '::CurrentValue' => 'Aktueller Wert',
            '::DefaultValue' => 'Standardwert',
            '::Description' => 'Beschreibung',
            '::optNotWriteable' => 'Nicht schreibbar',
            '::optForcedOnConfigFile' => 'In der Konfigurationsdatei erzwungen',
            '::optIsDefaultValue' => 'Ist der Standardwert',
            '::optCritUseful' => 'nützlich',
            '::optCritCareful' => 'vorsichtig',
            '::optCritCritical' => 'kritisch',
            '::optStateDefault' => '%s, standardmäßig',
            '::optStateChanged' => '%s, geändert',
            '::GlobalAuthoritiesInfo' => 'Die globalen Autoritäten sind Entitäten mit besonderen Fähigkeiten für gemeinsame Dinge wie Code. Globale Autoritäten können nicht entfernt oder deaktiviert werden.',
            '::Remove' => 'Entfernen',
            '::Add' => 'Hinzufügen',
            '::AuthorityReloadInfo' => 'Beim Entfernen einer Autorität ist ein zweites Neuladen der Seite nötig, um die Liste zu aktualisieren.',
            '::AddEntitiesAsLocalAuthority' => 'Entitäten als lokale Autorität hinzufügen',
            '::NewAuthorityReloadInfo' => 'Beim Hinzufügen einer neuen Autorität ist ein zweites Neuladen der Seite nötig, um die Liste zu aktualisieren.',
            '::LocalAuthoritiesInfo' => 'Die lokalen Autoritäten sind Entitäten mit besonderen Fähigkeiten auf dem lokalen Server.',
            '::LocalAuthoritiesOrigins' => "Lokale Autoritäten haben zwei Ursprünge:<br />1: Erzwungene Autoritäten, die durch Konfigurationsoptionen gesetzt sind. Sie sind als 'erzwungen' markiert.<br />2: Autoritäten, die durch Verknüpfungen gekennzeichnet sind, die von der Server-Entität oder der Standard-Entität signiert wurden.",
            '::LocalAuthoritiesRemoval' => "Eine durch eine Verknüpfung gekennzeichnete Autorität kann entfernt werden.<br />Erzwungene Autoritäten können nicht entfernt werden, sie werden durch zwei Optionen der Umgebungsdatei gesetzt: 'permitServerEntityAsAuthority' und 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'Unterzeichner-EID',
            '::Activation' => 'Aktivierung',
            '::ApplicationsListInfo' => 'Es können viele verschiedene Anwendungen verwendet werden. Die zu verwendende Anwendung kann aus der Liste der <a href="?a=1">Anwendung 1</a> oder hier in dieser Liste gewählt werden.<br/>Jederzeit kann zu einer anderen Anwendung gewechselt und später zur ersten zurückgekehrt werden, ohne laufende Arbeit oder Authentifizierung zu verlieren.',
            '::ApplicationsActivationInfo' => "Eine Anwendung kann aktiviert oder deaktiviert werden.<br/>Um nutzbar zu sein, muss jede Anwendung hier in der Liste aktiviert sein. Ohne Aktivierung verweigert der Bootstrap das Laden einer Anwendung.<br/>Um aktiviert zu werden, muss eine Anwendung mit einer von einer lokalen Autorität erzeugten Verknüpfung aktiviert werden.<br/>Standardmäßig ist die Anwendung 'option' automatisch aktiviert und kann nicht deaktiviert werden.",
            '::ApplicationsSyncInfo' => 'Alle Anwendungen können synchronisiert werden, um die letzten Updates zu erhalten.<br/>Die Synchronisierung muss mit der Option <i>permitSynchronizeApplication</i> und falls nötig mit der Option <i>permitPublicSynchronizeApplication</i> erlaubt sein.',
            '::ApplicationsDeclarationInfo' => 'Jede Anwendung wird vom <a href="http://code.master.nebule.org">Code-Master</a> oder von einer lokalen Autorität deklariert und kann von einer lokalen Autorität aktualisiert werden.<br/>Beim ersten Laden einer Anwendung verbessert ein Vorabladen die Nutzererfahrung. Das Vorabladen kann für eine Anwendung vom Code-Master oder von einer lokalen Autorität deaktiviert werden.',
            '::RecoveryReloadInfo' => 'Beim Entfernen einer Wiederherstellungs-Entität ist ein zweites Neuladen der Seite nötig, um die Liste zu aktualisieren.',
            '::AddEntitiesAsRecovery' => 'Entitäten als Wiederherstellungs-Entität hinzufügen',
            '::NewRecoveryReloadInfo' => 'Beim Hinzufügen einer neuen Wiederherstellungs-Entität ist ein zweites Neuladen der Seite nötig, um die Liste zu aktualisieren.',
            '::RecoveryUnprotectInfo' => 'Die Wiederherstellungs-Entitäten können bei Bedarf ein Objekt entschützen. Das kann eine Sicherheitsentscheidung in einem Unternehmen oder eine gesetzliche Vorgabe in manchen Ländern sein.',
            '::RecoveryShareInfo' => 'Unabhängig davon, welche Entität ein Objekt schützt, wird der Schutz automatisch und stillschweigend mit den Wiederherstellungs-Entitäten geteilt. Alle Wiederherstellungs-Entitäten werden hier angezeigt, keine ist verborgen.',
            '::RecoveryAddRemoveInfo' => "Eine Entität kann als Wiederherstellungs-Entität hinzugefügt und später wieder entfernt werden. Als Instanz-Entität oder Standard-Entität markierte Entitäten können nicht entfernt werden, sie werden durch zwei Optionen der Umgebungsdatei erzwungen: 'permitServerEntityAsRecovery' und 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Die Unterordnung dieser Entität durch die verbundene Entität entfernen.',
            '::EditSubordinatedOptionsDesc' => 'Die Optionen dieser untergeordneten Entität bearbeiten.',
            '::AddEntitiesAsSubordinated' => 'Entitäten als untergeordnet hinzufügen',
            '::DesignateSubordinatedDesc' => 'Diese Entität als untergeordnet durch die verbundene Entität kennzeichnen.',
            '::EntityID' => 'Entitäts-ID',
            '::DesignateAsSubordinated' => 'Als untergeordnet kennzeichnen',
            '::InstanceSubordinatedInfo' => "Diese Instanz ist dieser Entität untergeordnet, die durch die Option 'subordinationEntity' in der Umgebungsdatei bezeichnet ist. Ihre Options-Verknüpfungen haben Vorrang vor denen der lokalen Entität.",
            '::InstanceNotSubordinatedInfo' => "Diese Instanz ist nicht untergeordnet. Um gesteuert zu werden, muss eine Entität durch die Option 'subordinationEntity' in der Umgebungsdatei bezeichnet werden.",
            '::SubordinationDesignationInfo' => "Jede Entität kann mit Verknüpfungen untergeordnete Entitäten kennzeichnen. Die Options-Verknüpfungen, die sie für eine untergeordnete Entität schreibt, werden von einer Instanz nur angewendet, wenn diese Instanz sie durch die Option 'subordinationEntity' in ihrer Umgebungsdatei bezeichnet.",
            '::SubordinatedNoLocation' => 'Die untergeordnete Entität hat keinen Standort.',
            '::PilotedEntity' => 'Gesteuerte Entität',
            '::PilotedEntityInfo' => "Die Optionen werden für diese untergeordnete Entität bearbeitet, nicht für die lokale Entität. Die Verknüpfungen werden von der Instanz dieser Entität angewendet, wenn sie die verbundene Entität durch ihre Option 'subordinationEntity' bezeichnet.",
            '::LocalOptions' => 'Lokale Optionen',
            '::SyncOptionsLinksToLocations' => 'Options-Verknüpfungen zu den Standorten synchronisieren',
            '::EditedEntity' => 'Bearbeitete Entität',
            '::EditedLocalEntityInfo' => 'Die Optionen werden für die lokale Entität dieser Instanz bearbeitet.',
            '::SyncOptionsLinksFromLocations' => 'Options-Verknüpfungen von den Standorten synchronisieren',
            '::PilotOptionsOf' => 'Optionen steuern von',
            '::InstanceEntity' => 'Instanz-Entität',
            '::DefaultEntity' => 'Standard-Entität',
            '::NoSubordinationEntity' => 'Keine Unterordnungs-Entität in der Umgebungsdatei bezeichnet.',
            '::SubordinationNoLocation' => 'Die Unterordnungs-Entität hat keinen Standort.',
            '::SyncPullDone' => 'Options-Verknüpfungen von den Unterordnungs-Standorten synchronisiert. Ein zweites Neuladen der Seite ist nötig, um die Optionen zu aktualisieren.',
            '::SyncPullNoLinks' => 'Keine Options-Verknüpfungen auf den Unterordnungs-Standorten gefunden.',
            '::PushTargetNotSubordinated' => 'Die ausgewählte Entität ist nicht von der verbundenen Entität als untergeordnet gekennzeichnet.',
            '::PushNoLinksToSync' => 'Keine Options-Verknüpfungen für diese untergeordnete Entität zu synchronisieren.',
            '::SyncPushDone' => 'Options-Verknüpfungen zu den untergeordneten Standorten synchronisiert.',
            '::SyncPushFail' => 'Die Options-Verknüpfungen können nicht zu den untergeordneten Standorten synchronisiert werden.',
        ],
        'es-es' => [
            '::ModuleName' => 'Módulo de opciones',
            '::MenuName' => 'Opciones',
            '::ModuleDescription' => 'Módulo de visualización de la configuración de la instancia',
            '::ModuleHelp' => 'Este módulo muestra la configuración actual de la instancia: opciones, aplicaciones, autoridades y entidades de recuperación. Las autoridades locales pueden modificar parte de esta configuración.',
            '::NoPreload' => 'Sin precarga',
            '::OkPreload' => 'Precargada',
            '::Activated' => 'Activada',
            '::NotActivated' => 'No activada',
            '::NotPermit' => 'No permitido',
            '::Activate' => 'Activar',
            '::Deactivate' => 'Desactivar',
            '::Open' => 'Abrir',
            '::OpenApp' => 'Abrir la aplicación',
            '::Synchronize' => 'Sincronizar',
            '::SynchronizeApp' => 'Sincronizar la aplicación',
            '::EntityUnlocked' => 'Entidad desbloqueada',
            '::EntityLocked' => 'Entidad bloqueada',
            '::SubordinateAlready' => 'Esta entidad ya está designada como subordinada por la entidad conectada.',
            '::SubordinateDone' => 'Entidad designada como subordinada.',
            '::SubordinateNotDone' => 'No se puede designar la entidad como subordinada.',
            '::Options' => 'Opciones',
            '::GlobalAuthorities' => 'Autoridades globales',
            '::LocalAuthorities' => 'Autoridades locales',
            '::Applications' => 'Aplicaciones',
            '::LocalRecovery' => 'Recuperación local',
            '::Subordinations' => 'Subordinaciones',
            '::MenuInfo' => "La aplicación 'option' muestra las configuraciones actuales como las opciones, las aplicaciones y las entidades con capacidades especiales. Las autoridades locales pueden modificar parte de estas configuraciones.",
            '::OptionCategoryGlobal' => 'Global',
            '::OptionCategoryObjects' => 'Objetos',
            '::OptionCategoryLinks' => 'Enlaces',
            '::OptionCategoryEntities' => 'Entidades',
            '::OptionCategoryGroups' => 'Grupos',
            '::OptionCategoryConversations' => 'Conversaciones',
            '::OptionCategoryCurrencies' => 'Monedas',
            '::OptionCategoryApplications' => 'Aplicaciones',
            '::OptionCategoryLogs' => 'Registros',
            '::OptionCategoryCryptography' => 'Criptografía',
            '::OptionCategoryIO' => 'E/S',
            '::OptionCategoryDisplay' => 'Visualización',
            '::OptionsList' => 'Lista de opciones',
            '::OptionsTypeInfo' => "El tipo de una opción puede ser 'string', 'boolean' o 'integer'. El tipo se define en la construcción y no se puede cambiar.<br/>&nbsp;",
            '::OptionsStatusInfo' => "El estado de una opción puede ser :<br/>- útil : su valor debe cambiarse para un funcionamiento normal.<br/>- cuidado : su valor puede cambiarse para un funcionamiento normal, pero cuidado, esto puede reducir la disponibilidad o la estabilidad.<br/>- crítico : su valor no debería cambiarse para un funcionamiento normal, es crítico para la seguridad. Estar seguro de que no es un error.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "La protección de una opción puede ser :<br/>- escribible : el valor puede cambiarse con un enlace.<br/>- forzada : el valor ha sido cambiado en el archivo de entorno local. No puede cambiarse por enlace.<br/>- bloqueada : la opción se define con un valor que no puede cambiarse por enlace. Puede sobrescribirse en el archivo de entorno local.<br/>&nbsp;",
            '::Status' => 'Estado',
            '::Category' => 'Categoría',
            '::Type' => 'Tipo',
            '::ChangeValue' => 'Cambiar el valor',
            '::NotConnected' => 'No conectado',
            '::CurrentValue' => 'Valor actual',
            '::DefaultValue' => 'Valor por defecto',
            '::Description' => 'Descripción',
            '::optNotWriteable' => 'No escribible',
            '::optForcedOnConfigFile' => 'Forzada en el archivo de configuración',
            '::optIsDefaultValue' => 'Es el valor por defecto',
            '::optCritUseful' => 'útil',
            '::optCritCareful' => 'cuidado',
            '::optCritCritical' => 'crítico',
            '::optStateDefault' => '%s, por defecto',
            '::optStateChanged' => '%s, modificada',
            '::GlobalAuthoritiesInfo' => "Las autoridades globales son entidades con capacidades especiales sobre las cosas comunes como el código. Las autoridades globales no se pueden quitar ni desactivar.",
            '::Remove' => 'Quitar',
            '::Add' => 'Añadir',
            '::AuthorityReloadInfo' => 'Al quitar una autoridad, se necesita una segunda recarga de la página para actualizar la lista.',
            '::AddEntitiesAsLocalAuthority' => 'Añadir entidades como autoridad local',
            '::NewAuthorityReloadInfo' => 'Al añadir una nueva autoridad, se necesita una segunda recarga de la página para actualizar la lista.',
            '::LocalAuthoritiesInfo' => 'Las autoridades locales son entidades con capacidades especiales sobre el servidor local.',
            '::LocalAuthoritiesOrigins' => "Las autoridades locales tienen dos orígenes:<br />1: Autoridades forzadas, definidas por las opciones de configuración. Están marcadas como 'forzada'.<br />2: Autoridades designadas por enlaces firmados por la entidad servidor o la entidad por defecto.",
            '::LocalAuthoritiesRemoval' => "Una autoridad designada por un enlace se puede quitar.<br />Las autoridades forzadas no se pueden quitar, están definidas por dos opciones del archivo de entorno : 'permitServerEntityAsAuthority' y 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'EID firmante',
            '::Activation' => 'Activación',
            '::ApplicationsListInfo' => 'Se pueden usar muchas aplicaciones diferentes. La aplicación a usar se puede seleccionar desde la lista de la <a href="?a=1">aplicación 1</a> o aquí en esta lista.<br/>En cualquier momento se puede cambiar a otra aplicación y volver más tarde a la primera sin perder el trabajo en curso o la autenticación.',
            '::ApplicationsActivationInfo' => "Una aplicación se puede activar o desactivar.<br/>Para ser utilizable, cada aplicación tiene que estar activada en la lista de aquí. Sin activación, el arranque se niega a cargar una aplicación.<br/>Para estar activada, una aplicación tiene que activarse con un enlace generado por una autoridad local.<br/>Por defecto, la aplicación 'option' se activa automáticamente y no se puede desactivar.",
            '::ApplicationsSyncInfo' => 'Todas las aplicaciones se pueden sincronizar para obtener las últimas actualizaciones.<br/>La sincronización debe permitirse con la opción <i>permitSynchronizeApplication</i> y si es necesario con la opción <i>permitPublicSynchronizeApplication</i>.',
            '::ApplicationsDeclarationInfo' => 'Cada aplicación es declarada por el <a href="http://code.master.nebule.org">maestro del código</a> o por una autoridad local y puede ser actualizada por una autoridad local.<br/>En la primera carga de una aplicación, una precarga permite mejorar la experiencia del usuario. La precarga se puede desactivar para una aplicación por el maestro del código o por una autoridad local.',
            '::RecoveryReloadInfo' => 'Al quitar una entidad de recuperación, se necesita una segunda recarga de la página para actualizar la lista.',
            '::AddEntitiesAsRecovery' => 'Añadir entidades como entidad de recuperación',
            '::NewRecoveryReloadInfo' => 'Al añadir una nueva entidad de recuperación, se necesita una segunda recarga de la página para actualizar la lista.',
            '::RecoveryUnprotectInfo' => 'Las entidades de recuperación pueden, si es necesario, desproteger un objeto. Esto puede ser una elección de seguridad en una empresa o una obligación legal en algunos países.',
            '::RecoveryShareInfo' => 'Sea cual sea la entidad que protege un objeto, la protección se comparte automática y silenciosamente con las entidades de recuperación. Todas las entidades de recuperación se muestran aquí, ninguna está oculta.',
            '::RecoveryAddRemoveInfo' => "Una entidad se puede añadir como entidad de recuperación y más tarde se puede quitar. Las entidades marcadas como entidad instancia o entidad por defecto no se pueden quitar, están forzadas por dos opciones del archivo de entorno : 'permitServerEntityAsRecovery' y 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Quitar la subordinación de esta entidad por la entidad conectada.',
            '::EditSubordinatedOptionsDesc' => 'Editar las opciones de esta entidad subordinada.',
            '::AddEntitiesAsSubordinated' => 'Añadir entidades como subordinadas',
            '::DesignateSubordinatedDesc' => 'Designar esta entidad como subordinada por la entidad conectada.',
            '::EntityID' => 'ID de entidad',
            '::DesignateAsSubordinated' => 'Designar como subordinada',
            '::InstanceSubordinatedInfo' => "Esta instancia está subordinada a esta entidad, designada por la opción 'subordinationEntity' del archivo de entorno. Sus enlaces de opciones tienen prioridad sobre los de la entidad local.",
            '::InstanceNotSubordinatedInfo' => "Esta instancia no está subordinada. Para ser pilotada, una entidad tiene que ser designada por la opción 'subordinationEntity' del archivo de entorno.",
            '::SubordinationDesignationInfo' => "Cualquier entidad puede designar entidades subordinadas con enlaces. Los enlaces de opciones que escribe para una entidad subordinada solo los aplica una instancia si esta la designa por la opción 'subordinationEntity' de su archivo de entorno.",
            '::SubordinatedNoLocation' => 'La entidad subordinada no tiene localización.',
            '::PilotedEntity' => 'Entidad pilotada',
            '::PilotedEntityInfo' => "Las opciones se editan para esta entidad subordinada, no para la entidad local. Los enlaces los aplica la instancia de esta entidad si designa a la entidad conectada por su opción 'subordinationEntity'.",
            '::LocalOptions' => 'Opciones locales',
            '::SyncOptionsLinksToLocations' => 'Sincronizar los enlaces de opciones hacia las localizaciones',
            '::EditedEntity' => 'Entidad editada',
            '::EditedLocalEntityInfo' => 'Las opciones se editan para la entidad local de esta instancia.',
            '::SyncOptionsLinksFromLocations' => 'Sincronizar los enlaces de opciones desde las localizaciones',
            '::PilotOptionsOf' => 'Pilotar las opciones de',
            '::InstanceEntity' => 'Entidad instancia',
            '::DefaultEntity' => 'Entidad por defecto',
            '::NoSubordinationEntity' => 'Ninguna entidad de subordinación designada en el archivo de entorno.',
            '::SubordinationNoLocation' => 'La entidad de subordinación no tiene localización.',
            '::SyncPullDone' => 'Enlaces de opciones sincronizados desde las localizaciones de subordinación. Se necesita una segunda recarga de la página para actualizar las opciones.',
            '::SyncPullNoLinks' => 'No se han encontrado enlaces de opciones en las localizaciones de subordinación.',
            '::PushTargetNotSubordinated' => 'La entidad seleccionada no está designada como subordinada por la entidad conectada.',
            '::PushNoLinksToSync' => 'No hay enlaces de opciones que sincronizar para esta entidad subordinada.',
            '::SyncPushDone' => 'Enlaces de opciones sincronizados hacia las localizaciones subordinadas.',
            '::SyncPushFail' => 'No se pueden sincronizar los enlaces de opciones hacia las localizaciones subordinadas.',
        ],
        'it-it' => [
            '::ModuleName' => 'Modulo opzioni',
            '::MenuName' => 'Opzioni',
            '::ModuleDescription' => "Modulo di visualizzazione della configurazione dell'istanza",
            '::ModuleHelp' => "Questo modulo mostra la configurazione attuale dell'istanza: opzioni, applicazioni, autorità ed entità di recupero. Le autorità locali possono modificare parte di questa configurazione.",
            '::NoPreload' => 'Non precaricata',
            '::OkPreload' => 'Precaricata',
            '::Activated' => 'Attivata',
            '::NotActivated' => 'Non attivata',
            '::NotPermit' => 'Non consentito',
            '::Activate' => 'Attiva',
            '::Deactivate' => 'Disattiva',
            '::Open' => 'Apri',
            '::OpenApp' => "Apri l'applicazione",
            '::Synchronize' => 'Sincronizza',
            '::SynchronizeApp' => "Sincronizza l'applicazione",
            '::EntityUnlocked' => 'Entità sbloccata',
            '::EntityLocked' => 'Entità bloccata',
            '::SubordinateAlready' => "Questa entità è già designata come subordinata dall'entità connessa.",
            '::SubordinateDone' => 'Entità designata come subordinata.',
            '::SubordinateNotDone' => 'Impossibile designare l\'entità come subordinata.',
            '::Options' => 'Opzioni',
            '::GlobalAuthorities' => 'Autorità globali',
            '::LocalAuthorities' => 'Autorità locali',
            '::Applications' => 'Applicazioni',
            '::LocalRecovery' => 'Recupero locale',
            '::Subordinations' => 'Subordinazioni',
            '::MenuInfo' => "L'applicazione 'option' mostra le configurazioni attuali come opzioni, applicazioni ed entità con capacità speciali. Le autorità locali possono modificare parte di queste configurazioni.",
            '::OptionCategoryGlobal' => 'Globale',
            '::OptionCategoryObjects' => 'Oggetti',
            '::OptionCategoryLinks' => 'Collegamenti',
            '::OptionCategoryEntities' => 'Entità',
            '::OptionCategoryGroups' => 'Gruppi',
            '::OptionCategoryConversations' => 'Conversazioni',
            '::OptionCategoryCurrencies' => 'Valute',
            '::OptionCategoryApplications' => 'Applicazioni',
            '::OptionCategoryLogs' => 'Registri',
            '::OptionCategoryCryptography' => 'Crittografia',
            '::OptionCategoryIO' => 'I/O',
            '::OptionCategoryDisplay' => 'Visualizzazione',
            '::OptionsList' => 'Elenco delle opzioni',
            '::OptionsTypeInfo' => "Il tipo di un'opzione può essere 'string', 'boolean' o 'integer'. Il tipo è definito in costruzione e non può essere cambiato.<br/>&nbsp;",
            '::OptionsStatusInfo' => "Lo stato di un'opzione può essere :<br/>- utile : il suo valore deve essere cambiato per un funzionamento normale.<br/>- attenzione : il suo valore può essere cambiato per un funzionamento normale, ma attenzione, questo può ridurre la disponibilità o la stabilità.<br/>- critico : il suo valore non dovrebbe essere cambiato per un funzionamento normale, è critico per la sicurezza. Essere sicuri che non sia un errore.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "La protezione di un'opzione può essere :<br/>- scrivibile : il valore può essere cambiato con un collegamento.<br/>- forzata : il valore è stato cambiato nel file d'ambiente locale. Non può essere cambiato tramite collegamento.<br/>- bloccata : l'opzione è definita in modo che il suo valore non possa essere cambiato tramite collegamento. Può essere sovrascritta nel file d'ambiente locale.<br/>&nbsp;",
            '::Status' => 'Stato',
            '::Category' => 'Categoria',
            '::Type' => 'Tipo',
            '::ChangeValue' => 'Cambia il valore',
            '::NotConnected' => 'Non connesso',
            '::CurrentValue' => 'Valore attuale',
            '::DefaultValue' => 'Valore predefinito',
            '::Description' => 'Descrizione',
            '::optNotWriteable' => 'Non scrivibile',
            '::optForcedOnConfigFile' => 'Forzata nel file di configurazione',
            '::optIsDefaultValue' => 'È il valore predefinito',
            '::optCritUseful' => 'utile',
            '::optCritCareful' => 'attenzione',
            '::optCritCritical' => 'critico',
            '::optStateDefault' => '%s, predefinito',
            '::optStateChanged' => '%s, modificato',
            '::GlobalAuthoritiesInfo' => 'Le autorità globali sono entità con capacità speciali sulle cose comuni come il codice. Le autorità globali non possono essere rimosse né disattivate.',
            '::Remove' => 'Rimuovi',
            '::Add' => 'Aggiungi',
            '::AuthorityReloadInfo' => "Alla rimozione di un'autorità, serve un secondo ricaricamento della pagina per aggiornare l'elenco.",
            '::AddEntitiesAsLocalAuthority' => 'Aggiungi entità come autorità locale',
            '::NewAuthorityReloadInfo' => "All'aggiunta di una nuova autorità, serve un secondo ricaricamento della pagina per aggiornare l'elenco.",
            '::LocalAuthoritiesInfo' => 'Le autorità locali sono entità con capacità speciali sul server locale.',
            '::LocalAuthoritiesOrigins' => "Le autorità locali hanno due origini:<br />1: Autorità forzate, impostate dalle opzioni di configurazione. Sono contrassegnate come 'forzata'.<br />2: Autorità designate da collegamenti firmati dall'entità server o dall'entità predefinita.",
            '::LocalAuthoritiesRemoval' => "Un'autorità designata da un collegamento può essere rimossa.<br />Le autorità forzate non possono essere rimosse, sono impostate da due opzioni del file d'ambiente : 'permitServerEntityAsAuthority' e 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'EID del firmatario',
            '::Activation' => 'Attivazione',
            '::ApplicationsListInfo' => "Possono essere usate molte applicazioni diverse. L'applicazione da usare può essere selezionata dall'elenco dell'<a href=\"?a=1\">applicazione 1</a> o qui in questo elenco.<br/>In ogni momento si può passare a un'altra applicazione e tornare poi alla prima senza perdere il lavoro in corso o l'autenticazione.",
            '::ApplicationsActivationInfo' => "Un'applicazione può essere attivata o disattivata.<br/>Per essere utilizzabile, ogni applicazione deve essere attivata nell'elenco qui. Senza attivazione, il bootstrap rifiuta di caricare un'applicazione.<br/>Per essere attivata, un'applicazione deve esserlo con un collegamento generato da un'autorità locale.<br/>Per impostazione predefinita, l'applicazione 'option' è attivata automaticamente e non può essere disattivata.",
            '::ApplicationsSyncInfo' => "Tutte le applicazioni possono essere sincronizzate per ottenere gli ultimi aggiornamenti.<br/>La sincronizzazione deve essere consentita con l'opzione <i>permitSynchronizeApplication</i> e se necessario con l'opzione <i>permitPublicSynchronizeApplication</i>.",
            '::ApplicationsDeclarationInfo' => "Ogni applicazione è dichiarata dal <a href=\"http://code.master.nebule.org\">maestro del codice</a> o da un'autorità locale e può essere aggiornata da un'autorità locale.<br/>Al primo caricamento di un'applicazione, un precaricamento permette di migliorare l'esperienza dell'utente. Il precaricamento può essere disattivato per un'applicazione dal maestro del codice o da un'autorità locale.",
            '::RecoveryReloadInfo' => "Alla rimozione di un'entità di recupero, serve un secondo ricaricamento della pagina per aggiornare l'elenco.",
            '::AddEntitiesAsRecovery' => 'Aggiungi entità come entità di recupero',
            '::NewRecoveryReloadInfo' => "All'aggiunta di una nuova entità di recupero, serve un secondo ricaricamento della pagina per aggiornare l'elenco.",
            '::RecoveryUnprotectInfo' => "Le entità di recupero possono, se necessario, rimuovere la protezione di un oggetto. Può essere una scelta di sicurezza in un'azienda o un obbligo legale in alcuni paesi.",
            '::RecoveryShareInfo' => "Qualunque sia l'entità che protegge un oggetto, la protezione è condivisa automaticamente e silenziosamente con le entità di recupero. Tutte le entità di recupero sono mostrate qui, nessuna è nascosta.",
            '::RecoveryAddRemoveInfo' => "Un'entità può essere aggiunta come entità di recupero e in seguito rimossa. Le entità contrassegnate come entità istanza o entità predefinita non possono essere rimosse, sono forzate da due opzioni del file d'ambiente : 'permitServerEntityAsRecovery' e 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => "Rimuovi la subordinazione di questa entità da parte dell'entità connessa.",
            '::EditSubordinatedOptionsDesc' => 'Modifica le opzioni di questa entità subordinata.',
            '::AddEntitiesAsSubordinated' => 'Aggiungi entità come subordinate',
            '::DesignateSubordinatedDesc' => "Designa questa entità come subordinata da parte dell'entità connessa.",
            '::EntityID' => "ID dell'entità",
            '::DesignateAsSubordinated' => 'Designa come subordinata',
            '::InstanceSubordinatedInfo' => "Questa istanza è subordinata a questa entità, designata dall'opzione 'subordinationEntity' del file d'ambiente. I suoi collegamenti di opzioni hanno priorità su quelli dell'entità locale.",
            '::InstanceNotSubordinatedInfo' => "Questa istanza non è subordinata. Per essere pilotata, un'entità deve essere designata dall'opzione 'subordinationEntity' del file d'ambiente.",
            '::SubordinationDesignationInfo' => "Qualsiasi entità può designare entità subordinate con collegamenti. I collegamenti di opzioni che scrive per un'entità subordinata sono applicati da un'istanza solo se questa la designa con l'opzione 'subordinationEntity' del suo file d'ambiente.",
            '::SubordinatedNoLocation' => "L'entità subordinata non ha localizzazione.",
            '::PilotedEntity' => 'Entità pilotata',
            '::PilotedEntityInfo' => "Le opzioni sono modificate per questa entità subordinata, non per l'entità locale. I collegamenti sono applicati dall'istanza di questa entità se designa l'entità connessa con la sua opzione 'subordinationEntity'.",
            '::LocalOptions' => 'Opzioni locali',
            '::SyncOptionsLinksToLocations' => 'Sincronizza i collegamenti di opzioni verso le localizzazioni',
            '::EditedEntity' => 'Entità modificata',
            '::EditedLocalEntityInfo' => "Le opzioni sono modificate per l'entità locale di questa istanza.",
            '::SyncOptionsLinksFromLocations' => 'Sincronizza i collegamenti di opzioni dalle localizzazioni',
            '::PilotOptionsOf' => 'Pilota le opzioni di',
            '::InstanceEntity' => 'Entità istanza',
            '::DefaultEntity' => 'Entità predefinita',
            '::NoSubordinationEntity' => "Nessuna entità di subordinazione designata nel file d'ambiente.",
            '::SubordinationNoLocation' => "L'entità di subordinazione non ha localizzazione.",
            '::SyncPullDone' => "Collegamenti di opzioni sincronizzati dalle localizzazioni di subordinazione. Serve un secondo ricaricamento della pagina per aggiornare le opzioni.",
            '::SyncPullNoLinks' => 'Nessun collegamento di opzioni trovato sulle localizzazioni di subordinazione.',
            '::PushTargetNotSubordinated' => "L'entità selezionata non è designata come subordinata dall'entità connessa.",
            '::PushNoLinksToSync' => 'Nessun collegamento di opzioni da sincronizzare per questa entità subordinata.',
            '::SyncPushDone' => 'Collegamenti di opzioni sincronizzati verso le localizzazioni subordinate.',
            '::SyncPushFail' => 'Impossibile sincronizzare i collegamenti di opzioni verso le localizzazioni subordinate.',
        ],
        'pl-pl' => [
            '::ModuleName' => 'Moduł opcji',
            '::MenuName' => 'Opcje',
            '::ModuleDescription' => 'Moduł wyświetlania konfiguracji instancji',
            '::ModuleHelp' => 'Ten moduł wyświetla bieżącą konfigurację instancji: opcje, aplikacje, autorytety i encje odzyskiwania. Autorytety lokalne mogą modyfikować część tej konfiguracji.',
            '::NoPreload' => 'Bez wstępnego ładowania',
            '::OkPreload' => 'Wstępnie załadowana',
            '::Activated' => 'Aktywowana',
            '::NotActivated' => 'Nieaktywowana',
            '::NotPermit' => 'Niedozwolone',
            '::Activate' => 'Aktywuj',
            '::Deactivate' => 'Dezaktywuj',
            '::Open' => 'Otwórz',
            '::OpenApp' => 'Otwórz aplikację',
            '::Synchronize' => 'Synchronizuj',
            '::SynchronizeApp' => 'Synchronizuj aplikację',
            '::EntityUnlocked' => 'Encja odblokowana',
            '::EntityLocked' => 'Encja zablokowana',
            '::SubordinateAlready' => 'Ta encja jest już wyznaczona jako podporządkowana przez podłączoną encję.',
            '::SubordinateDone' => 'Encja wyznaczona jako podporządkowana.',
            '::SubordinateNotDone' => 'Nie można wyznaczyć encji jako podporządkowanej.',
            '::Options' => 'Opcje',
            '::GlobalAuthorities' => 'Autorytety globalne',
            '::LocalAuthorities' => 'Autorytety lokalne',
            '::Applications' => 'Aplikacje',
            '::LocalRecovery' => 'Odzyskiwanie lokalne',
            '::Subordinations' => 'Podporządkowania',
            '::MenuInfo' => "Aplikacja 'option' wyświetla bieżące konfiguracje, takie jak opcje, aplikacje i encje o szczególnych zdolnościach. Autorytety lokalne mogą modyfikować część tych konfiguracji.",
            '::OptionCategoryGlobal' => 'Globalne',
            '::OptionCategoryObjects' => 'Obiekty',
            '::OptionCategoryLinks' => 'Powiązania',
            '::OptionCategoryEntities' => 'Encje',
            '::OptionCategoryGroups' => 'Grupy',
            '::OptionCategoryConversations' => 'Rozmowy',
            '::OptionCategoryCurrencies' => 'Waluty',
            '::OptionCategoryApplications' => 'Aplikacje',
            '::OptionCategoryLogs' => 'Dzienniki',
            '::OptionCategoryCryptography' => 'Kryptografia',
            '::OptionCategoryIO' => 'We/Wy',
            '::OptionCategoryDisplay' => 'Wyświetlanie',
            '::OptionsList' => 'Lista opcji',
            '::OptionsTypeInfo' => "Typ opcji może być 'string', 'boolean' lub 'integer'. Typ jest zdefiniowany w konstrukcji i nie może być zmieniony.<br/>&nbsp;",
            '::OptionsStatusInfo' => "Stan opcji może być :<br/>- użyteczny : jego wartość musi być zmieniona do normalnego działania.<br/>- ostrożnie : jego wartość może być zmieniona do normalnego działania, ale ostrożnie, może to zmniejszyć dostępność lub stabilność.<br/>- krytyczny : jego wartość nie powinna być zmieniana do normalnego działania, jest krytyczna dla bezpieczeństwa. Upewnić się, że to nie błąd.<br/>&nbsp;",
            '::OptionsProtectionInfo' => "Ochrona opcji może być :<br/>- zapisywalna : wartość może być zmieniona powiązaniem.<br/>- wymuszona : wartość została zmieniona w lokalnym pliku środowiska. Nie może być zmieniona powiązaniem.<br/>- zablokowana : opcja jest zdefiniowana tak, że jej wartość nie może być zmieniona powiązaniem. Może być zastąpiona w lokalnym pliku środowiska.<br/>&nbsp;",
            '::Status' => 'Stan',
            '::Category' => 'Kategoria',
            '::Type' => 'Typ',
            '::ChangeValue' => 'Zmień wartość',
            '::NotConnected' => 'Nie podłączono',
            '::CurrentValue' => 'Wartość bieżąca',
            '::DefaultValue' => 'Wartość domyślna',
            '::Description' => 'Opis',
            '::optNotWriteable' => 'Niezapisywalna',
            '::optForcedOnConfigFile' => 'Wymuszona w pliku konfiguracji',
            '::optIsDefaultValue' => 'Jest wartością domyślną',
            '::optCritUseful' => 'użyteczna',
            '::optCritCareful' => 'ostrożnie',
            '::optCritCritical' => 'krytyczna',
            '::optStateDefault' => '%s, domyślnie',
            '::optStateChanged' => '%s, zmieniona',
            '::GlobalAuthoritiesInfo' => 'Autorytety globalne to encje o szczególnych zdolnościach wobec rzeczy wspólnych, takich jak kod. Autorytetów globalnych nie można usunąć ani wyłączyć.',
            '::Remove' => 'Usuń',
            '::Add' => 'Dodaj',
            '::AuthorityReloadInfo' => 'Po usunięciu autorytetu potrzebne jest drugie przeładowanie strony, aby zaktualizować listę.',
            '::AddEntitiesAsLocalAuthority' => 'Dodaj encje jako autorytet lokalny',
            '::NewAuthorityReloadInfo' => 'Po dodaniu nowego autorytetu potrzebne jest drugie przeładowanie strony, aby zaktualizować listę.',
            '::LocalAuthoritiesInfo' => 'Autorytety lokalne to encje o szczególnych zdolnościach na lokalnym serwerze.',
            '::LocalAuthoritiesOrigins' => "Autorytety lokalne mają dwa pochodzenia:<br />1: Autorytety wymuszone, ustawione opcjami konfiguracji. Są oznaczone jako 'wymuszona'.<br />2: Autorytety wyznaczone powiązaniami podpisanymi przez encję serwera lub encję domyślną.",
            '::LocalAuthoritiesRemoval' => "Autorytet wyznaczony powiązaniem może być usunięty.<br />Autorytetów wymuszonych nie można usunąć, są ustawione dwiema opcjami pliku środowiska : 'permitServerEntityAsAuthority' i 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'EID podpisującego',
            '::Activation' => 'Aktywacja',
            '::ApplicationsListInfo' => 'Można używać wielu różnych aplikacji. Aplikację do użycia można wybrać z listy <a href="?a=1">aplikacji 1</a> lub tutaj z tej listy.<br/>W każdej chwili można przełączyć się na inną aplikację i wrócić później do pierwszej bez utraty pracy w toku lub uwierzytelnienia.',
            '::ApplicationsActivationInfo' => "Aplikacja może być aktywowana lub dezaktywowana.<br/>Aby była użyteczna, każda aplikacja musi być aktywowana na tej liście. Bez aktywacji bootstrap odmawia załadowania aplikacji.<br/>Aby została aktywowana, aplikacja musi być aktywowana powiązaniem wygenerowanym przez autorytet lokalny.<br/>Domyślnie aplikacja 'option' jest aktywowana automatycznie i nie może być dezaktywowana.",
            '::ApplicationsSyncInfo' => 'Wszystkie aplikacje można synchronizować, aby uzyskać ostatnie aktualizacje.<br/>Synchronizacja musi być dozwolona opcją <i>permitSynchronizeApplication</i> i w razie potrzeby opcją <i>permitPublicSynchronizeApplication</i>.',
            '::ApplicationsDeclarationInfo' => 'Każdą aplikację deklaruje <a href="http://code.master.nebule.org">mistrz kodu</a> lub autorytet lokalny i może ją aktualizować autorytet lokalny.<br/>Przy pierwszym ładowaniu aplikacji wstępne ładowanie poprawia doświadczenie użytkownika. Wstępne ładowanie może zostać wyłączone dla aplikacji przez mistrza kodu lub autorytet lokalny.',
            '::RecoveryReloadInfo' => 'Po usunięciu encji odzyskiwania potrzebne jest drugie przeładowanie strony, aby zaktualizować listę.',
            '::AddEntitiesAsRecovery' => 'Dodaj encje jako encję odzyskiwania',
            '::NewRecoveryReloadInfo' => 'Po dodaniu nowej encji odzyskiwania potrzebne jest drugie przeładowanie strony, aby zaktualizować listę.',
            '::RecoveryUnprotectInfo' => 'Encje odzyskiwania mogą w razie potrzeby zdjąć ochronę obiektu. Może to być wybór bezpieczeństwa w firmie lub wymóg prawny w niektórych krajach.',
            '::RecoveryShareInfo' => 'Niezależnie od tego, która encja chroni obiekt, ochrona jest automatycznie i po cichu współdzielona z encjami odzyskiwania. Wszystkie encje odzyskiwania są tutaj wyświetlane, żadna nie jest ukryta.',
            '::RecoveryAddRemoveInfo' => "Encję można dodać jako encję odzyskiwania i później usunąć. Encje oznaczone jako encja instancji lub encja domyślna nie mogą być usunięte, są wymuszone dwiema opcjami pliku środowiska : 'permitServerEntityAsRecovery' i 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Usuń podporządkowanie tej encji przez podłączoną encję.',
            '::EditSubordinatedOptionsDesc' => 'Edytuj opcje tej encji podporządkowanej.',
            '::AddEntitiesAsSubordinated' => 'Dodaj encje jako podporządkowane',
            '::DesignateSubordinatedDesc' => 'Wyznacz tę encję jako podporządkowaną przez podłączoną encję.',
            '::EntityID' => 'ID encji',
            '::DesignateAsSubordinated' => 'Wyznacz jako podporządkowaną',
            '::InstanceSubordinatedInfo' => "Ta instancja jest podporządkowana tej encji, wyznaczonej opcją 'subordinationEntity' w pliku środowiska. Jej powiązania opcji mają pierwszeństwo przed powiązaniami encji lokalnej.",
            '::InstanceNotSubordinatedInfo' => "Ta instancja nie jest podporządkowana. Aby nią sterować, encja musi być wyznaczona opcją 'subordinationEntity' w pliku środowiska.",
            '::SubordinationDesignationInfo' => "Każda encja może wyznaczyć powiązaniami encje podporządkowane. Powiązania opcji, które zapisuje dla encji podporządkowanej, są stosowane przez instancję tylko wtedy, gdy ta instancja wyznaczy ją opcją 'subordinationEntity' w swoim pliku środowiska.",
            '::SubordinatedNoLocation' => 'Encja podporządkowana nie ma lokalizacji.',
            '::PilotedEntity' => 'Encja sterowana',
            '::PilotedEntityInfo' => "Opcje są edytowane dla tej encji podporządkowanej, nie dla encji lokalnej. Powiązania są stosowane przez instancję tej encji, jeśli wyznacza ona podłączoną encję swoją opcją 'subordinationEntity'.",
            '::LocalOptions' => 'Opcje lokalne',
            '::SyncOptionsLinksToLocations' => 'Synchronizuj powiązania opcji do lokalizacji',
            '::EditedEntity' => 'Encja edytowana',
            '::EditedLocalEntityInfo' => 'Opcje są edytowane dla encji lokalnej tej instancji.',
            '::SyncOptionsLinksFromLocations' => 'Synchronizuj powiązania opcji z lokalizacji',
            '::PilotOptionsOf' => 'Steruj opcjami',
            '::InstanceEntity' => 'Encja instancji',
            '::DefaultEntity' => 'Encja domyślna',
            '::NoSubordinationEntity' => 'Brak encji podporządkowania wyznaczonej w pliku środowiska.',
            '::SubordinationNoLocation' => 'Encja podporządkowania nie ma lokalizacji.',
            '::SyncPullDone' => 'Powiązania opcji zsynchronizowane z lokalizacji podporządkowania. Potrzebne jest drugie przeładowanie strony, aby zaktualizować opcje.',
            '::SyncPullNoLinks' => 'Nie znaleziono powiązań opcji na lokalizacjach podporządkowania.',
            '::PushTargetNotSubordinated' => 'Wybrana encja nie jest wyznaczona jako podporządkowana przez podłączoną encję.',
            '::PushNoLinksToSync' => 'Brak powiązań opcji do zsynchronizowania dla tej encji podporządkowanej.',
            '::SyncPushDone' => 'Powiązania opcji zsynchronizowane do lokalizacji podporządkowanych.',
            '::SyncPushFail' => 'Nie można zsynchronizować powiązań opcji do lokalizacji podporządkowanych.',
        ],
        'ua-ua' => [
            '::ModuleName' => 'Модуль опцій',
            '::MenuName' => 'Опції',
            '::ModuleDescription' => 'Модуль відображення конфігурації екземпляра',
            '::ModuleHelp' => 'Цей модуль показує поточну конфігурацію екземпляра: опції, застосунки, авторитети та сутності відновлення. Локальні авторитети можуть змінювати частину цієї конфігурації.',
            '::NoPreload' => 'Без попереднього завантаження',
            '::OkPreload' => 'Попередньо завантажено',
            '::Activated' => 'Активовано',
            '::NotActivated' => 'Не активовано',
            '::NotPermit' => 'Не дозволено',
            '::Activate' => 'Активувати',
            '::Deactivate' => 'Деактивувати',
            '::Open' => 'Відкрити',
            '::OpenApp' => 'Відкрити застосунок',
            '::Synchronize' => 'Синхронізувати',
            '::SynchronizeApp' => 'Синхронізувати застосунок',
            '::EntityUnlocked' => 'Сутність розблокована',
            '::EntityLocked' => 'Сутність заблокована',
            '::SubordinateAlready' => 'Ця сутність уже призначена підлеглою підключеною сутністю.',
            '::SubordinateDone' => 'Сутність призначена підлеглою.',
            '::SubordinateNotDone' => 'Неможливо призначити сутність підлеглою.',
            '::Options' => 'Опції',
            '::GlobalAuthorities' => 'Глобальні авторитети',
            '::LocalAuthorities' => 'Локальні авторитети',
            '::Applications' => 'Застосунки',
            '::LocalRecovery' => 'Локальне відновлення',
            '::Subordinations' => 'Підпорядкування',
            '::MenuInfo' => "Застосунок 'option' показує поточні конфігурації, такі як опції, застосунки та сутності з особливими можливостями. Локальні авторитети можуть змінювати частину цих конфігурацій.",
            '::OptionCategoryGlobal' => 'Глобальні',
            '::OptionCategoryObjects' => 'Об’єкти',
            '::OptionCategoryLinks' => 'Зв’язки',
            '::OptionCategoryEntities' => 'Сутності',
            '::OptionCategoryGroups' => 'Групи',
            '::OptionCategoryConversations' => 'Розмови',
            '::OptionCategoryCurrencies' => 'Валюти',
            '::OptionCategoryApplications' => 'Застосунки',
            '::OptionCategoryLogs' => 'Журнали',
            '::OptionCategoryCryptography' => 'Криптографія',
            '::OptionCategoryIO' => 'В/В',
            '::OptionCategoryDisplay' => 'Відображення',
            '::OptionsList' => 'Перелік опцій',
            '::OptionsTypeInfo' => "Тип опції може бути 'string', 'boolean' або 'integer'. Тип визначено конструкцією і його не можна змінити.<br/>&nbsp;",
            '::OptionsStatusInfo' => 'Стан опції може бути :<br/>- корисний : його значення потрібно змінити для нормальної роботи.<br/>- обережно : його значення можна змінити для нормальної роботи, але обережно, це може зменшити доступність або стабільність.<br/>- критичний : його значення не слід змінювати для нормальної роботи, воно критичне для безпеки. Переконатися, що це не помилка.<br/>&nbsp;',
            '::OptionsProtectionInfo' => 'Захист опції може бути :<br/>- доступний для запису : значення можна змінити зв’язком.<br/>- примусовий : значення змінено в локальному файлі середовища. Його не можна змінити зв’язком.<br/>- заблокований : опція визначена так, що її значення не можна змінити зв’язком. Її можна перевизначити в локальному файлі середовища.<br/>&nbsp;',
            '::Status' => 'Стан',
            '::Category' => 'Категорія',
            '::Type' => 'Тип',
            '::ChangeValue' => 'Змінити значення',
            '::NotConnected' => 'Не підключено',
            '::CurrentValue' => 'Поточне значення',
            '::DefaultValue' => 'Типове значення',
            '::Description' => 'Опис',
            '::optNotWriteable' => 'Недоступна для запису',
            '::optForcedOnConfigFile' => 'Примусово задана у файлі конфігурації',
            '::optIsDefaultValue' => 'Є типовим значенням',
            '::optCritUseful' => 'корисна',
            '::optCritCareful' => 'обережно',
            '::optCritCritical' => 'критична',
            '::optStateDefault' => '%s, типово',
            '::optStateChanged' => '%s, змінено',
            '::GlobalAuthoritiesInfo' => 'Глобальні авторитети — це сутності з особливими можливостями щодо спільних речей, таких як код. Глобальних авторитетів не можна вилучити або вимкнути.',
            '::Remove' => 'Вилучити',
            '::Add' => 'Додати',
            '::AuthorityReloadInfo' => 'Після вилучення авторитету потрібне друге перезавантаження сторінки, щоб оновити перелік.',
            '::AddEntitiesAsLocalAuthority' => 'Додати сутності як локальний авторитет',
            '::NewAuthorityReloadInfo' => 'Після додавання нового авторитету потрібне друге перезавантаження сторінки, щоб оновити перелік.',
            '::LocalAuthoritiesInfo' => 'Локальні авторитети — це сутності з особливими можливостями на локальному сервері.',
            '::LocalAuthoritiesOrigins' => "Локальні авторитети мають два походження:<br />1: Примусові авторитети, задані опціями конфігурації. Вони позначені як 'примусовий'.<br />2: Авторитети, призначені зв’язками, підписаними серверною сутністю або типовою сутністю.",
            '::LocalAuthoritiesRemoval' => "Авторитет, призначений зв’язком, можна вилучити.<br />Примусових авторитетів не можна вилучити, вони задані двома опціями файлу середовища : 'permitServerEntityAsAuthority' і 'permitDefaultEntityAsAuthority'.",
            '::SignerEID' => 'EID підписанта',
            '::Activation' => 'Активація',
            '::ApplicationsListInfo' => 'Можна використовувати багато різних застосунків. Застосунок для використання можна вибрати зі списку <a href="?a=1">застосунку 1</a> або тут зі цього списку.<br/>У будь-який момент можна перейти до іншого застосунку і повернутися пізніше до першого без втрати роботи в процесі або автентифікації.',
            '::ApplicationsActivationInfo' => "Застосунок можна активувати або деактивувати.<br/>Щоб бути придатним, кожен застосунок має бути активований у списку тут. Без активації завантажувач відмовляється завантажувати застосунок.<br/>Щоб бути активованим, застосунок має бути активований зв’язком, створеним локальним авторитетом.<br/>Типово застосунок 'option' активується автоматично і його не можна деактивувати.",
            '::ApplicationsSyncInfo' => 'Усі застосунки можна синхронізувати, щоб отримати останні оновлення.<br/>Синхронізацію має бути дозволено опцією <i>permitSynchronizeApplication</i> і за потреби опцією <i>permitPublicSynchronizeApplication</i>.',
            '::ApplicationsDeclarationInfo' => 'Кожен застосунок оголошує <a href="http://code.master.nebule.org">майстер коду</a> або локальний авторитет, і його може оновити локальний авторитет.<br/>При першому завантаженні застосунку попереднє завантаження покращує досвід користувача. Попереднє завантаження можна вимкнути для застосунку майстром коду або локальним авторитетом.',
            '::RecoveryReloadInfo' => 'Після вилучення сутності відновлення потрібне друге перезавантаження сторінки, щоб оновити перелік.',
            '::AddEntitiesAsRecovery' => 'Додати сутності як сутність відновлення',
            '::NewRecoveryReloadInfo' => 'Після додавання нової сутності відновлення потрібне друге перезавантаження сторінки, щоб оновити перелік.',
            '::RecoveryUnprotectInfo' => 'Сутності відновлення можуть за потреби зняти захист з об’єкта. Це може бути вибір безпеки в компанії або правова вимога в деяких країнах.',
            '::RecoveryShareInfo' => 'Яка б сутність не захищала об’єкт, захист автоматично й непомітно поділяється зі сутностями відновлення. Усі сутності відновлення показані тут, жодна не прихована.',
            '::RecoveryAddRemoveInfo' => "Сутність можна додати як сутність відновлення, а пізніше вилучити. Сутності, позначені як сутність екземпляра або типова сутність, не можна вилучити, вони примусово задані двома опціями файлу середовища : 'permitServerEntityAsRecovery' і 'permitDefaultEntityAsRecovery'.",
            '::RemoveSubordinationDesc' => 'Вилучити підпорядкування цієї сутності підключеною сутністю.',
            '::EditSubordinatedOptionsDesc' => 'Редагувати опції цієї підлеглої сутності.',
            '::AddEntitiesAsSubordinated' => 'Додати сутності як підлеглі',
            '::DesignateSubordinatedDesc' => 'Призначити цю сутність підлеглою підключеною сутністю.',
            '::EntityID' => 'ID сутності',
            '::DesignateAsSubordinated' => 'Призначити підлеглою',
            '::InstanceSubordinatedInfo' => "Цей екземпляр підпорядкований цій сутності, призначеній опцією 'subordinationEntity' у файлі середовища. Її зв’язки опцій мають пріоритет над зв’язками локальної сутності.",
            '::InstanceNotSubordinatedInfo' => "Цей екземпляр не підпорядкований. Щоб ним керувати, сутність має бути призначена опцією 'subordinationEntity' у файлі середовища.",
            '::SubordinationDesignationInfo' => "Будь-яка сутність може призначати зв’язками підлеглі сутності. Зв’язки опцій, які вона записує для підлеглої сутності, застосовуються екземпляром лише якщо цей екземпляр призначає її опцією 'subordinationEntity' у своєму файлі середовища.",
            '::SubordinatedNoLocation' => 'Підлегла сутність не має локації.',
            '::PilotedEntity' => 'Керована сутність',
            '::PilotedEntityInfo' => "Опції редагуються для цієї підлеглої сутності, а не для локальної сутності. Зв’язки застосовує екземпляр цієї сутності, якщо вона призначає підключену сутність своєю опцією 'subordinationEntity'.",
            '::LocalOptions' => 'Локальні опції',
            '::SyncOptionsLinksToLocations' => 'Синхронізувати зв’язки опцій до локацій',
            '::EditedEntity' => 'Редагована сутність',
            '::EditedLocalEntityInfo' => 'Опції редагуються для локальної сутності цього екземпляра.',
            '::SyncOptionsLinksFromLocations' => 'Синхронізувати зв’язки опцій з локацій',
            '::PilotOptionsOf' => 'Керувати опціями',
            '::InstanceEntity' => 'Сутність екземпляра',
            '::DefaultEntity' => 'Типова сутність',
            '::NoSubordinationEntity' => 'У файлі середовища не призначено сутності підпорядкування.',
            '::SubordinationNoLocation' => 'Сутність підпорядкування не має локації.',
            '::SyncPullDone' => 'Зв’язки опцій синхронізовано з локацій підпорядкування. Потрібне друге перезавантаження сторінки, щоб оновити опції.',
            '::SyncPullNoLinks' => 'На локаціях підпорядкування не знайдено зв’язків опцій.',
            '::PushTargetNotSubordinated' => 'Вибрана сутність не призначена підлеглою підключеною сутністю.',
            '::PushNoLinksToSync' => 'Немає зв’язків опцій для синхронізації для цієї підлеглої сутності.',
            '::SyncPushDone' => 'Зв’язки опцій синхронізовано до підлеглих локацій.',
            '::SyncPushFail' => 'Неможливо синхронізувати зв’язки опцій до підлеглих локацій.',
        ],
    ];
}
