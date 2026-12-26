<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on entities.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsEntities().
 * TODO must be refactored!
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsEntities extends Actions implements ActionsInterface {
    // WARNING: contents of constants for actions must be uniq for all actions classes!
    public const string SYNCHRONIZE = 'action_entity_synchro';
    public const string SYNCHRONIZE_NEW = 'action_entity_synchro_new';
    public const string CREATE = 'action_entity_create';
    public const string CREATE_PREFIX = 'action_entity_create_prefix';
    public const string CREATE_SUFFIX = 'action_entity_create_suffix';
    public const string CREATE_FIRSTNAME = 'action_entity_create_firstname';
    public const string CREATE_NICKNAME = 'action_entity_create_nickname';
    public const string CREATE_NAME = 'action_entity_create_name';
    public const string CREATE_PASSWORD1 = 'action_entity_create_pwd1';
    public const string CREATE_PASSWORD2 = 'action_entity_create_pwd2';
    public const string CREATE_ALGORITHM = 'action_entity_create_algo';
    public const string CREATE_TYPE = 'action_entity_create_type';
    public const string CREATE_AUTONOMY = 'action_entity_create_autonomy';
    public const string CREATE_OBFUSCATE_LINKS  = 'action_entity_create_obf';
    public const string CREATE_LOCATION = 'action_entity_create_location';
    public const string CHANGE_NAME  = 'action_entity_change_name';
    public const string CHANGE_PREFIX  = 'action_entity_change_prefix';
    public const string CHANGE_SUFFIX  = 'action_entity_change_suffix';
    public const string CHANGE_FIRSTNAME  = 'action_entity_change_firstname';
    public const string CHANGE_NICKNAME  = 'action_entity_change_nickname';
    public const string CHANGE_PASSWORD  = 'action_entity_change_pwd';
    public const string CHANGE_PASSWORD1  = 'action_entity_change_pwd1';
    public const string CHANGE_PASSWORD2  = 'action_entity_change_pwd2';
    public const string DELETE_NAME  = 'action_entity_del_name';
    public const string DELETE_PREFIX  = 'action_entity_del_prefix';
    public const string DELETE_SUFFIX  = 'action_entity_del_suffix';
    public const string DELETE_FIRSTNAME  = 'action_entity_del_firstname';
    public const string DELETE_NICKNAME  = 'action_entity_del_nickname';
    public const string ADD_LOCATION = 'action_entity_add_location';
    public const string DELETE_LOCATION = 'action_entity_del_location';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les entités.
     * Détecte chaque action par la présence de son argument d'entrée, puis
     * délègue à la fonction de traitement dédiée.
     * Exception : la synchronisation d'une nouvelle entité, dont l'extraction
     * et le traitement sont séparés car le code de traitement est désactivé
     * (voir _extractActionSynchronizeNewEntity()).
     */
    public function genericActions(): void {
        if ($this->getHaveInput(self::SYNCHRONIZE)) {
            $this->_synchronize();
        }
        if ($this->getHaveInput(self::CHANGE_NAME)) {
            $this->_changeName();
        }
        if ($this->getHaveInput(self::CHANGE_PREFIX)) {
            $this->_changePrefix();
        }
        if ($this->getHaveInput(self::CHANGE_SUFFIX)) {
            $this->_changeSuffix();
        }
        if ($this->getHaveInput(self::CHANGE_FIRSTNAME)) {
            $this->_changeFirstname();
        }
        if ($this->getHaveInput(self::CHANGE_NICKNAME)) {
            $this->_changeNickname();
        }
        if ($this->getHaveInput(self::CHANGE_PASSWORD)) {
            $this->_changePassword();
        }
        if ($this->getHaveInput(self::DELETE_NAME)
            || $this->getHaveInput(self::DELETE_PREFIX)
            || $this->getHaveInput(self::DELETE_SUFFIX)
            || $this->getHaveInput(self::DELETE_FIRSTNAME)
            || $this->getHaveInput(self::DELETE_NICKNAME)
        ) {
            $this->_deleteProperties();
        }
        if ($this->getHaveInput(self::ADD_LOCATION)) {
            $this->_addLocation();
        }
        if ($this->getHaveInput(self::DELETE_LOCATION)) {
            $this->_deleteLocation();
        }

        $this->_extractActionSynchronizeNewEntity();
        if ($this->_actionSynchronizeNewEntityID != '') {
            $this->_SynchronizeNew();
        }
    }
    /**
     * Traite les actions spéciales sur les entités.
     * Détecte la création d'une entité (argument CREATE) si elle est permise
     * publiquement ou si l'entité connectée est déverrouillée.
     */
    public function specialActions(): void {
        if (($this->_configurationInstance->getOptionAsBoolean('permitPublicCreateEntity')
            || $this->_entitiesInstance->getConnectedEntityIsUnlocked())
            && $this->getHaveInput(self::CREATE)
        ) {
            $this->_create();
        }
    }



    private ?Entity $_actionSynchronizeEntityInstance = null;
    public function getSynchronizeEntityInstance(): ?Entity { return $this->_actionSynchronizeEntityInstance; }
    /**
     * Synchronise une entité.
     * Fonction désactivée en attente de refactoring : le corps est commenté.
     */
    private function _synchronize(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // TODO DISABLED for refactor
        return;

        /*$arg = $this->getFilterInput(self::SYNCHRONIZE, FILTER_FLAG_ENCODE_LOW);
        if (!Node::checkNID($arg))
            return;
        $this->_actionSynchronizeEntityInstance = $this->_cacheInstance->newNode($arg, \Nebule\Library\Cache::TYPE_ENTITY);

        echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNENT') . $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeEntityInstance);

        // Synchronisation des liens (l'objet est forcément présent).
        $this->_actionSynchronizeEntityInstance->syncLinks();

        // Liste des liens l pour l'entité en NID1.
        $links = $this->_actionSynchronizeEntityInstance->getLinksOnFields('', '', 'l', $this->_actionSynchronizeEntityInstance->getID(), '', '');
        // Synchronise l'objet NID2.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNode($link->getParsed()['bl/rl/nid2']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        // Liste des liens l pour l'entité en NID2.
        $links = $this->_actionSynchronizeEntityInstance->getLinksOnFields('', '', 'l', '', $this->_actionSynchronizeEntityInstance->getID(), '');
        // Synchronise l'objet NID1.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNode($link->getParsed()['bl/rl/nid1']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        unset($links, $link, $object);*/
    }

    private string $_actionSynchronizeNewEntityID = '';
    private string $_actionSynchronizeNewEntityURL = '';
    private ?Entity $_actionSynchronizeNewEntityInstance = null;
    public function getSynchronizeNewEntityInstance(): ?Entity { return $this->_actionSynchronizeNewEntityInstance; }
    /**
     * Extrait la demande de synchronisation d'une nouvelle entité depuis une
     * URL.
     * Exception au modèle commun : l'extraction et le traitement sont séparés
     * car le code est désactivé en attente de refactoring.
     * Nécessite l'option groupée GroupSynchronizeNewEntity.
     */
    private function _extractActionSynchronizeNewEntity(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeNewEntity')) {
            return;
        }


        // TODO DISABLED for refactor
        return;

        $arg = $this->getFilterInput(self::SYNCHRONIZE_NEW, FILTER_FLAG_ENCODE_LOW);

        // Extraction de l'URL et stockage pour traitement.
        /*if ($arg != ''
            && strlen($arg) >= 9
            && ctype_print($arg)
        ) {
            // Décompose l'URL.
            $parseURL = parse_url($arg);
            // Extrait le protocol.
            if (isset($parseURL['scheme'])
                && ($parseURL['scheme'] == 'http'
                    || $parseURL['scheme'] == 'https'
                )
            )
                $scheme = $parseURL['scheme'];
            else {
                // Il manque le protocol, suppose que c'est http.
                $scheme = 'http';
                $parseURL = parse_url($scheme . '://' . $arg);
            }
            // Vérifie les champs de l'URL.
            if ($parseURL['host'] != ''
                && $parseURL['path'] != ''
                && substr($parseURL['path'], 0, 3) == '/o/'
            ) {
                // Extrait l'ID de l'objet de l'entité à synchroniser.
                $id = substr($parseURL['path'], 3);
                $this->_metrologyInstance->addLog('extract action synchronize new entity - ID=' . $id, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
                // Vérifie l'ID.
                if (!$this->_ioInstance->checkObjectPresent($id)
                    && Node::checkNID($id)
                ) {
                    // Si c'est bon on prépare pour la synchronisation.
                    $this->_actionSynchronizeNewEntityID = $id;
                    $this->_actionSynchronizeNewEntityURL = $scheme . '://' . $parseURL['host'];
                    if (isset($parseURL['port'])) {
                        $port = $parseURL['port'];
                        $this->_actionSynchronizeNewEntityURL .= ':' . $port;
                    }
                    $this->_metrologyInstance->addLog('extract action synchronize new entity - URL=' . $this->_actionSynchronizeNewEntityURL, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
                }
            }
        }*/
    }
    /**
     * Synchronise une nouvelle entité depuis une URL.
     * Fonction désactivée en attente de refactoring : le corps est commenté.
     */
    private function _SynchronizeNew(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // TODO DISABLED for refactor
        return;

        // Vérifie si l'objet est déjà présent.
        /*$present = $this->_ioInstance->checkObjectPresent($this->_actionSynchronizeNewEntityID);
        // Lecture de l'objet.
        $data = $this->_ioInstance->getObject($this->_actionSynchronizeNewEntityID, Entity::ENTITY_MAX_SIZE, $this->_actionSynchronizeNewEntityURL);
        // Calcul de l'empreinte.
        $hash = $this->getNidFromData($data);
        if ($hash != $this->_actionSynchronizeNewEntityID) {
            $this->_metrologyInstance->addLog('action synchronize new entity - Hash error', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
            unset($data);
            echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNENT') .
                $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeNewEntityID) .
                $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_IERR');
            $this->_actionSynchronizeNewEntityID = '';
            $this->_actionSynchronizeNewEntityURL = '';
            return;
        }
        // Ecriture de l'objet.
        $this->_ioInstance->setObject($this->_actionSynchronizeNewEntityID, $data);

        $this->_actionSynchronizeNewEntityInstance = $this->_cacheInstance->newNode($this->_actionSynchronizeNewEntityID, \Nebule\Library\Cache::TYPE_ENTITY);

        if (!$this->_actionSynchronizeNewEntityInstance->getTypeVerify()) {
            $this->_metrologyInstance->addLog('action synchronize new entity - Not entity', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
            if (!$present)
                $this->_actionSynchronizeNewEntityInstance->deleteObject();
        }

        echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNENT') . $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeNewEntityInstance);

        // Synchronisation des liens.
        $this->_actionSynchronizeNewEntityInstance->syncLinks();

        // Liste des liens l pour l'entité en NID1.
        $links = $this->_actionSynchronizeNewEntityInstance->getLinksOnFields('', '', 'l', $hash, '', '');
        // Synchronise l'objet NID2.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNode($link->getParsed()['bl/rl/nid2']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        // Liste des liens l pour l'entité en NID2.
        $links = $this->_actionSynchronizeNewEntityInstance->getLinksOnFields('', '', 'l', '', $hash, '');
        // Synchronise l'objet NID1.
        $object = null;
        foreach ($links as $link) {
            $object = $this->_cacheInstance->newNode($link->getParsed()['bl/rl/nid1']);
            // Synchronise les liens (avant).
            $object->syncLinks();
            // Synchronise l'objet.
            $object->syncObject();
        }
        unset($links, $link, $object);*/
    }



    private bool $_changeProperty = false;
    public function getChangeProperty(): bool { return $this->_changeProperty; }
    /**
     * Ancienne version groupée du changement des propriétés de l'entité en
     * cours. Conservée en référence, remplacée par les fonctions _changeName()
     * à _changeNickname().
     */
    private function _changePropertyOld(): void { // TODO do the same on 753_actions_objects.php
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changeProperty = false;
        $instance = $this->_nebuleInstance->getCurrentEntityInstance();
        $changeName = $this->getFilterInput(self::CHANGE_NAME, FILTER_FLAG_NO_ENCODE_QUOTES);
        $changePrefix = $this->getFilterInput(self::CHANGE_PREFIX, FILTER_FLAG_NO_ENCODE_QUOTES);
        $changeSuffix = $this->getFilterInput(self::CHANGE_SUFFIX, FILTER_FLAG_NO_ENCODE_QUOTES);
        $changeFirstname = $this->getFilterInput(self::CHANGE_FIRSTNAME, FILTER_FLAG_NO_ENCODE_QUOTES);
        $changeNickname = $this->getFilterInput(self::CHANGE_NICKNAME, FILTER_FLAG_NO_ENCODE_QUOTES);

        if ($changeName != '') {
            $this->_metrologyInstance->addLog('change entity ' . References::REFERENCE_NEBULE_OBJET_NOM . '=' . $changeName, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '78517959');
            $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_NOM);
            $instance->setProperty(References::REFERENCE_NEBULE_OBJET_NOM, $changeName);
            $this->_changeProperty = true;
        }
        if ($changePrefix != '') {
            $this->_metrologyInstance->addLog('change entity ' . References::REFERENCE_NEBULE_OBJET_PREFIX . '=' . $changePrefix, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '486f6813');
            $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_PREFIX);
            $instance->setProperty(References::REFERENCE_NEBULE_OBJET_PREFIX, $changePrefix);
            $this->_changeProperty = true;
        }
        if ($changeSuffix != '') {
            $this->_metrologyInstance->addLog('change entity ' . References::REFERENCE_NEBULE_OBJET_SUFFIX . '=' . $changeSuffix, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '30d08e02');
            $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX);
            $instance->setProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX, $changeSuffix);
            $this->_changeProperty = true;
        }
        if ($changeFirstname != '') {
            $this->_metrologyInstance->addLog('change entity ' . References::REFERENCE_NEBULE_OBJET_PRENOM . '=' . $changeFirstname, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'ceca7fb5');
            $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_PRENOM);
            $instance->setProperty(References::REFERENCE_NEBULE_OBJET_PRENOM, $changeFirstname);
            $this->_changeProperty = true;
        }
        if ($changeNickname != '') {
            $this->_metrologyInstance->addLog('change entity ' . References::REFERENCE_NEBULE_OBJET_SURNOM . '=' . $changeNickname, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '7af6f9fe');
            $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_SURNOM);
            $instance->setProperty(References::REFERENCE_NEBULE_OBJET_SURNOM, $changeNickname);
            $this->_changeProperty = true;
        }
    }

    private bool $_changeNameTry = false;
    private bool $_changeNameOk = false;
    private bool $_changePrefixTry = false;
    private bool $_changePrefixOk = false;
    private bool $_changeSuffixTry = false;
    private bool $_changeSuffixOk = false;
    private bool $_changeFirstnameTry = false;
    private bool $_changeFirstnameOk = false;
    private bool $_changeNicknameTry = false;
    private bool $_changeNicknameOk = false;
    public function getChangeNameTry(): bool { return $this->_changeNameTry; }
    public function getChangeNameOk(): bool { return $this->_changeNameOk; }
    public function getChangePrefixTry(): bool { return $this->_changePrefixTry; }
    public function getChangePrefixOk(): bool { return $this->_changePrefixOk; }
    public function getChangeSuffixTry(): bool { return $this->_changeSuffixTry; }
    public function getChangeSuffixOk(): bool { return $this->_changeSuffixOk; }
    public function getChangeFirstnameTry(): bool { return $this->_changeFirstnameTry; }
    public function getChangeFirstnameOk(): bool { return $this->_changeFirstnameOk; }
    public function getChangeNicknameTry(): bool { return $this->_changeNicknameTry; }
    public function getChangeNicknameOk(): bool { return $this->_changeNicknameOk; }
    /**
     * Change le nom de l'entité en cours.
     * Lit la valeur dans l'argument CHANGE_NAME et délègue au changement de
     * propriété générique.
     */
    private function _changeName(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changeNameTry = true;
        $this->_changePrefixOk = $this->_changeProperty(self::CHANGE_NAME, References::REFERENCE_NEBULE_OBJET_NOM);
    }
    /**
     * Change le préfixe du nom de l'entité en cours.
     * Lit la valeur dans l'argument CHANGE_PREFIX et délègue au changement de
     * propriété générique.
     */
    private function _changePrefix(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changePrefixTry = true;
        $this->_changePrefixOk = $this->_changeProperty(self::CHANGE_PREFIX, References::REFERENCE_NEBULE_OBJET_PREFIX);
    }
    /**
     * Change le suffixe du nom de l'entité en cours.
     * Lit la valeur dans l'argument CHANGE_SUFFIX et délègue au changement de
     * propriété générique.
     */
    private function _changeSuffix(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changeSuffixTry = true;
        $this->_changeSuffixOk = $this->_changeProperty(self::CHANGE_SUFFIX, References::REFERENCE_NEBULE_OBJET_SUFFIX);
    }
    /**
     * Change le prénom de l'entité en cours.
     * Lit la valeur dans l'argument CHANGE_FIRSTNAME et délègue au changement
     * de propriété générique.
     */
    private function _changeFirstname(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changeFirstnameTry = true;
        $this->_changeFirstnameOk = $this->_changeProperty(self::CHANGE_FIRSTNAME, References::REFERENCE_NEBULE_OBJET_PRENOM);
    }
    /**
     * Change le surnom de l'entité en cours.
     * Lit la valeur dans l'argument CHANGE_NICKNAME et délègue au changement
     * de propriété générique.
     */
    private function _changeNickname(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changeNicknameTry = true;
        $this->_changeNicknameOk = $this->_changeProperty(self::CHANGE_NICKNAME, References::REFERENCE_NEBULE_OBJET_SURNOM);
    }



    private bool $_deletePropertyTry = false;
    private bool $_deletePropertyOk = false;
    public function getDeletePropertyTry(): bool { return $this->_deletePropertyTry; }
    public function getDeleteProperty(): bool { return $this->_deletePropertyOk; }
    /**
     * Supprime les propriétés de l'entité en cours dont la suppression est
     * demandée : nom (DELETE_NAME), préfixe (DELETE_PREFIX), suffixe
     * (DELETE_SUFFIX), prénom (DELETE_FIRSTNAME) et surnom (DELETE_NICKNAME).
     * Nécessite l'option groupée GroupCreateLink.
     */
    private function _deleteProperties(): void { // TODO do the same on 753_actions_objects.php
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_deletePropertyTry = true;
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')) {
            return;
        }
        $deleteName = $this->getHaveInput(self::DELETE_NAME);
        $deletePrefix = $this->getHaveInput(self::DELETE_PREFIX);
        $deleteSuffix = $this->getHaveInput(self::DELETE_SUFFIX);
        $deleteFirstname = $this->getHaveInput(self::DELETE_FIRSTNAME);
        $deleteNickname = $this->getHaveInput(self::DELETE_NICKNAME);
        if ($deleteName) {
            $this->_deletePropertyOk = $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_NOM);
        }
        if ($deletePrefix) {
            $this->_deletePropertyOk = $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_PREFIX);
        }
        if ($deleteSuffix) {
            $this->_deletePropertyOk = $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX);
        }
        if ($deleteFirstname) {
            $this->_deletePropertyOk = $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_PRENOM);
        }
        if ($deleteNickname) {
            $this->_deletePropertyOk = $this->_deleteProperty(References::REFERENCE_NEBULE_OBJET_SURNOM);
        }
    }



    private bool $_addLocationTry = false;
    private bool $_addLocationOk = false;
    public function getAddLocationTry(): bool { return $this->_addLocationTry; }
    public function getAddLocationOk(): bool { return $this->_addLocationOk; }
    /**
     * Ajoute une localisation à l'entité en cours.
     * Lit l'URL dans l'argument ADD_LOCATION. Les localisations sont
     * multiples : un nouveau lien de propriété est signé de l'entité
     * connectée et ajouté sans retirer les localisations existantes, sauf
     * doublon exact. Nécessite l'option groupée GroupCreateObject.
     */
    private function _addLocation(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_addLocationTry = true;
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateObject')) {
            return;
        }
        $location = trim($this->getFilterInput(self::ADD_LOCATION, FILTER_FLAG_NO_ENCODE_QUOTES));
        if ($location === '') {
            return;
        }
        $instance = $this->_nebuleInstance->getCurrentEntityInstance();
        if (!is_a($instance, '\Nebule\Library\Entity') || $instance->getID() == '0') {
            return;
        }
        if (in_array($location, $instance->getLocations('all'))) {
            $this->_addLocationOk = true;
            return;
        }
        $this->_metrologyInstance->addLog('add entity location ' . $location, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'e3f5a1c8');
        $this->_addLocationOk = $instance->setProperty(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $location);
    }



    private bool $_deleteLocationTry = false;
    private bool $_deleteLocationOk = false;
    public function getDeleteLocationTry(): bool { return $this->_deleteLocationTry; }
    public function getDeleteLocationOk(): bool { return $this->_deleteLocationOk; }
    /**
     * Supprime une localisation de l'entité en cours.
     * Lit l'empreinte de l'objet localisation dans l'argument
     * DELETE_LOCATION, cherche le lien de propriété correspondant et écrit
     * un lien de révocation (x) signé de l'entité connectée. Nécessite
     * l'option groupée GroupDeleteObject.
     */
    private function _deleteLocation(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_deleteLocationTry = true;
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupDeleteObject')) {
            return;
        }
        $locationID = $this->getFilterInput(self::DELETE_LOCATION, FILTER_FLAG_NO_ENCODE_QUOTES);
        $instance = $this->_nebuleInstance->getCurrentEntityInstance();
        if (!is_a($instance, '\Nebule\Library\Entity')
            || $instance->getID() == '0'
            || !Node::checkNID($locationID, false, false)
        ) {
            return;
        }
        $inputLinks = $instance->getPropertiesLinks(References::REFERENCE_NEBULE_OBJET_LOCALISATION, 'all');
        foreach ($inputLinks as $inputLink) {
            if ($inputLink->getParsed()['bl/rl/nid2'] != $locationID) {
                continue;
            }
            $blocLink = new BlocLink($this->_nebuleInstance, 'new');
            $nid1 = $instance->getID();
            $nid3 = $inputLink->getParsed()['bl/rl/nid3'];
            $nid4 = $inputLink->getParsed()['bl/rl/nid4'];
            $link = 'x>' . $nid1 . '>' . $locationID . '>' . $nid3;
            if ($nid4 != '' && $nid4 != '0') {
                $link .= '>' . $nid4;
            }
            $blocLink->addLink($link);
            $blocLink->signWrite();
            $this->_metrologyInstance->addLog('delete entity location ' . $locationID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'c7d9b2e4');
            $this->_deleteLocationOk = true;
        }
    }



    private bool $_changePasswordTry = false;
    private bool $_changePasswordOk = false;
    public function getChangePasswordOk(): bool { return $this->_changePasswordOk; }
    public function getChangePasswordTry(): bool { return $this->_changePasswordTry; }
    /**
     * Change le mot de passe de la clé privée de l'entité connectée.
     * Lit les mots de passe dans les arguments CHANGE_PASSWORD1 et
     * CHANGE_PASSWORD2 ; les deux doivent être identiques et non vides.
     * Nécessite l'option groupée GroupCreateEntityAction.
     */
    private function _changePassword(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_changePasswordTry = true;
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateEntityAction')) {
            return;
        }
        $instance = $this->_entitiesInstance->getConnectedEntityInstance();
        $_changePassword1 = $this->getFilterInput(self::CHANGE_PASSWORD1, FILTER_FLAG_NO_ENCODE_QUOTES);
        $_changePassword2 = $this->getFilterInput(self::CHANGE_PASSWORD2, FILTER_FLAG_NO_ENCODE_QUOTES);
        if ($_changePassword1 != '' && $_changePassword2 != '') {
            if ($_changePassword1 == $_changePassword2) {
                $this->_metrologyInstance->addLog('change entity password', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '652ba93f');
                $instance->setNewPrivateKeyPassword($_changePassword1);
                $this->_changePasswordOk = true;
            } else {
                $this->_metrologyInstance->addLog('passwords not match', Metrology::LOG_LEVEL_ERROR, __METHOD__, '11a6587c');
            }
        }
    }



    private bool $_create = false;
    private string $_createName = '';
    private string $_createPassword = '';
    private string $_createEID = '0';
    private string $_createKID = '0';
    private bool $_createObfuscated = false;
    private ?Entity $_createInstance = null;
    private ?Node $_createKeyInstance = null;
    private bool $_createError = false;
    private string $_createErrorMessage = 'initialisation creation';
    public function getCreate(): bool { return $this->_create; }
    public function getCreateEID(): string { return $this->_createEID; }
    public function getCreateKID(): string { return $this->_createKID; }
    public function getCreateInstance(): ?Entity { return $this->_createInstance; }
    public function getCreateKeyInstance(): ?Node { return $this->_createKeyInstance; }
    public function getCreateError(): bool { return $this->_createError; }
    public function getCreateErrorMessage(): string { return $this->_createErrorMessage; }
    /**
     * Crée une nouvelle entité.
     * Lit l'identité (nom, prénom, surnom, préfixe, suffixe), la localisation,
     * le type, l'algorithme de signature, les mots de passe (CREATE_*) et
     * l'option d'obfuscation des liens. Crée l'entité et sa clé privée protégée
     * par le mot de passe, définit l'entité comme connectée, puis écrit ses
     * propriétés.
     * Nécessite un token valide, l'option groupée GroupCreateEntityAction et,
     * si l'entité n'est pas déverrouillée, le droit permitPublicCreateEntity.
     */
    private function _create(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ((!$this->_entitiesInstance->getConnectedEntityIsUnlocked() && !$this->_configurationInstance->getOptionAsBoolean('permitPublicCreateEntity'))
            || !$this->_tokenizeInstance->checkActionToken()
            || !$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateEntityAction')
        ) {
            return;
        }

        if ($this->getHaveInput(self::CREATE)) {
            $this->_create = true;
            $createPrefix = $this->getFilterInput(self::CREATE_PREFIX, FILTER_FLAG_NO_ENCODE_QUOTES);
            $createSuffix = $this->getFilterInput(self::CREATE_SUFFIX, FILTER_FLAG_NO_ENCODE_QUOTES);
            $createFirstname = $this->getFilterInput(self::CREATE_FIRSTNAME, FILTER_FLAG_NO_ENCODE_QUOTES);
            $createNickname = $this->getFilterInput(self::CREATE_NICKNAME, FILTER_FLAG_NO_ENCODE_QUOTES);
            $this->_createName = $this->getFilterInput(self::CREATE_NAME, FILTER_FLAG_NO_ENCODE_QUOTES);
            $argPasswd1 = $this->getFilterInput(self::CREATE_PASSWORD1, FILTER_FLAG_NO_ENCODE_QUOTES, false, true);
            $argPasswd2 = $this->getFilterInput(self::CREATE_PASSWORD2, FILTER_FLAG_NO_ENCODE_QUOTES, false, true);
            $createType = $this->getFilterInput(self::CREATE_TYPE, FILTER_FLAG_NO_ENCODE_QUOTES);
            $createAlgo = $this->getFilterInput(self::CREATE_ALGORITHM, FILTER_FLAG_NO_ENCODE_QUOTES); // FIXME
            $createLocation = trim($this->getFilterInput(self::CREATE_LOCATION, FILTER_FLAG_NO_ENCODE_QUOTES));

            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $this->_createObfuscated = filter_has_var(INPUT_POST, self::CREATE_OBFUSCATE_LINKS);
            } else {
                $this->_createObfuscated = false;
            }

            if ($argPasswd1 == $argPasswd2) {
                $this->_createPassword = $argPasswd1;
            } else {
                $this->_metrologyInstance->addLog('passwords not match', Metrology::LOG_LEVEL_ERROR, __METHOD__, '9d57a71d');
                $this->_createError = true;
                $this->_createErrorMessage = 'passwords not match';
            }

            if ($createType != 'human' && $createType != 'robot') {
                $createType = '';
            }

            // Une entité signe sa création : seuls les algos signataires
            // sont acceptés, la liste de secours comme l'algo configuré.
            $signAlgos = array();
            foreach ($this->_cryptoInstance->getAlgorithmList(Crypto::TYPE_ASYMMETRIC) as $algo) {
                if ($this->_cryptoInstance->checkAlgorithmCanSign($algo)) {
                    $signAlgos[] = $algo;
                }
            }
            if (!in_array($createAlgo, $signAlgos)) {
                $createAlgo = $this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm');
            }
            if (!in_array($createAlgo, $signAlgos)) {
                $createAlgo = $signAlgos[0] ?? '';
            }

            $this->_metrologyInstance->addLog('create entity algo=' . $createAlgo, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'ea998a6d');
            // Le nom d'algo est canonique ('rsa.2048', 'mldsa.65'...) : la
            // taille est portée par le nom, l'entité en tire le lien d'algo.
            $instance = new Entity($this->_nebuleInstance, 'new');
            $instance->createNewEntity($createAlgo);

            if (is_a($instance, '\Nebule\Library\Entity') && $instance->getID() != '0') {
                $this->_metrologyInstance->addLog('entity created', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'd23d6cb3');
                $instance->setCreateWrite();
                $instance->setNewPrivateKeyPassword($this->_createPassword);
                $this->_createError = false;
                $ghost = new Entity($this->_nebuleInstance, $instance->getID());
                $ghost->setPrivateKeyPassword($this->_createPassword);
                $this->_nebuleInstance->setCurrentEntityInstance($ghost);
                $this->_entitiesInstance->setGhostEntity($ghost);
                $this->_entitiesInstance->setConnectedEntity($ghost);

                $this->_createEID = $instance->getID();
                if ($this->_createEID == '0') {
                    $this->_createError = true;
                    $this->_createErrorMessage = 'null entity created';
                    $this->_metrologyInstance->addLog('null entity created', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd8d70c0f');
                    return;
                }
                $this->_createKID = $instance->getPrivateKeyOID();
                if ($this->_createKID == '0') {
                    $this->_createError = true;
                    $this->_createErrorMessage = 'null entity key created';
                    $this->_metrologyInstance->addLog('null entity key created', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f0a3c2f6');
                    return;
                }
                $this->_createInstance = $instance;
                $this->_createKeyInstance = new Node($this->_nebuleInstance, $this->_createKID);
                $this->_metrologyInstance->addLog('create private key ' . $this->_createKeyInstance->getID() . ' with password', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '6a7c4990');

                if ($this->_createName == '' && $createFirstname != '') {
                    $this->_createName = $createFirstname;
                    $createFirstname = '';
                }

                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_NOM, $this->_createName);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_PRENOM, $createFirstname);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_SURNOM, $createNickname);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_PREFIX, $createPrefix);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_SUFFIX, $createSuffix);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_ENTITE_TYPE, $createType);
                $this->_writeEntitySelfProperty($instance, References::REFERENCE_NEBULE_OBJET_LOCALISATION, $createLocation);

                $this->_nebuleInstance->getCacheInstance()->unsetEntityOnCache($this->_createEID);
                $this->_createInstance = $this->_cacheInstance->newNodeByType($this->_createEID, \Nebule\Library\Cache::TYPE_ENTITY);
                $this->_createInstance->setNewPrivateKeyPassword($this->_createPassword);
                $this->_nebuleInstance->setCurrentEntityInstance($this->_createInstance);
                $this->_entitiesInstance->setGhostEntity($this->_createInstance);
                $this->_entitiesInstance->setGhostEntityPassword($this->_createPassword);
                $this->_entitiesInstance->setConnectedEntity($this->_createInstance);
                $this->_entitiesInstance->setGhostEntity($this->_createInstance);
            } else {
                $this->_applicationInstance->getDisplayInstance()->displayInlineErrorFace();
                $this->_metrologyInstance->addLog('fail to generate', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'eec8ce0b');
                $this->_createError = true;
                $this->_createErrorMessage = 'fail to generate';
            }
        }
    }
    /**
     * Écrit une propriété sur l'entité elle-même si le contenu n'est pas vide.
     *
     * @param Entity $instance  Instance de l'entité concernée.
     * @param string $reference Référence de la propriété.
     * @param string $content  Contenu à écrire.
     */
    private function _writeEntitySelfProperty(Entity $instance, string $reference, string $content): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($content !== '') {
            $this->_metrologyInstance->addLog('set entity ' . $reference . '=' . $content, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '81385b9d');
            $instance->setSelfProperty($reference, $content);
        }
    }
}