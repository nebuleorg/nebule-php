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
 * Ce module permet de gérer les entités.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ModuleEntities extends Module {
    public const string MODULE_TYPE = 'Application';
    public const string MODULE_NAME = '::ModuleName';
    public const string MODULE_MENU_NAME = '::MenuName';
    public const string MODULE_COMMAND_NAME = 'ent';
    public const string MODULE_DEFAULT_VIEW = 'disp';
    public const string MODULE_DESCRIPTION = '::ModuleDescription';
    public const string MODULE_VERSION = '020270102';
    public const string MODULE_AUTHOR = 'Project nebule';
    public const string MODULE_LICENCE = 'GNU GLP v3 2013-2027';
    public const string MODULE_LOGO = '94d5243e2b48bb89e91f2906bdd7f9006b1632203e831ff09615ad2ccaf20a60.sha2.256';
    public const string MODULE_HELP = '::ModuleHelp';
    public const string MODULE_INTERFACE = '3.0';

    public const array MODULE_REGISTERED_VIEWS = array(
        'list',
        'disp',
        'chng',
        'crea',
        'srch',
        'logs',
        'acts',
        'prop',
        'klst',
        'ulst',
        'slst',
        'kblst',
        'alst',
        'keys',
        'loca',
    );
    public const array MODULE_REGISTERED_ICONS = array(
        '94d672f309fcf437f0fa305337bdc89fbb01e13cff8d6668557e4afdacaea1e0.sha2.256',    // 0 : entité (personnage)
        '6d1d397afbc0d2f6866acd1a30ac88abce6a6c4c2d495179504c2dcb09d707c1.sha2.256',    // 1 : lien de chiffrement/protection
        '7e9726b5aec1b2ab45c70f882f56ea0687c27d0739022e907c50feb87dfaf37d.sha2.256',    // 2 : lien de mise à jour
        'cc2a24b13d8e03a5de238a79a8adda1a9744507b8870d59448a23b8c8eeb5588.sha2.256',    // 3 : lister les objets
        '3edf52669e7284e4cefbdbb00a8b015460271765e97a0d6ce6496b11fe530ce1.sha2.256',    // 4 : lister les entités
        'cba3712128bbdd5243af372884eb647595103bb4c1f1b4d2e2bf62f0eba3d6e6.sha2.256',    // 5 : ajouter une entité
        '468f2e420371343c58dcdb49c4db9f00b81cce029a5ee1de627b9486994ee199.sha2.256',    // 6 : synchroniser une entité
        '4de7b15b364506d693ce0cd078398fa38ff941bf58c5f556a68a1dcd7209a2fc.sha2.256',    // 7 : messagerie down
        'a16490f9b25b2d3d055e50a2593ceda10c9d1608505e27acf15a5e2ecc314b52.sha2.256',    // 8 : messagerie up
        '1c6db1c9b3b52a9b68d19c936d08697b42595bec2f0adf16e8d9223df3a4e7c5.sha2.256',    // 9 : clé
        '94d5243e2b48bb89e91f2906bdd7f9006b1632203e831ff09615ad2ccaf20a60.sha2.256',    // 10 : entité (objet)
        'de62640d07ac4cb2f50169fa361e062ed3595be1e973c55eb3ef623ed5661947.sha2.256',    // 11 : verrouillage entité.
    );
    public const array MODULE_APP_TITLE_LIST = array('::AppTitle1');
    public const array MODULE_APP_ICON_LIST = array('94d5243e2b48bb89e91f2906bdd7f9006b1632203e831ff09615ad2ccaf20a60.sha2.256');
    public const array MODULE_APP_DESC_LIST = array('::AppDesc1');
    public const array MODULE_APP_VIEW_LIST = array('list');

    public const string COMMAND_SYNC_KNOWN_ENTITIES = 'synknownent';
    public const string COMMAND_SYNC_NEBULE_ENTITIES = 'synnebent';
    public const int DEFAULT_ENTITIES_DISPLAY_NUMBER = 12;
    public const int DEFAULT_ATTRIBS_DISPLAY_NUMBER = 10;

    private string $_displayEntityEID = '';
    private ?\Nebule\Library\Entity $_displayEntityInstance = null;
    private string $_hashEntity;
    private \Nebule\Library\Node $_hashEntityObject;
    private string $_hashType;
    private ?array $_ghostDesignatedMasters = null;



    protected function _initialisation(): void {
        $this->_nebuleInstance = $this->_applicationInstance->getNebuleInstance();
        $this->_displayInstance = $this->_applicationInstance->getDisplayInstance();
        $this->_translateInstance = $this->_applicationInstance->getTranslateInstance();
        $this->_unlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked();
        $this->_findDisplayEntity();
        $this->_hashType = $this->getNidFromData('nebule/objet/type');
        $this->_hashEntity = $this->getNidFromData('application/x-pem-file');
        $this->_hashEntityObject = $this->_cacheInstance->newNodeByType($this->_hashEntity);
    }



    public function getHookList(string $hookName, ?\Nebule\Library\Node $instance = null): array {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($instance !== null) {
            $nid = $instance->getID();
            if (!$instance instanceof \Nebule\Library\Entity && $instance->getIsEntity()) {
                $instance = $this->_cacheInstance->newNodeByType($nid, \Nebule\Library\cache::TYPE_ENTITY);
            }
        } else
            $nid = $this->_nebuleInstance->getCurrentObjectOID();

        $hookArray = array();
        switch ($hookName) {
            case 'selfMenu':
            case 'selfMenuEntity':
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[8]) {
                    $hookArray[] = array(
                        'name' => '::MyEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[8]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[0]) {
                    $hookArray[] = array(
                        'name' => '::KnownEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[9]) {
                    $hookArray[] = array(
                        'name' => '::UnknownEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[9]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[11]) {
                    $hookArray[] = array(
                        'name' => '::KnownByEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[11]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[12]) {
                    $hookArray[] = array(
                        'name' => '::allEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[12]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[10]) {
                    $hookArray[] = array(
                        'name' => '::SpecialEntities',
                        'icon' => $this::MODULE_REGISTERED_ICONS[4],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[10]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[7]) {
                    $hookArray[] = array(
                        'name' => '::DescriptionEntity',
                        'icon' => $this::MODULE_REGISTERED_ICONS[10],
                        'desc' => '::DescriptionEntityDesc',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[7]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_configurationInstance->checkBooleanOptions(['permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitWriteEntity'])
                    && ($this->_unlocked || $this->_configurationInstance->getOptionAsBoolean('permitPublicCreateEntity'))
                ) {
                    $hookArray[] = array(
                        'name' => '::CreateEntity',
                        'icon' => $this::MODULE_REGISTERED_ICONS[5],
                        'desc' => '::CreateEntityDesc',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[3]
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }

                if ($this->_configurationInstance->checkBooleanOptions(['permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitSynchronizeObject', 'permitSynchronizeLink', 'unlocked'])) {
                    $hookArray[] = array(
                        'name' => '::SearchEntity',
                        'icon' => Displays::DEFAULT_ICON_LF,
                        'desc' => '::SearchEntityDesc',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[4]
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_displayEntityEID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                if ($this->_displayInstance->getCurrentDisplayView() != self::MODULE_REGISTERED_VIEWS[7]) {
                    $hookArray[] = array(
                        'name' => '::EntityKeys',
                        'icon' => $this::MODULE_REGISTERED_ICONS[10],
                        'desc' => '::EntityKeys',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[13]
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_displayEntityEID
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'selfMenuObject':
                if ($instance instanceof \Nebule\Library\Entity) {
                    $hookArray[] = array(
                        'name' => '::ShowEntity',
                        'icon' => $this::MODULE_REGISTERED_ICONS[10],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                    );
                }
                break;

            case 'typeMenuEntity':
                if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                    $hookArray[] = array(
                        'name' => '::lock',
                        'icon' => $this::MODULE_REGISTERED_ICONS[11],
                        'desc' => '',
                        'link' => '?' . References::COMMAND_SWITCH_APPLICATION . '=2'
                            . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID()
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . References::COMMAND_AUTH_ENTITY_LOGOUT
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid,
                    );
                    if ($nid != $this->_entitiesInstance->getConnectedEntityEID()) {
                    $hookArray[] = array(
                        'name' => '::seeAs',
                        'icon' => $this::MODULE_REGISTERED_ICONS[11],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_CONNECTED . '=' . $nid,
                        );
                    }
                    $hookArray[] = array(
                        'name' => '::modify',
                        'icon' => $this::MODULE_REGISTERED_ICONS[2],
                        'desc' => '',
                        'link' => '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[2]
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid,
                        );
                    $hookArray[] = array(
                        'name' => 'Locations',
                        'icon' => $this::MODULE_REGISTERED_ICONS[2],
                        'desc' => '',
                        'link' => '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[14]
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid,
                        );
                } elseif ($this->_configurationInstance->getOptionAsBoolean('permitAuthenticateEntity')) {
                    $hookArray[] = array(
                        'name' => '::unlock',
                        'icon' => $this::MODULE_REGISTERED_ICONS[11],
                        'desc' => '',
                        'link' => '?' . References::COMMAND_SWITCH_APPLICATION . '=2'
                            . '&' . References::COMMAND_APPLICATION_BACK . '=' . $this->_routerInstance->getApplicationIID()
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=login'
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid,
                        );
                    if ($nid != $this->_entitiesInstance->getConnectedEntityEID()) {
                    $hookArray[] = array(
                        'name' => '::connectWith',
                        'icon' => $this::MODULE_REGISTERED_ICONS[11],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . References::COMMAND_SWITCH_GHOST . '=' . $nid
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_CONNECTED . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    }
                }
                $hookArray[] = array(
                    'name' => '::SynchronizeEntity',
                    'icon' => $this::MODULE_REGISTERED_ICONS[6],
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                        . '&' . \Nebule\Library\ActionsEntities::SYNCHRONIZE
                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                    );
                if ($this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[1]) {
                    $hookArray[] = array(
                        'name' => '::ShowEntity',
                        'icon' => $this::MODULE_REGISTERED_ICONS[0],
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                    $hookArray[] = array(
                        'name' => '::DescriptionEntity',
                        'icon' => $this::MODULE_REGISTERED_ICONS[10],
                        'desc' => '::DescriptionEntityDesc',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[7]
                            . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID(),
                        );
                }
                if ($this->_entitiesInstance->getConnectedEntityIsUnlocked() && $nid != $this->_entitiesInstance->getConnectedEntityEID()) {
                    if ($this->_entitiesInstance->getIsKnownEntity($nid)) {
                        $hookArray[] = array(
                            'name' => '::dontKnowThisEntity',
                            'icon' => References::REF_IMG['lx'],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=x>' . $this->_entitiesInstance->getConnectedEntityEID() . '>' . $nid . '>' . $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_SUIVI)
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    } else {
                        $hookArray[] = array(
                            'name' => '::knowThisEntity',
                            'icon' => References::REF_IMG['addent'],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=f>' . $this->_entitiesInstance->getConnectedEntityEID() . '>' . $nid . '>' . $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_ENTITE_SUIVI)
                                . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    }
                }

                /*if (!$this->_applicationInstance->getMarkObject($object)) {
                    // Mark entity.
                    $hookArray[] = array(
                        'name' => '::MarkAdd',
                        'icon' => Display::DEFAULT_ICON_MARK,
                        'desc' => '',
                        'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                            . '&' . Displays::DEFAULT_DISPLAY_COMMAND_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                            . '&' . References::COMMAND_SELECT_OBJECT . '=' . $object
                            . '&' . ActionsMarks::MARK . '=' . $object
                            . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                            . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                }*/
                break;

            case '::DisplayMyEntities':
            case '::DisplayKnownEntity':
                $hookArray[] = array(
                    'name' => '::SynchronizeKnownEntities',
                    'icon' => $this::MODULE_REGISTERED_ICONS[6],
                    'desc' => '',
                    'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[0]
                        . '&' . \Nebule\Library\ActionsEntities::SYNCHRONIZE
                        . '&' . self::COMMAND_SYNC_KNOWN_ENTITIES
                        . '&' . References::COMMAND_SWITCH_GHOST . '=' . $this->_entitiesInstance->getGhostEntityEID()
                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                    );
                break;

            case '::DisplayAuthorityEntities':
                if (($this->_authoritiesInstance->getIsPuppetMaster($this->_entitiesInstance->getConnectedEntityInstance())
                                || $this->_getActAsMasterMode())
                        && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
                        && $nid != $this->_entitiesInstance->getConnectedEntityEID()
                        && $this->_displayInstance->getCurrentDisplayView() == self::MODULE_REGISTERED_VIEWS[10]
                ) {
                    // En mode permitDefaultEntityAsMaster sans être le puppetmaster de la configuration,
                    // l'état des boutons suit les désignations signées de l'entité en cours
                    // et non celles du puppetmaster de la configuration.
                    $actAsMaster = $this->_getActAsMasterMode();
                    $ghostDesignated = $this->_getGhostDesignatedMasters();
                    $isMasterSecurity = $actAsMaster
                            ? isset($ghostDesignated[References::RID_SECURITY_AUTHORITY][$nid])
                            : $this->_authoritiesInstance->getIsSecurityMasterEID($nid);
                    // Promote as master of security.
                    if ($isMasterSecurity) {
                        $req = 'x';
                        $hookArray[] = array(
                                'name' => '::UnsetSecurityMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::UnsetSecurityMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_SECURITY_AUTHORITY . '>' . $nid . '>' . References::RID_SECURITY_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    } else {
                        $req = 'l';
                        $hookArray[] = array(
                                'name' => '::SetSecurityMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::SetSecurityMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_SECURITY_AUTHORITY . '>' . $nid . '>' . References::RID_SECURITY_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    }
                    $isMasterCode = $actAsMaster
                            ? isset($ghostDesignated[References::RID_CODE_AUTHORITY][$nid])
                            : $this->_authoritiesInstance->getIsCodeMasterEID($nid);
                    // Promote as master of code.
                    if ($isMasterCode) {
                        $req = 'x';
                        $hookArray[] = array(
                                'name' => '::UnsetCodeMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::UnsetCodeMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_CODE_AUTHORITY . '>' . $nid . '>' . References::RID_CODE_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    } else {
                        $req = 'l';
                        $hookArray[] = array(
                                'name' => '::SetCodeMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::SetCodeMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_CODE_AUTHORITY . '>' . $nid . '>' . References::RID_CODE_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    }
                    $isMasterDirectory = $actAsMaster
                            ? isset($ghostDesignated[References::RID_DIRECTORY_AUTHORITY][$nid])
                            : $this->_authoritiesInstance->getIsDirectoryMasterEID($nid);
                    // Promote as master of the directory.
                    if ($isMasterDirectory) {
                        $req = 'x';
                        $hookArray[] = array(
                                'name' => '::UnsetDirectoryMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::UnsetDirectoryMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_DIRECTORY_AUTHORITY . '>' . $nid . '>' . References::RID_DIRECTORY_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    } else {
                        $req = 'l';
                        $hookArray[] = array(
                                'name' => '::SetDirectoryMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::SetDirectoryMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_DIRECTORY_AUTHORITY . '>' . $nid . '>' . References::RID_DIRECTORY_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    }
                    $isMasterTime = $actAsMaster
                            ? isset($ghostDesignated[References::RID_TIME_AUTHORITY][$nid])
                            : $this->_authoritiesInstance->getIsTimeMasterEID($nid);
                    // Promote as master of time.
                    if ($isMasterTime) {
                        $req = 'x';
                        $hookArray[] = array(
                                'name' => '::UnsetTimeMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::UnsetTimeMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_TIME_AUTHORITY . '>' . $nid . '>' . References::RID_TIME_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    } else {
                        $req = 'l';
                        $hookArray[] = array(
                                'name' => '::SetTimeMaster',
                                'icon' => $this::MODULE_REGISTERED_ICONS[2],
                                'desc' => '::SetTimeMaster',
                                'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                        . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this->_displayInstance->getCurrentDisplayView()
                                        . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                        . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                        . '&' . \Nebule\Library\ActionsLinks::SIGN1 . '=' . $req . '>' . References::RID_TIME_AUTHORITY . '>' . $nid . '>' . References::RID_TIME_AUTHORITY
                                        . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                        );
                    }
                } else {
                    $hookArray[] = array(
                            'name' => '::SynchronizeEntity',
                            'icon' => $this::MODULE_REGISTERED_ICONS[6],
                            'desc' => '',
                            'link' => '?' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                                    . '&' . \Nebule\Library\ActionsEntities::SYNCHRONIZE
                                    . '&' . References::COMMAND_SELECT_ENTITY . '=' . $nid
                                    . '&' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand(),
                    );
                }
                break;
        }
        return $hookArray;
    }



    public function displayModule(): void {
        switch ($this->_displayInstance->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[0]:
                $this->_displayKnownEntitiesList();
                break;
//            case $this::MODULE_REGISTERED_VIEWS[1]:
//                $this->_displayEntityDisp();
//                break;
            case $this::MODULE_REGISTERED_VIEWS[2]:
                $this->_displayEntityChange();
                break;
            case $this::MODULE_REGISTERED_VIEWS[3]:
                $this->_displayEntityCreate();
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_displayEntitySearch();
                break;
            case $this::MODULE_REGISTERED_VIEWS[5]:
                $this->_displayEntityLogs();
                break;
            case $this::MODULE_REGISTERED_VIEWS[6]:
                $this->_displayEntityActs();
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_displayEntityProp();
                break;
            case $this::MODULE_REGISTERED_VIEWS[8]:
                $this->_displayMyEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[9]:
                $this->_displayUnknownEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[10]:
                $this->_displaySpecialEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[11]:
                $this->_displayKnownByEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[12]:
                $this->_displayAllEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[13]:
                $this->_displayEntityKeys();
                break;
            case $this::MODULE_REGISTERED_VIEWS[14]:
                $this->_displayEntityLocations();
                break;
            default:
                $this->_displayEntityDisplay();
                break;
        }
    }

    public function displayModuleInline(): void {
        switch ($this->_displayInstance->getCurrentDisplayView()) {
            case $this::MODULE_REGISTERED_VIEWS[0]:
                $this->_display_InlineKnownEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[4]:
                $this->_display_InlineEntitySearch();
                break;
            case $this::MODULE_REGISTERED_VIEWS[7]:
                $this->_display_InlineEntityProp();
                break;
            case $this::MODULE_REGISTERED_VIEWS[8]:
                $this->_display_InlineMyEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[9]:
                $this->_display_InlineUnknownEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[10]:
                $this->_display_InlineSpecialEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[11]:
                $this->_display_InlineKnownByEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[12]:
                $this->_display_InlineAllEntitiesList();
                break;
            case $this::MODULE_REGISTERED_VIEWS[13]:
                $this->_display_InlineEntityKeys();
                break;
        }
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
input {
    background: rgba(255, 255, 255, 0.5);
    color: #000000;
    margin: 0;
    margin-top: 5px;
    border: 0;
    box-shadow: initial;
    padding: 5px;
    background-origin: border-box;
    text-align: left;
}

.moduleEntitiesCreate {
    margin-bottom: 60px;
    clear: both;
}

.moduleEntitiesCreateHeader p {
    font-weight: bold;
    margin: 0;
    padding: 0;
}

.moduleEntitiesCreateProperty {
    clear: both;
}

.moduleEntitiesCreatePropertyName {
    float: left;
    width: 25%;
    text-align: right;
    padding-top: 10px;
}

.moduleEntitiesCreatePropertyEntry {
    margin-top: 2px;
    margin-bottom: 2px;
    float: right;
    width: 70%;
}

.moduleEntitiesCreateSubmit {
    clear: both;
}

.moduleEntitiesCreateSubmitEntry {
    width: 100%;
    text-align: center;
}

#moduleEntitiesCreatePropertyEntryNom {
    background: #ffffff;
}

#moduleEntitiesCreatePropertyNamePWD1 {
    font-weight: bold;
    text-align: left;
}

#moduleEntitiesCreatePropertyEntryPWD1 {
    background: #ffffff;
}

#moduleEntitiesCreatePropertyEntryPWD2 {
    background: #ffffff;
}

/* Les logs et acts */
.moduleEntitiesActionText {
    padding: 20px;
    padding-left: 74px;
    background: rgba(255, 255, 255, 0.5);
    background-origin: border-box;
    color: #000000;
    clear: both;
}

.moduleEntitiesActionTextList1 {
    padding: 10px;
    padding-left: 74px;
    min-height: 64px;
    background: rgba(230, 230, 230, 0.5);
    background-origin: border-box;
    color: #000000;
    clear: both;
}

.moduleEntitiesActionTextList2 {
    padding: 10px;
    padding-left: 74px;
    min-height: 64px;
    background: rgba(255, 255, 255, 0.5);
    background-origin: border-box;
    color: #000000;
    clear: both;
}

.moduleEntitiesActionDivIcon {
    float: left;
    margin-right: 5px;
}

.moduleEntitiesActionDate {
    float: right;
    margin-left: 5px;
    font-family: monospace;
}

.moduleEntitiesActionTitle {
    font-weight: bold;
    font-size: 1.2em;
}

.moduleEntitiesActionType {
    font-style: italic;
    font-size: 0.8em;
    margin-bottom: 10px;
}

.moduleEntitiesActionFromTo {
}

/* Les propriétés */
.moduleEntitiesDescList1 {
    padding: 5px;
    background: rgba(255, 255, 255, 0.5);
    background-origin: border-box;
    color: #000000;
    clear: both;
}

.moduleEntitiesDescList2 {
    padding: 5px;
    background: rgba(230, 230, 230, 0.5);
    background-origin: border-box;
    color: #000000;
    clear: both;
}

.moduleEntitiesDescError {
    padding: 5px;
    background: rgba(0, 0, 0, 0.3);
    background-origin: border-box;
    clear: both;
}

.moduleEntitiesDescError .moduleEntitiesDescAttrib {
    font-style: italic;
    color: #202020;
}

.moduleEntitiesDescIcon {
    float: left;
    margin-right: 5px;
}

.moduleEntitiesDescContent {
    min-width: 300px;
}

.moduleEntitiesDescDate, .moduleEntitiesDescSigner {
    float: right;
    margin-left: 10px;
}

.moduleEntitiesDescValue {
    font-weight: bold;
}

.moduleEntitiesDescEmotion {
    font-weight: bold;
}

.moduleEntitiesDescEmotion img {
    height: 16px;
    width: 16px;
}

/* Connexion */
#moduleEntitiesConnect {
    text-align: center;
}

        <?php
    }

    public function headerStyle(): void {}

    public function actions(): void { // TODO refactor
        $this->_findSynchronizeEntity();
        $this->_actionSynchronizeEntity();
        $this->_findSearchEntity();
        $this->_actionSearchEntity();
    }



    private function _findDisplayEntity(): void {
        $this->_displayEntityEID = $this->_nebuleInstance->getCurrentEntityEID();
        if ($this->_displayEntityEID !== '0') {
            $this->_displayEntityInstance = $this->_nebuleInstance->getCurrentEntityInstance();
        } else {
            $this->_displayEntityEID = $this->_entitiesInstance->getGhostEntityEID();
            $this->_displayEntityInstance = $this->_entitiesInstance->getGhostEntityInstance();
        }
    }



    private bool $_synchronizeEntity = false;

    private function _findSynchronizeEntity(): void { // TODO refactor
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $arg = $this->getFilterInput(\Nebule\Library\ActionsEntities::SYNCHRONIZE, FILTER_FLAG_NO_ENCODE_QUOTES);

        if ($arg !== ''
            && $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitSynchronizeObject', 'permitSynchronizeLink', 'unlocked'))
        ) {
            $this->_synchronizeEntity = true;
        }
        unset($arg);
    }

    private function _actionSynchronizeEntity(): void { // TODO refactor
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitSynchronizeObject', 'permitSynchronizeLink', 'unlocked'))
            && $this->_synchronizeEntity
        ) {
            echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNLNK')
                . $this->_displayInstance->displayInlineObjectColorIconName($this->_displayEntityInstance);
            echo ' &nbsp;&nbsp;';
            echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNOBJ')
                . $this->_displayInstance->displayInlineObjectColorIconName($this->_displayEntityInstance);
            echo ' &nbsp;&nbsp;';
            echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNENT')
                . $this->_displayInstance->displayInlineObjectColorIconName($this->_displayEntityInstance);

            // A faire...

        }
    }


    private string $_searchEntityURL = '';
    private string $_searchEntityID = '';
    private ?\Nebule\Library\Node $_searchEntityInstance = null;

    private function _findSearchEntity(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $arg_url = $this->getFilterInput('srchurl', FILTER_FLAG_ENCODE_LOW);
        if ($arg_url !== ''
            && strlen($arg_url) >= 8
        ) {
            $this->_searchEntityURL = $arg_url;
        }

        $arg_id = filter_var($this->getFilterInput('srchid', FILTER_FLAG_ENCODE_LOW), FILTER_SANITIZE_URL);
        if (\Nebule\Library\Node::checkNID($arg_id)
            && $arg_url != 'http' . '://' . 'localhost'
            && $arg_url != 'http' . '://' . '127.0.0.1'
            && $arg_url != 'http' . '://' . 'localhost/'
            && $arg_url != 'http' . '://' . '127.0.0.1/'
            && $arg_url != 'https://localhost'
            && $arg_url != 'https://127.0.0.1'
            && $arg_url != 'https://localhost/'
            && $arg_url != 'https://127.0.0.1/'
        ) {
            $this->_searchEntityID = $arg_id;
            $this->_searchEntityInstance = $this->_cacheInstance->newNodeByType($arg_url, \Nebule\Library\Cache::TYPE_ENTITY);
        }
    }

    private function _actionSearchEntity(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ( $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitSynchronizeLink', 'permitSynchronizeObject', 'unlocked'))
            && ($this->_searchEntityID !== ''
                || $this->_searchEntityURL !== ''
            )
        ) {
            // Recherche l'entité.
            if ($this->_searchEntityID !== ''
                && $this->_searchEntityURL !== ''
            ) {
                // Si recherche sur ID et URL.
                echo $this->_applicationInstance->getTranslateInstance()->getTranslate('Recherche')
                    . ' ' . $this->_searchEntityURL
                    . ' ' . $this->_displayInstance->displayInlineObjectColorIconName($this->_searchEntityInstance);
            } elseif ($this->_searchEntityID !== ''
                && $this->_searchEntityURL === ''
            ) {
                // Sinon recherche sur ID.
                echo $this->_applicationInstance->getTranslateInstance()->getTranslate('Recherche')
                    . ' ' . $this->_displayInstance->displayInlineObjectColorIconName($this->_searchEntityInstance);
            } elseif ($this->_searchEntityID === ''
                && $this->_searchEntityURL !== ''
            ) {
                // Sinon recherche sur URL.
                echo $this->_applicationInstance->getTranslateInstance()->getTranslate('Recherche')
                    . ' ' . $this->_searchEntityURL;
            }

            // A faire...

        }
    }



    private function _displayEntityDisplay(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreate()) {
            $this->_displaySimpleTitle('::CreateEntity', $this::MODULE_REGISTERED_ICONS[5]);
            $this->_displayEntityCreateNew();
        } else {
            echo '<div class="layout-list">' . "\n";
            echo '<div class="textListObjects">' . "\n";

            $entity = $this->_displayEntityInstance;
            $messages = array();
            $entityType = $entity->getKeyType();
            if ($entityType != '') {
                $messages[] = 'Type: ' . $entityType;
            }
            if ($this->_authoritiesInstance->getIsGlobalAuthority($entity)) {
                $messages[] = 'Global authority';
            }
            if ($this->_authoritiesInstance->getIsLocalAuthority($entity)) {
                $messages[] = 'Local authority';
            }
            if ($this->_authoritiesInstance->getIsPuppetMaster($entity)) {
                $messages[] = 'Master of all';
            }
            if ($this->_authoritiesInstance->getIsSecurityMaster($entity)) {
                $messages[] = 'Master of security';
            }
            if ($this->_authoritiesInstance->getIsCodeMaster($entity)) {
                $messages[] = 'Master of code';
            }
            if ($this->_authoritiesInstance->getIsDirectoryMaster($entity)) {
                $messages[] = 'Master of directory';
            }
            if ($this->_authoritiesInstance->getIsTimeMaster($entity)) {
                $messages[] = 'Master of time';
            }
            $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setSocial('self');
            $instance->setNID($entity);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setIcon($instanceIcon);
            $instance->setEnableName(true);
            $instance->setEnableFlags(true);
            $instance->setEnableFlagUnlocked(true);
            $instance->setFlagUnlocked($entity->getHavePrivateKeyPassword());
            $instance->setEnableFlagState(true);
            $instance->setEnableFlagEmotions(true);
            if (count($messages) > 0) {
                $instance->setFlagMessageList($messages);
            }
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setSelfHookName('typeMenuEntity');
            $instance->setEnableStatus(false);
            $instance->setSize(\Nebule\Library\DisplayItem::SIZE_LARGE);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_LONG);
            $instance->display();

            echo '</div>' . "\n";
            echo '</div>' . "\n";
        }
    }



    private function _displayEntityChange(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        echo '<div class="layout-list">' . "\n";
        echo '<div class="textListObjects">' . "\n";

        $entity = $this->_displayEntityInstance;
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);

        $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
        $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instance->setSocial('all');
        $instance->setNID($entity);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableName(true);
        $instance->setEnableRefs(false);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagUnlocked(true);
        $instance->setEnableFlagProtection(false);
        $instance->setEnableFlagObfuscate(false);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
        $instance->setEnableStatus(false);
        $instance->setEnableContent(false);
        $instance->setEnableJS(false);
        $instance->setEnableLink(true);
        $instance->setFlagUnlocked($entity->getHavePrivateKeyPassword());
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setIcon($instanceIcon);
        $instanceList->addItem($instance);

        if ($this->_actionInstance->getInstanceActionsEntities()->getChangeNameTry()
                || $this->_actionInstance->getInstanceActionsEntities()->getChangePrefixTry()
                || $this->_actionInstance->getInstanceActionsEntities()->getChangeSuffixTry()
                || $this->_actionInstance->getInstanceActionsEntities()->getChangeFirstnameTry()
                || $this->_actionInstance->getInstanceActionsEntities()->getChangeNicknameTry()
        ) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            if (($this->_actionInstance->getInstanceActionsEntities()->getChangeNameTry() && $this->_actionInstance->getInstanceActionsEntities()->getChangeNameOk())
                    || ($this->_actionInstance->getInstanceActionsEntities()->getChangePrefixTry() && $this->_actionInstance->getInstanceActionsEntities()->getChangePrefixOk())
                    || ($this->_actionInstance->getInstanceActionsEntities()->getChangeSuffixTry() && $this->_actionInstance->getInstanceActionsEntities()->getChangeSuffixOk())
                    || ($this->_actionInstance->getInstanceActionsEntities()->getChangeFirstnameTry() && $this->_actionInstance->getInstanceActionsEntities()->getChangeFirstnameOk())
                    || ($this->_actionInstance->getInstanceActionsEntities()->getChangeNicknameTry() && $this->_actionInstance->getInstanceActionsEntities()->getChangeNicknameOk())
            ) {
                $instance->setMessage('::EntityModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
            } else {
                $instance->setMessage('::EntityNotModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            }
            $instance->setSocial('all');
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceList->addItem($instance);
        }

        if ($this->_actionInstance->getInstanceActionsEntities()->getChangePasswordTry()) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setSocial('all');
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            if ($this->_actionInstance->getInstanceActionsEntities()->getChangePasswordOk()) {
                $instance->setMessage('::PasswordModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
            } else {
                $instance->setMessage('::PasswordNotModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            }
            $instanceList->addItem($instance);
        }
        $commonLink = '?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[2]
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

        if ( $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitWriteEntity', 'unlocked'))) {
            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue($entity->getPrefixName('self'));
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_PREFIX);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_PREFIX);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue($entity->getFirstname('self'));
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_FIRSTNAME);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_PRENOM);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue($entity->getSurname('self'));
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_NICKNAME);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_SURNOM);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue($entity->getName('self'));
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_NAME);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue($entity->getSuffixName('self'));
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_SUFFIX);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_SUFFIX);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_PASSWORD1);
            $instance->setLink($commonLink . '&' . \Nebule\Library\ActionsEntities::CHANGE_PASSWORD);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setIconText('::Password');
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CHANGE_PASSWORD2);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconText('::confirm');
        } else {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setMessage('::err_NotPermit');
            $instance->setSocial('all');
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        }
        $instanceList->addItem($instance);

        $instanceList->setOnePerLine();
        $instanceList->display();

        /*if ( $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitWriteEntity', 'unlocked'))) {
            $instanceList = new DisplayList($this->_applicationInstance);
            $instanceList->setSize(DisplayItem::SIZE_MEDIUM);

            $instance = new DisplayQuery($this->_applicationInstance);
            $instance->setType(DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue($entity->getSuffixName());
            $instance->setInputName(ActionsEntities::CHANGE_PASSWORD1);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setIconText('::Password');
            $instanceList->addItem($instance);

            $instance = new DisplayQuery($this->_applicationInstance);
            $instance->setType(DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue($entity->getSuffixName());
            $instance->setInputName(ActionsEntities::CHANGE_PASSWORD2);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconText('::confirm');
            $instanceList->addItem($instance);

            $instanceList->setOnePerLine();
            echo '<form method="post" action="' . $commonLink . '&' . ActionsEntities::CHANGE_PASSWORD . '">' . "\n";
            $instanceList->display();
            echo '</form>' . "\n";
        }*/

        echo '</div>' . "\n";
        echo '</div>' . "\n";
    }



    /**
     * Affiche les localisations de l'entité en cours : la liste des
     * localisations avec leur suppression, et le formulaire d'ajout d'une
     * nouvelle localisation. Sur le modèle de la vue de modification.
     */
    private function _displayEntityLocations(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('Locations', $this::MODULE_REGISTERED_ICONS[2]);
        echo '<div class="layout-list">' . "\n";
        echo '<div class="textListObjects">' . "\n";

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);

        $entity = $this->_displayEntityInstance;
        $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
        $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instance->setSocial('all');
        $instance->setNID($entity);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableName(true);
        $instance->setEnableRefs(false);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagUnlocked(true);
        $instance->setEnableFlagProtection(false);
        $instance->setEnableFlagObfuscate(false);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
        $instance->setEnableStatus(false);
        $instance->setEnableContent(false);
        $instance->setEnableJS(false);
        $instance->setEnableLink(true);
        $instance->setFlagUnlocked($entity->getHavePrivateKeyPassword());
        $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instance->setIcon($instanceIcon);
        $instanceList->addItem($instance);

        if ($this->_actionInstance->getInstanceActionsEntities()->getAddLocationTry()
                || $this->_actionInstance->getInstanceActionsEntities()->getDeleteLocationTry()
        ) {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            if (($this->_actionInstance->getInstanceActionsEntities()->getAddLocationTry() && $this->_actionInstance->getInstanceActionsEntities()->getAddLocationOk())
                    || ($this->_actionInstance->getInstanceActionsEntities()->getDeleteLocationTry() && $this->_actionInstance->getInstanceActionsEntities()->getDeleteLocationOk())
            ) {
                $instance->setMessage('::EntityModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
            } else {
                $instance->setMessage('::EntityNotModified');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            }
            $instance->setSocial('all');
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceList->addItem($instance);
        }

        $instanceList->setPageColumns(2);
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);

        $commonLink = '?'
                . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[14]
                . '&' . References::COMMAND_SELECT_ENTITY . '=' . $this->_entitiesInstance->getGhostEntityEID()
                . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

        // Liste des localisations, avec un bouton de suppression par localisation.
        $locationsLinks = $entity->getPropertiesLinks(References::REFERENCE_NEBULE_OBJET_LOCALISATION, 'self');
        foreach ($locationsLinks as $locationLink) {
            $locationID = $locationLink->getParsed()['bl/rl/nid2'];
            $location = trim($this->_cacheInstance->newNode($locationID)->readOneLineAsText());

            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setSocial('all');
            $instance->setMessage($location);
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_MESSAGE);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_LOCALISATION);
            $instanceList->addItem($instance);

            if ( $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateObject') ) {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setSocial('all');
                $instance->setMessage('::DeleteLocation');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_BACK);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setLink($commonLink . '&' . \Nebule\Library\ActionsEntities::DELETE_LOCATION . '=' . $locationID);
                $instanceList->addItem($instance);
            }
        }
        unset($locationsLinks, $locationLink, $locationID, $location);

        $instanceList->setPageColumns(2);
        $instanceList->setListSize(16);
        $instanceList->display();

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);

        if ( $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateObject') ) {
            // Formulaire d'ajout d'une localisation.
            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::ADD_LOCATION);
            $instance->setLink($commonLink . '&' . \Nebule\Library\ActionsEntities::ADD_LOCATION . '=y');
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_LOCALISATION);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::AddLocation');
            $instance->setInputValue('');
            $instance->setInputName('Add the location');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            $instanceList->addItem($instance);
        } else {
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setMessage('::err_NotPermit');
            $instance->setSocial('all');
            $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceList->addItem($instance);
        }

        $instanceList->setPageColumns(2);
        $instanceList->display();

        echo '</div>' . "\n";
        echo '</div>' . "\n";
    }


    private function _displayEntityLogs(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::ObjectTitle1', $this::MODULE_REGISTERED_ICONS[7]);

        // Extrait des propriétés de l'objet.
        $entity = $this->_displayEntityEID;
        $instance = $this->_displayEntityInstance;
        ?>

        <div class="moduleEntitiesActionText">
            <p>
                <?php
                if ($entity == $this->_entitiesInstance->getGhostEntityEID() && $this->_unlocked) {
                    echo $this->_applicationInstance->getTranslateInstance()->getTranslate(
                        '::DisplayEntityMessages',
                        $this->_displayInstance->convertInlineObjectColorIconName($instance));
                    $dispWarn = false;
                } else {
                    echo $this->_applicationInstance->getTranslateInstance()->getTranslate(
                        '::DisplayEntityPublicMessages',
                        $this->_displayInstance->convertInlineObjectColorIconName($instance));
                    $dispWarn = true;
                }
                ?>

            </p>
        </div>
        <?php
        // Si besoin, affiche le message d'information.
        if ($dispWarn) {
            $this->_displayInstance->displayMessageInformation(
                $this->_translateInstance->getTranslate('::DisplayEntityPublicMessagesWarning'));
        }
        unset($dispWarn);

        // liste les liens pour l'entité.
        $linksUnprotected = $instance->getLinksOnFields(
            '',
            '',
            'f',
            $entity,
            '',
            $entity);
        $linksProtected = $instance->getLinksOnFields(
            '',
            '',
            'k',
            '',
            '',
            $entity);
        $linksObfuscated = $instance->getLinksOnFields(
            '',
            '',
            'c',
            $entity,
            '',
            '');

        // Reconstitue une seule liste.
        $links = array();
        $i = 0;
        foreach ($linksUnprotected as $link) {
            $links[$i] = $link;
            $i++;
        }
        unset($linksUnprotected);
        foreach ($linksProtected as $link) {
            $links[$i] = $link;
            $i++;
        }
        unset($linksProtected);
        foreach ($linksObfuscated as $link) {
            $links[$i] = $link;
            $i++;
        }
        unset($linksObfuscated);

        // Tri les liens par date.
        if (count($links) !== 0) {
            foreach ($links as $n => $t) {
                $linkdate[$n] = $t->getDate();
            }
            array_multisort($linkdate, SORT_STRING, SORT_ASC, $links);
            unset($linkdate, $n, $t);
        }

        if (count($links) !== 0) {
            // Indice de fond paire ou impaire.
            $bg = 1;
            // Pour chaque lien.
            foreach ($links as $link) {
                ?>

                <div class="moduleEntitiesActionTextList<?php echo $bg; ?>">
                    <?php
                    // Extrait l'action.
                    $req = $link->getParsed()['bl/rl/req'];

                    if ($req === 'c') {
                        // Extrait nom et ID pour affichage.
                        $signer = $link->getParsed()['bs/rs1/eid'];
                        $date = $link->getDate();
                        $object = $link->getParsed()['bl/rl/nid2'];
                        $objectInstance = new \Nebule\Library\Node($this->_nebuleInstance, $object);
                        ?>

                        <div class="moduleEntitiesActionDivIcon">
                            <?php $instance = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_LC); $this->_displayInstance->displayUpdateImage($instance); ?>
                        </div>
                        <div>
                            <p class="moduleEntitiesActionDate">
                                <?php $this->_displayInstance->displayDate($date);
                                echo "\n"; ?>
                            </p>
                            <p class="moduleEntitiesActionTitle">
                                <?php echo $this->_translateInstance->getTranslate('::Obfuscated'); ?>
                            </p>
                            <p class="moduleEntitiesActionFromTo">
                                <?php echo $this->_translateInstance->getTranslate('::From'); ?>
                                &nbsp;<?php $this->_displayInstance->displayInlineObjectColorIconName($signer); ?><br/>
                            </p>
                        </div>
                        <?php
                        unset($signer, $date, $object, $objectInstance);
                    } elseif ($req === 'k') {
                        // Extrait nom et ID pour affichage.
                        $signer = $link->getParsed()['bs/rs1/eid'];
                        $date = $link->getDate();
                        $object = $link->getParsed()['bl/rl/nid2'];
                        $objectInstance = new \Nebule\Library\Node($this->_nebuleInstance, $object);
                        ?>

                        <div class="moduleEntitiesActionDivIcon">
                            <?php $instance = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_LK); $this->_displayInstance->displayUpdateImage($instance); ?>
                        </div>
                        <div>
                            <p class="moduleEntitiesActionDate">
                                <?php $this->_displayInstance->displayDate($date);
                                echo "\n"; ?>
                            </p>
                            <p class="moduleEntitiesActionTitle">
                                <?php echo $this->_translateInstance->getTranslate('::Protected'); ?>
                            </p>
                            <p class="moduleEntitiesActionFromTo">
                                <?php echo $this->_translateInstance->getTranslate('::From'); ?>
                                &nbsp;<?php $this->_displayInstance->displayInlineObjectColorIconName($signer); ?><br/>
                            </p>
                        </div>
                        <?php
                        unset($signer, $date, $object, $objectInstance);
                    } elseif ($req === 'f') {
                        // Extrait nom et ID pour affichage.
                        $signer = $link->getParsed()['bs/rs1/eid'];
                        $date = $link->getDate();
                        $object = $link->getParsed()['bl/rl/nid2'];
                        $objectInstance = new \Nebule\Library\Node($this->_nebuleInstance, $object);
                        ?>

                        <div class="moduleEntitiesActionDivIcon">
                            <?php $this->_displayInstance->displayObjectColorIcon(
                                $objectInstance, References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                                . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                                . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[3]
                                . '&' . References::COMMAND_SELECT_OBJECT . '=' . $link->getParsed()['bl/rl/nid2']); ?>
                        </div>
                        <div>
                            <p class="moduleEntitiesActionDate">
                                <?php $this->_displayInstance->displayDate($date);
                                echo "\n"; ?>
                            </p>
                            <p class="moduleEntitiesActionTitle">
                                <?php echo $objectInstance->getFullName('all'); ?>
                            </p>
                            <p class="moduleEntitiesActionType">
                                <?php echo $this->_applicationInstance->getTranslateInstance()->getTranslate($objectInstance->getType('all')); ?>
                            </p>
                            <p class="moduleEntitiesActionFromTo">
                                <?php echo $this->_translateInstance->getTranslate('::From'); ?>
                                &nbsp;<?php $this->_displayInstance->displayInlineObjectColorIconName($signer); ?><br/>
                            </p>
                        </div>
                        <?php
                        unset($signer, $date, $object, $objectInstance);
                    }
                    unset($req);

                    // Permutation de l'indice de fond.
                    $bg = 3 - $bg;
                    ?>

                </div>
                <?php
            }
            unset($link, $bg);
        }
    }



    private function _displayEntityActs(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::ObjectTitle2', $this::MODULE_REGISTERED_ICONS[8]);

        // Extrait des propriétés de l'objet.
        $id = $this->_applicationInstance->getCurrentObjectInstance()->getID();
        $typemime = $this->_applicationInstance->getCurrentObjectInstance()->getType('all');
        $ispresent = $this->_nebuleInstance->getIoInstance()->checkObjectPresent($id);
        $owned = false;
        ?>

        <div class="moduleEntitiesActionText">
            <p>
                <?php
                $dispWarn = false;
                // Vérifie si l'objet courant est une entité, affiche les messages de cette entité.
                if ($typemime === 'application/x-pem-file' && $ispresent) {
                    $entity = $this->_cacheInstance->newNodeByType($id, \Nebule\Library\Cache::TYPE_ENTITY);
                    echo $this->_applicationInstance->getTranslateInstance()->getTranslate(
                        '::DisplayEntityPublicMessages',
                        $this->_displayInstance->convertInlineObjectColorIconName($entity));
                    $dispWarn = true;
                } // Sinon, affiche les messages de l'entité courante.
                else {
                    $entity = $this->_entitiesInstance->getGhostEntityInstance();
                    $id = $this->_entitiesInstance->getGhostEntityEID();
                    $owned = true;
                    if ($this->_unlocked) {
                        echo $this->_applicationInstance->getTranslateInstance()->getTranslate(
                            '::DisplayEntityMessages',
                            $this->_displayInstance->convertInlineObjectColorIconName($entity));
                    } else {
                        echo $this->_applicationInstance->getTranslateInstance()->getTranslate(
                            '::DisplayEntityPublicMessages',
                            $this->_displayInstance->convertInlineObjectColorIconName($entity));
                        $dispWarn = true;
                    }
                }
                ?>

            </p>
        </div>
        <?php
        // Si besoin, affiche le message d'information.
        if ($dispWarn) {
            $this->_displayInstance->displayMessageInformation(
                $this->_translateInstance->getTranslate('::DisplayEntityPublicMessagesWarning'));
        }
        unset($dispWarn);

        // liste les liens pour l'entité.
        $links = $entity->getLinksOnFields($entity->getID(), '', 'f', '', '', '');

        if (count($links) !== 0) {
            // Indice de fond paire ou impaire.
            $bg = 1;
            // Pour chaque lien.
            foreach ($links as $link) {
                // Extrait nom et ID pour affichage.
                $nid1 = $link->getParsed()['bl/rl/nid1'];
                $date = $link->getDate();
                $object = $link->getParsed()['bl/rl/nid2'];
                $objectInstance = $this->_cacheInstance->newNodeByType($object);

                ?>

                <div class="moduleEntitiesActionTextList<?php echo $bg; ?>">
                    <div class="moduleEntitiesActionDivIcon">
                        <?php $this->_displayInstance->displayObjectColorIcon($objectInstance); ?>
                    </div>
                    <div>
                        <p class="moduleEntitiesActionDate">
                            <?php $this->_displayInstance->displayDate($date);
                            echo "\n"; ?>
                        </p>
                        <p class="moduleEntitiesActionTitle">
                            <?php echo $objectInstance->getFullName('all'); ?>
                        </p>
                        <p class="moduleEntitiesActionType">
                            <?php echo $objectInstance->getType('all'); ?>
                        </p>
                        <p class="moduleEntitiesActionFromTo">
                            <?php echo $this->_translateInstance->getTranslate('::To'); ?>
                            &nbsp;<?php $this->_displayInstance->displayInlineObjectColorIconName($nid1); ?><br/>
                        </p>
                    </div>
                </div>
                <?php

                unset($nid1, $date, $object, $objectInstance);

                // Permutation de l'indice de fond.
                $bg = 3 - $bg;
            }
            unset($link, $bg);
        }
    }



    private function _displayMyEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::MyEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('my_entities');
    }

    private function _display_InlineMyEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $entities = array($this->_entitiesInstance->getGhostEntityEID() => $this->_entitiesInstance->getGhostEntityInstance()); // FIXME
        $this->_displayEntitiesList($entities);
    }



    private function _displayKnownEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::KnownEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('known_entities');
    }

    private function _display_InlineKnownEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $listOkEntities = $this->_authoritiesInstance->getSpecialEntitiesID();
        $links = $this->_entitiesInstance->getKnownEntitiesLinks();
        $entities = array();
        foreach ($links as $link) {
            $instance = $this->_cacheInstance->newEntity($link->getParsed()['bl/rl/nid2']);
            $entities[$link->getParsed()['bl/rl/nid2']] = $instance;
        }
        $this->_displayEntitiesList($entities, \Nebule\Library\DisplayItem::RATIO_LONG, $listOkEntities);
    }



    private function _displayKnownByEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::KnownByEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('known_entities');
    }

    private function _display_InlineKnownByEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $listOkEntities = $this->_authoritiesInstance->getSpecialEntitiesID();
        $links = $this->_entitiesInstance->getKnownByEntitiesLinks();
        $entities = array();
        foreach ($links as $link) {
            $instance = $this->_cacheInstance->newEntity($link->getParsed()['bl/rl/nid2']);
            $entities[$link->getParsed()['bl/rl/nid1']] = $instance;
        }
        $this->_displayEntitiesList($entities, \Nebule\Library\DisplayItem::RATIO_LONG, $listOkEntities);
    }



    private function _displayUnknownEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::UnknownEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('unknown_entities');
    }

    private function _display_InlineUnknownEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $listOkEntities = $this->_authoritiesInstance->getSpecialEntitiesID();
        $links = $this->_entitiesInstance->getKnownEntitiesLinks();
        foreach ($links as $link) {
            $listOkEntities[$link->getParsed()['bl/rl/nid2']] = $link->getParsed()['bl/rl/nid2'];
        }
        $listOkEntities[$this->_entitiesInstance->getGhostEntityEID()] = $this->_entitiesInstance->getGhostEntityEID();
        $this->_displayEntitiesList($this->_entitiesInstance->getListEntitiesInstances(), \Nebule\Library\DisplayItem::SIZE_LARGE, $listOkEntities, array(), array(), false, true, true);
    }



    private function _displayAllEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::allEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('all_entities');
    }

    private function _display_InlineAllEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displayEntitiesList($this->_entitiesInstance->getListEntitiesInstances());
    }



    /**
     * Affiche la liste des entités spéciales.
     *
     * @return void
     */
    private function _displaySpecialEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::SpecialEntities', $this::MODULE_REGISTERED_ICONS[4]);
        $this->_displayInstance->registerInlineContentID('special_entities');
    }

    private function _getDisplaySpecialEntities(\Nebule\Library\Entity $entity, \Nebule\Library\Node $instanceIcon, array $refs, array $extraMessages = array()): \Nebule\Library\DisplayObject {
        $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instance->setSocial('self');
        $instance->setNID($entity);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setIcon($instanceIcon);
        $instance->setEnableName(true);
        $instance->setEnableFlags(true);
        $instance->setEnableFlagState(true);
        $instance->setEnableFlagEmotions(false);
        $instance->setEnableFlagUnlocked(true);
        $instance->setFlagUnlocked($entity->getHavePrivateKeyPassword());
        $instance->setEnableContent(false);
        $instance->setEnableJS(false);
        if (count($refs) !== 0) {
            $instance->setEnableRefs(true);
            $instance->setRefs($refs[$entity->getID()]);
        } else {
            $instance->setEnableRefs(false);
        }
        $instance->setSelfHookName('::DisplayAuthorityEntities');
        $messages = array();
        $entityType = $entity->getKeyType();
        if ($entityType !== '') {
            $messages[] = 'Type: ' . $entityType;
        }
        if ($this->_authoritiesInstance->getIsGlobalAuthority($entity)) {
            $messages[] = 'Global authority';
        }
        if ($this->_authoritiesInstance->getIsLocalAuthority($entity)) {
            $messages[] = 'Local authority';
        }
        if ($this->_authoritiesInstance->getIsPuppetMaster($entity)) {
            $messages[] = 'Master of all';
        }
        if ($this->_authoritiesInstance->getIsSecurityMaster($entity)) {
            $messages[] = 'Master of security';
        }
        if ($this->_authoritiesInstance->getIsCodeMaster($entity)) {
            $messages[] = 'Master of code';
        }
        if ($this->_authoritiesInstance->getIsDirectoryMaster($entity)) {
            $messages[] = 'Master of directory';
        }
        if ($this->_authoritiesInstance->getIsTimeMaster($entity)) {
            $messages[] = 'Master of time';
        }
        if ($this->_entitiesInstance->getServerEntityEID() === $entity->getID()) {
            $messages[] = 'Server entity';
        }
        if ($this->_entitiesInstance->getDefaultEntityEID() === $entity->getID()) {
            $messages[] = 'Default entity';
        }
        //if ($this->_entitiesInstance->getGhostEntityEID() == $entity->getID())
        //    $messages[] = 'Ghost entity';
        //if ($this->_entitiesInstance->getConnectedEntityEID() == $entity->getID())
        //    $messages[] = 'Connected entity';
        if (count($messages) > 0 || count($extraMessages) > 0) {
            $instance->setFlagMessageList(array_merge($messages, $extraMessages));
        }
        return $instance;
    }

    /**
     * Mode permitDefaultEntityAsMaster : l'entité par défaut de la configuration,
     * quand elle n'est pas le puppetmaster de la configuration, agit comme un
     * puppetmaster pour l'interface. Les désignations qu'elle écrit sont signées
     * d'elle et restent en attente tant qu'elle n'est pas le puppetmaster de la
     * configuration. Une entité seulement désignée security/code/directory/time
     * master par le puppetmaster n'a pas ce mode.
     *
     * @return boolean
     */
    private function _getActAsMasterMode(): bool {
        return $this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsMaster')
                && $this->_entitiesInstance->getGhostEntityEID() == $this->_entitiesInstance->getDefaultEntityEID()
                && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
                && !$this->_authoritiesInstance->getIsPuppetMasterEID($this->_entitiesInstance->getGhostEntityEID());
    }

    /**
     * Liste, par rôle, des entités désignées masters par des liens signés de
     * l'entité de session (ghost). Sert au mode permitDefaultEntityAsMaster : ces
     * désignations sont en attente tant que le ghost n'est pas le puppetmaster
     * de la configuration. Calcul délégué à Authorities::findEntityByType(),
     * sans le repli sur le signataire. Mémorisé pour la durée de la requête.
     *
     * @return array
     */
    private function _getGhostDesignatedMasters(): array {
        if ($this->_ghostDesignatedMasters !== null) {
            return $this->_ghostDesignatedMasters;
        }
        $ghostEID = $this->_entitiesInstance->getGhostEntityEID();
        $result = array(
            References::RID_SECURITY_AUTHORITY => array(),
            References::RID_CODE_AUTHORITY => array(),
            References::RID_DIRECTORY_AUTHORITY => array(),
            References::RID_TIME_AUTHORITY => array(),
        );
        if ($ghostEID != '') {
            // $result[$rid] est passé par référence à findEntityByType() :
            // itérer sur les clés, pas sur les valeurs, sinon le remplissage
            // par référence se perd dans la copie de l'itération.
            foreach (array_keys($result) as $rid) {
                $listInstances = array();
                $listSigners = array();
                $this->_authoritiesInstance->findEntityByType($rid, $result[$rid], $listInstances, $listSigners,
                        'ghost', $ghostEID, false);
            }
        }
        $this->_ghostDesignatedMasters = $result;
        return $result;
    }

    /**
     * Message de rôle pour une désignation en attente du ghost.
     *
     * @param string $rid
     * @return string
     */
    private function _getPendingRoleMessage(string $rid): string {
        switch ($rid) {
            case References::RID_SECURITY_AUTHORITY:
                return 'Pending master of security';
            case References::RID_CODE_AUTHORITY:
                return 'Pending master of code';
            case References::RID_DIRECTORY_AUTHORITY:
                return 'Pending master of directory';
            case References::RID_TIME_AUTHORITY:
                return 'Pending master of time';
        }
        return 'Pending master';
    }

    private function _display_InlineSpecialEntitiesList(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
        $listOkEntities = array();
        $actAsMaster = $this->_getActAsMasterMode();

        // Mode permitDefaultEntityAsMaster : l'entité par défaut, non puppetmaster
        // de la configuration, agit comme maître. Les masters du puppetmaster de la
        // configuration ne sont pas affichés — on n'agit pas sur les masters d'un
        // autre puppetmaster. Le message reste en tête, suivi des désignations en
        // attente du ghost, puis du picker de toutes les entités connues.
        if ($actAsMaster) {
            $instanceInformation = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instanceInformation->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceInformation->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_WARN);
            $instanceInformation->setMessage('::DefaultEntityAsMasterMessage',
                    $this->_entitiesInstance->getGhostEntityInstance()->getName('self'),
                    $this->_authoritiesInstance->getPuppetmasterInstance()->getName('self'),
                    $this->_entitiesInstance->getGhostEntityInstance()->getName('self'),
                    $this->_entitiesInstance->getGhostEntityInstance()->getName('self'));
            $instanceInformation->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceInformation->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceInformation->display();

            $ghostDesignated = $this->_getGhostDesignatedMasters();
            if (count($ghostDesignated[References::RID_SECURITY_AUTHORITY]) !== 0
                    || count($ghostDesignated[References::RID_CODE_AUTHORITY]) !== 0
                    || count($ghostDesignated[References::RID_DIRECTORY_AUTHORITY]) !== 0
                    || count($ghostDesignated[References::RID_TIME_AUTHORITY]) !== 0
            ) {
                $this->_displaySimpleTitle('::PendingDesignations', $this::MODULE_REGISTERED_ICONS[4]);
                $instancePendingList = new \Nebule\Library\DisplayList($this->_applicationInstance);
                foreach ($ghostDesignated as $rid => $listEID) {
                    foreach ($listEID as $eid) {
                        $entity = $this->_cacheInstance->newNodeByType($eid, \Nebule\Library\cache::TYPE_ENTITY);
                        if ($entity instanceof \Nebule\Library\Entity) {
                            $instancePendingList->addItem($this->_getDisplaySpecialEntities($entity,
                                    $instanceIcon,
                                    array(),
                                    array($this->_getPendingRoleMessage($rid))));
                        }
                    }
                }
                $instancePendingList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
                $instancePendingList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instancePendingList->setEnableWarnIfEmpty(false);
                $instancePendingList->display();
            }

            // Le picker exclut les entités désignées par le ghost — elles sont
            // dans le bloc des désignations en attente — et l'entité en cours.
            foreach ($ghostDesignated as $rid => $listEID) {
                foreach ($listEID as $eid) {
                    $listOkEntities[$eid] = $eid;
                }
            }
            $listOkEntities[$this->_entitiesInstance->getConnectedEntityEID()] = $this->_entitiesInstance->getConnectedEntityEID();
        } else {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instanceList->addItem($this->_getDisplaySpecialEntities($this->_authoritiesInstance->getPuppetmasterInstance(), $instanceIcon, array()));
            $listOkEntities[$this->_authoritiesInstance->getPuppetmasterEID()] = $this->_authoritiesInstance->getPuppetmasterEID();

            foreach ($this->_authoritiesInstance->getSecurityAuthoritiesInstance() as $entity) {
                $instanceList->addItem($this->_getDisplaySpecialEntities($entity, $instanceIcon, $this->_authoritiesInstance->getSecuritySignersInstance()));
                $listOkEntities[$entity->getID()] = $entity->getID();
            }

            foreach ($this->_authoritiesInstance->getCodeAuthoritiesInstance() as $entity) {
                $instanceList->addItem($this->_getDisplaySpecialEntities($entity, $instanceIcon, $this->_authoritiesInstance->getCodeSignersInstance()));
                $listOkEntities[$entity->getID()] = $entity->getID();
            }

            foreach ($this->_authoritiesInstance->getDirectoryAuthoritiesInstance() as $entity) {
                $instanceList->addItem($this->_getDisplaySpecialEntities($entity, $instanceIcon, $this->_authoritiesInstance->getDirectorySignersInstance()));
                $listOkEntities[$entity->getID()] = $entity->getID();
            }

            foreach ($this->_authoritiesInstance->getTimeAuthoritiesInstance() as $entity) {
                $instanceList->addItem($this->_getDisplaySpecialEntities($entity, $instanceIcon, $this->_authoritiesInstance->getTimeSignersInstance()));
                $listOkEntities[$entity->getID()] = $entity->getID();
            }

            $instanceList->addItem($this->_getDisplaySpecialEntities($this->_entitiesInstance->getServerEntityInstance(), $instanceIcon, array()));
            $listOkEntities[$this->_entitiesInstance->getServerEntityEID()] = $this->_entitiesInstance->getServerEntityEID();

            $listOkEntities[$this->_entitiesInstance->getConnectedEntityEID()] = $this->_entitiesInstance->getConnectedEntityEID();

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            $instanceList->setEnableWarnIfEmpty(false);
            $instanceList->setListSize(12);
            $instanceList->display();
        }

        if (($this->_authoritiesInstance->getIsPuppetMaster($this->_entitiesInstance->getConnectedEntityInstance())
                        || $actAsMaster)
                && $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            $this->_displaySimpleTitle('::KnownEntitiesDesc', $this::MODULE_REGISTERED_ICONS[4]);
            // En mode permitDefaultEntityAsMaster, le picker est rempli avec
            // toutes les entités connues (hors désignations du ghost et entité
            // en cours), avec les boutons d'assignation/révocation mais sans
            // les états.
            $this->_displayEntitiesList($this->_entitiesInstance->getListEntitiesInstances(),
                    \Nebule\Library\DisplayItem::RATIO_SHORT,
                    $listOkEntities,
                    array(),
                    array(),
                    false,
                    !$actAsMaster,
                    false,
                    '::DisplayAuthorityEntities');
        }
    }



    /**
     * Affiche la création d'une entité.
     */
    private function _displayEntityCreate(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::CreateEntity', $this::MODULE_REGISTERED_ICONS[5]);
        $this->_displayEntityCreateForm();
        // MyEntities() view displays the result of the creation
    }

    private function _displayEntityCreateNew(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreate()) {
            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
            $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
            $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
            if (!$this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreateError()) {
                $this->_displayEntityInstance = $this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreateInstance();
                $this->_displayEntityEID = $this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreateEID();

                $instance->setMessage('::EntityCreated');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_OK);
                $instance->setIconText('::OK');
                $instanceList->addItem($instance);

                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $instance->setSocial('self');
                $instance->setNID($this->_displayEntityInstance);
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
                $instance->setEnableFlagUnlocked(true);
                $instance->setSelfHookName('typeMenuEntity');
                $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['oent']); // FIXME
                $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
                $instance->setIcon($instanceIcon2);
                $instanceList->addItem($instance);

                $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
                $instance->setSocial('all');
                $instance->setNID($this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreateKeyInstance());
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
                $instance->setEnableFlagUnlocked(false);
                $instance->setName($this->_translateInstance->getTranslate('::privateKey'));
                $instance->setType(References::REFERENCE_OBJECT_TEXT);
                $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['key']); // FIXME
                $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
                $instance->setIcon($instanceIcon2);
            } else {
                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::EntityNotCreated');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setIconText('::ERROR');
                $instanceList->addItem($instance);

                $instance = new \Nebule\Library\DisplayInformation($this->_applicationInstance);
                $instance->setMessage('::EntityNotCreated');
                $instance->setType(\Nebule\Library\DisplayItemIconMessage::TYPE_ERROR);
                $instance->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
                $instance->setIconText($this->_applicationInstance->getActionInstance()->getInstanceActionsEntities()->getCreateErrorMessage());
            }
            $instanceList->addItem($instance);
            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        }
        echo '<br />' . "\n";
    }

    private function _displayEntityCreateForm(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ( $this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateEntity')
            && ($this->_unlocked
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicCreateEntity')
            )
        ) {
            $commonLink = '?' . References::COMMAND_SWITCH_APPLICATION . '=' . $this->_routerInstance->getApplicationIID()
                    . '&' . Displays::COMMAND_DISPLAY_MODE . '=' . $this::MODULE_COMMAND_NAME
                    . '&' . Displays::COMMAND_DISPLAY_VIEW . '=' . $this::MODULE_REGISTERED_VIEWS[1]
                    . '&' . \Nebule\Library\ActionsEntities::CREATE
                    . $this->_nebuleInstance->getTokenizeInstance()->getActionTokenCommand();

            $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_PREFIX);
            $instance->setLink($commonLink);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_PREFIX);
            $instance->setWithFormOpen(true);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_FIRSTNAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_PRENOM);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_NICKNAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_SURNOM);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_NAME);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_WARN_RID);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_SUFFIX);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_SUFFIX);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_STRING);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_LOCATION);
            $instance->setIconText(References::REFERENCE_NEBULE_OBJET_LOCALISATION);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_ALGORITHM);
            $instance->setIconText('::CreateEntityAlgorithm');
            $list = array();
            // Seuls les algos qui savent signer peuvent être des entités :
            // une entité signe les liens de sa création. Les algos de
            // chiffrement seul (x25519.256) sont exclus de la liste.
            foreach ($this->_cryptoInstance->getAlgorithmList(\Nebule\Library\Crypto::TYPE_ASYMMETRIC) as $algo) {
                if ($this->_cryptoInstance->checkAlgorithmCanSign($algo)) {
                    $list[$algo] = $algo;
                }
            }
            $instance->setSelectList($list);
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_TYPE);
            $instance->setIconText('nebule/objet/entite/type');
            $instance->setSelectList(array(
                    'undef' => $this->_translateInstance->getTranslate('::CreateEntityTypeUndefined'),
                    'human' => $this->_translateInstance->getTranslate('::CreateEntityTypeHuman'),
                    'robot' => $this->_translateInstance->getTranslate('::CreateEntityTypeRobot'),
            ));
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
                $instance->setType(\Nebule\Library\DisplayQuery::QUERY_SELECT);
                $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_AUTONOMY);
                $instance->setIconText('::CreateEntityAutonomy');
                $instance->setSelectList(array(
                        'y' => $this->_translateInstance->getTranslate('::yes'),
                        'n' => $this->_translateInstance->getTranslate('::no'),
                ));
                $instance->setWithFormOpen(false);
                $instance->setWithFormClose(false);
                $instance->setWithSubmit(false);
                $instanceList->addItem($instance);
            }

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_PASSWORD1);
            $instance->setIconText('::Password');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_PASSWORD);
            $instance->setInputValue('');
            $instance->setInputName(\Nebule\Library\ActionsEntities::CREATE_PASSWORD2);
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(false);
            $instance->setWithSubmit(false);
            //$instance->setLink($commonLink);
            $instanceList->addItem($instance);

            $instance = new \Nebule\Library\DisplayQuery($this->_applicationInstance);
            $instance->setType(\Nebule\Library\DisplayQuery::QUERY_TEXT);
            $instance->setMessage('::CreateTheEntity');
            $instance->setInputValue('');
            $instance->setInputName($this->_translateInstance->getTranslate('::CreateTheEntity'));
            $instance->setIconText('::confirm');
            $instance->setWithFormOpen(false);
            $instance->setWithFormClose(true);
            $instance->setWithSubmit(true);
            $instance->setIconRID(\Nebule\Library\DisplayItemIconMessage::ICON_PLAY_RID);
            //$instance->setLink($commonLink);
            $instanceList->addItem($instance);

            $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
            $instanceList->setOnePerLine();
            $instanceList->display();
        } else
            $this->_displayInstance->displayMessageError('::err_NotPermit');
    }



    private function _displayEntitySearch(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::SearchEntity', Displays::DEFAULT_ICON_LF);

        // Vérifie que la création soit autorisée.
        if ( $this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitWriteObject', 'permitSynchronizeLink', 'permitSynchronizeObject', 'unlocked')) ) {
            ?>
            <div class="text">
                <p>


                <form method="get" action="">
                    <input type="hidden" name="mod" value="ent">
                    <input type="hidden" name="view" value="srch">
                    <input type="hidden" name="obj"
                           value="<?php echo $this->_applicationInstance->getCurrentObjectID(); ?>">
                    <input type="hidden" name="ent"
                           value="<?php echo $this->_entitiesInstance->getGhostEntityEID(); ?>">
                    <table border="0" padding="2px">
                        <tr>
                            <td align="right"><?php echo $this->_translateInstance->getTranslate('::Search:URL') ?>
                            </td>
                            <td>:</td>
                            <td><input type="text" name="srchurl" size="80"
                                       value="<?php echo $this->_searchEntityURL; ?>"></td>
                        </tr>
                        <tr>
                            <td align="right"><?php echo $this->_translateInstance->getTranslate('::Search:AndOr') ?>
                            </td>
                            <td></td>
                            <td></td>
                        </tr>
                        <tr>
                            <td align="right"><?php echo $this->_translateInstance->getTranslate('::Search:ID') ?>
                            </td>
                            <td>:</td>
                            <td><input type="text" name="srchid" size="80"
                                       value="<?php echo $this->_searchEntityID; ?>"></td>
                        </tr>
                        <tr>
                            <td></td>
                            <td></td>
                            <td><input type="submit"
                                       value="<?php echo $this->_translateInstance->getTranslate('::Search:Submit'); ?>">
                            </td>
                        </tr>
                    </table>
                </form>
                <?php

                ?>

                </p>
            </div>
            <?php
            $this->_displayInstance->displayMessageInformation('::SearchEntityLongTime');
        } else {
            $this->_displayInstance->displayMessageWarning('::SearchEntityNotAllowed');
        }
    }


    private function _display_InlineEntitySearch(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // TODO
    }



    private function _displayEntityProp(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::Desc:AttribsTitle', $this::MODULE_REGISTERED_ICONS[3]);
        $this->_displayInstance->registerInlineContentID('properties');
    }

    private function _display_InlineEntityProp(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $entity = $this->_displayEntityInstance;
        $this->_metrologyInstance->addLog('DEBUGGING entity EID=' . $entity->getID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $entity->getID(),
                'bl/rl/nid4' => '',
        );
        $entity->getLinks($links, $filter, 'myself');
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
        $instance->setNID($entity);
        $instance->setEnableColor(true);
        $instance->setEnableIcon(true);
        $instance->setEnableName(true);
        $instance->setEnableFlags(false);
        $instance->setEnableContent(false);
        $instance->setEnableJS(false);
        $instanceList->addItem($instance);
        foreach ($links as $link) {
            $ok = true;
            $contentOID = $link->getParsed()['bl/rl/nid2'];
            $content = $this->_ioInstance->getObject($contentOID);
            if ($content === false) {
                $ok = false;
                $content = $contentOID;
            }
            $propertyOID = $link->getParsed()['bl/rl/nid3'];
            $property = $this->_ioInstance->getObject($propertyOID);
            if ($property === false) {
                $ok = false;
                $property = $propertyOID;
            }

            /*$instance = new DisplayInformation($this->_applicationInstance);
            if ($ok)
                $instance->setType(DisplayItemIconMessage::TYPE_INFORMATION);
            else
                $instance->setType(DisplayItemIconMessage::TYPE_WARN);
            $instance->setMessage($property . " :<br />\n" . $content);
            $instance->setIconText($property);
            $instanceList->addItem($instance);*/

            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instanceNode = $this->_cacheInstance->newNodeByType($contentOID);
            $instance->setNID($instanceNode);
            $instance->setEnableColor(false);
            $instance->setEnableIcon(false);
            $instance->setEnableName(true);
            $instance->setEnableFlags(false);
            $instance->setEnableContent(true);
            $instance->setEnableJS(false);
            $instance->setEnableLink(false);
            $instance->setEnableRefs(true);
            $instance->setName($property);
            $instance->setRefs($link->getSignersEID());
            $instanceList->addItem($instance);
        }

        $links = array();
        $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entity->getID(),
                'bl/rl/nid3' => $this->_nebuleInstance->getFromDataNID(References::REFERENCE_PRIVATE_KEY),
                'bl/rl/nid4' => '',
        );
        $entity->getLinks($links, $filter, 'myself');
        foreach ($links as $link) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instanceNode = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2']);
            $instance->setNID($instanceNode);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableFlags(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableLink(true);
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['lo']);
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
            $instanceList->addItem($instance);
        }

        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->display();
    }

    private function _displayEntityKeys(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_displaySimpleTitle('::EntityKeys', $this::MODULE_REGISTERED_ICONS[3]);
        $this->_displayInstance->registerInlineContentID('keys');
    }

    private function _display_InlineEntityKeys(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $entity = $this->_displayEntityInstance;
        $links = array();
        $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entity->getID(),
                'bl/rl/nid3' => $this->_nebuleInstance->getFromDataNID(References::REFERENCE_PRIVATE_KEY),
        );
        $entity->getLinks($links, $filter, 'self', false);

        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($links as $link) {
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instanceNode = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2']);
            $instance->setNID($instanceNode);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setEnableName(true);
            $instance->setEnableFlags(false);
            $instance->setEnableContent(false);
            $instance->setEnableJS(false);
            $instance->setEnableLink(true);
            $instance->setEnableRefs(true);
            $instance->setRefs($link->getSignersEID());
            $instanceIcon = $this->_cacheInstance->newNodeByType(References::REF_IMG['key']);
            $instanceIcon2 = $this->_displayInstance->getImageByReference($instanceIcon);
            $instance->setIcon($instanceIcon2);
            $instanceList->addItem($instance);
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio(\Nebule\Library\DisplayItem::RATIO_SHORT);
        $instanceList->display();
    }



    private function _displayEntitiesList(
            array  $listEntities,
            string $ratio = \Nebule\Library\DisplayItem::RATIO_SHORT,
            array  $listOkEntities = array(),
            array  $listDesc = array(),
            array  $listSigners = array(),
            bool   $allowDouble = false,
            bool   $showState = true,
            bool   $showEmotions = false,
            string $hookName = 'typeMenuEntity'): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instanceIcon = $this->_cacheInstance->newNodeByType(Displays::DEFAULT_ICON_USER);
        $instanceList = new \Nebule\Library\DisplayList($this->_applicationInstance);
        foreach ($listEntities as $i => $entity) {
            if (is_string($entity)) {
                $eid = $entity;
                $entity = $this->_cacheInstance->newEntity($eid);
            } else
                $eid = $entity->getID();
            if ((isset($listOkEntities[$eid]) && !$allowDouble)
                || !$entity->getTypeVerify()
                || !$entity->getIsPublicKey()
            ) {
                continue;
            }
            $instance = new \Nebule\Library\DisplayObject($this->_applicationInstance);
            $instance->setSocial('self');
            $instance->setNID($entity);
            $instance->setEnableColor(true);
            $instance->setEnableIcon(true);
            $instance->setIcon($instanceIcon);
            $instance->setEnableName(true);
            $instance->setEnableFlags($showState || $showEmotions);
            $instance->setEnableFlagState($showState);
            $instance->setEnableFlagEmotions($showEmotions);
            $instance->setEnableFlagUnlocked($showState);
            $instance->setFlagUnlocked($entity->getHavePrivateKeyPassword());
            $instance->setEnableContent(false);
            $instance->setEnableJS(true);
            $instance->setEnableRefs(true);
            if (isset($listSigners[$i])) {
                $instance->setRefs($listSigners[$i]);
            }
            $instance->setSelfHookName($hookName);
            if (isset($listDesc[$i])) {
                $instance->setEnableStatus(true);
                $instance->setStatus($listDesc[$i]);
            } else
                $instance->setEnableStatus(false);
            $instanceList->addItem($instance);
            $listOkEntities[$entity->getID()] = true;
        }
        $instanceList->setSize(\Nebule\Library\DisplayItem::SIZE_MEDIUM);
        $instanceList->setRatio($ratio);
        $instanceList->setEnableWarnIfEmpty(true);
        $instanceList->setListSize(12);
        $instanceList->display();
    }



    public CONST array TRANSLATE_TABLE = [
        'fr-fr' => [
            '::ModuleName' => 'Module des entités',
            '::MenuName' => 'Entités',
            '::ModuleDescription' => 'Module de gestion des entités',
            '::ModuleHelp' => "Ce module permet de voir les entités, d'en créer et de changer l'entité en cours d'utilisation.",
            '::AppTitle1' => 'Entités',
            '::AppDesc1' => 'Gestion des entités',
            '::display:ListEntities' => 'Lister les entités',
            '::EntityCreated' => 'Nouvelle entité créée',
            '::EntityNotCreated' => "La nouvelle entité n'a pas pu être créée",
            '::ShowEntity' => "Voir l'entité",
            '::DescriptionEntity' => "L'entité",
            '::DescriptionEntityDesc' => "Description de l'entité",
            '::allEntities' => 'Toutes les entités',
            '::allEntitiesDesc' => 'Toutes les entités',
            '::allEntitiesHelp' => 'La liste de toutes les entités',
            '::MyEntities' => 'Mes entités',
            '::MyEntitiesDesc' => 'Toutes les entités sous contrôle',
            '::MyEntitiesHelp' => "La liste des entités sous contrôle, c'est à dire avec lesquelles ont peut instantanément basculer",
            '::KnownEntities' => 'Entités connues',
            '::KnownEntitiesDesc' => 'Toutes les entités connues',
            '::KnownEntitiesHelp' => "La liste des entités que l'on connait, amies ou pas",
            '::KnownEntity' => 'Je connais cette entité',
            '::SpecialEntities' => 'entités spéciales',
            '::SpecialEntitiesDesc' => 'Les entités spécifiques à <i>nebule</i>',
            '::SpecialEntitiesHelp' => 'La liste des entités spécifiques à <i>nebule</i>',
            '::UnknownEntities' => 'Entités inconnues',
            '::UnknownEntitiesDesc' => 'Toutes les autres entités, non connues',
            '::UnknownEntitiesHelp' => "La liste des entités que l'on connait pas",
            '::KnownByEntities' => 'Connus de ces entités',
            '::KnownByEntitiesDesc' => 'Toutes les entités qui me connaissent',
            '::KnownByEntitiesHelp' => "La liste des entités qui me connaissent",
            '::SynchronizeEntity' => 'Synchroniser',
            '::SynchronizeKnownEntities' => 'Synchroniser toutes les entités',
            '::AttribNotDisplayable' => 'Propriété non affichable !',
            '::ListEntities' => 'Lister',
            '::ListEntitiesDesc' => 'Lister les entités',
            '::CreateEntity' => 'Créer',
            '::naming' => 'Nommage',
            '::CreateEntityOther' => 'Autre',
            '::CreateEntityAlgorithm' => 'Algorithme',
            '::CreateEntityTypeUndefined' => '(Indéfini)',
            '::CreateEntityTypeHuman' => 'Humain',
            '::CreateEntityTypeRobot' => 'Robot',
            '::CreateEntityAutonomy' => 'Entité indépendante',
            '::CreateTheEntity' => "Créer l'entité",
            '::CreateEntityDesc' => 'Créer une entité',
            '::SearchEntity' => 'Chercher',
            '::SearchEntityDesc' => 'Rechercher une entité',
            '::SearchEntityHelp' => 'Rechercher une entité connue',
            '::SearchEntityNotAllowed' => "La recherche d'entité est désactivée !",
            '::SearchEntityLongTime' => 'La recherche sur identifiant uniquement peut prendre du temps...',
            '::Search:URL' => 'Adresse de présence',
            '::Search:AndOr' => 'et/ou',
            '::Search:ID' => 'Identifiant',
            '::Search:Submit' => 'Rechercher',
            '::connectWith' => 'Se connecter avec cette entité',
            '::unlock' => 'Déverrouiller cette entité',
            '::switchTo' => 'Se connecter avec cette entité',
            '::lock' => "Verrouiller l'entité",
            '::seeAs' => 'Voir en tant que',
            '::modify' => 'Modifier',
            '::ModifyTheEntity' => "Modifier l'entité",
            '::EntityModified' => 'Entité modifiée',
            '::EntityNotModified' => 'Entité non modifiée',
            '::PasswordModified' => 'Mot de passe modifié',
            '::PasswordNotModified' => 'Mot de passe non modifié',
            '::puppetmaster' => "L'entité de référence de <i>nebule</i>, le maître des clés",
            '::SecurityMaster' => "L'entité maîtresse de la sécurité",
            '::CodeMaster' => "L'entité maîtresse du code",
            '::DirectoryMaster' => "L'entité maîtresse de l'annuaire",
            '::TimeMaster' => "L'entité maîtresse du temps",
            '::SetSecurityMaster' => 'Promeut entité maîtresse de la sécurité',
            '::UnsetSecurityMaster' => 'Révoque entité maîtresse de la sécurité',
            '::SetCodeMaster' => 'Promeut entité maîtresse du code',
            '::UnsetCodeMaster' => 'Révoque entité maîtresse du code',
            '::SetDirectoryMaster' => "Promeut entité maîtresse de l'annuaire",
            '::UnsetDirectoryMaster' => "Révoque entité maîtresse de l'annuaire",
            '::SetTimeMaster' => 'Promeut entité maîtresse du temps',
            '::UnsetTimeMaster' => 'Révoque entité maîtresse du temps',
            '::DefaultEntityAsMasterMessage' => "Option permitDefaultEntityAsMaster active : l'entité par défaut %s se comporte comme un puppetmaster pour l'interface. Les maîtres affichés sont ceux désignés par le puppetmaster de la configuration, %s. Les liens de désignation écrits ici sont signés de %s et ne prennent effet que quand %s devient le puppetmaster de la configuration.",
            '::PendingDesignations' => 'Désignations en attente',
            '::From' => 'De',
            '::To' => 'Pour',
            '::DisplayEntityMessages' => 'Liste des messages de %s',
            '::DisplayEntityPublicMessages' => 'Liste des messages publics de %s',
            '::DisplayEntityPublicMessagesWarning' => 'Les messages protégés ou dissimulés ne sont pas accessibles',
            '::AuthLockHelp' => 'Se déconnecter...',
            '::AuthUnlockHelp' => 'Se connecter...',
            '::Protected' => 'Message protégé',
            '::Obfuscated' => 'Message dissimulé',
            '::Desc:AttribsTitle' => "Propriétés de l'entité",
            '::Desc:AttribsDesc' => "Toutes les propriétés de l'objet de l'entité",
            '::Desc:AttribsHelp' => "Toutes les propriétés de l'objet",
            '::Desc:Attrib' => 'Propriété',
            '::Desc:Value' => 'Valeur',
            '::Desc:Signer' => 'Émetteur',
            '::Display:NoEntity' => "Pas d'entité à afficher",
            '::EntityKeys' => "Clés de l'entité",
            '::DeleteLocation' => 'Supprimer la localisation',
            '::AddLocation' => 'Ajouter la localisation',
        ],
        'en-en' => [
            '::ModuleName' => 'Entities module',
            '::MenuName' => 'Entities',
            '::ModuleDescription' => 'Module to manage entities',
            '::ModuleHelp' => 'This module permit to see entities, to create an entity and to change of current entity.',
            '::AppTitle1' => 'Entities',
            '::AppDesc1' => 'Manage entities',
            '::display:SynchronizeEntities' => 'Synchronize current entity',
            '::display:ListEntities' => 'Show list of entities',
            '::EntityCreated' => 'New entity created',
            '::EntityNotCreated' => "The new entity can't be created",
            '::ShowEntity' => 'See the entity',
            '::DescriptionEntity' => 'This entity',
            '::DescriptionEntityDesc' => 'About this entity',
            '::allEntities' => 'All entities',
            '::allEntitiesDesc' => 'All entities',
            '::allEntitiesHelp' => 'The list of all entities',
            '::MyEntities' => 'My entities',
            '::MyEntitiesDesc' => 'All entities under control',
            '::MyEntitiesHelp' => 'The list of all entities under control',
            '::KnownEntities' => 'Known entities',
            '::KnownEntitiesDesc' => 'All known entities',
            '::KnownEntitiesHelp' => 'The list of all entities we known, friends or not',
            '::KnownEntity' => 'I known this entity',
            '::SpecialEntities' => 'Specials entities',
            '::SpecialEntitiesDesc' => 'Specifics entities to <i>nebule</i>',
            '::SpecialEntitiesHelp' => 'The list of specific entities to <i>nebule</i>',
            '::UnknownEntities' => 'Unknown entities',
            '::UnknownEntitiesDesc' => 'All unknown entities',
            '::UnknownEntitiesHelp' => 'The list of all others entities',
            '::KnownByEntities' => 'Known by entities',
            '::KnownByEntitiesDesc' => 'All known by entities',
            '::KnownByEntitiesHelp' => 'The list of all entities who known me',
            '::SynchronizeEntity' => 'Synchronize',
            '::SynchronizeKnownEntities' => 'Synchronize all entities',
            '::AttribNotDisplayable' => 'Attribut not displayable!',
            '::ListEntities' => 'List',
            '::ListEntitiesDesc' => 'Show list of entities',
            '::CreateEntity' => 'Create',
            '::naming' => 'Naming',
            '::CreateEntityOther' => 'Other',
            '::CreateEntityAlgorithm' => 'Algorithm',
            '::CreateEntityTypeUndefined' => '(Undefined)',
            '::CreateEntityTypeHuman' => 'Human',
            '::CreateEntityTypeRobot' => 'Robot',
            '::CreateEntityAutonomy' => 'Independent entity',
            '::CreateTheEntity' => 'Create the entity',
            '::CreateEntityDesc' => 'Create entity',
            '::SearchEntity' => 'Search',
            '::SearchEntityDesc' => 'Search entity',
            '::SearchEntityHelp' => 'Search a known entity',
            '::SearchEntityNotAllowed' => 'Entity search is disabled!',
            '::SearchEntityLongTime' => 'The search on identifier only can take some time...',
            '::Search:URL' => 'Address of localisation',
            '::Search:AndOr' => 'and/or',
            '::Search:ID' => 'Identifier',
            '::Search:Submit' => 'Submit',
            '::connectWith' => 'Connect with this entity',
            '::unlock' => 'Unlock the entity',
            '::switchTo' => 'Switch to this entity',
            '::lock' => 'Lock entity',
            '::seeAs' => 'See as',
            '::modify' => 'Modify',
            '::ModifyTheEntity' => 'Modify the entity',
            '::EntityModified' => 'Entity modified',
            '::EntityNotModified' => 'Entity not modified',
            '::PasswordModified' => 'Password modified',
            '::PasswordNotModified' => 'Password not modified',
            '::puppetmaster' => 'The reference entity of <i>nebule</i>, the master of keys',
            '::SecurityMaster' => 'The master entity of security',
            '::CodeMaster' => 'The master entity of code',
            '::DirectoryMaster' => 'The master entity of directory',
            '::TimeMaster' => 'The master entity of time',
            '::SetSecurityMaster' => 'Promote as master entity of security',
            '::UnsetSecurityMaster' => 'Fire as master entity of security',
            '::SetCodeMaster' => 'Promote as master entity of code',
            '::UnsetCodeMaster' => 'Fire as master entity of code',
            '::SetDirectoryMaster' => 'Promote as master entity of directory',
            '::UnsetDirectoryMaster' => 'Fire as master entity of directory',
            '::SetTimeMaster' => 'Promote as master entity of time',
            '::UnsetTimeMaster' => 'Fire as master entity of time',
            '::DefaultEntityAsMasterMessage' => 'Option permitDefaultEntityAsMaster enabled: the default entity %s acts as a puppetmaster for the interface. The displayed masters are those designated by the configuration puppetmaster, %s. Designation links written here are signed by %s and take effect only when %s becomes the configuration puppetmaster.',
            '::PendingDesignations' => 'Pending designations',
            '::From' => 'From',
            '::To' => 'To',
            '::DisplayEntityMessages' => 'List of messages for %s',
            '::DisplayEntityPublicMessages' => 'List of public messages for %s',
            '::DisplayEntityPublicMessagesWarning' => 'Protected ou hidden messages are not available',
            '::AuthLockHelp' => 'Unconnecting...',
            '::AuthUnlockHelp' => 'Connecting...',
            '::Protected' => 'Message protected',
            '::Obfuscated' => 'Message obfuscated',
            '::Desc:AttribsTitle' => "Entity's attributs",
            '::Desc:AttribsDesc' => "All attributs of the entity's object",
            '::Desc:AttribsHelp' => 'All attributs of the object',
            '::Desc:Attrib' => 'Attribut',
            '::Desc:Value' => 'Value',
            '::Desc:Signer' => 'Sender',
            '::Display:NoEntity' => 'No entity to display',
            '::EntityKeys' => "Entity's keys",
            '::DeleteLocation' => 'Delete location',
            '::AddLocation' => 'Add the location',
        ],
        'es-co' => [
            '::ModuleName' => 'Módulo de entidades',
            '::MenuName' => 'Entidades',
            '::ModuleDescription' => 'Módulo para gestionar entidades',
            '::ModuleHelp' => 'Este módulo permite ver entidades, crear entidades y cambiar de entidad actual.',
            '::AppTitle1' => 'Entidades',
            '::AppDesc1' => 'Gestionar entidades',
            '::display:SynchronizeEntities' => 'Sincronizar entidad actual',
            '::display:ListEntities' => 'Mostrar lista de entidades',
            '::EntityCreated' => 'Nueva entidad creada',
            '::EntityNotCreated' => 'No se pudo crear la nueva entidad',
            '::ShowEntity' => 'Ver la entidad',
            '::DescriptionEntity' => 'Esta entidad',
            '::DescriptionEntityDesc' => 'Acerca de esta entidad',
            '::allEntities' => 'Todas las entidades',
            '::allEntitiesDesc' => 'Todas las entidades',
            '::allEntitiesHelp' => 'La lista de todas las entidades',
            '::MyEntities' => 'Mis entidades',
            '::MyEntitiesDesc' => 'Todas las entidades bajo control',
            '::MyEntitiesHelp' => 'La lista de todas las entidades bajo control',
            '::KnownEntities' => 'Entidades conocidas',
            '::KnownEntitiesDesc' => 'Todas las entidades conocidas',
            '::KnownEntitiesHelp' => 'La lista de todas las entidades que conocemos, sean amigas o no',
            '::KnownEntity' => 'Conozco esta entidad',
            '::SpecialEntities' => 'Entidades especiales',
            '::SpecialEntitiesDesc' => 'Entidades específicas de <i>nebule</i>',
            '::SpecialEntitiesHelp' => 'La lista de entidades específicas de <i>nebule</i>',
            '::UnknownEntities' => 'Entidades desconocidas',
            '::UnknownEntitiesDesc' => 'Todas las entidades desconocidas',
            '::UnknownEntitiesHelp' => 'La lista de todas las demás entidades',
            '::KnownByEntities' => 'Conocido por entidades',
            '::KnownByEntitiesDesc' => 'Todas las entidades por las que se es conocido',
            '::KnownByEntitiesHelp' => 'La lista de todas las entidades que me conocen',
            '::SynchronizeEntity' => 'Sincronizar',
            '::SynchronizeKnownEntities' => 'Sincronizar todas las entidades',
            '::AttribNotDisplayable' => '¡Atributo no visualizable!',
            '::ListEntities' => 'Lista',
            '::ListEntitiesDesc' => 'Mostrar lista de entidades',
            '::CreateEntity' => 'Crear',
            '::naming' => 'Nombramiento',
            '::CreateEntityOther' => 'Otro',
            '::CreateEntityAlgorithm' => 'Algoritmo',
            '::CreateEntityTypeUndefined' => '(Indefinido)',
            '::CreateEntityTypeHuman' => 'Humano',
            '::CreateEntityTypeRobot' => 'Robot',
            '::CreateEntityAutonomy' => 'Entidad independiente',
            '::CreateTheEntity' => 'Crear la entidad',
            '::CreateEntityDesc' => 'Crear entidad',
            '::SearchEntity' => 'Buscar',
            '::SearchEntityDesc' => 'Buscar entidad',
            '::SearchEntityHelp' => 'Buscar una entidad conocida',
            '::SearchEntityNotAllowed' => '¡La búsqueda de entidades está desactivada!',
            '::SearchEntityLongTime' => 'La búsqueda solo por identificador puede tardar un poco...',
            '::Search:URL' => 'Dirección de localización',
            '::Search:AndOr' => 'y/o',
            '::Search:ID' => 'Identificador',
            '::Search:Submit' => 'Enviar',
            '::connectWith' => 'Conectar con esta entidad',
            '::unlock' => 'Desbloquear la entidad',
            '::switchTo' => 'Cambiar a esta entidad',
            '::lock' => 'Bloquear entidad',
            '::seeAs' => 'Ver como',
            '::modify' => 'Modificar',
            '::ModifyTheEntity' => 'Modificar la entidad',
            '::EntityModified' => 'Entidad modificada',
            '::EntityNotModified' => 'Entidad no modificada',
            '::PasswordModified' => 'Contraseña modificada',
            '::PasswordNotModified' => 'Contraseña no modificada',
            '::puppetmaster' => 'La entidad de referencia de <i>nebule</i>, el maestro de llaves',
            '::SecurityMaster' => 'La entidad maestra de seguridad',
            '::CodeMaster' => 'La entidad maestra de código',
            '::DirectoryMaster' => 'La entidad maestra de directorio',
            '::TimeMaster' => 'La entidad maestra de tiempo',
            '::SetSecurityMaster' => 'Promover como entidad maestra de seguridad',
            '::UnsetSecurityMaster' => 'Destituir como entidad maestra de seguridad',
            '::SetCodeMaster' => 'Promover como entidad maestra de código',
            '::UnsetCodeMaster' => 'Destituir como entidad maestra de código',
            '::SetDirectoryMaster' => 'Promover como entidad maestra de directorio',
            '::UnsetDirectoryMaster' => 'Destituir como entidad maestra de directorio',
            '::SetTimeMaster' => 'Promover como entidad maestra de tiempo',
            '::UnsetTimeMaster' => 'Destituir como entidad maestra de tiempo',
            '::DefaultEntityAsMasterMessage' => 'Opción permitDefaultEntityAsMaster activada: la entidad por defecto %s actúa como puppetmaster para la interfaz. Los maestros mostrados son los designados por el puppetmaster de la configuración, %s. Los enlaces de designación escritos aquí están firmados por %s y solo surten efecto cuando %s se convierte en el puppetmaster de la configuración.',
            '::PendingDesignations' => 'Designaciones pendientes',
            '::From' => 'De',
            '::To' => 'Para',
            '::DisplayEntityMessages' => 'Lista de mensajes para %s',
            '::DisplayEntityPublicMessages' => 'Lista de mensajes públicos para %s',
            '::DisplayEntityPublicMessagesWarning' => 'Los mensajes protegidos u ocultos no están disponibles',
            '::AuthLockHelp' => 'Desconectando...',
            '::AuthUnlockHelp' => 'Conectando...',
            '::Protected' => 'Mensaje protegido',
            '::Obfuscated' => 'Mensaje ofuscado',
            '::Desc:AttribsTitle' => 'Atributos de la entidad',
            '::Desc:AttribsDesc' => 'Todos los atributos del objeto de la entidad',
            '::Desc:AttribsHelp' => 'Todos los atributos del objeto',
            '::Desc:Attrib' => 'Atributo',
            '::Desc:Value' => 'Valor',
            '::Desc:Signer' => 'Remitente',
            '::Display:NoEntity' => 'No hay entidad para mostrar',
            '::EntityKeys' => 'Claves de la entidad',
            '::DeleteLocation' => 'Eliminar la localización',
            '::AddLocation' => 'Añadir la localización',
        ],
    ];
}
