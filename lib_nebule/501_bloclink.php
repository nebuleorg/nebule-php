<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class to manage one bloc of links.
 * Each bloc can contain many link registers.
 * A link, described as a bloc containing registers, is a frozen and signed string with different parts: BH, BL and BS.
 *   The link registers are not signed, but a bloc link containing them is usually signed by an entity (cryptographic
 *   bi-key). If not signed or with uncheckable sign, the link is readable but unusable.
 * In the library, an instance of a bloc link BlocLink() can be created from an existing link string. This instance will
 *   contain internal and public properties to manage and use the link. Some limits are set to avoid overflows.
 * Or, in case of a new link to create, a new instance BlocLink() can be created with the 'new' string. After creation,
 *   one or more link registers can be added to the bloc link, depending on the limits. Finally, the bloc link is
 *   signed with an unlocked entity, by default the connected entity.
 * The limits are set by the configuration subsystem, usually on a configuration file:
 * - linkMaxRL: maximum number of link registers in a bloc link ($_maxRL);
 * - linkMaxUIDbyRL: maximum number of UID for one link register ($_maxUIDbyRL);
 * - linkMaxRS: maximum number of signers for the bloc link ($_maxRS).
 *
 * @author    Projet nebule
 * @license   GNU GPLv3
 * @copyright Projet nebule
 * @link      www.nebule.org
 */
class BlocLink extends Functions implements blocLinkInterface
{
    public const array SESSION_SAVED_VARS = array(
            '_rawBlocLink',
            '_linksType',
            '_links',
            '_parsed',
            '_isNew',
            '_newLinkCount',
            '_checkCompleted',
            '_valid',
            '_validStructure',
            '_signed',
            '_maxRL',
            '_maxUIDbyRL',
            '_maxRS',
            '_lid',
            '_newBL',
    );

    public const string LINK_VERSION = '2:0';
    public const int NID_MIN_HASH_SIZE = 64;
    public const int NID_MIN_NONE_SIZE = 8;
    public const int NID_MAX_HASH_SIZE = 8192;
    public const int NID_MIN_ALGO_SIZE = 2;
    public const int NID_MAX_ALGO_SIZE = 12;
    // Taille maximale de la partie signature (hexa) du champ SIG. Les
    // signatures PQC sont longues : jusqu'à 49856 octets pour slhdsa.256f,
    // soit 99712 caractères hexadécimaux. Distinct de NID_MAX_HASH_SIZE,
    // qui borne les valeurs de haché des NID.
    public const int NID_MAX_SIG_SIZE = 102400;
    public const int LINK_MAX_BL_SIZE = 16384;
    public const int LINK_MAX_BS_SIZE = 102400;
    public const int LINK_MAX_RL_SIZE = 4096;
    // Taille maximale du champ RS (NID>SIG) et de sa partie signature.
    // Couvre les signatures PQC les plus longues (slhdsa.256f = 99712
    // caractères hexadécimaux). Le plafond global reste la taille du bloc
    // lien (LINK_MAX_BL_SIZE + LINK_MAX_BS_SIZE).
    public const int LINK_MAX_RS_SIZE = 102400;

    protected string $_rawBlocLink = '';
    protected string $_linksType = '';
    protected array $_links = array();
    protected array $_parsed = array();
    protected bool $_isNew = false;
    protected int $_newLinkCount = 0;
    protected bool $_checkCompleted = false;
    protected bool $_valid = false;
    protected bool $_validStructure = false;
    protected bool $_signed = false;
    protected int $_maxRL = 0;
    protected int $_maxUIDbyRL = 0;
    protected int $_maxRS = 0;
    protected ?string $_lid = null;
    private string $_newBL = '';

    public function __construct(nebule $nebuleInstance, string $blocLink = 'new', string $linkType = Cache::TYPE_LINK)
    {
        parent::__construct($nebuleInstance);
        $this->setEnvironmentLibrary($nebuleInstance);

        $this->_linksType = $linkType;
        $this->_maxRL = $this->_configurationInstance->getOptionAsInteger('linkMaxRL');
        $this->_maxUIDbyRL = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
        $this->_maxRS = $this->_configurationInstance->getOptionAsInteger('linkMaxRS');

//        //$this->_metrologyInstance->addLog(substr($blocLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if ($blocLink === 'new') {
            $this->_new();
        } else {
            $this->_parse($blocLink);
        }

