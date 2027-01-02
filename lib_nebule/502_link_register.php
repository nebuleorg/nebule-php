<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;
use Nebule\Library\linkInterface;

/**
 * The link register RL: REQ>NID>NID>NID>NID...
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class LinkRegister extends Functions implements linkInterface {
    public const array SESSION_SAVED_VARS = array(
            '_rawLink',
            '_parsedLink',
            '_parsedLinkObfuscated',
            '_obfuscated',
            '_extracted',
            '_valid',
            '_validStructure',
            '_permitObfuscated',
            '_maxRLUID',
    );

    /**
     * Algorithme des pseudo-NID porteurs des données chiffrées d'un registre
     * de dissimulation : les champs nid2 (registre dissimulé chiffré) et nid3
     * (clé symétrique enveloppée) sont de la forme hexa.oc.taille. Ils n'ont
     * pas de correspondance d'objet : l'empreinte y est un chiffré, pas un
     * contenu adressable.
     */
    public const string NID_ALGO_CONCEALED = 'oc';

    protected ?BlocLink $_blocLink = null;
    protected string $_rawLink = '';
    protected array $_parsedLink = array();
    protected array $_parsedLinkObfuscated = array();
    protected bool $_obfuscated = false;
    protected bool $_extracted = false;
    protected bool $_valid = false;
    protected bool $_validStructure = false;
    protected bool $_permitObfuscated = false;
    protected int $_maxRLUID = 4;

    public function __construct(nebule $nebuleInstance, string $rl, blocLinkInterface $blocLink) {
        parent::__construct($nebuleInstance);
        $this->setEnvironmentLibrary($nebuleInstance);
        $this->_metrologyInstance->addLog('create new link register ' . substr($rl, 0, 512), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '00000000');

        /*if($blocLink->getNew()) {
            $this->_metrologyInstance->addLog('unable to create on an already signed bloc link', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e56f08da');
            return;
        }*/

        $this->_maxRLUID = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
        $this->_blocLink = $blocLink;
        $this->_rawLink = $rl;
        $this->_metrologyInstance->addLinkRead();
        $this->_validStructure = $this->_checkRL($rl);

        $this->initialisation();
    }

    public function __toString() { return $this->_rawLink; }

    public function __sleep() { return self::SESSION_SAVED_VARS; }

    public function __wakeup() {
        /*global $nebuleInstance;
        $this->_nebuleInstance = $nebuleInstance;
        $this->_metrologyInstance = $nebuleInstance->getMetrologyInstance();
        $this->_configurationInstance = $nebuleInstance->getConfigurationInstance();
        $this->_ioInstance = $nebuleInstance->getIoInstance();
        $this->_cryptoInstance = $nebuleInstance->getCryptoInstance();
        $this->_permitObfuscated = (bool)$this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink');*/
    }

    protected function _initialisation(): void {
        $this->_permitObfuscated = $this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink');
        // Un registre de dissimulation (type c) est une marque posée sur un
        // node : l'état de dissimulation est public dès le parse, seule la
        // charge est chiffrée. L'extraction, elle, est destinataire-dépendante
        // et se fait par decrypt().
        $this->_obfuscated = $this->_permitObfuscated
            && $this->_validStructure
            && isset($this->_parsedLink['bl/rl/req'])
            && $this->_parsedLink['bl/rl/req'] === 'c';
    }

    /**
     * Link - Check bloc RL on a link.
     *
     * @param string $rl
     * @return bool
     */
    protected function _checkRL(string $rl): bool {
//        $this->_metrologyInstance->addLog(substr($rl, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        if (strlen($rl) > BlocLink::LINK_MAX_RL_SIZE) {
            $this->_metrologyInstance->addLog('BL/RL size overflow ' . substr($rl, 0, 1000) . '+', Metrology::LOG_LEVEL_ERROR, __METHOD__, '8d33e123');
            return false;
        }

        // Extract items from RL : REQ>NID>NID>NID>NID...
        $req = strtok($rl, '>');
        if (is_bool($req)) {
            $this->_metrologyInstance->addLog('invalid REQ', Metrology::LOG_LEVEL_ERROR, __METHOD__, '380638fc');
            return false;
        }
        if (!$this->_checkREQ($req)) {
            return false;
        }
        $this->_parsedLink['bl/rl/req'] = $req;

        $rl1nid = strtok('>');
        if (is_bool($rl1nid)) {
            $this->_metrologyInstance->addLog('null NID1', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f4f0eb13');
            return false;
        }

        $list = array();
        $j = 0;
        while (!is_bool($rl1nid)) {
            $list[$j] = $rl1nid;
            $j++;
            if ($j > $this->_maxRLUID) {
                $this->_metrologyInstance->addLog('BL/RL overflow ' . substr($rl, 0, 200) . '+ maxRLUID=' . $this->_maxRLUID, Metrology::LOG_LEVEL_ERROR, __METHOD__, '72920c39');
                return false;
            }
            $rl1nid = strtok('>');
        }
        foreach ($list as $j => $nid) {
            if (!Node::checkNID($nid, $j > 0)) {
                $this->_metrologyInstance->addLog('invalid NID ' . $nid, Metrology::LOG_LEVEL_ERROR, __METHOD__, '40b3486e');
                return false;
            }
            $this->_parsedLink['bl/rl/nid' . ($j + 1)] = $nid;
        }

        $this->_parsedLink['bl/rl'] = $rl;
        $this->_valid = true;
        return true;
    }

    /**
     * Link - Check bloc REQ on a link.
     *
     * @param string $req
     * @return bool
     */
    protected function _checkREQ(string &$req): bool {
//        $this->_metrologyInstance->addLog(substr($req, 0, 5), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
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
            $this->_metrologyInstance->addLog('invalid REQ value', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f0deaee8');
            return false;
        }
        return true;
    }

    /**
     * Force bloc instance if not defined.
     * Should be only used on a link's instance wakeup.
     *
     * @param BlocLink $instance
     * @return void
     */
    public function setBlocInstance(BlocLink $instance): void {
//        $this->_metrologyInstance?->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!is_null($this->_blocLink)) {
            return;
        }
        $this->_blocLink = $instance;
    }

    /**
     * {@inheritDoc}
     * @return string
     * @see linkInterface::getRaw()
     */
    public function getRaw(): string {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_rawLink;
    }

    /**
     * Retourne le bloc du lien.
     *
     * @return BlocLink
     */
    public function getBlocLink(): BlocLink{
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_blocLink;
    }

    public function getParsed(): array {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_parsedLink;
    }

    public function getSignersEID(): array {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_blocLink->getSignersEID();
    }

    public function getDate(): string {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_blocLink->getDate();
    }

    /**
     * Retourne l'état de vérification et de validité du lien.
     * Un état transitoire à true existe lors de la vérification initiale du bloc de liens en cours.
     *
     * @return boolean
     */
    public function getValid(): bool {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_valid) {
            $this->_metrologyInstance->addLog('get valid is false', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ecbbd1de');
        }
        return ($this->_blocLink->getValid() || !$this->_blocLink->getCheckCompleted()) && $this->_valid;
    }

    /**
     * Retourne l'état de validité de la forme syntaxique du lien.
     *
     * @return boolean
     */
    public function getValidStructure(): bool {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_validStructure) {
            $this->_metrologyInstance->addLog('get valid structure is false', Metrology::LOG_LEVEL_ERROR, __METHOD__, '73233c1c');
        }
        return $this->_validStructure;
    }

    /**
     * Retourne si le lien est signé et si la signature est valide.
     *
     * @return boolean
     */
    public function getSigned(): bool {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_blocLink->getSigned()) {
            $this->_metrologyInstance->addLog('get signed is false', Metrology::LOG_LEVEL_ERROR, __METHOD__, '84c305e5');
        }
        return $this->_blocLink->getSigned();
    }

    /**
     * Retourne si le lien est un registre de dissimulation (type c).
     * L'état de dissimulation est public : il indique qu'un node participe à
     * des liens dissimulés, jamais le contenu de ceux-ci. Une fois le registre
     * extrait par le destinataire, les informations retournées par getParsed()
     * sont celles du registre dissimulé.
     *
     * @return boolean
     */
    public function getObfuscated(): bool {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_obfuscated;
    }

    /**
     * Retourne si le registre de dissimulation a été extrait : le registre
     * dissimulé a été déchiffré et remplace le parse de la marque. Seul le
     * destinataire atteint cet état.
     *
     * @return boolean
     */
    public function getExtracted(): bool {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_extracted;
    }

    /**
     * Extrait la partie hexadécimale d'un pseudo-NID porteur de chiffré.
     * Le pseudo-NID est de la forme hexa.oc.taille : seule la partie empreinte
     * est utile, l'extension est un habillage de format.
     *
     * @param string $nid
     * @return string hexa du chiffré, vide si invalide.
     */
    protected function _getConcealedHexFromNID(string $nid): string {
        $hex = strtok($nid, '.');
        if ($hex === false
            || $hex === ''
            || !ctype_xdigit($hex)
        ) {
            return '';
        }
        $algo = strtok('.');
        if ($algo !== self::NID_ALGO_CONCEALED) {
            return '';
        }
        return $hex;
    }

    /**
     * Déchiffre et extrait le registre dissimulé porté par un registre de
     * dissimulation (type c), cf LSD. Le registre doit avoir la forme
     * c > node > REGISTRE_CHIFFRE > CLE_ENVELOPPEE > DESTINATAIRE > SUITE_SYM.
     * Le destinataire déchiffre la clé symétrique jetable avec sa clé privée,
     * puis le registre dissimulé avec l'IV dérivé de la clé et du node marqué.
     * Après extraction, getParsed() rend le registre dissimulé et le bloc
     * conteneur porte toujours la chronologie et les signataires.
     *
     * @param Entity $recipient entité destinataire, déverrouillée.
     * @return boolean
     */
    public function decrypt(Entity $recipient): bool {
//        $this->_metrologyInstance->addLog('extract concealed register', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_extracted
            || !$this->_valid
            || !$this->_obfuscated
            || $this->_blocLink === null
        ) {
            return false;
        }

        $nodeID = $this->_parsedLink['bl/rl/nid1'] ?? '';
        $payloadHex = $this->_getConcealedHexFromNID($this->_parsedLink['bl/rl/nid2'] ?? '');
        $keyHex = $this->_getConcealedHexFromNID($this->_parsedLink['bl/rl/nid3'] ?? '');
        $recipientEID = $this->_parsedLink['bl/rl/nid4'] ?? '';
        $suiteNID = $this->_parsedLink['bl/rl/nid5'] ?? '';
        if ($nodeID === ''
            || $payloadHex === ''
            || $keyHex === ''
            || $recipientEID === ''
            || $suiteNID === ''
        ) {
            $this->_metrologyInstance->addLog('invalid concealed register structure ' . substr($this->_rawLink, 0, 100), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c0de5a1f');
            return false;
        }

        // Seul le destinataire désigné peut extraire le registre dissimulé.
        if (!$recipient->getIsUnlocked()
            || $recipient->getID() !== $recipientEID
        ) {
            return false;
        }

        // Résout la suite symétrique portée par le registre.
        $suite = References::SUITES_SYMMETRIC_NAME[$suiteNID] ?? '';
        if ($suite === '') {
            $this->_metrologyInstance->addLog('unknown concealed register suite ' . $suiteNID, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b1c2d3e4');
            return false;
        }

        // Déchiffre la clé symétrique jetable avec la clé privée du destinataire.
        $key = $recipient->decrypt(hex2bin($keyHex));
        if ($key === '') {
            $this->_metrologyInstance->addLog('can not decrypt concealed register key', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd4e5f6a7');
            return false;
        }

        // L'IV n'est jamais transporté : dérivé de la clé et du node marqué.
        $hexIV = $this->_cryptoInstance->deriveIV($key, $nodeID);
        if ($hexIV === '') {
            $this->_metrologyInstance->addLog('can not derive IV of concealed register', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e8f9a0b1');
            unset($key);
            return false;
        }

        $payload = $this->_cryptoInstance->decrypt(hex2bin($payloadHex), $suite, bin2hex($key), $hexIV);
        unset($key, $hexIV);
        if ($payload === '') {
            $this->_metrologyInstance->addLog('can not decrypt concealed register payload', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'f2a3b4c5');
            return false;
        }
        $payload = rtrim($payload);
        if ($payload === '') {
            $this->_metrologyInstance->addLog('empty concealed register payload', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a5b6c7d8');
            return false;
        }

        // Le registre dissimulé ne peut ni porter une dissimulation imbriquée
        // ni être de type i : pas de transit du mécanisme sur les liens irrévocables.
        $req = strtok($payload, '>');
        if ($req === false
            || $req === 'c'
            || $req === 'i'
        ) {
            $this->_metrologyInstance->addLog('invalid concealed register type ' . (string)$req, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c8d9e0f1');
            return false;
        }

        // Re-parse le registre dissimulé extrait, comme un registre normal.
        // Le parse de la marque est conservé dans _parsedLinkObfuscated.
        $this->_parsedLinkObfuscated = $this->_parsedLink;
        $this->_parsedLink = array();
        $this->_valid = false;
        $this->_validStructure = $this->_checkRL($payload);
        if (!$this->_validStructure) {
            $this->_metrologyInstance->addLog('invalid extracted concealed register ' . substr($payload, 0, 100), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd0e1f2a3');
            return false;
        }
        $this->_valid = true;
        $this->_extracted = true;
        return true;
    }

    /**
     * Retourne la version avec laquelle est exploité le lien.
     *
     * @return string
     */
    public function getVersion(): string {
//        $this->_metrologyInstance->addLog(substr($this->_rawLink, 0, 512), Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        return $this->_blocLink->getVersion();
    }
}



abstract class HelpLinkRegister {
    static public function echoDocumentationTitles(): void
    {
        ?>

        <li><a href="#l">L / Registre de lien</a>
            <ul>
                <li><a href="#ls">LS / Structure</a></li>
                <li><a href="#lelpo">LELPO / Liens à Propos d’un Objet</a></li>
                <li><a href="#lelco">LELCO / Liens Contenu dans un Objet</a></li>
                <li><a href="#lr">LR / Registre</a>
                    <ul>
                        <li><a href="#lrsi">LRSI / La signature du lien</a></li>
                        <li><a href="#lrusi">LRHSI / Le signataire du lien</a></li>
                        <li><a href="#lrt">LRT / La chronologie du lien</a></li>
                        <li><a href="#lra">LRA / Le champ <code>REQ</code></a>
                            <ul>
                                <li><a href="#lral">LRAL / Action <code>l</code> – Lien entre objets</a></li>
                                <li><a href="#lraf">LRAF / Action <code>f</code> – Dérivé d’objet</a></li>
                                <li><a href="#lrau">LRAU / Action <code>u</code> – Mise à jour d’objet</a></li>
                                <li><a href="#lrad">LRAD / Action <code>d</code> – Suppression d’objet</a></li>
                                <li><a href="#lrae">LRAE / Action <code>e</code> – Équivalence d’objets</a></li>
                                <li><a href="#lrac">LRAC / Action <code>c</code> – Chiffrement de lien</a></li>
                                <li><a href="#lrak">LRAK / Action <code>k</code> – Chiffrement d’objet</a></li>
                                <li><a href="#lras">LRAS / Action <code>s</code> – Subdivision d’objet</a></li>
                                <li><a href="#lrax">LRAX / Action <code>x</code> – Suppression de lien</a></li>
                            </ul>
                        </li>
                        <li><a href="#lrc1">LRC1 / Le champ <code>NID1</code></a></li>
                        <li><a href="#lrc2">LRC2 / Le champ <code>NID2</code></a></li>
                        <li><a href="#lrc3">LRC3 / Le champ <code>NID3</code></a></li>
                        <li><a href="#lrc4">LRC4 / Le champ <code>NID4</code></a></li>
                    </ul>
                </li>
                <li><a href="#l1">L1 / Lien simple</a></li>
                <li><a href="#l2">L2 / Lien double</a></li>
                <li><a href="#l3">L3 / Lien triple</a></li>
                <li><a href="#ls">LS / Stockage</a>
                    <ul>
                        <li><a href="#lsa">LSA / Arborescence</a></li>
                        <li><a href="#lsd">LSD / Dissimulation</a>
                            <ul>
                                <li><a href="#lsdrp">LSDRP / Registre public</a></li>
                                <li><a href="#lsdrd">LSDRD / Registre dissimulé</a></li>
                                <li><a href="#lsda">LSDA / Attaque sur la dissimulation</a></li>
                                <li><a href="#lsds">LSDS / Stockage</a></li>
                                <li><a href="#lsdt">LSDT / Transfert et partage</a></li>
                                <li><a href="#lsdc">LSDC / Compromission</a></li>
                            </ul>
                        </li>
                    </ul>
                </li>
                <li><a href="#lt">LT / Transfert</a></li>
                <li><a href="#lv">LV / Vérification</a></li>
                <li><a href="#lo">LO / Oubli</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void
    {
        ?>

        <?php Displays::docDispTitle(1, 'l', 'Registre de lien'); ?>
        <p>Le lien est la matérialisation dans un graphe d’une relation entre deux nœuds, généralement des objets.
            Le type de cette relation est définie par un troisième objet, c'est la façon dont on va interpréter
            la relation entre les deux premiers nœuds.
            La relation peut être contextualisée avec un quatrième nœud, ou plus.</p>
        <p>Dans le cas d'un lien à deux ou trois nœuds, nous sommes dans un cas similaire à un
            <a href="https://fr.wikipedia.org/wiki/Th%C3%A9orie_des_graphes">graphe</a> orienté tel qu'on
            le trouve dans une base de données de type graphe. Nous retrouvons ce principe dans le Resource
            Description Framework (<a href="https://fr.wikipedia.org/wiki/Resource_Description_Framework">RDF</a>).
            À une différence près cependant, c'est qu'ici le lien ne contient que des identifiants de nœuds et non des
            contenus.</p>
        <p>Dans le cas d'un lien avec plus de 3 nœuds, nous sommes dans un
            <a href="https://fr.wikipedia.org/wiki/Hypergraphe">hypergraphe</a> orienté. Vu l'usage qu'il est fait des
            nœuds dans les liens, nous pouvons cependant déjà considérer que nous sommes dans un hypergraphe au-delà
            de deux nœuds.</p>
        <p>Le lien est enregistré dans un registre avec un format définit et contraint afin de pouvoir être stocké et
            échangé de façon sûre et sécurisée.</p>
        <p>Le registre de lien ne porte pas son autoprotection. Il est enregistré dans un bloc de liens qui se charge de
            faire cohabiter et de protéger un ou plusieurs liens simultanément. Voir <a href="#b">B</a>.</p>

        <?php Displays::docDispTitle(2, 'ls', 'Structure'); ?>
        <p>Chaque lien est écrit dans ce que l'on appelle un registre de lien. Ce registre va comprendre plusieurs
            champs. Le premier champ est dit requête d'action. Il est suivi par les champs contenant les identifiants
            des nœuds dans l'ordre d'usage (graphe orienté).</p>
        <p>La requête d'action est obligatoire et est unique pour un registre de lien.</p>
        <p>Dans le registre, chaque champ est séparé des autres par le caractère «&nbsp;&gt;&nbsp;». Le nombre de champs
            exploitable, sans compter la requête d'action, est limité par l'option <i>linkMaxUIDbyRL</i>. Si le nombre de
            champs du registre est supérieur à la valeur limite, le lien est déclaré invalide.</p>
        <p>La forme du registre de lien :</p>
        <p align="center"><code>REQ>NID>NID>NID>NID</code></p>

        <?php Displays::docDispTitle(5, 'lelpo', 'Liens à Propos d’un Objet'); ?>
        <p>Les liens d’un objet sont consultables séquentiellement. Ils doivent être perçus comme des méta-données d’un
            objet.</p>
        <p>Les blocs de liens sont séparés par un retour chariot «&nbsp;\n&nbsp;». Un bloc de liens est donc une suite
            de caractères ininterrompue, c'est-à-dire sans espace ou retour à la ligne.</p>
        <p>La taille du lien dépend de la taille de chaque champ.</p>

        <?php Displays::docDispTitle(5, 'lelco', 'Liens Contenu dans un Objet'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Certains liens d’un objet peuvent être contenus dans un autre objet.</p>
        <p>Cette forme de stockage des liens permet de les transmettre et de les manipuler sous la forme d’un objet. On
            peut ainsi profiter du découpage et du chiffrement. Plusieurs liens peuvent être stockés sans être
            nécessairement en rapport avec les mêmes objets.</p>
        <p>Les liens stockés dans un objet ne peuvent pas faire référence à ce même objet.</p>
        <p>Tout ajout de lien crée implicitement un nouvel objet de mise à jour, c'est-à-dire lié par un lien de type
            u.</p>
        <p>Chaque fichier contenant des liens doit avoir un entête de version.</p>
        <p>Les objets contenants des liens ne sont pas reconnus et exploités lors de la lecture des liens. Ceux-ci
            doivent d’abord être extraits et injectés dans les liens des objets concernés. En clair, on ne peut pas s’en
            servir facilement pour de l’anonymisation.</p>

        <?php Displays::docDispTitle(2, 'lr', 'Registre'); ?>
        <p>Le registre de lien décrit la syntaxe du lien :</p>
        <p style="text-align:center"><code>REQ>NID1>NID2>NID3</code></p>
        <p>Ce registre a un nombre de champs variable, limité par l’option <i>linkMaxUIDbyRL</i>. Le premier champ est
            la requête d’action REQ, les champs suivants sont les identifiants de nœuds NID dans l’ordre d’usage.
            Chaque champ a une place définie dans le registre et une taille variable. Le séparateur de champs est le
            caractère supérieur «&nbsp;&gt;&nbsp;». Les champs ne peuvent contenir ni le caractère
            «&nbsp;&gt;&nbsp;», ni l’underscore «&nbsp;_&nbsp;», ni la barre oblique «&nbsp;/&nbsp;», ni l’espace,
            ni le retour chariot.</p>
        <p>Le registre de lien ne porte ni sa signature, ni son signataire, ni sa chronologie. Ces éléments sont portés
            par le bloc de liens conteneur (cf <a href="#b">B</a>) : le signataire et la signature dans le bloc de
            signature BS, la chronologie dans le registre de chronologie RC du bloc de liens BL.</p>
        <p>Tout registre qui ne respecte pas cette syntaxe est à considérer comme invalide et à supprimer. Tout lien
            dont aucune signature du bloc de liens conteneur n’est valide est à considérer comme invalide et à
            supprimer.</p>


        <?php Displays::docDispTitle(4, 'lrsi', 'La signature du lien'); ?>
        <p>Le registre de lien ne contient pas de champ signature. La protection du lien est portée par le bloc de
            liens conteneur, dans son bloc de signature BS (cf <a href="#b">B</a>).</p>
        <p>Chaque registre de signature RS du bloc BS contient l’identifiant de l’entité signataire EID et la
            signature SIG calculée sur le contenu du bloc BH_BL.</p>
        <p>Le champ SIG est de la forme <code>sign.algo.size</code>. La valeur de la signature ne contient que des
            caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et de «&nbsp;a&nbsp;» à
            «&nbsp;f&nbsp;» en minuscule.</p>


        <?php Displays::docDispTitle(5, 'lrusi', 'Le signataire du lien'); ?>
        <p>Le registre de lien ne contient pas de champ signataire. L’entité qui génère le lien et le signe est
            désignée dans chaque registre de signature RS du bloc BS du bloc de liens conteneur (cf <a href="#b">B</a>),
            par son identifiant EID.</p>
        <p>L’identifiant EID est de la forme <code>hash.algo.size</code>. Sa partie empreinte ne contient que des
            caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et de «&nbsp;a&nbsp;» à
            «&nbsp;f&nbsp;» en minuscule.</p>


        <?php Displays::docDispTitle(3, 'lrt', 'La chronologie du lien'); ?>
        <p>Le registre de lien ne contient pas de marque de temps. La chronologie est portée par le bloc de liens
            conteneur, dans son registre de chronologie RC (cf <a href="#b">B</a>). Le champ CHR du registre RC est
            une valeur numérique correspondant au résultat de la commande <code>date "+0%Y%m%d%H%M%S"</code>, qui
            donne un ordre temporel aux liens.</p>


        <?php Displays::docDispTitle(3, 'lra', 'Le champ <code>REQ</code>'); ?>
        <p>Le champ <code>REQ</code> détermine la façon dont le lien doit être utilisé.</p>
        <p>Quand on parle du type d’un lien, on fait référence à son champ <code>REQ</code>.</p>
        <p>L’interprétation de ce champ est limité à un seul caractère. Aucun caractère supplémentaire n’est
            autorisé.</p>
        <p>Cette interprétation est basée sur un vocabulaire particulier. Ce vocabulaire est spécifique à
            <i>nebule v2.0</i>.</p>
        <p>Le vocabulaire ne reconnaît que les 9 caractères <code>l</code>, <code>f</code>, <code>u</code>,
            <code>d</code>, <code>e</code>, <code>c</code>, <code>x</code>, <code>k</code> et <code>s</code>, en
            minuscule.</p>


        <?php Displays::docDispTitle(4, 'lral', 'Action <code>l</code> – Lien entre objets'); ?>
        <p>Met en place une relation entre deux objets. Cette relation a un sens de mise en place et peut être pondérée
            par un objet de caractérisation.</p>
        <p>Les liens de type <code>l</code> ne devraient avoir ni <code>NID2</code> nul ni <code>NID3</code>
            nul.</p>
        <p><code>l</code> comme <i>link</i>.</p>
        <p>Lors de la lecture de multiples liens <code>l</code>, on ne retient qu'un seul lien. On retient le dernier
            lien en date après filtrage social, éventuellement le dernier en date de l'entité signataire avec le plus
            fort score social.</p>


        <?php Displays::docDispTitle(4, 'lraf', 'Action <code>f</code> – Dérivé d’objet'); ?>
        <p>Le nouvel objet est considéré comme enfant ou parent suivant le sens du lien.</p>
        <p>Le champ <code>NID3</code> doit être vu comme le contexte du lien. Par exemple, deux objets contenants
            du texte peuvent être reliés simplement sans contexte, c'est-à-dire reliés de façon simplement hiérarchique.
            Ces deux mêmes textes peuvent être plutôt (ou en plus) reliés avec un contexte comme celui d’une discussion
            dans un blog. Dans ce deuxième cas, la relation entre les deux textes n’a pas de sens en dehors de cette
            discussion sur ce blog. Il est même probable que le blog n’affichera pas les autres textes en relations si
            ils n’ont pas un contexte appartenant à ce blog.</p>
        <p><code>f</code> comme <i>fork</i>.</p>
        <p>Lors de la lecture de multiples liens <code>f</code>, on retient une liste de liens. On peut ne retenir que
            les liens ayant un minimum de score social de leurs entités signataires.</p>


        <?php Displays::docDispTitle(4, 'lrau', 'Action <code>u</code> – Mise à jour d’objet'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Mise à jour d’un objet dérivé qui remplace l’objet parent.</p>
        <p><code>u</code> comme <i>update</i>.</p>

        <?php Displays::docDispTitle(4, 'lrad', 'Action <code>d</code> – Suppression d’objet'); ?>
        <p>L’objet est marqué comme à supprimer d’un ou de tous ses emplacements de stockage.</p>
        <p><code>d</code> comme <i>delete</i>.</p>
        <p>Le champ <code>NID2</code> <span style="text-decoration: underline;">peut</span> être nul, c'est-à-dire égal à <code>0</code>.
            Si non nul, ce champ doit contenir une entité destinataire de <i>l’ordre</i> de
            suppression. C’est utilisé pour demander à une entité relais de supprimer un objet spécifique. Cela peut
            être utilisé pour demander à une entité en règle générale de bien vouloir supprimer l’objet, ce qui n’est
            pas forcément exécuté.</p>
        <p>Le champ <code>NID3</code> <span style="text-decoration: underline;">doit</span> être nul, c'est-à-dire
            égal à <code>0</code>.</p>
        <p>Un lien de suppression sur un objet ne veut pas forcément dire qu’il a été supprimé. Même localement, l’objet
            est peut-être encore présent. Si le lien de suppression vient d’une autre entité, on ne va sûrement pas par
            défaut en tenir compte.</p>
        <p>Lorsque le lien de suppression est généré, le serveur sur lequel est généré le lien doit essayer par défaut
            de supprimer l’objet. Dans le cas d’un serveur hébergeant plusieurs entités, un objet ne sera pas supprimé
            si il est encore utilisé par une autre entité, c'est-à-dire si une entité a un lien qui le concerne et n’a
            pas de lien de suppression.</p>


        <?php Displays::docDispTitle(4, 'lrae', 'Action <code>e</code> – Équivalence d’objets'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Définit des objets jugés équivalents, et donc interchangeables par exemple pour une traduction.</p>

        <?php Displays::docDispTitle(4, 'lrac', 'Action <code>c</code> – Chiffrement de lien'); ?>
        <p>Le lien de dissimulation, ou marque, contient un registre de lien dissimulé chiffré. Il permet d’offusquer des
            liens entre objets et donc d’anonymiser certaines actions de l’entité (cf. <a href="#ckl">CKL</a> et
            <a href="#lsd">LSD</a>).</p>
        <p>La marque est auto-porteuse : la charge chiffrée et la clé voyagent dans le registre lui-même, sous forme de
            pseudo-NID de la forme <code>hexa.oc.taille</code>. Aucun objet porteur n’est nécessaire, la transmission du
            lien emporte tout. Le registre de la marque :</p>
        <ul>
            <li>req : <code>c</code> ;</li>
            <li>nid1 : le node marqué — l’objet auquel le registre dissimulé s’applique. La marque est indexée sur ce
                node comme un lien normal, ce qui la rend trouvable à la lecture sans balayage du corpus ;</li>
            <li>nid2 : le registre dissimulé chiffré (symétrique, clé jetable propre à la marque, bourré à une taille
                cible pour masquer la taille réelle du registre) ;</li>
            <li>nid3 : la clé symétrique jetable, chiffrée (asymétrique) pour l’entité destinataire ;</li>
            <li>nid4 : l’entité destinataire, seule à pouvoir extraire le registre dissimulé ;</li>
            <li>nid5 : l’objet de suite symétrique (ex : <code>aes.256.ctr</code>), résolu par table interne.</li>
        </ul>
        <p>Par défaut la marque n’est posée que sur le nid1 du registre dissimulé ; l’option
            <code>permitObfuscatedLinkOnAllNids</code> pose une marque sur chaque NID du registre. Le destinataire par
            défaut est l’entité signataire de la marque ; les entités de recouvrement locales reçoivent aussi une marque
            lorsque l’option <code>permitRecoveryEntities</code> est active. Chaque couple node-destinataire porte une clé
            jetable distincte : deux marques ne partagent jamais de chiffré commun, y compris pour un même registre
            dissimulé. Une marque par bloc de liens.</p>
        <p>Lors du traitement des liens, si l’entité destinataire est déverrouillée, la marque est extraite : le registre
            dissimulé remplace le parse de la marque, la chronologie et les signataires restant ceux du bloc conteneur.
            Le registre extrait est vérifié comme un registre normal avant exploitation, puis passe les mêmes filtres
            (suppression <code>x</code>, filtre social) que tout lien. Les marques destinées à d’autres entités restent
            opaques : elles indiquent publiquement qu’un node participe à des liens dissimulés, sans rien livrer de leur
            contenu. Les marques de l’entité courante non déchiffrables — entité verrouillée ou registre corrompu — sont
            ignorées à la lecture.</p>
        <p>Les registres de type <code>c</code> et <code>i</code> ne peuvent pas être dissimulés : pas de dissimulation
            imbriquée, et le lien irrévocable des transactions reste public et vérifiable. La suppression d’un lien
            dissimulé est un lien <code>x</code> miroir du registre dissimulé, qui peut être lui-même dissimulé.</p>
        <p>L'option <code>permitObfuscatedLink</code> permet de désactiver la dissimulation (offuscation) des liens des
            objets. Dans ce cas l'écriture des liens de type <code>c</code> est refusée et tous les registres
            <code>c</code> lus sont ignorés comme invalides.</p>


        <?php Displays::docDispTitle(4, 'lrak', 'Action <code>k</code> – Chiffrement d’objet'); ?>
        <p>Le lien de type <code>k</code> porte la protection des objets par chiffrement : il désigne la version
            chiffrée d’un objet et matérialise la capacité d’accès au contenu clair (cf
            <a href="#cko">CKO</a> et <a href="#oop">OOP</a>).</p>
        <p>Le chiffrement d’un objet est hybride : le contenu est chiffré avec une clé symétrique à usage
            unique, et cette clé est chiffrée avec la clé publique d’une entité destinataire. Le lien
            <code>k</code> n’a donc pas une mais deux formes, deux registres complémentaires qui
            s’articulent autour d’un objet virtuel pivot :</p>
        <p class="pcenter"><code>k > OID > CID > VID > SUITE_SYM</code></p>
        <p>Le registre de protection, signé de l’entité qui protège :</p>
        <ul>
            <li>nid1 : ID de l’objet ancre en clair (OID). Le contenu clair est supprimé du stockage
                local après la protection, l’ancre ne porte plus que les liens qui décrivent l’objet :
                nom, type, dates, appartenances… ;</li>
            <li>nid2 : ID de l’objet chiffré (CID), présent dans le stockage ;</li>
            <li>nid3 : ID du nœud virtuel de clé (VID), objet virtuel sans contenu qui sert de pivot
                (cf <a href="#ooa">OOA</a>) ;</li>
            <li>nid4 : ID de l’objet de suite symétrique, objet texte dont le contenu est le nom
                canonique de l’algorithme (ex : <code>aes.256.ctr</code>), l’empreinte de ce texte
                servant d’identifiant (cf <a href="#oor">OOR</a>).</li>
        </ul>
        <p class="pcenter"><code>k > VID > KID > EID > SUITE_ASYM</code></p>
        <p>Le registre de délégation d’accès, signé de l’entité qui partage :</p>
        <ul>
            <li>nid1 : ID du nœud virtuel de clé (VID), le même que le nid3 du registre de protection —
                c’est lui qui joint les deux registres ;</li>
            <li>nid2 : ID de l’objet de clé chiffrée (KID) : la clé symétrique chiffrée avec la clé
                publique de l’entité destinataire ;</li>
            <li>nid3 : ID de l’entité destinataire (EID) ;</li>
            <li>nid4 : ID de l’objet de suite asymétrique (ex : <code>rsa.2048</code>).</li>
        </ul>
        <p>Le vecteur initial du chiffrement symétrique n’est jamais transporté : il est dérivé
            localement de la clé et de l’objet (cf <a href="#ckoei">CKOEI</a>). Un champ nid5 est
            réservé pour une éventuelle valeur de salage, il n’est pas utilisé.</p>
        <p>La lecture de la marque de protection est un fait public : tout registre de protection signé
            de n’importe quelle entité est lu, sans filtre social. Le registre retenu est le plus
            récent dont l’objet chiffré est présent localement — en cas de nouvelle protection d’un
            même objet (rotation de clé), la chronologie tranche. La lecture des délégations, elle, se
            fait sur le nœud VID et ne retient que les registres dont le nid3 est l’entité courante ou
            l’entité fantôme de session : une entité sans délégation ne voit pas le contenu, même si
            la marque de protection est publique.</p>
        <p>Un registre de délégation est retiré par un lien <code>x</code> ciblé (cf
            <a href="#lrax">LRAX</a>) : les autres délégations sur le même VID ne sont pas affectées.
            Le retrait de la protection elle-même repasse par l’écriture de l’objet clair.</p>
        <p>L'option <code>permitProtectedObject</code> permet de désactiver la protection (chiffrement) des objets. Dans
            ce cas le lien de type <code>k</code> est rejeté comme invalide.</p>

        <?php Displays::docDispTitle(4, 'lras', 'Action <code>s</code> – Subdivision d’objet'); ?>
        <p>Désigne un fragment de l’objet.</p>
        <p>Ce champ nécessite un champ <code>NID3</code> qui précise l’intervalle de contenu de l’objet d’origine.
            Le contenu de l’objet NID3 doit être de la forme <code>x-y</code> avec :</p>
        <ul>
            <li><code>x</code> et <code>y</code> exprimé en octet sans zéro et sans unité ;</li>
            <li><code>x</code> strictement supérieur à zéro ;</li>
            <li><code>y</code> strictement inférieur ou égal à la taille de l’objet (lien vers
                <i>nebule/objet/taille</i>) ;
            </li>
            <li><code>x</code> inférieur à <code>y</code> ;</li>
            <li>sans espace, tabulation ou retour chariot.</li>
        </ul>


        <?php Displays::docDispTitle(4, 'lrax', 'Action <code>x</code> – Suppression de lien'); ?>
        <p>Supprime un ou plusieurs liens précédemment mis en place.</p>
        <p>Les liens concernés par la suppression sont les liens antérieurs de type <code>l</code>, <code>f</code>,
            <code>u</code>, <code>d</code>, <code>e</code>, <code>k</code> et <code>s</code>. Ils sont repérés par les
            champs NID, c'est-à-dire sur <code>NID1>NID2>NID3</code>. La correspondance se fait sur la suite exacte
            des champs NID : deux liens de suites différentes ne se correspondent pas.</p>
        <p>La chronologie portée par le bloc de liens conteneur permet de déterminer l’antériorité du lien et donc de
            déterminer sa suppression ou pas.</p>
        <p>Un même lien, de même registre et de même chronologie, peut être porté par plusieurs blocs de liens,
            signés d’entités différentes. La résolution de la suppression agrège les signataires de tous les blocs
            porteurs d’un même lien : la répartition en blocs, séparés ou fusionnés, ne change pas le résultat. Un
            lien ainsi multi-signé par plusieurs entités n’est supprimé par le premier cas d’habilitation que si
            toutes ces entités ont aussi signé le lien <code>x</code>.</p>
        <p>La suppression n’est effective que si le signataire du lien <code>x</code> est habilité à supprimer le lien
            antérieur. Trois cas d’habilitation :</p>
        <ul>
            <li>un signataire du lien d’origine : il peut supprimer son propre lien ; si le lien d’origine porte
                plusieurs signatures, la suppression n’est valide que si tous les signataires du lien d’origine ont
                aussi signé le lien <code>x</code> ;</li>
            <li>une autorité locale de l’instance ;</li>
            <li>l’entité en cours, dite entité fantôme, pour les lectures de données de l’entité en PHP objet.</li>
        </ul>
        <p>La multi-signature du lien <code>x</code> suit la sémantique générale du bloc de signature : une seule
            signature habilitée parmi les registres de signature suffit à activer la suppression. La lecture de
            liens multi-signés en PHP objet requiert l’option <code>linkMaxRS</code> supérieure à un ; au-delà du
            maximum, le lien est ignoré.</p>
        <p>Ce filtre du signataire est appliqué avant le filtre social du lecteur : la suppression est un fait
            sémantique du contenu, indépendant de la classe sociale de lecture.</p>
        <p>Deux modes de lecture se distinguent en PHP objet. Les lectures de données de l’entité — contenus,
            groupes, applications — prennent en compte l’entité fantôme : une suppression signée de l’entité masque
            le lien pour elle, sans l’impacter pour les autres entités ; c’est le masquage pour soi d’une
            information dans la nebule de ses informations. Les lectures de résolution de l’instance — désignations
            d’autorités, options, branche de code, activation des applications, lectures structurelles des
            entités — se font en mode restreint : le cas de l’entité fantôme n’y est pas pris en compte, une
            suppression signée de l’entité ne peut pas interférer avec la résolution de l’instance. La bibliothèque
            nebule en PHP procédurale du bootstrap, qui sert la logique d’intégrité de l’instance (amorçage,
            synchronisation, sécurité), s’apparente au mode restreint : seuls les deux premiers cas d’habilitation
            y sont appliqués, l’entité fantôme n’y est jamais prise en compte. Cette bibliothèque est par ailleurs
            limitée à un registre de signature par lien, ce qui rend la condition du premier cas toujours
            vérifiée.</p>
        <p>C’est la seule action sur les liens et non sur les objets.</p>


        <?php Displays::docDispTitle(4, 'lrc1', 'Le champ <code>NID1</code>'); ?>
        <p>Le champ <code>NID1</code> est le premier identifiant de nœud du registre. Il désigne l’objet de départ de
            la relation.</p>
        <p>Le champ <code>NID1</code> contient un identifiant de nœud au format <code>hash.algo.size</code>, comme
            l’empreinte hexadécimale d’un objet complétée par son algorithme et sa taille. La partie empreinte
            ne contient que des caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et
            de «&nbsp;a&nbsp;» à «&nbsp;f&nbsp;» en minuscule.</p>
        <p>Un champ d’un registre de lien ne peut pas être vide ni avoir la valeur
            «&nbsp;0&nbsp;» : le registre se termine au dernier champ renseigné, et le champ
            <code>NID1</code> est le seul obligatoire.</p>


        <?php Displays::docDispTitle(4, 'lrc2', 'Le champ <code>NID2</code>'); ?>
        <p>Le champ <code>NID2</code> est le second identifiant de nœud du registre. Il désigne l’objet d’arrivée de
            la relation.</p>
        <p>Le champ <code>NID2</code> contient un identifiant de nœud au format <code>hash.algo.size</code>, comme
            l’empreinte hexadécimale d’un objet complétée par son algorithme et sa taille. La partie empreinte
            ne contient que des caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et
            de «&nbsp;a&nbsp;» à «&nbsp;f&nbsp;» en minuscule.</p>
        <p>Il ne peut pas être vide ni avoir la valeur «&nbsp;0&nbsp;» : son absence termine le registre.</p>


        <?php Displays::docDispTitle(4, 'lrc3', 'Le champ <code>NID3</code>'); ?>
        <p>Le champ <code>NID3</code> est le troisième identifiant de nœud du registre. Il désigne l’objet contenant
            une caractérisation du lien entre l’objet NID1 et l’objet NID2.</p>
        <p>Le champ <code>NID3</code> contient un identifiant de nœud au format <code>hash.algo.size</code>, comme
            l’empreinte hexadécimale d’un objet complétée par son algorithme et sa taille. La partie empreinte
            ne contient que des caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et
            de «&nbsp;a&nbsp;» à «&nbsp;f&nbsp;» en minuscule.</p>
        <p>Il ne peut pas être vide ni avoir la valeur «&nbsp;0&nbsp;» : son absence termine le registre.</p>


        <?php Displays::docDispTitle(4, 'lrc4', 'Le champ <code>NID4</code>'); ?>
        <p>Le champ <code>NID4</code> est le quatrième identifiant de nœud du registre. Il désigne l’objet contenant
            une contextualisation du lien entre l’objet NID1 et l’objet NID2.</p>
        <p>Le champ <code>NID4</code> contient un identifiant de nœud au format <code>hash.algo.size</code>, comme
            l’empreinte hexadécimale d’un objet complétée par son algorithme et sa taille. La partie empreinte
            ne contient que des caractères hexadécimaux, c'est-à-dire de «&nbsp;0&nbsp;» à «&nbsp;9&nbsp;» et
            de «&nbsp;a&nbsp;» à «&nbsp;f&nbsp;» en minuscule.</p>
        <p>Il ne peut pas être vide ni avoir la valeur «&nbsp;0&nbsp;» : son absence termine le registre.</p>


        <?php Displays::docDispTitle(2, 'l1', 'Lien simple'); ?>
        <p>Le registre du lien simple n'a pas de champ <code>NID2</code>.
        </p>
        <p>Il ressemble à :</p>
        <p class="pcenter"><code>REQ>NID1</code></p>


        <?php Displays::docDispTitle(2, 'l2', 'Lien double'); ?>
        <p>Le registre du lien double n'a pas de champ <code>NID3</code>.</p>
        <p>Il ressemble à :</p>
        <p class="pcenter"><code>REQ>NID1>NID2</code></p>


        <?php Displays::docDispTitle(2, 'l3', 'Lien triple'); ?>
        <p>Le registre du lien triple est complètement utilisé.</p>
        <p>Il ressemble à :</p>
        <p class="pcenter"><code>REQ>NID1>NID2>NID3</code></p>


        <?php Displays::docDispTitle(2, 'ls', 'Stockage'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Tous les liens sont stockés dans un même emplacement où sont visibles comme étant dans un même emplacement.
            Cet emplacement ne contient pas les contenus des objets (cf <a href="#oos">OOS</a>).</p>
        <p>Le lien dissimulé est stocké dans le même emplacement, mais dispose de fichiers de stockages différents du
            fait de la spécificité (cf <a href="#lsds">LSDS</a>).</p>

        <?php Displays::docDispTitle(3, 'lsa', 'Arborescence'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Sur un système de fichiers, tous les liens sont stockés dans des fichiers contenus dans le dossier
            <code>pub/l/</code> (<code>l</code> comme lien).</p>
        <p>A faire...</p>

        <?php Displays::docDispTitle(3, 'lsd', 'Dissimulation'); ?>
        <p>Le lien de dissimulation, de type <code>c</code>, est une marque auto-porteuse posée sur un node et portant
            un registre de lien dissimulé chiffré (cf <a href="#lrac">LRAC</a>). Il permet d’offusquer des liens entre
            objets et donc d’anonymiser certaines actions de l’entité (cf <a href="#ckl">CKL</a>). Le mécanisme est
            implémenté : écriture par <code>Node::addLink()</code> avec demande de dissimulation, extraction à la
            lecture par le destinataire.</p>

        <?php Displays::docDispTitle(5, 'lsdrp', 'Registre public'); ?>
        <p>Le registre de la marque, public par nature, est conforme au registre des autres liens (cf <a
                    href="#lr">LR</a>). Si ce lien ne respectait pas cette structure, il serait automatiquement ignoré
            ou rejeté.</p>
        <p>La protection du lien de dissimulation est portée par le bloc de liens conteneur (CF <a href="#lrsi">LRSI</a>
            et <a href="#lrusi">LRHSI</a>) : la signature et l’entité signataire font office d’émetteur du lien
            dissimulé.</p>
        <p>La chronologie portée par le bloc de liens conteneur (CF <a href="#lrt">LRT</a>) est celle du lien dissimulé :
            la marque est écrite au moment même de la création du lien dissimulé, il n’y a pas de chronologie
            propre.</p>
        <p>Le champ <code>REQ</code> (cf <a href="#lra">LRA</a>) du registre est de type <code>c</code> (CF <a
                    href="#lra">LRA</a> et <a href="#lrac">LRAC</a>).</p>
        <p>Le registre de la marque :</p>
        <ul>
            <li>req : <code>c</code></li>
            <li>nid1 : hash(node marqué)</li>
            <li>nid2 : registre dissimulé chiffré, pseudo-NID <code>hexa.oc.taille</code></li>
            <li>nid3 : clé symétrique jetable chiffrée pour le destinataire, pseudo-NID <code>hexa.oc.taille</code></li>
            <li>nid4 : hash(entité destinataire)</li>
            <li>nid5 : hash(objet de suite symétrique)</li>
        </ul>
        <p>La marque est indexée sur le node marqué (nid1) comme un lien normal, et uniquement sur lui : les autres
            champs ne référencent aucun objet adressable et ne créent aucun fichier de stockage. Un lecteur qui
            interroge les liens d’un node trouve ses marques sans balayer le corpus de l’entité destinataire.</p>
        <p>Exception de design : le lien de typage d’un groupe (<code>l > item > groupe > type</code>) porte une seconde
            marque sur l’objet type public (nid2). Les listes d’éléments scannent cet objet (<code>getListLinksByType</code>)
            et jamais l’item : sans cette seconde marque, un groupe dissimulé serait invisible des listes, même de son
            propriétaire. La seconde marque reste opaque pour les tiers, elle ne révèle jamais le registre.</p>

        <?php Displays::docDispTitle(5, 'lsdrd', 'Registre dissimulé'); ?>
        <p>Le registre du lien dissimulé est la partie utile du lien qui est protégée dans la marque. Il est bourré
            d’espaces à une taille cible avant chiffrement — nombre de champs NID autorisés multiplié par la taille de
            hash par défaut, plus une marge fixe pour les extensions et un aléa — de sorte que la taille du chiffré ne
            trahisse ni le nombre de champs ni leur taille.</p>
        <p>L'extraction du registre dissimulé se fait depuis la marque :</p>
        <ol>
            <li>L'entité lectrice vérifie que son identifiant, ou celui de son entité fantôme, est bien celui présenté
                par le champ <code>NID4</code>, et qu'elle est déverrouillée.
            </li>
            <li>Le champ <code>NID3</code> est déchiffré (asymétrique) avec la clé privée de l'entité destinataire
                pour obtenir la clé symétrique jetable.
            </li>
            <li>Le champ <code>NID2</code> est déchiffré (symétrique) avec la clé jetable et l'IV dérivé de la clé et
                du node marqué — l'IV n'est jamais transporté — pour obtenir le registre dissimulé, débarrassé de son
                bourrage.
            </li>
            <li>Le registre obtenu est re-parse et vérifié comme un registre normal. Il ne porte ni signature ni
                signataire ni chronologie propres : ceux du bloc conteneur de la marque s'appliquent à lui.
            </li>
        </ol>
        <p>Après extraction, le registre dissimulé passe les mêmes filtres que tout lien : suppression
            <code>x</code> miroir sur ses NID, filtre social sur les signataires du bloc conteneur. Plusieurs marques
            d'un même registre dissimulé — rotation, doublon clair et dissimulé — sont dédoublonnées par lien logique :
            la chronologie la plus récente l'emporte.</p>
        <p>Le registre du lien dissimulé :</p>
        <ul>
            <li>req : tout sauf <code>c</code> et <code>i</code></li>
            <li>nid1 : hash(objet NID1)</li>
            <li>nid2 : hash(objet NID2)</li>
            <li>nid3 : hash(objet NID3)</li>
        </ul>

        <?php Displays::docDispTitle(4, 'lsda', 'Attaque sur la dissimulation'); ?>
        <p>Aucune correspondance n’est inscrite nulle part entre les objets du lien dissimulé et le node marqué :
            les fichiers de liens ne référencent jamais les objets du lien dissimulé, seulement le node marqué, et
            chaque marque porte une clé jetable distincte : une sonde envoyée à une entité ne révèle aucune
            correspondance réutilisable.</p>
        <p>La divulgation résiduelle est assumée et inhérente à l’indexation par node : la marque publie que le node
            marqué participe à des liens dissimulés pour l’entité destinataire, avec la suite symétrique employée.
            Jamais les autres objets du lien dissimulé, ni le type de registre dissimulé, ni sa taille réelle.</p>
        <p>Une corrélation reste possible entre les marques d’un même registre dissimulé posées sur plusieurs nodes :
            elles partagent signataire, destinataire et suite. C’est pourquoi une seule marque est posée par défaut
            (nid1 du registre dissimulé), et que l’option
            <code>permitObfuscatedLinkOnAllNids</code> est désactivée par défaut. L’exception du lien de typage de
            groupe pose une seconde marque sur l’objet type public : des marques opaques s’y accumulent pour toutes
            les entités, révélant qu’elles ont des liens de groupe dissimulés — jamais lesquels, ni vers quels
            objets.</p>

        <?php Displays::docDispTitle(4, 'lsds', 'Stockage'); ?>
        <p>Les marques sont stockées dans les fichiers de liens normaux du node marqué, dans le dossier des liens.
            Aucun fichier spécial n’existe : pas de fichier lié au couple signataire-destinataire. La marque voyage
            avec les mécanismes de synchronisation des liens ordinaires, indexée sur son node.</p>
        <p>Les champs nid2 et nid3 de la marque sont des pseudo-NID : la partie empreinte est un chiffré hexadécimal,
            la partie extension masque le format. Ils ne correspondent à aucun objet et ne sont jamais utilisés comme
            nom de fichier de liens.</p>

        <?php Displays::docDispTitle(4, 'lsdt', 'Transfert et partage'); ?>
        <p>La marque est auto-porteuse : sa transmission transmet tout. Le partage d’un lien dissimulé à une autre
        entité se fait en écrivant une marque supplémentaire par destinataire, chacune avec sa propre clé enveloppée :
        la charge n’est jamais dupliquée en clair, et les destinataires ne partagent aucun chiffré commun. Les
        entités de recouvrement locales reçoivent ainsi leurs marques quand l’option
        <code>permitRecoveryEntities</code> est active.</p>
        <p>Le destinataire doit disposer d’une clé publique capable de chiffrement asymétrique (ex :
        <code>rsa.2048</code>) : les clés de signature seules ne peuvent pas recevoir de marque.</p>

        <?php Displays::docDispTitle(4, 'lsdc', 'Compromission'); ?>
        <p>La compromission de la clé privée du destinataire expose tous les registres dissimulés qui lui sont
        destinés : chaque marque est indépendante, mais toutes sont adressées à la même clé. La compromission d’une
        marque ne révèle que son propre registre dissimulé — les clés jetables ne sont jamais partagées entre
        marques. L’entité verrouillée ne voit pas ses liens dissimulés : sans clé privée déverrouillée, pas
        d’extraction, les marques restent opaques pour elle-même.</p>

        <?php Displays::docDispTitle(2, 'lt', 'Transfert'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>

        <?php Displays::docDispTitle(2, 'lv', 'Vérification'); ?>
        <p>Les principes de la vérification des liens sont décrits en <a href="#cl">CL</a> ; cette section décrit le
            comportement implémenté.</p>
        <p>À la lecture des liens d’un nœud, chaque bloc de liens est analysé et vérifié : structure de l’en-tête, des
            registres de liens et des registres de signature, puis validité cryptographique des signatures. Un bloc déjà
            en cache d’instance n’est pas revérifié.</p>
        <p>Un bloc de liens est structurellement valide si son analyse réussit. Il est valide s’il est structurellement
            valide et porte au moins une signature vérifiée. Seuls les blocs valides sont utilisés ; les blocs invalides
            sont exclus des résultats et retirés du cache, mais ils ne sont pas supprimés du stockage.</p>
        <p>Avec l’option <code>permitListInvalidLinks</code> à vrai, les blocs structurellement valides mais non signés,
            ou à signature invalide, peuvent être listés ; à faux, ils sont ignorés.</p>
        <p>La marque de dissimulation (type <code>c</code>) est vérifiée comme un registre normal : structure du
            registre et validité des signatures du bloc conteneur. Sa charge chiffrée n’est ni vérifiable ni déchiffrée
            hors du destinataire : c’est lui seul qui, après déchiffrement, re-parse le registre dissimulé comme un
            registre normal — un registre dissimulé qui échoue à ce re-parse est ignoré pour ce lecteur. Le registre
            dissimulé extrait ne porte ni signature ni chronologie propres : celles du bloc conteneur de la marque
            s’appliquent à lui, et il passe les mêmes filtres que les liens clairs (cf <a href="#lsd">LSD</a>). Les
            registres de protection d’objet (type <code>k</code>), publics par nature, sont vérifiés comme tout lien
            (cf <a href="#oop">OOP</a>).</p>
        <p>Après la vérification, les listes de liens subissent deux filtres complémentaires :</p>
        <ul>
            <li>un lien commun masqué par un lien de type <code>x</code> plus récent n’est pas listé ;</li>
            <li>les liens sont filtrés selon la classe sociale du signataire.</li>
        </ul>
        <p>Toute modification de l’un des champs d’un bloc entraîne l’invalidation de ses signatures, donc du bloc. La
            suppression ou l’oubli d’un lien n’entraîne ni la suppression des autres liens du nœud, ni celle de l’objet
            (cf <a href="#cn">CN</a>). La vérification de la validité des objets est complètement indépendante de celle
            des liens, et inversement (cf <a href="#cl">CL</a> et <a href="#oov">OOV</a>).</p>

        <?php Displays::docDispTitle(2, 'lo', 'Oubli'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>L'oubli vonlontaire de certains liens et objets n'est encore ni théorisé ni implémenté mais deviendra
            indispensable lorsque l'espace viendra à manquer (cf <a href="#cn">CN</a>).</p>

        <?php
    }
}
