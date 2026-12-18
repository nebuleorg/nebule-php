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
 * Ce module permet gérer les objets.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleAutent extends Module {
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'autent';
    public const string MODULE_DEFAULT_VIEW = 'desc';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020261217';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = 'GNU GLP v3 2024-2026';
    public const string MODULE_LOGO = '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array('desc', 'login', 'logout');
    public const array MODULE_REGISTERED_ICONS = array(
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 0 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 1 : Objet.
        '26d3b259b94862aecac064628ec02a38e30e9da9b262a7307453046e242cc9ee.sha2.256',    // 2 : Objet.
    );
    public const array MODULE_APP_TITLE_LIST = array();
    public const array MODULE_APP_ICON_LIST = array();
    public const array MODULE_APP_DESC_LIST = array();
    public const array MODULE_APP_VIEW_LIST = array();

    private string $_comebackAppId = '';

    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
        $nid = $this->_applicationInstance->getCurrentObjectID();
        if ($instance !== null) {
            $nid = $instance->getID();
        }

        $hookArray = array();

        switch ($hookName) {
            case 'selfMenu':
            case 'selfMenuBlog':
                $instance = $this->_cacheInstance->newNodeByType($nid);
                $id = $instance->getID();

                break;
        }
        return $hookArray;
    }


    public function displayModule(): void {
        if (filter_has_var(INPUT_GET, References::COMMAND_APPLICATION_BACK)) {
            $this->_comebackAppId = $this->getFilterInput(References::COMMAND_APPLICATION_BACK, FILTER_FLAG_ENCODE_LOW);
            $this->_metrologyInstance->addLog('input ' . References::COMMAND_APPLICATION_BACK . ' ask application to come back rid=' . $this->_comebackAppId, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'dade09c2');
        } else {
            $this->_comebackAppId = '1';
        }
        if ($this->_comebackAppId == '') {
            $this->_comebackAppId = '1';
        }

        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[1]:
                $this->_displayLogin();
                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayLogout();
                break;
            default:
                $this->_displayInfo();
                break;
        }
    }

    public function displayModuleInline(): void {
        // Nothing
    }


    /**
     * Display view to describe entity state.
     */
    private function _displayInfo(): void {
        $this->_metrologyInstance->addLog('display desc ' . $this->_entitiesInstance->getGhostEntityEID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '1f00a8b1');
        $this->_displaySimpleTitle('::INFO');

        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();

        if (! $this->_configurationInstance->getOptionAsBoolean('permitAuthenticateEntity')
            || $this->_applicationInstance->getCheckSecurityAll() != 'OK'
        ) {
            $urlLink = '/?f';
            $title = '::err_NotPermit';
            $type = \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR;
        } elseif ($this->_unlocked) {
            $urlLink = '/?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_comebackAppId
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '='. $this::MODULE_REGISTERED_VIEWS[2];
            $title = '::logout';
            $type = \Nebule\Library\DisplayItemIconMessage::TYPE_WARN;
        } else {
            $urlLink = '/?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_comebackAppId
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '='. $this::MODULE_REGISTERED_VIEWS[1];
            $title = '::login';
            $type = \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY;
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $this->_displayAddSecurity($instanceList, false);
        $this->_addBlankLine($instanceList);
        $this->_displayAddEID($instanceList, $this->_entitiesInstance->getGhostEntityInstance(), false);
        if (!$this->_unlocked) {
            $this->_displayAddButton($instanceList, $title, $type, $urlLink, '::connexion');
        }
        $this->_displayAddButton($instanceList, '::return', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK, '/?'. References::COMMAND_SWITCH_APPLICATION . '=' . $this->_comebackAppId);
        if ($this->_unlocked) {
            $this->_displayAddButton($instanceList, $title, $type, $urlLink, '::connexion');
        }
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Display view to unlocking entity.
     */
    private function _displayLogin(): void {
        $this->_metrologyInstance->addLog('Display login ' . $this->_entitiesInstance->getGhostEntityEID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '61a2b0dd');
        $this->_displaySimpleTitle('::login');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $this->_displayAddSecurity($instanceList, false);
        $this->_addBlankLine($instanceList);
        $this->_displayAddEID($instanceList, $this->_entitiesInstance->getGhostEntityInstance(), false);
        if ($this->_entitiesInstance->getGhostEntityPrivateKeyOID() != '0') {
            $this->_displayAddEID($instanceList, $this->_entitiesInstance->getGhostEntityPrivateKeyInstance(), true);
            if ($this->_configurationInstance->getOptionAsBoolean('permitAuthenticateEntity')
                && $this->_applicationInstance->getCheckSecurityAll() == 'OK') {
                $this->_displayAddButtonQuery($instanceList,
                    '::Password',
                    \Nebule\Library\DisplayQuery::QUERY_PASSWORD,
                    '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                    . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_comebackAppId
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
                    . '&' . References::COMMAND_SWITCH_GHOST . '=' . $this->_entitiesInstance->getGhostEntityEID()
                    . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID(),
                    References::COMMAND_PASSWORD);
            } else {
                $this->_displayAddButton($instanceList, '::err_NotPermit', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, '');
            }
        } else
            $this->_displayAddButton($instanceList, '::err_NoPrivKey', \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR, '');
        $this->_addBlankLine($instanceList);
        $this->_displayAddButton($instanceList,
            '::return',
            \Nebule\Library\DisplayItemIconMessage::TYPE_BACK,
            '/?'. References::COMMAND_SWITCH_APPLICATION . '=' . $this->_comebackAppId);
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    /**
     * Display view to locking entity.
     */
    private function _displayLogout(): void {
        $this->_metrologyInstance->addLog('Display logout ' . $this->_entitiesInstance->getGhostEntityEID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '833de289');
        $this->_displaySimpleTitle('::logout');

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $this->_displayAddSecurity($instanceList, false);
        $this->_addBlankLine($instanceList);
        $this->_displayAddEID($instanceList, $this->_entitiesInstance->getGhostEntityInstance(), false);
        $this->_displayAddButton($instanceList,
            '::selfLogout',
            \Nebule\Library\DisplayItemIconMessage::TYPE_PLAY,
            '/?' . References::COMMAND_AUTH_ENTITY_LOGOUT
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_comebackAppId
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $this->_entitiesInstance->getGhostEntityEID()
            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
        $this->_displayAddButton($instanceList,
            '::flush',
            \Nebule\Library\DisplayItemIconMessage::TYPE_ERROR,
            '/?f',
            '::flush');
        $this->_addBlankLine($instanceList);
        $this->_displayAddButton($instanceList, '::return', \Nebule\Library\DisplayItemIconMessage::TYPE_BACK, '/?'. References::COMMAND_SWITCH_APPLICATION . '=' . $this->_comebackAppId);
        $instanceList->setOnePerLine();
        $instanceList->display();
    }

    private function _displayAddEID(\Nebule\Library\DisplayList $instanceList, \Nebule\Library\Node $eid, bool $isKey): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instance->setNID($eid);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableName(true);
        $instance->setEnableRefs(false);
        $instance->setEnableNID(false);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagProtection(false);
        $instance->setEnableFlagObfuscate(false);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
        $instance->setEnableStatus(true);
        $instance->setEnableContent(false);
        $instance->setEnableJS(false);
        $instance->setEnableLink(true);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setStatus('');
        if ($isKey) {
            $instance->setEnableFlagUnlocked(false);
            $instance->setName($this->_translateInstance->getTranslate('::privateKey'));
            $instance->setType(References::REFERENCE_OBJECT_TEXT);
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['lo']); // FIXME
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
        } else {
            $instance->setEnableFlagUnlocked(true);
            $instance->setFlagUnlocked($this->_unlocked);
        }
        $instanceList->addItem($instance);
    }

    private function _displayAddSecurity(\Nebule\Library\DisplayList $instanceList, bool $displayFull): void {
        $instance = new \Nebule\Library\DisplaySecurity($this->_applicationInstance);
        $instance->setSocial('all');
        $instance->setDisplayOK(!$displayFull);
        $instance->setDisplayFull($displayFull);
        $instanceList->addItem($instance);
    }

    private function _displayAddButton(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $link, string $title = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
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

    private function _displayAddButtonQuery(\Nebule\Library\DisplayList $instanceList, string $message, string $type, string $link, string $inputName): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
        $instance->setIconText($message);
        $instance->setSocial('all'); // FIXME ne marche pas
        $instance->setType($type);
        $instance->setLink($link);
        $instance->setInputName($inputName);
        $instance->setHiddenInput1('id', $this->_entitiesInstance->getServerEntityEID());
        $instanceList->addItem($instance);
    }

    private function _addBlankLine(\Nebule\Library\DisplayList $instanceList): void
    {
        $instance = new \Nebule\Library\DisplayBlankLine($this->_applicationInstance);
        $instanceList->addItem($instance);
    }

    public CONST array TRANSLATE_TABLE = [
        'fr-fr' => [
            '::ModuleName' => "Module d'authentification",
            '::MenuName' => 'Authentification',
            '::ModuleDescription' => "Module de gestion de l'authentification",
            '::ModuleHelp' => "Ce module permet de s'authentifier avec une entité.",
            '::AppTitle1' => 'Authentification',
            '::AppDesc1' => "Gestion de l'authentification",
        ],
        'en-en' => [
            '::ModuleName' => 'Authentication module',
            '::MenuName' => 'Authenticate',
            '::ModuleDescription' => 'Authentication management module',
            '::ModuleHelp' => 'This module permit to authenticate with an entity.',
            '::AppTitle1' => 'Authentication',
            '::AppDesc1' => 'Manage authentication',
        ],
        'es-co' => [
            '::ModuleName' => 'Authentication module',
            '::MenuName' => 'Authenticate',
            '::ModuleDescription' => 'Módulo de gestión de la autenticación.',
            '::ModuleHelp' => 'Este módulo permite autenticarse con una entidad.',
            '::AppTitle1' => 'Authentication',
            '::AppDesc1' => 'Manage authentication',
        ],
    ];
}
