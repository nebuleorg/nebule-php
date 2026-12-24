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
    public const string MODULE_VERSION = '020261224';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = 'GNU GPL v3 2016-2026';
    public const string MODULE_LOGO = '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array('menu', 'opts', 'gauth', 'lauth', 'apps', 'recv',
        'optglobal', 'optobjects', 'optlinks', 'optentities', 'optgroups', 'optconversations',
        'optcurrencies', 'optapplications', 'optlogs', 'optcryptography', 'optio', 'optsocial',
        'optdisplay');

    // Vues des options par catégorie : nom de vue => catégorie de Configuration::OPTIONS_CATEGORIES.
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
        'optsocial' => 'Social',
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

    // Application de référence pour l'authentification.
    public const string REFERENCE_AUTHENTICATION_APPLICATION = '2';

    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
        return array();
    }


    public function displayModule(): void {
        $this->_metrologyInstance->addLog('display option', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '7c4e2a9b');
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();

        // Vérifie les tests de sécurité. Pas d'affichage de la configuration si problème.
        if ($this->_applicationInstance->getCheckSecurityAll() != 'OK') {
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
     * qui est l'entité locale de serveur, et les droits d'écriture.
     */
    public function actions(): void {
        $this->_metrologyInstance->addLog('generic actions', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '1f5dd135');

        if ($this->_entitiesInstance->getGhostEntityEID() != $this->_entitiesInstance->getServerEntityEID()
            || !$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))
        ) {
            return;
        }

        $this->_extractActionChangeOption();
        if ($this->_actionOptionName != '')
            $this->_actionChangeOption();

        $this->_metrologyInstance->addLog('generic actions end', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'bb221384');
    }


    protected string $_actionOptionName = '';
    protected string $_actionOptionValue = '';

    protected function _extractActionChangeOption(): void {
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))
            && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            $this->_metrologyInstance->addLog('extract action change option', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '62a03a08');

            $argName = $this->getFilterInput(self::COMMAND_OPTION_NAME);
            $argValue = $this->getFilterInput(self::COMMAND_OPTION_VALUE);

            $okOption = false;
            foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $option) {
                if ($argName == $option) {
                    $okOption = true;
                    break;
                }
            }

            if ($argName != ''
                && $argValue != ''
                && $okOption
            ) {
                $this->_actionOptionName = $argName;
                $this->_actionOptionValue = $argValue;
            }
        }
    }


    protected function _actionChangeOption(): void {
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink'))
            && $this->_actionOptionName != ''
            && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {

            $listOptionsType = \Nebule\Library\Configuration::getListOptionsType();
            $okOption = false;
            $okValue = '';
            $type = $listOptionsType[$this->_actionOptionName];
            if ($type == 'string') {
                $okValue = $this->_actionOptionValue;
                $okOption = true;
            } elseif ($type == 'boolean') {
                $okValue = 'false';
                if ($this->_actionOptionValue == 'true')
                    $okValue = 'true';
                $okOption = true;
            } elseif ($type == 'integer' && is_numeric($this->_actionOptionValue)) {
                $okValue = (string)$this->_actionOptionValue;
                $okOption = true;
            } else
                $this->_metrologyInstance->addLog('action unknown option type', Metrology::LOG_LEVEL_ERROR, __METHOD__, '0db1fc8f');

            if ($okOption && $okValue != '') {
                $this->_metrologyInstance->addLog('action change option ' . $this->_actionOptionName . ' = ' . $this->_actionOptionValue, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'ae2be3f7');
                $this->_configurationInstance->setOptionEnvironment($this->_actionOptionName, $okValue);
            }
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
        $this->_displayAddButton($instanceList, 'Options', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]));
        $this->_displayAddButton($instanceList, 'Global authorities', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[2]));
        $this->_displayAddButton($instanceList, 'Local authorities', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[3]));
        $this->_displayAddButton($instanceList, 'Applications', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[4]));
        $this->_displayAddButton($instanceList, 'Local recovery', \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[5]));

        $message = "The 'option' application display current configurations such as options, applications and entities with special capabilities.";
        $message .= " Local authorities can modify some of those configurations.";
        $this->_addInfo($instanceList, $message, \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);

        $instanceList->setOnePerLine();
        $instanceList->display();
    }


    /**
     * Affiche la vue d'index des options de configuration : un bouton par
     * catégorie, vers la vue dédiée à cette catégorie.
     */
    private function _displayOptions(): void {
        $this->_metrologyInstance->addLog('display options', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '3f8a1c5d');
        $this->_displaySimpleTitle('Options');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($this::MODULE_OPTIONS_CATEGORY_VIEWS as $viewName => $optionCategory) {
            $this->_displayAddButton($instanceList, $optionCategory, \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
                $this->_getViewURL($viewName));
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setPageColumns(4);
        $instanceList->display();
        unset($instanceList);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        $instanceMessage1 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage1->setMessage("The type of option can be 'string', 'boolean' or 'integer'. The type
            is defined by construct and can't be changed.<br/>&nbsp;");
        $instanceMessage1->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceMessage1->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $instanceList->addItem($instanceMessage1);

        $instanceMessage2 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage2->setMessage("Status of an option can be :<br/>
                - useful : it's value have to be changed for normal operation.<br/>
                - careful : it's value can be changed for normal operation but be careful this may reduce availability
                or stability.<br/>
                - critical : it's value should not be changed for normal operation, it's critical for the security. Be
                sure it's not an error.<br/>&nbsp;");
        $instanceMessage2->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceMessage2->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
        $instanceList->addItem($instanceMessage2);

        $instanceMessage3 = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceMessage3->setMessage("Protection of an option can be :<br/>
                - writable : the value can be changed with a link.<br/>
                - forced : the value have been changed in the local environment file. It can't be changed by link.<br/>
                - locked : the option is defined as it's value can't be changed by link. It can be overridden in the
                local environment file.<br/>&nbsp;");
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
        $this->_displaySimpleTitle($optionCategory);

        foreach (\Nebule\Library\Configuration::OPTIONS_LIST as $optionName) {
            if (\Nebule\Library\Configuration::OPTIONS_CATEGORY[$optionName] != $optionCategory) {
                continue;
            }
            $this->_displayOneOption($optionName, $optionCategory);
        }

        // Bouton de retour à l'index des options.
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_displayAddButton($instanceList, 'Options list', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK,
            $this->_getViewURL($this::MODULE_REGISTERED_VIEWS[1]));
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
        if ($this->_configurationInstance->getOptionAsString($optionName) == \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName]) {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
            $instanceState->setMessage(\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] . ', by default');
        } elseif (\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] == 'critical') {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            $instanceState->setMessage(\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] . ', changed');
        } elseif (\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] == 'careful') {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceState->setMessage(\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] . ', changed');
        } else {
            $instanceState->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instanceState->setMessage(\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$optionName] . ', changed');
        }
        $instanceState->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceState->setIconText('Status');
        $instanceList->addItem($instanceState);

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            $optionCategory,
            \Nebule\Library\DisplayItem::RATIO_SHORT,
            'Category'));

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            \Nebule\Library\Configuration::OPTIONS_TYPE[$optionName],
            \Nebule\Library\DisplayItem::RATIO_SHORT,
            'Type'));

        if (!\Nebule\Library\Configuration::OPTIONS_WRITABLE[$optionName]) {
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceQuery->setMessage('Not writeable');
        } elseif (\Nebule\Library\Configuration::getOptionFromEnvironmentAsStringStatic($optionName) != '') { // FIXME ne fonctionne pas
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceQuery->setMessage('Forced on config file');
        } elseif ($this->_unlocked
            && $this->_entitiesInstance->getGhostEntityEID() == $this->_entitiesInstance->getServerEntityEID() // FIXME doit être dans la liste des entités autorisées
        ) {
            $instanceQuery = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instanceQuery->setLink('?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
            $instanceQuery->setHiddenInput1(self::COMMAND_OPTION_NAME, $optionName);
            $instanceQuery->setInputName(self::COMMAND_OPTION_VALUE);
            $instanceQuery->setInputValue($this->_configurationInstance->getOptionAsString($optionName));
            $instanceQuery->setMessage('Change value');
        } else {
            $instanceQuery = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceQuery->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
            $instanceQuery->setLink('?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . self::REFERENCE_AUTHENTICATION_APPLICATION
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_applicationInstance::APPLICATION_NODE);
            $instanceQuery->setMessage('Not connected');
        }
        $instanceQuery->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceQuery->setIconText('Change value');
        $instanceList->addItem($instanceQuery);

        if ($this->_configurationInstance->getOptionAsString($optionName) == \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName]) {
            $instanceList->addItem($this->_addInfoShort(
                \Nebule\Library\DisplayItemIconMessage::TYPE_OK,
                'Is default value',
                \Nebule\Library\DisplayItem::RATIO_SHORT,
                'Curent value'));
        } else {
            $instanceList->addItem($this->_addInfoShort(
                \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION,
                '"' . $this->_configurationInstance->getOptionAsString($optionName) . '"',
                \Nebule\Library\DisplayItem::RATIO_LONG,
                'Curent value'));
        }

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            '"' . \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$optionName] . '"',
            \Nebule\Library\DisplayItem::RATIO_LONG,
            'Default value'));

        $instanceList->addItem($this->_addInfoShort(
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE,
            \Nebule\Library\Configuration::OPTIONS_DESCRIPTION[$optionName],
            \Nebule\Library\DisplayItem::RATIO_LONG,
            'Description'));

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
        $this->_displaySimpleTitle('Global authorities');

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
        $this->_addInfo($instanceList, "The global authorities are entities with specials capabilities on common
            things like code. Global authorities can't be removed or disabled.", \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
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
        $this->_displaySimpleTitle('Local authorities');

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
                    && $instance->getType('all') == \Nebule\Library\Entity::ENTITY_TYPE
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
                        if ($authoritySigner != '0') {
                            $instanceEntity->setRefs(array($authoritySigner));
                        }
                        if ($this->_permitAction($instance)
                            && $authoritySigner == $this->_entitiesInstance->getGhostEntityEID()
                        ) {
                            $list = array();
                            $list[0]['name'] = 'Remove';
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
                $this->_addInfo($instanceList, 'On authority removing, need a second page reload to update the liste.',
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
            $this->_displaySimpleTitle('Add entities as local authority', Displays::DEFAULT_ICON_ADD);

            // Lister les entités.
            $listEntities = $this->_entitiesInstance->getListEntitiesInstances();

            // Affiche les entités à ajouter.
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            foreach ($listEntities as $instance) {
                $id = $instance->getID();
                if (!isset($listOkEntities[$id])
                    && $instance->getType('all') == \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setAddEntityFlags($instanceEntity, $instance, true);

                    if ($this->_unlocked
                        && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitUploadLink'))
                    ) {
                        $list = array();
                        $list[0]['name'] = 'Add';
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
            unset($instance, $id);

            if ($this->_unlocked) {
                // Ajoute le message.
                $this->_addInfo($instanceList, 'On new authority add, need a second page reload to update the liste.',
                    \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
            }

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
            unset($listEntities);
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, "The local authorities are entities with specials capabilities on local
            server.", \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, "Local authorities have two origins:<br />
            1: Forced authorities, set by configuration options. They are marked as 'is forced'.<br />
            2: Authorities designated by links signed by the server entity or the default entity.",
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, "An authority designated by a link can be removed.
            <br />
            Forced authorities can't be removed, they are set by two options on the environment file :
            'permitServerEntityAsAuthority' and 'permitDefaultEntityAsAuthority'.", \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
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
        $this->_displaySimpleTitle('Applications');

        $referencePHP = $this->getNidFromData(References::REFERENCE_OBJECT_APP_PHP, References::REFERENCE_CRYPTO_HASH_ALGORITHM);

        $instanceAppsID = $this->_cacheInstance->newNodeByType(References::RID_INTERFACE_APPLICATIONS);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

        $appListed = array();
        $linksList = array();
        foreach ($this->_authoritiesInstance->getCodeAuthoritiesEID() as $eid) {
            $linksList = $instanceAppsID->getLinksOnFields($eid, '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP);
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
            $linksList = $instanceAppsID->getLinksOnFields($this->_entitiesInstance->getServerEntityEID(), '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP);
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
            $linksList = $instanceAppsID->getLinksOnFields($this->_entitiesInstance->getDefaultEntityEID(), '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP);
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
                if (in_array($eid, $this->_authoritiesInstance->getCodeAuthoritiesEID())
                    || $eid == $this->_entitiesInstance->getServerEntityEID()
                    || $eid == $this->_entitiesInstance->getDefaultEntityEID()
                ) {
                    continue; // Déjà listé ci-dessus.
                }
                $linksList = $instanceAppsID->getLinksOnFields($eid, '', 'f', References::RID_INTERFACE_APPLICATIONS, '', $referencePHP);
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
        $this->_addInfo($instanceList, 'Many different applications can be used. The application to use can
            be selected from the list on <a href="?a=1">application 1</a> or here on this list.<br/>
            At any time you can switch to another application and come back later to the first one without losing work
            in progress or authentication.', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, "An application can be enabled or disabled.<br/>
            To be usable, each application have to be enabled on the list here. Without activation, the bootstrap
            refuse to load an application.<br/>
            To be enabled, an application have to be activated with a link generated by a local authority.<br/>
            By default, the application 'option' is automatically enabled and can't be disabled.", \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, 'All applications can be synchronized to get last updates.<br/>
            Synchronization must be enabled with the option <i>permitSynchronizeApplication</i> and if needed with
            the option <i>permitPublicSynchronizeApplication</i>.', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, 'Each application is declared by the
            <a href="' . 'http' . '://' . 'code.master.nebule.org">code master</a> or by a local authority and can be updated by a
            local authority.<br/>
            On first loading of an application, a preload permit to enhance the user experience. The preload can be
            disabled for an application by the code master or by a local authority.', \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
    }


    /**
     * Affiche la vue des entités de recouvrement.
     */
    private function _displayRecoveryEntities(): void {
        $this->_metrologyInstance->addLog('display recovery entities', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f7a9d3e1');
        $this->_displaySimpleTitle('Local recovery');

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
                    && $instance->getType('all') == \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setCommonEntityFlags($instanceEntity, $instance);
                    $instanceEntity->setFlagProtection(true);
                    $recoverySigner = $this->_recoveryInstance->getRecoveryEntitiesSigners()[$instance->getID()] ?? '0';
                    if ($recoverySigner != '0') {
                        $instanceEntity->setEnableRefs(true);
                        $instanceEntity->setRefs(array($recoverySigner));
                    }
                    if ($this->_permitAction($instance)
                        && $recoverySigner == $this->_entitiesInstance->getGhostEntityEID()
                    ) {
                        $list = array();
                        $list[0]['name'] = 'Remove';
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
                $this->_addInfo($instanceList, 'On recovery removing, need a second page reload to update the liste.',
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
            $this->_displaySimpleTitle('Add entities as recovery', Displays::DEFAULT_ICON_ADD);

            // Lister les entités.
            $listEntities = $this->_entitiesInstance->getListEntitiesInstances();

            // Affiche les entités.
            $refRecovery = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_RECOUVREMENT, References::REFERENCE_CRYPTO_HASH_ALGORITHM);
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            foreach ($listEntities as $instance) {
                $id = $instance->getID();
                if (!isset($listOkEntities[$id])
                    && $instance->getType('all') == \Nebule\Library\Entity::ENTITY_TYPE
                    && $instance->getIsPublicKey()
                ) {
                    $instanceEntity = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_setAddEntityFlags($instanceEntity, $instance, false);

                    if ($this->_unlocked
                        && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitUploadLink'))
                    ) {
                        $list = array();
                        $list[0]['name'] = 'Add';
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
            $this->_addInfo($instanceList, 'On new recovery add, need a second page reload to update the liste.',
                \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setEnableWarnIfEmpty(true);
            $instanceList->display();
            unset($listEntities);
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $this->_addInfo($instanceList, "The recovery entities can, if needed, unprotect an object. This can be a security choose in an enterprise or legal contraint in some countries.",
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $this->_addInfo($instanceList, "Whatever the entity that protect an object, the protection is automatically and silently shared with recovery entities. All recovery entities are displayed here, none are hidden.",
            \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $this->_addInfo($instanceList, "An entity can be added as recovery entity and later can be removed. Entities marqued as instance entity or default entity can't be removed, they are forced by two options on the environment file : 'permitServerEntityAsRecovery' and 'permitDefaultEntityAsRecovery'.",
            \Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->display();

        $this->_displayReturnButton();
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
            if ($check[0] == 'WARN') {
                $this->_addInfo($instanceList, $check[1], \Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            }
            if ($check[0] == 'ERROR') {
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
            'Signer EID'));
        $instanceList->addItem($this->_getInfoAppNoPreload($hashTarget));
        $activated = $this->_getIsApplicationActivated($hashTarget);

        // Avec une autorité locale comme entité connectée et déverrouillée, l'état
        // d'activation peut être changé directement ; sinon il est seulement affiché.
        // Les autorités locales incluent les autorités de code, l'entité serveur,
        // l'entité par défaut et les autorités locales secondaires déclarées par liens.
        if ($this->_authoritiesInstance->getIsLocalAuthorityEID($this->_entitiesInstance->getConnectedEntityEID())
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupSignLink')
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
            $instanceList->addItem($instanceActivation);
        } else {
            $instanceList->addItem($this->_getInfoAppActivated($hashTarget, $activated));
        }

        // Une application non activée est refusée par le routeur.
        $instanceOpen = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceOpen->setType($activated
            ? \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY
            : \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
        $instanceOpen->setLink('?' . References::COMMAND_SWITCH_APPLICATION . '=' . $hashTarget);
        $instanceOpen->setLinkEnable($activated);
        $instanceOpen->setMessage('::Open');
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
            : \Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
        $instanceSync->setLink('?' . \Nebule\Library\ActionsApplications::SYNCHRONIZE . '=' . $hashTarget
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()
            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand());
        $instanceSync->setLinkEnable($permitSynchronize);
        $instanceSync->setMessage('::Synchronize');
        $instanceList->addItem($instanceSync);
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
                ($eid->getID() == $this->_entitiesInstance->getServerEntityEID()
                    && $this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority')
                )
                ||
                ($eid->getID() == $this->_entitiesInstance->getDefaultEntityEID()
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
     * @param \Nebule\Library\DisplayObject $instance Item d'affichage à compléter.
     * @param \Nebule\Library\Entity        $eid      Entité à afficher.
     * @return void
     */
    private function _setCommonEntityFlags(\Nebule\Library\DisplayObject $instance, \Nebule\Library\Entity $eid): void {
        $instance->setNID($eid);
        $instance->setEnableNID(false);
        $instance->setEnableName(true);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableRefs(false);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagProtection(true);
        $instance->setEnableFlagObfuscate(false);
        $instance->setEnableFlagUnlocked(true);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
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
    private function _setAddEntityFlags(\Nebule\Library\DisplayObject $instance, \Nebule\Library\Entity $eid, bool $enableRefs): void {
        $instance->setNID($eid);
        $instance->setEnableNID(false);
        $instance->setEnableName(true);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableRefs($enableRefs);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagProtection(false);
        $instance->setEnableFlagObfuscate(false);
        $instance->setEnableFlagUnlocked(true);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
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
        if ($eid->getID() == $this->_entitiesInstance->getServerEntityEID()) {
            $message = 'Instance entity';
        }
        if ($eid->getID() == $this->_entitiesInstance->getDefaultEntityEID()) {
            if ($message != '') {
                $message .= ', ';
            }
            $message .= 'Default entity';
        }
        return $message;
    }


    /**
     * Retourne l'état de préchargement d'une application.
     * Suit la sémantique du routeur (014_router.php::_getApplicationRelatedLink) :
     * un lien l > IID > RID_INTERFACE_APPLICATIONS_DIRECT signé d'une autorité
     * locale désigne une application sans préchargement.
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
        $instance->getLinks($linksList, $filter, 'authority');
        if (sizeof($linksList) > 0) {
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
     * un lien l > IID > RID_INTERFACE_APPLICATIONS_ACTIVE signé d'une autorité
     * locale active l'application ; sans lien, l'application n'est pas activée.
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
        $instance->getLinks($linksList, $filter, 'authority');
        return sizeof($linksList) > 0;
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
            '::Activate' => 'Activer',
            '::Deactivate' => 'Désactiver',
            '::Open' => "Lancer l'application",
            '::Synchronize' => "Synchroniser l'application",
            '::EntityUnlocked' => 'Entité déverrouillée',
            '::EntityLocked' => 'Entité verrouillée',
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
            '::Activate' => 'Activate',
            '::Deactivate' => 'Deactivate',
            '::Open' => 'Open application',
            '::Synchronize' => 'Synchronize application',
            '::EntityUnlocked' => 'Entity unlocked',
            '::EntityLocked' => 'Entity locked',
        ],
        'es-co' => [
            '::ModuleName' => 'Módulo de opciones',
            '::MenuName' => 'Opciones',
            '::ModuleDescription' => 'Módulo de visualización de la configuración de la instancia',
            '::ModuleHelp' => 'Este módulo muestra la configuración actual de la instancia: opciones, aplicaciones, autoridades y entidades de recuperación. Las autoridades locales pueden modificar parte de esta configuración.',
            '::NoPreload' => 'Not preloaded',
            '::OkPreload' => 'Preloaded',
            '::Activated' => 'Activated',
            '::NotActivated' => 'Not activated',
            '::Activate' => 'Activate',
            '::Deactivate' => 'Deactivate',
            '::Open' => 'Open application',
            '::Synchronize' => 'Synchronize application',
            '::EntityUnlocked' => 'Entity unlocked',
            '::EntityLocked' => 'Entity locked',
        ],
    ];
}
