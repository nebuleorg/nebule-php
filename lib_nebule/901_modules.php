<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe Modules
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
abstract class Module extends Functions implements ModuleInterface {
    public const string MODULE_TYPE = 'Model'; // Model | Application | Traduction
    public const string MODULE_NAME = 'None';
    public const string MODULE_MENU_NAME = 'None';
    public const string MODULE_COMMAND_NAME = 'none';
    public const string MODULE_DEFAULT_VIEW = 'disp';
    public const string MODULE_DESCRIPTION = 'Description';
    public const string MODULE_VERSION = '020261214';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = '(c) GLPv3 nebule 2013-2026';
    public const string MODULE_LOGO = '47e168b254f2dfd0a4414a0b96f853eed3df0315aecb8c9e8e505fa5d0df0e9c.sha2.256';
    public const string MODULE_HELP = 'Help';
    public const string MODULE_INTERFACE = '3.0';
    public const array MODULE_REGISTERED_VIEWS = array('disp');
    public const array MODULE_REGISTERED_ICONS = array();
    public const array MODULE_APP_TITLE_LIST = array();
    public const array MODULE_APP_ICON_LIST = array();
    public const array MODULE_APP_DESC_LIST = array();
    public const array MODULE_APP_VIEW_LIST = array();

    public const string DEFAULT_COMMAND_ACTION_DISPLAY_MODULE = 'name';

    public const string RESTRICTED_TYPE = '';
    public const string RESTRICTED_CONTEXT = '';
    public const string COMMAND_SELECT_ITEM = '';
    public const string COMMAND_SYNC_ALL = 'synchro_all';

    protected ?Applications $_applicationInstance = null;
    protected ?Displays $_displayInstance = null;
    protected ?Translates $_translateInstance = null;
    protected bool $_unlocked = false;
    protected string $_socialClass = '';
    protected string $_listOrder = 'normal';
    protected bool $_listFoldersFirst = false;
    protected ?\Nebule\Library\Group $_instanceCurrentItem = null;

    public function __toString(): string { return $this::MODULE_NAME; }



    protected function _initialisation(): void {
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();
        $this->_socialClass = $this->getFilterInput(Displays::COMMAND_SOCIAL, FILTER_FLAG_ENCODE_LOW);
    }



    public function getClassName(): string { return static::class; }

    /**
     * Retourne l'élément courant du module : la conversation en cours dans la
     * messagerie, le dossier en cours, la galerie en cours, l'article de blog
     * en cours, etc. Retourne null s'il n'y a pas d'élément courant.
     *
     * @return ?\Nebule\Library\Group
     */
    public function getCurrentItemInstance(): ?\Nebule\Library\Group { return $this->_instanceCurrentItem; }

    /**
     * Add functionalities by hooks on menu (by module) and nodes (by type).
     *  - On menu:
     *    - selfMenu: inside menu on current module, in white;
     *    - selfMenu<View>: inside menu on current module only on 'View', in white;
     *    - <Module>SelfMenu: inside menu on another module with the name 'Module', in white;
     *    - menu: inside menu on every module, on the end of list, in dark;
     *  - On node:
     *    - typeMenu<Type>: inside menu on node with the 'Type', in white;
     *    - ... FIXME
     *
     * @param string    $hookName
     * @param Node|null $instance
     * @return array
     */
    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array { return array(); }
    public function getCommonHookList(
        string $hookName,
        string $nid,
        string $names,
        string $name,
        int    $indexList = 0,
        int    $iconList = 1,
        int    $indexAdd = 2,
        int    $iconAdd = 2,
        int    $indexGet = 5,
        int    $iconGet = 6,
    ): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $hookArray = array();

