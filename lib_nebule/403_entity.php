<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;
use Nebule\Library\Node;

/**
 * ------------------------------------------------------------------------------------------
 * Entity class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *           To open a node as an entity, create an instance with:
 *           - nebule instance;
 *           - valid node ID.
 *           To create a new entity, create an instance with:
 *           - nebule instance;
 *           - node ID = '0'
 *           - call createNewEntity()
 *           The creation of a new entity is a little bit different to object because it's impossible to check links on
 *              a previously unknown entity. Link of entity cannot be obfuscated on the creation.
 *           Remember to call setCreateWrite() if you want a persistant entity on database /o and /l.
 *           On error, return an instance with ID = '0'.
 * ------------------------------------------------------------------------------------------
 */
class Entity extends Node implements nodeInterface {
    public const int ENTITY_MAX_SIZE = 16000;
    public const int ENTITY_PASSWORD_SALT_SIZE = 128;
    public const string ENTITY_TYPE = 'application/x-pem-file';
    public const string ENTITY_PUBLIC_HEADER = '-----BEGIN PUBLIC KEY-----';
    public const string ENTITY_PRIVATE_HEADER = '-----BEGIN ENCRYPTED PRIVATE KEY-----';
    public const string DEFAULT_ICON_RID = '6e6562756c652f6f626a65742f656e74697465000000000000000000000000000000.none.272';

    public const array SESSION_SAVED_VARS = array(
            '_id',
            '_fullName',
            '_cacheProperty',
            '_cacheProperties',
            '_cacheMarkProtected',
            '_idProtected',
            '_idUnprotected',
            '_idProtectedKey',
            '_idUnprotectedKey',
            '_markProtectedChecked',
            '_code',
            '_haveCode',
            '_usedUpdate',
            '_publicKey',
            '_privateKeyOID',
            '_privateKey',
            '_newPrivateKey',
            '_privateKeyPassword',
            '_privateKeyPasswordSalt',
            '_isSetPrivateKeyPassword',
        //'_faceCache',
    );

    private string $_publicKey = '';
    private string $_privateKeyOID = '0';
    private string $_privateKey = '';
    private bool $_newPrivateKey = false;
    private string $_keyAlgo = '';
    private ?string $_privateKeyPassword = null;
    private string $_privateKeyPasswordSalt = '';
    private bool $_isSetPrivateKeyPassword = false;
    //private array $_faceCache = array();
    //private bool $_cacheCurrentEntityUnlocked = false;

