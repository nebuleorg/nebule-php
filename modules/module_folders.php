<?php
declare(strict_types=1);
namespace Nebule\Application\Modules;
use Nebule\Library\Cache;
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
 * This module can manage objects. Objects can be attached to groups (or objects) in a related folder.
 *
 * This module is an application module out of the nebule library. This documentation is specific to this
 * module and is not integrated into the central library documentation (cf lib_nebule/013_documentation.php
 * and Help* classes). It is the technical reference of the module implementation, notably for the links.
 * Any evolution of this module must be reflected here as its reference source.
 * The terms 'must', 'should' and 'can' are used as normative terms.
 *
 * A folder tree has one root folder ('RootFolder') and folders ('Folder') with attached objects:
 *  - Definition of new root folder with 'RootNID' NID as a group with specific context:
 *    - l>RootNID>References::REFERENCE_NEBULE_OBJET_GROUPE>References::REFERENCE_NEBULE_OBJET_TYPE>RESTRICTED_CONTEXT
 * RootNID should have content with one eid value or more. If not, should have a virtual NID.
 * RootNID should have name.
 * RootNID can have update.
 * RootNID can be marked closed:
 *    - l>RootNID>GhostEntity_EID>References::REFERENCE_NEBULE_OBJET_GROUPE_FERME
 * RESTRICTED_CONTEXT is specific to folders.
 *  - On a root folder 'RootNID' or a folder 'FolderNID', definition of a new folder with 'SubFolderNID' NID:
 *    - f>FolderNID>SubFolderNID>FolderNID
 *    - l>SubFolderNID>References::REFERENCE_NEBULE_OBJET_GROUPE>References::REFERENCE_NEBULE_OBJET_TYPE>FOLDER_CONTEXT
 * FolderNID should not have content.
 * FolderNID should have name.
 * FolderNID can have update.
 * FolderNID can be marked closed and obfuscated.
 * FOLDER_CONTEXT is the same as ModuleGalleries::FOLDER_CONTEXT and is shared with the galleries module.
 *  - On a folder 'FolderNID', attachment of a member with 'MemberNID' NID (any object, group or not):
 *    - f>FolderNID>MemberNID>FolderNID
 * A member is displayed as a folder if it is a group with a FOLDER_CONTEXT link, else as a file.
 * Removing a member removes only the member link, not the member node.
 *  - A root folder can be linked to entities (EID) or groups (GroupNID) to add rights:
 *    - f>RootNID>EID>References::RID_OWNER
 *    - f>RootNID>EID>References::RID_WRITER
 *    - f>RootNID>EID>References::RID_FOLLOWER
 *    - f>RootNID>GroupNID>References::RID_OWNER TODO
 *    - f>RootNID>GroupNID>References::RID_WRITER TODO
 *    - f>RootNID>GroupNID>References::RID_FOLLOWER TODO
 *  - Name of a root folder or folder is set as property:
 *    - l>ItemNID>NameOID>References::REFERENCE_NEBULE_OBJET_NOM>Signer_EID
 *
 * Module commands (URL arguments):
 *  - Displays::COMMAND_DISPLAY_MODE='fld' with views of MODULE_REGISTERED_VIEWS,
 *    self::COMMAND_SELECT_ROOT='root' with the RootNID to select the current root folder,
 *    and self::COMMAND_SELECT_FOLDER='folder' with the FolderNID to select the current folder.
 *  - The navigation path of folders is cached in session store key 'module:folders:path'.
 *
 * Actions (URL arguments) used to write links, cf \Nebule\Library\ActionsGroups and \Nebule\Library\ActionsObjects:
 *  - Create a root folder: \Nebule\Library\ActionsGroups::CREATE with CREATE_CONTEXT=self::RESTRICTED_CONTEXT,
 *    CREATE_NAME, optional CREATE_WITH_CONTENT, CREATE_CLOSED, CREATE_OBFUSCATED. Cf Module::_displayItemCreateForm().
 *  - Create a folder: \Nebule\Library\ActionsGroups::CREATE_MEMBER with CREATE_MEMBER_IS_GROUP,
 *    CREATE_MEMBER_NAME, CREATE_MEMBER_CONTEXT=self::FOLDER_CONTEXT and References::COMMAND_SELECT_GROUP=parent folder NID.
 *    Cf ModuleFolders::_displayAddFolder().
 *  - Attach an existing object: \Nebule\Library\ActionsGroups::ADD_MEMBER with the object NID and
 *    References::COMMAND_SELECT_GROUP=folder NID, optional ADD_MEMBER_OBFUSCATED. Cf ModuleFolders::_displayAddNode().
 *  - Upload a file: \Nebule\Library\ActionsObjects::UPLOAD_FILE with UPLOAD_FILE_GROUP=folder NID,
 *    optional UPLOAD_FILE_PROTECT, UPLOAD_FILE_OBFUSCATED. Cf ModuleFolders::_displayUploadFile().
 *  - Remove a member: \Nebule\Library\ActionsGroups::REMOVE_MEMBER with the member NID. Cf getHookList() hooks
 *    'typeFolder' and 'typeFile'.
 * Links are written by Group::setAsGroup() for typed links 'l>', Group::setAsMemberNID() and
 * Group::setAsTypedMemberNID() for member links 'f>', Node::setName() for names and Group::setMarkClosed()
 * for closed marks.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleFolders extends Module {
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'fld';
    public const string MODULE_DEFAULT_VIEW = 'roots';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020261223';
    public const string MODULE_AUTHOR = 'Projet nebule';
    public const string MODULE_LICENCE = 'GNU GLP v3 2025-2026';
    public const string MODULE_LOGO = '0390b7edb0dc9d36b9674c8eb045a75a7380844325be7e3b9557c031785bc6a2.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array(
        'roots',
        'root',
        'new_root',
        'mod_root',
        'del_root',
        'get_root',
        'syn_root',
        'rights_root',
        'options',
        'add_folder',
        'add_file',
        'upload_file',
    );
    public const array MODULE_REGISTERED_ICONS = array(
        Displays::DEFAULT_ICON_LO,
        Displays::DEFAULT_ICON_LSTOBJ,
        Displays::DEFAULT_ICON_ADDOBJ,
        Displays::DEFAULT_ICON_IMODIFY,
        Displays::DEFAULT_ICON_LD,
        Displays::DEFAULT_ICON_HELP,
        Displays::DEFAULT_ICON_LL,
        Displays::DEFAULT_ICON_LX,
        Displays::DEFAULT_ICON_SYNOBJ,
    );
    public const array MODULE_APP_TITLE_LIST = array('::AppTitle1');
    public const array MODULE_APP_ICON_LIST = array('0390b7edb0dc9d36b9674c8eb045a75a7380844325be7e3b9557c031785bc6a2.sha2.256');
    public const array MODULE_APP_DESC_LIST = array('::AppDesc1');
    public const array MODULE_APP_VIEW_LIST = array('list');

    public const string RESTRICTED_TYPE = 'Folder';
    public const string RESTRICTED_CONTEXT = '2afeddf82c8f4171fc67b9073ba5be456abb2f4da7720bb6f0c903fb0b0a4231f7e3.none.272';
    public const string FOLDER_CONTEXT = '967a0920b4091eda6c91a5234d0dc99a24b70c06740e24c8762995c6879a93b78c44.none.272';
    public const string COMMAND_SELECT_ROOT = 'root';
    public const string COMMAND_SELECT_ITEM = 'root';
    public const string COMMAND_SELECT_FOLDER = 'folder';
    public const string COMMAND_ACTION_GET_FLD_NID = 'actiongetnid';
    public const string COMMAND_ACTION_GET_FLD_URL = 'actiongeturl';

    protected ?\Nebule\Library\Group $_instanceCurrentRoot = null;
    protected ?\Nebule\Library\Group $_instanceCurrentFolder = null;
    protected array $_path = array();
    protected array $_listSigners = array();
    protected array $_listTypes = array();
    protected bool $_listFoldersFirst = true;



    protected function _initialisation(): void {
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();
        $this->_socialClass = $this->getFilterInput(Displays::COMMAND_SOCIAL, FILTER_FLAG_ENCODE_LOW);
        $this->_getCurrentItem(self::COMMAND_SELECT_ROOT, 'Root', $this->_instanceCurrentRoot);
        if (! is_a($this->_instanceCurrentRoot, 'Nebule\Library\Group') || $this->_instanceCurrentRoot->getID() == '0') {
            $this->_instanceCurrentRoot = null;
        }
        if (is_a($this->_instanceCurrentRoot, 'Nebule\Library\Group')) {
            $this->_getCurrentItem(self::COMMAND_SELECT_FOLDER, 'Folder', $this->_instanceCurrentFolder, $this->_instanceCurrentRoot->getID());
            if (!is_a($this->_instanceCurrentFolder, 'Nebule\Library\Group') || $this->_instanceCurrentFolder->getID() == '0') {
                $this->_instanceCurrentFolder = $this->_instanceCurrentRoot;
            }
        }
        $this->_getCurrentItemFounders($this->_instanceCurrentRoot);
        $this->_getCurrentItemSocialList($this->_instanceCurrentRoot);
        $this->_instanceCurrentItem = $this->_instanceCurrentFolder;
        $this->_setPath();
    }

    protected function _setPath(): void {
        if ($this->_instanceCurrentRoot === null) {
            return;
        }
        $cache = $this->_sessionInstance->getSessionStore('module:folders:path');
        if (is_array($cache)) {
            $this->_path = $cache;
        } else {
            $this->_path = array(0 => $this->_instanceCurrentRoot->getID());
        }
        if ($this->_instanceCurrentFolder->getID() != $this->_instanceCurrentRoot->getID()) {
            $inPath = false;
            foreach ($this->_path as $i => $nid) {
                if ($nid == $this->_instanceCurrentFolder->getID()) {
                    $inPath = true;
                    continue;
                }
                if ($inPath) {
                    unset($this->_path[$i]);
                }
            }
            if (!$inPath) {
                $this->_path[] = $this->_instanceCurrentFolder->getID();
            }
        } else
            $this->_path = array(0 => $this->_instanceCurrentRoot->getID());
        $this->_sessionInstance->setSessionStore('module:folders:path', $this->_path);
    }



    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null):array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $nid = $this->_applicationInstance->getCurrentObjectID();
        if ($instance !== null) {
            $nid = $instance->getID();
        }
        $hookArray = $this->getCommonHookList($hookName, $nid, 'RootFolders', 'RootFolder');

        switch ($hookName) {
            case 'selfMenu':
            case 'selfMenuFolders':
                if ($this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[1]
                    && $this->_instanceCurrentRoot !== null) {
                    $hookArray[] = array(
                        'name' => '::rights',
                        'icon' => Displays::DEFAULT_ICON_IMODIFY,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[7]
                            . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                    if ($this->_unlocked && isset($this->_currentItemListOwners[$this->_entitiesInstance->getConnectedEntityEID()])) {
                        $hookArray[] = array(
                            'name' => '::modifyRootFolder',
                            'icon' => Displays::DEFAULT_ICON_IMODIFY,
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[3]
                                . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                if ($this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[8]
                    && $this->_unlocked && isset($this->_currentItemWritersList[$this->_entitiesInstance->getConnectedEntityEID()])
                    && $this->_instanceCurrentRoot !== null) {
                    $hookArray[] = array(
                        'name' => '::removeRootFolder',
                        'icon' => Displays::DEFAULT_ICON_LX,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[4]
                            . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'typeMenuEntity':
                $hookArray[] = array(
                    'name' => '::myRootFolders',
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
                        . '&' . Displays::COMMAND_SOCIAL . '=myself'
                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                break;

            case 'typeRootFolder':
                $rootID = $nid;
                if ($this->_instanceCurrentRoot !== null) {
                    $rootID = $this->_instanceCurrentRoot->getID();
                }
                $hookArray[] = array(
                    'name' => '::seeTheRootFolder',
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . $this::COMMAND_SELECT_ROOT . '=' . $rootID
                        . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                break;

            case 'selfFolder':
            case 'selfRootFolder':
                if ($this->_instanceCurrentRoot !== null) {
                    if ($this->_unlocked && isset($this->_currentItemWritersList[$this->_entitiesInstance->getConnectedEntityEID()])) {
                        $hookArray[] = array(
                            'name' => '::addFolder',
                            'icon' => $this::MODULE_REGISTERED_ICONS[2],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                                . '&' . $this::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                                . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                        $hookArray[] = array(
                            'name' => '::addFile',
                            'icon' => $this::MODULE_REGISTERED_ICONS[2],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[11]
                                . '&' . $this::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                                . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                        $hookArray[] = array(
                            'name' => '::addObject',
                            'icon' => $this::MODULE_REGISTERED_ICONS[2],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[10]
                                . '&' . $this::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                                . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                    $hookArray[] = array(
                        'name' => '::refreshList',
                        'icon' => References::REF_IMG['synobj'],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . $this::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                            . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'typeFolder':
                $rootID = $nid;
                if ($this->_instanceCurrentRoot !== null) {
                    $rootID = $this->_instanceCurrentRoot->getID();
                }
                $hookArray[] = array(
                    'name' => '::seeTheFolder',
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . $this::COMMAND_SELECT_ROOT . '=' . $rootID
                        . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                if ($this->_instanceCurrentFolder != null
                    && $this->_unlocked && isset($this->_currentItemWritersList[$this->_entitiesInstance->getConnectedEntityEID()])) {
                    $hookArray[] = array(
                        'name' => '::removeFolder',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . $this::COMMAND_SELECT_ROOT . '=' . $rootID
                            . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                            . '&' . \Nebule\Library\ActionsGroups::REMOVE_MEMBER . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                    );
                }
                break;

            case 'typeFile':
                $rootID = $nid;
                if ($this->_instanceCurrentRoot !== null) {
                    $rootID = $this->_instanceCurrentRoot->getID();
                }
                if ($this->_instanceCurrentFolder != null) {
                    $hookArray[] = array(
                        'name' => '::removeFile',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . $this::COMMAND_SELECT_ROOT . '=' . $rootID
                            . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                            . '&' . \Nebule\Library\ActionsGroups::REMOVE_MEMBER . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                    );
                }
                break;

            case 'selfNode':
                $rootID = $nid;
                if ($this->_instanceCurrentRoot !== null) {
                    $rootID = $this->_instanceCurrentRoot->getID();
                }
                if ($this->_instanceCurrentFolder != null) {
                    $hookArray[] = array(
                        'name' => '::seeTheFolder',
                        'icon' => $this::MODULE_LOGO,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . $this::COMMAND_SELECT_ROOT . '=' . $rootID
                            . '&' . $this::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'groupsOfObject':
                $hookArray = array_merge($hookArray, $this->_getHookListGroupsOfObject($nid));
                break;
        }
        return $hookArray;
    }


    /**
     * Construit la liste des liens de retour vers les dossiers racines et sous-dossiers
     * qui contiennent l'objet donné.
     * Utilisé par le hook 'groupsOfObject' du module des objets pour la vue disp
     * avec l'argument URL dspgrp.
     *
     * @param string $nid
     * @return array
     */
    private function _getHookListGroupsOfObject(string $nid): array {
        $hookArray = array();
        if (!\Nebule\Library\Node::checkNID($nid)) {
            return $hookArray;
        }
        $socialClass = $this->_socialClass;
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $node = $this->_cacheInstance->newNode($nid);
        foreach ($this->_getListGroupsOfObject($node) as $groupID => $group) {
            // Si le groupe est un dossier racine.
            if ($group->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::RESTRICTED_CONTEXT)) {
                $hookArray[] = array(
                    'name' => $group->getName($socialClass),
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . self::COMMAND_SELECT_ROOT . '=' . $groupID
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
                continue;
            }
            // Si le groupe est un sous-dossier de dossier racine.
            if ($group->getHaveProperty(\Nebule\Library\References::RID_OBJECT_TYPE, \Nebule\Library\References::RID_OBJECT_GROUP, $socialClass, $this::FOLDER_CONTEXT)) {
                $rootID = $this->_findTopGroupOfGroup($groupID, $this::RESTRICTED_CONTEXT);
                if ($rootID === '') {
                    continue;
                }
                $hookArray[] = array(
                    'name' => $group->getName($socialClass),
                    'icon' => $this::MODULE_LOGO,
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . self::COMMAND_SELECT_ROOT . '=' . $rootID
                        . '&' . self::COMMAND_SELECT_FOLDER . '=' . $groupID
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                );
            }
        }
        return $hookArray;
    }



    public function getHookFunction(string $hookName, string $item, array $infos = []): ?\Nebule\Library\DisplayItemIconMessageSizeable {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        switch ($hookName) {
            case 'displayRootFolders':
                if (!\Nebule\Library\Node::checkNID($item)) {
                    return null;
                }
                $instanceIcon = $this->_cacheInstance->newNode($this::MODULE_REGISTERED_ICONS[1]);
                $node = $this->_cacheInstance->newNode($item);
                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $this->_getCurrentItemFounders($node);
                $this->_getCurrentItemSocialList($node);
                $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
                $instance->setSocial($this->_socialClass);
                $instance->setNID($node);
                $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                    . '&' . self::COMMAND_SELECT_ROOT . '=' . $item
                    . '&' . self::COMMAND_SELECT_FOLDER . '=' . $item
                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
                $instance->setEnableColor(true);
                $instance->setEnableIcon(true);
                $instance->setEnableName(true);
                $instance->setEnableFlags(false);
                $instance->setEnableContent(false);
                $instance->setEnableJS(true);
                if (sizeof($this->_listSigners[$item]) != 0) {
                    $instance->setEnableRefs(true);
                    $instance->setRefs($this->_listSigners[$item]);
                } else
                    $instance->setEnableRefs(false);
                $instance->setTypeHookName('typeRootFolder');
                $instance->setIcon($instanceIcon);
                return $instance;
                break;
            case 'displayFolderMembers':
                if (!\Nebule\Library\Node::checkNID($item)) {
                    return null;
                }
                if ($this->_listTypes[$item] == 'folder') {
                    $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[1]);
                    $node = $this->_cacheInstance->newNodeByType($item);
                    $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
                    $instance->setSocial($this->_socialClass);
                    $instance->setNID($node);
                    $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                        . '&' . self::COMMAND_SELECT_FOLDER . '=' . $item
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
                    $instance->setEnableColor(true);
                    $instance->setEnableIcon(true);
                    $instance->setEnableName(true);
                    $instance->setEnableFlags(false);
                    $instance->setEnableContent(false);
                    $instance->setEnableJS(true);
                    if (sizeof($this->_listSigners[$item]) != 0) {
                        $instance->setEnableRefs(true);
                        $instance->setRefs($this->_listSigners[$item]);
                    } else
                        $instance->setEnableRefs(false);
                    $instance->setTypeHookName('typeFolder');
                    $instance->setIcon($instanceIcon);
                    return $instance;
                } elseif ($this->_listTypes[$item] == 'object') {
                    $instanceIcon = $this->_cacheInstance->newNodeByType($this::MODULE_REGISTERED_ICONS[0]);
                    $node = $this->_cacheInstance->newNodeByType($item);
                    $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                    $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
                    $instance->setSocial($this->_socialClass);
                    $instance->setNID($node);
                    $link = '?' . Displays::COMMAND_DISPLAY_MODE . '=' . ModuleObjects::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . ModuleObjects::MODULE_REGISTERED_VIEWS[0]
                        . '&' . ModuleObjects::COMMAND_DISPLAY_GROUPS . '=1';
                    $description = $this->_findObjectDescription($item, array_reverse($this->_path));
                    $descriptionGroup = $description['group'];
                    if ($descriptionGroup === ''
                        && $this->_instanceCurrentFolder !== null
                    ) {
                        $descriptionGroup = $this->_instanceCurrentFolder->getID();
                    }
                    if ($descriptionGroup !== '') {
                        $link .= '&' . ModuleObjects::COMMAND_DISPLAY_DESCRIPTION . '=1'
                            . '&' . ModuleObjects::COMMAND_DESCRIPTION_GROUP . '=' . $descriptionGroup;
                        if ($description['nid'] !== '') {
                            $link .= '&' . ModuleObjects::COMMAND_DISPLAY_DESCRIPTION_TEXT . '=' . $description['nid'];
                        }
                    }
                    $link .= '&' . \Nebule\Library\References::COMMAND_SELECT_OBJECT . '=' . $item
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID();
                    $instance->setLink($link);
                    $instance->setEnableColor(true);
                    $instance->setEnableIcon(true);
                    $instance->setEnableName(true);
                    $instance->setEnableFlags(false);
                    $instance->setEnableContent(false);
                    $instance->setEnableJS(true);
                    if (sizeof($this->_listSigners[$item]) != 0) {
                        $instance->setEnableRefs(true);
                        $instance->setRefs($this->_listSigners[$item]);
                    } else
                        $instance->setEnableRefs(false);
                    $instance->setTypeHookName('typeFile');
                    $instance->setIcon($instanceIcon);
                    return $instance;
                } else
                    return null;
                break;
            default:
                return null;
        }
    }



    public function displayModule(): void {
        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[1]:
                if ($this->_instanceCurrentFolder !== null && $this->_instanceCurrentFolder->getID() != '0') {
                    $this->_displayItem('RootFolder');
                } else {
                    $this->_displayListItems('RootFolder', 'RootFolders');
                }
                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayItemCreateForm('RootFolder');
                break;
            case $this::MODULE_REGISTERED_VIEWS[3]:
                $this->_displayModifyItem('RootFolder');
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_displayRemoveItem('RootFolder');
                break;
            case $this::MODULE_REGISTERED_VIEWS[5]:
                $this->_displayGetItem('RootFolder', 'RootFolders', $this::COMMAND_ACTION_GET_FLD_NID, $this::COMMAND_ACTION_GET_FLD_URL);
                break;
            case $this::MODULE_REGISTERED_VIEWS[6]:
                $this->_displaySynchroItem('RootFolder', $this::COMMAND_ACTION_GET_FLD_NID);
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_displayRightsItem('RootFolder');
                break;
            case $this::MODULE_REGISTERED_VIEWS[8]:
                $this->_displayOptions();
                break;
            case $this::MODULE_REGISTERED_VIEWS[9]:
                $this->_displayAddFolder();
                break;
            case $this::MODULE_REGISTERED_VIEWS[10]:
                $this->_displayAddNode();
                break;
            case $this::MODULE_REGISTERED_VIEWS[11]:
                $this->_displayUploadFile();
                break;
            default:
                $this->_displayListItems('RootFolder', 'RootFolders');
                break;
        }
    }

    public function displayModuleInline(): void {
        switch ($this->_applicationInstance->getDisplayInstance()->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[0]:
                $this->_display_InlineMyItems('RootFolders');
                break;
            case $this::MODULE_REGISTERED_VIEWS[1]:
                if ($this->_instanceCurrentFolder !== null && $this->_instanceCurrentFolder->getID() != '0') {
                    $this->_display_InlineFolder();
                } else {
                    $this->_display_InlineMyItems('RootFolders');
                }
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_display_InlineRightsItem('RootFolder');
                break;
        }
    }



    protected function _preDisplayItem(): void { $this->_displayPath(); }
    protected function _displayPath(): void {
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        if ($this->_instanceCurrentItem === null) {
            return;
        }
        if ($this->_socialClass == '') {
            $this->_socialClass = 'onlist';
        }
        if (! $this->_instanceCurrentItem->getMarkClosed()) {
            $this->_socialClass = 'all';
        }
        foreach ($this->_path as $nid) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instancePath = $this->_cacheInstance->newNodeByType($nid);
            $instance->setNID($instancePath);
            $instance->setLink('?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                . '&' . self::COMMAND_SELECT_FOLDER . '=' . $nid
                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID());
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableNID(false);
            $instance->setEnableFlags(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableRefs(false);
            $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
            $instance->setSocial($this->_socialClass);
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_TINY);
        $instanceList->setPageColumns(6);
        $instanceList->display();
    }

    protected function _display_InlineFolder(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!is_a($this->_instanceCurrentItem, 'Nebule\Library\Group')) {
            $this->_displayNotSupported();
            return;
        }

        if ($this->_socialClass == '') {
            $this->_socialClass = 'onlist';
        }
        $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
        if (! $this->_instanceCurrentItem->getMarkClosed()) {
            $this->_socialClass = 'all';
        }
        $memberLinks = $this->_instanceCurrentItem->getListMembersLinks($this->_socialClass, $this->_currentItemWritersList);
        if ($this->_listOrder === 'invert') {
            $memberLinks = array_reverse($memberLinks);
        }

        $list = array();
        $this->_listSigners = array();
        $this->_listTypes = array();
        foreach ($memberLinks as $link) {
            $nid = $link->getParsed()['bl/rl/nid2'];
            $instance = $this->_cacheInstance->newNode($nid);
            $list[$nid] = $nid;
            $this->_listSigners[$nid] = $link->getSignersEID();
            $this->_socialInstance->setList($this->_currentItemWritersList, $this->_socialClass);
            if ($instance->getIsGroup($this->_socialClass, $this::FOLDER_CONTEXT)) {
                $this->_listTypes[$nid] = 'folder';
            } else {
                $this->_listTypes[$nid] = 'object';
            }
        }
        $list = $this->_sortListFoldersFirst($list, $this->_listTypes);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setListHookName('displayFolderMembers');
        $instanceList->setListSize(12);
        $instanceList->setListItems($list);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->display();
    }



    protected function _displayOptions(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayNotImplemented();
    }

    protected function _displayAddFolder(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::createFolder', $this::MODULE_REGISTERED_ICONS[2]);
        $this->_displayBackItemOrLogin('Folder');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateGroup')) {
            $link = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                . '&' . self::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_IS_GROUP
                . '&' . \Nebule\Library\ActionsGroups::CREATE_MEMBER_CONTEXT . '=' . $this::FOLDER_CONTEXT
                . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentFolder->getID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_NAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setLink($link);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            if ($this::RESTRICTED_CONTEXT !== '') {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::limitedType', $this->_translateInstance->getTranslate('::' . $this::RESTRICTED_TYPE));
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_INFORMATION);
                $instanceList->addItem($instance);
            }

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::CREATE_MEMBER_OBFUSCATED);
                $instance->setIconText('::createObfuscatedFolder');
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
            $instance->setMessage('::createTheFolder');
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::createTheFolder'));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else
            $this->_displayNotPermit();
    }

    protected function _displayAddNode(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::addObject', $this::MODULE_REGISTERED_ICONS[2]);
        $this->_displayBackItemOrLogin('Folder');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateGroup')) {
            $link = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                . '&' . self::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentFolder->getID()
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsGroups::ADD_MEMBER);
            $instance->setIconText('::nid');
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setLink($link);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsGroups::ADD_MEMBER_OBFUSCATED);
                $instance->setIconText('::createObfuscatedNode');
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
            $instance->setMessage('::addObject');
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::addObject'));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else
            $this->_displayNotPermit();
    }

    protected function _displayUploadFile(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::addFile', $this::MODULE_REGISTERED_ICONS[2]);
        $this->_displayBackItemOrLogin('Folder');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateGroup')) {
            $link = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                    . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                    . '&' . self::COMMAND_SELECT_ROOT . '=' . $this->_instanceCurrentRoot->getID()
                    . '&' . self::COMMAND_SELECT_FOLDER . '=' . $this->_instanceCurrentFolder->getID()
                    . '&' . \Nebule\Library\ActionsObjects::UPLOAD_FILE
                    . '&' . \Nebule\Library\ActionsObjects::UPLOAD_FILE_GROUP . '=' . $this->_instanceCurrentFolder->getID()
                    . '&' . References::COMMAND_SELECT_GROUP . '=' . $this->_instanceCurrentFolder->getID()
                    . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_FILE);
            $instance->setInputName(\Nebule\Library\ActionsObjects::UPLOAD_FILE);
            $instance->setIconText('::addFile');
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setLink($link);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instance->setHiddenInput1('', $this->_configurationInstance->getOptionAsString('ioReadMaxData'));
            $instanceList->addItem($instance);

            if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsObjects::UPLOAD_FILE_PROTECT);
                $instance->setIconText('::createProtectedNode');
                $instance->setSelectList(array(
                    'n' => $this->_translateInstance->getTranslate('::no'),
                    'y' => $this->_translateInstance->getTranslate('::yes'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsObjects::UPLOAD_FILE_OBFUSCATED);
                $instance->setIconText('::createObfuscatedNode');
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
            $instance->setMessage('::addFile');
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::addFile'));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else
            $this->_displayNotPermit();
    }



    // Called by Modules::_display_InlineMyItems()
    protected function _displayListOfItems(array $links, string $socialClass = 'all', string $hookName = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $foldersNID = array();
        $this->_listSigners = array();
        if ($this->_socialClass == '') {
            $this->_socialClass = 'onlist';
        }
        foreach ($links as $link) {
            $nid = $link->getParsed()['bl/rl/nid1'];
            if (!$this->_filterItemByType($nid)) {
                continue;
            }
            $signers = $link->getSignersEID(); // FIXME get all signers
            $foldersNID[$nid] = $nid;
            foreach ($signers as $signer) {
                $this->_listSigners[$nid][$signer] = $signer;
            }
        }

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setListHookName('displayRootFolders');
        $instanceList->setListSize(12);
        $instanceList->setListItems($foldersNID);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->setEnableWarnIfEmpty();
        $instanceList->display();
    }

    protected function _filterItemByType(string $nid): bool { return true; } // FIXME maybe unused



    public CONST array TRANSLATE_TABLE = [
        'en-en' => [
            '::ModuleName' => 'Folders module',
            '::MenuName' => 'Folders',
            '::ModuleDescription' => 'Folders management module',
            '::ModuleHelp' => 'This module permit to see and manage folders.',
            '::AppTitle1' => 'Folders',
            '::AppDesc1' => 'Manage folders',
        ],
    ];
}