        $this->initialisation();
    }

    public function __toString() { return $this->_rawBlocLink; }

    public function __sleep() { return self::SESSION_SAVED_VARS; }

    public function __wakeup()
    {
        /*global $nebuleInstance;
        $this->_nebuleInstance = $nebuleInstance;
        $this->_metrologyInstance = $nebuleInstance->getMetrologyInstance();
        $this->_configurationInstance = $nebuleInstance->getConfigurationInstance();
        $this->_ioInstance = $nebuleInstance->getIoInstance();
        $this->_cryptoInstance = $nebuleInstance->getCryptoInstance();*/
    }

    protected function _initialisation(): void
    {
        foreach ($this->_links as $link) {
            $link->setBlocInstance($this);
        }
    }

    protected function _new(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_rawBlocLink = 'nebule:link/' . $this->_configurationInstance->getOptionAsString('defaultLinksVersion') . '_';
        $this->_newBL = '';
        $this->_isNew = true;
        $this->_signed = false;
        $this->_newLinkCount = 0;
    }

    /**
     * Verify and parse links on a bloc.
     * After parsing, a bloc link is valid only if the structure and one signe are both valid.
     * Warning: The parse array has datas until the process failed to parse more, event if the structure is not completely valid.
     *
     * @param string $link
     * @return bool
     */
    protected function _parse(string $link): bool
    {
//        $this->_metrologyInstance->addLog('parse ' . substr($link, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_lid = $this->_cryptoInstance->hash($link);

        $this->_validStructure = false;
        if (strlen($link) > (self::LINK_MAX_BL_SIZE + self::LINK_MAX_BS_SIZE + 1)) {
            return false;
        }
        if (strlen($link) == 0) {
            return false;
        }

        // Extract blocs from link L : BH_BL_BS
        $bh = strtok(trim($link), '_');
        if (is_bool($bh)) {
            $this->_metrologyInstance->addLog('invalid input BH=' . $bh, Metrology::LOG_LEVEL_ERROR, __METHOD__, '36e5871a');
            return false;
        }
        $bl = strtok('_');
        if (is_bool($bl)) {
            $this->_metrologyInstance->addLog('invalid input BL=' . $bl, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'dc1eb20f');
            return false;
        }
        $bs = strtok('_');
        if (!$this->_isNew && is_bool($bs)) {
            $this->_metrologyInstance->addLog('invalid input BS=' . $bs, Metrology::LOG_LEVEL_ERROR, __METHOD__, '41e23a37');
            return false;
        }
        if (strtok('_') !== false) {
            $this->_metrologyInstance->addLog('invalid input link overflow', Metrology::LOG_LEVEL_ERROR, __METHOD__, '11d4fafb');
            return false;
        }

        // Check BH, BL and BS.
        if (!$this->_checkBH($bh)) {
            $this->_metrologyInstance->addLog('failed check BH=' . $bh, Metrology::LOG_LEVEL_ERROR, __METHOD__, '80cbba4b');
            return false;
        }
        if (!$this->_checkBL($bl)) {
            $this->_metrologyInstance->addLog('failed check BL=' . $bl, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c5d22fda');
            return false;
        }
        $bh_bl = $bh . '_' . $bl;
        // Do not check on a new link before sign.
        if (!$this->_isNew && !$this->_checkBS($bh_bl, $bs)) {
            $this->_metrologyInstance->addLog('failed check BS=' . $bs, Metrology::LOG_LEVEL_ERROR, __METHOD__, '2828e6ae');
            return false;
        }

        $this->_parsed['link'] = $link;
        $this->_rawBlocLink = $link;
        $this->_validStructure = true;
        $this->_checkCompleted = true;
        if ($this->_signed) {
            $this->_valid = true;
        }
        return true;
    }

    /**
     * {@inheritDoc}
     * @return string
     * @see blocLinkInterface::getRaw()
     */
    public function getRaw(): string
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_rawBlocLink;
    }

    public function getLID(): string
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_lid;
    }

    public function getIsNew(): bool
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_isNew;
    }

    /**
     * {@inheritDoc}
     * @return array:linkInterface
     * @see blocLinkInterface::getLinks()
     */
    public function getLinks(): array
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_links;
    }

    /**
     * {@inheritDoc}
     * @return array
     * @see blocLinkInterface::getSignersEID()
     */
    public function getSignersEID(): array
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $result = array();
        for ($i = 1; $i <= $this->_parsed['bs/count']; $i++) {
            if (isset($this->_parsed["bs/rs$i/eid"])) {
                $result[] = $this->_parsed["bs/rs$i/eid"];
            }
        }

        return $result;
    }

    /**
     * {@inheritDoc}
     * @return array
     * @see blocLinkInterface::getParsed()
     */
    public function getParsed(): array
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_parsed;
    }

    /**
     * Get if the bloc link has been checked entirely.
     *
     * @return boolean
     */
    public function getCheckCompleted(): bool
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_checkCompleted;
    }

    /**
     * {@inheritDoc}
     * @return boolean
     * @see blocLinkInterface::getValid()
     */
    public function getValid(): bool
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_valid;
    }

    /**
     * {@inheritDoc}
     * @return boolean
     * @see blocLinkInterface::getValidStructure()
     */
    public function getValidStructure(): bool
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_validStructure;
    }

    /**
     * {@inheritDoc}
     * @return boolean
     * @see blocLinkInterface::getSigned()
     */
    public function getSigned(): bool
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_signed;
    }

    /**
     * {@inheritDoc}
     * @return string
     * @see blocLinkInterface::getVersion()
     */
    public function getVersion(): string
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!isset($this->_parsed['bh/rv'])) {
            return '';
        }
        // BH/RV est de la forme VER:SUB (ex: 2:0). La version est VER.
        return strtok($this->_parsed['bh/rv'], ':') ?: '';
    }

    /**
     * {@inheritDoc}
     * @return string
     * @see blocLinkInterface::getDate()
     */
    public function getDate(): string
    {
//        $this->_metrologyInstance->addLog('LID=' . $this->_lid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!isset($this->_parsed['bl/rc/chr'])) {
            return '';
        }
        return $this->_parsed['bl/rc/chr'] ?: '';
    }


    /**
     * Check bloc BH on the bloc link.
     *
     * @param string $bh
     * @return bool
     */
    protected function _checkBH(string &$bh): bool
    {
//        //$this->_metrologyInstance->addLog(substr($bh, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($bh) > 15) {
            $this->_metrologyInstance->addLog('BH size overflow ' . substr($bh, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '84cf4447');
            return false;
        }

        $rf = strtok($bh, '/');
        if (is_bool($rf)) {
            return false;
        }
        $rv = strtok('/');
        if (is_bool($rv)) {
            return false;
        }

        // Check bloc overflow
        if (strtok('/') !== false) {
            return false;
        }

        // Check RF and RV.
        if (!$this->_checkRF($rf)) {
            $this->_metrologyInstance->addLog('check link BH/RF failed ' . $bh, Metrology::LOG_LEVEL_ERROR, __METHOD__, '3c0b5c4f');
            return false;
        }
        if (!$this->_checkRV($rv)) {
            $this->_metrologyInstance->addLog('check link BH/RV failed ' . $bh, Metrology::LOG_LEVEL_ERROR, __METHOD__, '80c5975c');
            return false;
        }

        $this->_parsed['bh'] = $bh;
        return true;
    }

    /**
     * Check bloc RF on the bloc link.
     *
     * @param string $rf
     * @return bool
     */
    protected function _checkRF(string &$rf): bool
    {
//        //$this->_metrologyInstance->addLog(substr($rf, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($rf) > 11) {
            return false;
        }

        // Check items from RF : APP:TYP
        $app = strtok($rf, ':');
        if (is_bool($app)) {
            return false;
        }
        if ($app != 'nebule') {
            return false;
        }
        $typ = strtok(':');
        if (is_bool($typ)) {
            return false;
        }
        if ($typ != 'link') {
            return false;
        }

        // Check registry overflow
        if (strtok(':') !== false) {
            return false;
        }

        $this->_parsed['bh/rf'] = $rf;
        return true;
    }

    /**
     * Check bloc RV on the bloc link.
     *
     * @param string $rv
     * @return bool
     */
    protected function _checkRV(string &$rv): bool
    {
//        //$this->_metrologyInstance->addLog(substr($rv, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($rv) > 3) {
            return false;
        }

        // Check items from RV : VER:SUB
        $ver = strtok($rv, ':');
        if (is_bool($ver)) {
            return false;
        }
        $sub = strtok(':');
        if (is_bool($sub)) {
            return false;
        }
        if ("$ver:$sub" !== self::LINK_VERSION) {
            return false;
        }

        // Check registry overflow
        if (strtok(':') !== false) {
            return false;
        }

        $this->_parsed['bh/rv'] = $rv;
        return true;
    }

    /**
     * Check bloc BL on the bloc link.
     *
     * @param string $bl
     * @return bool
     */
    protected function _checkBL(string &$bl): bool
    {
//        //$this->_metrologyInstance->addLog(substr($bl, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($bl) > self::LINK_MAX_BL_SIZE) {
            $this->_metrologyInstance->addLog('BL size overflow ' . substr($bl, 0, 1000) . '+',
                    Metrology::LOG_LEVEL_ERROR, __METHOD__, '9d3f9bda');
            return false;
        }

        $rc = strtok($bl, '/');
        if (is_bool($rc)) {
            return false;
        }
        if (!$this->_checkRC($rc)) {
            $this->_metrologyInstance->addLog('check link BL/RC failed ' . $bl, Metrology::LOG_LEVEL_ERROR, __METHOD__, '86a58996');
            return false;
        }

        $rc = strtok($bl, '/');
        $rl = strtok('/');
        if (is_bool($rl)) {
            return false;
        }

        $list = array();
        $i = 0;
        while (!is_bool($rl)) {
            $list[$i] = $rl;
            $i++;
            if ($i > $this->_maxRL) {
                $this->_metrologyInstance->addLog('BL overflow ' . substr($bl, 0, 1000) . '+ maxRL=' . $this->_maxRL, Metrology::LOG_LEVEL_ERROR, __METHOD__, '6a777706');
                return false;
            }
            $rl = strtok('/');
        }
        foreach ($list as $i => $rl) {
            if (!$this->_checkRL($rl, (string)$i)) {
                $this->_metrologyInstance->addLog('check link BL/RL failed ' . $bl, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd865ee87');
            }
            if (!$this->_checkRL($rl, (string)($i + 1))) {
                return false;
            }
            if ($this->_linksType == Cache::TYPE_TRANSACTION) {
                $instanceRL = new Transaction($this->_nebuleInstance, $rl, $this);
            } else {
                $instanceRL = new LinkRegister($this->_nebuleInstance, $rl, $this); // FIXME ne fonctionne pas correctement !
            }
            if (!$instanceRL->getValid()) {
                return false;
            }

            $this->_links[] = $instanceRL;
        }

        $this->_parsed['bl'] = $bl;
        return true;
    }

    /**
     * Check bloc RC on the bloc link.
     * MOD must be 0 for now.
     * CHR must begin with 0, only contain digits and no more than 15 digits (020211018195523 or 020211018, etc...).
     *
     * @param string $rc
     * @return bool
     */
    protected function _checkRC(string &$rc): bool
    {
//        //$this->_metrologyInstance->addLog(substr($rc, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($rc) > 27) {
            $this->_metrologyInstance->addLog('BL/RC size overflow ' . substr($rc, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '7282e54a');
            return false;
        }

        // Check items from RC : MOD>CHR
        $mod = strtok($rc, '>');
        if ($mod != '0') {
            return false;
        }
        $chr = strtok('>');
        if (is_bool($chr)) {
            return false;
        }
        if (strlen($chr) > 15) {
            return false;
        }
        if (!ctype_digit($chr)) {
            return false;
        }
        if ($chr[0] != '0') {
            return false;
        }
        // TODO faire un filtrage plus fin...

        // Check registry overflow
        if (strtok('>') !== false) {
            $this->_metrologyInstance->addLog('BL/RC overflow ' . substr($rc, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '84cf4447');
            return false;
        }

        $this->_parsed['bl/rc'] = $rc;
        $this->_parsed['bl/rc/mod'] = $mod;
        $this->_parsed['bl/rc/chr'] = $chr;
        return true;
    }

    /**
     * Check bloc RL on the bloc link.
     *
     * @param string $rl
     * @param string $i
     * @return bool
     */
    protected function _checkRL(string &$rl, string $i): bool
    {
//        //$this->_metrologyInstance->addLog(substr($rl, 0, 512) . ' / ' . $i, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($rl) > BlocLink::LINK_MAX_RL_SIZE) {
            $this->_metrologyInstance->addLog('BL/RL size overflow ' . substr($rl, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '4835c147');
            return false;
        }

        // Extract items from RL : REQ>NID>NID>NID>NID...
        $req = strtok($rl, '>');
        if (is_bool($req)) {
            return false;
        }
        if (!$this->_checkREQ($req, $i)) {
            return false;
        }
        $this->_parsed["bl/rl$i/req"] = $req;

        $rl1nid = strtok('>');
        if (is_bool($rl1nid)) {
            return false;
        }

        $list = array();
        $j = 0;
        while (!is_bool($rl1nid)) {
            $list[$j] = $rl1nid;
            $j++;
            if ($j > $this->_maxUIDbyRL) {
                $this->_metrologyInstance->addLog('BL/RL overflow ' . substr($rl, 0, 1000) . '+ maxRLUID=' . $this->_maxUIDbyRL, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd0c9961a');
                return false;
            }
            $rl1nid = strtok('>');
        }
        foreach ($list as $j => $nid) {
            if (!Node::checkNID($nid, $j > 0)) {
                return false;
            }
            $this->_parsed['bl/rl' . $i . '/nid' . $j] = $nid;
        }

        $this->_parsed['bl/rl' . $i] = $rl;
        return true;
    }

    /**
     * Check bloc REQ on the bloc link.
     *
     * @param string $req
     * @param string $i
     * @return bool
     */
    protected function _checkREQ(string &$req, string $i): bool
    {
//        //$this->_metrologyInstance->addLog(substr($req, 0, 512) . ' / ' . $i, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($req !== 'l'
                && $req !== 'f'
                && $req !== 'u'
                && $req !== 'd'
                && $req !== 'e'
                && $req !== 'c'
                && $req !== 'k'
                && $req !== 's'
                && $req !== 'x'
        ) {
            return false;
        }

        $this->_parsed["bl/rl$i/req"] = $req;
        return true;
    }

    /**
     * Check bloc BS on the bloc link.
     * TODO make a loop on many RS avoid attack on link signs fusion.
     *
     * @param string $bh_bl
     * @param string $bs
     * @return bool
     */
    protected function _checkBS(string &$bh_bl, string &$bs): bool
    {
//        //$this->_metrologyInstance->addLog(substr($bs, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($bs) > self::LINK_MAX_BS_SIZE) {
            $this->_metrologyInstance->addLog('BS size overflow ' . substr($bs, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'efc551d7');
            return false;
        }

        // Les registres de signature sont itérés par explode et non strtok :
        // _checkRS et _checkSIG réinitialisent l'état global du tokenizer et
        // briseraient la boucle après le premier registre.
        if ($bs === '') {
            return false;
        }
        $listRS = explode('/', $bs);
        if (count($listRS) > $this->_maxRS) {
            $this->_metrologyInstance->addLog('BS overflow ' . substr($bs, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '9f2e670f');
            return false;
        }

        foreach ($listRS as $i => $rs) {
            //if (!$this->_checkRS($rs, $bh, $bl)) $this->_metrology->addLog('check link BS/RS failed '.$bs, Metrology::LOG_LEVEL_ERROR, __METHOD__, '0690f5ac');
            //if (!$this->_checkRS($rs, $bh_bl, (string)$i)) return false;
            $this->_checkRS($rs, $bh_bl, (string)($i + 1)); // Do not quit on invalid sign, just need one of them ok.
        }

        $this->_parsed['bs'] = $bs;
        $this->_parsed['bs/count'] = count($listRS);
        return true;
    }

    /**
     * Check bloc RS on the bloc link.
     *
     * @param string $rs
     * @param string $bh_bl
     * @param string $i
     * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
     *                               option permitCheckSignOnlyOnWrite.
     * @return bool
     */
    protected function _checkRS(string &$rs, string &$bh_bl, string $i, bool $forceSignCheck = false): bool
    {
//        //$this->_metrologyInstance->addLog(substr($rs, 0, 512) . ' / ' . $i, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($rs) > self::LINK_MAX_RS_SIZE) {
            return false;
        }

        // Extract items from RS : NID>SIG
        $nid = strtok($rs, '>');
        if (is_bool($nid)) {
            return false;
        }
        $sig = strtok('>');
        if (is_bool($sig)) {
            return false;
        }

        // Check registry overflow
        if (strtok('>') !== false) {
            return false;
        }

        // --- --- --- --- --- --- --- --- ---
        // Check content RS 1 NID 1 : hash.algo.size
        if (!Node::checkNID($nid, false)) {
            $this->_metrologyInstance->addLog('check link bs/rs1/eid failed ' . $rs, Metrology::LOG_LEVEL_ERROR, __METHOD__, '6e1150f9');
            return false;
        }
        $this->_parsed["bs/rs$i/eid"] = $nid;

        if (!$this->_checkSIG($bh_bl, $sig, $nid, $i, $forceSignCheck)) {
            $this->_metrologyInstance->addLog('check link BS/RS1/SIG failed ' . $rs, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e99ec81f');
            return false;
        }

        $this->_parsed["bs/rs$i"] = $rs;
        $this->_signed = true;
        return true;
    }

    /**
     * Check bloc SIG on the bloc link.
     *
     * @param string $bh_bl
     * @param string $sig
     * @param string $nid
     * @param string $i
     * @param bool   $forceSignCheck Vérification cryptographique forcée, hors
     *                               option permitCheckSignOnlyOnWrite.
     * @return boolean
     */
    protected function _checkSIG(string &$bh_bl, string &$sig, string &$nid, string $i, bool $forceSignCheck = false): bool
    {
//        //$this->_metrologyInstance->addLog($sig . ' / ' . $nid . ' / ' . $i, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (strlen($sig) > self::LINK_MAX_RS_SIZE) {
            return false;
        }

        // Check hash value.
        $sign = strtok($sig, '.');
        if (is_bool($sign)) {
            return false;
        }
        if (strlen($sign) < self::NID_MIN_HASH_SIZE) {
            return false;
        }
        if (strlen($sign) > self::NID_MAX_SIG_SIZE) {
            return false;
        }
        if (!ctype_xdigit($sign)) {
            return false;
        }

        // Check algo value.
        $algo = strtok('.');
        if (is_bool($algo)) {
            return false;
        }
        if (strlen($algo) < self::NID_MIN_ALGO_SIZE) {
            return false;
        }
        if (strlen($algo) > self::NID_MAX_ALGO_SIZE) {
            return false;
        }
        if (!ctype_alnum($algo)) {
            return false;
        }

        // Check size value.
        $size = strtok('.');
        if (is_bool($size)) {
            return false;
        }
        if (!ctype_digit($size)) {
            return false; // Check content before!
        }
        if ((int)$size < self::NID_MIN_HASH_SIZE) {
            return false;
        }
        if ((int)$size > self::NID_MAX_HASH_SIZE) {
            return false;
        }
        //if (strlen($sign) != (int)$size) return false; // TODO can't be checked ?

        // Check item overflow
        if (strtok('.') !== false) {
            return false;
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitCheckSignOnVerify')) {
            return true;
        }
        // Mode vérification à l'écriture seule : à la lecture, seule la
        // structure est vérifiée, pas la signature. L'écriture force la
        // vérification complète (write()).
        if (!$forceSignCheck
            && $this->_configurationInstance->getOptionAsBoolean('permitCheckSignOnlyOnWrite')
        ) {
            return true;
        }
        if ($this->_checkObjectContent($nid)) {
            $hash = $this->_cryptoInstance->hash($bh_bl, $algo . '.' . $size);
            $publicKey = $this->_ioInstance->getObject($nid);

            $ok = false;
            if ($this->_cryptoInstance->verify($hash, $sign, $publicKey, $algo . '.' . $size)) {
                $this->_parsed["bs/rs$i/sig"] = $sig;
                $ok = true;
            }
            /*if (\Nebule\Bootstrap\crypto_asymmetricVerify($sig, $hash, $nid, $algo . '.' . $size)) {
                $this->_parsed["bs/rs$i/sig"] = $sig;
                $ok = true;
            }*/
            if ($ok) {
                return true;
            }
        }
        return false;
    }

    protected function _checkObjectContent($oid): bool
    {
//        $this->_metrologyInstance->addLog($oid, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!Node::checkNID($oid, false)
                || !$this->_ioInstance->checkObjectPresent($oid)
        ) {
            return false;
        }
        return true;
    }

    /**
     * Add a link (RL) on a new bloc of links (BL).
     *
     * @param string $rl
     * @return bool
     */
    public function addLink(string $rl): bool
    {
//        $this->_metrologyInstance->addLog('add RL=' . substr($rl, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Checks
        if ($rl === '') {
            $this->_metrologyInstance->addLog('can not add empty link register', Metrology::LOG_LEVEL_ERROR, __METHOD__, '8f65f688');
            return false;
        }
        if ($this->_signed) {
            $this->_metrologyInstance->addLog('can not add link register on signed bloc link', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b20294b1');
            return false;
        }
        if ($this->_newLinkCount >= $this->_configurationInstance->getOptionAsInteger('linkMaxRL')) {
            $this->_metrologyInstance->addLog('can not add new link, limited by linkMaxRL', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c7aac0dd');
            return false;
        }

        $instance = new LinkRegister($this->_nebuleInstance, $rl, $this);
        if ($instance->getValidStructure()) {
            $this->_newBL .= '/' . $rl;
            $this->_newLinkCount++;
        }
        $this->_lid = $this->_cryptoInstance->hash($this->_rawBlocLink);

        return true;
    }

    /**
     * {@inheritDoc}
     * @param ?Entity $publicKey
     * @param string  $date
     * @return boolean
     * @see blocLinkInterface::sign()
     */
    public function sign(?Entity $publicKey = null, string $date = '', string $privateKey = '', string $password = ''): bool
    {
//        $this->_metrologyInstance->addLog('sign ' . substr($this->_rawBlocLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Checks
        if ($this->_signed) {
            $this->_metrologyInstance->addLog('can not sign link already signed ' . $this->_lid, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f7433d1d');
            return false;
        }
        if (!$this->_configurationInstance->getOptionAsBoolean('permitCreateLink')) {
            $this->_metrologyInstance->addLog('can not sign link, permitCreateLink=false', Metrology::LOG_LEVEL_ERROR, __METHOD__, '976483ad');
            return false;
        }
        if ($this->_newLinkCount == 0) {
            $this->_metrologyInstance->addLog('can not sign empty link', Metrology::LOG_LEVEL_ERROR, __METHOD__, '09c33dba');
            return false;
        }
        // Verify entity
        if ($publicKey === null) {
            $publicKey = $this->_entitiesInstance->getConnectedEntityInstance();
        }
        if ($publicKey === null || $publicKey->getID() == '0') {
            $this->_metrologyInstance->addLog('can not sign with null entity', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a9621d90');
            return false;
        }
        if (!$publicKey->getHavePrivateKey() || !$publicKey->getIsUnlocked()) {
            $this->_metrologyInstance->addLog('can not sign with locked entity', Metrology::LOG_LEVEL_ERROR, __METHOD__, '0f80807b');
            return false;
        }

        // Verify date
        if ($date === '') {
            $date = '0>0' . date('YmdHis');
        }

        // Prepare the new link to sign.
        $this->_isNew = true;
        $this->_rawBlocLink .= $date . $this->_newBL;
        $this->_parse($this->_rawBlocLink);
        $this->_isNew = false;

        if (!$this->_validStructure) {
            $this->_metrologyInstance->addLog('can not sign invalid link', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'cd989943');
            return false;
        }

        $publicKeyID = $publicKey->getID();
        if ($publicKeyID == '0') {
            $this->_metrologyInstance->addLog('can not sign for null EID', Metrology::LOG_LEVEL_ERROR, __METHOD__, '8e3d67f6');
            return false;
        }
        $this->_metrologyInstance->addLog('sign link for ' . $publicKeyID . ' with private key', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'd3c9521d');

        $hashAlgo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');

        $sign = $publicKey->signLink($this->_rawBlocLink, $hashAlgo, $privateKey, $password);
        $this->_metrologyInstance->addLog('sign=' . $sign, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '742f5e81');
        if ($sign !== null && $sign != '') {
            $bs = $publicKeyID . '>' . $sign;
            $this->_parsed['bs'] = $bs;
            if (!$this->_checkBS($this->_rawBlocLink, $bs)) {
                $this->_metrologyInstance->addLog('failed to check BS=' . $bs, Metrology::LOG_LEVEL_ERROR, __METHOD__, '1ccc4fe2');
                return false;
            }
            $this->_rawBlocLink .= '_' . $bs;
            $this->_parsed['link'] = $this->_rawBlocLink;
            $this->_signed = true;
            $this->_valid = true;
            $this->_lid = $this->_cryptoInstance->hash($this->_rawBlocLink);
            $this->_metrologyInstance->addLog('signed', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '71301675');
            return true;
        }
        $this->_metrologyInstance->addLog('not signed', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'bca6ad1b');
        return false;
    }

    /**
     * Vérifie complètement les registres de signature d'un bloc de liens.
     * Utilisé en mode permitCheckSignOnlyOnWrite : l'analyse d'un bloc ne
     * vérifie pas les signatures, l'écriture les vérifie toutes avant de
     * persister le bloc dans les fichiers de liens. Une signature valide
     * suffit, comme à l'analyse.
     *
     * @param string $bh_bl
     * @param string $bs
     * @return boolean
     */
    private function _checkSignOnWrite(string $bh_bl, string $bs): bool
    {
        $rs = strtok($bs, '/');
        $i = 0;
        while (!is_bool($rs)) {
            $i++;
            if ($i > $this->_maxRS) {
                return false;
            }
            if ($this->_checkRS($rs, $bh_bl, (string)$i, true)) {
                return true;
            }
            $rs = strtok('/');
        }
        return false;
    }

    /**
     * {@inheritDoc}
     * @return boolean
     * @see blocLinkInterface::write()
     */
    public function write(): bool
    {
//        $this->_metrologyInstance->addLog('write ' . substr($this->_rawBlocLink, 0, 128), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->getOptionAsBoolean('permitWrite')
                || !$this->_configurationInstance->getOptionAsBoolean('permitWriteLink')
                || !$this->_valid
                || !$this->_signed
        ) {
            return false;
        }

        // Mode permitCheckSignOnlyOnWrite : les signatures ne sont pas
        // vérifiées à l'analyse du bloc, elles le sont entièrement ici, avant
        // toute écriture. Un bloc mal signé n'entre jamais dans le stockage
        // local, quelle que soit son origine (création, upload, sync).
        if ($this->_configurationInstance->getOptionAsBoolean('permitCheckSignOnVerify')
                && $this->_configurationInstance->getOptionAsBoolean('permitCheckSignOnlyOnWrite')
                && !$this->_checkSignOnWrite($this->_parsed['bh'] . '_' . $this->_parsed['bl'], $this->_parsed['bs'])
        ) {
            $this->_metrologyInstance->addLog('can not write link, sign check failed ' . $this->_lid, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a3f8c5d2');
            return false;
        }

        // Dissimulation : un bloc porteur d'un registre de marque 'c' n'est
        // pas du tout persisté quand l'option permitObfuscatedLink est
        // désactivée. Le refus a lieu avant toute écriture de fichier.
        for ($i = 0; $i < $this->_maxRL; $i++) {
            if (isset($this->_parsed['bl/rl' . $i . '/req'])) {
                if ($this->_parsed['bl/rl' . $i . '/req'] == 'c'
                        && !$this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
                ) {
                    $this->_metrologyInstance->addLog('can not write concealed link, permitObfuscatedLink=false ' . $this->_lid, Metrology::LOG_LEVEL_ERROR, __METHOD__, '7a3f1c8e');
                    return false;
                }
            } else
                break;
        }

        $this->_metrologyInstance->addAction('addlnk', $this->_rawBlocLink, $this->_valid);

        // If needed, in history.
        if ($this->_configurationInstance->getOptionAsBoolean('permitHistoryLinksSign')) {
            $this->_ioInstance->setBlockLink(References::HISTORY_FILE, $this->_rawBlocLink);
        }

        // If needed, in signers.
        for ($j = 0; $j < $this->_maxRS; $j++) {
            if (isset($this->_parsed['bs/rs' . $j . '/eid'])) {
                //$this->_metrologyInstance->addLog('add link on bs/rs' . $j . '/eid' . $j, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'e8b0aea5');
                $this->_ioInstance->setBlockLink($this->_parsed['bs/rs' . $j . '/eid'], $this->_rawBlocLink);
            } else
                break;
        }

        for ($i = 0; $i < $this->_maxRL; $i++) {
            if (isset($this->_parsed['bl/rl' . $i . '/req'])) {
                if ($this->_parsed['bl/rl' . $i . '/req'] != 'c') {
                    for ($j = 0; $j < $this->_maxUIDbyRL; $j++) {
                        if (isset($this->_parsed['bl/rl' . $i . '/nid' . $j])) {
                            //$this->_metrologyInstance->addLog('add link on bl/rl' . $i . '/nid' . $j, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c2b1d5ff');
                            $this->_ioInstance->setBlockLink($this->_parsed['bl/rl' . $i . '/nid' . $j], $this->_rawBlocLink);
                        }
                    }
                } else {
                    // Registre de dissimulation : la marque est indexée sur
                    // son nid1 (nid0 du parse), le node marqué, et rien
                    // d'autre. Les autres champs sont des pseudo-NID sans
                    // fichier de liens.
                    if (isset($this->_parsed['bl/rl' . $i . '/nid0'])) {
                        //$this->_metrologyInstance->addLog('add concealed link on bl/rl' . $i . '/nid0', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c2b1d5ff');
                        $this->_ioInstance->setBlockLink($this->_parsed['bl/rl' . $i . '/nid0'], $this->_rawBlocLink);
                    }
                }
            } else
                break;
        }
        return true;
    }

    /**
     * {@inheritDoc}
     * @param ?Entity $publicKey
     * @param string  $date
     * @return boolean
     * @see blocLinkInterface::signWrite()
     */
    public function signWrite(?Entity $publicKey = null, string $date = '', string $privateKey = '', string $password = ''): bool
    {
//        $this->_metrologyInstance->addLog('sign write ' . substr($this->_rawBlocLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->sign($publicKey, $date, $privateKey, $password)) {
            $this->_metrologyInstance->addLog('signed ' . substr($this->_rawBlocLink, 0, 512), Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'e8e59a93');
            return $this->write();
        }
        return false;
    }
}



abstract class HelpBlocLink {
    static public function echoDocumentationTitles(): void
    {
        ?>

        <li><a href="#b">B / Bloc de liens</a>
            <ul>
                <li><a href="#bd">BD / Description</a></li>
                <li><a href="#bs">BD / Structure</a></li>
                <li><a href="#bc">BC / Construction</a>
                    <ul>
                        <li><a href="#bcb">BCB / Blocs</a>
                            <ul>
                                <li><a href="#bcbh">BCBH / Bloc d'entête</a></li>
                                <li><a href="#bcbl">BCBL / Bloc de liens</a></li>
                                <li><a href="#bcbs">BCBS / Bloc de signature</a></li>
                            </ul>
                        </li>
                        <li><a href="#bcr">BCR / Registres</a>
                            <ul>
                                <li><a href="#bcrf">BCRF / Registre de forme</a></li>
                                <li><a href="#bcrv">BCRV / Registre de version</a></li>
                                <li><a href="#bcrc">BCRC / Registre de chronologie</a></li>
                                <li><a href="#bcrl">BCRL / Registre de liens</a></li>
                                <li><a href="#bcrs">BCRS / Registre de signature</a></li>
                            </ul>
                        </li>
                        <li><a href="#bce">BCE / Eléments</a>
                            <ul>
                                <li><a href="#bceapp">BCEAPP / Application</a></li>
                                <li><a href="#bcetyp">BCETYP / Type de contenu</a></li>
                            </ul>
                        </li>
                    </ul>
                </li>
                <li><a href="#bt">BT / Transfert</a></li>
                <li><a href="#bv">BV / Vérification</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void
    {
        ?>

        <?php Displays::docDispTitle(1, 'b', 'Bloc de liens'); ?>
        <p>Le bloc de liens permet d'agréger un ou plusieurs registres de liens, de le rendre transferable et de le
            sécuriser. Voir <a href="#l">L</a>.</p>
        <p>On parlera par facilité de bloc de liens BL pour la partie opérationnelle contenant uniquement les registres
            de liens RL. Cependant, le bloc de liens doit être compris aussi avec le bloc d'entête BH permettant sa
            transmission et le bloc de signature BS permettant sa sécurisation. Sa sureté de fonctionnement est gérée
            par sa structure rigide prédéfinit par le bloc d'entête.</p>
        <p>Le lien est la matérialisation dans un graphe d’une relation entre deux nœuds, généralement des objets.
            Le type de cette relation est défini par un troisième nœud, et la relation peut être contextualisée
            avec un quatrième nœud, ou plus.</p>

        <?php Displays::docDispTitle(2, 'bd', 'Description'); ?>
        <p>Un bloc de liens est une chaîne de caractères figée et signée. Il agrège un ou plusieurs registres de liens
            afin de les rendre transférables et sécurisés. Les registres de liens ne sont pas signés individuellement :
            c'est le bloc de liens qui les contient qui est signé par une entité avec sa clé privée.</p>
        <p>Si le bloc n'est pas signé, ou si sa signature n'est pas vérifiable, le lien est lisible mais
            inutilisable.</p>

        <?php Displays::docDispTitle(2, 'bs', 'Structure'); ?>
        <p>Le bloc de liens est enregistré dans une structure avec un format définit et contraint afin de pouvoir être
            stocké et échangé de façon sûre et sécurisée.</p>
        <p>Cette structure a quatre niveaux de profondeur avec pour chaque niveau un séparateur de champs spécifique. Il
            n'y a pas de risque de confusion lors de la navigation dans les champs avec ces séparateurs spécifiques.</p>
        <p>La structure du bloc de liens :</p>
        <ul>
            <li>L : BH_BL_BS
                <ul>
                    <li>BH : RF/RV
                        <ul>
                            <li>RF : APP:TYP
                                <ul>
                                    <li>APP : nebule</li>
                                    <li>TYP : link</li>
                                </ul>
                            </li>
                            <li>RV : VER:SUB
                                <ul>
                                    <li>VER : 2</li>
                                    <li>SUB : 0</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                    <li>BL : RC/RL/RL...
                        <ul>
                            <li>RC : MOD>CHR</li>
                            <li>RL : REQ>NID>NID>NID...
                                <ul>
                                    <li>REQ</li>
                                    <li>NID : hash.algo.size</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                    <li>BS : RS/RS...
                        <ul>
                            <li>RS : EID>SIG
                                <ul>
                                    <li>EID : hash.algo.size</li>
                                    <li>SIG : sign.algo.size</li>
                                </ul>
                            </li>
                        </ul>
                    </li>
                </ul>
            </li>
        </ul>

        <?php Displays::docDispTitle(2, 'bc', 'Construction'); ?>
        <p>Un nouveau bloc de liens est créé par une instance de la classe <i>BlocLink</i> en mode <code>new</code>.
            Le bloc d'entête est alors pré-rempli avec la forme <code>nebule:link</code> et la version par défaut des
            liens portée par l'option <i>defaultLinksVersion</i>.</p>
        <p>Les registres de liens sont ajoutés un à un avec la méthode <code>addLink()</code>, dans la limite du
            nombre fixé par l'option <i>linkMaxRL</i>. Le bloc est ensuite signé avec la méthode <code>sign()</code>
            par une entité déverrouillée, par défaut l'entité connectée. La signature n'est possible que si l'option
            <i>permitCreateLink</i> est activée.</p>
        <p>L'écriture avec la méthode <code>write()</code> n'est possible que si les options <i>permitWrite</i> et
            <i>permitWriteLink</i> sont activées et si le bloc est signé et valide.</p>

        <?php Displays::docDispTitle(3, 'bcb', 'Blocs'); ?>
        <p>Le bloc de liens est composé de trois blocs : le bloc d'entête BH, le bloc de liens BL et le bloc de
            signature BS. Ils sont séparés par le caractère underscore «&nbsp;_&nbsp;».</p>

        <?php Displays::docDispTitle(4, 'bcbh', "Bloc d'entête"); ?>
        <p>Le bloc d'entête contient les registres <a href="#bcrf">RF</a> et <a href="#bcrv">RV</a>.</p>
        <p>Le registre de forme doit être exactement <code>nebule:link</code> et le registre de version doit
            correspondre à la version courante des liens, <code>2:0</code>.</p>

        <?php Displays::docDispTitle(4, 'bcbl', 'Bloc de liens'); ?>
        <p>Le bloc de liens contient les registres <a href="#bcrc">RC</a> et <a href="#bcrl">RL</a>.</p>
        <p>Le nombre de registres de liens RL est limité par l'option <i>linkMaxRL</i>, et la taille du bloc par la
            constante <i>BlocLink::LINK_MAX_BL_SIZE</i>.</p>

        <?php Displays::docDispTitle(4, 'bcbs', 'Bloc de signature'); ?>
        <p>Le bloc de signature contient les registres <a href="#bcrs">RS</a>.</p>
        <p>Le nombre de registres de signature RS est limité par l'option <i>linkMaxRS</i>.</p>

        <?php Displays::docDispTitle(3, 'bcr', 'Registres'); ?>
        <p>Chaque bloc est découpé en registres. Le bloc d'entête BH contient le registre de forme RF et le registre
            de version RV. Le bloc de liens BL contient le registre de chronologie RC suivi des registres de liens
            RL. Le bloc de signature BS contient un ou plusieurs registres de signature RS.</p>

        <?php Displays::docDispTitle(4, 'bcrf', 'Registre de forme'); ?>
        <p>Le registre de forme est le premier registre du <a href="#bcbh">bloc d'entête</a>.
            Il contient les éléments <a href="#bceapp">APP</a> et <a href="#bcetyp">TYP</a>.</p>
        <p>Il est de la forme <code>APP:TYP</code>. L'élément APP doit être <code>nebule</code> et l'élément TYP
            doit être <code>link</code>.</p>

        <?php Displays::docDispTitle(4, 'bcrv', 'Registre de version'); ?>
        <p>Le registre de version est le second et dernier registre du <a href="#bcbh">bloc d'entête</a>.</p>
        <p>Il est de la forme <code>VER:SUB</code>. La version courante des liens est <code>2:0</code>, portée par
            la constante <i>BlocLink::LINK_VERSION</i>. Les nouveaux liens utilisent la version de l'option
            <i>defaultLinksVersion</i>, dont la valeur par défaut est <code>2:0</code>. Aujourd'hui, la lecture
            n'accepte que la version <code>2:0</code> : toute autre valeur rend le lien invalide. Une future
            évolution du format pourra introduire un traitement différencié en fonction de la version.</p>

        <?php Displays::docDispTitle(4, 'bcrc', 'Registre de chronologie'); ?>
        <p>Le registre de chronologie est le premier registre du <a href="#bcbl">bloc de liens</a>.</p>
        <p>Il est de la forme <code>MOD>CHR</code>. Le mode MOD doit être <code>0</code>. Le champ CHR est une
            valeur numérique d'au plus 15 chiffres, débutant par <code>0</code>, correspondant au résultat de la
            commande <code>date \"+0%Y%m%d%H%M%S\"</code>.</p>

        <?php Displays::docDispTitle(4, 'bcrl', 'Registre de liens'); ?>
        <p>Le registre de liens est le second registre et les suivants du <a href="#bcbl">bloc de liens</a>.</p>
        <p>Il est de la forme <code>REQ>NID>NID>NID...</code>. Le nombre d'identifiants de nœuds NID est limité par
            l'option <i>linkMaxUIDbyRL</i> et la taille du registre par la constante
            <i>BlocLink::LINK_MAX_RL_SIZE</i>.</p>

        <?php Displays::docDispTitle(4, 'bcrs', 'Registre de signature'); ?>
        <p>Le registre de signature est le ou les registres du <a href="#bcbs">bloc de signature</a>.</p>
        <p>Il est de la forme <code>EID>SIG</code> : l'identifiant de l'entité signataire EID, au format
            <code>hash.algo.size</code>, suivi de la signature du bloc BH_BL au format
            <code>sign.algo.size</code>.</p>

        <?php Displays::docDispTitle(3, 'bce', 'Eléments'); ?>
        <p>Les éléments sont les valeurs contenues dans les registres. Le registre de forme RF contient les éléments
            application APP et type de contenu TYP. Le registre de version RV contient les éléments de version VER
            et SUB. Le registre de chronologie RC contient les éléments mode MOD et chronologie CHR. Les registres de
            liens RL contiennent l'élément requête REQ et les identifiants de nœuds NID. Les registres de signature
            RS contiennent l'identifiant de l'entité signataire EID et la signature SIG.</p>

        <?php Displays::docDispTitle(4, 'bceapp', 'Application'); ?>
        <p>L'élément application (APP) est le premier élément du <a href="#bcrf">Registre de forme</a>.</p>
        <p>Sa valeur est <code>nebule</code>.</p>

        <?php Displays::docDispTitle(4, 'bcetyp', 'Type de contenu'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>

        <?php Displays::docDispTitle(2, 'bt', 'Transfert'); ?>
        <p>Le bloc de liens est une chaîne de caractères figée et signée, il se transfère tel quel. Lors d'un
            transfert par fichier de liens, chaque ligne contient un bloc de liens complet BH_BL_BS ; les lignes
            d'entête débutant par <code>nebule/liens/version/</code> sont ignorées.</p>
        <p>Aucun téléversement de lien n'est permis sans le droit <i>permitUploadLink</i>. Sans entité connectée
            déverrouillée, sans le droit <i>permitPublicUploadLink</i> ni le droit
            <i>permitPublicUploadCodeAuthoritiesLink</i>, aucun téléversement de lien n'est permis. Avec seulement
            le droit <i>permitPublicUploadCodeAuthoritiesLink</i>, seuls les liens signés d'une des entités maîtres
            du code sont acceptés. Avec le droit <i>permitPublicUploadLink</i>, tous les liens signés et vérifiables
            sont acceptés.</p>
        <p>Quand l'entité connectée est déverrouillée, les droits publics ne sont plus pris en compte : les liens
            signés et vérifiables sont écrits tels quels, quel que soit leur signataire ; les liens non signés ou
            dont la signature n'est pas vérifiable sont recréés et signés par l'entité déverrouillée.</p>
        <p>Le droit <i>permitPublicUploadCodeAuthoritiesLink</i>, activé par défaut, est assumé pour le dépannage
            et les mises à jour : l'outillage des maîtres du code peut déposer les liens de la branche de code
            sans qu'aucune entité locale ne soit déverrouillée. Le risque est documenté en
            <a href="#camc">CAMC</a> : c'est une voie d'écriture publique sans authentification, restreinte aux
            liens signés d'une autorité de code, dont la sécurité repose au final sur les clés privées de ces
            autorités.</p>

        <?php Displays::docDispTitle(2, 'bv', 'Vérification'); ?>
        <p>La vérification d'un bloc de liens est faite à son instanciation. La structure des blocs BH, BL et BS est
            contrôlée, ainsi que les registres de signature du bloc BS.</p>
        <p>Le bloc de liens est déclaré valide si sa structure est correcte et si au moins un registre de signature
            est valide. Un registre de signature est valide si son format est correct et si la signature
            cryptographique est vérifiée avec la clé publique de l'entité signataire. La vérification cryptographique
            n'est faite que si l'option <i>permitCheckSignOnVerify</i> est activée.</p>

        <?php
    }
}