    /**
     * {@inheritDoc}
     * @return void
     * @see Node::_initialisation()
     */
    protected function _initialisation(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id != '0') {
            $this->_loadEntity();
        }
    }

    private function _loadEntity(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions id=' . $this->_id, Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_ioInstance->checkObjectPresent($this->_id)
                || !$this->_ioInstance->checkLinkPresent($this->_id)
        ) {
            $this->_id = '0';
            return;
        }

        $this->_metrologyInstance->addLog('Load entity ' . $this->_id, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '2f5d9e5a');

        if ($this->_publicKey == '') {
            $this->_findPublicKey();
        }
    }

    public function createNewEntity(string $algo = 'rsa', int $size = 2048): void {
        // FIXME use algo and size.
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateEntity')
                && ($this->_entitiesInstance->getConnectedEntityIsUnlocked()
                        || $this->_configurationInstance->getOptionAsBoolean('permitPublicCreateEntity')
                )
        ) {
            // Nom canonique de l'algo : 'rsa.2048', 'ed25519.256', 'mldsa.65',
            // 'slhdsa.sha2.128s'... La taille est portée par le nom quand il
            // est déjà complet ; un algo nu se complète par la taille si le
            // résultat existe au registre, sinon il passe tel quel quand le
            // registre le connaît ('ed25519'). Le nom alimente le lien d'algo
            // du nœud de clé.
            if (str_contains($algo, '.')) {
                $size = 0;
            } elseif ($size > 0
                    && $this->_cryptoInstance->checkValidAlgorithm($algo . '.' . $size, Crypto::TYPE_ASYMMETRIC)) {
                $algo = $algo . '.' . $size;
                $size = 0;
            } elseif ($this->_cryptoInstance->checkValidAlgorithm($algo, Crypto::TYPE_ASYMMETRIC)) {
                $size = 0;
            }
            // Une entité signe les liens de sa création : l'algo doit savoir
            // signer. Les algos de chiffrement seul (x25519.256...) sont
            // refusés, quelle que soit la lib qui les porte.
            if (!$this->_cryptoInstance->checkAlgorithmCanSign($algo)) {
                $this->_metrologyInstance->addLog('create entity refused, algo can not sign: ' . $algo, Metrology::LOG_LEVEL_ERROR, __METHOD__, '3f7c9a2e');
                $this->_id = '0';
                return;
            }
            $this->_keyAlgo = $algo;
            $this->_metrologyInstance->addLog('create entity algo=' . $this->_keyAlgo, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '7344db13');

            $this->_privateKeyPassword = $this->_cryptoInstance->getRandom(32, Crypto::RANDOM_STRONG);
            $newPkey = $this->_cryptoInstance->newAsymmetricKeys($this->_privateKeyPassword, $algo, $size);
            if (sizeof($newPkey) != 0) {
                $this->_publicKey = $newPkey['public'];
                $this->_id = $this->_nebuleInstance->getFromDataNID($this->_publicKey);
                $this->_metrologyInstance->addLog('create entity public key oid=' . $this->_id, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'b5dacb0d');
                $this->_privateKeyPasswordSalt = '';
                $this->_privateKey = $newPkey['private'];
                $this->_privateKeyOID = $this->_nebuleInstance->getFromDataNID($this->_privateKey);
                $this->_metrologyInstance->addLog('create entity private key oid=' . $this->_privateKeyOID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '9afc5da2');
                $this->_isSetPrivateKeyPassword = true;
                $this->_newPrivateKey = true;
                unset($newPkey);
            } else {
                $this->_metrologyInstance->addLog('Create entity error on generation', Metrology::LOG_LEVEL_ERROR, __METHOD__, '98b648b1');
                $this->_id = '0';
            }
        } else {
            $this->_metrologyInstance->addLog('Create entity error no authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, '6fcb7d18');
            $this->_id = '0';
        }
    }

    public function setCreateWrite(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_isNew || !$this->_newPrivateKey || $this->_id == '0') {
            return;
        }
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateEntity')) {
            $this->_metrologyInstance->addLog('Write object no authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ca6f5f59');
            return;
        }

        $this->_ioInstance->setObject($this->_id, $this->_publicKey);

        $nid2 = $this->_nebuleInstance->getFromDataNID(self::ENTITY_TYPE);
        $nid3 = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_TYPE);
        $this->_setCreateBlocLink('l', $this->_id, $nid2, $nid3);

        // Lien d'algo : le nœud de clé publique porte le type d'algo crypto
        // utilisé, pour déduire l'algo asymétrique d'une clé sans en lire
        // le format. C'est la propriété lue par getKeyType(). Le lien suit
        // la même structure que setProperty() : l > clé > algo > référence,
        // mais passe par le chemin de création, sans garde de déverrouillage.
        if ($this->_keyAlgo !== '') {
            $algoNID = $this->_nebuleInstance->getFromDataNID($this->_keyAlgo);
            $this->_ioInstance->setObject($algoNID, $this->_keyAlgo);
            $algoRID = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_ENTITE_ALGORITHME);
            $this->_setCreateBlocLink('l', $this->_id, $algoNID, $algoRID);
        }
    }

    private function _setCreateBlocLink(string $req, string $nid1, string $nid2 = '', string $nid3 = ''): void {
        $link = $req . '>' . $nid1;
        if ($nid2 !== '') {
            $link .= '>' . $nid2;
        }
        if ($nid3 !== '') {
            $link .= '>' . $nid3;
        }
        $instanceBL = new \Nebule\Library\BlocLink($this->_nebuleInstance, 'new');
        $instanceBL->addLink($link);
        $instanceBL->signWrite($this, '', $this->_privateKey, $this->_privateKeyPassword);
    }

    public function setSelfProperty(string $type, string $property, bool $protect = false, bool $obfuscated = false): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_isNew || $this->_id == '0') {
            return;
        }
        $signer = array(
                'eid' => $this,
                'key' => $this->_privateKey,
                'pwd' => $this->_privateKeyPassword,
        );
        $this->setProperty($type, $property, $protect, $obfuscated, $signer);
    }


    /**
     * Reconnaît le contenu d'un objet clé privée : entête PEM chiffrée, ou
     * encapsulation d'un backend (pqc1.*, sod1.* en mode clé privée).
     * Statique publique : la reconnaissance d'entité (Node::getIsEntity())
     * et l'affichage (Displays) s'en servent aussi.
     *
     * @param string $content
     * @return bool
     */
    public static function contentIsPrivateKey(string $content): bool {
        if (str_contains($content, self::ENTITY_PRIVATE_HEADER)) {
            return true;
        }
        if (str_starts_with($content, CryptoPqc::KEY_PREFIX)) {
            // Le mode distingue publique et privée : 'pub' est une clé
            // publique, tout autre mode est une clé privée.
            $parts = explode('.', $content);
            $mode = $parts[count($parts) - 2] ?? '';
            return count($parts) >= 4
                && in_array($mode, array(
                    CryptoPqc::KEY_MODE_PEM,
                    CryptoPqc::KEY_MODE_PEMENC,
                    CryptoPqc::KEY_MODE_RAW,
                    CryptoPqc::KEY_MODE_WRAPPED,
                ), true);
        }
        if (str_starts_with($content, CryptoSodium::KEY_PREFIX)) {
            $parts = explode('.', $content);
            return count($parts) >= 4
                && ($parts[count($parts) - 2] === CryptoSodium::KEY_MODE_RAW
                    || $parts[count($parts) - 2] === CryptoSodium::KEY_MODE_WRAPPED);
        }
        return false;
    }

    /**
     * Reconnaît le contenu d'un objet clé publique : entête PEM, ou
     * encapsulation sodium en mode 'pub', ou encapsulation PQC en mode
     * 'pub'.
     *
     * @param string $content
     * @return bool
     */
    public static function contentIsPublicKey(string $content): bool {
        if (str_contains($content, self::ENTITY_PUBLIC_HEADER)) {
            return true;
        }
        if (str_starts_with($content, CryptoPqc::KEY_PREFIX)) {
            $parts = explode('.', $content);
            return count($parts) >= 4
                && $parts[count($parts) - 2] === CryptoPqc::KEY_MODE_PUB;
        }
        if (str_starts_with($content, CryptoSodium::KEY_PREFIX)) {
            $parts = explode('.', $content);
            return count($parts) >= 4
                && $parts[count($parts) - 2] === CryptoSodium::KEY_MODE_PUB;
        }
        return false;
    }

    /**
     * Vérifier que c'est en hexa, et que c'est une entité.
     *
     * @return void
     */
    private function _verifyEntity(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $t = false;
        // Extrait le contenu de l'objet source.
        $objHead = $this->readOneLineAsText(Entity::ENTITY_MAX_SIZE);
        // Vérifie si le contenu est une clé privée ou publique, au format
        // PEM ou encapsulé par un backend crypto.
        if (self::contentIsPrivateKey($objHead) || self::contentIsPublicKey($objHead)) {
            $t = true;
        }
        unset($objHead);

        // TODO Faire une vérifications plus complète...

        $this->_typeVerified = $t;
    }

    private bool $_typeVerified = false;

    public function getEntityType(): string {
        if ($this->_id == '0') {
            return '';
        }
        // Lecture structurelle de l'entité : mode restreint, une suppression
        // signée de l'entité ghost ne peut pas masquer le type de l'entité.
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_ENTITE_TYPE, 'all', '', true);
    }

    public function getKeyType(): string {
        if ($this->_id == '0') {
            return '';
        }
        // Lecture structurelle de l'entité : mode restreint, une suppression
        // signée de l'entité ghost ne peut pas masquer l'algorithme de clé
        // et bloquer les opérations cryptographiques de l'entité.
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_ENTITE_ALGORITHME, 'all', '', true);
    }

    public function getTypeVerify(): bool {
        $this->_verifyEntity();
        return $this->_typeVerified;
    }

    public function getIsPublicKey(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $t = false;
        // Extrait le contenu de l'objet source.
        $objHead = $this->readOneLineAsText(Entity::ENTITY_MAX_SIZE);
        // Vérifie si le contenu est une clé publique, au format PEM ou
        // encapsulée par un backend crypto (mode 'pub').
        if (self::contentIsPublicKey($objHead)) {
            $t = true;
        }
        unset($objHead);
        return $t;
    }

    public function getIsPrivateKey(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $t = false;
        // Extrait le contenu de l'objet source.
        $objHead = $this->readOneLineAsText(Entity::ENTITY_MAX_SIZE);
        // Vérifie si le contenu est une clé privée, au format PEM ou
        // encapsulé par un backend crypto.
        if (self::contentIsPrivateKey($objHead)) {
            $t = true;
        }
        unset($objHead);
        return $t;
    }


    public function getPublicKeyID(): string { return $this->_id; }

    public function getPublicKey(): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id == '0'
                || $this->_publicKey == ''
        ) {
            return '';
        }
        return $this->_publicKey;
    }

    private function _findPublicKey(): void { $this->_publicKey = $this->_ioInstance->getObject($this->_id, self::ENTITY_MAX_SIZE); }


    // Get the OID of the private key.
    public function getPrivateKeyOID(): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $this->_findPrivateKeyOID();
        return $this->_privateKeyOID;
    }

    // Get the OID of the private key.
    public function getHavePrivateKey(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_privateKeyOID != '0') {
            return true;
        }
        return false;
    }

    // Try to find OID of the private key.
    private function _findPrivateKeyOID(): void {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

        $oidPKey = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_PRIVATE_KEY);

        if ($this->_privateKeyOID != '0') {
            return;
        }

        $links = array();
        $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $this->_id,
                'bl/rl/nid3' => $oidPKey,
        );
        // Lecture structurelle de l'entité : mode restreint, une suppression
        // signée de l'entité ghost ne peut pas masquer le lien vers la clé
        // privée et bloquer le déverrouillage.
        $this->getLinksRestricted($links, $filter, 'self', false);
        if (sizeof($links) == 0) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('no link to private key for eid=' . $this->_id, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'be65246d');
            return;
        }

        $refDate = '0';
        foreach ($links as $link) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('try link ' . $link->getParsed()['bl/rl'], Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'bc321274');
            if (!$link->getValid()) {
                continue;
            }

            $nid2 = $link->getParsed()['bl/rl/nid2'];
            $line = $this->_ioInstance->getObject($nid2, self::ENTITY_MAX_SIZE);
            $date = $link->getDate();
            if ($link->getBlocLink()->getParsed()['bs/rs1/eid'] == $this->_id
                    && strlen($nid2) > BlocLink::NID_MIN_HASH_SIZE
                    && !is_bool($line)
                    && $line !== null
                    && self::contentIsPrivateKey($line)
                    && strcmp($date, $refDate) > 0
            ) {
                $this->_privateKeyOID = $nid2;
                $refDate = $date;
                $this->_nebuleInstance->getMetrologyInstance()->addLog('ok private key ' . $nid2, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '63781bce');
            } else
                $this->_nebuleInstance->getMetrologyInstance()->addLog('invalid private key ' . $nid2, Metrology::LOG_LEVEL_ERROR, __METHOD__, '293d8170');
        }
    }

    /**
     * Retrouve la clé privée.
     * TODO vérifier que c'est bien une clé privée _pour_ cette clé publique.
     *
     * @return bool
     */
    private function _findPrivateKey(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_privateKey != '') {
            return true;
        }

        $this->_findPrivateKeyOID();
        if ($this->_privateKeyOID == '0') {
            return false;
        }

        $content = $this->_ioInstance->getObject($this->_privateKeyOID, self::ENTITY_MAX_SIZE);
        if ($content !== false) {
            $this->_privateKey = $content;
        }
        return true;
    }

    /**
     * Définit le mot de passe de la clé privée.
     * TODO le chiffrement du mot de passe avec le sel et l'ID de session php...
     *
     * @param string $passwd
     * @return bool
     */
    public function setPrivateKeyPassword(string $passwd): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_findPrivateKey()) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('no private key', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ed4a39cf');
            return false;
        }
        if (!$this->_cryptoInstance->checkPrivateKeyPassword($this->_privateKey, $passwd)) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('check private key failed oid=' . $this->_privateKeyOID, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'bf91c623');
            return false;
        }
        $this->_nebuleInstance->getMetrologyInstance()->addLog('check private key ok oid=' . $this->_privateKeyOID, Metrology::LOG_LEVEL_ERROR, __METHOD__, '4ef37f6e');
        $this->_privateKeyPasswordSalt = $this->_cryptoInstance->getRandom(self::ENTITY_PASSWORD_SALT_SIZE, Crypto::RANDOM_STRONG);
        $this->_privateKeyPassword = $passwd;
        $this->_isSetPrivateKeyPassword = true;
        return true;
    }

    /**
     * Supprime le mot de passe de l'entité.
     * Cela verrouille l'entité.
     *
     * @return boolean
     */
    public function unsetPrivateKeyPassword(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id == '0') {
            return false;
        }
        /** @noinspection PhpFieldImmediatelyRewrittenInspection */
        $this->_privateKeyPassword = $this->_privateKeyPasswordSalt;
        $this->_privateKeyPassword = null;
        $this->_privateKeyPasswordSalt = '';
        $this->_isSetPrivateKeyPassword = false;
        return true;
    }

    public function getHavePrivateKeyPassword(): bool { return $this->_isSetPrivateKeyPassword; }

    public function getIsUnlocked(): bool { return $this->_isSetPrivateKeyPassword; }

    /**
     * État de l'entité à sauvegarder sur la session PHP au format JSON.
     * Ne contient que l'état de déverrouillage ; le mot de passe est stocké
     * en clair et sera chiffré plus tard par un secret réparti entre la
     * session et le cookie du navigateur.
     *
     * @return array
     */
    public function getSessionState(): array {
        return array(
            'unlocked' => $this->_isSetPrivateKeyPassword,
            'password' => $this->_isSetPrivateKeyPassword ? (string)$this->_privateKeyPassword : '',
        );
    }

    /**
     * Restaure l'état de l'entité depuis l'état JSON de session.
     * Le mot de passe est revérifié contre la clé privée.
     *
     * @param array $state
     * @return void
     */
    public function setSessionState(array $state): void {
        if (($state['unlocked'] ?? false) !== true
            || !isset($state['password'])
            || !is_string($state['password'])
            || $state['password'] === ''
        ) {
            return;
        }
        $this->setPrivateKeyPassword($state['password']);
    }

    public function setNewPrivateKeyPassword(string $newPasswd): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id == '0') {
            return false;
        }
        // Vérifie que le mot de passe actuel est présent.
        if (!$this->_isSetPrivateKeyPassword) {
            return false;
        }

        $this->_metrologyInstance->addLog('change entity password - old ' . $this->_privateKeyOID, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '38022519');
        $oldPrivateKeyID = $this->_privateKeyOID;

        if (!$this->_cryptoInstance->checkPrivateKeyPassword($this->_privateKey, $this->_privateKeyPassword)) {
            return false;
        }

        $newKey = $this->_cryptoInstance->changePrivateKeyPassword($this->_privateKey, $this->_privateKeyPassword, $newPasswd);
        if ($newKey == '') {
            return false;
        }

        $this->_privateKeyPasswordSalt = $this->_cryptoInstance->getRandom(self::ENTITY_PASSWORD_SALT_SIZE, Crypto::RANDOM_STRONG);
        // À faire... le chiffrement du mot de passe avec le sel et l'ID de session php...
        $this->_privateKeyPassword = $newPasswd;
        $this->_privateKey = $newKey;
        $this->_privateKeyOID = $this->_nebuleInstance->getFromDataNID($newKey);
        $this->_isSetPrivateKeyPassword = true;
        $this->_metrologyInstance->addLog('change entity password - new ' . $this->_privateKeyOID, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'd11dc438');

        unset($newKey);

        // Écrit l'objet de la nouvelle clé privée.
        $this->_ioInstance->setObject($this->_privateKeyOID, $this->_privateKey);

        // Si ce n'est pas une création d'entité, fait les liens de mises à jour de clés privées.
        if (!$this->_newPrivateKey) {
            // Création lien 1.
            $this->_setCreateBlocLink('x', $oldPrivateKeyID, $this->_id);

            // Création lien 2.
            $this->_setCreateBlocLink('u', $oldPrivateKeyID, $this->_privateKeyOID);
        }

        // Création lien 3.
        $nid2 = $this->_nebuleInstance->getFromDataNID(self::ENTITY_TYPE);
        $nid3 = $this->_nebuleInstance->getFromDataNID('nebule/objet/type');
        $this->_setCreateBlocLink('l', $this->_privateKeyOID, $nid2, $nid3);

        // Création lien 4.
        $nid3 = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_PRIVATE_KEY);
        $this->_setCreateBlocLink('f', $this->_id, $this->_privateKeyOID, $nid3);

        $this->_newPrivateKey = false;
        return true;
    }


    /**
     * Link signing.
     *
     * @param string $link
     * @param string $algo
     * @param string $privateKey
     * @param string $password
     * @return string|null
     */
    public function signLink(string $link, string $algo = '', string $privateKey = '', string $password = ''): ?string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($privateKey === '') {
            if ($this->_privateKey == '') {
                $this->_metrologyInstance->addLog('no private key', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '91353b7d');
                return null;
            }
            if ($this->_privateKeyPassword === null) {
                $this->_metrologyInstance->addLog('no password for private key', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '63de2900');
                return null;
            }
            $privateKey = $this->_privateKey;
            $password = $this->_privateKeyPassword;
        }
        if ($algo === '') {
            $algo = $this->_configurationInstance->getOptionAsString('cryptoHashAlgorithm');
        }

        $hash = $this->_cryptoInstance->hash($link, $algo);
        return $this->_cryptoInstance->sign($hash, $privateKey, $password, $algo) . '.' . $algo;
    }

    /**
     * Signature et écriture de liens.
     *
     * @param string $link
     * @return string|boolean
     */
    /*public function signWriteLink(string $link) {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $signe = $this->signLink($link);
        if ($signe === false) {
            return false;
        }
        $signedLink = $signe . $link;
        // A faire...
        return $signedLink;
    }*/

    /**
     * Déchiffrement de données pour l'entité.
     * Déchiffrement asymétrique uniquement, càd avec la clé privée.
     *
     * @param string $code
     * @return string
     */
    public function decrypt(string $code): string { return $this->_cryptoInstance->decryptTo($code, $this->_privateKey, $this->_privateKeyPassword); }


    public function getName(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($socialClass === '') {
            $socialClass = 'self';
        }

        $refPropertyID = $this->getNidFromData(References::REFERENCE_NEBULE_OBJET_NOM);
        $name = $this->getProperty($refPropertyID, $socialClass, $context);
        if ($name == '') {
            $name = $this->_id;
        }
        return $name;
    }

    /**
     * Lecture du nom complet.
     * La construction du nom complet d'une entité est légèrement différente d'un objet.
     *
     * @param string $socialClass
     * @param string $context
     * @return string
     */
    public function getFullName(string $socialClass = '', string $context = ''): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id == '0') {
            return '';
        }
        if (isset($this->_fullName) && trim($this->_fullName) != '') {
            return $this->_fullName;
        }
        if ($socialClass === '') {
            $socialClass = 'self';
        }

        $name = $this->getName($socialClass, $context);
        $prefix = $this->getPrefixName($socialClass, $context);
        $suffix = $this->getSuffixName($socialClass, $context);
        $firstname = $this->getFirstname($socialClass, $context);
        $surname = $this->getSurname($socialClass, $context);

        $fullname = $name;
        if ($surname != '') {
            $fullname = '&ldquo;' . $surname . '&rdquo; ' . $fullname;
        }
        if ($firstname != '') {
            $fullname = $firstname . ' ' . $fullname;
        }
        if ($prefix != '') {
            $fullname = $prefix . ' ' . $fullname;
        }
        if ($suffix != '') {
            $fullname = $fullname . ' ' . $suffix;
        }
        $this->_fullName = $fullname;

        return $fullname;
    }

    // Retourne les localisations de l'entité.
    public function getLocations(string $socialClass = '', string $context = ''): array {
        if ($this->_id == '0') {
            return array();
        }
        return $this->getProperties(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass, $context);
    }

    public function getLocalisationsID(string $socialClass = ''): array {
        if ($this->_id == '0') {
            return array();
        }
        return $this->getPropertiesID(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass);
    }

    public function getLocation(string $socialClass = '', string $context = ''): string {
        if ($this->_id == '0') {
            return '';
        }
        return $this->getProperty(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass, $context);
    }

    public function getLocalisationID(string $socialClass = ''): string {
        if ($this->_id == '0') {
            return '';
        }
        return $this->getPropertyID(References::REFERENCE_NEBULE_OBJET_LOCALISATION, $socialClass);
    }

    /**
     * Recherche la miniature d'un image la plus proche possible de la dimension demandée. Recherche faite sur un seul niveau d'arborescence.
     *
     * @param int $size
     * @return string
     */
    public function getFaceID(int $size = 400): string {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_id == '0') {
            return '';
        }
        if ($size == '0') {
            return '';
        }

        $ximg = (int)($this->getProperty('EXIF/ImageWidth', 'all'));
        if ($ximg == 0) {
            $ximg = (int)($this->getProperty('COMPUTED.Width', 'all'));
        }

        $yimg = (int)($this->getProperty('EXIF/ImageHeight', 'all'));
        if ($yimg == 0) {
            $yimg = (int)($this->getProperty('COMPUTED.Height', 'all'));
        }

        if ($ximg == 0 || $yimg == 0) // Si pas de dimensions trouvées, continue avec des valeurs par défaut.
        {
            $ximg = 10000;
            $yimg = 10000;
        }

        // Si l'objet est plus petit que la 'miniature' demandée, retourne 0.
        $xyimg = sqrt($ximg * $yimg);
        if ($size >= $xyimg) {
            return '0';
        }

        $list = array();
        $links = array();
        //_l_fnd($this->_id, $links, 'f', $this->_id, '', '0');				// @todo Vérifier le bon fonctionnement.
        $links = $this->getLinksOnFields('', '', 'f', $this->_id, '', '0');
        foreach ($links as $link) {
            $instance6 = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2']);
            $type = $instance6->getType('all');
            if (($type == 'image/png'
                            || $type == 'image/jpeg')
                    && $instance6->checkPresent()
            ) {
                $xsize = (int)($instance6->getProperty('EXIF/ImageWidth', 'all'));
                if ($xsize == 0) {
                    $xsize = (int)($instance6->getProperty('COMPUTED.Width', 'all'));
                }
                $ysize = (int)($instance6->getProperty('EXIF/ImageHeight', 'all'));
                if ($ysize == 0) {
                    $ysize = (int)($instance6->getProperty('COMPUTED.Width', 'all'));
                }
                if ($xsize != ''
                        && $ysize != ''
                        && $xsize != '0'
                        && $ysize != '0'
                ) {
                    $list[$instance6->getID()][0] = $instance6->getID();
                    $list[$instance6->getID()][1] = sqrt((int)$xsize * (int)$ysize);
                }
            }
        }

        // Recherche la résolution la plus proche.
        $best = $xyimg;
        $bestimg = '0';
        if (sizeof($list) != 0) {
            foreach ($list as $img) {
                if (abs($size - $img[1]) < $best) {
                    $bestimg = $img[0];
                    $best = abs($size - $img[1]);
                }
            }
        }
        if ($bestimg != $this->_id && $xyimg < $best) {
            return '0';
        }
        if ($bestimg != $this->_id) {
            return $bestimg;
        } else {
            // Si pas trouvé d'objet aux dimmensions intéressantes, recherche si ça ne marche pas mieux avec l'objet parent.
        }
        {
            $uplinks = array();
            //_l_fnd($this->_id, $uplinks, 'f', '', $this->_id, '0');							// @todo Vérifier le bon fonctionnement.
            $uplinks = $this->getLinksOnFields('', '', 'f', '', $this->_id, '0');
            foreach ($uplinks as $uplink) {
                $instance5 = $this->_cacheInstance->newNodeByType($uplink->getParsed()['bl/rl/nid1']);
                $type = $instance5->getType('all');
                if (($type == 'image/png' || $type == 'image/jpeg') && $instance5->checkPresent()) {
                    $list = array();
                    $links = array();
                    //_l_fnd($instance5->getID(), $links, 'f', $instance5->getID(), '', '0');          // @todo Vérifier le bon fonctionnement.
                    $links = $instance5->getLinksOnFields('', '', 'f', $instance5->getID(), '', '0');
                    foreach ($links as $link) {
                        $instance6 = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2']);
                        $type = $instance6->getType('all');
                        if ($type == 'image/png'
                                || $type == 'image/jpeg'
                        ) {
                            $xsize = (int)($instance6->getProperty('EXIF/ImageWidth', 'all'));
                            if ($xsize == 0) {
                                $xsize = (int)($instance6->getProperty('COMPUTED.Width', 'all'));
                            }
                            $ysize = (int)($instance6->getProperty('EXIF/ImageHeight', 'all'));
                            if ($ysize == 0) {
                                $ysize = (int)($instance6->getProperty('COMPUTED.Width', 'all'));
                            }
                            if ($xsize != ''
                                    && $ysize != ''
                                    && $xsize != '0'
                                    && $ysize != '0'
                            ) {
                                $list[$instance6->getID()][0] = $instance6->getID();
                                $list[$instance6->getID()][1] = sqrt((int)$xsize * (int)$ysize);
                            }
                        }
                    }
                }
            }
        }
        if (sizeof($list) != 0) {
            foreach ($list as $img) {
                if (abs($size - $img[1]) < $best) {
                    $bestimg = $img[0];
                    $best = abs($size - $img[1]);
                }
            }
        }
        if ($xyimg < $best) {
            return '0';
        }
        return $bestimg;
    }


    public function write(): bool {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject', 'permitWriteLink', 'permitWriteEntity'))) {
            $this->_metrologyInstance->addLog('Write object no authorized', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'ca6f5f59');
            return false;
        }

        $ok = $this->_ioInstance->setObject($this->_id, $this->_publicKey);
        $this->_metrologyInstance->addAction('addent', $this->_id, $ok);

        return $ok;
    }


    // Disable some functions.
    public function getReloadMarkProtected(): bool { return false; }
    public function getProtectedID(): string { return '0'; }
    public function getUnprotectedID(): string { return $this->_id; }
    public function setProtected(bool $obfuscated = false, string $socialClass = ''): bool { return false; }
    public function setUnprotected(): bool { return false; }
    public function setProtectedTo($entity): bool { return false; }
    public function getProtectedTo(string $socialClass = ''): array { return array(); }



    /**
     * Retourne la liste des liens vers les groupes dont l'entité est à l'écoute.
     *
     * @param string $socialClass
     * @return array:Link
     */
    public function getListIsFollowerOfGroupLinks(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Liste tous les liens de définition des membres du groupe.
        $links = $this->getLinksOnFields(
                '',
                '',
                'l',
                $this->_id,
                '',
                $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_GROUPE_SUIVI)
        );

        // Fait un tri par pertinence sociale.
        $this->_socialInstance->arraySocialFilter($links, $socialClass);

        // Tri les objets de type groupe.
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newGroup($link->getParsed()['bl/rl/nid2']);
            if (!$instance->getIsGroup('all')) {
                unset($links[$i]);
            }
        }

        return $links;
    }

    /**
     * Retourne la liste des ID vers les groupes dont l'entité est à l'écoute.
     *
     * @param string $socialClass
     * @return array:string
     */
    public function getListIsFollowerOnGroupID(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $list = array();

        // Liste tous les liens de définition des membres du groupe.
        $links = $this->getLinksOnFields(
                '',
                '',
                'l',
                $this->_id,
                '',
                $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_GROUPE_SUIVI)
        );

        // Fait un tri par pertinence sociale.
        $this->_socialInstance->arraySocialFilter($links, $socialClass);

        // Tri les objets de type groupe.
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newGroup($link->getParsed()['bl/rl/nid2']);
            if ($instance->getIsGroup('all')) {
                $list[$link->getParsed()['bl/rl/nid2']] = $link->getParsed()['bl/rl/nid2'];
            }
        }

        return $list;
    }

    /**
     * Retourne la liste des liens vers les conversations dont l'entité est à l'écoute.
     * S'appuie sur la fonction dédiée aux groupes.
     *
     * @param string $socialClass
     * @return array:Link
     */
    public function getListIsFollowerOfConversationLinks(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Liste tous les liens de définition des membres du groupe.
        $links = $this->getLinksOnFields(
                '',
                '',
                'l',
                $this->_id,
                '',
                $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_CONVERSATION_SUIVIE)
        );

        // Fait un tri par pertinence sociale.
        $this->_socialInstance->arraySocialFilter($links, $socialClass);

        // Tri les objets de type groupe.
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2'], \Nebule\Library\Cache::TYPE_CONVERSATION);
            if (!$instance->getIsConversation('all')) {
                unset($links[$i]);
            }
        }

        return $links;
    }

    /**
     * Retourne la liste des ID vers les conversations dont l'entité est à l'écoute.
     * S'appuie sur la fonction dédiée aux groupes.
     *
     * @param string $socialClass
     * @return array:string
     */
    public function getListIsFollowerOnConversationID(string $socialClass = 'myself'): array {
//        $this->_nebuleInstance->getMetrologyInstance()->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $list = array();

        // Liste tous les liens de définition des membres du groupe.
        $links = $this->getListIsFollowerOfConversationLinks($socialClass);

        // Tri les objets de type groupe.
        foreach ($links as $i => $link) {
            $instance = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2'], \Nebule\Library\Cache::TYPE_CONVERSATION);
            if ($instance->getIsConversation('all')) {
                $list[$link->getParsed()['bl/rl/nid2']] = $link->getParsed()['bl/rl/nid2'];
            }
        }

        return $list;
    }
}



