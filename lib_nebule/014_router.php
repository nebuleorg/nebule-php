<?php
declare(strict_types=1);
namespace Nebule\Library;

use const Nebule\Bootstrap\LIB_RID_INTERFACE_APPLICATIONS_ACTIVE;

/**
 * Routing to application.
 * Must be serialized on PHP session with nebule class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Router extends Functions
{
    public const array SESSION_SAVED_VARS = array();

    private string $_phpRID;
    private string $_hashType;
    private string $_codeBranchNID = '';
    private bool $_needUpdate = false;
    private string $_libraryIID = '';
    private string $_libraryOID = '';
    private array $_librarySID = array();
    private string $_applicationRID = '';
    private string $_applicationIID = '';
    private string $_applicationOID = '';
    private array $_applicationSID = array();
    private string $_applicationNameSpace = '';
    private bool $_applicationNoPreload = false;
    private ?ApplicationInterface $applicationInstance = null;
    private bool $_initStatus = false;

    protected function _initialisation(): void {
        $this->_phpRID = $this->getNidFromData(References::REFERENCE_OBJECT_APP_PHP);
        $this->_applicationRID = $this->getNidFromData(References::REFERENCE_OBJECT_APP_PHP);
        $this->_hashType = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_TYPE);
        $this->_getCurrentBranch();
        $this->_getCurrentLibrary();
        $this->_getArgUpdate();
        $this->_findApplicationIID();
        $this->_findApplicationOID();
        $this->_getApplicationNamespace();
        $this->_getApplicationPreload();
        $this->_initStatus = true;
        // Pas de sauvegarde de l'état ici : le constructeur s'exécute pendant
        // l'initialisation de la bibliothèque, avant la restauration de l'état
        // de session et avant tout login. Sauvegarder maintenant écraserit
        // l'état de la session précédente avec un état incomplet. La
        // sauvegarde se fait en fin de routage par router().
    }

    public function router(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_nebuleInstance->getLoadingStatus() || !$this->_initStatus) {
            return;
        }

        $this->_displayRouter();
        $this->_saveLibrarySession();
        $this->_saveApplicationOnSession();
    }

    public function getCodeBranchNID(): string {return $this->_codeBranchNID;}
    public function getLibraryIID(): string {return $this->_libraryIID;}
    public function getLibraryOID(): string {return $this->_libraryOID;}
    public function getLibrarySID(): array {return $this->_librarySID;}
    public function getApplicationIID(): string {return $this->_applicationIID;}
    public function getApplicationOID(): string {return $this->_applicationOID;}
    public function getApplicationSID(): array {return $this->_applicationSID;}
    public function getApplicationInstance(): ?Applications {return $this->_applicationInstance;}
    public function getApplicationNameSpace(): string {return $this->_applicationNameSpace;}
    public function getApplicationNoPreload(): bool {return $this->_applicationNoPreload;}

    /**
     * Get the code branch detected by bootstrap.
     * TODO maybe can be enhanced...
     * @return void
     */
    private function _getCurrentBranch(): void {
        global $codeBranchNID;
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_codeBranchNID = $codeBranchNID;
        $this->_metrologyInstance->addLog('Current branch : ' . $this->_codeBranchNID, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '9f1bf579');
    }

    private function _getCurrentLibrary(): void {
        global $bootstrapLibraryIID, $bootstrapLibraryOID, $bootstrapLibrarySID;;
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_libraryIID = $bootstrapLibraryIID;
        $this->_libraryOID = $bootstrapLibraryOID;
        $this->_librarySID = array($bootstrapLibrarySID); // FIXME on bootstrap.
    }

    /**
     * Get if codes need to be reloaded after an update of objects.
     * @return bool
     */
    public function getNeedUpdate(): bool { return $this->_needUpdate; }
    private function _getArgUpdate(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_needUpdate = $this->getHaveInput(References::COMMAND_UPDATE);
    }

    private function _findApplicationIID(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_applicationIID = $this->_findApplicationSleeping();
        if ($this->_applicationIID === '') {
            $this->_applicationIID = $this->_checkApplicationIID($this->_findApplicationAsk());
        }
        if ($this->_applicationIID === '') {
            $this->_applicationIID = $this->_checkApplicationIID($this->_findApplicationSession('bootstrapApplicationIID'));
        }
        if ($this->_applicationIID === '') {
            $this->_applicationIID = $this->_checkApplicationIID($this->_findApplicationConfig());
        }
        if (strlen($this->_applicationIID) !== 1 && !$this->_getApplicationRelatedLink(References::RID_INTERFACE_APPLICATIONS_ACTIVE)) {
            $this->_applicationIID = '';
        }
        if ($this->_applicationIID === '') {
            $this->_applicationIID = $this->_findApplicationDefault();
        }
        $this->_metrologyInstance->addLog('find application IID=' . $this->_applicationIID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '5bb68dab');
    }

    private function _checkApplicationIID(string $iid): string {
//        $this->_metrologyInstance->addLog('track functions IID=' . $iid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($iid === '') {
            $this->_metrologyInstance->addLog('empty', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3f8451cb');
            return '';
        }
        if (strlen($iid) === 1) {
            $iid = preg_replace('/^([0-9])/', '$1', $iid);
            if ($this->_configurationInstance->getOptionAsBoolean('permitApplication' . $iid)) {
                return $iid;
            }
            $this->_metrologyInstance->addLog('invalid short app', Metrology::LOG_LEVEL_ERROR, __METHOD__, '954a99c4');
            return '';
        }
        if (!Node::checkVirtualNID($iid)) {
            $this->_metrologyInstance->addLog('invalid virtual IID', Metrology::LOG_LEVEL_ERROR, __METHOD__, '43e6baa9');
            return '';
        }

        $instance = $this->_cacheInstance->newNodeByType($iid);
        if ($instance->getID() === '0') {
            $this->_metrologyInstance->addLog('null instance', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ff07a565');
            return '';
        }
        if (!$this->_ioInstance->checkLinkPresent($iid)) {
            $this->_metrologyInstance->addLog('without link', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e0171206');
            return '';
        }

        $links = array();
        $filter = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => References::RID_INTERFACE_APPLICATIONS,
            'bl/rl/nid2' => $instance->getID(),
            'bl/rl/nid3' => $this->_applicationRID,
            'bl/rl/nid4' => $this->_codeBranchNID,
            'bl/rl/nid5' => '',
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'code');
        if (count($links) === 0) {
            $this->_metrologyInstance->addLog('no definition link', Metrology::LOG_LEVEL_ERROR, __METHOD__, '081f9805');
            return '';
        }

        $this->_metrologyInstance->addLog('IID OK', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'e7e5cfd0');
        return $iid;
    }

    /**
     * Find the application code object ID to use.
     * If the application IID is short (single digit), the OID is the IID itself.
     * Otherwise, candidates are checked in order: the OID saved on session if
     * its IID matches the current one and no code update is asked, then the OID
     * attached to the application code links, and finally the default application
     * ('1' if permitted, else '0').
     *
     * @return void
     */
    private function _findApplicationOID(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($this->_applicationIID) === 1) {
            $this->_applicationOID = $this->_applicationIID;
        } else {
            if (!$this->_needUpdate && $this->_findApplicationSession('bootstrapApplicationIID') === $this->_applicationIID) {
                $this->_applicationOID = $this->_checkApplicationOID($this->_findApplicationSession('bootstrapApplicationOID'));
            }
            if ($this->_applicationOID === '') {
                $this->_applicationOID = $this->_checkApplicationOID($this->_findApplicationCode());
            }
            if ($this->_applicationOID === '') {
                $this->_applicationOID = $this->_findApplicationDefault();
            }
        }
        $this->_metrologyInstance->addLog('find application OID=' . $this->_applicationOID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '3e9b68d3');
    }

    /**
     * Check if an application code object ID is valid and usable.
     * A short ID (single digit) is accepted if the matching config option
     * 'permitApplicationN' allows it. A long OID is checked against its format,
     * the existence of a node instance, the presence of at least one link and of
     * the object content, a definition link from the application IID on the
     * current code branch, and a type link marking the object as PHP application
     * code. Returns the ID if valid, an empty string otherwise.
     *
     * @param string $oid Application code object ID to check.
     * @return string Valid application code object ID, or empty string if invalid.
     */
    private function _checkApplicationOID(string $oid): string {
//        $this->_metrologyInstance->addLog('track functions OID=' . $oid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($oid === '') {
            $this->_metrologyInstance->addLog('empty', Metrology::LOG_LEVEL_ERROR, __METHOD__, '9e55ac4a');
            return '';
        }
        if (strlen($oid) === 1) {
            $oid = preg_replace('/^([0-9])/', '$1', $oid);
            if ($this->_configurationInstance->getOptionAsBoolean('permitApplication' . $oid)) {
                return $oid;
            }
            $this->_metrologyInstance->addLog('invalid short app', Metrology::LOG_LEVEL_ERROR, __METHOD__, '953c5254');
            return '';
        }
        if (!Node::checkNID($oid)) {
            $this->_metrologyInstance->addLog('invalid OID', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b5568936');
            return '';
        }
        $instance = $this->_cacheInstance->newNodeByType($oid);
        if ($instance->getID() === '0') {
            $this->_metrologyInstance->addLog('null instance', Metrology::LOG_LEVEL_ERROR, __METHOD__, '61d0b13c');
            return '';
        }
        if (!$this->_ioInstance->checkLinkPresent($oid)) {
            $this->_metrologyInstance->addLog('without link', Metrology::LOG_LEVEL_ERROR, __METHOD__, '8a83ad5f');
            return '';
        }
        if (!$this->_ioInstance->checkObjectPresent($oid)) {
            $this->_metrologyInstance->addLog('without content', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5b2dc1ed');
            return '';
        }

        $links = array();
        $filter = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => $this->_applicationIID,
            'bl/rl/nid2' => $instance->getID(),
            'bl/rl/nid3' => $this->_codeBranchNID,
            'bl/rl/nid4' => '',
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'code');
        if (count($links) === 0) {
            $this->_metrologyInstance->addLog('no definition link', Metrology::LOG_LEVEL_ERROR, __METHOD__, '4df6e410');
            return '';
        }

        $links = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $instance->getID(),
            'bl/rl/nid2' => $this->_phpRID,
            'bl/rl/nid3' => $this->_hashType,
            'bl/rl/nid4' => '',
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'code');
        if (count($links) === 0) {
            $this->_metrologyInstance->addLog('no type link', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a52b9363');
            return '';
        }

        $this->_metrologyInstance->addLog('OID OK', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '634519a2');
        return $oid;
    }

    private function _findApplicationSleeping(): string {
        if (file_exists(\Nebule\Library\References::OBJECTS_FOLDER . '/' . \Nebule\Library\References::EXTERNAL_SLEEP_STATE)
            || file_exists(\Nebule\Library\References::OBJECTS_FOLDER . '/' . \Nebule\Library\References::INTERNAL_SLEEP_STATE)
        ) {
            return '9';
        }
        return '';
    }

    private function _findApplicationAsk(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->getFilterInput(References::COMMAND_SWITCH_APPLICATION);
    }

    private function _findApplicationSession(string $name): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        session_start();
        $iid = (isset($_SESSION[$name][0])) ? $_SESSION[$name][0] : '';
        session_abort();
        return $iid;
    }

    private function _findApplicationConfig(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_configurationInstance->getOptionAsString('defaultApplication');
    }

    private function _findApplicationDefault(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return ($this->_configurationInstance->getOptionAsBoolean('permitApplication1')) ? '1' : '0';
    }

    /**
     * Find the application code object ID from the application IID.
     * Reads the definition links signed by the application IID on the current code
     * branch and takes the youngest one. Also fills the application SID with the
     * signer of that link. Returns the linked code object ID.
     *
     * @return string Application code object ID, or empty string if not found.
     */
    private function _findApplicationCode(): string {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $instance = $this->_cacheInstance->newNodeByType($this->_applicationIID);
        $links = array();
        $filter = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => $this->_applicationIID,
            'bl/rl/nid3' => $this->_codeBranchNID,
            'bl/rl/nid4' => '',
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'code');
        $resultLink = $this->getYoungestLink($links); // FIXME verify it's a PHP type mime

        $this->_applicationSID = array($resultLink->getParsed()['bs/rs1/eid']); // FIXME more than one
        return $resultLink->getParsed()['bl/rl/nid2'];
    }

    private function _getApplicationNamespace(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($this->_applicationIID) == 1 || strlen($this->_applicationOID) == 1 || !$this->_ioInstance->checkObjectPresent($this->_applicationOID)) {
            $this->_metrologyInstance->addLog('namespace=Nebule\Library', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '49374854');
            $this->_applicationNameSpace = 'Nebule\Library';
            return;
        }

        $content = $this->_ioInstance->getObject($this->_applicationOID, 10000);
        foreach (preg_split("/((\r?\n)|(\r\n?))/", $content) as $line) {
            $l = trim($line);
            if (str_starts_with($l, "#")) {
                continue;
            }
            $name = trim((string)htmlspecialchars((string)strtok($l, ' ')));
            $value = trim(substr_replace(htmlspecialchars((string)strtok(' ')), '', -1));
            if ($name == 'namespace') {
                $this->_applicationNameSpace = $value;
                $this->_metrologyInstance->addLog('namespace=' . $value, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'fe5308a8');
                break;
            }
        }
    }

    private function _getApplicationPreload(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_getApplicationPreloadSession()) {
            $this->_applicationNoPreload = true;
        } elseif (strlen($this->_applicationIID) == 1) {
            $this->_applicationNoPreload = true;
        } elseif (!$this->_applicationNoPreload) {
            $this->_applicationNoPreload = $this->_getApplicationRelatedLink(References::RID_INTERFACE_APPLICATIONS_DIRECT);
        }

        if ($this->_applicationNoPreload) {
            $this->_metrologyInstance->addLog('do not preload application', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '0ac7d800');
        }
    }

    private function _getApplicationPreloadSession(): bool {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        session_start();
        $noPreloadSession = isset($_SESSION['bootstrapApplicationsInstances'][$this->_applicationOID]);
        session_abort();
        return $noPreloadSession;
    }

    private function _getApplicationRelatedLink(string $type): bool {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $instance = $this->_cacheInstance->newNodeByType($this->_applicationIID);
        $links = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $this->_applicationIID,
            'bl/rl/nid2' => $type,
            'bl/rl/nid3' => '',
            'bl/rl/nid4' => '',
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'code');
        if (sizeof($links) > 0) {
            return true;
        }
        return false;
    }

    private function _includeApplicationFile(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($this->_applicationIID) == 1) {
            return;
        }
        $this->_metrologyInstance->addLog('include application code OID=' . $this->_applicationOID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '8683e195');
        if ($this->_applicationOID == '' || $this->_applicationIID == '') {
            \Nebule\Bootstrap\bootstrap_setBreak('45', __METHOD__);
        } elseif (!\Nebule\Bootstrap\io_objectInclude($this->_applicationOID)) // FIXME move to I/O
            \Nebule\Bootstrap\bootstrap_setBreak('46', __METHOD__);
    }

    /**
     * Load the application instance.
     *
     * @return void
     */
    private function _instancingApplication(): void {
        global $nebuleInstance, $libraryPPCheckOK, $applicationInstance, $applicationNameSpace, $bootstrapApplicationOID;
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($this->_applicationIID) == 1) {
            return;
        }

        $nameSpace = $this->_applicationNameSpace;
        $nameSpaceApplication = $nameSpace.'\\Application';
        $applicationNameSpace = $nameSpaceApplication;

        if ($this->_applicationOID == ''
            || $this->_applicationOID == '0'
            || !$this->_nebuleInstance->getLoadingStatus()
            || !class_exists($nameSpaceApplication, false)
        ) {
            $this->_metrologyInstance->addLog('cannot find class Application on code NID=' . $this->_applicationOID . ' NS=' . $nameSpace,
                Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ea9e5908');
            return;
        }

        $this->_metrologyInstance->log_reopen($nameSpace); // . '\\' . Application::APPLICATION_NAME);

        // Get app instances from session if existed.
        $bootstrapApplicationInstanceSleep = '';
        session_start();
        if (isset($_SESSION['bootstrapApplicationsInstances'][$this->_applicationOID])
            && $_SESSION['bootstrapApplicationsInstances'][$this->_applicationOID] != '') {
            $bootstrapApplicationInstanceSleep = $_SESSION['bootstrapApplicationsInstances'][$this->_applicationOID];
        }
        session_abort();

        try {
            if ($bootstrapApplicationInstanceSleep == '') {
                $this->_metrologyInstance->addLog('application load new instance', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '397ce035');
                $this->_applicationInstance = new $nameSpaceApplication($this->_nebuleInstance);
            } else {
                $this->_metrologyInstance->addLog('application load serialized instance', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'b5f2f3f2');
                $this->_applicationInstance = unserialize($bootstrapApplicationInstanceSleep, ['allowed_classes' => true]);
            }
        } catch (\Throwable $e) {
            \Nebule\Bootstrap\log_reopen(\Nebule\Bootstrap\BOOTSTRAP_NAME);
            $this->_metrologyInstance->addLog('application load error ('  . $e->getCode() . ') : ' . $e->getFile()
                . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n" . $e->getTraceAsString(),
                Metrology::LOG_LEVEL_ERROR, __METHOD__, '202824cb');
            \Nebule\Bootstrap\bootstrap_setBreak('47', __METHOD__);
        }
    }

    private function _initialisationApplication(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($this->_applicationIID) == 1) {
            return;
        }

        if (! is_a($this->_applicationInstance, 'Nebule\Library\Applications')) {
            $this->_metrologyInstance->addLog('error init application', Metrology::LOG_LEVEL_ERROR, __METHOD__, '41ba02a9');
            return;
        }

        $this->_applicationInstance->setEnvironmentLibrary($this->_nebuleInstance);
        $this->_applicationInstance->initialisation();

        if (!$this->_applicationInstance->askDownload()) {
            $this->_applicationInstance->checkSecurity();
        }

        if ($this->_applicationNoPreload) {
            try {
                $this->_applicationInstance->router();
            } catch (\Throwable $e) {
                \Nebule\Bootstrap\log_reopen(\Nebule\Bootstrap\BOOTSTRAP_NAME);
                $this->_metrologyInstance->addLog('application router error ('  . $e->getCode() . ') : ' . $e->getFile()
                    . '('  . $e->getLine() . ') : '  . $e->getMessage() . "\n" . $e->getTraceAsString(),
                    Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b51282b5');
            }
        }
    }

    private function _displayLocalEntity(): void {
        $this->_metrologyInstance->addLog('input ' . \Nebule\Bootstrap\LIB_LOCAL_ENTITY_FILE . ' ask display local entity only', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'dcfc2e74');
        $content = '';
        if (file_exists(References::LOCAL_ENTITY_FILE)) {
            $ioReadMaxData = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
            $content = (string)file_get_contents(References::LOCAL_ENTITY_FILE, false, null, 0, $ioReadMaxData);
        }
        if ($content == '') {
            $content = 'undefined';
        }
        echo $content;
    }

    private function _displayRawNode(): void {
        $this->_metrologyInstance->addLog('input ' . \Nebule\Bootstrap\LIB_LOCAL_ENTITY_FILE . ' ask display raw node content', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '936812be');
        $content = '';
        $nid = $this->getFilterInput(References::OBJECTS_FOLDER, FILTER_FLAG_ENCODE_LOW);
        if (file_exists(References::OBJECTS_FOLDER . '/' . $nid)) {
            $ioReadMaxData = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
            $content = (string)file_get_contents(References::OBJECTS_FOLDER . '/' . $nid, false, null, 0, $ioReadMaxData);
        } elseif ($nid !== ''
            && $this->_nebuleInstance !== null
        ) {
            // Objet protégé : le contenu clair est supprimé de l'IO.
            // Sert le contenu déchiffré si l'entité déverrouillée a l'accès.
            $instance = new Node($this->_nebuleInstance, $nid);
            if ($instance->getMarkProtected()) {
                $decrypted = $instance->getContent(0);
                if (is_string($decrypted)) {
                    $content = $decrypted;
                }
            }
        }
        echo $content;
    }

    private function _displayRawLinks(): void {
        $this->_metrologyInstance->addLog('input ' . \Nebule\Bootstrap\LIB_LOCAL_ENTITY_FILE . ' ask display raw node content', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'fb75b804');
        $content = '';
        $nid = $this->getFilterInput(References::LINKS_FOLDER, FILTER_FLAG_ENCODE_LOW);
        if (file_exists(References::LINKS_FOLDER . '/' . $nid)) {
            $ioReadMaxData = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
            $content = (string)file_get_contents(References::LINKS_FOLDER . '/' . $nid, false, null, 0, $ioReadMaxData);
        }
        echo $content;
    }

    private function _displayLoadingAppX(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $name = $this->_applicationNameSpace . '\App' . $this->_applicationIID;
        if ($this->_applicationIID == '0' || $this->_configurationInstance->getOptionAsBoolean('permitApplication' . $this->_applicationIID)) {
            $instance = New $name($this->_nebuleInstance);
            $instance->setEnvironmentLibrary($this->_nebuleInstance);
            $instance->initialisation();
            $instance->display();
        }
    }

    public function instancingApplication(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (is_a($this->_applicationInstance, 'Nebule\Library\Applications')) {
            return;
        }
        $this->_includeApplicationFile();
        $this->_instancingApplication();
        $this->_initialisationApplication();
    }

    private function _displayLoadingApplication(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_metrologyInstance->addLog('load application without preload OID=' . $this->_applicationOID, Metrology::LOG_LEVEL_AUDIT, __FUNCTION__, 'e01ea813');
        $this->instancingApplication();
        // FIXME
    }

    private function _displayPreloadingApplication(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $name = $this->_applicationNameSpace . '\AppPreload';
        $instance = New AppPreload($this->_nebuleInstance);
        $instance->setEnvironmentLibrary($this->_nebuleInstance);
        $instance->initialisation();
        $instance->display();
    }

    private function _displayRouter(): void {
        global $bootstrapBreak, $needFirstSynchronization, $bootstrapInlineDisplay, $bootstrapApplicationIID,
               $bootstrapApplicationOID, $bootstrapApplicationNoPreload;
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        // Display only server entity if asked.
        // For compatibility and interoperability.
        if ($this->_nebuleInstance->getHaveInput(References::COMMAND_LOCAL_ENTITY_FILE)) {
            $this->_displayLocalEntity();
            return;
        }

        // Allow to download nodes and links as raw content to exchange datas. Can get protected data if entity unlocked.
        if ($this->_nebuleInstance->getHaveInput(References::OBJECTS_FOLDER)) {
            $this->_displayRawNode();
            return;
        }
        if ($this->_nebuleInstance->getHaveInput(References::LINKS_FOLDER)) {
            $this->_displayRawLinks();
            return;
        }

        $this->_metrologyInstance->addLog('load application code OID=' . $bootstrapApplicationOID, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'aab236ff');
        if (strlen($this->_applicationIID) === 1) {
            $this->_displayLoadingAppX();
        } elseif ($this->_applicationNoPreload) {
            $this->_displayLoadingApplication();
        } else {
            $this->_displayPreloadingApplication();
        }
    }

    private function _saveLibrarySession(): void {
        global $bootstrapLibraryIID, $bootstrapLibraryOID, $bootstrapLibrarySID;
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if (!$this->_nebuleInstance instanceof \Nebule\Library\nebule) {
            return;
        }
        $this->_metrologyInstance->addLog('save library state on session', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '01fc1f8f');

        $state = array(
            'v' => \Nebule\Library\nebule::NEBULE_FUNCTION_VERSION,
            'iid' => $bootstrapLibraryIID,
            'oid' => $bootstrapLibraryOID,
            'sid' => $bootstrapLibrarySID,
            'state' => $this->_nebuleInstance->getSessionState(),
        );
        $encoded = json_encode($state);

        session_start();
        // Supprime l'ancien format sérialisé si présent.
        unset($_SESSION['bootstrapLibraryIID'], $_SESSION['bootstrapLibraryOID'],
            $_SESSION['bootstrapLibrarySID'], $_SESSION['bootstrapLibraryInstances']);
        if (is_string($encoded)) {
            $_SESSION['bootstrapLibraryState'] = $encoded;
        } else {
            $this->_metrologyInstance->addLog('save library state on session failed', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5d6e7f8a');
        }
        session_write_close();
    }

    private function _saveApplicationOnSession(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        session_start();
        $_SESSION['bootstrapApplicationOID'][0] = $this->_applicationOID;
        $_SESSION['bootstrapApplicationIID'][0] = $this->_applicationIID;
        $_SESSION['bootstrapApplicationSID'][0] = $this->_applicationSID;
        $_SESSION['bootstrapApplicationIID'][$this->_applicationOID] = $this->_applicationOID;
        if ($this->_applicationInstance instanceof \Nebule\Library\Applications) {
            $_SESSION['bootstrapApplicationsInstances'][$this->_applicationOID] = serialize($this->_applicationInstance);
        }
        session_write_close();
    }
}