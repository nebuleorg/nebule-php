<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on objects.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsObjects().
 * TODO must be refactored!
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsObjects extends Actions implements ActionsInterface {
    // WARNING: contents of constants for actions must be uniq for all actions classes!
    public const string DELETE = 'action_object_del';
    public const string DELETE_FORCE = 'action_object_del_force';
    public const string DELETE_OBFUSCATE = 'action_object_del_obf';
    public const string PROTECT = 'action_object_protect';
    public const string UNPROTECT = 'action_object_unprotect';
    public const string SHARE_PROTECT_TO_ENTITY = 'action_object_share_protect_ent';
    public const string SHARE_PROTECT_TO_GROUP_OPENED = 'action_object_share_protect_group_open';
    public const string SHARE_PROTECT_TO_GROUP_CLOSED = 'action_object_share_protect_group_close';
    public const string CANCEL_SHARE_PROTECT_TO_ENTITY = 'action_object_unshare_protect_ent';
    public const string SYNCHRONIZE = 'action_object_synchro';
    public const string UPLOAD_FILE = 'action_object_upload_file';
    public const string UPLOAD_FILE_UPDATE = 'action_object_upload_file_update';
    public const string UPLOAD_FILE_PROTECT = 'action_object_upload_file_protect';
    public const string UPLOAD_FILE_OBFUSCATED = 'action_object_upload_file_obf';
    public const string UPLOAD_FILE_GROUP = 'action_object_upload_file_group';
    public const string UPLOAD_FILE_GROUP_TYPED = 'action_object_upload_file_group_typed';
    public const string UPLOAD_TEXT = 'action_object_upload_text';
    public const string UPLOAD_TEXT_NAME = 'action_object_upload_text_name';
    public const string UPLOAD_TEXT_TYPE = 'action_object_upload_text_type';
    public const string UPLOAD_TEXT_PROTECT = 'action_object_upload_text_protect';
    public const string UPLOAD_TEXT_OBFUSCATED = 'action_object_upload_text_obf';
    public const string WRITE_DESCRIPTION = 'action_object_write_description';
    public const string WRITE_DESCRIPTION_TEXT = 'action_object_write_description_text';
    public const string WRITE_DESCRIPTION_GROUP = 'action_object_write_description_group';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les objets.
     * Détecte chaque action par la présence de son argument d'entrée, puis
     * délègue à la fonction de traitement dédiée qui vérifie les droits et
     * la validité des valeurs.
     */
    public function genericActions(): void {
        if ($this->getHaveInput(self::DELETE)) {
            $this->_deleteObject();
        }
        if ($this->getHaveInput(self::PROTECT)) {
            $this->_protectObject();
        }
        if ($this->getHaveInput(self::UNPROTECT)) {
            $this->_unprotectObject();
        }
        if ($this->getHaveInput(self::SHARE_PROTECT_TO_ENTITY)) {
            $this->_shareProtectObjectToEntity();
        }
        if ($this->getHaveInput(self::SHARE_PROTECT_TO_GROUP_OPENED)) {
            $this->_shareProtectObjectToGroupOpened();
        }
        if ($this->getHaveInput(self::SHARE_PROTECT_TO_GROUP_CLOSED)) {
            $this->_shareProtectObjectToGroupClosed();
        }
        if ($this->getHaveInput(self::CANCEL_SHARE_PROTECT_TO_ENTITY)) {
            $this->_cancelShareProtectObjectToEntity();
        }
        if ($this->getHaveInput(self::SYNCHRONIZE)) {
            $this->_synchronizeObject();
        }
        if ($this->getHaveInput(self::UPLOAD_TEXT)) {
            $this->_uploadText();
        }
        if ($this->getHaveInput(self::WRITE_DESCRIPTION)) {
            $this->_writeDescription();
        }
    }
    /**
     * Traite les actions spéciales sur les objets.
     * Seul le téléversement d'un objet peut être une action spéciale : avec
     * une entité déverrouillée, l'objet est créé avec ses liens ; sans entité
     * déverrouillée, l'objet n'est accepté que si des liens le référencent
     * déjà et que l'option permitUploadObjectOnLinks le permet. Les droits
     * sont vérifiés dans _uploadFile(). Les autres actions sur les objets
     * nécessitent une entité déverrouillée et sont donc toutes génériques.
     */
    public function specialActions(): void {
        if (isset($_FILES[self::UPLOAD_FILE])) {
            $this->_uploadFile();
        }
    }



    protected bool $_actionDeleteObject = false;
    protected string $_actionDeleteObjectID = '0';
    protected ?Node $_actionDeleteObjectInstance = null;
    protected bool $_actionDeleteObjectForce = false;
    protected bool $_actionDeleteObjectObfuscate = false;
    public function getDeleteObject(): bool { return $this->_actionDeleteObject; }
    public function getDeleteObjectID(): string { return $this->_actionDeleteObjectID; }
    /**
     * Supprime un objet.
     * Lit l'ID de l'objet dans l'argument DELETE, l'option de force dans
     * DELETE_FORCE et l'option d'obfuscation dans DELETE_OBFUSCATE.
     * Nécessite l'option groupée GroupDeleteObject.
     */
    protected function _deleteObject(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupDeleteObject')) {
            return;
        }

        $argObject = $this->getFilterInput(self::DELETE, FILTER_FLAG_ENCODE_LOW);

        // Extraction de l'objet à supprimer.
        if (!Node::checkNID($argObject)) {
            return;
        }
        $this->_actionDeleteObjectID = $argObject;
        $this->_actionDeleteObjectInstance = $this->_cacheInstance->newNodeByType($argObject);
        $this->_actionDeleteObject = true;

        // Extraction si la suppression doit être forcée.
        if (filter_has_var(INPUT_GET, self::DELETE_FORCE)) {
            $this->_actionDeleteObjectForce = true;
        }

        // Extraction si la suppression doit être cachée.
        if (filter_has_var(INPUT_GET, self::DELETE_OBFUSCATE)
            && $this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
        ) {
            $this->_actionDeleteObjectObfuscate = true;
        }

        // Suppression de l'objet.
        if ($this->_actionDeleteObjectForce) {
            $this->_actionDeleteObjectInstance->deleteForceObject();
        } else {
            $this->_actionDeleteObjectInstance->deleteObject();
        }
    }

    protected ?Node $_actionProtectObjectInstance = null;
    /**
     * Protège un objet.
     * Lit l'ID de l'objet dans l'argument PROTECT.
     * Nécessite l'option groupée GroupProtectObject.
     */
    protected function _protectObject(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupProtectObject')) {
            return;
        }

        $arg = $this->getFilterInput(self::PROTECT, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionProtectObjectInstance = $this->_cacheInstance->newNodeByType($arg);

        // Demande de protection de l'objet.
        $this->_actionProtectObjectInstance->setProtected();
    }

    protected ?Node $_actionUnprotectObjectInstance = null;
    /**
     * Retire la protection d'un objet.
     * Lit l'ID de l'objet dans l'argument UNPROTECT.
     * Nécessite l'option groupée GroupUnprotectObject.
     */
    protected function _unprotectObject(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupUnprotectObject')) {
            return;
        }

        $arg = $this->getFilterInput(self::UNPROTECT, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionUnprotectObjectInstance = $this->_cacheInstance->newNodeByType($arg);

        // Demande de suppression de la protection de l'objet.
        $this->_actionUnprotectObjectInstance->setUnprotected();
    }

    protected string $_actionShareProtectObjectToEntity = '';
    /**
     * Partage la protection de l'objet en cours vers une entité.
     * Lit l'ID de l'entité dans l'argument SHARE_PROTECT_TO_ENTITY.
     * Nécessite l'option groupée GroupShareProtectObjectToEntity.
     */
    protected function _shareProtectObjectToEntity(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupShareProtectObjectToEntity')) {
            return;
        }

        $arg = $this->getFilterInput(self::SHARE_PROTECT_TO_ENTITY, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionShareProtectObjectToEntity = $arg;

        // Demande de partage de la protection de l'objet.
        $entity = $this->_cacheInstance->newNodeByType($this->_actionShareProtectObjectToEntity, \Nebule\Library\Cache::TYPE_ENTITY);
        $this->_nebuleInstance->getCurrentObjectInstance()->shareProtectionTo($entity);
    }

    protected string $_actionShareProtectObjectToGroupOpened = '';
    /**
     * Partage la protection de l'objet en cours vers les membres d'un groupe
     * ouvert.
     * Lit l'ID du groupe dans l'argument SHARE_PROTECT_TO_GROUP_OPENED.
     * Nécessite l'option groupée GroupShareProtectObjectToGroupOpened.
     */
    protected function _shareProtectObjectToGroupOpened(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupShareProtectObjectToGroupOpened')) {
            return;
        }

        $arg = $this->getFilterInput(self::SHARE_PROTECT_TO_GROUP_OPENED, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionShareProtectObjectToGroupOpened = $arg;

        // Demande de partage de la protection de l'objet.
        $group = $this->_cacheInstance->newGroup($this->_actionShareProtectObjectToGroupOpened);
        foreach ($group->getListMembersID('myself') as $id) {
            $entity = $this->_cacheInstance->newNodeByType($id, \Nebule\Library\Cache::TYPE_ENTITY);
            $this->_nebuleInstance->getCurrentObjectInstance()->shareProtectionTo($entity);
        }
        unset($group, $id);
    }

    protected string $_actionShareProtectObjectToGroupClosed = '';
    /**
     * Partage la protection de l'objet en cours vers les membres d'un groupe
     * fermé.
     * Lit l'ID du groupe dans l'argument SHARE_PROTECT_TO_GROUP_CLOSED.
     * Nécessite l'option groupée GroupShareProtectObjectToGroupClosed.
     */
    protected function _shareProtectObjectToGroupClosed(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupShareProtectObjectToGroupClosed')) {
            return;
        }

        $arg = $this->getFilterInput(self::SHARE_PROTECT_TO_GROUP_CLOSED, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionShareProtectObjectToGroupClosed = $arg;

        // Demande de partage de la protection de l'objet.
        $group = $this->_cacheInstance->newGroup($this->_actionShareProtectObjectToGroupClosed);
        foreach ($group->getListMembersID('myself') as $id) {
            $entity = $this->_cacheInstance->newNodeByType($id, \Nebule\Library\Cache::TYPE_ENTITY);
            $this->_nebuleInstance->getCurrentObjectInstance()->shareProtectionTo($entity);
        }
        unset($group, $id);
    }

    protected string $_actionCancelShareProtectObjectToEntity = '';
    /**
     * Annule le partage de la protection de l'objet en cours vers une entité.
     * Lit l'ID de l'entité dans l'argument CANCEL_SHARE_PROTECT_TO_ENTITY.
     * Nécessite l'option groupée GroupCancelShareProtectObjectToEntity.
     */
    protected function _cancelShareProtectObjectToEntity(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCancelShareProtectObjectToEntity')) {
            return;
        }

        $arg = $this->getFilterInput(self::CANCEL_SHARE_PROTECT_TO_ENTITY, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionCancelShareProtectObjectToEntity = $arg;

        // Demande d'annulation de partage de la protection de l'objet.
        $entity = $this->_cacheInstance->newNodeByType($this->_actionCancelShareProtectObjectToEntity, \Nebule\Library\Cache::TYPE_ENTITY);
        $this->_nebuleInstance->getCurrentObjectInstance()->cancelShareProtectionTo($entity);
    }

    protected ?Node $_actionSynchronizeObjectInstance = null;
    public function getSynchronizeObjectInstance(): ?Node { return $this->_actionSynchronizeObjectInstance; }
    /**
     * Synchronise un objet depuis un autre serveur.
     * Lit l'ID de l'objet dans l'argument SYNCHRONIZE ; si l'ID est valide,
     * synchronise l'objet.
     * Nécessite l'option groupée GroupSynchronizeObject.
     */
    protected function _synchronizeObject(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObject')) {
            return;
        }

        $arg = $this->getFilterInput(self::SYNCHRONIZE, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionSynchronizeObjectInstance = $this->_cacheInstance->newNodeByType($arg);

        echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNOBJ') . $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeObjectInstance);

        // Synchronisation.
        $this->_actionSynchronizeObjectInstance->syncObject();
    }

    protected bool $_uploadFile = false;
    protected string $_uploadFileID = '0';
    protected string $_uploadFileName = '';
    protected string $_uploadFileExtension = '';
    protected string $_uploadFileType = '';
    protected int $_uploadFileSize = 0;
    protected string $_uploadFilePath = '';
    protected bool $_uploadFileUpdate = false;
    protected bool $_uploadFileProtect = false;
    protected bool $_uploadFileObfuscate = false;
    protected bool $_uploadFileObfuscateLink = false;
    protected string $_uploadFileGroup = '';
    protected string $_uploadFileGroupTyped = '';
    protected string $_uploadFileContext = '';
    protected bool $_uploadFileError = false;
    protected string $_uploadFileErrorMessage = 'Initialisation du transfert.';
    public function getUploadObject(): bool { return $this->_uploadFile; }
    public function getUploadObjectID(): string { return $this->_uploadFileID; }
    public function getUploadObjectError(): bool { return $this->_uploadFileError; }
    public function getUploadObjectErrorMessage(): string { return $this->_uploadFileErrorMessage; }
    /**
     * Retourne le type mime d'un fichier à partir de son extension, en
     * lisant le fichier système /etc/mime.types.
     * Retourne 'application/octet-stream' si le type ne peut pas être
     * déterminé.
     *
     * @param string $f Nom du fichier avec son extension.
     * @return string Type mime.
     */
    protected function _getFilenameTypeMime(string $f): string {
        $m = '/etc/mime.types';
        $e = substr(strrchr($f, '.'), 1);
        if (empty($e)) {
            return 'application/octet-stream';
        }
        $r = "/^([\w\+\-\.\/]+)\s+(\w+\s)*($e\s)/i";
        $ls = file($m);
        foreach ($ls as $l) {
            if (substr($l, 0, 1) == '#') {
                continue;
            }
            $l = rtrim($l) . ' ';
            if (!preg_match($r, $l, $m)) {
                continue;
            }
            return $m[1];
        }
        return 'application/octet-stream';
    }
    /**
     * Télécharge un fichier et le nebulise.
     * Extrait le fichier de la variable _FILES et ses métadonnées (nom,
     * extension, type mime, taille), ainsi que les options de mise à jour
     * (UPLOAD_FILE_UPDATE), de protection (UPLOAD_FILE_PROTECT), d'obfuscation
     * (UPLOAD_FILE_OBFUSCATED) et de groupe (UPLOAD_FILE_GROUP).
     * Crée l'objet et ses liens de type, nom et suffix, puis, selon les
     * options, le lien de mise à jour de l'objet en cours et l'ajout au groupe.
     * Nécessite l'option groupée GroupUploadFile.
     */
    protected function _uploadFile(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $onUnlocked = $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFile');
        $onLinks = !$this->_entitiesInstance->getConnectedEntityIsUnlocked()
            && $this->_tokenizeInstance->checkActionToken()
            && $this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFileOnLinks');
        if (!$onUnlocked && !$onLinks) {
            $this->_metrologyInstance->addLog('unauthorised to upload file', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c063ad79');
            return;
        }
        if (!isset($_FILES[self::UPLOAD_FILE])) {
            return;
        }
        $this->_uploadFile = true;

        try {
            switch ($_FILES[self::UPLOAD_FILE]['error']) {
                case UPLOAD_ERR_OK:
                    $filename = strtok(trim((string)htmlspecialchars($_FILES[self::UPLOAD_FILE]['name'])), "\n");
                    if (extension_loaded('mbstring')) {
                        $filename = mb_convert_encoding($filename, 'UTF-8');
                    } else {
                        $this->_metrologyInstance->addLog('mbstring extension not installed or activated!', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'ce685199');
                    }
                    $fileInfo = pathinfo($filename);
                    $this->_uploadFileExtension = $fileInfo['extension'];
                    $this->_uploadFileName = basename($filename, '.' . $this->_uploadFileExtension);
                    $this->_uploadFileSize = $_FILES[self::UPLOAD_FILE]['size'];
                    $this->_uploadFilePath = $_FILES[self::UPLOAD_FILE]['tmp_name'];
                    if (file_exists($this->_uploadFilePath)) {
                        $ioReadMaxUpload = $this->_configurationInstance->getOptionAsInteger('ioReadMaxUpload');
                        if ($this->_uploadFileSize <= $ioReadMaxUpload) {
                            $finfo = finfo_open(FILEINFO_MIME_TYPE);
                            $this->_uploadFileType = finfo_file($finfo, $this->_uploadFilePath);
                            finfo_close($finfo);
                            if ($this->_uploadFileType == 'application/octet-stream') {
                                $this->_uploadFileType = $this->_getFilenameTypeMime("$this->_uploadFileName.$this->_uploadFileExtension");
                            }

                            $this->_uploadFileObfuscate = ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink') && $this->getFilterInput(self::UPLOAD_FILE_OBFUSCATED) == 'y');
                            $this->_uploadFileProtect = ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject') && $this->getFilterInput(self::UPLOAD_FILE_PROTECT) == 'y');
                            $this->_uploadFileUpdate = $this->getHaveInput(self::UPLOAD_FILE_UPDATE);
                            $this->_uploadFileGroup = $this->getFilterInput(self::UPLOAD_FILE_GROUP, FILTER_FLAG_NO_ENCODE_QUOTES);
                            $this->_uploadFileGroupTyped = $this->getFilterInput(self::UPLOAD_FILE_GROUP_TYPED, FILTER_FLAG_NO_ENCODE_QUOTES);

                            // Sans entité déverrouillée, aucun lien ne peut être signé :
                            // seul le contenu de l'objet est écrit.
                            if ($onLinks) {
                                $this->_uploadFileObfuscate = false;
                                $this->_uploadFileProtect = false;
                                $this->_uploadFileUpdate = false;
                                $this->_uploadFileGroup = '';
                                $this->_uploadFileGroupTyped = '';
                            }

                            $data = file_get_contents($_FILES[self::UPLOAD_FILE]['tmp_name']);
                            if ($onLinks) {
                                // L'objet n'est accepté que si des liens le référencent déjà.
                                $nid = $this->getNidFromData($data);
                                if (!$this->_nebuleInstance->getIoInstance()->checkLinkPresent($nid)) {
                                    $this->_metrologyInstance->addLog('upload file refused, no links present on object ' . $nid, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b7a4d9c2');
                                    $this->_uploadFileError = true;
                                    $this->_uploadFileErrorMessage = 'No links present on object';
                                    unset($data);
                                    return;
                                }
                            }
                            $instance = new Node($this->_nebuleInstance, '0');
                            $instance->setWriteContent($data, $this->_uploadFileProtect, $this->_uploadFileObfuscate);
                            unset($data);
                            $this->_metrologyInstance->addLog('upload file name=' . $filename . ' size=' . (string)$this->_uploadFileSize, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'd6d9db77');
                            if ($instance->getID() == '0') {
                                $this->_metrologyInstance->addLog('cant create object', Metrology::LOG_LEVEL_ERROR, __METHOD__, '9a0b2492');
                                $this->_uploadFileError = true;
                                $this->_uploadFileErrorMessage = '::9a0b2492';
                                return;
                            }
                            $this->_uploadFileID = $instance->getID();
                            $this->_metrologyInstance->addLog('upload file oid=' . $this->_uploadFileID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '0ac7ff91');
                            if (!$onLinks) {
                                $instance->setType($this->_uploadFileType, $this->_uploadFileProtect, $this->_uploadFileObfuscate);
                                $instance->setName($this->_uploadFileName, $this->_uploadFileProtect, $this->_uploadFileObfuscate);
                                $instance->setSuffixName($this->_uploadFileExtension, $this->_uploadFileProtect, $this->_uploadFileObfuscate);
                            }
                            if ($this->_uploadFileUpdate) {
                                $instanceBL = new \Nebule\Library\BlocLink($this->_nebuleInstance, 'new');
                                $instanceBL->addLink('u>' . $this->_applicationInstance->getCurrentObjectID() . '>' . $instance->getID());
                                $instanceBL->signWrite($this->_entitiesInstance->getGhostEntityInstance(), '');
                            }
                            if ($this->_uploadFileGroup != '' && \Nebule\Library\Node::checkNID($this->_uploadFileGroup)) {
                                $group = $this->_cacheInstance->newGroup($this->_uploadFileGroup);
                                if ($this->_uploadFileGroupTyped == '') {
                                    $group->setAsMemberNID($this->_uploadFileID, $this->_uploadFileObfuscate);
                                } else {
                                    $group->setAsTypedMemberNID($this->_uploadFileID, $this->_uploadFileGroupTyped, $this->_uploadFileObfuscate);
                                }
                            }
                        } else {
                            $this->_metrologyInstance->addLog('ioReadMaxData exceeded '  .$this->_uploadFileSize . '/' . $ioReadMaxUpload, Metrology::LOG_LEVEL_ERROR, __METHOD__, '7e720681');
                            $this->_uploadFileError = true;
                            $this->_uploadFileErrorMessage = '::7e720681';
                        }
                    } else {
                        $this->_metrologyInstance->addLog('upload error', Metrology::LOG_LEVEL_ERROR, __METHOD__, '0a2485f6');
                        $this->_uploadFileError = true;
                        $this->_uploadFileErrorMessage = '::0a2485f6';
                    }
                    break;
                case UPLOAD_ERR_INI_SIZE:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_INI_SIZE', Metrology::LOG_LEVEL_ERROR, __METHOD__, '49eedd04');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::49eedd04';
                    break;
                case UPLOAD_ERR_FORM_SIZE:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_FORM_SIZE', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e3a3864c');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::e3a3864c';
                    break;
                case UPLOAD_ERR_PARTIAL:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_PARTIAL', Metrology::LOG_LEVEL_ERROR, __METHOD__, '4555fd63');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::4555fd63';
                    break;
                case UPLOAD_ERR_NO_FILE:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_NO_FILE', Metrology::LOG_LEVEL_ERROR, __METHOD__, '27d21ac9');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::27d21ac9';
                    break;
                case UPLOAD_ERR_NO_TMP_DIR:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_NO_TMP_DIR', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5e464992');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::5e464992';
                    break;
                case UPLOAD_ERR_CANT_WRITE:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_CANT_WRITE', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3ab22f3a');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::3ab22f3a';
                    break;
                case UPLOAD_ERR_EXTENSION:
                    $this->_metrologyInstance->addLog('upload PHP error UPLOAD_ERR_EXTENSION', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e3c9845c');
                    $this->_uploadFileError = true;
                    $this->_uploadFileErrorMessage = '::e3c9845c';
                    break;
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog('upload file error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '7e720681');
        }
    }

    protected bool $_actionUploadText = false;
    protected string $_actionUploadTextName = '';
    protected string $_actionUploadTextType = '';
    protected string $_actionUploadTextContent = '';
    protected string $_actionUploadTextID = '0';
    protected bool $_actionUploadTextProtect = false;
    protected bool $_actionUploadTextObfuscateLinks = false;
    protected bool $_actionUploadTextError = false;
    protected string $_actionUploadTextErrorMessage = 'Initialisation du transfert.';
    public function getUploadText(): bool { return $this->_actionUploadText; }
    public function getUploadTextName(): string { return $this->_actionUploadTextName; }
    public function getUploadTextID(): string { return $this->_actionUploadTextID; }
    public function getUploadTextError(): bool { return $this->_actionUploadTextError; }
    public function getUploadTextErrorMessage(): string { return $this->_actionUploadTextErrorMessage; }
    /**
     * Télécharge un texte et le nebulise.
     * Lit le texte dans l'argument UPLOAD_TEXT, son nom dans
     * UPLOAD_TEXT_NAME, son type mime dans UPLOAD_TEXT_TYPE, et les options
     * de protection (UPLOAD_TEXT_PROTECT) et d'obfuscation des liens
     * (UPLOAD_TEXT_OBFUSCATED).
     * Crée l'objet texte et ses liens de type et de nom.
     * Nécessite l'option groupée GroupUploadText.
     */
    protected function _uploadText(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadText')) {
            return;
        }

        $argText = $this->getFilterInput(self::UPLOAD_TEXT, FILTER_FLAG_NO_ENCODE_QUOTES);
        if ($argText === '') {
            return;
        }

        // Extraction du texte et des options de téléchargement.
        $this->_actionUploadText = true;
        $this->_actionUploadTextContent = $argText;
        $this->_actionUploadTextName = $this->getFilterInput(self::UPLOAD_TEXT_NAME, FILTER_FLAG_NO_ENCODE_QUOTES);
        $argType = $this->getFilterInput(self::UPLOAD_TEXT_TYPE, FILTER_FLAG_NO_ENCODE_QUOTES);
        if ($argType != '') {
            $this->_actionUploadTextType = $argType;
        } else {
            $this->_actionUploadTextType = References::REFERENCE_OBJECT_TEXT;
        }
        if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')
            && filter_has_var(INPUT_POST, self::UPLOAD_TEXT_PROTECT)
        ) {
            $this->_actionUploadTextProtect = true;
        }
        if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
            && filter_has_var(INPUT_POST, self::UPLOAD_TEXT_OBFUSCATED)
        ) {
            $this->_actionUploadTextObfuscateLinks = true;
        }

        // Crée l'instance de l'objet.
        $instance = new Node($this->_nebuleInstance, '0', $this->_actionUploadTextContent, $this->_actionUploadTextProtect);
        if ($instance === false) {
            $this->_metrologyInstance->addLog('action _uploadText cant create object instance', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_uploadFileError = true;
            $this->_uploadFileErrorMessage = "L'instance de l'objet n'a pas pu être créée.";
            return;
        }

        // Lit l'ID.
        $id = $instance->getID();
        if ($id == '0') {
            $this->_metrologyInstance->addLog('action _uploadText cant create object', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_uploadFileError = true;
            $this->_uploadFileErrorMessage = "L'objet n'a pas pu être créé.";
            return;
        }
        $this->_actionUploadTextID = $id;

        $instance->setType($this->_actionUploadTextType);
        $instance->setName($this->_actionUploadTextName);

        unset($id, $instance);
    }


    protected bool $_actionWriteDescription = false;
    protected string $_actionWriteDescriptionObject = '';
    protected string $_actionWriteDescriptionText = '';
    protected string $_actionWriteDescriptionGroup = '';
    protected bool $_actionWriteDescriptionError = false;
    protected string $_actionWriteDescriptionErrorMessage = 'Initialisation de l\'écriture de la description.';
    public function getWriteDescription(): bool { return $this->_actionWriteDescription; }
    public function getWriteDescriptionError(): bool { return $this->_actionWriteDescriptionError; }
    public function getWriteDescriptionErrorMessage(): string { return $this->_actionWriteDescriptionErrorMessage; }

    /**
     * Écrit la description d'un objet.
     * La description est un objet texte lié à l'objet par un lien
     * l>objet>texte>nebule/objet/description>groupe.
     * L'argument WRITE_DESCRIPTION porte l'ID de l'objet décrit,
     * l'argument WRITE_DESCRIPTION_GROUP porte l'ID du groupe de contexte,
     * et le champ WRITE_DESCRIPTION_TEXT porte le texte de la description.
     * La description est créée si les arguments sont valides, et le lien est
     * signé par l'entité connectée. L'objet de description est typé comme
     * objet texte, cf References::REFERENCE_OBJECT_TEXT.
     * Un nouveau lien suffit : la lecture de la description retient le lien le plus récent.
     */
    protected function _writeDescription(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddProperty')) {
            return;
        }

        $argObject = $this->getFilterInput(self::WRITE_DESCRIPTION, FILTER_FLAG_ENCODE_LOW);
        $argText = $this->getFilterInput(self::WRITE_DESCRIPTION_TEXT, FILTER_FLAG_NO_ENCODE_QUOTES);
        $argGroup = $this->getFilterInput(self::WRITE_DESCRIPTION_GROUP, FILTER_FLAG_ENCODE_LOW);

        if ($argObject === '' || $argText === '' || $argGroup === '') {
            return;
        }
        if (!Node::checkNID($argObject) || !Node::checkNID($argGroup)) {
            $this->_metrologyInstance->addLog('action _writeDescription invalid object or group', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionWriteDescriptionError = true;
            $this->_actionWriteDescriptionErrorMessage = "L'objet ou le groupe n'est pas valide.";
            return;
        }

        $this->_actionWriteDescription = true;
        $this->_actionWriteDescriptionObject = $argObject;
        $this->_actionWriteDescriptionText = $argText;
        $this->_actionWriteDescriptionGroup = $argGroup;

        $objectID = $this->_actionWriteDescriptionObject;
        $groupID = $this->_actionWriteDescriptionGroup;
        $text = $this->_actionWriteDescriptionText;
        $this->_metrologyInstance->addLog('action write description on ' . $objectID . ' for group ' . $groupID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');

        $object = $this->_cacheInstance->newNode($objectID);
        if (!is_a($object, 'Nebule\\Library\\Node')) {
            $this->_metrologyInstance->addLog('action _writeDescription cant create object instance', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionWriteDescriptionError = true;
            $this->_actionWriteDescriptionErrorMessage = "L'instance de l'objet n'a pas pu être créée.";
            return;
        }

        $signer = array('eid' => $this->_entitiesInstance->getConnectedEntityInstance());
        if (!$object->setProperty(References::REFERENCE_NEBULE_OBJET_DESC, $text, false, false, $signer, $groupID)) {
            $this->_metrologyInstance->addLog('action _writeDescription cant write description', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionWriteDescriptionError = true;
            $this->_actionWriteDescriptionErrorMessage = "La description n'a pas pu être écrite.";
            return;
        }

        // Attribue le type texte à l'objet de description,
        // cf Module::_findObjectDescription().
        $descriptionID = $this->getNidFromData($text);
        $descriptionInstance = $this->_cacheInstance->newNode($descriptionID);
        if (!$descriptionInstance->setType(References::REFERENCE_OBJECT_TEXT, false, false, $signer)) {
            $this->_metrologyInstance->addLog('action _writeDescription cant set description type', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionWriteDescriptionError = true;
            $this->_actionWriteDescriptionErrorMessage = "Le type de l'objet de description n'a pas pu être écrit.";
            return;
        }
    }

}