<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;

/**
 * Functions for the nebule library and more.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Functions
{
    public const array SESSION_SAVED_VARS = array(); // Replaced on child classes.
    public const string DEFAULT_CLASS = ''; // Replaced on child classes.
    public const string TYPE = ''; // Replaced on child classes.

    protected ?nebule $_nebuleInstance = null;
    protected ?Metrology $_metrologyInstance = null;
    protected ?Configuration $_configurationInstance = null;
    protected ?Rescue $_rescueInstance = null;
    protected ?Authorities $_authoritiesInstance = null;
    protected ?Entities $_entitiesInstance = null;
    protected ?Recovery $_recoveryInstance = null;
    protected ?Cache $_cacheInstance = null;
    protected ?Session $_sessionInstance = null;
    protected ?Tokenize $_tokenizeInstance = null;
    protected ?Router $_routerInstance = null;
    protected ?ioInterface $_ioInstance = null;
    protected ?CryptoInterface $_cryptoInstance = null;
    protected ?SocialInterface $_socialInstance = null;
    protected ?Applications $_applicationInstance = null;
    protected ?Displays $_displayInstance = null;
    protected ?Actions $_actionInstance = null;
    protected ?Translates $_translateInstance = null;
    protected bool $_environmentLibrarySet = false;
    protected bool $_environmentApplicationSet = false;
    protected bool $_initialisationSet = false;
    protected array $_listClasses = array();
    protected array $_listTypes = array();
    protected array $_listInstances = array();
    //private ?Functions $_defaultInstance = null;
    protected bool $_ready = false;

    public function __construct(nebule $nebuleInstance){
        // La métrologie est posée dès la construction pour que les journaux
        // ne fassent pas de fatale avant l'appel à setEnvironmentLibrary().
        // Seule instance non concernée : Metrology elle-même, créée en premier
        // par nebule et qui n'utilise pas ce membre en interne.
        $this->_metrologyInstance = $nebuleInstance->getMetrologyInstance();
    }

    public function __sleep() { return $this::SESSION_SAVED_VARS; }

    public function __wakeup() {}

    public function setEnvironmentLibrary(nebule $nebuleInstance): void {
//        $nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, $this::class . '::' . __METHOD__, '1111c0de');
        if ($this->_environmentLibrarySet) {
            return;
        }
        $this->_environmentLibrarySet = true;

        $this->_nebuleInstance = $nebuleInstance;
        $this->_metrologyInstance = $this->_nebuleInstance->getMetrologyInstance();
        $this->_configurationInstance = $this->_nebuleInstance->getConfigurationInstance();
        $this->_rescueInstance = $this->_nebuleInstance->getRescueInstance();
        $this->_authoritiesInstance = $this->_nebuleInstance->getAuthoritiesInstance();
        $this->_entitiesInstance = $this->_nebuleInstance->getEntitiesInstance();
        $this->_recoveryInstance = $this->_nebuleInstance->getRecoveryInstance();
        $this->_cacheInstance = $this->_nebuleInstance->getCacheInstance();
        $this->_sessionInstance = $this->_nebuleInstance->getSessionInstance();
        $this->_tokenizeInstance = $this->_nebuleInstance->getTokenizeInstance();
        $this->_ioInstance = $this->_nebuleInstance->getIoInstance();
        $this->_cryptoInstance = $this->_nebuleInstance->getCryptoInstance();
        $this->_socialInstance = $this->_nebuleInstance->getSocialInstance();
        $this->_routerInstance = $this->_nebuleInstance->getRouterInstance();
    }

    public function setEnvironmentApplication(Applications $applicationInstance): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, $this::class . '::' . __METHOD__, '1111c0de');
        if ($this->_environmentApplicationSet) {
            return;
        }
        $this->_environmentApplicationSet = true;

        $this->_applicationInstance = $applicationInstance;
        $this->_displayInstance = $this->_applicationInstance->getDisplayInstance();
        $this->_actionInstance = $this->_applicationInstance->getActionInstance();
        $this->_translateInstance = $this->_applicationInstance->getTranslateInstance();
    }

    /**
     * Call subfunction XXX:_initialisation() but only one time, the first time.
     * @return void
     */
    public function initialisation(): void {
//        $this->_metrologyInstance->addLog('track functions ' . get_class($this), Metrology::LOG_LEVEL_FUNCTION, $this::class . '::' . __METHOD__, '1111c0de');
        if ($this->_initialisationSet) {
            return;
        }
        $this->_initialisationSet = true;

        $this->_initialisation();
    }

    protected function _initialisation(): void{}

    protected function _initSubInstance(string $class): functions {
//        $this->_metrologyInstance->addLog('track functions ' . get_class($this), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $instance = new $class($this->_nebuleInstance);
        $instance->setEnvironmentLibrary($this->_nebuleInstance);
        $instance->initialisation();
        $type = strtolower($instance::TYPE);

        $this->_metrologyInstance->addLog('add sub-instance ' . $class . ' as ' . $type, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '68634e7f');
        $this->_listClasses[$type] = $class;
        $this->_listTypes[$class] = $type;
        $this->_listInstances[$type] = $instance;

        return $instance;
    }

    protected function _getDefaultSubInstance(string $name): Functions {
//        $this->_metrologyInstance->addLog('track functions ' . get_class($this), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $option = strtolower($this->_configurationInstance->getOptionAsString($name));
        if (isset($this->_listClasses[$option])) {
            $this->_metrologyInstance->addLog('get default instance with option', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '04260a5e');
            $defaultInstance = $this->_listInstances[$option];
            $this->_ready = true;
        } elseif (isset($this->_listClasses[$this::DEFAULT_CLASS])) {
            $this->_metrologyInstance->addLog('get default instance with default value', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'f2f81904');
            $defaultInstance = $this->_listInstances[$this::DEFAULT_CLASS];
            $this->_ready = true;
        } else {
            $defaultInstance = $this;
            $this->_metrologyInstance->addLog('no default ' . get_class($this) . ' class found', Metrology::LOG_LEVEL_ERROR, __METHOD__, '72cc9a1b');
        }
        $this->_metrologyInstance->addLog('set default class ' . get_class($defaultInstance), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '4233cb6c');
        return $defaultInstance;
    }

    public function getReady(): bool { return $this->_ready; }



    public function getTypedInstanceFromNID(string $nid): Node {
        $social = 'all';

        if ($nid === '0'
            || $nid === ''
        ) {
            $instance = $this->_cacheInstance->newNodeByType('0');
        } else {
            $instance = $this->_cacheInstance->newNode($nid);
            if ($instance->getIsEntity($social)) {
                $instance = $this->_cacheInstance->newEntity($nid);
            } elseif ($instance->getIsConversation($social)) {
                $instance = $this->_cacheInstance->newNodeByType($nid, \Nebule\Library\Cache::TYPE_CONVERSATION);
            } elseif ($instance->getIsGroup($social)) {
                $instance = $this->_cacheInstance->newGroup($nid);
            } else {
                $protected = $instance->getMarkProtected();
                if ($protected) {
                    $instance = $this->_cacheInstance->newNode($instance->getID());
                }
                if ($instance->getType('all') === References::REFERENCE_OBJECT_ENTITY) {
                    $instance = $this->_cacheInstance->newEntity($nid);
                }
            }
        }

        return $instance;
    }

    /**
     * Compare two nebule link dates (bl/rc : mod>chr).
     * MOD is the date epoch ('0' for now) and CHR is the date value in that epoch.
     * Same as the bootstrap function lnk_dateCompare().
     * Returns -1 if the first date is older, 1 if newer, 0 if equal.
     *
     * @param string $mod1 Epoch of the first date.
     * @param string $chr1 Value of the first date.
     * @param string $mod2 Epoch of the second date.
     * @param string $chr2 Value of the second date.
     * @return integer
     */
    public function dateCompare(string $mod1, string $chr1, string $mod2, string $chr2): int {
        // Convert first date.
        if ($mod1 === '0') {
            $numChr1 = (double)$chr1;
        } else {
            $numChr1 = (int)$chr1;
        }

        // Convert second date.
        if ($mod2 === '0') {
            $numChr2 = (double)$chr2;
        } else {
            $numChr2 = (int)$chr2;
        }

        // Comparing
        if ($numChr1 < $numChr2) {
            return -1;
        }
        if ($numChr1 > $numChr2) {
            return 1;
        }
        return 0;
    }

    /**
     * Get the youngest link of a list of links.
     * The date used to compare links is the date of the bloc link (bl/rc) holding
     * each link, as a link register has no date of its own. If several links share
     * the youngest date, the first one is returned. Returns null if the list is empty.
     *
     * @param array $links List of LinkRegister instances.
     * @return LinkRegister|null Youngest link, or null if the list is empty.
     */
    public function getYoungestLink(array $links): ?LinkRegister {
        if (count($links) === 0) {
            return null;
        }
        $resultLink = $links[array_key_first($links)];
        foreach ($links as $link) {
            if ($this->dateCompare($link->getBlocLink()->getParsed()['bl/rc/mod'],
                    $link->getBlocLink()->getParsed()['bl/rc/chr'],
                    $resultLink->getBlocLink()->getParsed()['bl/rc/mod'],
                    $resultLink->getBlocLink()->getParsed()['bl/rc/chr']) > 0) {
                $resultLink = $link;
            }
        }
        return $resultLink;
    }

    /**
     * Create and write object from text.
     * TODO protection
     *
     * @param string  $text
     * @param boolean $protect
     * @param bool    $obfuscate
     * @return string
     */
    public function createTextAsObject(string &$text, bool $protect = false, bool $obfuscate = false): string {
        if (!$this->_configurationInstance->checkBooleanOptions(array('unlocked','permitWrite','permitWriteObject','permitWriteLink'))
            || $text === ''
            || $protect // TODO
        ) {
            return '';
        }

        $textOID = $this->getNidFromData($text);
        $this->_ioInstance->setObject($textOID, $text);
        $propertyOID = $this->_nebuleInstance->getFromDataNID('text/plain');
        $propertyRID = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_TYPE);
        $link = 'l>' . $textOID . '>' . $propertyOID . '>' . $propertyRID;
        $newBlockLink = new BlocLink($this->_nebuleInstance, 'new');
        $newLink = new LinkRegister($this->_nebuleInstance, $link, $newBlockLink);
        if ($obfuscate && !$newLink->setObfuscate()) {
            return '';
        }
        $newBlockLink->signwrite($this->_entitiesInstance->getGhostEntityInstance());

        return $textOID;
    }

    public function getNidFromData(string $data, string $algo = ''): string {
        if ($algo === '') {
            $algo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');
        }
        return $this->_cryptoInstance->hash($data, $algo) . '.' . $algo;
    }

    /**
     * This function gets content as an argument named $name on GET or POST methods. The method POST has priority.
     * Usually, $flag is FILTER_FLAG_NO_ENCODE_QUOTES.
     * When the content can have sensitive data like password, use $logContent=false to disable logging the content of
     *   the data.
     * By default, data is trimmed, but this can be disabled with $noTrim=true.
     * @param string $name
     * @param int    $flag
     * @param bool   $logContent
     * @param bool   $noTrim
     * @return string
     */
    public function getFilterInput(string $name, int $flag=0, bool $logContent=true, bool $noTrim = false): string {
        if ($name === '') {
            return '';
        }
        $arg = '';
        $type = 'POST';
        try {
            if (filter_has_var(INPUT_POST, $name)) {
                $arg = filter_input(INPUT_POST, $name, FILTER_SANITIZE_STRING, $flag);
                //$this->_nebuleInstance->getMetrologyInstance()->addLog('DEBUGGING POST name=' . $name . ' arg=' . $arg, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
                if ($arg === false || $arg === null) {
                    $arg = '';
                }
                if (! $noTrim) {
                    $arg = trim($arg);
                }
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog("error reading '$name' on POST "
                . ' ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '9afa9eda');
        }
        if ($arg === '') {
            $type = 'GET';
            try {
                if (filter_has_var(INPUT_GET, $name)) {
                    $arg = filter_input(INPUT_GET, $name, FILTER_SANITIZE_STRING, $flag);
                    //$this->_nebuleInstance->getMetrologyInstance()->addLog('DEBUGGING GET name=' . $name . ' arg=' . $arg, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');
                    if ($arg === false || $arg === null) {
                        $arg = '';
                    }
                    if (! $noTrim) {
                        $arg = trim($arg);
                    }
                }
            } catch (\Throwable $e) {
                $this->_metrologyInstance->addLog("error reading '$name' on GET "
                    . ' ('  . $e->getCode() . ') : ' . $e->getFile()
                    . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n"
                    . $e->getTraceAsString(), Metrology::LOG_LEVEL_ERROR, __METHOD__, '40aeb7cd');
            }
        }
        if ($arg === '') {
            $this->_metrologyInstance->addLog("get filtered input '$name' not present", Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'd15e6dba');
        } else {
            $argContent = $arg;
            if (!$logContent) {
                $argContent = '-censored-';
            }
            $this->_metrologyInstance->addLog("get filtered input '$name' type $type result=$argContent", Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'cf05e78e');
        }
        return $arg;
    }
    public function getHaveInput(string $name): bool {
        return $this->_nebuleInstance->getHaveInput($name);
    }

    public function getIsRID(String $nid): bool { return $this->_nebuleInstance->getIsRID($nid); }
    public function getNodeIsRID(Node $nid): bool { return $this->_nebuleInstance->getIsRID($nid->getID()); }
}
