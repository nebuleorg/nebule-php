<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on groups, groups of entities, and conversations.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsGroups().
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsGroups extends Actions implements ActionsInterface {
    // WARNING: the contents of constants for actions must be uniq for all actions classes!
    public const string CREATE = 'action_group_create';
    public const string CREATE_NAME = 'action_group_create_name';
    public const string CREATE_CLOSED = 'action_group_create_close';
    public const string CREATE_OBFUSCATED = 'action_group_create_obf';
    public const string CREATE_CONTEXT = 'action_group_create_context';
    public const string CREATE_WITH_CONTENT = 'action_group_with_content';
    public const string SYNCHRO = 'action_group_synchro';
    public const string SYNCHRO_NID = 'action_group_synchro_nid';
    public const string SYNCHRO_URL = 'action_group_synchro_url';
    public const string DELETE = 'action_group_del';
    public const string ADD_MEMBER = 'action_group_add_member';
    public const string ADD_MEMBER_OBFUSCATED = 'action_group_add_member_obf';
    public const string REMOVE_MEMBER = 'action_group_del_member';
    public const string TYPED_MEMBER = 'action_group_typ_member';
    public const string CREATE_MEMBER = 'action_group_create_member';
    public const string CREATE_MEMBER_NAME = 'action_group_create_member_name';
    public const string CREATE_MEMBER_TYPE_MIME = 'action_group_create_member_type_mime';
    public const string CREATE_MEMBER_CONTEXT = 'action_group_create_member_context';
    public const string CREATE_MEMBER_OBFUSCATED = 'action_group_create_member_obf';
    public const string CREATE_MEMBER_PROTECTED = 'action_group_create_member_prt';
    public const string CREATE_MEMBER_IS_GROUP = 'action_group_create_member_is_group';
    public const string CREATE_MEMBER_GROUP_TYPED = 'action_group_create_member_type';
    public const string CREATE_MEMBER_CONTENT = 'action_group_create_member_content';
    public const string CREATE_MEMBER_CONTENT_INDEX = 'action_group_create_member_content_index';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les groupes.
     * Détecte chaque action par la présence de son argument d'entrée, puis
     * délègue à la fonction de traitement dédiée : création, suppression,
     * synchronisation, ajout, retrait et création-ajout de membre.
     */
    public function genericActions(): void {
        if ($this->_nebuleInstance->getHaveInput(self::CREATE)) {
            $this->_createGroup();
        }
        if ($this->_nebuleInstance->getHaveInput(self::DELETE)) {
            $this->_deleteGroup();
        }
        if ($this->_nebuleInstance->getHaveInput(self::SYNCHRO)) {
            $this->_synchroGroup();
        }
        if ($this->_nebuleInstance->getHaveInput(self::ADD_MEMBER)) {
            $this->_addMember();
        }
        if ($this->_nebuleInstance->getHaveInput(self::REMOVE_MEMBER)) {
            $this->_removeMember();
        }
        if ($this->_nebuleInstance->getHaveInput(self::CREATE_MEMBER)) {
            $this->_addCreateMember();
        }
    }
    /**
     * Traite les actions spéciales sur les groupes.
     * Aucune action spéciale : les actions sur les groupes nécessitent une
     * entité déverrouillée et sont donc toutes génériques.
     */
    public function specialActions(): void {}



    protected bool $_create = false;
    protected string $_createName = '';
    protected string $_createGID = '0';
    protected ?Group $_createInstance = null;
    protected bool $_createError = false;
    public function getCreate(): bool { return $this->_create; }
    public function getCreateGID(): string { return $this->_createGID; }
    public function getCreateInstance(): ?Group { return $this->_createInstance; }
    public function getCreateError(): bool { return $this->_createError; }
    /**
     * Crée un groupe.
     * Lit le nom dans l'argument CREATE_NAME, le contexte dans CREATE_CONTEXT,
     * et les options groupe fermé (CREATE_CLOSED), obfuscation
     * (CREATE_OBFUSCATED) et création d'un contenu (CREATE_WITH_CONTENT).
     * Nécessite l'option groupée GroupCreateGroupAction.
     */
    protected function _createGroup(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateGroupAction')) {
            $this->_metrologyInstance->addLog('unauthorised to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, '44f2509d');
            return;
        }
        $this->_create = true;

        try {
            $this->_createName = $this->getFilterInput(self::CREATE_NAME, FILTER_FLAG_NO_ENCODE_QUOTES);
            if ($this->_createName == '') {
                $this->_createError = true;
                return;
            }
            $context = $this->getFilterInput(self::CREATE_CONTEXT, FILTER_FLAG_NO_ENCODE_QUOTES);
            if (!Node::checkNID($context)) {
                $context = '';
            }
            if ($context == '') {
                $this->_metrologyInstance->addLog('create group context=' . $context, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'a4031625');
            }
            // Les options sont des selects n/y : la valeur compte, pas la
            // seule présence de l'argument, toujours soumis par le formulaire.
            $closed = ($this->getFilterInput(self::CREATE_CLOSED, FILTER_FLAG_ENCODE_LOW) == 'y');
            $obfuscated = ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
                && $this->getFilterInput(self::CREATE_OBFUSCATED, FILTER_FLAG_ENCODE_LOW) == 'y');
            $content = $this->getHaveInput(self::CREATE_WITH_CONTENT);
            $nid = '';
            if ($content) {
                $instance = new Node($this->_nebuleInstance, '');
                $eid = $this->_entitiesInstance->getConnectedEntityEID();
                $salt = bin2hex($this->_cryptoInstance->getRandom(64, \Nebule\Library\Crypto::RANDOM_PSEUDO));
                $date = '0' . date('YmdHis');
                $branch = $this->_configurationInstance->getOptionAsString('codeBranch');
                $nodeContent = 'library=' . nebule::NEBULE_SURNAME . "\nbranch=" . $branch . "\nversion=" . nebule::NEBULE_VERSION . "\ntimestamp=" . $date . "\ntype=group\ncontext=" . $context . "\neid=" . $eid . "\nsalt=" . $salt;
                $instance->setContent($nodeContent);
                $instance->write();
                $nid = $instance->getID();
                $this->_metrologyInstance->addLog('create group with content nid=' . $nid . ' eid=' . $eid . ' salt=' . $salt, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '4c921139');
            }
            $this->_createInstance = new Group($this->_nebuleInstance, $nid);
            $this->_metrologyInstance->addLog('create group name=' . $this->_createName . ' gid=' . $this->_createInstance->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'cf18d77f');
            $this->_createInstance->setAsGroup($obfuscated, $context);
            $this->_createInstance->setName($this->_createName);
            if ($closed) {
                $this->_createInstance->setMarkClosed(null, $obfuscated);
            }
            $this->_createGID = $this->_createInstance->getID();
            $this->_createError = ($this->_createInstance->getID() == '0');
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('catch error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '9909a3df');
        }
    }

    protected bool $_deleteGroup = false;
    protected bool $_deleteError = false;
    public function getDelete(): bool { return $this->_deleteGroup; }
    public function getDeleteError(): bool { return $this->_deleteError; }
    /**
     * Supprime le marqueur de groupe d'un objet.
     * Lit l'ID du groupe dans l'argument DELETE ; retire le marqueur de groupe
     * fermé s'il est présent.
     * Nécessite l'option groupée GroupDeleteGroup.
     */
    protected function _deleteGroup(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupDeleteGroup')) {
            $this->_metrologyInstance->addLog('unauthorized to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'db9a2f07');
            return;
        }
        try {
            $gid = $this->getFilterInput(self::DELETE, FILTER_FLAG_ENCODE_LOW);
            $instance = $this->_cacheInstance->newGroup($gid);
            if ($instance->getID() == '0') {
                return;
            }
            $this->_metrologyInstance->addLog('delete group gid=' . $instance->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, '03a28196');
            if ($instance->getMarkClosed()) {
                $instance->unsetMarkClosed();
            }
            $this->_deleteGroup = true;
            $this->_deleteError = (!$instance->unsetAsGroup());
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('catch error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'bfc81e6c');
        }
    }



    protected bool $_synchroGroup = false;
    protected string $_synchroNID = '';
    protected bool $_synchroError = false;
    public function getSynchro(): bool { return $this->_synchroGroup; }
    public function getSynchroNID(): string { return $this->_synchroNID; }
    public function getSynchroError(): bool { return $this->_synchroError; }
    /**
     * Synchronise un groupe depuis un autre serveur.
     * Lit l'ID dans l'argument SYNCHRO_NID et l'URL du serveur dans
     * SYNCHRO_URL.
     * Fonction à implémenter (TODO).
     * Nécessite l'option groupée GroupSynchronizeItem.
     */
    protected function _synchroGroup(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeItem')) {
            $this->_metrologyInstance->addLog('unauthorized to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ece92f46');
            return;
        }
        $gid = $this->getFilterInput(self::SYNCHRO_NID, FILTER_FLAG_ENCODE_LOW);
        $url = $this->getFilterInput(self::SYNCHRO_URL, FILTER_FLAG_ENCODE_LOW);
        $this->_synchroGroup = true;
        $this->_synchroNID = $gid;
        // TODO
    }




    protected string $_actionAddMember = '';
    protected bool $_actionAddMemberError = true;
    public function getAddMember(): string { return $this->_actionAddMember; }
    public function getAddMemberError(): bool { return $this->_actionAddMemberError; }
    /**
     * Ajoute un membre au groupe en cours.
     * Lit l'ID du membre dans l'argument ADD_MEMBER et son typage dans
     * TYPED_MEMBER ; l'obfuscation est demandée par ADD_MEMBER_OBFUSCATED.
     * Nécessite l'option groupée GroupAddToGroup.
     */
    protected function _addMember(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddToGroup')) {
            $this->_metrologyInstance->addLog('unauthorized to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3e508b5f');
            return;
        }
        try {
            $instance = $this->_nebuleInstance->getCurrentGroupInstance();
            if ($instance === null || $instance->getID() == '0') {
                return;
            }
            $this->_actionAddMember = $this->getFilterInput(self::ADD_MEMBER, FILTER_FLAG_ENCODE_LOW);
            $typed = $this->getFilterInput(self::TYPED_MEMBER, FILTER_FLAG_ENCODE_LOW);
            // Select n/y : la valeur compte, pas la présence de l'argument.
            $obfuscated = ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
                && $this->getFilterInput(self::ADD_MEMBER_OBFUSCATED, FILTER_FLAG_ENCODE_LOW) == 'y');
            if ($typed == '') {
                $this->_actionAddMemberError = (!$instance->setAsMemberNID($this->_actionAddMember, $obfuscated));
            } else {
                $this->_actionAddMemberError = (!$instance->setAsTypedMemberNID($this->_actionAddMember, $typed, $obfuscated));
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('catch error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '544a520c');
        }
    }

    protected string $_actionRemoveMember = '';
    protected bool $_actionRemoveMemberError = false;
    public function getRemoveMember(): string { return $this->_actionRemoveMember; }
    public function getRemoveMemberError(): bool { return $this->_actionRemoveMemberError; }
    /**
     * Retire un membre du groupe en cours.
     * Lit l'ID du membre dans l'argument REMOVE_MEMBER et son typage dans
     * TYPED_MEMBER.
     * Nécessite l'option groupée GroupAddToGroup.
     */
    protected function _removeMember(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddToGroup')) {
            $this->_metrologyInstance->addLog('unauthorized to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, '60c4aa2a');
            return;
        }
        try {
            $instance = $this->_nebuleInstance->getCurrentGroupInstance();
            if ($instance === null || $instance->getID() == '0') {
                return;
            }
            $this->_actionRemoveMember = $this->getFilterInput(self::REMOVE_MEMBER, FILTER_FLAG_ENCODE_LOW);
            $typed = $this->getFilterInput(self::TYPED_MEMBER, FILTER_FLAG_ENCODE_LOW);
            if ($typed == '') {
                $this->_actionRemoveMemberError = (!$instance->unsetAsMemberNID($this->_actionRemoveMember));
            } else {
                $this->_actionRemoveMemberError = (!$instance->unsetAsTypedMemberNID($this->_actionRemoveMember, $typed));
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('catch error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ccbe9b9a');
        }
    }

    protected string $_actionAddCreateMember = '';
    protected bool $_actionAddCreateMemberError = true;
    public function getAddCreateMember(): string { return $this->_actionAddCreateMember; }
    public function getAddCreateMemberError(): bool { return $this->_actionAddCreateMemberError; }
    /**
     * Crée un objet et l'ajoute comme membre du groupe en cours.
     * Lit la description du membre dans l'argument CREATE_MEMBER, son nom,
     * son contexte, son contenu et son typage (CREATE_MEMBER_*), et les
     * options groupe (CREATE_MEMBER_IS_GROUP), protection
     * (CREATE_MEMBER_PROTECTED) et obfuscation (CREATE_MEMBER_OBFUSCATED).
     * Nécessite l'option groupée GroupAddToGroup.
     */
    protected function _addCreateMember(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddToGroup')) {
            $this->_metrologyInstance->addLog('unauthorized to use groups', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c10459a6');
            return;
        }
        try {
            $instanceGroup = $this->_nebuleInstance->getCurrentGroupInstance();
            if ($instanceGroup === null || $instanceGroup->getID() == '0') {
                return;
            }
            $this->_actionAddCreateMember = $this->getFilterInput(self::CREATE_MEMBER, FILTER_FLAG_ENCODE_LOW);
            $name = $this->getFilterInput(self::CREATE_MEMBER_NAME, FILTER_FLAG_NO_ENCODE_QUOTES);
            $context = $this->getFilterInput(self::CREATE_MEMBER_CONTEXT, FILTER_FLAG_NO_ENCODE_QUOTES);
            // Selects n/y : la valeur compte, pas la présence des arguments.
            $obfuscated = ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
                && $this->getFilterInput(self::CREATE_MEMBER_OBFUSCATED, FILTER_FLAG_ENCODE_LOW) == 'y');
            $protected = ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')
                && $this->getFilterInput(self::CREATE_MEMBER_PROTECTED, FILTER_FLAG_ENCODE_LOW) == 'y');

            $isGroup = $this->getHaveInput(self::CREATE_MEMBER_IS_GROUP);
            $typed = $this->getFilterInput(self::CREATE_MEMBER_GROUP_TYPED, FILTER_FLAG_NO_ENCODE_QUOTES);

            $content = $this->getFilterInput(self::CREATE_MEMBER_CONTENT, FILTER_FLAG_NO_ENCODE_QUOTES);
            $index = $this->getFilterInput(self::CREATE_MEMBER_CONTENT_INDEX, FILTER_FLAG_NO_ENCODE_QUOTES);
            $typeMime = $this->getFilterInput(self::CREATE_MEMBER_TYPE_MIME, FILTER_FLAG_NO_ENCODE_QUOTES);

            $nid = '';
            if ($content != '') {
                if ($index == '') {
                    $instance = new Node($this->_nebuleInstance, '');
                    $instance->setContent($content);
                    if ($protected) {
                        $instance->setProtected($obfuscated);
                    }
                    $instance->write();
                    if ($typeMime != '') {
                        $instance->setType($typeMime);
                    }
                    $nid = $instance->getID();
                    $this->_metrologyInstance->addLog('create group with content nid=' . $nid, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '4c921139');
                } else {
                    $instance = new Group($this->_nebuleInstance, '');
                    $nodeContent = new Node($this->_nebuleInstance, '');
                    $nodeContent->setContent($content);
                    if ($protected) {
                        $nodeContent->setProtected($obfuscated);
                    }
                    $nodeContent->write();
                    if ($typeMime != '') {
                        $nodeContent->setType($typeMime);
                    }
                    $nid = $instance->getID();
                    $this->_metrologyInstance->addLog('create group gid=' . $nid . ' with content nid=' . $nodeContent->getID() . ' and index=' . $index, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '219474b1');
                    $instance->setAsMemberNID($nodeContent->getID(), $obfuscated, $index);
                }
            }

            $this->_createInstance = new Group($this->_nebuleInstance, $nid);
            $this->_metrologyInstance->addLog("create group name='" . $name . "' gid=" . $this->_createInstance->getID(), Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'eff13303');
            if ($name != '') {
                $this->_createInstance->setName($name);
            }
            if ($isGroup) {
                $this->_createInstance->setAsGroup($obfuscated, $context);
            }
            if ($typed == '') {
                $this->_actionAddCreateMemberError = (!$instanceGroup->setAsMemberNID($this->_createInstance->getID(), $obfuscated));
            } else {
                $this->_actionAddCreateMemberError = (!$instanceGroup->setAsTypedMemberNID($this->_createInstance->getID(), $typed, $obfuscated));
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('catch error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '32b941f3');
        }
    }
}