        switch ($hookName) {
            case 'selfMenu':
            case 'selfMenu' . $name:
                if ($this->_socialClass !== 'myself') {
                    $hookArray[] = array(
                        'name' => '::my' . $names,
                        'icon' => $this::MODULE_REGISTERED_ICONS[$iconList],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexList]
                            . '&' . Displays::COMMAND_SOCIAL . '=myself'
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_socialClass !== 'notmyself' && $this->_displayInstance->getCurrentDisplayView() === $this::MODULE_REGISTERED_VIEWS[$indexList]) {
                    $hookArray[] = array(
                        'name' => '::other' . $names,
                        'icon' => $this::MODULE_REGISTERED_ICONS[$iconList],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexList]
                            . '&' . Displays::COMMAND_SOCIAL . '=notmyself'
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_socialClass !== 'all' && $this->_displayInstance->getCurrentDisplayView() === $this::MODULE_REGISTERED_VIEWS[$indexList]) {
                    $hookArray[] = array(
                        'name' => '::all' . $names,
                        'icon' => $this::MODULE_REGISTERED_ICONS[$iconList],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexList]
                            . '&' . Displays::COMMAND_SOCIAL . '=all'
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                    if ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView() === $this::MODULE_REGISTERED_VIEWS[$indexList]) {
                        $hookArray[] = array(
                            'name' => '::create' . $name,
                            'icon' => $this::MODULE_REGISTERED_ICONS[$iconAdd],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexAdd]
                                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                        $hookArray[] = array(
                            'name' => '::get' . $name,
                            'icon' => $this::MODULE_REGISTERED_ICONS[$iconGet],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexGet]
                                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                break;
            case 'typeMenuEntity':
                $hookArray[] = array(
                    'name' => '::my' . $names,
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexList]
                        . '&' . Displays::COMMAND_SOCIAL . '=myself'
                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                break;

            case 'rightsOwner':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'unlocked'))
                    && $this->_instanceCurrentItem->getID() !== null) {
                    $hookArray[] = array(
                        'name' => '::removeAsOwner',
                        'icon' => Displays::DEFAULT_ICON_LX,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::REMOVE_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_OWNER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                }
                break;
            case 'rightsWriter':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'unlocked')) && isset($this->_currentItemListOwners[$this->_entitiesInstance->getConnectedEntityEID()])
                    && $this->_instanceCurrentItem->getID() !== null) {
                    $hookArray[] = array(
                        'name' => '::addAsOwner',
                        'icon' => Displays::DEFAULT_ICON_ADDENT,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::ADD_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_OWNER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                    $hookArray[] = array(
                        'name' => '::removeAsWriter',
                        'icon' => Displays::DEFAULT_ICON_LX,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::REMOVE_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_WRITER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                }
                break;
            case 'rightsFollower':
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'unlocked')) && isset($this->_currentItemListOwners[$this->_entitiesInstance->getConnectedEntityEID()])
                    && $this->_instanceCurrentItem->getID() !== null) {
                    $hookArray[] = array(
                        'name' => '::addAsWriter',
                        'icon' => Displays::DEFAULT_ICON_ADDENT,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::ADD_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_WRITER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                    $hookArray[] = array(
                        'name' => '::removeAsFollower',
                        'icon' => Displays::DEFAULT_ICON_LX,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::REMOVE_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_FOLLOWER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                }
                break;
            case 'rightsAny':
                $this->_metrologyInstance->addLog('DEBUGGING rightsAny MARK1', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
                if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'unlocked')) && isset($this->_currentItemListOwners[$this->_entitiesInstance->getConnectedEntityEID()])
                    && $this->_instanceCurrentItem->getID() !== null) {
                    $this->_metrologyInstance->addLog('DEBUGGING rightsAny MARK2', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
                    $hookArray[] = array(
                        'name' => '::addAsWriter',
                        'icon' => Displays::DEFAULT_ICON_ADDENT,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::ADD_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_WRITER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                    $hookArray[] = array(
                        'name' => '::addAsFollower',
                        'icon' => Displays::DEFAULT_ICON_ADDOBJ,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentItem->getID()
                            . '&' . \Nebule\Library\ActionsGroups::ADD_MEMBER . '=' . $nid
                            . '&' . \Nebule\Library\ActionsGroups::TYPED_MEMBER . '=' . References::RID_FOLLOWER
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_tokenizeInstance->getActionTokenCommand(),
                    );
                }
                break;
        }
        return $hookArray;
    }

    public function getHookFunction(string $hookName, string $item, array $infos = []): ?\Nebule\Library\DisplayItemIconMessageSizeable { return null; }

    /**
     * Part from this module to display on browser.
     *
     * @return void
     */
    public function displayModule(): void {}

    /**
     * Inline part from this module to display on browser, called by primary page on displayModule().
     *
     * @return void
     */
    public function displayModuleInline(): void {}

    private ?string $_commandActionDisplayModuleCache = null;

    public function getExtractCommandDisplayModule(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $return = '';

        if ($this->_commandActionDisplayModuleCache !== null) {
            return $this->_commandActionDisplayModuleCache;
        }

        if ($this->_displayInstance->getCurrentDisplayView() === $this::MODULE_REGISTERED_VIEWS[1]) {
            $arg = $this->getFilterInput(self::DEFAULT_COMMAND_ACTION_DISPLAY_MODULE);

            if ($arg != '') {
                $return = $arg;
            }

            unset($arg);
        }

        $this->_commandActionDisplayModuleCache = $return;

        return $return;
    }

    public function getCSS(): void {
        ?>

/*
* CSS from <?= basename(str_replace('\\', '/', __CLASS__)) ?>::<?= __FUNCTION__ ?>() on module for application.
*
* (c) <?= \Nebule\Library\nebule::NEBULE_LICENCE ?> <?= \Nebule\Library\nebule::NEBULE_AUTHOR ?> - <?php echo \Nebule\Library\nebule::NEBULE_WEBSITE . "\n"; ?>
*
* This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public
*   License as published by the Free Software Foundation, either version 3 of the License or (at your option) any
*   later version.
*
* This program is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied
*   warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for more
*   details.
*
* You should have received a copy of the GNU General Public License along with this program.
*   See at the end of the code file. If not, see https://www.gnu.org/licenses/.
*/
        <?php
    }

    /**
     * Part of CSS from this module to display on browser.
     *
     * @return void
     */
    public function headerStyle(): void {}

    /**
     * Part of JS script from this module to display on browser.
     *
     * @return void
     */
    public function headerScript(): void {}

    /**
     * Part of the actions from this module to run before display.
     *
     * @return void
     */
    public function actions(): void {}

    public function getTranslate(string $text, string $lang = ''): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $result = $text;
        if ($this->_translateInstance === null) {
            $this->_translateInstance = $this->_applicationInstance->getTranslateInstance();
        }

        if ($lang === '') {
            $lang = $this->_translateInstance->getCurrentLanguage();
        }

        if (isset($this::TRANSLATE_TABLE[$lang][$text])) {
            $result = $this::TRANSLATE_TABLE[$lang][$text];
        }
        return $result;
    }


    /**
     * Créer un lien.
     *
     * @param string  $signer
     * @param string  $req
     * @param string  $nid1
     * @param string  $nid2
     * @param string  $nid3
     * @param boolean $obfuscate
     * @return void
     */
    protected function _createLink_DEPRECATED(string $signer, string $req, string $nid1, string $nid2, string $nid3, bool $obfuscate = false): void {
        /*$newLink = new BlocLink($this->_nebuleInstance, 'new');
        $newLink->addLink($req . '>' . $nid1 . '>' . $nid2 . '>' . $nid3, $obfuscate);
        $newLink->sign($signer);
        $newLink->write();*/
    }

    protected function _displaySimpleTitle(string $title, string $icon = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayTitle($this->_applicationInstance);
        $instance->setTitle($title);
        if ($icon !== '') {
            $instance->setIconRID($icon);
        }
        $instance->display();
    }

    protected function _displayNotImplemented(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage('::notImplemented');
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $instance->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->display();
    }

    protected function _displayNotSupported(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage('::notSupported');
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
        $instance->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->display();
    }

    protected function _displayNotPermit(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setMessage('::err_NotPermit');
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
        $instance->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->display();
    }



    protected function _getCurrentItem(string $command, string $name, ?\Nebule\Library\Group &$instance, string $defaultNID = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $nid = $this->getFilterInput($command, FILTER_FLAG_ENCODE_LOW);
        if ($nid === '') {
            $nid = $this->_sessionInstance->getSessionStoreAsString('instanceCurrent' . $name);
        }
        if ($nid === '' && \Nebule\Library\Node::checkNID($defaultNID)) {
            $nid = $defaultNID;
        }
        if ($nid === '') {
            return;
        }
        $instance = $this->_cacheInstance->newGroup($nid);
        $this->_sessionInstance->setSessionStoreAsString('instanceCurrent' . $name, $nid);
        $this->_metrologyInstance->addLog('extract current ' . $name . ' nid=' . $instance->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, '565f123c');
    }

    protected function _displayListItems(string $name, string $names, int $indexAdd = 2, int $iconAdd = 2, int $indexGet = 5, int $indexSync = 6, int $indexOption = 8, int $iconItem = 0, int $iconGet = 6): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getCreate()) {
            $this->_displaySimpleTitle('::create' . $name, $this::MODULE_REGISTERED_ICONS[$iconAdd]);
            $this->_displayItemCreateNew($name, $iconItem);
        }
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getSynchro()) {
            $this->_displaySimpleTitle('::get' . $name, $this::MODULE_REGISTERED_ICONS[$iconGet]);
            $this->_displayItemGetNew($name, $iconItem);
        }
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getAddCreateMember()) { // FIXME test to remove
            $this->_displaySimpleTitle('::addMember' . $name, $this::MODULE_REGISTERED_ICONS[$iconAdd]);
            //$this->_displayItemGetNew($name, $iconItem);
        }

        $message = match ($this->_socialClass) {
            'all' => '::all' . $names,
            'notmyself' => '::other' . $names,
            default => '::my' . $names,
        };
        $this->_displaySimpleTitle($message, $this::MODULE_LOGO);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
            $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[$iconAdd]);
            $instance->setIcon($instanceIcon);
            $instance->setMessage('::create' . $name);
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexAdd]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['ll']);
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
            $instance->setMessage('::get' . $name);
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexGet]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['synobj']);
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
            $instance->setMessage('::synchroAll');
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexSync]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . $this::COMMAND_SYNC_ALL
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['module']);
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
            $instance->setMessage('::options');
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$indexOption]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
        } else {
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instance->setMessage('::login');
            $instance->setLink('?' . \Nebule\Library\References::COMMAND_SWITCH_APPLICATION . '=2'
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
        }
        $instanceList->addItem($instance);

        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['synobj']);
        $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
        $instance->setIcon($instanceIcon2);
        $instance->setMessage('::refreshList');
        $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
            . '&' . Displays::COMMAND_SOCIAL . $this->_socialClass
            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID());
        $instanceList->addItem($instance);

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->display();

        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('list');
    }

    /**
     * Définit l'ordre d'affichage de la liste des éléments.
     * L'ordre par défaut est l'ordre chronologique des liens ('normal').
     * Doit être appelé avant _display_InlineMyItems() dans displayModuleInline().
     *
     * @param string $order 'normal' pour l'ordre chronologique, 'invert' pour l'ordre inverse
     * @return void
     */
    protected function _displayListOrder(string $order): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_listOrder = ($order === 'invert') ? 'invert' : 'normal';
    }

    /**
     * Active ou désactive l'affichage des sous-dossiers en premier dans la liste des éléments.
     * Doit être appelé avant la fonction d'affichage inline concernée dans displayModuleInline().
     *
     * @param boolean $enable true pour afficher les sous-dossiers en premier
     * @return void
     */
    protected function _displayListFoldersFirst(bool $enable = true): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_listFoldersFirst = $enable;
    }

    /**
     * Réordonne une liste d'éléments pour afficher les sous-dossiers avant les autres éléments.
     * Ne fait rien si _displayListFoldersFirst() n'a pas activé l'option.
     * L'ordre relatif à l'intérieur de chaque groupe (dossiers, autres éléments) est conservé.
     *
     * @param array $list liste des NID des éléments, ordre d'affichage courant
     * @param array $types types des éléments, clés NID, valeurs 'folder' ou 'object'
     * @return array la liste réordonnée
     */
    protected function _sortListFoldersFirst(array $list, array $types): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_listFoldersFirst) {
            return $list;
        }
        $folders = array();
        $others = array();
        foreach ($list as $nid) {
            if (isset($types[$nid]) && $types[$nid] === 'folder') {
                $folders[$nid] = $nid;
            } else {
                $others[$nid] = $nid;
            }
        }
        return $folders + $others;
    }

    protected function _display_InlineMyItems(string $name): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