abstract class HelpEntity {
    static public function echoDocumentationTitles(): void {
        ?>

        <li><a href="#oe">OE / Entité</a>
            <ul>
                <li><a href="#oea">OEA / Types d'entités</a></li>
                <li><a href="#oem">OEM / Entités Maîtresses</a></li>
                <li><a href="#oen">OEN / Nommage</a></li>
                <li><a href="#oep">OEP / Protection</a></li>
                <li><a href="#oed">OED / Dissimulation</a></li>
                <li><a href="#oel">OEL / Liens</a></li>
                <li><a href="#oec">OEC / Création</a></li>
                <li><a href="#oes">OES / Stockage</a></li>
                <li><a href="#oet">OET / Transfert</a></li>
                <li><a href="#oer">OER / Réservation</a></li>
                <li><a href="#oei">OEI / Implémentation</a>
                    <ul>
                        <li><a href="#oeio">OEIO / Implémentation des Options</a></li>
                        <li><a href="#oeia">OEIA / Implémentation des Actions</a></li>
                    </ul>
                </li>
                <li><a href="#oeo">OEO / Oubli</a></li>
            </ul>
        </li>

        <?php
    }

    static public function echoDocumentationCore(): void {
        ?>

        <?php Displays::docDispTitle(2, 'oe', 'Entité'); ?>
        <p>L’entité est un objet caractéristique. Elle dispose de :</p>
        <ul>
            <li>Une clé cryptographique publique par laquelle elle est identifiée ;</li>
            <li>Une ou plusieurs clés cryptographiques privées par lesquelles elle peut générer des liens (actions) et
                manipuler des données chiffrées (encrypted) et dissimulées (obfuscated).</li>
        </ul>
        <p>Une entité déverrouillée est appelée entité connectée. Le déverrouillage d'une entité est techniquement le
            déverrouillage de la valeur de sa clé cryptographique privée.</p>
        <p>L’indication de la fonction de prise d’empreinte (hash) ainsi que le type de biclé cryptographique sont
            impératifs. Le lien est identique à celui défini pour un objet.</p>
        <p>Plusieurs types d'algorithmes asymétriques sont supportés : RSA, DSA et EC via le backend openssl, ed25519
            via le backend sodium, ML-DSA et SLH-DSA via le backend PQC. Seuls les algorithmes capables de signer sont
            acceptés pour une entité. L'algorithme par défaut est défini par l'option
            <i>cryptoAsymmetricAlgorithm</i>.</p>
        <p>Le type mime <code>mime-type:application/x-pem-file</code> est suffisant pour indiquer que cet objet est une
            entité. <i>Des valeurs équivalentes pourront être définies ultérieurement</i>.</p>
        <p>Toutes les autres indications sont optionnelles.</p>

        <?php Displays::docDispTitle(3, 'oea', "Types d'entités"); ?>
        <p>La bibliothèque distingue plusieurs niveaux d'entités :</p>
        <ol>
            <li>Objet entité : C'est un objet auquel on donne des caractéristiques de visualisation propres à une
                entité. Cela permet de manipuler des entités comme des objets, mais avec des actions spécifiques.</li>
            <li>Entité courante : Cela désigne l'objet entité que l'on est en train d'observer.</li>
            <li>Entité serveur : C'est l'entité de l'instance du serveur sur lequel tourne le code.</li>
            <li>Entité par défaut : Lorsque l'on se connecte sur un serveur, c'est l'entité fantôme qui va être utilisée
                par défaut en place de l'entité serveur. Elle peut être changée avec l'option <i>defaultEntity</i>.</li>
            <li>Entité fantôme : Cette façon de désigner une entité permet de voir son empreinte, c'est se mettre à sa
                place en termes de point de vue. Le fantôme (ghost) est une référence à l'insufflation d'une âme dans
                une coquille vide pour lui donner vie. Cependant, ce n'est pas encore une entité connectée.</li>
            <li>Entité connectée : Depuis une entité fantôme, lorsque l'on déverrouille la valeur de sa clé
                cryptographique privée, généralement avec un mot de passe, on permet à cette entité de générer des liens
                et manipuler des données chiffrées et dissimulées.</li>
            <li>Entité maîtresse : C'est une entité spéciale, dite autorité globale ou locale, avec des rôles importants
                prédéfinis par la bibliothèque.</li>
        </ol>

        <?php Displays::docDispTitle(3, 'oem', 'Entités Maîtresses'); ?>
        <p>La bibliothèque utilise actuellement plusieurs entités spéciales, dites autorités maîtresses, avec des rôles
            prédéfinis :</p>
        <ol>
            <li>Maître du tout. L'instance actuelle s'appelle
                <a href="<?php echo References::PUPPETMASTER_URL; ?>">
                    <?php echo \Nebule\Library\References::PUPPETMASTER_NAME; ?></a>.
                Voir <a href="#cam">CAM</a>.</li>
            <li>Maître de la sécurité. L'instance actuelle s'appelle
                <a href="<?php echo References::SECURITY_MASTER_URL; ?>">
                    <?php echo \Nebule\Library\References::SECURITY_MASTER_NAME; ?></a>.
                Voir <a href="#cams">CAMS</a>.</li>
            <li>Maître du code. L'instance actuelle s'appelle
                <a href="<?php echo References::CODE_MASTER_URL; ?>">
                    <?php echo \Nebule\Library\References::CODE_MASTER_NAME; ?></a>.
                Voir <a href="#camc">CAMC</a>.</li>
            <li>Maître de l'annuaire. L'instance actuelle s'appelle
                <a href="<?php echo References::DIRECTORY_MASTER_URL; ?>">
                    <?php echo \Nebule\Library\References::DIRECTORY_MASTER_NAME; ?></a>.
                Voir <a href="#cama">CAMA</a>.</li>
            <li>Maître du temps. L'instance actuelle s'appelle
                <a href="<?php echo References::TIME_MASTER_URL; ?>">
                    <?php echo \Nebule\Library\References::TIME_MASTER_NAME; ?></a>.
                Voir <a href="#camt">CAMT</a>.</li>
        </ol>
        <p>Pour chaque catégorie, il peut y avoir plusieurs entités concurrentes reconnues simultanément. Actuellement
            seul un maître du tout est géré à la fois.</p>
        <p>Il est possible de déléguer des droits supplémentaires à des entités locales. L'entité serveur peut devenir
            autorité locale avec l'option <i>permitServerEntityAsAuthority</i>. L'entité par défaut peut devenir
            autorité locale avec l'option <i>permitDefaultEntityAsAuthority</i>.</p>

        <?php Displays::docDispTitle(3, 'oen', 'Nommage'); ?>
        <p>Le nommage à l’affichage du nom des entités repose sur plusieurs propriétés :</p>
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
        <p>Par convention, voici le nommage des entités :</p>
        <p><code>préfixe prénom "surnom" nom suffixe</code></p>

        <?php Displays::docDispTitle(3, 'oep', 'Protection'); ?>
        <p>La protection d'une entité n'est pas supportée.</p>
        <p>Cependant, à l'avenir, il serait possible d'avoir une entité fille protégée par une entité principale. Dans
            ce cas l'entité fille ne pourrait être manipulée qu'une fois l'entité principale déverrouillée.</p>

        <?php Displays::docDispTitle(3, 'oed', 'Dissimulation'); ?>
        <p>La dissimulation de liens n'est pas supportée.</p>

        <?php Displays::docDispTitle(3, 'oel', 'Liens'); ?>
        <p>Les liens spécifiques aux entités sont :</p>
        <ul>
            <li>Lien de type <code>l</code> : empreinte de la clé publique, empreinte de
                ‘<?php echo References::REFERENCE_OBJECT_ENTITY; ?>’, empreinte de
                ‘<?php echo References::REFERENCE_NEBULE_OBJET_TYPE; ?>’. Définit l'objet clé publique comme
                entité ;</li>
            <li>Lien de type <code>l</code> : empreinte de la clé publique, objet contenant le nom canonique de
                l'algorithme cryptographique (ex : <code>rsa.2048</code>), empreinte de
                ‘<?php echo References::REFERENCE_NEBULE_OBJET_ENTITE_ALGORITHME; ?>’. Définit l'algorithme de la
                clé de l'entité ;</li>
            <li>Lien de type <code>l</code> : empreinte de la clé privée, empreinte de
                ‘<?php echo References::REFERENCE_OBJECT_ENTITY; ?>’, empreinte de
                ‘<?php echo References::REFERENCE_NEBULE_OBJET_TYPE; ?>’. Définit l'objet clé privée comme objet
                entité ;</li>
            <li>Lien de type <code>f</code> : empreinte de la clé publique, empreinte de la clé privée, empreinte de
                ‘<?php echo References::REFERENCE_PRIVATE_KEY; ?>’. Relie la clé privée à l'entité ;</li>
            <li>Liens de type <code>l</code> vers les références de nommage (<code>nebule/objet/nom</code>,
                <code>nebule/objet/prenom</code>, <code>nebule/objet/surnom</code>, <code>nebule/objet/prefix</code>,
                <code>nebule/objet/suffix</code>) : propriétés de nommage de l'entité ;</li>
            <li>Lien de type <code>l</code> vers la référence
                ‘<?php echo References::REFERENCE_NEBULE_OBJET_ENTITE_TYPE; ?>’ : type de l'entité (humain ou
                robot).</li>
        </ul>
        <p>Au changement du mot de passe de la clé privée, un lien de type <code>x</code> supprime l'ancienne clé
            privée et un lien de type <code>u</code> relie l'ancienne clé privée à la nouvelle.</p>
        <p>Des liens de type <code>f</code> vers la référence
            ‘<?php echo References::REFERENCE_NEBULE_OBJET_ENTITE_AUTORITE_LOCALE; ?>’, signés par l'entité serveur,
            désignent des autorités locales secondaires. Des liens de type <code>f</code> vers la référence
            ‘<?php echo References::REFERENCE_NEBULE_OBJET_ENTITE_RECOUVREMENT; ?>’, signés par l'entité serveur,
            désignent des entités de recouvrement.</p>

