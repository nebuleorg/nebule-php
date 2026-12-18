<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Configuration class for the nebule library.
 * Must be serialized on PHP session with nebule class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Cache extends Functions
{
    public const array SESSION_SAVED_VARS = array(
        '_cache',
        '_cacheDateInsertion',
        '_flushCache',
    );

    public const string TYPE_NODE = 'node';
    public const string TYPE_GROUP = 'group';
    public const string TYPE_ENTITY = 'entity';
    public const string TYPE_LOCATION = 'location';
    public const string TYPE_CONVERSATION = 'conversation';
    public const string TYPE_CURRENCY = 'currency';
    public const string TYPE_TOKENPOOL = 'tokenpool';
    public const string TYPE_TOKEN = 'token';
    public const string TYPE_WALLET = 'wallet';
    public const string TYPE_BLOCLINK = 'bloclink';
    public const string TYPE_LINK = 'link';
    public const string TYPE_TRANSACTION = 'transaction';

    private array $_knownNodeType = array(
        self::TYPE_NODE => '\Nebule\Library\Node',
        self::TYPE_GROUP => '\Nebule\Library\Group',
        self::TYPE_ENTITY => '\Nebule\Library\Entity',
        self::TYPE_LOCATION => '\Nebule\Library\Localisation',
        self::TYPE_CONVERSATION => '\Nebule\Library\Conversation',
        self::TYPE_CURRENCY => '\Nebule\Library\Currency',
        self::TYPE_TOKENPOOL => '\Nebule\Library\TokenPool',
        self::TYPE_TOKEN => '\Nebule\Library\Token',
        self::TYPE_WALLET => '\Nebule\Library\Wallet',
    );

    private array $_cache = array();
    private array $_cacheDateInsertion = array();
    private int $_sessionBufferLimit = 0;
    private bool $_flushCache = false;

    protected function _initialisation(): void
    {
        $this->_sessionBufferLimit = $this->_configurationInstance->getOptionAsInteger('sessionBufferSize');
        $this->_getFlushCache();
        foreach ($this->_cache as $type => $table) {
            foreach ($table as $item => $instance) {
                $instance->setEnvironmentLibrary($this->_nebuleInstance);
                $instance->initialisation();
            }
        }
    }

    public function __wakeup() {}

    private function _getFlushCache(): void {
        if (filter_has_var(INPUT_GET, References::COMMAND_FLUSH)
            || filter_has_var(INPUT_POST, References::COMMAND_FLUSH)
        ) {
            $this->_metrologyInstance->addLog('ask flush cache', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '3aeed4ed');
            $this->_flushCache = true;
        }
    }

    public function getFlushCache(): bool { return $this->_flushCache; }

    public function readCacheOnSessionBuffer_DEPRECATED(): void {
        if ($this->_flushCache
            || !$this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')
        ) {
            return;
        }

        session_start();

        // Extrait les objets/liens du cache.
        $list = array();
        if (isset($_SESSION['Buffer'])) {
            $list = $_SESSION['Buffer'];
        }
        if (sizeof($list) > 0) {
            foreach ($list as $type => $table)
            {
                foreach ($table as $item => $value)
                {
                    $instance = unserialize($value, ['allowed_classes' => true]);
                    $this->_cache[$type][$item] = $instance;
                }
            }
        }
        if (isset($_SESSION['BufferDateInsertion'])) {
            $this->_cacheDateInsertion = $_SESSION['BufferDateInsertion'];
        }

        session_write_close();

        // Vérifie si le cache n'est pas trop gros. Le vide au besoin.
        $this->_getCacheNeedCleaning();
    }

    public function saveCacheOnSessionBuffer_DEPRECATED(): void
    {
        if ($this->_flushCache
            || !$this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')
        ) {
            return;
        }

        $this->_getCacheNeedCleaning();
        session_start();
        $_SESSION['Buffer'] = array();

        foreach ($this->_cache as $type => $table) {
            foreach ($table as $item => $instance) {
                if (isset($this->_cacheDateInsertion[$type][$item])) {
                    $_SESSION['Buffer'][$type][$item] = serialize($instance);
                    $_SESSION['BufferDateInsertion'][$type][$item] = $this->_cacheDateInsertion[$type][$item];
                }
            }
        }

        session_write_close();
    }

    public function flushBufferStore(): bool
    {
        $this->_metrologyInstance->addLog('flush buffer store', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
        session_start();
        unset($_SESSION['Buffer']);
        $_SESSION['Buffer'] = array();
        session_write_close();
        return true;
    }

    private function _cleanCacheOverflow(int $c = 0): void
    {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')
            || !is_numeric($c)
            || $c <= 0
        ) {
            return;
        }

        if ($c > 100) {
            $this->_metrologyInstance->addLog(__METHOD__ . ' cache need flush ' . $c . '/' . sizeof($this->_cacheDateInsertion), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '5bdb6961');
        }

        // Ne doit pas évincer les entités déverrouillées : leur état
        // (mot de passe en mémoire) ne peut pas être reconstruit depuis
        // les objets sur disque.
        $protected = array();
        for ($i = 0; $i < $c; $i++)
        {
            $refTime = PHP_FLOAT_MAX;
            $refType = '';
            $refItem = '';
            foreach ($this->_cacheDateInsertion as $type => $table)
            {
                foreach ($table as $item => $value)
                {
                    if (isset($protected[$type][$item]) || $value >= $refTime) {
                        continue;
                    }
                    if ($type == self::TYPE_ENTITY
                        && isset($this->_cache[$type][$item])
                        && $this->_cache[$type][$item] instanceof Entity
                        && $this->_cache[$type][$item]->getIsUnlocked()
                    ) {
                        $protected[$type][$item] = true;
                        continue;
                    }
                    $refTime = $value;
                    $refItem = $item;
                    $refType = $type;
                }
            }
            if ($refItem != '')
            {
                unset($this->_cache[$refType][$refItem]);
                unset($this->_cacheDateInsertion[$refType][$refItem]);
            }
        }
    }

    private function _getAllCachesSize(): int
    {
        $count = 0;
        foreach ($this->_cache as $type => $table) {
            $count += sizeof($table);
        }
        return $count;
    }

    /**
     * Évince les entrées les plus anciennes du cache lorsque l'occupation
     * mémoire dépasse le plafond de l'option cacheMemoryLimit.
     * Le plafond est aussi borné à 75% de la limite mémoire de PHP pour ne
     * jamais laisser le cache consommer toute la mémoire disponible.
     * Les entités déverrouillées sont préservées.
     *
     * @return void
     */
    private function _getCacheNeedMemory(): void
    {
        $limitMB = $this->_configurationInstance->getOptionAsInteger('cacheMemoryLimit');
        if ($limitMB <= 0) {
            return;
        }

        // Limite mémoire de PHP, en octets. -1 ou 0 = illimitée.
        $memoryLimit = $this->_parsePHPMemoryLimit(ini_get('memory_limit'));
        if ($memoryLimit > 0 && $limitMB * 1048576 > (int)($memoryLimit * 3 / 4)) {
            $limitMB = (int)($memoryLimit * 3 / 4 / 1048576);
            if ($limitMB <= 0) {
                return;
            }
        }

        $limit = $limitMB * 1048576;
        if (memory_get_usage() <= $limit) {
            return;
        }

        $target = (int)($limit * 0.8);
        $this->_metrologyInstance->addLog('cache memory eviction, usage=' . memory_get_usage() . ' limit=' . $limit,
            Metrology::LOG_LEVEL_NORMAL, __METHOD__, '8f6c2c40');

        // Compte les entrées préservées pour éviter une boucle infinie
        // s'il ne reste plus rien à évincer.
        $evicted = $this->_getAllCachesSize();
        while (memory_get_usage() > $target && $evicted > 0) {
            $before = $this->_getAllCachesSize();
            $this->_cleanCacheOverflow(1);
            $after = $this->_getAllCachesSize();
            if ($after >= $before) {
                break; // Plus rien d'évinciable (entités déverrouillées préservées).
            }
            $evicted = $after;
        }
    }

    /**
     * Convertit la valeur de memory_limit de PHP en octets.
     * Retourne -1 si illimitée, 0 si indéterminée.
     *
     * @param string|false $value
     * @return int
     */
    private function _parsePHPMemoryLimit(string|false $value): int
    {
        if ($value === false || $value === '') {
            return 0;
        }
        $value = trim($value);
        if ($value === '-1') {
            return -1;
        }
        $unit = strtolower(substr($value, -1));
        $number = (int)$value;
        return match ($unit) {
            'g' => $number * 1073741824,
            'm' => $number * 1048576,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function _getCacheNeedOnePlace(): void
    {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')) {
            return;
        }

        $size = $this->_getAllCachesSize();
        $limit = $this->_sessionBufferLimit;
        if ($size >= $limit) {
            $this->_cleanCacheOverflow($size - $limit + 1);
        }
    }

    private function _getCacheNeedCleaning(): void
    {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')) {
            return;
        }

        $size = $this->_getAllCachesSize();
        $limit = $this->_sessionBufferLimit;
        if ($size >= $limit) {
            $this->_cleanCacheOverflow($size - $limit);
        }
    }

    private function _checkKnownNodeType(string &$type): bool
    {
        if (array_key_exists($type, $this->_knownNodeType)) {
            return true;
        }
        return false;
    }

    private function _filterNodeType(string &$type): void
    {
        if (!$this->_checkKnownNodeType($type)) {
            $type = self::TYPE_NODE;
        }
    }

    public function getIsOnCache(string $nid, string $type = ''): bool
    {
        if ($this->_flushCache || $nid === '' || $nid === '0') {
            return false;
        }

        if ($type === '') {
            foreach ($this->_knownNodeType as $known => $item) {
                if (isset($this->_cache[$known][$nid])) {
                    return true;
                }
            }
        } else {
            $this->_filterNodeType($type);
            if (isset($this->_cache[$type][$nid])) {
                return true;
            }
        }

        return false;
    }

    public function newVirtualNode(): Node {
        $nid = bin2hex($this->_cryptoInstance->getRandom(References::VIRTUAL_NODE_SIZE)) . '.none.' . (References::VIRTUAL_NODE_SIZE * 8);
//        $this->_metrologyInstance->addLog('new virtual nid ' . $nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new Node($this->_nebuleInstance, $nid);
        $this->_cache[self::TYPE_NODE][$nid] = $instance;
        $this->_writeCacheTimestamp($nid, self::TYPE_NODE);
        return $instance;
    }

    /**
     * Index du cache à sauvegarder sur la session PHP au format JSON.
     * Contient uniquement la liste des NIDs par type ; le contenu des
     * instances est rel paresseusement depuis les objets et liens.
     *
     * @return array
     */
    public function getSessionState(): array {
        $state = array();
        foreach ($this->_cache as $type => $table) {
            $state[$type] = array_keys($table);
        }
        return $state;
    }

    /**
     * Restaure l'index du cache depuis l'état JSON de session.
     * Réinstancie les nœuds par type ; leur contenu sera relu à la demande.
     *
     * @param array $state
     * @return void
     */
    public function setSessionState(array $state): void {
        foreach ($state as $type => $nids) {
            if (!is_string($type) || !is_array($nids)) {
                continue;
            }
            foreach ($nids as $nid) {
                if (is_string($nid)) {
                    $this->newNodeByType($nid, $type);
                }
            }
        }
    }

    /**
     * Liste des instances d'entités présentes dans le cache.
     *
     * @return array
     */
    public function getEntitiesOnCache(): array {
        return $this->_cache[self::TYPE_ENTITY] ?? array();
    }

    public function newNodeByType(string $nid, string $type = Cache::TYPE_NODE): Node|Entity|Group|Conversation|Currency|TokenPool|Token|Wallet {
//        $this->_metrologyInstance->addLog('new nod NID=' . $nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_filterNodeType($type);

        if ($this->getIsOnCache($nid, $type)) {
            $instance = $this->_cache[$type][$nid];
            $this->_writeCacheTimestamp($nid, $type);
        } else {
            $instance = null;
            foreach ($this->_knownNodeType as $known => $item) {
                if ($type == $known) {
                    $instance = new $item($this->_nebuleInstance, $nid);
                    break;
                }
            }
            $this->_writeCacheNodes($instance, $type);
        }
        return $instance;
    }

    public function newNode(string $nid): \Nebule\Library\Node {
//        $this->_metrologyInstance->addLog('new nod NID=' . $nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->getIsOnCache($nid, self::TYPE_NODE)) {
            $instance = $this->_cache[self::TYPE_NODE][$nid];
            $this->_writeCacheTimestamp($nid, self::TYPE_NODE);
        } else {
            $instance = new \Nebule\Library\Node($this->_nebuleInstance, $nid);
            $this->_writeCacheNodes($instance, self::TYPE_NODE);
        }
        return $instance;
    }

    public function newGroup(string $nid): \Nebule\Library\Group {
//        $this->_metrologyInstance->addLog('new group GID=' . $nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->getIsOnCache($nid, self::TYPE_GROUP)) {
            $instance = $this->_cache[self::TYPE_GROUP][$nid];
            $this->_writeCacheTimestamp($nid, self::TYPE_GROUP);
        } else {
            $instance = new \Nebule\Library\Group($this->_nebuleInstance, $nid);
            $this->_writeCacheNodes($instance, self::TYPE_GROUP);
        }
        return $instance;
    }

    public function newEntity(string $nid): \Nebule\Library\Entity {
//        $this->_metrologyInstance->addLog('new group GID=' . $nid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->getIsOnCache($nid, self::TYPE_ENTITY)) {
            $instance = $this->_cache[self::TYPE_ENTITY][$nid];
            $this->_writeCacheTimestamp($nid, self::TYPE_ENTITY);
        } else {
            $instance = new \Nebule\Library\Entity($this->_nebuleInstance, $nid);
            $this->_writeCacheNodes($instance, self::TYPE_ENTITY);
        }
        return $instance;
    }

    public function newBlockLink(string $link, string $type = cache::TYPE_BLOCLINK): blocLinkInterface
    {
        // FIXME
        if (!$this->_flushCache
            && isset($this->_cache[$type][$link])
        ) {
            $this->_cacheDateInsertion[$type][$link] = microtime(true);
            $instance = $this->_cache[$type][$link];
        } else {
            $instance = new \Nebule\Library\BlocLink($this->_nebuleInstance, $link, $type);
            $this->_writeCacheBlockLinks($instance, Cache::TYPE_BLOCLINK);
        }
        return $instance;
    }

    private function _writeCacheTimestamp(string $nid, string $type): void
    {
        $this->_cacheDateInsertion[$type][$nid] = microtime(true);
    }

    private function _writeCacheNodes(Node $instance, string $type): void
    {
        if ($this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')
            && $instance->getID() != '0'
        ) {
            $this->_getCacheNeedOnePlace();
            $this->_cache[$type][$instance->getID()] = $instance;
            $this->_writeCacheTimestamp($instance->getID(), $type);
            $this->_getCacheNeedMemory();
        }
    }

    private function _writeCacheBlockLinks(BlocLink $instance, string $type): void
    {
        if ($this->_configurationInstance->getOptionAsBoolean('permitSessionBuffer')
            && !$instance->getIsNew()
        ) {
            $this->_getCacheNeedOnePlace();
            $this->_cache[$type][$instance->getLID()] = $instance;
            $this->_writeCacheTimestamp($instance->getLID(), $type);
            $this->_getCacheNeedMemory();
        }
    }

    public function unsetOnCache(string $item, string $type = Cache::TYPE_NODE): bool
    {
        $this->_filterNodeType($type);

        if ($item === '' && isset($this->_cache[$type][$item])){
            unset($this->_cache[$type][$item], $this->_cacheDateInsertion[$type][$item]);
            return true;
        }
        return false;
    }

    public function unsetObjectOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_NODE);
    }

    public function getCacheObjectSize(): int
    {
        if (isset($this->_cache[self::TYPE_NODE])) {
            return sizeof($this->_cache[self::TYPE_NODE]);
        } else {
            return 0;
        }
    }

    public function unsetEntityOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_ENTITY);
    }

    public function getCacheEntitySize(): int
    {
        if (isset($this->_cache[self::TYPE_ENTITY])) {
            return sizeof($this->_cache[self::TYPE_ENTITY]);
        } else {
            return 0;
        }
    }

    public function unsetGroupOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_GROUP);
    }

    public function getCacheGroupSize(): int
    {
        if (isset($this->_cache[self::TYPE_GROUP])) {
            return sizeof($this->_cache[self::TYPE_GROUP]);
        } else {
            return 0;
        }
    }

    public function unsetConversationOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_CONVERSATION);
    }

    public function getCacheConversationSize(): int
    {
        if (isset($this->_cache[self::TYPE_CONVERSATION])) {
            return sizeof($this->_cache[self::TYPE_CONVERSATION]);
        } else {
            return 0;
        }
    }

    public function unsetCurrencyOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_CURRENCY);
    }

    public function getCacheCurrencySize(): int
    {
        if (isset($this->_cache[self::TYPE_CURRENCY])) {
            return sizeof($this->_cache[self::TYPE_CURRENCY]);
        } else {
            return 0;
        }
    }

    public function unsetTokenPoolOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_TOKEN);
    }

    public function getCacheTokenSize(): int
    {
        if (isset($this->_cache[self::TYPE_TOKEN])) {
            return sizeof($this->_cache[self::TYPE_TOKEN]);
        } else {
            return 0;
        }
    }

    public function unsetTokenOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_TOKENPOOL);
    }

    public function getCacheTokenPoolSize(): int
    {
        if (isset($this->_cache[self::TYPE_TOKENPOOL])) {
            return sizeof($this->_cache[self::TYPE_TOKENPOOL]);
        } else {
            return 0;
        }
    }

    public function unsetWalletOnCache(string $id): bool
    {
        return $this->unsetOnCache($id, self::TYPE_WALLET);
    }

    public function getCacheWalletSize(): int
    {
        if (isset($this->_cache[self::TYPE_WALLET])) {
            return sizeof($this->_cache[self::TYPE_WALLET]);
        } else {
            return 0;
        }
    }



    private function _filterLinkType(string &$type): void
    {
        if ($type !== self::TYPE_LINK
            && $type !== self::TYPE_TRANSACTION
        ) {
            $type = self::TYPE_LINK;
        }
    }

    /**
     * Retire le cache d'une transaction.
     * C'est utilisé lorsque l'on modifie une propriété et que l'on souhaite forcer la relecture de la transaction.
     *
     * @param $link string
     * @return boolean
     */
    public function unsetCacheLink(string $link): bool
    {
        return $this->unsetOnCache($link, self::TYPE_LINK);
    }

    /**
     * Retourne le nombre de liens dans le cache.
     *
     * @return integer
     */
    public function getCacheLinkSize(): int
    {
        if (isset($this->_cache[self::TYPE_LINK])) {
            return sizeof($this->_cache[self::TYPE_LINK]);
        } else {
            return 0;
        }
    }

    public function setNewNodeType(string $type, string $class): bool {
        if (! isset($this->_knownNodeType[$type])) {
            $this->_knownNodeType[$type] = $class;
            return true;
        }
        return false;
    }
}