$this->_metrologyInstance->addLog('DEBUGGING socialClass=' . $this->_socialClass, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '000000000');
        switch ($this->_socialClass) {
            case 'all':
                $links = $this->_nebuleInstance->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, $this::RESTRICTED_CONTEXT, 'all');
                if ($this->_listOrder === 'invert') {
                    $links = array_reverse($links);
                }
                $this->_displayListOfItems($links, 'all', 'all' . $name);
                break;
            case 'notmyself':
                $links = $this->_nebuleInstance->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, $this::RESTRICTED_CONTEXT, 'notmyself');
                if ($this->_listOrder === 'invert') {
                    $links = array_reverse($links);
                }
                $this->_displayListOfItems($links, 'notmyself', 'other' . $name);
                break;
            default:
                $links = $this->_nebuleInstance->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, $this::RESTRICTED_CONTEXT, 'myself');
$this->_metrologyInstance->addLog('DEBUGGING size links=' . count($links), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '000000000');
                $this->_getListByRight($links, References::RID_OWNER);
$this->_metrologyInstance->addLog('DEBUGGING size links=' . count($links), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '000000000');
                $this->_getListByRight($links, References::RID_WRITER);
$this->_metrologyInstance->addLog('DEBUGGING size links=' . count($links), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '000000000');
                $this->_getListByRight($links, References::RID_FOLLOWER);
