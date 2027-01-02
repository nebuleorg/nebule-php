<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * ------------------------------------------------------------------------------------------
 * Object class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *          To open a node as an object, create instance with:
 *          - nebule instance;
 *          - valid node ID.
 *          To create a new object with specific content, create an instance with:
 *          - nebule instance;
 *          - node ID = '0'
 *          - call setContent() with data of the object.
 *          Don't forget to call write() if you want a persistant object on database /o.
 *          On error, return an instance with ID = '0'.
 * ------------------------------------------------------------------------------------------
 */
class Node extends Functions implements nodeInterface {
    public const string DEFAULT_ICON_RID = '6e6562756c652f6f626a657400000000000000000000000000000000000000000000.none.272';
    public const array REFERENCED_SEARCH_SOCIAL_CLASSES = array('authority', 'myself', 'all');

    public const array SESSION_SAVED_VARS = array(
            '_id',
            '_fullName',
            '_cachePropertyLink',
            '_cachePropertiesLinks',
            '_cachePropertyID',
            '_cachePropertiesID',
            '_cacheProperty',
            '_cacheProperties',
            '_cacheMarkDanger',
            '_cacheMarkWarning',
            '_cacheMarkProtected',
            '_idProtected',
            '_idUnprotected',
            '_idProtectedKey',
            '_idUnprotectedKey',
            '_idSuiteSymmetric',
            '_idSuiteAsymmetric',
            '_idSignerProtected',
            '_markProtectedChecked',
            '_usedUpdate',
            '_isEntity',
            '_isGroup',
            '_isConversation',
            '_isCurrency',
            '_isTokenPool',
            '_isToken',
            '_isWallet',
    );

    protected bool $_permitBuffer = false;
    protected string $_id = '0';
    protected string $_fullName = '';
    protected array $_cachePropertyLink = array();
    protected array $_cachePropertiesLinks = array();
    protected array $_cachePropertyID = array();
    protected array $_cachePropertiesID = array();
    protected array $_cacheProperty = array();
    protected array $_cacheProperties = array();
    protected bool $_cacheMarkDanger = false;
    protected bool $_cacheMarkWarning = false;
    protected bool $_cacheMarkProtected = false;
    protected string $_idProtected = '0';
    protected string $_idUnprotected = '0';
    protected string $_idProtectedKey = '0';
    protected string $_idUnprotectedKey = '0';
    protected string $_idSuiteSymmetric = '0';
    protected string $_idSuiteAsymmetric = '0';
    protected string $_idSignerProtected = '0';
    protected bool $_markProtectedChecked = false;
    protected ?string $_data = null;
    protected bool $_haveData = false;
    protected string $_code = '';
    protected bool $_haveCode = false;
    protected array $_usedUpdate = array();
    protected bool $_isNew = false;

    /**
     * Create an instance of a node or derivative.
     * Always give a valid nebule instance.
     * For a new node, set $id as '0' or 'new'. This is mandatory to add data (or other) after with dedicated function.
     * If $id is invalid, the instance returns getID = '0', even if new but not initialized.
     *
     * @param nebule $nebuleInstance
     * @param string $nid
     */
    public function __construct(nebule $nebuleInstance, string $nid) {
        parent::__construct($nebuleInstance);
        $this->setEnvironmentLibrary($nebuleInstance);

        $id = strtolower(trim($nid));
        if (self::checkNID($id, false, false)
        ) {
            $this->_id = $id;
            $this->_metrologyInstance->addLog('new instance ' . get_class($this) . ' nid=' . $id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '7fb8f6e3');
        } else {
            $this->_id = '0';
            $this->_isNew = true;
            $this->_metrologyInstance->addLog('instance for new ' . get_class($this), Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a16c2373');
        }

        $this->initialisation();
    }

    public function __toString(): string { return $this->_id; }

    public function __sleep(): array { return $this::SESSION_SAVED_VARS; }

    public function __wakeup() {
        //global $nebuleInstance;
        //$this->_nebuleInstance = $nebuleInstance;
        //$this->setEnvironmentLibrary($nebuleInstance);
        //$this->_initialisation();
    }

    /**
     * Local initialisation for a node or derivatives.
     * Called by function initialisation() but only one time, the first time.
     *
     * @return void
     */
    protected function _initialisation(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_permitBuffer = $this->_configurationInstance->getOptionAsBoolean('permitBufferIO');
    }

    /**
     * On a new node (ID='0'), add content and recalculate ID.
     * Remember to write with write().
     *
     * @param string $data
     * @return bool
     */
    public function setContent(string &$data): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_isNew
                || $this->_id !== '0'
                || $data === ''
                || $this->_haveData
                || get_class($this) !== 'Nebule\Library\Node'
        ) {
            return false;
        }

        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject'))) {
            $this->_metrologyInstance->addLog('Create object no authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, '83a27d1e');
            $this->_id = '0';
            return false;
        }

