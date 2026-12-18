<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * The nebule core library.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class nebule {
    public const string NEBULE_NAME = 'library';
    public const string NEBULE_SURNAME = 'nebule/library';
    public const string NEBULE_VERSION = '020261218';
    public const string NEBULE_AUTHOR = 'Project nebule';
    public const string NEBULE_LICENCE = 'GNU GPL v3 2010-2026';
    public const string NEBULE_WEBSITE = 'www.nebule.org';
    public const string NEBULE_CODING = 'application/x-httpd-php';
    public const string NEBULE_FUNCTION_VERSION = '020261212';

    public const array SESSION_SAVED_VARS = array(
        '_authoritiesInstance',
        '_recoveryInstance',
        '_cacheInstance',
        '_sessionInstance',
        '_tokenizeInstance',
        '_cryptoInstance',
    );

    private bool $_loadingStatus = false;
    private array $_sessionState = array();
    private ?nebule $_nebuleInstance = null;
    private ?Metrology $_metrologyInstance = null;
    private ?Configuration $_configurationInstance = null;
    private ?Rescue $_rescueInstance = null;
    private ?Authorities $_authoritiesInstance = null;
    private ?Entities $_entitiesInstance = null;
    private ?Recovery $_recoveryInstance = null;
    private ?Cache $_cacheInstance = null;
    private ?Session $_sessionInstance = null;
    private ?Tokenize $_tokenizeInstance = null;
    private ?Router $_routerInstance = null;
    private ?ioInterface $_ioInstance = null;
    private ?CryptoInterface $_cryptoInstance = null;
    private ?SocialInterface $_socialInstance = null;
    private ?Functions $_functions = null;



    public function __construct(array $sessionState = array()) {
        global $nebuleInstance ,$metrologyStartTime;
        $this->_sessionState = $sessionState;
        $this->_nebuleInstance = $this;
        $nebuleInstance = $this;
        \Nebule\Library\Metrology::log_reopen(self::NEBULE_NAME);
        syslog(LOG_INFO, 'LogT=' . sprintf('%01.6f', microtime(true) - $metrologyStartTime) . ' LogL="info" LogI="1452ed72" LogF="include nebule library" LogM="Loading nebule library"');

        $this->_initialisation();
    }

    public function __toString(): string { return self::NEBULE_NAME; }
    public function __sleep(): array { return self::SESSION_SAVED_VARS; }

    public function __wakeup(): void {
        global $nebuleInstance ,$metrologyStartTime;
        $this->_nebuleInstance = $this;
        $nebuleInstance = $this;
        syslog(LOG_INFO, 'LogT=' . sprintf('%01.6f', microtime(true) - $metrologyStartTime) . ' LogL="info" LogI="2d9358d5" LogF="include nebule library" LogM="Reloading nebule library"');

        $this->_initialisation();
    }

    private function _initialisation(): void {
        $this->_initMetrology();
        $this->_metrologyInstance->addLog('first step init nebule instance', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '64154189');
        $this->_functions = new Functions($this->_nebuleInstance);
        $this->_functions->setEnvironmentLibrary($this->_nebuleInstance);

        $this->_initConfiguration();
        $this->_initRescue();
        $this->_initSession();
        $this->_initCrypto();
        $this->_initIO();
        $this->_initCache();
        $this->_initSocial();
        $this->_initAuthorities();
        $this->_initRecovery();
        $this->_initEntities();
        $this->_initTokenize();
        $this->_initRouter();
        $this->_setEnvironmentInstances();
        $this->_initAllInstances();

        $this->_configurationInstance->setPermitOptionsByLinks(true);
        $this->_configurationInstance->flushCache();

        $this->_getSubordinationEntity();
        $this->_checkWriteableIO();

        $this->_findCurrentObjet();
        $this->_findCurrentEntity();
        $this->_findCurrentGroup();

        $this->_loadingStatus = true;
        $this->_metrologyInstance->addLog('end init nebule instance', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '474676ed');
    }

    private function _initMetrology(): void { $this->_metrologyInstance = new Metrology($this); }
    private function _initConfiguration(): void { $this->_configurationInstance = new Configuration($this); }
    private function _initRescue(): void { $this->_rescueInstance = new Rescue($this); }
    private function _initSession(): void { if ($this->_sessionInstance === null) { $this->_sessionInstance = new Session($this); } }
    private function _initCache(): void { if ($this->_cacheInstance === null) { $this->_cacheInstance = new Cache($this); } }
    private function _initIO(): void { $this->_ioInstance = new io($this); }
    private function _initCrypto(): void { if ($this->_cryptoInstance === null) { $this->_cryptoInstance = new Crypto($this); } }
    private function _initSocial(): void { $this->_socialInstance = new Social($this); }
    private function _initAuthorities(): void { if ($this->_authoritiesInstance === null) { $this->_authoritiesInstance = new Authorities($this); } }
    private function _initRecovery(): void { if ($this->_recoveryInstance === null) { $this->_recoveryInstance = new Recovery($this); } }
    private function _initEntities(): void { $this->_entitiesInstance = new Entities($this); }
    private function _initTokenize(): void { if ($this->_tokenizeInstance === null) { $this->_tokenizeInstance = new Tokenize($this); } }
    private function _initRouter(): void { if ($this->_routerInstance === null) { $this->_routerInstance = new Router($this); } }

    /**
     * Reload all instances in all library components.
     */
    private function _setEnvironmentInstances(): void {
        $this->_metrologyInstance->setEnvironmentLibrary($this);
        $this->_configurationInstance->setEnvironmentLibrary($this);
        $this->_rescueInstance->setEnvironmentLibrary($this);
        $this->_sessionInstance->setEnvironmentLibrary($this);
        $this->_cryptoInstance->setEnvironmentLibrary($this);
        $this->_ioInstance->setEnvironmentLibrary($this);
        $this->_cacheInstance->setEnvironmentLibrary($this);
        $this->_socialInstance->setEnvironmentLibrary($this);
        $this->_authoritiesInstance->setEnvironmentLibrary($this);
        $this->_entitiesInstance->setEnvironmentLibrary($this);
        $this->_recoveryInstance->setEnvironmentLibrary($this);
        $this->_tokenizeInstance->setEnvironmentLibrary($this);
        $this->_routerInstance->setEnvironmentLibrary($this);
    }

    private function _initAllInstances(): void {
        $this->_metrologyInstance->initialisation();
        $this->_configurationInstance->initialisation();
        $this->_rescueInstance->initialisation();
        $this->_sessionInstance->initialisation();
        $this->_cryptoInstance->initialisation();
        $this->_ioInstance->initialisation();
        $this->_cacheInstance->initialisation();
        $this->_socialInstance->initialisation();
        $this->_authoritiesInstance->initialisation();

        // Restaure l'état JSON de session AVANT l'initialisation de Entities,
        // qui sélectionne les entités fantôme et connectée : l'index du cache
        // et les entités déverrouillées doivent être en place pour que cette
        // sélection les retrouve.
        $this->_loadSessionState();

        $this->_entitiesInstance->initialisation();
        $this->_recoveryInstance->initialisation();
        $this->_tokenizeInstance->initialisation();
        $this->_routerInstance->initialisation();
    }

    public function getLoadingStatus(): bool { return $this->_loadingStatus; }
    public function getMetrologyInstance(): ?Metrology { return $this->_metrologyInstance; }
    public function getConfigurationInstance(): ?Configuration { return $this->_configurationInstance; }
    public function getRescueInstance(): ?Rescue { return $this->_rescueInstance; }
    public function getAuthoritiesInstance(): ?Authorities { return $this->_authoritiesInstance; }
    public function getEntitiesInstance(): ?Entities { return $this->_entitiesInstance; }
    public function getRecoveryInstance(): ?Recovery { return $this->_recoveryInstance; }
    public function getCacheInstance(): ?Cache { return $this->_cacheInstance; }
    public function getSessionInstance(): ?Session { return $this->_sessionInstance; }
    public function getTokenizeInstance(): ?Tokenize { return $this->_tokenizeInstance; }
    public function getRouterInstance(): ?Router { return $this->_routerInstance; }
    public function getIoInstance(): ?ioInterface { return $this->_ioInstance; }
    public function getCryptoInstance(): ?CryptoInterface { return $this->_cryptoInstance; }
    public function getSocialInstance(): ?SocialInterface { return $this->_socialInstance; }



    private ?node $_subordinationEntity = null;

    /**
     * Retourne l'entité de subordination si définie.
     * Retourne une chaine vide sinon.
     *
     * @return node|null
     */
    public function getSubordinationEntity(): ?node { return $this->_subordinationEntity; }

    /**
     * Extrait l'entité de subordination des options si présente.
     *
     * Utilise la fonction getOptionFromEnvironment() pour extraire l'option du fichier d'environnement.
     *
     * @return void
     */
    private function _getSubordinationEntity(): void {
        //$this->_subordinationEntity = new Entity($this->_nebuleInstance, (string)Configuration::getOptionFromEnvironmentUntypedStatic('subordinationEntity'));
        $this->_subordinationEntity = new Entity($this->_nebuleInstance, $this->_configurationInstance->getOptionFromEnvironmentAsString('subordinationEntity'));
        $this->_metrologyInstance->addLog('get subordination entity = ' . $this->_subordinationEntity, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '2300b439');
    }

    /**
     * Vérifie que le système d'entrée/sortie par défaut est lecture/écriture.
     * Force les options permitWrite permitWriteObject et permitWriteLink au besoin.
     *
     * @return void
     * @todo ne fonctionne pas correctement mais non bloquant.
     *
     */
    private function _checkWriteableIO(): void {
        if ($this->_ioInstance->getMode() === 'RW') {
            if (!$this->_ioInstance->checkObjectsWrite()) {
                $this->_configurationInstance->lockPermitWriteObject();
            }
            if (!$this->_ioInstance->checkLinksWrite()) {
                $this->_configurationInstance->lockPermitWriteLink();
            }
        } else {
            $this->_configurationInstance->lockPermitWrite();
            $this->_configurationInstance->lockPermitWriteObject();
            $this->_configurationInstance->lockPermitWriteLink();
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitWriteObject')) {
            $this->_metrologyInstance->addLog('objects ro not rw', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '865076e1');
        }
        if (!$this->_configurationInstance->getOptionAsBoolean('permitWriteLink')) {
            $this->_metrologyInstance->addLog('links ro not rw', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f2e738b1');
        }
    }



    /**
     * Object - Calculate NID for data with hash algo.
     * @param string $data
     * @param string $algo
     * @return string
     */
    public function getFromDataNID(string $data, string $algo = ''): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($algo === '') {
            $algo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');
        }
        return $this->_cryptoInstance->hash($data, $algo) . '.' . $algo;
    }

    /**
     * État de la bibliothèque à sauvegarder sur la session PHP au format JSON.
     * Remplace l'ancienne sérialisation de l'instance complète.
     * Contient l'index du cache et l'état de déverrouillage des entités.
     *
     * @return array
     */
    public function getSessionState(): array {
        $state = array(
            'cache' => $this->_cacheInstance->getSessionState(),
            'entities' => array(),
        );
        foreach ($this->_cacheInstance->getEntitiesOnCache() as $eid => $entity) {
            if ($entity instanceof Entity) {
                $state['entities'][$eid] = $entity->getSessionState();
            }
        }
        return $state;
    }

    /**
     * Restaure l'état de la bibliothèque depuis l'état JSON de session.
     * Les valeurs critiques pour la sécurité ne sont pas restaurées :
     * elles sont recalculées systématiquement à l'initialisation.
     *
     * @param array $state
     * @return void
     */
    public function setSessionState(array $state): void {
        if (isset($state['cache']) && is_array($state['cache'])) {
            $this->_cacheInstance->setSessionState($state['cache']);
        }
        if (isset($state['entities']) && is_array($state['entities'])) {
            foreach ($state['entities'] as $eid => $entityState) {
                if (is_string($eid) && is_array($entityState)) {
                    $entity = $this->_cacheInstance->newNodeByType($eid, Cache::TYPE_ENTITY);
                    if ($entity instanceof Entity) {
                        $entity->setSessionState($entityState);
                    }
                }
            }
        }
    }



    private function _getArgCurrentNode(string $reference): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $arg = $this->_functions->getFilterInput($reference, FILTER_FLAG_ENCODE_LOW);
        if ($arg !== '') {
            $this->_metrologyInstance->addLog('user input ' . $reference . '=' . $arg, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '8eb05394');
        }
        return $arg;
    }



    private string $_currentObject = '';
    private ?Node $_currentObjectInstance = null;
    public function getCurrentObjectOID(): string { return $this->_currentObject; }
    public function getCurrentObjectInstance(): ?Node { return $this->_currentObjectInstance; }
    public function setCurrentObjectInstance(Node $nid): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $this->_currentObjectInstance = $nid;
        $this->_currentObject = $nid->getID();
        $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedObject', $this->_currentObject);
        $this->_metrologyInstance->addLog('set current object ' . $this->_currentObject, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '75cb6bf4');
    }
    /**
     * Restaure l'état JSON de session passé au constructeur.
     * Doit être appelé après l'initialisation de toutes les instances et
     * avant la sélection des objets et entités courants.
     *
     * @return void
     */
    private function _loadSessionState(): void {
        if (count($this->_sessionState) === 0) {
            return;
        }
        $this->_metrologyInstance->addLog('restore library state from session',
            Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'de329729');
        $state = $this->_sessionState;
        $this->_sessionState = array();
        $this->setSessionState($state);
    }

    private function _findCurrentObjet(): void {
        $arg = $this->_getArgCurrentNode(References::COMMAND_SELECT_OBJECT);

        if (Node::checkNID($arg, false, true)
            && ($this->getIoInstance()->checkObjectPresent($arg)
                || $this->getIoInstance()->checkLinkPresent($arg)
            )
        ) {
            $this->_currentObject = $arg;
            $this->_currentObjectInstance =$this->_cacheInstance->newNodeByType($arg);
            $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedObject', $arg);
        } else {
            $cache = $this->_sessionInstance->getSessionStoreAsString('nebuleSelectedObject');
            if ($cache !== '') {
                $this->_currentObject = $cache;
                $this->_currentObjectInstance =$this->_cacheInstance->newNodeByType($cache);
            } else {
                $this->_currentObject = $this->_entitiesInstance->getGhostEntityEID();
                $this->_currentObjectInstance =$this->_cacheInstance->newNodeByType($this->_entitiesInstance->getGhostEntityEID());
                $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedObject', $this->_entitiesInstance->getGhostEntityEID());
            }
        }

        $this->_metrologyInstance->addLog('find current object ' . $this->_currentObject, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '7b4f89ef');
        $this->_currentObjectInstance->getMarkProtected();
    }



    private string $_currentEntityID = '';
    private ?Entity $_currentEntityInstance = null;
    public function getCurrentEntityEID(): string { return $this->_currentEntityID; }
    public function getCurrentEntityInstance(): ?Entity { return $this->_currentEntityInstance; }
    public function setCurrentEntityInstance(Entity $entity): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($entity->getIsEntity()) {
            $this->_currentEntityInstance = $entity;
            $this->_currentEntityID = $entity->getID();
            $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedEntity', $this->_currentEntityID);
            $this->_metrologyInstance->addLog('set current entity ' . $this->_currentEntityID, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a63baf64');
        }
    }
    private function _findCurrentEntity(): void {
        $arg = $this->_getArgCurrentNode(References::COMMAND_SELECT_ENTITY);

        $instance = $this->_cacheInstance->newEntity($arg);

        if ($instance->getIsEntity()) {
            $this->_currentEntityID = $arg;
            $this->_currentEntityInstance = $instance;
            $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedEntity', $arg);
        } else {
            $cache = $this->_sessionInstance->getSessionStoreAsString('nebuleSelectedEntity');
            if ($cache !== '') {
                $this->_currentEntityID = $cache;
                $this->_currentEntityInstance = $this->_cacheInstance->newEntity($cache);
            } else
            {
                $this->_currentEntityID = '0';
                $this->_currentEntityInstance = $this->_cacheInstance->newEntity('0');
                $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedEntity', $this->_currentEntityID);
            }
        }

        $this->_metrologyInstance->addLog('find current entity ' . $this->_currentEntityID, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'adca3827');
    }



    private string $_currentGroupID = '';
    private ?Group $_currentGroupInstance = null;
    public function getCurrentGroupOID(): string { return $this->_currentGroupID; }
    public function getCurrentGroupInstance(): ?Group { return $this->_currentGroupInstance; }
    private function _findCurrentGroup(): void {
        $arg = $this->_getArgCurrentNode(References::COMMAND_SELECT_GROUP);

        if (Node::checkNID($arg, false, true)
            && ($this->getIoInstance()->checkObjectPresent($arg)
                || $this->getIoInstance()->checkLinkPresent($arg)
                || $arg === '0'
            )
        ) {
            $this->_currentGroupID = $arg;
            $this->_currentGroupInstance = $this->_cacheInstance->newGroup($arg);
            $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedGroup', $arg);
        } else {
            $cache = $this->_sessionInstance->getSessionStoreAsString('nebuleSelectedGroup');
            if ($cache !== '') {
                $this->_currentGroupID = $cache;
                $this->_currentGroupInstance = $this->_cacheInstance->newGroup($cache);
            } else
            {
                $this->_currentGroupID = '0';
                $this->_currentGroupInstance = $this->_cacheInstance->newGroup('0');
                $this->_sessionInstance->setSessionStoreAsString('nebuleSelectedGroup', $this->_currentGroupID);
            }
        }

        $this->_metrologyInstance->addLog('find current group ' . $this->_currentGroupID, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'adca3827');
    }



    private string $_currentConversationID = '';
    public function getCurrentConversationOID(): string { return $this->_currentConversationID; } // FIXME remove



    private ?Currency $_currentCurrencyInstance = null;
    public function getCurrentCurrencyInstance(): ?Currency { return $this->_currentCurrencyInstance; } // FIXME remove



    private ?TokenPool $_currentTokenPoolInstance = null;
    public function getCurrentTokenPoolInstance(): ?TokenPool { return $this->_currentTokenPoolInstance; } // FIXME remove



    /**
     * Calculate the usability level of entities.
     *
     * @return integer
     */
    public function checkInstances(): int
    {
        if (!$this->_authoritiesInstance->getPuppetmasterInstance() instanceof \Nebule\Library\Entity) {
            return 1;
        }
        if ($this->_authoritiesInstance->getPuppetmasterEID() === '0') {
            return 2;
        }
        if ($this->_authoritiesInstance->getPuppetmasterEID() !== $this->_configurationInstance->getOptionUntyped('puppetmaster')) {
            return 3;
        }

        if (count($this->_authoritiesInstance->getSecurityAuthoritiesInstance()) === 0) {
            return 11;
        }
        foreach ($this->_authoritiesInstance->getSecurityAuthoritiesInstance() as $instance)  {
            if (!$instance instanceof \Nebule\Library\Entity) {
                return 12;
            }
            if ($instance->getID() === '0') {
                return 13;
            }
        }

        if (count($this->_authoritiesInstance->getCodeAuthoritiesInstance()) === 0) {
            return 21;
        }
        foreach ($this->_authoritiesInstance->getCodeAuthoritiesInstance() as $instance)  {
            if (!$instance instanceof \Nebule\Library\Entity) {
                return 22;
            }
            if ($instance->getID() === '0') {
                return 23;
            }
        }

        if (count($this->_authoritiesInstance->getDirectoryAuthoritiesInstance()) === 0) {
            return 31;
        }
        foreach ($this->_authoritiesInstance->getDirectoryAuthoritiesInstance() as $instance)  {
            if (!$instance instanceof \Nebule\Library\Entity) {
                return 32;
            }
            if ($instance->getID() === '0') {
                return 33;
            }
        }

        if (count($this->_authoritiesInstance->getTimeAuthoritiesInstance()) === 0) {
            return 41;
        }
        foreach ($this->_authoritiesInstance->getTimeAuthoritiesInstance() as $instance)  {
            if (!$instance instanceof \Nebule\Library\Entity) {
                return 42;
            }
            if ($instance->getID() === '0') {
                return 43;
            }
        }

        if (!$this->_entitiesInstance->getServerEntityInstance() instanceof \Nebule\Library\Entity) {
            return 51;
        }
        if ($this->_entitiesInstance->getServerEntityEID() === '0') {
            return 52;
        }

        if (!$this->_entitiesInstance->getDefaultEntityInstance() instanceof \Nebule\Library\Entity) {
            return 61;
        }
        if ($this->_entitiesInstance->getDefaultEntityInstance()->getID() === '0') {
            return 62;
        }

        if (!$this->_entitiesInstance->getGhostEntityInstance() instanceof \Nebule\Library\Entity) {
            return 71;
        }
        if ($this->_entitiesInstance->getGhostEntityInstance()->getID() === '0') {
            return 72;
        }

        return 128;
    }


    /**
     * Recherche des liens par rapport à une référence qui est le type d'objet.
     * La recherche se fait dans les liens de l'objet type.
     * Cette recherche est utilisée pour retrouver les groupes et assimilés.
     *
     * @param string $type
     * @param string $context
     * @param string $socialClass
     * @param array  $socialListID
     * @return array:Link
     */
    public function getListLinksByType(string $type, string $context = '', string $socialClass = '', array $socialListID = array()): array {
        if (! Node::checkNID($type)) {
            $type = $this->getFromDataNID($type, References::REFERENCE_CRYPTO_HASH_ALGORITHM);
        }
        if ($type === '0' || $type === '') {
            return array();
        }

        $instance = $this->_cacheInstance->newNode($type);
        $this->_socialInstance->setList($socialListID, $socialClass);
        $result = $instance->getLinksOnFields(
            '',
            '',
            'l',
            '',
            $type,
            References::RID_OBJECT_TYPE,
            $context,
            $socialClass,
        );

        $this->_socialInstance->arraySocialFilter($result, $socialClass);
        $this->_socialInstance->unsetList($socialClass);

        return $result;
    }

    /**
     * Recherche des ID d'objets par rapport à une référence qui est le type d'objet.
     * $entity Permet de ne sélectionner que les liens générés par une entité.
     *
     * @param string $type
     * @param string $context
     * @param string $socialClass
     * @param array  $socialListID
     * @return array:Link
     */
    public function getListIdByType(string $type = '', string $context = '', string $socialClass = '', array $socialListID = array()): array {
        $result = $this->getListLinksByType($type, $context, $socialClass, $socialListID);

        // Extrait les ID.
        foreach ($result as $i => $l) {
            $result[$i] = $l->getParsed()['bl/rl/nid1'];
        }

        // retourne le résultat.
        return $result;
    }

    /**
     * Extrait la liste des liens définissant les groupes d'objets.
     * $entity Permet de ne sélectionner que les groupes générés par une entité.
     *
     * @param string $context
     * @param string $socialClass
     * @param array  $socialListID
     * @return array:Link
     */
    public function getListGroupsLinks(string $context = '', string $socialClass = '', array $socialListID = array()): array {
        return $this->getListLinksByType(References::REFERENCE_NEBULE_OBJET_GROUPE, $context, $socialClass, $socialListID);
    }

    /**
     * Extrait la liste des ID des groupes d'objets.
     * $entity Permet de ne sélectionner que les groupes générés par une entité.
     *
     * @param string $context
     * @param string $socialClass
     * @param array  $socialListID
     * @return array
     */
    public function getListGroupsID(string $context = '', string $socialClass = '', array $socialListID = array()): array {
        return $this->getListIdByType(References::REFERENCE_NEBULE_OBJET_GROUPE, $context, $socialClass, $socialListID);
    }



    public function getHaveInput(string $name): bool {
        if ($name === '') {
            return false;
        }
        $this->_metrologyInstance->addLog('get input=' . $name, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '92c42c34');
        return filter_has_var(INPUT_GET, $name) || filter_has_var(INPUT_POST, $name);
    }



    /**
     * Extrait l'argument pour continuer un affichage en ligne à partir d'un objet particulier.
     * Retourne tout type de chaine de texte nécessaire à l'affichage
     * ou une chaine vide si pas d'argument valable trouvé.
     * TODO to remove
     * @return string
     */
    public function getDisplayNextObject_obsolete(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $arg = $this->_functions->getFilterInput(Displays::COMMAND_NEXT, FILTER_FLAG_ENCODE_LOW);
        if (Node::checkNID($arg)) {
            return $arg;
        }
        return '';
    }

    public function getNodeIsRID(Node $node): bool { return $this->getIsRID($node->getID()); }
    public function getIsRID(string $nid): bool {
        if (!Node::checkNID($nid)) {
            return false;
        }
        return str_contains($nid, '.none');
    }

    public function runApplication(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_routerInstance->router();
    }
}