$this->_metrologyInstance->addLog('DEBUGGING size links=' . count($links), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '000000000');
                if ($this->_listOrder === 'invert') {
                    $links = array_reverse($links);
                }
                $this->_displayListOfItems($links, 'myself', 'my' . $name);
        }
    }
    protected function _displayListOfItems(array $links, string $socialClass = 'all', string $hookName = ''): void {}

    protected function _getListByRight(array &$links, string $right): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid2' => $this->_entitiesInstance->getGhostEntityEID(),
            'bl/rl/nid3' => $right,
        );
        $this->_entitiesInstance->getGhostEntityInstance()->getLinks($links, $filter, 'all'); // FIXME $socialClass = self?
    }



    protected function _displayItem(string $name, int $icon = 0): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_instanceCurrentItem instanceof \Nebule\Library\Group) {
            $this->_preDisplayItem();
            if ($this->_socialClass === '') {
                $this->_socialClass = 'onlist';
            }
            $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
            if (! $this->_instanceCurrentItem->getMarkClosed()) {
                $this->_socialClass = 'all';
            }
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
            $instance->setSocial($this->_socialClass);
            $instance->setNID($this->_instanceCurrentItem);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableRefs(false);
            $instance->setEnableNID(false);
            $instance->setEnableFlags(true);
            $instance->setEnableFlagProtection(false);
            $instance->setEnableFlagObfuscate(false);
            $instance->setEnableFlagState(true);
            $instance->setEnableFlagEmotions(true);
            $instance->setEnableStatus(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(true);
            $instance->setEnableLink(true);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            //$instance->setStatus('');
            $instance->setEnableFlagUnlocked(false);
            $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[$icon]);
            //$instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon);
            $instance->setSelfHookName('self' . $name);
            $instance->display();

            $this->_applicationInstance->getDisplayInstance()->registerInlineContentID($name);
        } else {
            $this->_displayNotSupported();
        }
    }
    protected function _preDisplayItem(): void {}



    // Copy of ModuleGroups::_displayGroupCreateForm()
    protected function _displayItemCreateForm(
        string $name,
        int    $returnView = 0,
        int    $iconAdd = 1,
        bool   $withContent = true
    ): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::create' . $name, $this::MODULE_REGISTERED_ICONS[$iconAdd]);
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateGroup')) {
            $commonLink = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                . '&' . \Nebule\Library\ActionsGroups::CREATE
                . '&' . \Nebule\Library\ActionsGroups::CREATE_CONTEXT . '=' . $this::RESTRICTED_CONTEXT
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();
            if ($withContent) {
                $commonLink .= '&' . \Nebule\Library\ActionsGroups::CREATE_WITH_CONTENT;
            }

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_NAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setLink($commonLink);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            if ($this::RESTRICTED_CONTEXT !== '') {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::limitedType', $this->_translateInstance->getTranslate('::' . $this::RESTRICTED_TYPE));
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
                $instanceList->addItem($instance);
            } /*else {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_CONTEXT);
                $instance->setIconText('::membersType');
                $instance->setSelectList(array(
                    ModuleGroups::RESTRICTED_CONTEXT => $this->_translateInstance->getTranslate('::' . ModuleGroups::RESTRICTED_TYPE),
                    ModuleGroupEntities::RESTRICTED_CONTEXT => $this->_translateInstance->getTranslate('::' . ModuleGroupEntities::RESTRICTED_TYPE),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }*/

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_CLOSED);
            $instance->setIconText('::createClosed' . $name);
            $instance->setSelectList(array(
                'y' => $this->_translateInstance->getTranslate('::yes'),
                'n' => $this->_translateInstance->getTranslate('::no'),
            ));
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_OBFUSCATED);
                $instance->setIconText('::createObfuscated' . $name);
                $instance->setSelectList(array(
                    'n' => $this->_translateInstance->getTranslate('::no'),
                    'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::createThe' . $name);
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::createThe' . $name));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else {
            $this->_displayNotPermit();
        }
    }

    protected function _displayItemCreateNew(string $name, int $iconItem = 0): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getCreate()) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            if (!$this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getCreateError()) {
                $instance->setMessage('::create' . $name . 'OK');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
                $instance->setIconText('::OK');
                $instanceList->addItem($instance);

                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $instance->setSocial('myself');
                //$instance->setNID($this->_displayFolderInstance); FIXME
                $instance->setNID($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getCreateInstance());
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableRefs(false);
                $instance->setEnableNID(false);
                $instance->setEnableFlags(false);
                $instance->setEnableFlagProtection(false);
                $instance->setEnableFlagObfuscate(false);
                $instance->setEnableFlagState(false);
                $instance->setEnableFlagEmotions(false);
                $instance->setEnableStatus(false);
                $instance->setEnableContent(false);
                $instance->setEnableJS(false);
                $instance->setEnableLink(true);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setStatus('');
                $instance->setEnableFlagUnlocked(false);
                $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[$iconItem]);
                $instance->setIcon($instanceIcon);
            } else {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::create' . $name . 'NOK');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setIconText('::ERROR');
            }
            $instanceList->addItem($instance);
            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            //$instanceList->setOnePerLine();
            $instanceList->display();
        }
        echo '<br />' . "\n";
    }

    protected function _displayItemGetNew(string $name, int $iconItem = 0): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getSynchro()) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            if (!$this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getSynchroError()) {
                $instance->setMessage('::get' . $name . 'OK');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
                $instance->setIconText('::OK');
                $instanceList->addItem($instance);

                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $instance->setSocial('myself');
                //$instance->setNID($this->_displayFolderInstance); FIXME
                $instanceNID = new \Nebule\Library\Group($this->_nebuleInstance, $this->_applicationInstance->getActionInstance()->getInstanceActionsGroups()->getSynchroNID());
                $instance->setNID($instanceNID);
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableRefs(false);
                $instance->setEnableNID(false);
                $instance->setEnableFlags(false);
                $instance->setEnableFlagProtection(false);
                $instance->setEnableFlagObfuscate(false);
                $instance->setEnableFlagState(false);
                $instance->setEnableFlagEmotions(false);
                $instance->setEnableStatus(false);
                $instance->setEnableContent(false);
                $instance->setEnableJS(false);
                $instance->setEnableLink(true);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setStatus('');
                $instance->setEnableFlagUnlocked(false);
                $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[$iconItem]);
                $instance->setIcon($instanceIcon);
            } else {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::get' . $name . 'NOK');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setIconText('::ERROR');
            }
            $instanceList->addItem($instance);
            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            //$instanceList->setOnePerLine();
            $instanceList->display();
        }
        echo '<br />' . "\n";
    }



    protected function _displayModifyItem(string $name, int $icon = 3, int $returnView = 1): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayBackItemOrLogin($name, $returnView);
        if ($this->_unlocked) {
            $this->_displayNotImplemented(); // TODO
        } else {
            $this->_displayNotPermit();
        }
    }



    protected function _displayRemoveItem(string $name, int $iconDelete = 7, int $iconItem = 0, int $returnView = 1): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::remove' . $name, $this::MODULE_REGISTERED_ICONS[$iconDelete]);
        $this->_displayNotImplemented(); // TODO

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
        $instance->setMessage('::returnTo' . $name);
        $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID();
                if ($this->_instanceCurrentItem !== null) {
                        $link .= '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID();
                }
        $instance->setLink($link);
        $instanceList->addItem($instance);
        if ($this->_instanceCurrentItem instanceof \Nebule\Library\Group) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setSocial('myself');
            $instance->setNID($this->_instanceCurrentItem);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableRefs(false);
            $instance->setEnableNID(false);
            $instance->setEnableFlags(false);
            $instance->setEnableFlagProtection(false);
            $instance->setEnableFlagObfuscate(false);
            $instance->setEnableFlagState(false);
            $instance->setEnableFlagEmotions(false);
            $instance->setEnableStatus(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableLink(true);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instance->setStatus('');
            $instance->setEnableFlagUnlocked(false);
            $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[$iconItem]);
            $instance->setIcon($instanceIcon);
            $instanceList->addItem($instance);
            if ($this->_unlocked) {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
                $instance->setMessage('::remove' . $name);
                $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME // FIXME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID();
                if ($this->_instanceCurrentItem !== null) {
                        $link .= '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID();
                }
                $instance->setLink($link);
                $instanceList->addItem($instance);
            } else {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
                $instance->setMessage('::login');
                $instance->setLink('?' . \Nebule\Library\References::COMMAND_SWITCH_APPLICATION . '=2'
                    . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID());
                $instanceList->addItem($instance);
            }
        } else {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setMessage('::notSupported');
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instance->setIconText('::ERROR');
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->setOnePerLine();
        $instanceList->display();
    }



    protected function _displayGetItem(string $name, string $names, string $commandNID, string $commandURL, int $icon = 6, int $returnView = 0): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayBackItems($names, $returnView);
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeItem')) {
            $this->_displaySimpleTitle('::get' . $name, $this::MODULE_REGISTERED_ICONS[$icon]);
            $commonLink = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                . '&' . \Nebule\Library\ActionsGroups::SYNCHRO
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName($commandNID);
            $instance->setIconText('NID');
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setLink($commonLink);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName($commandURL);
            $instance->setIconText('URL');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::get' . $name);
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::getThe' . $name));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();

        } else {
            $this->_displayNotPermit();
        }
    }



    protected function _displaySynchroItem(string $name, string $commandNID, int $icon = 8, int $returnView = 1): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayBackItemOrLogin($name, $returnView);
        if ($this->_unlocked) {
            $this->_displayNotImplemented(); // TODO
        } else {
            $this->_displayNotPermit();
        }
    }



    protected array $_currentItemListFounders = array();
    protected array $_currentItemListOwners = array();
    protected array $_currentItemWritersList = array();
    protected array $_currentItemFollowersList = array();

    protected function _getCurrentItemFounders(?\Nebule\Library\Node $currentItem): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($currentItem === null) {
            return;
        }
        $oid = $currentItem->getID();
        if ($oid === '0') {
            return;
        }
        $content = $this->_ioInstance->getObject($oid);
        if ($content === '' || $content === false) {
            return;
        }
        $eid = '';
        foreach (explode("\n", $content) as $line) {
            $l = trim($line);

            if ($l === '' || str_starts_with($l, '#')) {
                continue;
            }

            $nameOnFile = trim((string)htmlspecialchars(strtok($l, '=')));
            $value = trim((string)htmlspecialchars(strtok('=')));
            if ($nameOnFile === 'eid') {
                $eid = $value;
            }
        }
        if (! \Nebule\Library\Node::checkNID($eid, false, false)) {
            return;
        }
        $this->_metrologyInstance->addLog('extract current group founder eid=' . $eid, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '0cdd6bb5');
        $this->_currentItemListFounders = array($eid => $eid);
        $this->_currentItemListOwners = array($eid => $eid);
        $this->_currentItemWritersList = array($eid => $eid);
        $this->_currentItemFollowersList = array($eid => $eid);
    }

    protected function _getCurrentItemSocialList(?\Nebule\Library\Node $currentItem): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($currentItem === null) {
            return;
        }
        if (count($this->_currentItemListFounders) === 0) {
            return;
        }

        $instance = new \Nebule\Library\Group($this->_nebuleInstance, $currentItem->getID());
        //if (!$instance->getMarkClosedGroup())
        //    return;
        $this->_currentItemListOwners = $instance->getListTypedMembersID(References::RID_OWNER, 'onlist', $this->_currentItemListFounders);
        foreach ($this->_currentItemListFounders as $eid) {
            $this->_currentItemListOwners[$eid] = $eid;
        }
        //foreach ($this->_currentItemListOwners as $eid)
        //    $this->_metrologyInstance->addLog('DEBUGGING group owner eid=' . $eid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
        $this->_currentItemWritersList = $instance->getListTypedMembersID(References::RID_WRITER, 'onlist', $this->_currentItemListOwners);
        foreach ($this->_currentItemListOwners as $eid) {
            $this->_currentItemWritersList[$eid] = $eid;
        }
        //foreach ($this->_currentItemWritersList as $eid)
        //    $this->_metrologyInstance->addLog('DEBUGGING group writer eid=' . $eid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
        $this->_currentItemFollowersList = $instance->getListTypedMembersID(References::RID_FOLLOWER, 'onlist', $this->_currentItemListOwners);
        foreach ($this->_currentItemWritersList as $eid) {
            $this->_currentItemFollowersList[$eid] = $eid;
        }
        //foreach ($this->_currentItemFollowersList as $eid)
        //    $this->_metrologyInstance->addLog('DEBUGGING group follower eid=' . $eid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
    }

    protected function _displayRightsItem(string $name, int $icon = 3, int $returnView = 1): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::rights', $this::MODULE_REGISTERED_ICONS[$icon]);
        $this->_displayBackItemOrLogin($name, $returnView);
        $this->_applicationInstance->getDisplayInstance()->registerInlineContentID('rights');
    }

    protected function _display_InlineRightsItem(string $name): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
        foreach ($this->_entitiesInstance->getListEntitiesInstances() as $entityInstance) {
            $eid = $entityInstance->getID();
            if (($this->_entitiesInstance->getConnectedEntityIsUnlocked() && isset($this->_currentItemListOwners[$this->_entitiesInstance->getConnectedEntityEID()]))
                || isset($this->_currentItemListOwners[$eid])
                || isset($this->_currentItemWritersList[$eid])
                || isset($this->_currentItemFollowersList[$eid])
            ) {
                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $instance->setNID($entityInstance);
                $instance->setIcon($instanceIcon);
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableFlags(false);
                $instance->setEnableFlagState(false);
                $instance->setEnableFlagEmotions(false);
                $instance->setEnableStatus(true);
                $instance->setEnableContent(false);
                $instance->setEnableJS(true);
                if (isset($this->_currentItemListFounders[$eid])) {
                    $instance->setSelfHookName('rightsFounder');
                    $instance->setStatus('::founder');
                } elseif (isset($this->_currentItemListOwners[$eid])) {
                    $instance->setSelfHookName('rightsOwner');
                    $instance->setStatus('::owner');
                } elseif (isset($this->_currentItemWritersList[$eid])) {
                    $instance->setSelfHookName('rightsWriter');
                    $instance->setStatus('::writer');
                } elseif (isset($this->_currentItemFollowersList[$eid])) {
                    $instance->setSelfHookName('rightsFollower');
                    $instance->setStatus('::follower');
                } else {
                    $instance->setSelfHookName('rightsAny');
                }
                $instance->setSocial('self');
                $instanceList->addItem($instance);
            }
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->display();
    }

    protected function _displayBackItemOrLogin(string $name, int $returnView = 1, string $addURL = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
        $instance->setMessage('::returnTo' . $name);
        $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . $addURL;
        if ($this->_instanceCurrentItem !== null) {
            $link .= '&' . $this::COMMAND_SELECT_ITEM . '=' . $this->_instanceCurrentItem->getID();
        }
        $instance->setLink($link);
        $instanceList->addItem($instance);
        if (!$this->_unlocked) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_PLAY);
            $instance->setMessage('::login');
            $instance->setLink('?' . \Nebule\Library\References::COMMAND_SWITCH_APPLICATION . '=2'
                . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID());
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->display();
    }

    protected function _displayBackItems(string $name, int $returnView = 0, string $addURL = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
        $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
        $instance->setMessage('::my' . $name);
        $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[$returnView]
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . $addURL);
        $instanceList->addItem($instance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_SMALL);
        $instanceList->setEnableWarnIfEmpty(false);
        $instanceList->display();
    }

    /**
     * Extrait la liste des groupes qui contiennent l'objet passé en argument.
     * Ne sont retenus que les liens d'appartenance générique, c'est-à-dire les liens
     * où le groupe porteur est aussi l'objet de caractérisation du lien.
     * Le contexte des groupes n'est pas filtré, c'est à l'appelant de le faire.
     *
     * @param \Nebule\Library\Node|null $instance
     * @return array:Group
     */
    protected function _getListGroupsOfObject(?\Nebule\Library\Node $instance): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $list = array();
        if ($instance === null) {
            return $list;
        }
        $nid = $instance->getID();
        if (!\Nebule\Library\Node::checkNID($nid)) {
            return $list;
        }
        $socialClass = $this->_socialClass;
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $links = $instance->getLinksOnFields('', '', 'f', '', $instance->getID(), '', '', $socialClass);
        foreach ($links as $link) {
            $parsed = $link->getParsed();
            if ($parsed['bl/rl/nid1'] != $parsed['bl/rl/nid3']) {
                continue;
            }
            $group = $this->_cacheInstance->newGroup($parsed['bl/rl/nid1']);
            if ($group->getHaveProperty(References::RID_OBJECT_TYPE, References::RID_OBJECT_GROUP, $socialClass)) {
                $list[$parsed['bl/rl/nid1']] = $group;
            }
        }
        return $list;
    }

    /**
     * Recherche le groupe racine du groupe donné, en remontant la hiérarchie des groupes parents.
     * Le groupe racine est le premier groupe trouvé en remontant qui a le contexte donné.
     * Si le groupe donné a lui-même le contexte, il est retourné directement.
     * Les boucles potentielles dans la hiérarchie sont neutralisées par la liste des groupes déjà visités.
     * Retourne l'ID du groupe racine, ou une chaîne vide si non trouvé.
     *
     * @param string $groupNID
     * @param string $topContext
     * @return string
     */
    protected function _findTopGroupOfGroup(string $groupNID, string $topContext): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!\Nebule\Library\Node::checkNID($groupNID)) {
            return '';
        }
        $socialClass = $this->_socialClass;
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $current = $groupNID;
        $visited = array($groupNID => true);
        while (true) {
            $instance = $this->_cacheInstance->newGroup($current);
            if ($instance->getHaveProperty(References::RID_OBJECT_TYPE, References::RID_OBJECT_GROUP, $socialClass, $topContext)) {
                return $current;
            }
            $links = $instance->getLinksOnFields('', '', 'f', '', $current, '', '', $socialClass);
            $next = '';
            foreach ($links as $link) {
                $parsed = $link->getParsed();
                if ($parsed['bl/rl/nid1'] != $parsed['bl/rl/nid3']
                    || isset($visited[$parsed['bl/rl/nid1']])
                ) {
                    continue;
                }
                $next = $parsed['bl/rl/nid1'];
                break;
            }
            if ($next === '') {
                return '';
            }
            $visited[$next] = true;
            $current = $next;
        }
    }

    /**
     * Recherche l'objet texte de description d'un objet dans une liste de contextes de groupes.
     * Le lien de description a la forme :
     *   l>NID de l'objet>NID de la description>nebule/objet/description>NID du groupe
     * La recherche est récursive sur la liste des contextes, du plus spécifique au plus général.
     * Ne sont retenus que les liens signés par une des entités du groupe des rédacteurs de
     * l'élément courant, cf Module::_display_InlineRightsItem().
     * L'objet de description doit être de type texte, cf References::REFERENCE_OBJECT_TEXT.
     * Retourne un tableau avec l'ID de l'objet texte de description le plus récent dans la clé
     * 'nid', l'ID du groupe de contexte dans la clé 'group' et la date du lien dans la clé 'date',
     * ou un tableau de chaînes vides si non trouvé.
     *
     * @param string $objectNID
     * @param array  $contextNIDs
     * @return array
     */
    protected function _findObjectDescription(string $objectNID, array $contextNIDs = array()): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $description = array('nid' => '', 'group' => '', 'date' => '');
        if (!\Nebule\Library\Node::checkNID($objectNID)) {
            return $description;
        }
        $descRID = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_DESC);
        $node = $this->_cacheInstance->newNode($objectNID);
        foreach ($contextNIDs as $groupNID) {
            $links = $node->getLinksOnFields('', '', 'l', $objectNID, '', $descRID, $groupNID, 'all');
            foreach ($links as $link) {
                // Filtre social sur les rédacteurs de l'élément courant.
                $signed = false;
                foreach ($link->getSignersEID() as $signer) {
                    if (isset($this->_currentItemWritersList[$signer])) {
                        $signed = true;
                        break;
                    }
                }
                if (!$signed) {
                    continue;
                }

                // L'objet de description doit être de type texte.
                // Le type est lu avec la classe sociale 'all' : le lien de type peut être
                // signé par une entité non autorité, cf SocialAuthority.
                $nid = $link->getParsed()['bl/rl/nid2'];
                $descInstance = $this->_cacheInstance->newNode($nid);
                if ($descInstance->getType('all') !== References::REFERENCE_OBJECT_TEXT) {
                    continue;
                }

                // Retient le lien de description le plus récent.
                if ($description['nid'] === '' || $link->getDate() > $description['date']) {
                    $description['nid'] = $nid;
                    $description['group'] = $groupNID;
                    $description['date'] = $link->getDate();
                }
            }
            if ($description['nid'] !== '') {
                break;
            }
        }
        return $description;
    }

    protected function _getDefaultItem(string $rid): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (! is_a($this->_entitiesInstance->getGhostEntityInstance(), '\Nebule\Library\Node')) {
            return '';
        }
        return $this->_entitiesInstance->getGhostEntityInstance()->getPropertyID($rid, 'self');
    }

    public const array TRANSLATE_TABLE = [
            'en-en' => [
                    '::nebule:modules::ModuleName' => 'Module of modules',
                    '::nebule:modules::MenuName' => 'Modules',
                    '::nebule:modules::ModuleDescription' => 'Module to manage modules.',
                    '::nebule:modules::ModuleHelp' => 'This application permit to see modules detected by sylabe.',
                    '::nebule:modules::AppTitle1' => 'Modules',
                    '::nebule:modules::AppDesc1' => 'Manage modules.',
            ],
    ];
}