        $this->_id = $this->_nebuleInstance->getFromDataNID($data);
        $this->_data = $data;
        $this->_haveData = true;
        return true;
    }

    public function setWriteContent(string &$data, bool $protect = false, bool $obfuscated = false): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->setContent($data)) {
            return false;
        }

        if ($protect) {
            $this->setProtected($obfuscated);
        } else {
            $this->write();
        }

        return true;
    }

    /**
     * Retourne l'ID de l'objet.
     *
     * @return string
     */
    public function getID(): string { return $this->_id; }

    /**
     * Object - Verify name structure of the node: hash.algo.size
     * There's a specific treatment for NID empty or '0'.
     *
     * @param string $nid
     * @param bool   $permitNull permit NID=''
     * @param bool   $permitZero permit NID='0'
     * @return boolean
     */
    public static function checkNID(string &$nid, bool $permitNull = false, bool $permitZero = false): bool {
        // Maybe empty or zero in some case.
        if ($permitNull && $nid === '') {
            return true;
        }
        if ($nid === '') {
            return false;
        }
        if ($permitZero && $nid === '0') {
            return true;
        }
        if ($nid === '0') {
            return false;
        }

        $hash = strtok($nid, '.');
        if ($hash === false) {
            return false;
        }
        $algo = strtok('.');
        if ($algo === false) {
            return false;
        }
        $size = strtok('.');
        if ($size === false) {
            return false;
        }

        // Check item overflow
        if (strtok('.') !== false) {
            return false;
        }

        if ($algo === 'none' || $algo === 'string') {
            $minSize = BlocLink::NID_MIN_NONE_SIZE;
        } else {
            $minSize = BlocLink::NID_MIN_HASH_SIZE;
        }

        // Check hash value. Hash size = (size value / 4) .
        if ((strlen($hash) * 4) < $minSize) {
            return false;
        }
        if ((strlen($hash) * 4) > BlocLink::NID_MAX_HASH_SIZE) {
            return false;
        }
        if (!ctype_xdigit($hash)) {
            return false;
        }

        // Check algo value.
        if (strlen($algo) < BlocLink::NID_MIN_ALGO_SIZE) {
            return false;
        }
        if (strlen($algo) > BlocLink::NID_MAX_ALGO_SIZE) {
            return false;
        }
        if (!ctype_alnum($algo)) {
            return false;
        }

        // Check size value.
        if (!ctype_digit($size)) {
            return false; // Check content before!
        }
        if ((int)$size < $minSize) {
            return false;
        }
        if ((int)$size > BlocLink::NID_MAX_HASH_SIZE) {
            return false;
        }
        if ((strlen($hash) * 4) !== (int)$size) {
            return false;
        }

        return true;
    }

    /**
     * Object - Verify name structure of the virtual node: hash.algo.size
     * The part 'algo.size' is fixed.
     * There's a specific treatment for NID empty or '0'.
     *
     * @param string $nid
     * @param bool   $permitNull permit NID=''
     * @param bool   $permitZero permit NID='0'
     * @return boolean
     */
    public static function checkVirtualNID(string &$nid, bool $permitNull = false, bool $permitZero = false): bool {
        // May be empty or zero in some case.
        if ($permitNull && $nid === '') {
            return true;
        }
        if ($nid === '') {
            return false;
        }
        if ($permitZero && $nid === '0') {
            return true;
        }
        if ($nid === '0') {
            return false;
        }

        $hash = strtok($nid, '.');
        if ($hash === false) {
            return false;
        }
        $algo = strtok('.');
        if ($algo === false) {
            return false;
        }
        $size = strtok('.');
        if ($size === false) {
            return false;
        }

        // Check item overflow
        if (strtok('.') !== false) {
            return false;
        }

        if ($algo === 'none' || $algo === 'string') {
            $minSize = BlocLink::NID_MIN_NONE_SIZE;
        } else {
            $minSize = BlocLink::NID_MIN_HASH_SIZE;
        }

        // Check hash value. Hash size = (size value / 4) .
        if ((strlen($hash) * 4) < $minSize) {
            return false;
        }
        if ((strlen($hash) * 4) > BlocLink::NID_MAX_HASH_SIZE) {
            return false;
        }
        if (!ctype_xdigit($hash)) {
            return false;
        }

        // Check algo value.
        if (strlen($algo) < BlocLink::NID_MIN_ALGO_SIZE) {
            return false;
        }
        if (strlen($algo) > BlocLink::NID_MAX_ALGO_SIZE) {
            return false;
        }
        if (!ctype_alnum($algo)) {
            return false;
        }

        // Check size value.
        if (!ctype_digit($size)) {
            return false; // Check content before!
        }
        if ((int)$size < $minSize) {
            return false;
        }
        if ((int)$size > BlocLink::NID_MAX_HASH_SIZE) {
            return false;
        }
        if ((strlen($hash) * 4) !== (int)$size) {
            return false;
        }

        // FIXME reduce the code with this limites
        if (strlen($nid) !== ((References::VIRTUAL_NODE_SIZE * 2) + strlen('.none.' . (References::VIRTUAL_NODE_SIZE * 8)))) {
            return false;
        }
        if (substr($nid, References::VIRTUAL_NODE_SIZE * 2) !== '.none.' . (References::VIRTUAL_NODE_SIZE * 8)) {
            return false;
        }

        return true;
    }

    /**
     * Retourne la couleur primaire de l'objet.
     *
     * @return string
     */
    public function getPrimaryColor(): string { return substr($this->_id . '000000', 0, 6); }

    /**
     * Retourne l'algorithme de hash.
     *
     * @return string
     * TODO
     */
    public function getHashAlgo(): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $algo = $this->getProperty(References::REFERENCE_NEBULE_OBJET_HASH, 'all');
        $this->_metrologyInstance->addLog('Object ' . $this->_id . ' hash = ' . $algo, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '09c0ab8c');

        if ($algo !== '') {
            return $algo;
        }
        return '';
    }

    public function checkPresent(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id === '0') {
            return false;
        }

        // Si l'objet est protégé, l'ancre OID est sans contenu : teste la présence de l'objet chiffré.
        if ($this->_getMarkProtected()
            && $this->_idProtected !== '0'
        ) {
            $result = $this->_nebuleInstance->getIoInstance()->checkObjectPresent($this->_idProtected);
        } else {
            $result = $this->_nebuleInstance->getIoInstance()->checkObjectPresent($this->_id);
        }
        return $result;
    }

    public function checkObjectHaveLinks(): bool { return $this->_ioInstance->checkLinkPresent($this->_id); }

    /**
     * Faire une recherche de liens type 'l' en fonction de l'objet méta.
     * Typiquement utilisé pour une recherche de propriétés d'un objet.
     * Fait une recherche sur de multiples algorithmes de hash au besoin.
     *
     * @param array  $links
     * @param string $nid3
     * @param string $socialClass
     * @param string $context
     */
    private function _getLinksByNID3(array &$links, string $nid3, string $socialClass = '', string $context = '', bool $restricted = false): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $this->_id,
                'bl/rl/nid3' => $nid3,
                'bl/rl/nid4' => $context,
        );
        if ($restricted) {
            $this->getLinksRestricted($links, $filter, $socialClass, false);
        } else {
            $this->getLinks($links, $filter, $socialClass, false);
        }
    }

    /**
     * Lit une propriété de l'objet nebule dans ses liens.
     * Retourne la liste des liens définissants la propriété.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @return array
     */
    public function getPropertiesLinks(string $type, string $socialClass = '', string $context = '', bool $restricted = false): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return array();
        }

        if (!self::checkNID($type)) {
            $type = $this->_nebuleInstance->getFromDataNID($type);
        }

        $links = array();
        $this->_getLinksByNID3($links, $type, $socialClass, $context, $restricted);

        if (count($links) === 0) {
            return array();
        }

        // Trie la liste, pour les liens venants de plusieurs objets.
        /*$date = array();
        foreach ($links as $k => $r)
            $date[$k] = $r->getDate();
        array_multisort($date, SORT_ASC, SORT_STRING, $links);*/

        $sortedLinks = array();
        foreach ($links as $r) {
            $date = $r->getDate();
            if (isset($sortedLinks[$date])) {
                $date .= bin2hex($this->_cryptoInstance->getRandom(4, Crypto::RANDOM_PSEUDO));
            }
            $sortedLinks[$date] = $r;
        }
        unset($links);

        ksort($sortedLinks, SORT_STRING);

        return $sortedLinks;
    }

    /**
     * Lit une propriété de l'objet nebule dans ses liens.
     * Retourne le lien unique définissant la propriété.
     * Retourne une chaine vide si pas de lien de propriété trouvé.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @param bool   $restricted
     * @return linkInterface|null
     */
    public function getPropertyLink(string $type, string $socialClass = '', string $context = '', bool $restricted = false): ?linkInterface {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return null;
        }

        $links = $this->getPropertiesLinks($type, $socialClass, $context, $restricted);

        if (count($links) === 0) {
            return null;
        }
        $link = end($links);
        if (!$link) {
            return null;
        }
        return $link;
    }

    /**
     * Lit une propriété de l'objet nebule dans ses liens.
     * Retourne une chaine de texte de _une seule_ ligne, ou une chaine vide si problème.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @return string
     */
    public function getPropertyID(string $type, string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return '';
        }

        $link = $this->getPropertyLink($type, $socialClass, $context);

        if (!$link instanceof \Nebule\Library\LinkRegister) {
            return '';
        }

        // Extrait l'ID de l'objet de propriété.
        $property = $link->getParsed()['bl/rl/nid2'];
        unset($link);

        return $property;
    }

    /**
     * Lit les propriétés de l'objet nebule dans ses liens.
     * Retourne un tableau de chaines de texte de une seule ligne, ou un tableau de une chaine vide si problème.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @return array
     */
    public function getPropertiesID(string $type, string $socialClass = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return array();
        }

        if (!self::checkNID($type)) {
            $type = $this->_nebuleInstance->getFromDataNID($type);
        }

        $properties = array();

        $list = array();
        $this->_getLinksByNID3($list, $type, $socialClass, $context);

        if (count($list) === 0) {
            return array();
        }

        // Extrait les ID des objets de propriété.
        foreach ($list as $i => $l) {
            $properties[$i] = $l->getParsed()['bl/rl/nid2'];
        }
        unset($list);

        return $properties;
    }

    /**
     * Lit une propriété de l'objet nebule dans ses liens.
     * Retourne une chaine de texte de _une seule_ ligne, ou une chaine vide si problème.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @param bool   $restricted
     * @return string
     */
    public function getProperty(string $type, string $socialClass = '', string $context = '', bool $restricted = false): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return '';
        }

        $link = $this->getPropertyLink($type, $socialClass, $context, $restricted);

        $property = '';
        if ($link !== null && $link instanceof \Nebule\Library\LinkRegister) {
            $property = $this->_readOneLineOtherObject($link->getParsed()['bl/rl/nid2']);
        }

        $this->_nebuleInstance->getMetrologyInstance()->addLog('property name=' . $type . ' value=' . $property, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '535b1337');
        return $property;
    }

    /**
     * Lit les propriétés de l'objet nebule dans ses liens.
     * Retourne un tableau de chaines de texte d'une seule ligne, ou un tableau d'une chaine vide si problème.
     *
     * @param string $type
     * @param string $socialClass
     * @param string $context
     * @return array
     */
    public function getProperties(string $type, string $socialClass = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($type === '') {
            return array();
        }

        if (!self::checkNID($type)) {
            $type = $this->_nebuleInstance->getFromDataNID($type);
        }

        $properties = array();

        $links = array();
        $this->_getLinksByNID3($links, $type, $socialClass, $context);

        foreach ($links as $i => $l) {
            $p = $this->_readOneLineOtherObject($l->getParsed()['bl/rl/nid2']);
            $properties[$i] = $p;
            $this->_nebuleInstance->getMetrologyInstance()->addLog('list property name=' . $type . ' value=' . $p, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '3bbb0aa7');
        }
        return $properties;
    }

    /**
     * Get if the node has a specific property.
     * If the property is not an NID, calculate the NID of the property to find on links.
     *
     * @param string $type
     * @param string $property
     * @param string $socialClass
     * @param string $context
     * @return boolean
     */
    public function getHaveProperty(string $type, string $property, string $socialClass = 'myself', string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!self::checkNID($property)) {
            $property = $this->_nebuleInstance->getFromDataNID($property);
        }
        if (!self::checkNID($type)) {
            $type = $this->_nebuleInstance->getFromDataNID($type);
        }
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $this->_id,
                'bl/rl/nid2' => $property,
                'bl/rl/nid3' => $type,
        );
        if ($context !== '') {
            $filter['bl/rl/nid4'] = $context;
        }
        $links = array();
        $this->getLinks($links, $filter, $socialClass, false);

        return count($links) !== 0;
    }

    /**
     * Lit si l'objet a une propriété particulière.
     *
     * @param string $type
     * @param string $propertyID
     * @param string $socialClass
     * @param string $context
     * @return boolean
     */
    public function getHavePropertyID(string $type, string $propertyID, string $socialClass = 'myself', string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $list = $this->getPropertiesID($type, $socialClass, $context);

        if (in_array($propertyID, $list, true)) {
            return true;
        }

        return false;
    }

    /**
     * Recherche les ID des entités qui ont signé une propriété de l'objet.
     * Si la propriété est vide, retourne les signataires de toute propriété.
     *
     * @param string $type
     * @param string $context
     * @return array:string
     */
    public function getPropertySigners(string $type = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $signers = array();

        // Si le type de l'objet est précisé, le converti en ID.
        if ($type !== '') {
            $type = $this->_nebuleInstance->getFromDataNID($type, References::REFERENCE_CRYPTO_HASH_ALGORITHM);
        }

        // Extraction des entités signataires.
        $links = $this->getPropertiesLinks(References::REFERENCE_NEBULE_OBJET_TYPE, 'all', $context);

        foreach ($links as $link) {
            if ($type === '' || $link->getParsed()['bl/rl/nid2'] === $type) {
                $signers[$link->getParsed()['bs/rs1/eid']] = $link->getParsed()['bs/rs1/eid'];
            }
        }
        unset($links);

        return $signers;
    }

    /**
     * Recherche une propriété de l'objet est signée par une entité.
     * Si la propriété est vide, vérifie pour toute propriété.
     *
     * @param string $entity
     * @param string $type
     * @param string $context
     * @return boolean
     */
    public function getPropertySignedBy(string $entity, string $type = '', string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si le type de l'objet est précisé, le converti en ID.
        if ($type !== '') {
            $type = $this->_nebuleInstance->getFromDataNID($type, References::REFERENCE_CRYPTO_HASH_ALGORITHM);
        }

        // extrait l'ID de l'entité si c'est un objet.
        if (is_a($entity, 'Nebule\Library\Node')) {
            $entity = $entity->getID();
        }

        // Extraction des entités signataires.
        $links = $this->getPropertiesLinks(References::REFERENCE_NEBULE_OBJET_TYPE, 'all', $context);

        foreach ($links as $link) {
            if ($type === ''
                    || $link->getParsed()['bl/rl/nid2'] === $type
            ) {
                if ($link->getParsed()['bs/rs1/eid'] === $entity) {
                    return true;
                }
            }
        }
        unset($links);

        return false;
    }

    /**
     * Write a property to an object depending to the type of property.
     * TODO protection et vidage cache
     *
     * @param string  $type
     * @param string  $property
     * @param boolean $protect
     * @param boolean $obfuscated
     * @param array   $signer
     * @param string  $context
     * @return boolean
     */
    public function setProperty(string $type, string $property, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }
        // TODO exit if ask protected but not authorized.

        if ($type === ''
                || $property === ''
            //|| $protect // TODO
        ) {
            return false;
        }

        $privateKey = '';
        $password = '';
        if (count($signer) !== 0) {
            $signerInstance = $signer['eid'];
            if (isset($signer['key'])) {
                $privateKey = $signer['key'];
            }
            if (isset($signer['pwd'])) {
                $password = $signer['pwd'];
            }
        } else {
            $signerInstance = $this->_entitiesInstance->getGhostEntityInstance();
        }

        $propertyOID = $this->_nebuleInstance->getFromDataNID($property);
        $this->_ioInstance->setObject($propertyOID, $property);

        $propertyRID = $this->_nebuleInstance->getFromDataNID($type);
        $link = 'l>' . $this->_id . '>' . $propertyOID . '>' . $propertyRID;
        if ($context !== '') {
            $link .= '>' . $context;
        }
        if ($obfuscated) {
            // Dissimulation : la marque 'c' est signée du fantôme, cf LSD.
            // Un signataire personnalisé n'est pas dissimulable.
            if (count($signer) !== 0) {
                return false;
            }
            if (!$this->addLink($link, true)) {
                return false;
            }
        } else {
            $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
            $newBlockLink->addLink($link);
            $newBlockLink->signwrite($signerInstance, '', $privateKey, $password);
        }

        // Supprime le résultat dans le cache.
        /*		if ( isset($this->_cacheProperty[$type]) )
		{
			foreach ( $this->_cacheProperty[$type] as $i => $v )
			{
				unset($this->_cacheProperty[$type][$i]);
			}
		}
		if ( isset($this->_cacheProperties[$type]) )
		{
			foreach ( $this->_cacheProperties[$type] as $i => $v )
			{
				unset($this->_cacheProperties[$type][$i]);
			}
		}*/
        // TODO ------------------------------------------------------------------------------- A revoir...
        $this->_cacheProperty = array();
        $this->_cacheProperties = array();

        return true;
    }

    public function getTypeID(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getPropertyID(References::REFERENCE_NEBULE_OBJET_TYPE, $socialClass, $context);
    }

    public function getType(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_TYPE, $socialClass, $context);
    }

    public function setType(string $type, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_TYPE, $type, $protect, $obfuscated, $signer, $context);
    }

    public function getSize(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return filter_var($this->getProperty(References::REFERENCE_NEBULE_OBJET_TAILLE, $socialClass, $context), FILTER_SANITIZE_NUMBER_INT);
    }

    public function getHomomorpheFingerprint(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_HOMOMORPHE, $socialClass, $context);
    }

    public function getDate(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_DATE, $socialClass, $context);
    }

    public function getName(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $name = $this->getProperty(References::REFERENCE_NEBULE_OBJET_NOM, $socialClass, $context);
        if ($name === '') {
            $name = $this->_id;
        }
        return $name;
    }

    public function setName(string $name, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_NOM, $name, $protect, $obfuscated, $signer, $context);
    }

    public function getPrefixName(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_PREFIX, $socialClass, $context);
    }

    public function setPrefixName(string $prefix, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_PREFIX, $prefix, $protect, $obfuscated, $signer, $context);
    }

    public function getSuffixName(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX, $socialClass, $context);
    }

    public function setSuffixName(string $suffix, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX, $suffix, $protect, $obfuscated, $signer, $context);
    }

    public function getFirstname(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_PRENOM, $socialClass, $context);
    }

    public function setFirstname(string $firstname, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_SUFFIX, $firstname, $protect, $obfuscated, $signer, $context);
    }

    public function getSurname(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_SURNOM, $socialClass, $context);
    }

    public function setSurname(string $surname, bool $protect = false, bool $obfuscated = false, array $signer = array(), string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_SURNOM, $surname, $protect, $obfuscated, $signer, $context);
    }

    public function getFullName(string $socialClass = 'self', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (isset($this->_fullName)
                && trim($this->_fullName) !== ''
        ) {
            return $this->_fullName;
        }

        $full_name = $this->getName($socialClass, $context);

        $prefix = $this->getPrefixName($socialClass, $context);
        if ($prefix !== '') {
            $full_name = $prefix . '/' . $full_name;
        }

        $suffix = $this->getSuffixName($socialClass, $context);
        if ($suffix !== '') {
            $full_name .= '.' . $suffix;
        }

        $firstname = $this->getFirstname($socialClass, $context);
        if ($firstname !== '') {
            $full_name = $firstname . ' ' . $full_name;
        }

        $surname = $this->getSurname($socialClass, $context);
        if ($surname !== '') {
            $full_name .= ' ' . $surname;
        }

        $this->_fullName = $full_name;
        return $full_name;
    }

    public function getLocations(string $socialClass = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperties(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass, $context);
    }

    public function getLocation(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass, $context);
    }

    public function setLocation(string $localisation, string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->setProperty(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $localisation, false, false, array(), $context);
    }


    protected bool $_isEntity = false;

    /**
     * Check a node if it can be a valid entity:
     *  - NID not null;
     *  - have local links;
     *  - if $mustHaveContent, check if OID have content;
     *  - if $mustHaveContent, check if content of OID has a beginning of public cryptographique key;
     *  - if $type is PEM mimetype, check if we have a valid link to this type (try to find if entity node don't have link).
     *
     * @param string $socialClass
     * @param bool   $mustHaveContent
     * @param string $type
     * @return bool
     */
    public function getIsEntity(string $socialClass = 'self', bool $mustHaveContent = true, string $type = References::REFERENCE_OBJECT_ENTITY): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_isEntity) {
            return true;
        }

        if ($this->_id === '0') {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('nul nid', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'ff1d7167');
            return false;
        }

        if (!$this->checkObjectHaveLinks()) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('do not have link', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '9786e672');
            return false;
        }

        if ($mustHaveContent && !$this->checkPresent()) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('do not have content', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '983d3318');
            return false;
        }

        if ($mustHaveContent && !Entity::contentIsPublicKey($this->readOneLineAsText(Entity::ENTITY_MAX_SIZE))) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('do not have header', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '0bd80061');
            return false;
        }

        if ($type === References::REFERENCE_OBJECT_ENTITY) {
            $refEntityID = $this->getNidFromData($type);
            $this->_isEntity = $this->getHavePropertyID(References::RID_OBJECT_TYPE, $refEntityID, $socialClass);
        } else {
            $this->_isEntity = true;
        }

        return $this->_isEntity;
    }


    protected bool $_isGroup = false;

    public function getIsGroup(string $socialClass = 'myself', string $context = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_isGroup) {
            return true;
        }
        $this->_isGroup = $this->getHaveProperty(References::RID_OBJECT_TYPE, References::RID_OBJECT_GROUP, $socialClass, $context);
        return $this->_isGroup;
    }

    public function getListIsMemberOnGroupLinks(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_id,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass);

        foreach ($links as $i => $link) {
            if ($link->getParsed()['bl/rl/nid1'] !== $link->getParsed()['bl/rl/nid3']) {
                unset($links[$i]);
            }
        }

        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newGroup($link->getParsed()['bl/rl/nid1']);
            if (!$instance->getIsGroup('all')) {
                unset($links[$i]);
            }
        }

        return $links;
    }

    public function getListIsMemberOnGroupID(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_id,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass);

        // Tri sur les appartenances aux groupes ou équivalent.
        foreach ($links as $i => $link) {
            if ($link->getParsed()['bl/rl/nid1'] !== $link->getParsed()['bl/rl/nid3']) {
                unset($links[$i]);
            }
        }

        // Tri les objets de type groupe.
        $list = array();
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newGroup($link->getParsed()['bl/rl/nid1']);
            if ($instance->getIsGroup('all')) {
                $list[$link->getParsed()['bl/rl/nid1']] = $link->getParsed()['bl/rl/nid1'];
            }
        }

        return $list;
    }


    protected bool $_isConversation = false;

    public function getIsConversation(string $socialClass = 'myself'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_isConversation) {
            return true;
        }

        $this->_isConversation = $this->getHaveProperty(References::REFERENCE_NEBULE_OBJET_TYPE, References::REFERENCE_NEBULE_OBJET_CONVERSATION, $socialClass);

        return $this->_isConversation;
    }

    public function getListIsMemberOnConversationLinks(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_id,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass);

        // Tri sur les appartenances aux groupes ou équivalent.
        foreach ($links as $i => $link) {
            if ($link->getParsed()['bl/rl/nid1'] !== $link->getParsed()['bl/rl/nid3']) {
                unset($links[$i]);
            }
        }

        // Tri les objets de type groupe.
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid1'], \Nebule\Library\Cache::TYPE_CONVERSATION);
            if (!$instance->getIsConversation('all')) {
                unset($links[$i]);
            }
        }

        return $links;
    }

    public function getListIsMemberOnConversationID(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_id,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass);

        // Tri sur les appartenances aux groupes ou équivalent.
        foreach ($links as $i => $link) {
            if ($link->getParsed()['bl/rl/nid1'] !== $link->getParsed()['bl/rl/nid3']) {
                unset($links[$i]);
            }
        }

        // Tri les objets de type groupe.
        $list = array();
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid1'], \Nebule\Library\Cache::TYPE_CONVERSATION);
            if ($instance->getIsConversation('all')) {
                $list[$link->getParsed()['bl/rl/nid1']] = $link->getParsed()['bl/rl/nid1'];
            }
        }

        return $list;
    }


    protected bool $_isCurrency = false;

    public function getIsCurrency(string $socialClass = 'myself'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_isCurrency) {
            return true;
        }

        $this->_isCurrency = $this->getHaveProperty(References::REFERENCE_NEBULE_OBJET_TYPE, References::REFERENCE_NEBULE_OBJET_MONNAIE, $socialClass);

        return $this->_isCurrency;
    }


    protected bool $_isTokenPool = false;

    public function getIsTokenPool(string $socialClass = 'myself'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_isTokenPool) {
            return true;
        }

        $this->_isTokenPool = $this->getHaveProperty(References::REFERENCE_NEBULE_OBJET_TYPE, References::REFERENCE_NEBULE_OBJET_MONNAIE_SAC, $socialClass);

        return $this->_isTokenPool;
    }


    protected bool $_isToken = false;

    public function getIsToken(string $socialClass = 'myself'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_isToken) {
            return true;
        }

        $this->_isToken = $this->getHaveProperty(References::REFERENCE_NEBULE_OBJET_TYPE, References::REFERENCE_NEBULE_OBJET_MONNAIE_JETON, $socialClass);

        return $this->_isToken;
    }


    protected bool $_isWallet = false;

    public function getIsWallet(string $socialClass = 'myself'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_isWallet) {
            return true;
        }

        $this->_isWallet = $this->getHaveProperty(References::REFERENCE_NEBULE_OBJET_TYPE, References::REFERENCE_NEBULE_OBJET_MONNAIE_PORTEFEUILLE, $socialClass);

        return $this->_isWallet;
    }


    /**
     * Lit les marques de Danger.
     * La marque est un lien de groupe dont l'objet est membre : l>rid>node>rid.
     * Seuls les signataires reconnus comptent, voir _getMark().
     *
     * @return boolean
     */
    public function getMarkDanger(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_cacheMarkDanger) {
            return true;
        }

        // Cherche la marque et mémorise le résultat dans le cache.
        $this->_cacheMarkDanger = $this->_getMark(References::REFERENCE_NEBULE_DANGER);

        // Résultat positif ou négatif.
        return $this->_cacheMarkDanger;
    }

    /**
     * Écrit une marque de Danger.
     *
     * @return boolean
     */
    public function setMarkDanger(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_cacheMarkDanger) {
            return true;
        }

        // Création du lien de groupe : le RID porte le groupe, l'objet en est membre.
        $rid = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_DANGER);
        $this->addLink('l>' . $rid . '>' . $this->_id . '>' . $rid);

        $this->_cacheMarkDanger = true;
        return true;
    }

    /**
     * Lit les marques de Warning.
     * La marque est un lien de groupe dont l'objet est membre : l>rid>node>rid.
     * Seuls les signataires reconnus comptent, voir _getMark().
     *
     * @return boolean
     */
    public function getMarkWarning(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_cacheMarkWarning) {
            return true;
        }

        // Cherche la marque et mémorise le résultat dans le cache.
        $this->_cacheMarkWarning = $this->_getMark(References::REFERENCE_NEBULE_WARNING);

        // Résultat positif ou négatif.
        return $this->_cacheMarkWarning;
    }

    /**
     * Écrit une marque de Warning.
     *
     * @return boolean
     */
    public function setMarkWarning(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Si déjà marqué, donne le résultat tout de suite.
        if ($this->_cacheMarkWarning) {
            return true;
        }

        // Création du lien de groupe : le RID porte le groupe, l'objet en est membre.
        $rid = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_WARNING);
        $this->addLink('l>' . $rid . '>' . $this->_id . '>' . $rid);

        $this->_cacheMarkWarning = true;
        return true;
    }

    /**
     * Cherche une marque de danger ou de warning sur l'objet.
     * La marque est un lien de groupe l>rid>node>rid : le RID est le groupe,
     * l'objet en est le membre. Dans le modèle ouvert des liens, tout le monde
     * peut écrire une marque ; la sémantique est imposée à la lecture en ne
     * reconnaissant que certains signataires, voir _getRecognizedMarkSigners().
     *
     * @param string $reference
     * @return boolean
     */
    protected function _getMark(string $reference): bool {
        $rid = $this->_nebuleInstance->getFromDataNID($reference);
        if ($rid === '0' || $rid === '') {
            return false;
        }

        $list = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $rid,
                'bl/rl/nid2' => $this->_id,
                'bl/rl/nid3' => $rid,
                'bl/rl/nid4' => '',
        );
        // Lecture en classe sociale 'all' : le filtre des signataires reconnus
        // est fait ici, pas par la classe sociale par défaut.
        $this->getLinks($list, $filter, 'all');

        $signersOK = $this->_getRecognizedMarkSigners();
        foreach ($list as $link) {
            $signers = array_intersect($link->getSignersEID(), $signersOK);
            foreach ($signers as $signer) {
                $this->_metrologyInstance->addLog('Node ' . $this->_id . ' marked ' . $reference . ' by ' . $signer, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'e5a2d7f0');
                return true;
            }
        }
        return false;
    }

    /**
     * Liste les signataires reconnus pour les marques de danger et de warning :
     * les security masters, les autorités locales et l'entité ghost.
     * Le security master n'est pas une autorité locale, ses marques comptent
     * par son rôle propre. Le ghost marque pour l'auto-défense de l'instance.
     *
     * @return array
     */
    protected function _getRecognizedMarkSigners(): array {
        $authorities = $this->_nebuleInstance->getAuthoritiesInstance();
        $signers = $authorities->getSecurityAuthoritiesEID();
        foreach ($authorities->getLocalAuthoritiesID() as $eid) {
            $signers[$eid] = $eid;
        }
        $ghost = $this->_entitiesInstance->getGhostEntityEID();
        if ($ghost !== '0' && $ghost !== '') {
            $signers[$ghost] = $ghost;
        }
        return $signers;
    }

    /**
     * Applique les options permitDeleteContentOnMarkDanger et
     * permitDeleteContentOnMarkWarning : si l'objet est marqué et que
     * l'option correspondante est active, supprime le contenu de l'objet du
     * stockage local pour bloquer sa propagation, et retourne vrai pour
     * bloquer sa lecture comme son écriture. Ne génère pas de lien x.
     * La suppression est physique, locale et irréversible : une marque
     * retirée ensuite ne ressuscite pas le contenu.
     *
     * @return boolean
     */
    protected function _checkDeleteContentOnMark(): bool {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnMarkDanger')
                && !$this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnMarkWarning')
        ) {
            return false;
        }

        if ($this->getMarkDanger()
                && $this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnMarkDanger')
        ) {
            $this->_metrologyInstance->addLog('Delete content of object marked danger ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '1f9e3c8a');
            $this->_ioInstance->unsetObject($this->_id);
            $this->_data = null;
            $this->_haveData = false;
            return true;
        }

        if ($this->getMarkWarning()
                && $this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnMarkWarning')
        ) {
            $this->_metrologyInstance->addLog('Delete content of object marked warning ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '2c8d41b9');
            $this->_ioInstance->unsetObject($this->_id);
            $this->_data = null;
            $this->_haveData = false;
            return true;
        }

        return false;
    }

    /**
     * Supprime le contenu clair résiduel d'un objet protégé.
     * S'applique à la lecture : un objet marqué protégé par un registre cohérent
     * ne doit pas servir ni propager son contenu clair. La suppression n'a lieu
     * que si l'option permitDeleteContentOnProtected est active et si le
     * signataire du registre de protection contrôle tous les liens de l'objet
     * (usage préalable, même mécanisme que la suppression à la protection).
     * Sans lien x : la suppression est physique, locale et irréversible.
     *
     * @return boolean vrai si un contenu clair a été supprimé.
     */
    protected function _checkDeleteContentOnProtected(): bool {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnProtected')) {
            return false;
        }

        // Sans marque de protection cohérente, rien à nettoyer.
        if (!$this->_getMarkProtected()) {
            return false;
        }

        // Sans contenu clair résiduel, en mémoire ou dans l'IO, rien à nettoyer.
        if (!$this->_haveData
            && !$this->_ioInstance->checkObjectPresent($this->_id)
        ) {
            return false;
        }

        // Le signataire du registre doit contrôler tous les liens de l'objet.
        if ($this->_idSignerProtected === '0'
            || !$this->_checkAllLinksSignedByEntity($this->_idSignerProtected)
        ) {
            return false;
        }

        $this->_metrologyInstance->addLog('Delete unprotected content of protected object ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'c71f9a3e');
        $this->_ioInstance->unsetObject($this->_id);
        $this->_data = null;
        $this->_haveData = false;
        return true;
    }


    /**
     * Lit les marques de protection, c'est-à-dire un lien de chiffrement pour l'objet.
     * Fait une recherche complète.
     *
     * @return boolean
     */
    public function getMarkProtected(): bool {
        $this->_getMarkProtected();
        return $this->_cacheMarkProtected;
    }

    /**
     * Lit les marques de protection, c'est-à-dire un registre de chiffrement pour l'objet.
     * Fait une recherche sommaire et rapide.
     *
     * @param string $socialClass
     * @return boolean
     */
    public function getMarkProtectedFast(string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_markProtectedChecked === true) {
            return $this->_cacheMarkProtected;
        }

        if ($this->_id === '0') {
            return false;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
            return false;
        }

        // Liste les registres de protection : k > OID > CID > VID > ASSYM.
        // Les registres annulés par un lien x sont filtrés par la lecture des liens.
        $links = array();
        $filter = array(
            'bl/rl/req' => 'k',
            'bl/rl/nid1' => $this->_id,
        );
        $this->getLinks($links, $filter, $socialClass !== '' ? $socialClass : 'all', false);

        // Si pas marqué, résultat négatif.
        return !(count($links) === 0);
    }

    /**
     * Lit les marques de protection, c'est-à-dire un lien de chiffrement pour l'objet.
     * Force la relecture de la marque de protection. À utiliser par exemple après une synchronisation.
     *
     * @return boolean
     */
    public function getReloadMarkProtected(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Réinitialisation.
        $this->_markProtectedChecked = false;
        $this->_cacheMarkProtected = false;
        $this->_idProtected = '0';
        $this->_idUnprotected = '0';
        $this->_idProtectedKey = '0';
        $this->_idUnprotectedKey = '0';
        $this->_idSuiteSymmetric = '0';
        $this->_idSuiteAsymmetric = '0';

        // Recherche.
        $this->_getMarkProtected();
        return $this->_cacheMarkProtected;
    }

    /**
     * Lit les marques de protection, c'est-à-dire un registre de lien de chiffrement pour l'objet.
     * Extrait toutes les valeurs nécessaires au déchiffrement : l'objet chiffré, le NID virtuel
     * de la clé de chiffrement symétrique et la suite symétrique. Si l'entité courante dispose
     * d'une délégation d'accès, extrait aussi la clé chiffrée et la suite asymétrique.
     * Registre de protection : k > OID > CID > VID > ASSYM > SALT?
     * Registre de délégation : k > VID > KID > EID > ASASYM
     * L'IV n'est pas transporté : il est dérivé de la clé et de l'OID (cf Crypto::deriveIV()).
     *
     * @param string $socialClass
     * @return boolean
     */
    protected function _getMarkProtected(string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id === '0') {
            return false;
        }

        if ($this->_markProtectedChecked === true) {
            return $this->_cacheMarkProtected;
        }

        // Réinitialisation.
        $this->_markProtectedChecked = true;
        $this->_cacheMarkProtected = false;
        $this->_idProtected = '0';
        $this->_idUnprotected = $this->_id;
        $this->_idProtectedKey = '0';
        $this->_idUnprotectedKey = '0';
        $this->_idSuiteSymmetric = '0';
        $this->_idSuiteAsymmetric = '0';
        $this->_idSignerProtected = '0';

        if (!$this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
            return false;
        }

        // La marque de protection est un fait public : lit tous les signataires.
        if ($socialClass === '') {
            $socialClass = 'all';
        }

        // Liste les registres de protection sur l'objet : k > OID > CID > VID > ASSYM.
        $links = array();
        $this->getLinks($links, array(
            'bl/rl/req' => 'k',
            'bl/rl/nid1' => $this->_id,
        ), $socialClass, false);

        // Si pas marqué, résultat négatif.
        if (count($links) === 0) {
            $this->_metrologyInstance->addLog('Object protected - not protected - ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '1913eb68');
            return false;
        }

        // Trie les registres par chronologie : le plus récent l'emporte (rotation de clé).
        usort($links, function (LinkRegister $linkA, LinkRegister $linkB): int {
            $parsedA = $linkA->getBlocLink()->getParsed();
            $parsedB = $linkB->getBlocLink()->getParsed();
            return $this->dateCompare($parsedB['bl/rc/mod'], $parsedB['bl/rc/chr'], $parsedA['bl/rc/mod'], $parsedA['bl/rc/chr']);
        });

        // Retient le registre le plus récent et cohérent : l'objet chiffré doit être présent.
        $linkProtection = null;
        foreach ($links as $link) {
            $parsed = $link->getParsed();
            $cid = $parsed['bl/rl/nid2'];
            if ($cid !== '0'
                && $this->_ioInstance->checkObjectPresent($cid)
            ) {
                $linkProtection = $link;
                break;
            }
        }
        if ($linkProtection === null) {
            $this->_metrologyInstance->addLog('Object protected - no consistent register - ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'f0e3e61b');
            return false;
        }

        // Extrait les valeurs du registre de protection.
        $parsed = $linkProtection->getParsed();
        $this->_idProtected = $parsed['bl/rl/nid2'];
        $this->_idUnprotectedKey = $parsed['bl/rl/nid3'];
        $this->_idSuiteSymmetric = $parsed['bl/rl/nid4'] ?? '0';
        $signersProtection = $linkProtection->getSignersEID();
        $this->_idSignerProtected = $signersProtection[0] ?? '0';
        $this->_cacheMarkProtected = true;
        $this->_metrologyInstance->addLog('Object protected - id protected = ' . $this->_idProtected . ' key = ' . $this->_idUnprotectedKey, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'be8d3098');

        // Cherche le registre de délégation de l'entité courante : k > VID > KID > EID > ASASYM.
        // Les registres de délégation ne référencent pas l'objet : la lecture se fait sur le nœud VID.
        // La cible peut être l'entité courante ou l'entité ghost de session.
        $vidNode = $this->_cacheInstance->newNode($this->_idUnprotectedKey);
        $grants = array();
        $vidNode->getLinks($grants, array(
            'bl/rl/req' => 'k',
            'bl/rl/nid1' => $this->_idUnprotectedKey,
            'bl/rl/nid3' => array($this->_nebuleInstance->getCurrentEntityEID(), $this->_entitiesInstance->getGhostEntityEID()),
        ), $socialClass, false);
        usort($grants, function (LinkRegister $linkA, LinkRegister $linkB): int {
            $parsedA = $linkA->getBlocLink()->getParsed();
            $parsedB = $linkB->getBlocLink()->getParsed();
            return $this->dateCompare($parsedB['bl/rc/mod'], $parsedB['bl/rc/chr'], $parsedA['bl/rc/mod'], $parsedA['bl/rc/chr']);
        });
        foreach ($grants as $link) {
            $parsed = $link->getParsed();
            $kid = $parsed['bl/rl/nid2'];
            if ($kid !== '0'
                && $this->_ioInstance->checkObjectPresent($kid)
            ) {
                $this->_idProtectedKey = $kid;
                $this->_idSuiteAsymmetric = $parsed['bl/rl/nid4'] ?? '0';
                $this->_metrologyInstance->addLog('Object protected - key access = ' . $kid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'bf78846c');
                break;
            }
        }

        return $this->_cacheMarkProtected;
    }

    /**
     * Lit l'ID de l'objet chiffré.
     *
     * @return string
     */
    public function getProtectedID(): string {
        $this->_getMarkProtected();
        return $this->_idProtected;
    }

    /**
     * Lit l'ID de l'objet non chiffré.
     *
     * @return string
     */
    public function getUnprotectedID(): string {
        $this->_getMarkProtected();
        return $this->_idUnprotected;
    }

    /**
     * Protège l'objet : chiffre le contenu avec une clé symétrique à usage unique
     * et délègue l'accès à la clé à l'entité courante par chiffrement asymétrique.
     * Écrit deux registres de liens, chacun dans un bloc signé :
     * - registre de protection : k > OID > CID > VID > ASSYM > SALT? ;
     * - registre de délégation :  k > VID > KID > EID > ASASYM.
     * OID est l'objet en clair (l'ancre, dont le contenu est supprimé), CID l'objet du
     * contenu chiffré, VID le NID virtuel de la clé symétrique, KID l'objet de la clé
     * chiffrée pour l'entité EID. L'IV n'est pas transporté : il est dérivé de la clé
     * et de l'OID (cf Crypto::deriveIV()).
     * L'objet en clair est supprimé de l'IO si aucun lien d'une autre entité ne l'utilise.
     *
     * @param boolean $obfuscated
     * @param string  $socialClass
     * @return boolean
     */
    public function setProtected(bool $obfuscated = false, string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject', 'permitWriteLink', 'permitCreateLink', 'unlocked', 'permitProtectedObject'))) {
            return false;
        }

        if ($this->_id === '0') {
            return false;
        }

        // Vérifie si pas déjà protégé.
        if ($this->getMarkProtected()) {
            return true;
        }

        $this->_metrologyInstance->addLog('Ask protect object ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '4f637f32');

        // Lit le contenu en clair, depuis le cache mémoire ou l'IO.
        $data = '';
        $limit = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        if ($this->_haveData) {
            $data = $this->_data;
        } elseif ($this->_ioInstance->checkObjectPresent($this->_id)) {
            $data = $this->_ioInstance->getObject($this->_id, $limit);
            if ($data === false
                || $data === ''
                || strlen($data) >= $limit
            ) {
                $this->_metrologyInstance->addLog('Protect object, can not read content ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '47b8de0f');
                return false;
            }
            $hash = $this->_nebuleInstance->getFromDataNID($data);
            if ($hash !== $this->_id) {
                $this->_metrologyInstance->addLog('Protect object, invalid content hash ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a2516d9b');
                return false;
            }
        } else {
            return false;
        }

        // Génère la clé symétrique à usage unique pour cet objet.
        $suiteSym = $this->_configurationInstance->getOptionAsString('cryptoSymmetricAlgorithm');
        $suiteSymNID = $this->_nebuleInstance->getFromDataNID($suiteSym);
        $keySize = $this->_getKeySizeFromSuite($suiteSym);
        $key = $this->_cryptoInstance->getRandom($keySize, Crypto::RANDOM_STRONG);
        if (strlen($key) !== $keySize) {
            $this->_metrologyInstance->addLog('Protect object, can not generate key', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a9a689be');
            return false;
        }
        $hexKey = bin2hex($key);

        // Chiffre le contenu. L'IV est dérivé de la clé et de l'objet, jamais transporté.
        $hexIV = $this->_cryptoInstance->deriveIV($key, $this->_id);
        if ($hexIV === '') {
            $this->_metrologyInstance->addLog('Protect object, can not derive IV', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '64a31b17');
            return false;
        }
        $code = $this->_cryptoInstance->encrypt($data, $suiteSym, $hexKey, $hexIV);
        if ($code === '') {
            $this->_metrologyInstance->addLog('Protect object, can not encrypt content', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '8446971f');
            return false;
        }

        // Chiffre la clé pour l'entité courante, avec repli sur l'entité ghost.
        // Le registre de délégation porte l'entité cible en NID3, le bloc est signé du ghost.
        $entityInstance = $this->_nebuleInstance->getCurrentEntityInstance();
        if ($entityInstance === null
            || !$entityInstance->getIsEntity()
            || !$entityInstance->getIsPublicKey()
        ) {
            $entityInstance = $this->_entitiesInstance->getGhostEntityInstance();
        }
        if ($entityInstance === null
            || !$entityInstance->getIsUnlocked()
        ) {
            $this->_metrologyInstance->addLog('Protect object, entity not available or locked', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a5834388');
            return false;
        }
        $suiteAsym = $this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm');
        $suiteAsymNID = $this->_nebuleInstance->getFromDataNID($suiteAsym);
        $codeKey = $this->_cryptoInstance->encryptTo($key, $entityInstance->getPublicKey());
        if ($codeKey === false
            || $codeKey === ''
        ) {
            $this->_metrologyInstance->addLog('Protect object, can not encrypt key', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'a0c6db34');
            return false;
        }

        // Écrit l'objet du contenu chiffré.
        $codeInstance = new Node($this->_nebuleInstance, '0');
        if (!$codeInstance->setContent($code)
            || !$codeInstance->write()
        ) {
            $this->_metrologyInstance->addLog('Protect object, can not write encrypted content', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e0e814a4');
            return false;
        }
        $cid = $codeInstance->getID();
        if ($cid === '0') {
            return false;
        }
        $this->_metrologyInstance->addLog('Protect object, code : ' . $cid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '13ac7fd6');

        // Écrit l'objet de la clé chiffrée.
        $codeKeyInstance = new Node($this->_nebuleInstance, '0');
        if (!$codeKeyInstance->setContent($codeKey)
            || !$codeKeyInstance->write()
        ) {
            $this->_metrologyInstance->addLog('Protect object, can not write encrypted key', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c36364b2');
            return false;
        }
        $kid = $codeKeyInstance->getID();
        if ($kid === '0') {
            return false;
        }
        $this->_metrologyInstance->addLog('Protect object, code key : ' . $kid, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'b17970cf');

        // Crée le NID virtuel de la clé, ancre sans contenu.
        $vid = $this->_cacheInstance->newVirtualNode()->getID();

        // Écrit le registre de protection, signé du ghost.
        $entityID = $entityInstance->getID();
        $signerInstance = $this->_entitiesInstance->getGhostEntityInstance();
        if ($signerInstance === null
            || !$signerInstance->getIsUnlocked()
        ) {
            $signerInstance = $entityInstance;
        }
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        // Les registres k restent publics : le paramètre $obfuscated est
        // ignoré, la clé de protection doit rester adressable.
        if (!$newBlockLink->addLink('k>' . $this->_id . '>' . $cid . '>' . $vid . '>' . $suiteSymNID)
            || !$newBlockLink->signWrite($signerInstance)
        ) {
            $this->_metrologyInstance->addLog('Protect object, can not write protection register', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd411e19c');
            return false;
        }

        // Le registre de délégation peut aller dans le même bloc si la limite linkMaxRL le permet.
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink('k>' . $vid . '>' . $kid . '>' . $entityID . '>' . $suiteAsymNID)
            || !$newBlockLink->signWrite($signerInstance)
        ) {
            $this->_metrologyInstance->addLog('Protect object, can not write delegation register', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5166c78a');
            return false;
        }

        // Supprime l'objet en clair si l'option l'autorise et si le signataire
        // contrôle tous les liens de l'objet (usage préalable).
        if ($this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnProtected')
            && !$this->_haveData
            && $this->_checkAllLinksSignedByEntity($signerInstance->getID())
        ) {
            $this->addLink('d>' . $this->_id);
            $this->_ioInstance->unsetObject($this->_id);
            $this->_metrologyInstance->addLog('Delete unprotected object ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '0db13a8a');
        }

        // Mémorisation de l'état de protection.
        $this->_data = null;
        $this->_haveData = false;
        $this->_markProtectedChecked = true;
        $this->_cacheMarkProtected = true;
        $this->_idProtected = $cid;
        $this->_idUnprotected = $this->_id;
        $this->_idProtectedKey = $kid;
        $this->_idUnprotectedKey = $vid;
        $this->_idSuiteSymmetric = $suiteSymNID;
        $this->_idSuiteAsymmetric = $suiteAsymNID;

        return true;
    }

    /**
     * Extrait la taille de clé symétrique, en octets, depuis le nom de la suite.
     * Le nom de suite est de la forme famille.taille.mode, ex aes.256.ctr.
     * Si la taille ne peut pas être extraite, retourne la taille d'une clé AES-256.
     *
     * @param string $suite
     * @return integer
     */
    private function _getKeySizeFromSuite(string $suite): int {
        $parts = explode('.', $suite);
        if (count($parts) >= 2
            && is_numeric($parts[1])
        ) {
            $bits = (int)$parts[1];
            if ($bits >= 128
                && $bits <= 512
                && ($bits % 8) === 0
            ) {
                return intdiv($bits, 8);
            }
        }
        return 32;
    }

    /**
     * Vérifie que tous les liens sur l'objet sont signés de la seule entité donnée.
     * Sert avant la suppression physique d'un objet lors d'une protection ou d'un
     * retrait de délégation. Par défaut, vérifie les liens de l'objet en cours.
     *
     * @param string   $entityID
     * @param Node|null $node
     * @return boolean
     */
    private function _checkAllLinksSignedByEntity(string $entityID, ?Node $node = null): bool {
        if ($node === null) {
            $node = $this;
        }
        $links = array();
        $node->getLinks($links, array(), 'all', false);
        foreach ($links as $link) {
            $signers = $link->getSignersEID();
            if (count($signers) === 0
                || !in_array($entityID, $signers, true)
            ) {
                return false;
            }
        }
        return true;
    }

    /**
     * Déprotège l'objet : déchiffre le contenu, réécrit l'objet en clair dans l'IO
     * et annule le registre de protection par un lien x sur la suite exacte des NIDs.
     *
     * @return boolean
     */
    public function setUnprotected(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Vérifie que l'objet est protégé et que l'entité courante peut y accéder.
        if (!$this->_getMarkProtected()
            || $this->_idProtected === '0'
            || $this->_idUnprotected === '0'
            || $this->_idUnprotectedKey === '0'
            || $this->_idProtectedKey === '0'
        ) {
            return false;
        }

        $this->_metrologyInstance->addLog('Set unprotected ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '229b08c9');

        // Déchiffre le contenu : la vérification d'empreinte finale est incluse.
        $data = $this->_getProtectedContent();
        if ($data === null) {
            return false;
        }

        // Réécrit l'objet en clair dans l'IO.
        $clearInstance = new Node($this->_nebuleInstance, '0');
        if (!$clearInstance->setContent($data)
            || !$clearInstance->write()
        ) {
            $this->_metrologyInstance->addLog('Set unprotected, can not write clear object', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e68733f4');
            return false;
        }

        // Annule le registre de protection : x > OID > CID > VID > ASSYM.
        $this->addLink('x>' . $this->_idUnprotected . '>' . $this->_idProtected . '>' . $this->_idUnprotectedKey . '>' . $this->_idSuiteSymmetric);

        // Mémorisation de l'état.
        $this->_markProtectedChecked = true;
        $this->_cacheMarkProtected = false;
        $this->_idProtected = '0';
        $this->_idProtectedKey = '0';
        $this->_idUnprotectedKey = '0';
        $this->_idSuiteSymmetric = '0';
        $this->_idSuiteAsymmetric = '0';
        $this->_data = $data;
        $this->_haveData = true;

        return true;
    }

    /**
     * Protège l'objet pour une entité.
     * L'objet devient illisible en verrouillant l'entité courante !
     * Même chiffrement que setProtected(), mais le registre de délégation désigne
     * l'entité cible : l'entité courante n'obtient aucune capacité d'accès.
     *
     * @param string $entity
     * @return boolean
     */
    public function setProtectedTo(string $entity): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject', 'permitWriteLink', 'permitCreateLink', 'unlocked', 'permitProtectedObject'))) {
            return false;
        }

        if ($this->_id === '0'
            || $entity === ''
            || $entity === '0'
        ) {
            return false;
        }

        $entityInstance = $this->_cacheInstance->newNodeByType($entity, \Nebule\Library\Cache::TYPE_ENTITY);
        if (!$entityInstance instanceof \Nebule\Library\Entity
            || !$entityInstance->getIsPublicKey()
        ) {
            return false;
        }

        // Vérifie si pas déjà protégé.
        if ($this->getMarkProtected()) {
            return true;
        }

        $this->_metrologyInstance->addLog('Ask protect object ' . $this->_id . ' to ' . $entity, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '5be4489e');

        // Lit le contenu en clair, depuis le cache mémoire ou l'IO.
        $data = '';
        $limit = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        if ($this->_haveData) {
            $data = $this->_data;
        } elseif ($this->_ioInstance->checkObjectPresent($this->_id)) {
            $data = $this->_ioInstance->getObject($this->_id, $limit);
            if ($data === false
                || $data === ''
                || strlen($data) >= $limit
            ) {
                return false;
            }
            $hash = $this->_nebuleInstance->getFromDataNID($data);
            if ($hash !== $this->_id) {
                return false;
            }
        } else {
            return false;
        }

        // Génère la clé symétrique à usage unique pour cet objet.
        $suiteSym = $this->_configurationInstance->getOptionAsString('cryptoSymmetricAlgorithm');
        $suiteSymNID = $this->_nebuleInstance->getFromDataNID($suiteSym);
        $keySize = $this->_getKeySizeFromSuite($suiteSym);
        $key = $this->_cryptoInstance->getRandom($keySize, Crypto::RANDOM_STRONG);
        if (strlen($key) !== $keySize) {
            return false;
        }
        $hexKey = bin2hex($key);

        // Chiffre le contenu.
        $hexIV = $this->_cryptoInstance->deriveIV($key, $this->_id);
        if ($hexIV === '') {
            return false;
        }
        $code = $this->_cryptoInstance->encrypt($data, $suiteSym, $hexKey, $hexIV);
        if ($code === '') {
            return false;
        }

        // Chiffre la clé pour l'entité cible.
        $suiteAsym = $this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm');
        $suiteAsymNID = $this->_nebuleInstance->getFromDataNID($suiteAsym);
        $codeKey = $this->_cryptoInstance->encryptTo($key, $entityInstance->getPublicKey());
        if ($codeKey === false
            || $codeKey === ''
        ) {
            return false;
        }

        // Écrit l'objet du contenu chiffré.
        $codeInstance = new Node($this->_nebuleInstance, '0');
        if (!$codeInstance->setContent($code)
            || !$codeInstance->write()
        ) {
            return false;
        }
        $cid = $codeInstance->getID();
        if ($cid === '0') {
            return false;
        }

        // Écrit l'objet de la clé chiffrée.
        $codeKeyInstance = new Node($this->_nebuleInstance, '0');
        if (!$codeKeyInstance->setContent($codeKey)
            || !$codeKeyInstance->write()
        ) {
            return false;
        }
        $kid = $codeKeyInstance->getID();
        if ($kid === '0') {
            return false;
        }

        // Crée le NID virtuel de la clé.
        $vid = $this->_cacheInstance->newVirtualNode()->getID();

        // Écrit le registre de protection, signé du ghost.
        $signerInstance = $this->_entitiesInstance->getGhostEntityInstance();
        if ($signerInstance === null
            || !$signerInstance->getIsUnlocked()
        ) {
            return false;
        }
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink('k>' . $this->_id . '>' . $cid . '>' . $vid . '>' . $suiteSymNID)
            || !$newBlockLink->signWrite($signerInstance)
        ) {
            return false;
        }

        // Le registre de délégation peut aller dans le même bloc si la limite linkMaxRL le permet.
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink('k>' . $vid . '>' . $kid . '>' . $entity . '>' . $suiteAsymNID)
            || !$newBlockLink->signWrite($signerInstance)
        ) {
            return false;
        }

        // Supprime l'objet en clair si l'option l'autorise et si le signataire
        // contrôle tous les liens de l'objet (usage préalable).
        if ($this->_configurationInstance->getOptionAsBoolean('permitDeleteContentOnProtected')
            && !$this->_haveData
            && $this->_checkAllLinksSignedByEntity($signerInstance->getID())
        ) {
            $this->addLink('d>' . $this->_id);
            $this->_ioInstance->unsetObject($this->_id);
            $this->_metrologyInstance->addLog('Delete unprotected object ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'ef97e93c');
        }

        // Mémorisation de l'état de protection. Pas de clé d'accès pour l'entité courante.
        $this->_data = null;
        $this->_haveData = false;
        $this->_markProtectedChecked = true;
        $this->_cacheMarkProtected = true;
        $this->_idProtected = $cid;
        $this->_idUnprotected = $this->_id;
        $this->_idProtectedKey = '0';
        $this->_idUnprotectedKey = $vid;
        $this->_idSuiteSymmetric = $suiteSymNID;
        $this->_idSuiteAsymmetric = $suiteAsymNID;

        return true;
    }

    /**
     * Transmet la protection de l'objet à une entité : rechiffre la clé symétrique
     * pour la clé publique de l'entité cible et écrit un registre de délégation
     * k > VID > KID > EID > ASASYM. Le VID est le pivot : l'entité cible obtient
     * la même capacité d'accès, indépendamment des autres délégations.
     *
     * @param Entity $entity
     * @return boolean
     */
    public function shareProtectionTo(Entity $entity): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject', 'permitWriteLink', 'permitCreateLink', 'unlocked', 'permitProtectedObject'))) {
            return false;
        }

        if (!$entity->getIsPublicKey()) {
            return false;
        }

        // Vérifie que l'objet est protégé et que l'entité courante peut y accéder.
        if (!$this->_getMarkProtected()
            || $this->_idProtected === '0'
            || $this->_idUnprotected === '0'
            || $this->_idProtectedKey === '0'
            || $this->_idUnprotectedKey === '0'
        ) {
            return false;
        }

        $this->_metrologyInstance->addLog('Set protected to ' . $entity->getID(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'eb194721');

        // Lit la clé chiffrée pour l'entité courante.
        $codeKey = $this->_ioInstance->getObject($this->_idProtectedKey, 0);
        if ($codeKey === false
            || $codeKey === ''
        ) {
            $this->_metrologyInstance->addLog('Error get protected key content : ' . $this->_idProtectedKey, Metrology::LOG_LEVEL_ERROR, __METHOD__, '21d5ead8');
            return false;
        }
        $hash = $this->_nebuleInstance->getFromDataNID($codeKey);
        if ($hash !== $this->_idProtectedKey) {
            $this->_metrologyInstance->addLog('Error get protected key content : ' . $this->_idProtectedKey, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ac1493b0');
            $this->_metrologyInstance->addLog('Protected key content hash : ' . $hash, Metrology::LOG_LEVEL_ERROR, __METHOD__, '0f7aa932');
            return false;
        }

        // Déchiffre la clé symétrique via l'entité courante.
        $ghost = $this->_entitiesInstance->getGhostEntityInstance();
        if ($ghost === null
            || !$ghost->getIsUnlocked()
        ) {
            return false;
        }
        $key = $ghost->decrypt($codeKey);
        if ($key === '') {
            $this->_metrologyInstance->addLog('Error decrypt protected key content', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'eda92467');
            return false;
        }

        // Rechiffre la clé pour l'entité cible.
        $codeKey = $this->_cryptoInstance->encryptTo($key, $entity->getPublicKey());
        if ($codeKey === false
            || $codeKey === ''
        ) {
            return false;
        }

        // Écrit l'objet de la clé chiffrée.
        $codeKeyInstance = new Node($this->_nebuleInstance, '0');
        if (!$codeKeyInstance->setContent($codeKey)
            || !$codeKeyInstance->write()
        ) {
            return false;
        }
        $kid = $codeKeyInstance->getID();
        if ($kid === '0') {
            return false;
        }
        $this->_metrologyInstance->addLog('Protect object, code key : ' . $kid, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '80048058');

        // Écrit le registre de délégation : k > VID > KID > EID > ASASYM.
        // La suite asymétrique est celle de la clé publique de l'entité cible,
        // par convention l'option de configuration de l'instance.
        $suiteAsymNID = $this->_nebuleInstance->getFromDataNID($this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm'));
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink('k>' . $this->_idUnprotectedKey . '>' . $kid . '>' . $entity->getID() . '>' . $suiteAsymNID)) {
            return false;
        }
        if (!$newBlockLink->signWrite($ghost)) {
            return false;
        }

        return true;
    }

    /**
     * Retire le partage de la protection de l'objet à une entité.
     * Écrit un lien x sur chaque registre de délégation k > VID > KID > EID > ASASYM
     * de l'entité cible : le retrait est ciblé, les autres capacités d'accès ne sont
     * pas affectées. Les objets de clé chiffrée devenus inutilisés sont supprimés si
     * aucun lien d'une autre entité ne les référence.
     *
     * @param Entity $entity
     * @param string $socialClass
     * @return boolean
     */
    public function cancelShareProtectionTo(Entity $entity, string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Vérifie que l'objet est protégé et que l'on peut y acceder.
        if (!$this->_getMarkProtected()
            || $this->_idUnprotectedKey === '0'
        ) {
            return false;
        }

        // Vérifie que la protection n'est pas partagée à une entité de recouvrement.
        $recovery = $this->_nebuleInstance->getRecoveryInstance();
        if (!$this->_configurationInstance->getOptionAsBoolean('permitRecoveryRemoveEntity')
            && $recovery !== null
            && $recovery->getIsRecoveryEntity($entity->getID())
        ) {
            return false;
        }

        $this->_metrologyInstance->addLog('Cancel share protection to ' . $entity->getID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '2bb8215d');

        // Recherche les registres de délégation de l'entité : la lecture se fait sur le nœud VID.
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $vidNode = $this->_cacheInstance->newNode($this->_idUnprotectedKey);
        $links = array();
        $vidNode->getLinks($links, array(
            'bl/rl/req' => 'k',
            'bl/rl/nid1' => $this->_idUnprotectedKey,
            'bl/rl/nid3' => $entity->getID(),
        ), $socialClass, false);

        if (count($links) === 0) {
            return true;
        }

        $signerID = $this->_nebuleInstance->getCurrentEntityEID();
        foreach ($links as $link) {
            $parsed = $link->getParsed();
            $kid = $parsed['bl/rl/nid2'];
            if ($kid === '0'
                || $kid === ''
            ) {
                continue;
            }
            $suiteAsym = $parsed['bl/rl/nid4'] ?? '0';

            // Annule le registre de délégation : x > VID > KID > EID > ASASYM.
            $this->addLink('x>' . $this->_idUnprotectedKey . '>' . $kid . '>' . $entity->getID() . '>' . $suiteAsym);

            // Supprime l'objet de clé chiffrée si aucun lien d'une autre entité ne l'utilise.
            $kidNode = $this->_cacheInstance->newNode($kid);
            if ($this->_checkAllLinksSignedByEntity($signerID, $kidNode)) {
                $this->_ioInstance->unsetObject($kid);
            }
        }

        return true;
    }


    /**
     * Lit une émotion pour l'objet.
     * La sélection d'une classe sociale particulière permet de faire un filtre sur la recherche.
     * Les classes sociales intéressantes :
     *  - self : mes émotions sur l'objet ;
     *  - notself : les émotions de toutes les entités sauf moi sur l'objet ;
     *  - all : les émotions de toutes les entités sur l'objet.
     *
     * @param string $emotion
     * @param string $socialClass
     * @param string $context
     * @return boolean
     */
    public function getMarkEmotion(string $emotion, string $socialClass = '', string $context = ''): bool {
        return $this->getMarkEmotionSize($emotion, $socialClass, $context) !== 0;
    }

    /**
     * Lit la liste des entités qui ont marqué une émotion pour l'objet.
     * TODO hash alternatifs.
     * La marque d'une émotion est un lien de type l : l>émotion>objet>contexte,
     * le contexte n'étant présent que s'il est défini.
     * Le contexte sélectionne les émotions marquées dans ce contexte, comme
     * une conversation. Les liens avec contexte sont pris en compte en
     * priorité ; s'il n'y en a pas, les liens sans contexte sont pris en
     * compte. Sans contexte demandé, seuls les liens sans contexte sont lus.
     *
     * @param string $emotion
     * @param string $socialClass
     * @param string $context
     * @return array:Link
     */
    public function getMarkEmotionList(string $emotion, string $socialClass = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $list = array();

        // Nettoyage du contexte.
        if (is_a($context, 'Nebule\Library\Entity')
                || is_a($context, 'Nebule\Library\Node')
                || is_a($context, 'Nebule\Library\Group')
            #|| is_a($context, 'Nebule\Library\conversation')
        ) {
            $context = $context->getID();
        }
        if (!is_string($context)
                || !self::checkNID($context)
        ) {
            $context = '';
        }

        // Vérifie que l'émotion existe.
        if ($emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE
                && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET
        ) {
            return $list;
        }

        $hashEmotion = $this->_nebuleInstance->getFromDataNID($emotion);

        // Liste les liens à la recherche de l'émotion dans le contexte.
        $list = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $hashEmotion,
                'bl/rl/nid2' => $this->_id,
                'bl/rl/nid3' => $context,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($list, $filter, $socialClass);

        // Si un contexte est demandé et qu'il n'y a pas de lien avec contexte,
        // retombe sur les liens sans contexte.
        if ($context !== ''
                && count($list) === 0
        ) {
            $filter['bl/rl/nid3'] = '';
            $this->getLinks($list, $filter, $socialClass);
        }

        // Nettoyage.
        foreach ($list as $i => $link) {
            // Si méta à 0, supprime le lien.
            if ($link->getParsed()['bl/rl/nid3'] === '0') {
                unset($list[$i]);
            }
        }

        // Fait une recherche sur d'autres types de hash si celui par défaut ne renvoie rien.
        if (count($list) === 0
                && $this->_configurationInstance->getOptionAsBoolean('permitListOtherHash')
        ) {
            // TODO
        }

        return $list;
    }

    /**
     * Lit le nombre d'entités qui ont marqué une émotion pour l'objet.
     *
     * @param string $emotion
     * @param string $socialClass
     * @param string $context
     * @return int
     */
    public function getMarkEmotionSize(string $emotion, string $socialClass = '', string $context = ''): int {
        $list = $this->getMarkEmotionList($emotion, $socialClass, $context);
        return count($list);
    }

    /**
     * Lit toutes les émotions pour l'objet.
     *
     * @param string $socialClass
     * @param string $context
     * @return array:string
     */
    public function getMarkEmotions(string $socialClass = '', string $context = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $result = array();

        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE, $socialClass, $context);
        $result[References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET] = $this->getMarkEmotion(References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET, $socialClass, $context);

        return $result;
    }

    /**
     * Ecrit une émotion pour l'objet.
     * La marque d'une émotion sur l'objet est un lien de type l avec :
     *  - nid1 : la référence de l'émotion
     *  - nid2 : l'ID de l'objet
     *  - nid3 : l'objet de contexte (conversation par exemple), seulement si présent
     * L'émotion se comporte comme un groupe dont l'objet marqué est membre.
     * Le lien peut être dissimulé.
     * Le contexte permet de discriminer précisément lorsque l'émotion concerne
     * l'objet ou si l'émotion se réfère à un contexte particulier de l'objet
     * comme une conversation. Sans contexte, l'émotion est attachée à
     * l'objet directement.
     *
     * @param string  $emotion
     * @param boolean $obfuscate
     * @param string  $context
     * @return boolean
     */
    public function setMarkEmotion(string $emotion, bool $obfuscate = false, string $context = ''): bool {
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Vérifie que l'émotion existe.
        if ($emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET
        ) {
            return false;
        }

        // Nettoyage du contexte. Le contexte vide signifie sans contexte.
        if (is_a($context, 'Nebule\\Library\\Entity')
            || is_a($context, 'Nebule\\Library\\Node')
            || is_a($context, 'Nebule\\Library\\Group')
            #|| is_a($context, 'Nebule\\Library\\conversation')
        ) {
            $context = $context->getID();
        }
        if (!is_string($context)
            || !self::checkNID($context)
        ) {
            $context = '';
        }

        // Création du lien. Le contexte n'est présent que s'il est défini.
        $nid1 = $this->_nebuleInstance->getFromDataNID($emotion);
        $rl = 'l>' . $nid1 . '>' . $this->_id;
        if ($context !== '') {
            $rl .= '>' . $context;
        }
        return $this->addLink($rl, $obfuscate);
    }

    /**
     * Supprime une émotion pour l'objet.
     * Le lien de suppression est le miroir du lien d'émotion : même structure,
     * avec le contexte si présent. Le lien de suppression peut être dissimulé
     * et ainsi laisser publique l'émotion.
     *
     * @param string  $emotion
     * @param boolean $obfuscate
     * @param string  $context
     * @return boolean
     */
    public function unsetMarkEmotion(string $emotion, bool $obfuscate = false, string $context = ''): bool {
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Vérifie que l'émotion existe.
        if ($emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_JOIE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_CONFIANCE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_PEUR
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_SURPRISE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_TRISTESSE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_DEGOUT
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_COLERE
            && $emotion !== References::REFERENCE_NEBULE_OBJET_EMOTION_INTERET
        ) {
            return false;
        }

        // Nettoyage du contexte. Le contexte vide signifie sans contexte.
        if (is_a($context, 'Nebule\\Library\\Entity')
            || is_a($context, 'Nebule\\Library\\Node')
            || is_a($context, 'Nebule\\Library\\Group')
            #|| is_a($context, 'Nebule\\Library\\conversation')
        ) {
            $context = $context->getID();
        }
        if (!is_string($context)
            || !self::checkNID($context)
        ) {
            $context = '';
        }

        // Création du lien d'annulation en miroir du lien d'émotion :
        // même structure, avec le contexte si présent.
        $nid1 = $this->_nebuleInstance->getFromDataNID($emotion);
        $rl = 'x>' . $nid1 . '>' . $this->_id;
        if ($context !== '') {
            $rl .= '>' . $context;
        }
        return $this->addLink($rl, $obfuscate);
    }


    /**
     * Lit à quelles entités à été transmise la protection de l'objet.
     * Chaque registre de délégation k > VID > KID > EID porte une entité destinataire.
     * Les registres annulés par un lien x sont déjà filtrés à la lecture.
     *
     * @param string $socialClass
     * @return array:string
     */
    public function getProtectedTo(string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $result = array();
        if (!$this->_getMarkProtected()) {
            return $result;
        }
        if ($this->_idUnprotectedKey === '0') {
            return $result;
        }

        // Les registres de délégation ne référencent pas l'objet : la lecture se fait sur le nœud VID.
        if ($socialClass === '') {
            $socialClass = 'all';
        }
        $vidNode = $this->_cacheInstance->newNode($this->_idUnprotectedKey);
        $links = array();
        $vidNode->getLinks($links, array(
            'bl/rl/req' => 'k',
            'bl/rl/nid1' => $this->_idUnprotectedKey,
        ), $socialClass, false);

        foreach ($links as $link) {
            $eid = $link->getParsed()['bl/rl/nid3'];
            if ($eid !== '0'
                && $eid !== ''
                && !in_array($eid, $result)
            ) {
                $result[] = $eid;
            }
        }

        return $result;
    }


    /**
     * Vérifie la consistance de l'objet.
     * Retourne true  si l'objet a déjà été vérifié.
     * Retourne true  si l'objet est un RID (objet virtuel ou référence sans contenu).
     * Retourne false si l'objet n'est pas présent.
     * Retourne false si la fonction de hash n'est pas reconnue ou invalide, l'objet n'est pas vérifié.
     * Retourne false si l'extraction de l'objet échoue, l'objet n'est pas vérifié.
     * Retourne false si l'objet n'est pas valide, il est supprimé.
     * Retourne true  si l'empreinte de l'objet est valide.
     * En cas de type de hash inconnu ou invalide, et si l'option permitDeleteObjectOnUnknownHash est à true,
     *   choisi l'algorithme de hash par défaut comme dernière chance.
     *   Si l'empreinte ne correspond pas, l'objet sera supprimé.
     *
     * @return boolean
     */
    public function checkConsistency(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_haveData || $this->_nebuleInstance->getIsRID($this->_id)) {
            return true;
        }

        if (!$this->_ioInstance->checkObjectPresent($this->_id)) {
            return false;
        }

        // Si c'est l'objet 0, le supprime.
        if ($this->_id === '0' || !self::checkNID($this->_id)) {
            $this->_data = null;
            $this->_metrologyInstance->addLog('Delete object 0', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '2644d3a7');
            $this->_ioInstance->unsetObject('0');
            return false;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitSynchronizeLink')) {
            $this->syncLinks(false);
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitDeleteObjectOnUnknownHash')) {
            $hashAlgo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');
        } else {
            return false;
        }

        // Extrait le contenu de l'objet, si possible.
        $this->_metrologyInstance->addObjectRead();
        $this->_data = $this->_ioInstance->getObject($this->_id);
        if ($this->_data === false) {
            $this->_metrologyInstance->addLog('Cant read object ' . $this->_id, Metrology::LOG_LEVEL_ERROR, __METHOD__, '4f299627');
            $this->_data = null;
            return false;
        }
        $limit = $this->_configurationInstance->getOptionUntyped('DEFAULT_IO_READ_MAX_DATA');
        $this->_metrologyInstance->addLog('Object size ' . $this->_id . ' ' . strlen($this->_data) . '/' . $limit, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '1239f93e');

        // Vérifie la taille.
        if (strlen($this->_data) > $limit) {
            $this->_data = null;
            return false;
        }

        // Calcul l'empreinte.
        $hash = $this->_nebuleInstance->getFromDataNID($this->_data, $hashAlgo);
        if ($hash === $this->_id) // Si l'objet est valide.
        {
            $this->_metrologyInstance->addObjectVerify();
            $this->_haveData = true;
            return true;
        }

        // Si la vérification est désactivée, quitte.
        if (!$this->_configurationInstance->getOptionAsBoolean('permitCheckObjectHash')) {
            $this->_metrologyInstance->addLog('Warning - Invalid object hash ' . $this->_id, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'fddb0694');
            $this->_haveData = true;
            return true;
        }

        // Sinon l'objet est présent mais invalide, le supprime.
        $this->_data = null;
        $this->_metrologyInstance->addLog('Delete unconsistency object ' . $this->_id . ' ' . $hashAlgo . ':' . $hash, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '928d8203');
        $this->_ioInstance->unsetObject($this->_id);
        return false;
    }

    /**
     * Lit le contenu de l'objet.
     * Retourne une chaine vide si l'empreinte des données diffère de l'ID.
     *
     * @param integer $limit limite de lecture du contenu de l'objet.
     * @return string|null
     */
    public function getContent(int $limit = 0): ?string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Bloque la lecture si le contenu doit être supprimé sur marque.
        if ($this->_checkDeleteContentOnMark()) {
            return null;
        }

        // Supprime un contenu clair résiduel d'un objet protégé : non bloquant,
        // la lecture suit son cours, déchiffrée ou vide.
        $this->_checkDeleteContentOnProtected();

        if ($this->_haveData) {
            return $this->_data; // FIXME gérer aussi la taille dans le cache !
        }

        if ($this->_getMarkProtected()) {
            return $this->_getProtectedContent($limit);
        }
        return $this->_getUnprotectedContent($limit);
    }

    /**
     * Lit le contenu de l'objet sans essayer de le déchiffrer.
     * Retourne une chaine vide si l'empreinte des données diffère de l'ID.
     *
     * @param integer $limit limite de lecture du contenu de l'objet.
     * @return string|null
     */
    public function getContentAsUnprotected(int $limit = 0): ?string { return $this->_getUnprotectedContent($limit); }

    /**
     * Lit sans déchiffrer un contenu (non protégé).
     *
     * @param integer $limit limite de lecture du contenu de l'objet.
     * @return string|null
     */
    protected function _getUnprotectedContent(int $limit = 0): ?string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Bloque la lecture si le contenu doit être supprimé sur marque.
        if ($this->_checkDeleteContentOnMark()) {
            return null;
        }

        // Bloque la lecture du contenu clair d'un objet protégé, et le supprime.
        if ($this->_checkDeleteContentOnProtected()) {
            return null;
        }

        if ($this->_haveData) {
            return $this->_data;
        }

        if (!$this->_ioInstance->checkObjectPresent($this->_id)) {
            return null;
        }

        if ($this->_id === '0' || !self::checkNID($this->_id)) {
            $this->_data = null;
            $this->_metrologyInstance->addLog('Delete object 0', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'f8873320');
            $nid = '0';
            $this->_ioInstance->unsetObject($nid);
            return null;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitSynchronizeLink')) {
            $this->syncLinks(false);
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitDeleteObjectOnUnknownHash')) {
            $hashAlgo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');
        } else {
            return null;
        }

        $maxLimit = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        if ($limit === 0 || $limit > $maxLimit) {
            $limit = $maxLimit;
        }

        $this->_metrologyInstance->addObjectRead();
        $this->_data = $this->_ioInstance->getObject($this->_id, $limit);
        if ($this->_data === false) {
            $this->_metrologyInstance->addLog('Cant read object ' . $this->_id, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'aa7f02d2');
            $this->_data = null;
            return null;
        }
        $this->_metrologyInstance->addLog('Object read size ' . $this->_id . ' ' . strlen($this->_data) . '/' . $maxLimit, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'b1ca0788');

        // Check the size, if truncated don't check the hash of the object.
        if (strlen($this->_data) >= $maxLimit) {
            $this->_data = null;
            return null;
        }

        // Calculate the hash.
        $hash = $this->_nebuleInstance->getFromDataNID($this->_data, $hashAlgo);
        if ($hash === $this->_id) {
            $this->_metrologyInstance->addObjectVerify();
            $this->_haveData = true;
            return $this->_data;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitCheckObjectHash')) {
            $this->_metrologyInstance->addLog('Warning - Invalid object hash ' . $this->_id, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd2e4f3be');
            $this->_haveData = true;
            return $this->_data;
        }

        // Invalid hash = delete the object.
        $this->_data = null;
        $this->_metrologyInstance->addLog('Delete unconsistency object ' . $this->_id . ' ' . $hashAlgo . ':' . $hash, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '8f30c4c0');
        $this->_ioInstance->unsetObject($this->_id);
        return null;
    }

    /**
     * Lit et déchiffre un contenu protégé.
     * La clé symétrique est déchiffrée via l'entité courante, l'IV est dérivé de la
     * clé et de l'objet, et la vérification finale porte sur l'empreinte du contenu
     * en clair : H(clair) == OID. C'est la vérification ultime, le NID virtuel de la
     * clé ne pouvant pas auto-vérifier le matériau de clé.
     *
     * @param integer $limit limite de lecture du contenu de l'objet.
     * @return string|null
     */
    protected function _getProtectedContent(int $limit = 0): ?string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_haveData) {
            return $this->_data;
        }

        // Si non protégé, ou sans accès pour l'entité courante, retourne le contenu non déchiffré.
        if (!$this->_getMarkProtected()
            || $this->_idProtected === '0'
            || $this->_idUnprotected === '0'
            || $this->_idProtectedKey === '0'
            || $this->_idUnprotectedKey === '0'
        ) {
            return $this->_getUnprotectedContent($limit);
        }

        $this->_metrologyInstance->addLog('Get protected content : ' . $this->_idUnprotected, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'f5b1872d');

        // Lit la clé chiffrée pour l'entité courante.
        $codeKey = $this->_ioInstance->getObject($this->_idProtectedKey, 0);
        if ($codeKey === false
            || $codeKey === ''
        ) {
            $this->_metrologyInstance->addLog('Error get protected key content : ' . $this->_idProtectedKey, Metrology::LOG_LEVEL_ERROR, __METHOD__, '21d5ead8');
            return null;
        }
        $hash = $this->_nebuleInstance->getFromDataNID($codeKey);
        if ($hash !== $this->_idProtectedKey) {
            $this->_metrologyInstance->addLog('Error get protected key content : ' . $this->_idProtectedKey, Metrology::LOG_LEVEL_ERROR, __METHOD__, '7f03457f');
            $this->_metrologyInstance->addLog('Protected key content hash : ' . $hash, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f41c378c');
            return null;
        }

        // Déchiffrement (asymétrique) de la clé de chiffrement du contenu.
        $ghost = $this->_entitiesInstance->getGhostEntityInstance();
        if ($ghost === null
            || !$ghost->getIsUnlocked()
        ) {
            $this->_metrologyInstance->addLog('Error get protected content, entity locked', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '528ea0da');
            return null;
        }
        $key = $ghost->decrypt($codeKey);
        if ($key === '') {
            $this->_metrologyInstance->addLog('Error get unprotected key content : ' . $this->_idProtectedKey, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'daff00e0');
            return null;
        }

        // Lit l'objet chiffré.
        $maxLimit = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        if ($limit === 0 || $limit > $maxLimit) {
            $limit = $maxLimit;
        }
        $code = $this->_ioInstance->getObject($this->_idProtected, $limit);
        if ($code === false
            || $code === ''
        ) {
            $this->_metrologyInstance->addLog('Error get protected data content : ' . $this->_idProtected, Metrology::LOG_LEVEL_ERROR, __METHOD__, '13f7b8f9');
            return null;
        }
        $hash = $this->_nebuleInstance->getFromDataNID($code);
        if ($hash !== $this->_idProtected) {
            $this->_metrologyInstance->addLog('Error get protected data content : ' . $this->_idProtected, Metrology::LOG_LEVEL_ERROR, __METHOD__, '3998a68d');
            $this->_metrologyInstance->addLog('Protected data content hash : ' . $hash, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a7f2b339');
            return null;
        }

        // Résout la suite symétrique portée par le registre de protection.
        $suiteSym = References::SUITES_SYMMETRIC_NAME[$this->_idSuiteSymmetric] ?? '';
        if ($suiteSym === '') {
            $this->_metrologyInstance->addLog('Error get protected content, unknown symmetric suite : ' . $this->_idSuiteSymmetric, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ee1d9b41');
            return null;
        }

        // Déchiffre le contenu : l'IV est dérivé de la clé et de l'objet, jamais transporté.
        $hexIV = $this->_cryptoInstance->deriveIV($key, $this->_idUnprotected);
        $data = $this->_cryptoInstance->decrypt($code, $suiteSym, bin2hex($key), $hexIV);
        if ($data === '') {
            $this->_metrologyInstance->addLog('Error decrypt protected data content : ' . $this->_idProtected, Metrology::LOG_LEVEL_ERROR, __METHOD__, '573f0a5c');
            return null;
        }

        // Calcul l'empreinte des données : vérification finale de la clé et du contenu.
        $hash = $this->_nebuleInstance->getFromDataNID($data);
        if ($hash != $this->_idUnprotected) {
            $this->_metrologyInstance->addLog('Error get unprotected data content : ' . $this->_idUnprotected, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f4e5015c');
            $this->_metrologyInstance->addLog('Unprotected data content hash : ' . $hash, Metrology::LOG_LEVEL_ERROR, __METHOD__, '5737927d');
            return null;
        }

        unset($code, $key, $hexIV, $codeKey, $hash);
        $this->_data = $data;
        $this->_haveData = true;
        return $data;
    }

    /**
     * Vide le cache de données du contenu de l'objet.
     * Ca ne supprime pas l'objet ou son contenu mais juste la copie du contenu en mémoire.
     * Cette fonction peut être utilisé lorsque l'on veut réduire la mémoire utilisée quand on manipule beaucoup d'objets un peu volumineux.
     *
     * @return void
     */
    public function flushDataCache(): void {
        $this->_data = null;
        $this->_haveData = false;
        $this->_code = '';
        $this->_haveCode = false;
    }

    /**
     * Lit la première ligne du contenu d'un (autre) objet nebule, extrait une chaine de texte imprimable.
     *
     * @param string $id
     * @return string
     */
    protected function _readOneLineOtherObject(string $id): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($id === '' || !$this->_ioInstance->checkObjectPresent($id)) {
            return '';
        }

        $instance = $this->_cacheInstance->newNodeByType($id);
        $text = substr(trim((string)strtok(htmlspecialchars($instance->getContent(0)), "\n")), 0, 1024);
        if (extension_loaded('mbstring')) {
            $text = mb_convert_encoding($text, 'UTF-8');
        } else {
            $this->_metrologyInstance->addLog('mbstring extension not installed or activated!', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c2becfad');
        }
        return $text;
    }

    /**
     * Lit la première ligne du contenu de l'objet nebule, extrait une chaine de texte imprimable.
     *
     * @param integer $limit
     * @return string
     */
    public function readOneLineAsText(int $limit = 0): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_ioInstance->checkObjectPresent($this->_id)) {
            return '';
        }

        if ($limit === 0) {
            $limit = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        }
        if ($limit < 4) {
            $limit = 4;
        }

        $text = trim((string)strtok(htmlspecialchars($this->getContent($limit)), "\n"));
        if (extension_loaded('mbstring')) {
            $text = mb_convert_encoding($text, 'UTF-8');
        } else {
            $this->_metrologyInstance->addLog('mbstring extension not installed or activated!', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c2becfad');
        }

        if (strlen($text) > $limit) {
            $text = substr($text, 0, ($limit - 3)) . '...';
        }

        return $text;
    }

    /**
     * Lit le contenu de l'objet nebule, extrait une chaine de texte imprimable.
     *
     * @param integer $limit
     * @return string
     */
    public function readAsText(int $limit = 0): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_ioInstance->checkObjectPresent($this->_id)) {
            return '';
        }
        if ($limit < 4) {
            $limit = 4;
        }

        $text = trim((string)htmlspecialchars($this->getContent($limit + 4)));
        if (extension_loaded('mbstring')) {
            $text = mb_convert_encoding($text, 'UTF-8');
        } else {
            $this->_metrologyInstance->addLog('mbstring extension not installed or activated!', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c2becfad');
        }

        if (strlen($text) > $limit) {
            $text = substr($text, 0, ($limit - 3)) . '...';
        }
        return $text;
    }

    /**
     * Link - Read links, parse and filter each link.
     * Normal read: a suppression link x signed by the ghost entity is taken
     * into account, see _checkSignersEligibleToSuppress(). Reserved to the
     * entity data reads; the instance resolution reads use getLinksRestricted().
     * @param array  $links
     * @param array  $filter
     * @param string $socialClass
     * @param bool   $withInvalidLinks
     * @param bool   $withLinkX
     * @return void
     */
    public function getLinks(array &$links, array $filter, string $socialClass = '', bool $withInvalidLinks = false, bool $withLinkX = false): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_getLinks($links, $filter, $socialClass, $withInvalidLinks, $withLinkX, false);
    }

    /**
     * Link - Read links in restricted mode, parse and filter each link.
     * The ghost entity is not taken into account as suppressor of the links x:
     * a suppression signed by the ghost entity never interferes with this
     * read. Reserved to the instance resolution reads: authorities
     * designations, options, code branch, applications activation, structural
     * reads of the entities. The ghost entity suppression only masks a link
     * for the entity data reads, see getLinks().
     * @param array  $links
     * @param array  $filter
     * @param string $socialClass
     * @param bool   $withInvalidLinks
     * @param bool   $withLinkX
     * @return void
     */
    public function getLinksRestricted(array &$links, array $filter, string $socialClass = '', bool $withInvalidLinks = false, bool $withLinkX = false): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_getLinks($links, $filter, $socialClass, $withInvalidLinks, $withLinkX, true);
    }

    /**
     * Link - Core of the links read used by getLinks() and getLinksRestricted().
     * @param array  $links
     * @param array  $filter
     * @param string $socialClass
     * @param bool   $withInvalidLinks
     * @param bool   $withLinkX
     * @param bool   $restricted
     * @return void
     */
    private function _getLinks(array &$links, array $filter, string $socialClass, bool $withInvalidLinks, bool $withLinkX, bool $restricted): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id === '0'
                || !$this->_ioInstance->checkLinkPresent($this->_id)
        ) {
            return;
        }

        $lines = $this->_ioInstance->getBlockLinks($this->_id, '', 0);
        if (count($lines) === 0) {
            return;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitListInvalidLinks')) {
            $withInvalidLinks = false;
        }

        $concealedExtracted = false;
        foreach ($lines as $line) {
            $bloc = $this->_cacheInstance->newBlockLink($line, Cache::TYPE_BLOCLINK);
            if ($bloc->getValidStructure()
                    && ($bloc->getValid() || $withInvalidLinks)
            ) {
                $newLinks = $bloc->getLinks();
                if ($this->_extractConcealedLinks($newLinks)) {
                    $concealedExtracted = true;
                }
                $this->_filterLinksByStructure($newLinks, $filter);
                $links = array_merge($links, $newLinks);
            } else {
                $this->_cacheInstance->unsetOnCache($line, Cache::TYPE_BLOCLINK);
            }
        }
        // Dédoublonne après fusion de toutes les lignes : plusieurs marques
        // d'un même registre dissimulé peuvent vivre dans des blocs distincts.
        if ($concealedExtracted) {
            $this->_dedupeConcealedLinks($links);
        }
        $this->_filterLinksByX($links, $withLinkX, $restricted);
        $this->_socialInstance->arraySocialFilter($links, $socialClass);
    }

    /**
     * Extrait les registres dissimulés portés par les marques de dissimulation (type c).
     * Les marques destinées à l'entité courante ou au fantôme, si l'entité est
     * déverrouillée, sont remplacées par le registre dissimulé qu'elles portent —
     * le clone préserve l'instance de cache, qui reste une marque non extraite pour
     * tout autre lecteur de la session. Les marques destinées à d'autres entités
     * restent opaques : elles indiquent qu'un node participe à des liens
     * dissimulés, sans rien livrer. Les marques de l'entité courante non
     * déchiffrables — entité verrouillée ou registre corrompu — sont ignorées.
     * L'option permitObfuscatedLink à faux ignore tous les registres c.
     * Le dédoublonnage des registres extraits n'est pas fait ici : les marques
     * d'un même registre peuvent être portées par des blocs distincts, il est
     * fait par l'appelant sur l'ensemble des liens fusionnés (cf
     * _dedupeConcealedLinks).
     *
     * @param array $links
     * @return boolean au moins un registre dissimulé a été extrait
     */
    protected function _extractConcealedLinks(array &$links): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (count($links) === 0) {
            return false;
        }
        if (!$this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
            foreach ($links as $i => $link) {
                if (($link->getParsed()['bl/rl/req'] ?? '') === 'c') {
                    unset($links[$i]);
                }
            }
            return false;
        }

        // Les entités lectrices candidates : courante puis fantôme, avec leur état.
        $readerEIDs = array();
        $readerInstances = array();
        $current = $this->_nebuleInstance->getCurrentEntityInstance();
        if ($current !== null) {
            $readerEIDs[$current->getID()] = true;
            if ($current->getIsUnlocked()) {
                $readerInstances[$current->getID()] = $current;
            }
        }
        $ghost = $this->_entitiesInstance->getGhostEntityInstance();
        if ($ghost !== null) {
            $readerEIDs[$ghost->getID()] = true;
            if ($ghost->getIsUnlocked()) {
                $readerInstances[$ghost->getID()] = $ghost;
            }
        }

        $extracted = false;
        foreach ($links as $i => $link) {
            if (($link->getParsed()['bl/rl/req'] ?? '') !== 'c') {
                continue;
            }
            $recipientEID = $link->getParsed()['bl/rl/nid4'] ?? '';
            if (!isset($readerEIDs[$recipientEID])) {
                // Marque destinée à une autre entité : reste opaque.
                continue;
            }
            if (!isset($readerInstances[$recipientEID])) {
                // Marque destinataire mais entité verrouillée : invisible.
                unset($links[$i]);
                continue;
            }
            // Clone l'instance de cache avant extraction : le registre extrait
            // n'existe que pour ce lecteur, jamais pour la copie en cache.
            $extractedLink = clone $link;
            if (!$extractedLink->decrypt($readerInstances[$recipientEID])) {
                // Destinataire mais registre corrompu : invisible.
                unset($links[$i]);
                continue;
            }
            $links[$i] = $extractedLink;
            $extracted = true;
        }

        return $extracted;
    }

    /**
     * Dédoublonne les registres dissimulés extraits d'un même registre de lien.
     * Un même registre dissimulé peut être porté par plusieurs marques — rotation
     * du masquage, doublon clair et dissimulé — : le plus récent par chronologie
     * de bloc l'emporte, même règle que la rotation des registres de protection.
     * Les groupes sans registre extrait ne sont pas touchés : le comportement des
     * liens clairs multi-portés reste inchangé.
     *
     * @param array $links
     * @return void
     */
    protected function _dedupeConcealedLinks(array &$links): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $groups = array();
        foreach ($links as $i => $link) {
            $parsed = $link->getParsed();
            $key = $parsed['bl/rl'] ?? '';
            if ($key === '') {
                continue;
            }
            $groups[$key][] = $i;
        }
        foreach ($groups as $group) {
            if (count($group) < 2) {
                continue;
            }
            $hasExtracted = false;
            foreach ($group as $i) {
                if ($links[$i]->getExtracted()) {
                    $hasExtracted = true;
                    break;
                }
            }
            if (!$hasExtracted) {
                continue;
            }
            $keep = $group[0];
            $keepParsedBloc = $links[$keep]->getBlocLink()->getParsed();
            foreach ($group as $i) {
                $parsedBloc = $links[$i]->getBlocLink()->getParsed();
                if ($this->dateCompare(
                        $keepParsedBloc['bl/rc/mod'], $keepParsedBloc['bl/rc/chr'],
                        $parsedBloc['bl/rc/mod'], $parsedBloc['bl/rc/chr']) < 0
                ) {
                    $keep = $i;
                    $keepParsedBloc = $parsedBloc;
                }
            }
            foreach ($group as $i) {
                if ($i !== $keep) {
                    unset($links[$i]);
                }
            }
        }
    }

    /**
     * Filter links when a newer same link in X exists.
     * The X link is only taken into account if its signer is allowed to suppress the target link,
     * see _checkSignersEligibleToSuppress().
     * The links are grouped by logical link: same RL with same chronology, as carried by one or
     * more block links. The signers of all the block instances of a logical link are aggregated,
     * so the block links layout - split or merged blocks - never changes the suppression result.
     * In restricted mode, the current ghost entity is not an allowed suppressor, see
     * getLinksRestricted().
     * @param array $links
     * @param bool  $withLinkX
     * @param bool  $restricted
     * @return void
     */
    protected function _filterLinksByX(array &$links, bool $withLinkX = false, bool $restricted = false): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Group the instances by logical link and aggregate their signers.
        $logicalKeys = array();
        $logicalSigners = array();
        foreach ($links as $i => $link) {
            $parsedBloc = $link->getBlocLink()->getParsed();
            $key = $link->getParsed()['bl/rl'] . '|' . $parsedBloc['bl/rc/mod'] . '>' . $parsedBloc['bl/rc/chr'];
            $logicalKeys[$i] = $key;
            if (!isset($logicalSigners[$key])) {
                $logicalSigners[$key] = array();
            }
            $logicalSigners[$key] = array_unique(array_merge($logicalSigners[$key], $link->getSignersEID()));
        }

        // Remove a common link when a newer same link in X exists.
        $suppressedKeys = array();
        foreach ($links as $i => $linkToCheck) {
            if ($linkToCheck->getParsed()['bl/rl/req'] === 'x') {
                continue;
            }
            $parsedCheckBloc = $linkToCheck->getBlocLink()->getParsed();
            foreach ($links as $j => $linkToCompare) {
                if ($linkToCompare->getParsed()['bl/rl/req'] !== 'x') {
                    continue;
                }
                if (substr($linkToCheck->getParsed()['bl/rl'], 1) !== substr($linkToCompare->getParsed()['bl/rl'], 1)) {
                    continue;
                }
                $parsedCompareBloc = $linkToCompare->getBlocLink()->getParsed();
                $compare = $this->dateCompare(
                        $parsedCheckBloc['bl/rc/mod'], $parsedCheckBloc['bl/rc/chr'],
                        $parsedCompareBloc['bl/rc/mod'], $parsedCompareBloc['bl/rc/chr']);
                if ($compare >= 0) {
                    continue;
                }
                if (!$this->_checkSignersEligibleToSuppress($logicalSigners[$logicalKeys[$i]], $logicalSigners[$logicalKeys[$j]], $restricted)) {
                    continue;
                }
                $suppressedKeys[$logicalKeys[$i]] = true;
                continue 2;
            }
        }
        foreach ($links as $i => $link) {
            if (isset($suppressedKeys[$logicalKeys[$i]])) {
                unset($links[$i]);
            }
        }
        // Cleaning x links
        if (!$withLinkX) {
            foreach ($links as $i => $link) {
                if ($link->getParsed()['bl/rl/req'] === 'x') {
                    unset($links[$i]);
                }
            }
        }
    }

    /**
     * Check if the signer(s) of a suppression link X is allowed to suppress the target link.
     * Allowed cases:
     * - the signers of the target link have all signed the X link too: a signer of the original
     *   link can suppress its own link, and on a multi-signed original link the suppression
     *   requires that all its signers have also signed the X link;
     * - a local authority has signed the X link;
     * - the current ghost entity has signed the X link, only on normal (non restricted) reads.
     * The multi-signature of the X link has an OR semantic: one eligible signature is enough.
     * The signers are the ones of the logical links: aggregated over the block links carriers.
     * @param LinkRegister $linkTarget
     * @param LinkRegister $linkX
     * @param boolean $restricted
     * @return boolean
     */
    protected function _checkSignerEligibleToSuppress(LinkRegister $linkTarget, LinkRegister $linkX, bool $restricted = false): bool {
        return $this->_checkSignersEligibleToSuppress($linkTarget->getSignersEID(), $linkX->getSignersEID(), $restricted);
    }

    /**
     * Check if the signers of a suppression link X are allowed to suppress a target link.
     * Same eligibility rules as _checkSignerEligibleToSuppress(), applied on the signers
     * of the logical links.
     * @param array $targetSigners
     * @param array $xSigners
     * @param boolean $restricted
     * @return boolean
     */
    protected function _checkSignersEligibleToSuppress(array $targetSigners, array $xSigners, bool $restricted = false): bool {
        if (count($xSigners) === 0) {
            return false;
        }

        // Case of the signers of the original link.
        if (count($targetSigners) !== 0
            && count(array_diff($targetSigners, $xSigners)) === 0
        ) {
            return true;
        }

        // Case of a local authority.
        $localAuthorities = $this->_authoritiesInstance->getLocalAuthoritiesID();
        foreach ($xSigners as $signer) {
            if (in_array($signer, $localAuthorities, true)) {
                return true;
            }
        }

        // Case of the current ghost entity, only on normal (non restricted) reads.
        if (!$restricted) {
            $ghostEID = $this->_entitiesInstance->getGhostEntityEID();
            if ($ghostEID !== '' && in_array($ghostEID, $xSigners, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array $links
     * @param array $filter
     * @return void
     */
    protected function _filterLinksByStructure(array &$links, array $filter): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        foreach ($links as $i => $link) {
            if (!$this->_filterLinkByStructure($link, $filter)) {
                unset($links[$i]);
            }
        }
    }

    /**
     * Test if a link match a filter.
     * Filtering on have bl/rl/req, bl/rl/nid1, bl/rl/nid2, bl/rl/nid3, bl/rl/nid4, bl/rl/nid*, bs/rs1/eid, or not have.
     * TODO revoir pour les liens de type x...
     *
     * @param LinkRegister $link
     * @param array        $filter
     * @return bool
     */
    protected function _filterLinkByStructure(LinkRegister $link, array $filter): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $parsedLink = $link->getParsed();

        foreach ($filter as $fieldName => $filterValue) {
            $fieldValue = '';
            // Les champs de signature (bs/rs*) sont portés par le bloc de liens,
            // pas par le registre de lien : ils sont lus depuis le parse du bloc.
            if (str_starts_with($fieldName, 'bs/')) {
                $parsedBloc = $link->getBlocLink()->getParsed();
                if (isset($parsedBloc[$fieldName])) {
                    $fieldValue = $parsedBloc[$fieldName];
                }
            } elseif (isset($parsedLink[$fieldName])) {
                $fieldValue = $parsedLink[$fieldName];
            }

            if (is_array($filterValue)) {
                $listFilterValues = $filterValue;
            } elseif (is_string($filterValue)) {
                $listFilterValues = array($filterValue);
            } else {
                continue;
            }

            if ($fieldName === 'bl/rl/req') {
                $listFilterValues[] = 'x';
            }

            $onList = false;
            foreach ($listFilterValues as $value) {
                if ($fieldValue === $value) {
                    $onList = true;
                    break;
                }
            }
            if (!$onList) {
                return false;
            }
        }
        return true;
    }


    /**
     * Retourne un tableau d'objets de type Link ou un tableau vide si ça se passe mal.
     * Un filtre simple est réalisé lors de l'extraction des liens.
     * Le filtre social utilise la classe demandée, ou la classe par défaut si vide.
     *
     * @param string $eid
     * @param string $chr
     * @param string $req
     * @param string $nid1
     * @param string $nid2
     * @param string $nid3
     * @param string $nid4
     * @param string $socialClass
     * @return array:Link
     */
    public function getLinksOnFields(string $eid = '', string $chr = '', string $req = '', string $nid1 = '', string $nid2 = '', string $nid3 = '', string $nid4 = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('get links for nid=' . $this->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_getLinksOnFields($eid, $chr, $req, $nid1, $nid2, $nid3, $nid4, $socialClass, false);
    }

    /**
     * Link - Read links on exact fields in restricted mode.
     * Same fields filtering as getLinksOnFields(); the ghost entity is not
     * taken into account as suppressor of the links x, see getLinksRestricted().
     *
     * @param string $eid
     * @param string $chr
     * @param string $req
     * @param string $nid1
     * @param string $nid2
     * @param string $nid3
     * @param string $nid4
     * @param string $socialClass
     * @return array:Link
     */
    public function getLinksOnFieldsRestricted(string $eid = '', string $chr = '', string $req = '', string $nid1 = '', string $nid2 = '', string $nid3 = '', string $nid4 = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('get links for nid=' . $this->getID(), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_getLinksOnFields($eid, $chr, $req, $nid1, $nid2, $nid3, $nid4, $socialClass, true);
    }

    /**
     * Link - Core of the links read on exact fields, used by getLinksOnFields()
     * and getLinksOnFieldsRestricted().
     *
     * @param string $eid
     * @param string $chr
     * @param string $req
     * @param string $nid1
     * @param string $nid2
     * @param string $nid3
     * @param string $nid4
     * @param string $socialClass
     * @param bool   $restricted
     * @return array:Link
     */
    private function _getLinksOnFields(string $eid, string $chr, string $req, string $nid1, string $nid2, string $nid3, string $nid4, string $socialClass, bool $restricted): array {
        if (!$this->_ioInstance->checkLinkPresent($this->_id)) {
            return array();
        }

        $links = array();
        $filter = array();

        if ($eid !== '') {
            $filter['bs/rs1/eid'] = $eid;
        }
        if ($chr !== '') {
            $filter['bl/rc/chr'] = $chr;
        }
        if ($req !== '') {
            $filter['bl/rl/req'] = $req;
        }
        if ($nid1 !== '') {
            $filter['bl/rl/nid1'] = $nid1;
        }
        if ($nid2 !== '') {
            $filter['bl/rl/nid2'] = $nid2;
        }
        if ($nid3 !== '') {
            $filter['bl/rl/nid3'] = $nid3;
        }
        if ($nid4 !== '') {
            $filter['bl/rl/nid4'] = $nid4;
        }

        $this->_getLinks($links, $filter, $socialClass, false, false, $restricted);
        return $links;
    }

    /**
     * Try to find an update NID for the current NID. Empty if not found.
     *
     * @param boolean $present
     * @param boolean $synchro
     * @param string  $social
     * @return string
     */
    public function getUpdateNID(bool $present = true, bool $synchro = false, string $social = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $exclude = array();
        $oneLevelUpdate = $this->_findUpdate($this->_id, 0, $exclude, $social, $present, $synchro);
        if ($oneLevelUpdate !== '') {
            return $oneLevelUpdate;
        }
        return '';
    }

    /**
     * Try to find a new level of update for an object.
     * Internal function which try to :
     * 1) If max update following is not reached, find list of update links ;
     * 2) Recall the function with each element of the list to search for deepest update, not empty ;
     * 3) If no deeper update found, check current NID validity. If OK, return NID, or return empty.
     *
     * @param string $nid
     * @param int    $level
     * @param array  $exclude
     * @param string $socialClass
     * @param bool   $present
     * @param bool   $synchro
     * @return string
     */
    private function _findUpdate(string $nid, int $level, array &$exclude, string $socialClass, bool $present = true, bool $synchro = false): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $level++;
        $links = array();
        if ($level < $this->_configurationInstance->getOptionAsInteger('linkMaxFollowedUpdates')) {
            $filter = array(
                    'bl/rl/req' => 'u',
                    'bl/rl/nid1' => $nid,
                    'bl/rl/nid3' => '',
                    'bl/rl/nid4' => '',
            );
            $this->getLinks($links, $filter, $socialClass);
            $this->_arrayDateSort($links);
        }

        foreach ($links as $link) {
            $nid2 = $link->getParsed()['bl/rl/nid2'];
            $nid2Update = '';
            if (!isset($exclude[$nid2])) {
                $nid2Update = $this->_findUpdate($nid2, $level, $exclude, $socialClass, $present, $synchro);
            }
            if ($nid2Update !== '') {
                return $nid2Update;
            }
            $exclude[$nid2] = null;
        }

        if (!$present || $this->_ioInstance->checkObjectPresent($nid)) {
            return $nid;
        } elseif ($synchro) {
            $instance = $this->_cacheInstance->newNodeByType($nid);
            $instance->syncObject();
            if ($this->_ioInstance->checkObjectPresent($nid)) {
                return $nid;
            }
        }
        return '';
    }


    private function _getReferencedByLinks(string $reference = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($reference === '') {
            $reference = References::REFERENCE_NEBULE_REFERENCE;
        }

        if (!self::checkNID($reference)) {
            $reference = $this->_nebuleInstance->getFromDataNID($reference);
        }

        $list = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $this->_id,
                'bl/rl/nid3' => $reference,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($list, $filter, $socialClass, false);

        return $list;
    }

    private function _getReferenceToLinks(string $reference = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($reference === '') {
            $reference = References::REFERENCE_NEBULE_REFERENCE;
        }

        if (!self::checkNID($reference)) {
            $reference = $this->_nebuleInstance->getFromDataNID($reference);
        }

        $list = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid2' => $this->_id,
                'bl/rl/nid3' => $reference,
                'bl/rl/nid4' => '',
        );
        $this->getLinks($list, $filter, $socialClass, false);

        return $list;
    }

    public function getReferencedLinks(string $reference = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_getReferencedByLinks($reference, $socialClass);
    }

    public function getReferencedNID(string $reference = '', string $socialClass = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $links = $this->getReferencedLinks($reference, $socialClass);
        if (count($links) === 0) {
            return '';
        }

        // Ne garde que le lien le plus récent.
        $link = $this->getYoungestLink($links);
        if ($link === null) {
            return '';
        }
        return $link->getParsed()['bl/rl/nid2'];
    }

    public function getReferencedOrSelfNID(string $reference = '', string $socialClass = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $nid = $this->getReferencedNID($reference, $socialClass);
        if ($nid === '') {
            return $this->_id;
        }
        return $nid;
    }

    public function getReferencedSID(string $reference = '', string $socialClass = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $links = $this->getReferencedLinks($reference, $socialClass);
        $link = end($links);
        if (!is_a($link, '\Nebule\Library\LinkRegister')) {
            return '';
        }
        return $link->getParsed()['bs/rs1/eid'];
    }

    public function getReferencedListSID(string $reference = '', string $socialClass = ''): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $links = $this->getReferencedLinks($reference, $socialClass);
        $link = end($links);
        $list = array();
        $listOK = array();
        if (!is_a($link, '\Nebule\Library\LinkRegister')) {
            return array();
        }
        foreach ($links as $link) {
            if (!isset($listOK[$link->getParsed()['bs/rs1/eid']])) {
                $list[] = $link->getParsed()['bs/rs1/eid'];
                $listOK[$link->getParsed()['bs/rs1/eid']] = true;
            }
        }
        return $list;
    }

    /**
     * Cherche l'instance de l'objet par référence.
     * Si pas trouvé, retourne l'instance de l'objet sur lequel s'effectue la recherche.
     * Si le type de référence $reference n'est pas précisée, utilise References::REFERENCE_NEBULE_REFERENCE.
     *
     * @param string $reference
     * @param string $socialClass
     * @return Node
     */
    public function getReferencedObjectInstance(string $reference = '', string $socialClass = ''): self {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ref=' . $reference, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getTypedInstanceFromNID($this->getReferencedOrSelfNID($reference, $socialClass));
    }

    /**
     * Cherche l'instance de l'objet référencé en cascade sur plusieurs classes sociales.
     * Les classes sociales de $socialClasses sont essayées dans l'ordre jusqu'à trouver un lien de
     * référence ; la première réponse trouvée est retournée. Si aucune classe ne trouve de lien,
     * retourne l'instance de l'objet sur lequel s'effectue la recherche.
     * Si le type de référence $reference n'est pas précisée, utilise References::REFERENCE_NEBULE_REFERENCE.
     *
     * @param string $reference
     * @param array  $socialClasses
     * @return Node
     */
    public function getReferencedObjectInstanceBySocialClasses(string $reference = '', array $socialClasses = self::REFERENCED_SEARCH_SOCIAL_CLASSES): self {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ref=' . $reference, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        foreach ($socialClasses as $socialClass) {
            $nid = $this->getReferencedNID($reference, $socialClass);
            if ($nid !== '') {
                return $this->getTypedInstanceFromNID($nid);
            }
        }
        return $this->getTypedInstanceFromNID($this->_id);
    }

    /**
     * Cherche si l'objet est une référence.
     * Si le type de référence $reference n'est pas précisée, utilise References::REFERENCE_NEBULE_REFERENCE.
     * Les références sont converties en hash en hexadécimal.
     * Si la référence est un texte en hexadécimal, c'est-à-dire un ID d'objet, alors c'est utilisé directement.
     *
     * @param string $reference
     * @param string $socialClass
     * @return boolean
     */
    public function getIsReferencedBy(string $reference = '', string $socialClass = 'all'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = $this->_getReferencedByLinks($reference, $socialClass);
        return (count($links) !== 0);
    }

    /**
     * Cherche si l'objet est référencé par une autre objet.
     * Si le type de référence $reference n'est pas précisée, utilise References::REFERENCE_NEBULE_REFERENCE.
     * Les références sont converties en hash en hexadécimal.
     * Si la référence est un texte en hexadécimal, c'est-à-dire un ID d'objet, alors c'est utilisé directement.
     *
     * @param string $reference
     * @param string $socialClass
     * @return boolean
     */
    public function getIsReferenceTo(string $reference = '', string $socialClass = 'all'): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = $this->_getReferenceToLinks($reference, $socialClass);
        return (count($links) !== 0);
    }

    /**
     * Cherche l'ID de l'objet qui référence l'objet courant.
     * Si pas trouvé, retourne l'ID de l'objet sur lequel s'effectue la recherche.
     * Si le type de référence $reference n'est pas précisée, utilise References::REFERENCE_NEBULE_REFERENCE.
     *
     * @param string $reference
     * @param string $socialClass
     * @return string
     */
    public function getReferenceToObjectID(string $reference = '', string $socialClass = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $links = $this->_getReferenceToLinks($reference, $socialClass);
        if (count($links) === 0) {
            return $this->_id;
        }
        $link = end($links);
        if (!$link instanceof \Nebule\Library\LinkRegister) {
            return $this->_id;
        }
        return $link->getParsed()['bl/rl/nid1'];
    }


    /**
     * Synchronisation de l'objet.
     *
     * @param boolean $hardSync
     * @param string  $socialClass
     * @return boolean
     * TODO
     */
    public function syncObject(bool $hardSync = false, string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($hardSync !== true) {
            $hardSync = false;
        }

        // Vérifie que l'objet ne soit pas déjà présent.
        if ($this->_ioInstance->checkObjectPresent($this->_id)) {
            return true;
        }

        // Vérifie si autorisé.
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitSynchronizeObject'))) {
            return false;
        }

        // Liste les liens à la recherche de la propriété de localisation.
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_LOCALISATION),
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass, false);

        // Fait une recherche sur d'autres types de hash si celui par défaut ne renvoie rien.
        if (count($links) === 0
                && $this->_configurationInstance->getOptionAsBoolean('permitListOtherHash')
        ) {
            // TODO
        }
        if (count($links) === 0) {
            return false;
        }

        // Fait un tri par pertinance sociale.
        // TODO

        // Extrait le contenu des objets de propriété.
        foreach ($links as $i => $l) {
            $localisations[$i] = $this->_readOneLineOtherObject($l->getParsed()['bl/rl/nid2']);
        }

        // Synchronisation
        foreach ($localisations as $localisation) {
            // Lecture de l'objet.
            $data = $this->_ioInstance->getObject($this->_id, 0, $localisation);
            // Écriture de l'objet.
            $this->_ioInstance->setObject($this->_id, $data);
        }

        unset($localisations, $localisation);
        return true;
    }

    private bool $syncLinkAntiLoop = false;

    /**
     * Synchronisation des liens de l'objet.
     *
     * @param boolean $hardSync
     * @param string  $socialClass
     * @return boolean
     * TODO
     */
    public function syncLinks(bool $hardSync = false, string $socialClass = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions ' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // Anti loop.
        if ($this->syncLinkAntiLoop) {
            return false;
        }
        $this->syncLinkAntiLoop = true;

        // Vérifie si autorisé.
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitSynchronizeLink'))) {
            return false;
        }

        // Liste les liens à la recherche de la propriété de localisation.
        $links = array();
        $filter = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid3' => $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_LOCALISATION),
                'bl/rl/nid4' => '',
        );
        $this->getLinks($links, $filter, $socialClass, false);

        // Fait une recherche sur d'autres types de hash si celui par défaut ne renvoie rien.
        /*if (sizeof($links) == 0
            && $this->_configuration->getOptionAsBoolean('permitListOtherHash')
        ) {
            // TODO
        }*/
        if (count($links) === 0) {
            return false;
        }

        // Fait un tri par pertinence sociale.
        // TODO

        // Extrait le contenu des objets de propriété.
        $localisations = array_map(function ($l) {
            return $this->_readOneLineOtherObject($l->getParsed()['bl/rl/nid2']);
        }, $links);

        // Synchronisation
        foreach ($localisations as $localisation) {
            $links = $this->_ioInstance->getBlockLinks($this->_id, $localisation);
            $this->_metrologyInstance->addLog('Object links count read ' . $this->_id . ' ' . sizeof($links), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '88e0a52f');

            foreach ($links as $link) {
                $linkInstance = $this->_cacheInstance->newBlockLink($link);
                $linkInstance->write();
            }
        }

        $this->syncLinkAntiLoop = false;
        return true;
    }

    /**
     * Synchronise les liens de l'objet depuis des localisations explicites.
     * Contrairement à syncLinks(), les localisations ne sont pas lues dans les
     * propriétés de l'objet, mais sont données directement : c'est le cas des
     * liens d'options à lire depuis les localisations de l'entité de
     * subordination qui définit ces options pour l'entité locale.
     * Nécessite les options du groupe GroupSynchronizeObjectLinks.
     *
     * @param array $locations Liste de localisations.
     * @return boolean
     */
    public function syncLinksFromLocations(array $locations): bool {
        if ($this->_id === '0'
            || !$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObjectLinks')
        ) {
            return false;
        }

        $ok = false;
        foreach ($locations as $location) {
            if ($location === '' || !filter_var($location, FILTER_VALIDATE_URL)) {
                continue;
            }
            $links = $this->_ioInstance->getBlockLinks($this->_id, $location);
            $this->_metrologyInstance->addLog('Object links count read ' . $this->_id . ' ' . sizeof($links) . ' on ' . $location, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '88e0a52f');

            foreach ($links as $link) {
                $linkInstance = $this->_cacheInstance->newBlockLink($link);
                if ($linkInstance->write()) {
                    $ok = true;
                }
            }
        }
        return $ok;
    }

    /**
     * Synchronise l'objet depuis des localisations explicites.
     * Contrairement à syncObject(), les localisations ne sont pas lues dans
     * les propriétés de l'objet, mais sont données directement. Le contenu lu
     * est vérifié par son empreinte à l'écriture.
     * Nécessite les options du groupe GroupSynchronizeObject.
     *
     * @param array $locations Liste de localisations.
     * @return boolean
     */
    public function syncObjectFromLocations(array $locations): bool {
        if ($this->_id === '0'
            || $this->_ioInstance->checkObjectPresent($this->_id)
            || !$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObject')
        ) {
            return false;
        }

        foreach ($locations as $location) {
            if ($location === '' || !filter_var($location, FILTER_VALIDATE_URL)) {
                continue;
            }
            $data = $this->_ioInstance->getObject($this->_id, 0, $location);
            if ($data === false || $data === '' || $data === null) {
                continue;
            }
            if ($this->_ioInstance->setObject($this->_id, $data)) {
                $this->_metrologyInstance->addLog('Object sync from location ' . $this->_id . ' on ' . $location, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'cb451a76');
                return true;
            }
        }
        return false;
    }

    /**
     * Supprime l'objet si plus aucune entité ne l'utilise.
     * Le lien de suppression est créé même si l'objet n'est pas supprimé.
     *
     * @return boolean
     */
    public function deleteObject(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        $deleteObject = true;

        // Détecte si l'objet est protégé.
        $this->_getMarkProtected();
        $protected = ($this->_markProtectedChecked && $this->_cacheMarkProtected);
        if ($protected) {
            $id = $this->_idUnprotected;
        } else {
            $id = $this->_id;
        }

        $this->addLink('d>' . $this->_id);

        // Lit les liens.
        $links = array();
        $this->getLinks($links, array(), 'all', false);
        $entity = $this->_entitiesInstance->getGhostEntityEID();
        foreach ($links as $link) {
            // Vérifie si l'entité signataire du lien est l'entité courante.
            if ($link->getParsed()['bs/rs1/eid'] !== $entity) {
                // Si ce n'est pas l'entité courante, quitte.
                $this->_metrologyInstance->addAction('delobj', $id, false);
                $deleteObject = false;
            }
        }

        $r1 = false;
        $r2 = false;
        if ($deleteObject) {
            // Supprime l'objet.
            $r1 = $this->_ioInstance->unsetObject($id); // FIXME declare vars r1 r2
            $r2 = true;

            // Métrologie.
            $this->_metrologyInstance->addAction('delobj', $id, $r1);
        }

        // Si protégé.
        if ($protected) {
            $this->_metrologyInstance->addLog('Delete protected object ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'df362406');
            $id = $this->_idProtected;

            $this->addLink('d>' . $this->_id);

            // Lit les liens.
            $links = array();
            $this->getLinks($links, array(), 'all', false);
            $entity = $this->_entitiesInstance->getGhostEntityEID();
            foreach ($links as $link) {
                // Vérifie si l'entité signataire du lien est l'entité courante.
                if ($link->getParsed()['bs/rs1/eid'] !== $entity) {
                    // Si ce n'est pas l'entité courante, quitte.
                    $this->_metrologyInstance->addAction('delobj', $id, false);
                    $deleteObject = false;
                }
            }

            if ($deleteObject) {
                // Supprime l'objet.
                $r2 = $this->_ioInstance->unsetObject($id);

                // Métrologie.
                $this->_metrologyInstance->addAction('delobj', $id, $r2);
            }
        }
        unset($links, $entity, $link, $deleteObject);

        return ($r1 && $r2);
    }

    /**
     * Supprime un objet et ses liens.
     *
     * @return boolean
     * TODO faire une suppression de ses propres liens uniquement.
     */
    public function deleteObjectLinks(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        $this->addLink('d>' . $this->_id);

        $links = array();
        $this->getLinks($links, array(), 'all', false);
        $entity = $this->_entitiesInstance->getGhostEntityEID();
        foreach ($links as $link) {
            if ($link->getParsed()['bs/rs1/eid'] != $entity) {
                unset($links, $entity, $link);
                return false;
            }
        }

        unset($links, $entity, $link);

        $r = $this->_ioInstance->unsetObject($this->_id);

        $this->_metrologyInstance->addAction('delobj', $this->_id, $r);

        $this->_ioInstance->unsetLink($this->_id); // FIXME

        return $r;
    }

    /**
     * Supprime un objet.
     * Force l'opération si l'entité est autorisée à le faire.
     *
     * @return boolean
     */
    public function deleteForceObject(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        $this->addLink('d>' . $this->_id);

        $r = $this->_ioInstance->unsetObject($this->_id);

        $this->_metrologyInstance->addAction('delobj', $this->_id, $r);

        return $r;
    }

    /**
     * Supprime un objet et ses liens.
     * Force l'opération si l'entité est autorisée à le faire.
     */
    public function deleteForceObjectLinks() {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitCreateLink', 'unlocked'))) {
            return false;
        }

        // Supprime l'objet.
        $this->_ioInstance->unsetObject($this->_id);

        // Supprime les liens de l'objet.
        $this->_ioInstance->flushLinks($this->_id);
    }

    /**
     * Trie un tableau de liens en fonction des dates des liens.
     *
     * @param array $links
     * @return boolean
     */
    protected function _arrayDateSort(array &$links): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (count($links) === 0) {
            return false;
        }
        foreach ($links as $n => $t) {
            $linksDate[$n] = $t->getDate();
        }
        array_multisort($linksDate, SORT_STRING, SORT_DESC, $links);
        return true;
    }


    /**
     * Ecrit l'objet si non présent.
     *
     * @return boolean
     */
    public function write(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitCreateObject'))) {
            $this->_metrologyInstance->addLog('Write object no authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f5869664');
            return false;
        } // TODO

        // Si protégé.
        if ($this->_cacheMarkProtected) {
            $this->_metrologyInstance->addAction('addobj', $this->_id, false);
            $this->_metrologyInstance->addLog('Write objet error, protected.', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3b3255d5');
            return false;
        }

        // Si pas de données.
        if (!$this->_haveData) {
            $this->_metrologyInstance->addAction('addobj', '0', false);
            $this->_metrologyInstance->addLog('Write objet error, no data.', Metrology::LOG_LEVEL_ERROR, __METHOD__, '41f84b7f');
            return false;
        }

        // Bloque l'écriture si le contenu doit être supprimé sur marque :
        // la propagation du contenu marqué est stoppée à l'écriture.
        if ($this->_checkDeleteContentOnMark()) {
            $this->_metrologyInstance->addAction('addobj', $this->_id, false);
            $this->_metrologyInstance->addLog('Write object refused, marked danger or warning ' . $this->_id, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '4b7e0d32');
            return false;
        }

        $ok = $this->_ioInstance->setObject($this->_id, $this->_data);

        // vide les données.
        if (strlen($this->_data) > 1000000) {
            $this->_data = '';
            $this->_haveData = false;
        }

        if ($ok) {
            $this->_metrologyInstance->addAction('addobj', $this->_id, $ok);
            $this->_metrologyInstance->addLog('OK write objet ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'cddb5083');
        } else {
            $this->_metrologyInstance->addLog('cannot write objet ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '32b4a8f1');
        }

        return $ok;
    }

    public function addLink(string $rl, bool $obfuscated = false, string $date = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('unlocked', 'permitWrite', 'permitWriteLink'))) {
            $this->_metrologyInstance->addLog('Write link not authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, '48b7be4e');
            return false;
        }

        if ($rl === '') {
            return false;
        }
        if ($obfuscated) {
            return $this->_setObfuscatedLink($rl, $date);
        }
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink($rl)) {
            return false;
        }
        return $newBlockLink->signwrite($this->_entitiesInstance->getGhostEntityInstance(), $date);
    }

    /**
     * Écrit un registre de dissimulation portant le registre de lien $rl chiffré, cf LSD.
     * La charge et la clé voyagent dans le registre de la marque sous forme de pseudo-NID :
     *   c > node marqué > REGISTRE_CHIFFRE > CLE_ENVELOPPEE > DESTINATAIRE > SUITE_SYM
     * Par défaut la marque est posée sur le nid1 du registre dissimulé ; l'option
     * permitObfuscatedLinkOnAllNids la pose sur tous les NID du registre. Exception
     * de design : un lien de typage de groupe (l > item > groupe > type) porte une
     * seconde marque sur l'objet type public (nid2), le node scanné par les listes
     * d'éléments, sinon le groupe dissimulé serait invisible des listes même de son
     * propriétaire. Le destinataire par défaut est l'entité signataire (le fantôme) ;
     * les entités de recouvrement locales reçoivent aussi une marque quand
     * permitRecoveryEntities est active. Chaque marque porte une clé symétrique
     * jetable propre.
     *
     * @param string  $rl registre de lien à dissimuler, tout type sauf c et i.
     * @param string  $date chronologie imposée aux blocs écrits.
     * @return boolean
     */
    protected function _setObfuscatedLink(string $rl, string $date = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitCreateLink', 'permitObfuscatedLink'))) {
            $this->_metrologyInstance->addLog('Write concealed link not authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3b6f8a2e');
            return false;
        }

        // Valide le registre à dissimuler et son type : pas de dissimulation imbriquée,
        // le lien irrévocable i reste public et vérifiable.
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        $register = new LinkRegister($this->_nebuleInstance, $rl, $newBlockLink);
        if (!$register->getValidStructure()) {
            $this->_metrologyInstance->addLog('Concealed link register invalid ' . substr($rl, 0, 100), Metrology::LOG_LEVEL_ERROR, __METHOD__, '5d1c3e9f');
            return false;
        }
        $parsed = $register->getParsed();
        $req = $parsed['bl/rl/req'];
        if ($req === 'c' || $req === 'i') {
            $this->_metrologyInstance->addLog('Concealed link register type not concealable ' . $req, Metrology::LOG_LEVEL_ERROR, __METHOD__, '7e2a4b6d');
            return false;
        }

        // Les nodes à marquer : nid1 du registre dissimulé par défaut, tous les NID sur option.
        $nodes = array($parsed['bl/rl/nid1']);
        if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLinkOnAllNids')) {
            $maxUID = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
            for ($i = 2; $i <= $maxUID; $i++) {
                if (isset($parsed['bl/rl/nid' . $i])
                    && $parsed['bl/rl/nid' . $i] !== ''
                    && !in_array($parsed['bl/rl/nid' . $i], $nodes, true)
                ) {
                    $nodes[] = $parsed['bl/rl/nid' . $i];
                }
            }
        } elseif ($req === 'l'
            && ($parsed['bl/rl/nid2'] ?? '') === References::RID_OBJECT_GROUP
            && ($parsed['bl/rl/nid3'] ?? '') === References::RID_OBJECT_TYPE
        ) {
            // Lien de typage d'un groupe : seconde marque sur l'objet type public
            // (nid2), le node scanné par les listes d'éléments (getListLinksByType).
            // Sans elle, le groupe dissimulé reste invisible des listes, même de son
            // propriétaire. La marque reste opaque pour les tiers, cf LSDA.
            $nodes[] = $parsed['bl/rl/nid2'];
        }

        // Les destinataires : l'entité signataire (le fantôme), et les entités de
        // recouvrement locales si l'option les active.
        $signer = $this->_entitiesInstance->getGhostEntityInstance();
        if ($signer === null
            || !$signer->getIsUnlocked()
        ) {
            $this->_metrologyInstance->addLog('Concealed link, signer entity not unlocked', Metrology::LOG_LEVEL_ERROR, __METHOD__, '9f4b7c1a');
            return false;
        }
        $recipients = array($signer->getID() => $signer);
        if ($this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')) {
            $recovery = $this->_nebuleInstance->getRecoveryInstance();
            if ($recovery !== null) {
                foreach ($recovery->getRecoveryEntitiesInstance() as $recoveryInstance) {
                    if ($recoveryInstance instanceof Entity
                        && $recoveryInstance->getIsPublicKey()
                        && !isset($recipients[$recoveryInstance->getID()])
                    ) {
                        $recipients[$recoveryInstance->getID()] = $recoveryInstance;
                    }
                }
            }
        }

        // Une marque par couple node-destinataire, une par bloc de liens.
        foreach ($nodes as $nodeID) {
            foreach ($recipients as $recipient) {
                if (!$this->_writeObfuscatedRegister($rl, $nodeID, $recipient, $signer, $date)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Écrit une marque de dissimulation pour un node et un destinataire.
     * La clé symétrique est jetable, propre à cette marque ; l'IV est dérivé de la
     * clé et du node marqué, jamais transporté ; le registre dissimulé est bourré
     * à une taille cible pour masquer sa forme avant chiffrement.
     *
     * @param string  $rl registre de lien à dissimuler.
     * @param string  $nodeID node marqué, nid1 de la marque.
     * @param Entity   $recipient entité destinataire.
     * @param Entity   $signer entité signataire de la marque.
     * @param string  $date chronologie imposée au bloc écrit.
     * @return boolean
     */
    protected function _writeObfuscatedRegister(string $rl, string $nodeID, Entity $recipient, Entity $signer, string $date = ''): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // Génère la clé symétrique jetable de la marque.
        $suiteSym = $this->_configurationInstance->getOptionAsString('cryptoSymmetricAlgorithm');
        $suiteSymNID = $this->_nebuleInstance->getFromDataNID($suiteSym);
        $keySize = $this->_getKeySizeFromSuite($suiteSym);
        $key = $this->_cryptoInstance->getRandom($keySize, Crypto::RANDOM_STRONG);
        if (strlen($key) !== $keySize) {
            $this->_metrologyInstance->addLog('Concealed link, can not generate key', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a3b8d5c2');
            return false;
        }

        // Bourre le registre à une taille cible, puis le chiffre.
        $payload = $this->_padObfuscatedRegister($rl);
        if ($payload === '') {
            $this->_metrologyInstance->addLog('Concealed link, can not pad register', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b7c1e4f9');
            unset($key);
            return false;
        }
        $hexIV = $this->_cryptoInstance->deriveIV($key, $nodeID);
        if ($hexIV === '') {
            $this->_metrologyInstance->addLog('Concealed link, can not derive IV', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c9d2f6a3');
            unset($key);
            return false;
        }
        $code = $this->_cryptoInstance->encrypt($payload, $suiteSym, bin2hex($key), $hexIV);
        unset($payload, $hexIV);
        if ($code === '') {
            $this->_metrologyInstance->addLog('Concealed link, can not encrypt register', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd4e7a1b8');
            unset($key);
            return false;
        }
        $codeKey = $this->_cryptoInstance->encryptTo($key, $recipient->getPublicKey());
        unset($key);
        if ($codeKey === ''
            || $codeKey === false
        ) {
            $this->_metrologyInstance->addLog('Concealed link, can not encrypt key for ' . $recipient->getID(), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e5f8b2c6');
            return false;
        }

        // Habille chiffré et clé enveloppée en pseudo-NID : hexa.oc.taille.
        $codeHex = bin2hex($code);
        $codeKeyHex = bin2hex($codeKey);
        unset($code, $codeKey);
        $registerNID = $codeHex . '.' . LinkRegister::NID_ALGO_CONCEALED . '.' . (string)(strlen($codeHex) * 4);
        $keyNID = $codeKeyHex . '.' . LinkRegister::NID_ALGO_CONCEALED . '.' . (string)(strlen($codeKeyHex) * 4);
        unset($codeHex, $codeKeyHex);
        if (!Node::checkNID($registerNID)
            || !Node::checkNID($keyNID)
        ) {
            $this->_metrologyInstance->addLog('Concealed link, pseudo NID invalid', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f1a6c9d4');
            return false;
        }

        // Écrit la marque : c > node > registre chiffré > clé enveloppée > destinataire > suite.
        $markRL = 'c>' . $nodeID . '>' . $registerNID . '>' . $keyNID . '>' . $recipient->getID() . '>' . $suiteSymNID;
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        if (!$newBlockLink->addLink($markRL)
            || !$newBlockLink->signwrite($signer, $date)
        ) {
            $this->_metrologyInstance->addLog('Concealed link, can not write mark on ' . substr($nodeID, 0, 32), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a2b7d9e5');
            return false;
        }
        return true;
    }

    /**
     * Bourre un registre de lien à une taille cible avant chiffrement.
     * La taille cible est le nombre de champs NID autorisés multiplié par la taille
     * de hash par défaut, plus une marge fixe pour absorber les extensions des NID,
     * plus un aléa : la taille du chiffré ne trahit ni le nombre de champs ni leur
     * taille. Le bourrage est plafonné à ce qu'un pseudo-NID peut porter, et un
     * registre trop long pour être porté est refusé. Le bourrage est retiré par
     * rtrim à l'extraction : un registre ne peut donc pas se terminer par des
     * espaces significatifs.
     *
     * @param string $rl
     * @return string registre bourré d'espaces, vide si non portable.
     */
    protected function _padObfuscatedRegister(string $rl): string {
        $sampleNID = $this->_nebuleInstance->getFromDataNID('x');
        $sampleParts = explode('.', $sampleNID);
        if (count($sampleParts) !== 3
            || !ctype_digit($sampleParts[2])
        ) {
            return '';
        }
        $hashHexSize = (int)((int)$sampleParts[2] / 4);
        $maxUID = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
        $target = $maxUID * $hashHexSize + 128 + random_int(0, 63);
        if ($target > 1024) {
            // Plafond : la partie empreinte d'un pseudo-NID est limitée à
            // NID_MAX_HASH_SIZE bits, soit 2048 caractères hexa.
            $target = 1024;
        }
        if (strlen($rl) >= $target) {
            return '';
        }
        return str_pad($rl, $target, ' ');
    }
}

abstract class HelpNode {
    public static function echoDocumentationTitles(): void {
        ?>

        <li><a href="#oo">OO / Objet</a>
            <ul>
                <li><a href="#ooa">OOA / Objet vituel</a></li>
                <li><a href="#oon">OON / Nommage</a></li>
                <li><a href="#oop">OOP / Protection</a></li>
                <li><a href="#ood">OOD / Dissimulation</a></li>
                <li><a href="#ool">OOL / Liens</a></li>
                <li><a href="#ooc">OOC / Création</a></li>
                <li><a href="#oos">OOS / Stockage</a>
                    <ul>
                        <li><a href="#oosa">OOSA / Arborescence</a></li>
                    </ul>
                </li>
                <li><a href="#oot">OOT / Transfert</a></li>
                <li><a href="#oor">OOR / Réservation</a></li>
                <li><a href="#ooi">OOI / Implémentation</a>
                    <ul>
                        <li><a href="#ooio">OOIO / Implémentation des Options</a></li>
                        <li><a href="#ooia">OOIA / Implémentation des Actions</a></li>
                    </ul>
                </li>
                <li><a href="#oov">OOV / Vérification</a></li>
                <li><a href="#ooo">OOO / Oubli</a></li>
            </ul>
        </li>
        <li><a href="#or">OR / Référence</a>
            <ul>
                <li><a href="#orn">ORN / Nommage</a></li>
                <li><a href="#orp">ORP / Protection</a></li>
                <li><a href="#ord">ORD / Dissimulation</a></li>
                <li><a href="#orl">ORL / Liens</a></li>
                <li><a href="#orc">ORC / Création</a></li>
                <li><a href="#ors">ORS / Stockage</a></li>
                <li><a href="#ort">ORT / Transfert</a></li>
                <li><a href="#orr">ORR / Réservation</a></li>
                <li><a href="#ori">ORI / Implémentation</a>
                    <ul>
                        <li><a href="#orio">ORIO / Implémentation des Options</a></li>
                        <li><a href="#oria">ORIA / Implémentation des Actions</a></li>
                    </ul>
                </li>
                <li><a href="#oro">ORO / Oubli</a></li>
            </ul>
        </li>

        <?php
    }

    public static function echoDocumentationCore(): void {
        ?>

        <?php Displays::docDispTitle(1, 'o', 'Objets'); ?>
        <p>L’objet est le contenant de toutes les informations manipulables sous forme numérique : texte, fichier,
            image, message, clé publique, code d’application… Tous les contenus, sans distinction de nature ni
            d’usage, sont des objets, et rien n’est manipulable sous nebule qui ne soit un objet ou un lien entre
            objets (cf <a href="#f">F</a>).</p>
        <p>Un objet ne porte en lui-même aucune méta-donnée : ni nom, ni type, ni propriétaire, ni date. Seul son
            contenu le définit, et son identifiant est l’empreinte cryptographique de ce contenu (cf
            <a href="#co">CO</a>). Tout ce qui qualifie un objet — son nom, son type, ses propriétés, ses
            relations — est porté par des liens signés par des entités (cf <a href="#cl">CL</a>). L’objet est
            ainsi neutre et immuable : la moindre modification de son contenu, même d’un seul bit, en fait un
            autre objet.</p>
        <p>De cette matière première dérivent des formes particulières, qui structurent cette partie : les
            objets virtuels et les objets référencés (OO), les références qui nomment les choses (OR), les
            groupes qui rassemblent (OG), les entités qui signent et engagent leur clé (OE), les localisations
            (OL), les conversations (OC) et la monnaie (OM). À chaque fois, c’est la même mécanique d’objets et
            de liens, mise en forme pour un usage.</p>

        <?php Displays::docDispTitle(2, 'oo', 'Objet'); ?>
        <p>L’objet est un agglomérat de données numériques : une suite d’octets de taille quelconque, sans
            structure imposée. Le contenu peut être lisible, chiffré, compressé, exécutable — la bibliothèque ne
            fait aucune hypothèse sur son format, elle ne fait que le stocker, le vérifier et le relier.</p>
        <p>Un objet numérique est identifié par une empreinte ou condensat (hash) numérique de type
            cryptographique. Cette empreinte, au format d’un NID <code>empreinte.algorithme.taille</code>, est à
            même d’empêcher la modification du contenu d’un objet, intentionnellement ou non (cf
            <a href="#co">CO</a>). L’identification est portée par le contenu : deux instances qui détiennent le
            même contenu détiennent le même objet, sans doublon possible ni négociation nécessaire ; et un
            contenu modifié, même d’un bit, devient un autre objet, avec un autre NID. Un objet ne se modifie
            donc pas, il se remplace.</p>
        <p>L’objet est le sommet de l’hypergraphe : tous les sens qui lui sont donnés — nom, type, description,
            appartenance, usage — viennent des liens qui le relient aux autres objets, jamais de lui-même. Il
            existe néanmoins des objets sans contenu, dits virtuels, utilisés comme ancrages (cf
            <a href="#ooa">OOA</a>) ; le nommage à l’affichage est décrit en <a href="#oon">OON</a>, la création
            en <a href="#ooc">OOC</a>, le stockage en <a href="#oos">OOS</a> et la vérification en
            <a href="#oov">OOV</a>. La confidentialité d’un contenu relève de sa protection par chiffrement,
            qui en change l’identifiant, et non du nommage (cf <a href="#oop">OOP</a>).</p>
        <?php Displays::docDispTitle(3, 'ooa', 'Objet virtuel'); ?>
        <p>Un objet virtuel est un objet numérique qui ne contient pas de contenu, et donc pour lequel on ne peut pas
            associer de contenu. La forme la plus simple de l'objet virtuel est une empreinte aléatoire avec un
            algorithme de prise d'empreinte valide.</p>
        <p>Afin de distinguer les objets virtuels des objets numériques avec contenus pour ne pas faire une recherche de
            contenu inutile, l'identifiant est généré aléatoirement et est associé à l'algorithme <b>none</b>. Par
            exemple :</p>
        <p style="text-align:center"><b><?php echo References::RID_SECURITY_AUTHORITY; ?></b></p>
        <p>La taille de l'empreinte aléatoire est cohérente avec le champ de taille après l'algorithme.</p>

        <?php Displays::docDispTitle(3, 'oon', 'Nommage'); ?>
        <p>Le nommage à l’affichage du nom des objets repose sur plusieurs propriétés :</p>
        <ol>
            <li>nom</li>
            <li>prénom</li>
            <li>surnom</li>
            <li>préfixe</li>
            <li>suffixe</li>
        </ol>
        <p>Ces propriétés sont matérialisées par des liens de type <code>l</code> avec comme objets méta, respectivement
            :</p>
        <ol>
            <li><code>nebule/objet/nom</code></li>
            <li><code>nebule/objet/prenom</code></li>
            <li><code>nebule/objet/surnom</code></li>
            <li><code>nebule/objet/prefix</code></li>
            <li><code>nebule/objet/suffix</code></li>
        </ol>
        <p>Par convention, voici le nommage des objets pour l’affichage :</p>
        <p class="pcenter"><code>prénom préfixe/nom.suffixe surnom</code></p>

        <?php Displays::docDispTitle(3, 'oop', 'Protection'); ?>
        <p>La protection d’un objet cache son contenu sans cacher l’objet : le chiffrement remplace le
            contenu clair par un contenu chiffré dans le stockage, mais l’objet ancre conserve tous ses
            liens — nom, type, dates, appartenance à un groupe ou à une conversation… L’objet reste
            donc présent et décrit dans le graphe, seule la lecture de son contenu est conditionnée à
            une capacité d’accès (cf <a href="#cko">CKO</a>).</p>
        <p>La protection est portée par des liens <code>k</code> sous forme de deux registres
            complémentaires, le registre de protection <code>k > OID > CID > VID > SUITE_SYM</code> et
            le registre de délégation <code>k > VID > KID > EID > SUITE_ASYM</code>, articulés par le
            nœud virtuel de clé VID (cf <a href="#lrak">LRAK</a>) :</p>
        <ul>
            <li>OID est l’ancre : l’objet en clair, dont le contenu est supprimé du stockage local une
                fois protégé, si l’option <code>permitDeleteContentOnProtected</code> est active —
                sans elle le clair reste servi localement et la protection ne borne que les
                échanges ;</li>
            <li>CID est l’objet chiffré : le contenu chiffré en symétrique avec une clé à usage
                unique ;</li>
            <li>KID est la clé symétrique, chiffrée en asymétrique avec la clé publique de l’entité
                destinataire EID ;</li>
            <li>le nid4 de chaque registre porte l’objet de suite : un objet texte dont le contenu est
                le nom canonique de l’algorithme.</li>
        </ul>
        <p>Le vecteur initial n’est jamais écrit : il est dérivé de la clé et de l’identifiant de
            l’objet par une fonction de dérivation à secret, ce qui évite de transporter une valeur
            dont le format dépendrait de la suite (cf <a href="#ckoei">CKOEI</a>).</p>
        <p>La marque de protection est un fait public : tout signataire peut déclarer la protection
            d’un objet, et la lecture ne filtre pas socialement les registres. La marque n’est
            toutefois retenue que si l’objet chiffré est présent localement, et en cas de registres
            concurrents — une re-protection, une rotation de clé — le plus récent l’emporte. Un
            objet protégé est présent si son objet chiffré est présent.</p>
        <p>La capacité de lecture, elle, est un fait privé : le contenu n’est déchiffré que si l’entité
            courante, déverrouillée, dispose d’un registre de délégation sur le VID — le sien propre
            ou un qui lui a été partagé. Le partage de protection ne redistribue pas un secret
            global : il rechiffre la clé symétrique pour la clé publique de l’entité bénéficiaire et
            ajoute un registre de délégation ; le retrait ciblé d’un partage pose un lien
            <code>x</code> sur le registre de délégation de cette entité, sans affecter les autres.
            Une protection peut aussi être posée pour une autre entité sans que l’entité qui protège
            ne garde l’accès pour elle-même. Les entités de recouvrement ne peuvent pas recevoir de
            partage si l’option <code>permitRecoveryRemoveEntity</code> est inactive.</p>
        <p>La déprotection déchiffre le contenu, réécrit l’objet clair dans le stockage et annule le
            registre : l’objet redevient un objet ordinaire, lisible par toute instance qui le
            détient. Le contenu protégé est servi à l’affichage par l’argument <code>o</code> du
            routeur, qui déchiffre à la demande quand l’entité déverrouillée a la capacité d’accès ;
            l’accès direct au dossier <code>o/</code> ne donne, lui, que des contenus clairs ou
            chiffrés bruts.</p>
        <p>La suppression du contenu clair est réglée par l’option
            <code>permitDeleteContentOnProtected</code> : elle a lieu à la protection, puis à
            chaque lecture d’un contenu clair résiduel — un clair revenu par un autre canal est
            nettoyé à la première lecture, et sa lecture directe est refusée. Elle exige du
            signataire du registre une preuve d’usage préalable de l’objet : tous ses liens
            doivent être signés de lui seul. Ce garde-fou borne le risque de déni qu’il y a à
            faire détruire un contenu sur une marque publique et non filtrée socialement ; ses
            limites sont détaillées en <a href="#ckor">CKOR</a>.</p>
        <p>Les marques de danger (<code>nebule/danger</code>) et d'avertissement (<code>nebule/warning</code>)
            sont des liens de groupe dont l'objet marqué est membre :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 et nid3 : ID de l'objet réservé de la marque (<code>nebule/danger</code> ou
                <code>nebule/warning</code>) ;</li>
            <li>nid2 : ID de l'objet marqué.</li>
        </ul>
        <p>Dans le modèle ouvert des liens, tout le monde peut écrire une marque ; la sémantique est
            imposée à la lecture en ne reconnaissant que les marques signées d’un maître de sécurité
            (cf <a href="#cams">CAMS</a>), d’une autorité locale ou de l’entité fantôme. Le maître de
            sécurité n’est pas une autorité locale : ses marques comptent par son rôle propre. Une
            marque peut être retirée par un lien <code>x</code> d’un signataire habilité. Les options
            <code>permitDeleteContentOnMarkDanger</code> et <code>permitDeleteContentOnMarkWarning</code>
            suppriment, quand actives, le contenu d’un objet marqué — à sa lecture comme à son écriture,
            sans générer de lien <code>x</code> : la suppression est physique, locale et irréversible,
            et bloque la propagation du contenu.</p>

        <?php Displays::docDispTitle(3, 'ood', 'Dissimulation'); ?>
        <p>La dissimulation des liens est un mécanisme global des liens, décrit en <a href="#lsd">LSD</a> ; cette
            section décrit ce qu’un objet en voit. Un objet peut participer à des liens dissimulés : les liens qui le
            concernent ne portent alors son ID nulle part en clair, et l’objet ne présente à la lecture que les
            marques de dissimulation, des liens de type <code>c</code> indexés sur lui (cf <a href="#lsdrp">LSDRP</a>).</p>
        <p>Une marque posée sur un objet ne dit rien de la nature des liens dissimulés qu’elle porte : seuls la
            révèlent l’entité destinataire de la marque et le signataire du bloc conteneur. Pour tout autre lecteur,
            l’objet semble simplement porter des liens dissimulés à destination de cette entité. Les liens publics
            normaux de l’objet restent inchangés et lisibles.</p>
        <p>L’extraction est faite par l’entité destinataire à la lecture des liens de l’objet : si l’entité courante,
            ou son entité fantôme, est destinataire et déverrouillée, les liens dissimulés portés par les marques
            apparaissent dans la liste des liens de l’objet comme s’ils avaient été écrits en clair (cf <a
                    href="#lsdrd">LSDRD</a>). Les liens extraits passent ensuite les mêmes filtres que les liens
            normaux : suppression par un lien <code>x</code> miroir, filtre social sur les signataires. L’option
            <code>permitObfuscatedLink</code> coupe l’ensemble du mécanisme : ni marque écrite, ni marque lue.</p>
        <p>La marque est posée par défaut sur le nid1 du lien dissimulé, le premier objet qu’il décrit ; l’option
            <code>permitObfuscatedLinkOnAllNids</code>, inactive par défaut, la pose sur tous les objets du lien
            dissimulé. Exception : le lien de typage d’un groupe porte une seconde marque sur l’objet type public,
            le node scanné par les listes d’éléments, pour que le groupe dissimulé reste visible de son propriétaire.
            La divulgation résiduelle est assumée : l’objet marqué publie qu’il participe à des liens
            dissimulés pour une entité, jamais lesquels (cf <a href="#lsda">LSDA</a>).</p>

        <?php Displays::docDispTitle(3, 'ool', 'Liens'); ?>
        <p>Un objet ne porte en lui-même aucun de ses qualificatifs : tout ce qui le décrit est porté par des liens,
            dans lesquels son ID apparaît à une position ou à une autre. La structure des liens est décrite en
            <a href="#ls">LS</a> ; cette section décrit les liens qui concernent un objet.</p>
        <p>La forme générique est le lien de propriété, un lien d’action <code>l</code> portant l’objet en
            premier champ :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 : ID de l’objet décrit ;</li>
            <li>nid2 : ID de la valeur, qui est elle-même un objet nébulisé (souvent un texte) ;</li>
            <li>nid3 : ID de l’objet réservé qui nomme la propriété ;</li>
            <li>nid4 : contexte optionnel, typiquement l’ID d’un groupe.</li>
        </ul>
        <p>Les propriétés usuelles d’un objet, avec l’objet réservé qui les nomme :</p>
        <ul>
            <li><code>nebule/objet/type</code> : le type de l’objet, généralement son type MIME
                (cf <a href="#ooc">OOC</a>) ;</li>
            <li><code>nebule/objet/nom</code>, <code>nebule/objet/prenom</code>,
                <code>nebule/objet/surnom</code>, <code>nebule/objet/prefix</code>,
                <code>nebule/objet/suffix</code> : le nommage (cf <a href="#oon">OON</a>) ;</li>
            <li><code>nebule/objet/description</code> : une description de l’objet ;</li>
            <li><code>nebule/objet/taille</code> : la taille du contenu ;</li>
            <li><code>nebule/objet/hash</code> : la fonction de prise d’empreinte (cf <a href="#ooc">OOC</a>) ;</li>
            <li><code>nebule/objet/date</code> et ses déclinaisons <code>annee</code>, <code>mois</code>,
                <code>jour</code>, <code>heure</code>, <code>minute</code>, <code>seconde</code>,
                <code>zone</code> : la datation ;</li>
            <li><code>nebule/objet/localisation</code> : l’adresse d’une autre instance susceptible de détenir
                l’objet (cf <a href="#oot">OOT</a>).</li>
        </ul>
        <p>Un objet peut aussi apparaître à toute autre position d’un lien : en nid2 comme valeur, en nid3
            comme objet réservé nommant une propriété, en nid4 comme contexte. Sont donc « liens d’un objet »,
            au sens large, tous les liens dont l’un des champs porte son ID. Les marques de danger,
            d’avertissement et les partages de protection sont portés par des liens dédiés (cf
            <a href="#oop">OOP</a>) ; la dissimulation est, elle, un mécanisme des liens, global à tous les
            liens (cf <a href="#lsd">LSD</a>).</p>
        <p>Le signataire du lien est par défaut l’entité fantôme, sauf si une entité déverrouillée signe
            l’écriture. La même propriété peut être posée plusieurs fois, par des signataires différents : la
            valeur retenue à la lecture dépend alors du filtre social (cf <a href="#cs">CS</a>).</p>

        <?php Displays::docDispTitle(3, 'ooc', 'Création'); ?>
        <p>La création d’un objet commence par sa nébulisation : le contenu reçoit un ID égal à l’empreinte de
            ce contenu, calculée avec la fonction de prise d’empreinte de l’option <code>cryptoHashAlgorithm</code>
            (cf <a href="#co">CO</a>). La création locale demande les options <code>permitWrite</code>,
            <code>permitWriteObject</code> et <code>permitCreateObject</code> ; le contenu est ensuite écrit dans
            le stockage local (cf <a href="#oos">OOS</a>). Un contenu déjà présent n’est pas réécrit : créer un
            objet déjà connu ne fait que le retrouver.</p>
        <p>L’indication de la fonction de prise d’empreinte (hashage) est impérative. Elle est définie par le
            lien, en plus des champs communs à tout lien (cf <a href="#ls">LS</a>) :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 : ID de l’objet ;</li>
            <li>nid2 : hash du nom de l’algorithme de prise d’empreinte ;</li>
            <li>nid3 : hash(<code>nebule/objet/hash</code>).</li>
        </ul>
        <p>Le lien de définition du type est optionnel. Le type est généralement le type MIME reconnu de
            l’objet :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 : ID de l’objet ;</li>
            <li>nid2 : hash du type de l’objet ;</li>
            <li>nid3 : hash(<code>nebule/objet/type</code>).</li>
        </ul>
        <p>À la création par téléversement, le nom est aussi posé (cf <a href="#oon">OON</a>) ; les actions
            <code>action_object_upload_file</code> et <code>action_object_upload_text</code> posent le type et
            le nom dès la nébulisation (cf <a href="#ooia">OOIA</a>).</p>
        <p>Les objets virtuels, sans contenu, ne passent pas par la nébulisation : leur ID est généré
            aléatoirement avec l’algorithme <code>none</code> (cf <a href="#ooa">OOA</a>).</p>

        <?php Displays::docDispTitle(3, 'oos', 'Stockage'); ?>
        <p>Tous les contenus des objets sont stockés dans un même emplacement où sont visibles comme étant dans
            un même emplacement. Cet emplacement ne contient pas les liens (cf <a href="#ls">LS</a>).</p>
        <p>Le contenu est stocké tel quel, sans en-tête ni encapsulation : ce qui est lu est exactement ce qui
            a été écrit, et il n’y a aucune méta-donnée de stockage — le nom de fichier porte à lui seul
            l’identité de l’objet. L’écriture demande les options <code>permitWrite</code> et
            <code>permitWriteObject</code>, et un stockage en mode lecture-écriture ; si l’écriture échoue, le
            stockage passe en lecture seule. Un objet déjà présent n’est pas réécrit : deux contenus identiques
            ne sont jamais stockés deux fois.</p>
        <p>La lecture d’un contenu est plafonnée par l’option <code>ioReadMaxData</code> ; un contenu tronqué
            n’est pas vérifié (cf <a href="#oov">OOV</a>). Un objet protégé a son contenu stocké chiffré
            (cf <a href="#oop">OOP</a>). Un objet virtuel n’a pas de contenu, donc pas de stockage
            (cf <a href="#ooa">OOA</a>).</p>

        <?php Displays::docDispTitle(4, 'oosa', 'Arborescence'); ?>
        <p>Sur un système de fichiers, tous les contenus des objets sont stockés dans des fichiers contenus dans
            le dossier <code>o/</code> (<code>o</code> comme objet). Chaque fichier porte le NID complet de
            l’objet comme nom, au format <code>empreinte.algorithme.taille</code>, et contient son contenu brut.
            Il n’y a pas de sous-arborescence : les fichiers sont à plat, le dossier <code>o/</code> ne
            contient que des fichiers.</p>
        <p>Le dossier de stockage des objets est paramétrable par l’option <code>ioStorage</code>, avec la
            valeur <code>o</code> par défaut. Les liens sont stockés à part, dans le dossier <code>l/</code>
            (cf <a href="#ls">LS</a>).</p>

        <?php Displays::docDispTitle(3, 'oot', 'Transfert'); ?>
        <p>Le transfert d’un objet d’une instance vers une autre est une synchronisation : l’objet est lu sur
            une instance distante qui le publie, puis écrit localement. Il n’y a pas d’écriture à distance —
            une instance ne pousse pas ses objets, elle les expose et les autres viennent les lire.</p>
        <p>Un objet est localisable par le lien de propriété <code>nebule/objet/localisation</code>, dont la
            valeur est l’adresse d’une instance détenant l’objet. La synchronisation parcourt les localisations
            de l’objet, lit le contenu sur chaque adresse, puis l’écrit dans le stockage local. Elle demande
            l’option <code>permitSynchronizeObject</code> pour la lecture distante, et les options
            <code>permitWrite</code> et <code>permitWriteObject</code> pour l’écriture locale. Un objet déjà
            présent localement n’est pas retransféré.</p>
        <p>Le contenu transféré doit être vérifié à sa réception : l’empreinte en est recalculée et comparée au
            NID, et un contenu qui ne correspond pas est supprimé (cf <a href="#oov">OOV</a> et
            <a href="#co">CO</a>). C’est le contrôle du transfert : il n’est pas nécessaire de faire confiance à
            l’instance source, ni même au canal de transport.</p>
        <p>A faire : aujourd’hui, la vérification n’est faite qu’à la première lecture du contenu
            (cf <a href="#oov">OOV</a>), pas à la réception.</p>
        <p>La synchronisation est déclenchée par l’action <code>action_object_synchro</code> (cf
            <a href="#ooia">OOIA</a>). La synchronisation des liens suit le même principe, séparément
            (cf <a href="#ls">LS</a>).</p>

        <?php Displays::docDispTitle(3, 'oor', 'Réservation'); ?>
        <p>Les différents objets réservés pour les besoins de la bibliothèque nebule :</p>
        <ul>
            <?php
            $list = References::NODE_REFERENCES;
            foreach ($list as $item) {
                echo "\t<li><code>$item</code></li>\n";
            }
            unset($list, $item);
            ?>
        </ul>

        <p>Les objets réservés périmés :</p>
        <ul>
            <li>nebule/objet/entite/web</li>
            <li>nebule/objet/entite/web/applications</li>
        </ul>

        <?php Displays::docDispTitle(3, 'ooi', 'Implémentation'); ?>
        <?php Displays::docDispTitle(4, 'ooio', 'Implémentation des Options'); ?>
        <p>Les options qui ont une influence sur les objets :</p>
        <ul>
            <li><code>permitWrite</code> : permet toute écriture d’objets et de liens ;</li>
            <li><code>permitWriteObject</code> : permet toute écriture d’objets ;</li>
            <li><code>permitCreateObject</code> : permet la création locale d’objets ;</li>
            <li><code>permitSynchronizeObject</code> : permet la synchronisation d’objets depuis un autre serveur ;</li>
            <li><code>permitWriteLink</code> : permet toute écriture de liens sur les objets ;</li>
            <li><code>permitCreateLink</code> : permet la création locale de liens sur les objets ;</li>
            <li><code>permitSynchronizeLink</code> : permet la synchronisation des liens d’objets ;</li>
            <li><code>permitProtectedObject</code> : permet la protection des objets ;</li>
            <li><code>permitDeleteObjectOnUnknownHash</code> : permet la suppression des objets dont l’algorithme de
                prise d’empreinte est inconnu ou invalide ;</li>
            <li><code>permitCheckObjectHash</code> : permet la vérification de l’empreinte du contenu des objets ;</li>
            <li><code>permitListInvalidLinks</code> : permet la prise en compte des liens invalides ;</li>
            <li><code>permitListOtherHash</code> : permet la recherche de liens signés avec d’autres types
                d’empreinte ;</li>
            <li><code>permitBufferIO</code> : permet la mise en mémoire tampon des lectures d’objets ;</li>
            <li><code>permitRecoveryEntities</code> : permet le partage de la protection avec les entités de
                recouvrement ;</li>
            <li><code>permitRecoveryRemoveEntity</code> : permet le retrait d’une entité de recouvrement des partages
                de protection.</li>
        </ul>
        <p>L’écriture de liens sur un objet, comme les propriétés, les marques et la protection, nécessite de plus que
            l’entité connectée soit déverrouillée.</p>

        <?php Displays::docDispTitle(4, 'ooia', 'Implémentation des Actions'); ?>
        <p>Dans les actions sur les objets (<code>753_actions_objects.php</code>), on retrouve les chaînes :</p>
        <ul>
            <li><code>action_object_del</code> : supprime un objet ; l’argument <code>action_object_del_force</code>
                force la suppression et l’argument <code>action_object_del_obf</code> demande la dissimulation ;</li>
            <li><code>action_object_protect</code> : protège un objet ;</li>
            <li><code>action_object_unprotect</code> : retire la protection d’un objet ;</li>
            <li><code>action_object_share_protect_ent</code> : partage la protection de l’objet en cours vers une
                entité ;</li>
            <li><code>action_object_share_protect_group_open</code> : partage la protection de l’objet en cours vers
                les membres d’un groupe ouvert ;</li>
            <li><code>action_object_share_protect_group_close</code> : partage la protection de l’objet en cours vers
                les membres d’un groupe fermé ;</li>
            <li><code>action_object_unshare_protect_ent</code> : annule le partage de la protection de l’objet en
                cours vers une entité ;</li>
            <li><code>action_object_synchro</code> : synchronise un objet depuis un autre serveur ;</li>
            <li><code>action_object_upload_file</code> : téléverse un fichier et le nebulise ; les arguments
                <code>action_object_upload_file_update</code>, <code>action_object_upload_file_protect</code>,
                <code>action_object_upload_file_obf</code>, <code>action_object_upload_file_group</code> et
                <code>action_object_upload_file_group_typed</code> portent les options associées ;</li>
            <li><code>action_object_upload_text</code> : téléverse un texte et le nebulise ; les arguments
                <code>action_object_upload_text_name</code>, <code>action_object_upload_text_type</code>,
                <code>action_object_upload_text_protect</code> et <code>action_object_upload_text_obf</code> portent
                les options associées ;</li>
            <li><code>action_object_write_description</code> : écrit une description de l’objet ; l’argument
                <code>action_object_write_description_text</code> porte le texte et l’argument
                <code>action_object_write_description_group</code> porte l’ID du groupe de contexte.</li>
        </ul>
        <p>Dans les actions sur les marques d’objets (<code>758_actions_marks.php</code>), on retrouve les
            chaînes :</p>
        <ul>
            <li><code>actmarkobj</code> : marque un objet pour l’application ;</li>
            <li><code>actunmarkobj</code> : retire la marque d’un objet ;</li>
            <li><code>actunmarkallobj</code> : retire les marques de tous les objets.</li>
        </ul>

        <?php Displays::docDispTitle(3, 'oov', 'Vérification'); ?>
        <p>Les principes de la vérification des objets sont décrits en <a href="#co">CO</a> ; cette section décrit le
            comportement implémenté.</p>
        <p>L’empreinte d’un objet est recalculée à la première lecture de son contenu, avec l’algorithme de l’option
            <code>cryptoHashAlgorithm</code>, puis comparée à son NID. Tant que le contenu reste en cache dans
            l’instance de l’objet, il n’est pas revérifié. Un objet dont l’empreinte ne correspond pas à son contenu est
            supprimé, mais les liens le référençant ne sont pas supprimés. La vérification de la validité des liens est
            complètement indépendante de celle des objets, et inversement (cf <a href="#co">CO</a> et
            <a href="#lv">LV</a>).</p>
        <p>Cas particuliers :</p>
        <ul>
            <li>l’objet <code>0</code> et les objets au NID invalide sont supprimés à la lecture ;</li>
            <li>les nœuds virtuels et les identifiants de référence (RID), de la forme
                <code>{empreinte}.none.288</code>, ne sont pas soumis à la vérification d’empreinte : ils n’ont pas de
                contenu propre à vérifier ;</li>
            <li>un contenu tronqué à la taille limite <code>ioReadMaxData</code> n’est pas vérifié ;</li>
            <li>avec l’option <code>permitCheckObjectHash</code> à faux, un objet invalide est journalisé en
                avertissement et son contenu reste utilisable, c’est un mode dégradé.</li>
        </ul>

        <?php Displays::docDispTitle(3, 'ooo', 'Oubli'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>L'oubli volontaire de certains liens et objets n'est encore ni théorisé ni implémenté, mais deviendra
            indispensable lorsque l'espace viendra à manquer (CF <a href="#cn">CN</a>).</p>

        <?php Displays::docDispTitle(2, 'or', 'Référence'); ?>
        <p>Un objet de référence est un objet virtuel (cf <a href="#ooa">OOA</a>) : un identifiant aléatoire de
            forme <code>{empreinte}.none.272</code> ou <code>{empreinte}.none.288</code>, sans contenu, choisi
            une fois pour toutes et gravé dans le code. Il sert d’ancrage : des liens lui attachent les objets
            réels à utiliser, et celui qui cherche l’objet parcourt les liens de la référence pour le
            trouver.</p>
        <p>L’intérêt est le découplage : le rôle est stable, l’objet est changeant. Quand l’icône d’un rôle
            change, quand une autorité est remplacée, quand un objet publie une nouvelle version, il suffit de
            poser un nouveau lien sur la référence — ni le code, ni les lecteurs ne changent. La résolution se
            fait par les méthodes <code>getReferencedOrSelfNID()</code> et
            <code>getReferencedObjectInstance()</code> de la classe <code>Node</code>, avec filtrage social
            (cf <a href=\"#cs\">CS</a>) ; pour les lectures d’affichage comme les icônes, la méthode
            <code>getReferencedObjectInstanceBySocialClasses()</code> essaye les classes sociales en cascade
            (authority, puis myself, puis all) ; à défaut d’objet référencé, la référence se résout en
            elle-même.</p>
        <p>Trois usages concrets :</p>
        <ul>
            <li>les icônes de l’interface : <code>l > {RID de l’icône} > objet icône >
                nebule/objet/image/reference</code> ;</li>
            <li>les autorités : <code>l > {RID de l’autorité} > {ID de l’entité} > {RID de
                l’autorité}</code>, à défaut le puppetmaster (cf <a href="#ca">CA</a>) ;</li>
            <li>les applications : chaque application possède son <code>APPLICATION_NODE</code>, référence
                unique de ses objets (cf <a href="#oa">OA</a>).</li>
        </ul>
        <p>À ne pas confondre avec les objets réservés : les textes courts canoniques, comme
            <code>nebule/objet/nom</code>, qui nomment les propriétés dans les liens (cf
            <a href="#ool">OOL</a>) et sont recensés en <a href="#oor">OOR</a>. Un objet de référence, lui,
            n’a pas de contenu : son nom est son usage.</p>

        <?php Displays::docDispTitle(3, 'orn', 'Nommage'); ?>
        <p>Un objet de référence n’a pas de contenu : il ne peut pas être nommé par ce qu’il contient. Son
            nom, c’est son usage, et ce nom vit dans le code : les références de la bibliothèque sont déclarées
            comme des constantes, nommées par leur rôle :</p>
        <ul>
            <li><code>RID_SECURITY_AUTHORITY</code>, <code>RID_CODE_AUTHORITY</code>,
                <code>RID_TIME_AUTHORITY</code>, <code>RID_DIRECTORY_AUTHORITY</code> : les autorités ;</li>
            <li><code>RID_OWNER</code>, <code>RID_WRITER</code>, <code>RID_FOLLOWER</code> : les rôles de
                groupe ;</li>
            <li><code>RID_INTERFACE_APPLICATIONS</code>, <code>RID_INTERFACE_APPLICATIONS_DIRECT</code> et
                <code>RID_INTERFACE_APPLICATIONS_ACTIVE</code> : les interfaces applicatives ;</li>
            <li><code>APPLICATION_NODE</code> et <code>REF_IMG</code> : les applications et les
                icônes.</li>
        </ul>
        <p>À l’affichage, une référence est montrée par son ID ; si elle est résolue vers un objet réel, c’est
            cet objet qui est affiché, avec son nom à lui (cf <a href="#oon">OON</a>).</p>

        <?php Displays::docDispTitle(3, 'orp', 'Protection'); ?>
        <p>Un objet de référence n’a pas de contenu à protéger : c’est l’objet réel qu’il désigne qui se
            protège, comme tout objet (cf <a href="#oop">OOP</a>). Le nœud virtuel de clé d’une
            protection est lui-même un objet virtuel du même type (cf <a href="#ooa">OOA</a>), mais
            d’usage ponctuel : il n’est pas gravé dans le code et n’a pas vocation à être résolu par
            une référence.</p>

        <?php Displays::docDispTitle(3, 'ord', 'Dissimulation'); ?>
        <p>Un objet de référence n’a pas de contenu à dissimuler. La dissimulation est un mécanisme porté par
            les liens, global à tous les liens (cf <a href="#lsd">LSD</a>) ; une référence peut apparaître comme
            n’importe quel objet dans un lien dissimulé, et porter des marques de dissimulation comme tout objet
            (cf <a href="#ood">OOD</a>).</p>

        <?php Displays::docDispTitle(3, 'orl', 'Liens'); ?>
        <p>Le lien de référence est un lien de propriété <code>l</code> portant la référence en premier
            champ :</p>
        <ul>
            <li>action : <code>l</code> ;</li>
            <li>nid1 : ID de la référence ;</li>
            <li>nid2 : ID de l’objet réel à utiliser ;</li>
            <li>nid3 : ID de l’objet réservé qui nomme la propriété de référence.</li>
        </ul>
        <p>La lecture filtre <code>l > {RID} > * > {propriété}</code> et retient l’objet du nid2, après
            filtrage social (cf <a href="#cs">CS</a>). La classe <code>Node</code> fournit les méthodes
            <code>getReferencedLinks()</code>, <code>getReferencedNID()</code>,
            <code>getReferencedOrSelfNID()</code> et <code>getReferencedObjectInstance()</code>, ainsi que
            <code>getIsReferencedBy()</code> et <code>getIsReferenceTo()</code> pour tester les deux
            sens.</p>
        <p>Deux usages à retenir :</p>
        <ul>
            <li>les icônes : la propriété est <code>nebule/objet/image/reference</code> ; le lien est posé au
                démarrage par <code>References::createLinkReferences()</code> et lu par l’affichage pour
                dessiner l’interface ;</li>
            <li>les autorités : la propriété est le RID lui-même, le lien étant alors
                <code>l > {RID} > {ID entité} > {RID}</code> ; la classe <code>Authorities</code> retient
                toutes les entités désignées (cf <a href="#ca">CA</a>).</li>
        </ul>

        <?php Displays::docDispTitle(3, 'orc', 'Création'); ?>
        <p>Une référence ne se crée pas comme un objet : elle se déclare. Son identifiant est tiré au hasard
            une fois pour toutes, dans la forme virtuelle (cf <a href="#ooa">OOA</a>), puis gravé dans le code
            comme constante — c’est le seul endroit où elle existe vraiment. Les identifiants des applications
            et des icônes suivent un schéma de génération documenté en commentaire au-dessus de chaque
            constante, comme le marqueur de famille <code>111111</code> des applications de la
            bibliothèque.</p>
        <p>Ce qui se crée à l’usage, ce sont les liens de référence :</p>
        <ul>
            <li>poser un objet réel sur une référence : <code>l > {RID} > objet > {propriété}</code>, signé
                par une entité — l’entité fantôme pour les icônes de l’interface, une autorité pour les
                autorités ;</li>
            <li>remplacer l’objet réel : poser un nouveau lien sur la même référence ; le filtrage social
                décide lequel l’emporte (cf <a href="#cs">CS</a>).</li>
        </ul>

        <?php Displays::docDispTitle(3, 'ors', 'Stockage'); ?>
        <p>Un objet de référence est virtuel : il n’a pas de contenu, donc rien à stocker (cf
            <a href="#ooa">OOA</a>). Seuls ses liens de référence se stockent, comme tous les liens (cf
            <a href="#ls">LS</a>) ; les objets réels qu’ils désignent se stockent comme tous les objets (cf
            <a href="#oos">OOS</a>).</p>

        <?php Displays::docDispTitle(3, 'ort', 'Transfert'); ?>
        <p>Une référence n’a pas de contenu : il n’y a rien à transférer. Ce qui se synchronise, ce sont les
            liens de référence, qui suivent le mécanisme des liens (cf <a href="#ls">LS</a> et
            <a href="#bt">BT</a>), et les objets réels qu’ils désignent, qui suivent celui des objets (cf
            <a href="#oot">OOT</a>).</p>

        <?php Displays::docDispTitle(3, 'orr', 'Réservation'); ?>
        <p>La bibliothèque réserve deux familles d’objets pour ses besoins propres, et les applications ne
            doivent pas les employer avec un autre sens :</p>
        <ul>
            <li>les objets de référence, à identifiant aléatoire, définis dans
                <code>002_references.php</code> : autorités (<code>RID_SECURITY_AUTHORITY</code>,
                <code>RID_CODE_AUTHORITY</code>, <code>RID_TIME_AUTHORITY</code>,
                <code>RID_DIRECTORY_AUTHORITY</code>), rôles de groupe (<code>RID_OWNER</code>,
                <code>RID_WRITER</code>, <code>RID_FOLLOWER</code>), interfaces et applications
                (<code>RID_INTERFACE_APPLICATIONS</code>, <code>APPLICATION_NODE</code>), icônes
                (<code>REF_IMG</code>) ;</li>
            <li>les objets réservés textuels, dont le contenu nomme une propriété ou un type ; leur liste est
                maintenue dans <code>References::NODE_REFERENCES</code> et affichée en
                <a href="#oor">OOR</a>.</li>
        </ul>

        <?php Displays::docDispTitle(3, 'ori', 'Implémentation'); ?>
        <?php Displays::docDispTitle(4, 'orio', 'Implémentation des Options'); ?>
        <p>Ni les objets de référence ni les objets réservés n’ont d’option qui leur soit spécifique. Les
            options qui ont une influence sur la création des objets réservés et sur l’écriture de leurs liens
            sont celles des objets (cf <a href="#ooio">OOIO</a>).</p>

        <?php Displays::docDispTitle(4, 'oria', 'Implémentation des Actions'); ?>
        <p>Les objets réservés sont des objets comme les autres : les actions sur les objets s’y appliquent
            (cf <a href="#ooia">OOIA</a>). Pour la création et le changement des objets réservés des
            applications, le module de gestion (<code>module_manage.php</code>) utilise les chaînes :</p>
        <ul>
            <li><code>actaddnam</code> : porte le nom de la référence à créer ;</li>
            <li><code>actaddrid</code> : porte l’ID de l’objet de référence à créer ;</li>
            <li><code>actchrid</code> : porte l’ID de l’objet de référence dont on change le code ;</li>
            <li><code>actaddid</code> : porte l’ID de l’objet du code de l’application ;</li>
            <li><code>actadddsc</code> : définie mais non utilisée.</li>
        </ul>

        <?php Displays::docDispTitle(3, 'oro', 'Oubli'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>L'oubli volontaire de certains liens et objets n'est encore ni théorisé ni implémenté, mais deviendra
            indispensable lorsque l'espace viendra à manquer (CF <a href="#cn">CN</a>).</p>

        <?php
    }
}