        <?php Displays::docDispTitle(3, 'oec', 'Création'); ?>
        <p>La première étape consiste en la génération d’une biclé (public/privé) cryptographique. L’algorithme peut
            être RSA, DSA, EC, ed25519 ou ML-DSA / SLH-DSA ; seuls les algorithmes capables de signer sont
            acceptés.</p>
        <p>On extrait la clé publique de la biclé. Le calcul de l’empreinte cryptographique de la clé publique donne
            l’identifiant de l’entité. On écrit dans les objets (o/*) l’objet avec comme contenu la clé publique et
            comme id son empreinte cryptographique.</p>
        <p>On extrait la clé privée de la biclé. Il est fortement conseillé lors de l’extraction de protéger tout de
            suite la clé privée avec un mot de passe. On écrit dans les objets (o/*) l’objet avec comme contenu la clé
            privée et comme id son empreinte cryptographique (différente de celle de la clé publique).</p>
        <p>À partir de maintenant, la biclé n’est plus nécessaire. Il faut le supprimer avec un effacement
            sécurisé.</p>
        <p>Pour que l’objet soit reconnu comme entité, il faut créer les liens correspondants.</p>
        <ul>
            <li>Lien 1 :
                <ul>
                    <li>Lien de type <code>l</code></li>
                    <li>Identifiant de la clé <span style="font-weight:bold;">publique</span></li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_OBJECT_ENTITY; ?>’</li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_NEBULE_OBJET_TYPE; ?>’</li>
                </ul>
            </li>
            <li>Lien 2 :
                <ul>
                    <li>Lien de type <code>l</code></li>
                    <li>Identifiant de la clé <span style="font-weight:bold;">privée</span></li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_OBJECT_ENTITY; ?>’</li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_NEBULE_OBJET_TYPE; ?>’</li>
                </ul>
            </li>
            <li>Lien 3 :
                <ul>
                    <li>Lien de type <code>f</code> ;</li>
                    <li>Identifiant de la clé <span style="font-weight:bold;">privée</span></li>
                    <li>Identifiant de la clé <span style="font-weight:bold;">publique</span></li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_PRIVATE_KEY; ?>’.</li>
                </ul>
            </li>
            <li>Lien 4 :
                <ul>
                    <li>Lien de type <code>l</code> ;</li>
                    <li>Identifiant de la clé <span style="font-weight:bold;">publique</span></li>
                    <li>Objet contenant le nom canonique de l’algorithme cryptographique (ex :
                        <code>rsa.2048</code>)</li>
                    <li>Empreinte de ‘<?php echo References::REFERENCE_NEBULE_OBJET_ENTITE_ALGORITHME; ?>’.</li>
                </ul>
            </li>
        </ul>
        <p>C’est le minimum vital pour une entité. Ensuite, d’autres propriétés peuvent être ajoutées à l’entité (id clé
            publique) comme son nom, son type, ses localisations, etc…</p>
        <p>Si le mot de passe de la clé privée est défini par l’utilisateur demandeur de la nouvelle entité, il faut
            supprimer ce mot de passe avec un effacement sécurisé.</p>
        <p>Si le mot de passe de la clé privée a été généré, donc que la nouvelle entité est esclave d’une entité
            maître, le mot de passe doit être stocké dans un objet chiffré pour l’entité maître. Et il faut générer un
            lien reliant l’objet de mot de passe à la clé privée de la nouvelle entité.</p>

        <?php Displays::docDispTitle(3, 'oes', 'Stockage'); ?>
        <p>Voir <a href="#oos">OOS</a>, pas de particularité de stockage.</p>

        <?php Displays::docDispTitle(3, 'oet', 'Transfert'); ?>
        <p>Une entité se compose de sa clé publique et de ses liens : son transfert est celui des objets et
            des liens. La clé publique est un objet comme un autre (cf <a href="#oot">OOT</a>), et les liens
            de l’entité suivent le mécanisme des liens (cf <a href="#ls">LS</a> et <a href="#bt">BT</a>) ;
            l’empreinte de la clé publique suffit à reconnaître l’entité au bout du transfert.</p>
        <p>La clé privée, elle, n’est jamais transférée : elle reste portée par son détenteur, qui la
            présente localement à l’instance pour déverrouiller l’entité. Une instance qui découvre une
            entité ne reçoit que sa partie publique.</p>
        <p>A faire : les actions dédiées à la synchronisation d’entité, <code>action_entity_synchro</code>
            et <code>action_entity_synchro_new</code> (<code>754_actions_entities.php</code>), sont
            désactivées en attente de refactoring — le transfert passe aujourd’hui par la synchronisation
            générique des objets et des liens.</p>

        <?php Displays::docDispTitle(3, 'oer', 'Réservation'); ?>
        <p>Les objets réservés spécifiquement pour les entités :</p>
        <ul>
            <li><code>nebule/objet/entite</code> : le type d’entité ;</li>
            <li><code>nebule/objet/entite/type</code> : la propriété de type (humain ou robot) ;</li>
            <li><code>nebule/objet/entite/algorithme</code> : la propriété d’algorithme cryptographique
                de la clé ;</li>
            <li><code>nebule/objet/localisation</code> : l’adresse d’une instance où joindre
                l’entité ;</li>
            <li><code>nebule/objet/entite/subordination</code> : la désignation d’une entité
                subordonnée à une entité pilote (cf <a href="#ccos">CCOS</a>) ;</li>
            <li><code>nebule/objet/entite/suivi</code> et ses déclinaisons (<code>seconde</code>,
                <code>minute</code>, <code>heure</code>, <code>jour</code>, <code>semaine</code>,
                <code>mois</code>, <code>annee</code>) : les périodes de suivi ;</li>
            <li><code>nebule/objet/entite/maitre</code> et ses déclinaisons (<code>securite</code>,
                <code>code</code>, <code>annuaire</code>, <code>temps</code>) : les entités maîtresses
                (cf <a href="#oem">OEM</a>) ;</li>
            <li><code>nebule/objet/entite/autorite/locale</code> : les autorités locales secondaires ;</li>
            <li><code>nebule/objet/entite/recouvrement</code> : les entités de recouvrement ;</li>
            <li><code>nebule/objet/entite/prive</code> : la propriété de lien de clé privée ;</li>
            <li><code>application/x-pem-file</code> : le type MIME de l’objet clé.</li>
        </ul>
        <p>Ne sont pas des objets réservés, mais participent à la reconnaissance des entités : l’entête
            <code>-----BEGIN PUBLIC KEY-----</code> qui débute les clés publiques, et le fichier local
            <code>e</code> à la racine de l’instance, qui porte l’ID de l’entité locale du serveur.</p>

        <?php Displays::docDispTitle(3, 'oei', 'Implémentation'); ?>

        <?php Displays::docDispTitle(4, 'oeio', 'Implémentation des Options'); ?>
        <p>Les options spécifiques aux entités :</p>
        <ul>
            <li><code>permitWriteEntity</code> : permet toute écriture liée aux entités. Activée par défaut ;</li>
            <li><code>permitAuthenticateEntity</code> : permet aux entités de s'authentifier sur l'instance du
                serveur, c'est-à-dire de déverrouiller leur clé privée avec un mot de passe. Activée par défaut ;</li>
            <li><code>permitPublicCreateEntity</code> : permet à quiconque de créer une nouvelle entité, sans
                qu'une entité soit déverrouillée. Désactivée par défaut ;</li>
            <li><code>permitServerEntityAsAuthority</code> : déclare l'entité serveur de l'instance comme autorité
                locale. Désactivée par défaut ;</li>
            <li><code>permitDefaultEntityAsAuthority</code> : déclare l'entité par défaut comme autorité locale.
                Désactivée par défaut ;</li>
            <li><code>permitLocalSecondaryAuthorities</code> : permet de désigner des autorités locales
                secondaires par des liens signés par l'entité serveur ou l'entité par défaut. Activée par défaut
                ;</li>
            <li><code>permitRecoveryEntities</code> : active le mécanisme de recouvrement. Les entités de
                recouvrement locales sont listées et les nouvelles protections d'objets sont automatiquement
                partagées avec elles. Désactivée par défaut ;</li>
            <li><code>permitServerEntityAsRecovery</code> : déclare l'entité serveur de l'instance comme entité de
                recouvrement. Désactivée par défaut ;</li>
            <li><code>permitDefaultEntityAsRecovery</code> : déclare l'entité par défaut comme entité de
                recouvrement. Désactivée par défaut ;</li>
            <li><code>permitRecoveryRemoveEntity</code> : permet à une entité de retirer le partage de la
                protection de ses objets avec une entité de recouvrement. Désactivée par défaut.</li>
        </ul>
        <p>Les options qui ont une influence sur les entités :</p>
        <ul>
            <li><code>defaultEntity</code> : définit l'entité par défaut utilisée en place de l'entité serveur à
                la connexion ;</li>
            <li><code>cryptoAsymmetricAlgorithm</code> : définit l'algorithme cryptographique par défaut des clés
                des entités ;</li>
            <li><code>permitWrite</code>, <code>permitWriteObject</code>, <code>permitWriteLink</code> : via les
                options groupées <code>GroupCreateEntity</code>, <code>GroupCreateEntityAction</code>,
                <code>GroupSynchronizeEntity</code> et <code>GroupSynchronizeNewEntity</code>, conditionnent la
                création et la synchronisation des entités ;</li>
            <li><code>permitObfuscatedLink</code> : conditionne la dissimulation des liens à la création d'une
                entité.</li>
        </ul>

        <?php Displays::docDispTitle(4, 'oeia', 'Implémentation des Actions'); ?>
        <p>Dans les actions, on retrouve les chaînes :</p>
        <ul>
            <li><code>action_entity_create</code> : crée une nouvelle entité. Nécessite l'option groupée
                <code>GroupCreateEntityAction</code> et un token valide, plus l'option
                <code>permitPublicCreateEntity</code> si aucune entité n'est déverrouillée ;</li>
            <li><code>action_entity_create_prefix</code>, <code>action_entity_create_suffix</code>,
                <code>action_entity_create_firstname</code>, <code>action_entity_create_nickname</code>,
                <code>action_entity_create_name</code> : portent les éléments du nom de l'entité à créer ;</li>
            <li><code>action_entity_create_pwd1</code> et <code>action_entity_create_pwd2</code> : portent le mot
                de passe de la clé privée de l'entité à créer ;</li>
            <li><code>action_entity_create_algo</code> : porte l'algorithme cryptographique des clés ;</li>
            <li><code>action_entity_create_type</code> : porte le type de l'entité à créer (humain ou robot) ;</li>
            <li><code>action_entity_create_autonomy</code> : porte le choix d'indépendance de l'entité à créer.
                Affichée par le module <i>entities</i>, non encore traitée par la bibliothèque ;</li>
            <li><code>action_entity_create_obf</code> : demande la dissimulation des liens de l'entité à créer,
                si l'option <code>permitObfuscatedLink</code> est active ;</li>
            <li><code>action_entity_create_location</code> : porte la localisation de l'entité à créer,
                signée par elle-même à sa création (cf <a href="#oll">OLL</a>) ;</li>
            <li><code>action_entity_change_name</code>, <code>action_entity_change_prefix</code>,
                <code>action_entity_change_suffix</code>, <code>action_entity_change_firstname</code>,
                <code>action_entity_change_nickname</code> : changent les propriétés de nommage de l'entité en
                cours. Nécessitent l'option groupée <code>GroupCreateLink</code> ;</li>
            <li><code>action_entity_change_pwd</code>, <code>action_entity_change_pwd1</code>,
                <code>action_entity_change_pwd2</code> : changent le mot de passe de la clé privée de l'entité
                connectée. Nécessitent l'option groupée <code>GroupCreateEntityAction</code> ;</li>
            <li><code>action_entity_del_name</code>, <code>action_entity_del_prefix</code>,
                <code>action_entity_del_suffix</code>, <code>action_entity_del_firstname</code>,
                <code>action_entity_del_nickname</code> : suppriment les propriétés de nommage de l'entité en
                cours. Nécessitent l'option groupée <code>GroupCreateLink</code> ;</li>
            <li><code>action_entity_add_location</code> : ajoute une localisation à l'entité en cours
                (cf <a href="#oll">OLL</a>). Nécessite l'option groupée <code>GroupCreateObject</code> ;</li>
            <li><code>action_entity_del_location</code> : supprime une localisation de l'entité en cours,
                portée par l'empreinte de l'objet adresse, par un lien de révocation <code>x</code>.
                Nécessite l'option groupée <code>GroupDeleteObject</code> ;</li>
            <li><code>action_entity_synchro</code> : synchronise une entité. Fonction désactivée en attente de
                refactoring ;</li>
            <li><code>action_entity_synchro_new</code> : synchronise une nouvelle entité depuis une URL.
                Nécessite l'option groupée <code>GroupSynchronizeNewEntity</code>. Fonction désactivée en attente
                de refactoring.</li>
        </ul>
        <p>Le déverrouillage d'une entité (authentification) ne passe pas par une action : il utilise la requête de
            mot de passe du module d'affichage, sous le contrôle de l'option
            <code>permitAuthenticateEntity</code>.</p>

        <?php Displays::docDispTitle(3, 'oeo', 'Oubli'); ?>
        <p>L'oubli volontaire de certains liens et objets n'est encore ni théorisé ni implémenté, mais deviendra
            indispensable lorsque l'espace viendra à manquer (cf <a href="#cn">CN</a>).</p>

        <?php
    }
}
