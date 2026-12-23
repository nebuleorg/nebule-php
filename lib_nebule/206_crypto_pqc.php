<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Backend cryptographique post-quantique (PQC) : ML-DSA et SLH-DSA.
 *
 * Deux familles de drivers sont sondées à l'initialisation :
 *   - 'cli' : le binaire openssl (>= 3.5) fait les opérations, appelé par
 *     proc_open. C'est le chemin fonctionnel d'aujourd'hui : l'extension
 *     PHP openssl n'expose pas les PQC, mais la bibliothèque système les
 *     connaît. Les performances sont dégradées (un processus par opération,
 *     fichiers temporaires) : à réserver aux usages peu fréquents tant
 *     qu'aucune extension PHP n'expose les fonctions.
 *   - 'func' : des fonctions PHP au style de l'API sodium (future extension
 *     libsodium, bindings dédiés). Le driver 'func' est préféré au 'cli'
 *     quand les deux existent : du code en processus est plus rapide et
 *     plus sûr.
 *
 * Si aucune capacité PQC n'est détectée, l'initialisation lève une
 * exception : la façade journalise un avertissement et poursuit le
 * chargement sans ce backend. Le registre reste alors inchangé.
 *
 * Noms canoniques au sens du registre, aussi utilisés dans les liens
 * d'algo des nœuds de clé :
 *   - ML-DSA (FIPS 204) : mldsa.44, mldsa.65, mldsa.87 ;
 *   - SLH-DSA (FIPS 205) : slhdsa.sha2.128s ... slhdsa.shake.256f.
 *
 * Formats des clés :
 *   - clé publique : 'pqc1.<algo>.pub.<matériau>' où le matériau est le
 *     base64 d'un PEM (driver cli) ou l'hexadécimal de la clé brute
 *     (driver func). Un PEM nu reste accepté à la lecture, comme une
 *     clé publique hexadécimale brute ;
 *   - clé privée : chaîne auto-descriptive
 *     'pqc1.<algo>.<mode>.<material>' où mode vaut :
 *       'pem'     (driver cli) : base64 d'un PEM en clair ;
 *       'pemenc'  (driver cli) : base64 d'un PEM chiffré par mot de passe
 *                 par openssl lui-même (PBES2, aes-256-cbc) ;
 *       'raw'     (driver func) : hexa du secret en clair ;
 *       'wrapped' (driver func) : hexa de l'enveloppe sel pwhash 16 octets
 *                 || nonce secretbox 24 octets || texte chiffré.
 *     L'algo porté par la clé dispense de deviner l'algorithme à partir
 *     de la seule taille du secret.
 *
 * Sécurité des appels CLI : le mot de passe passe au processus fils par
 * variable d'environnement (jamais en ligne de commande, visible de ps),
 * les données transitent par des fichiers temporaires créus en 0600 et
 * effacés après usage, et aucun appel n'interpète de shell.
 *
 * Les algorithmes PQC sont de signature seule : hash, chiffrement
 * symétrique et chiffrement asymétrique rendent un résultat vide.
 *
 * ---------------------------------------------------------------------------
 * GUIDE D'IMPLÉMENTATION DES PQC (pour plus tard)
 * ---------------------------------------------------------------------------
 * Quand une extension expose enfin ML-DSA ou SLH-DSA en processus, tout se
 * joue dans la table PROBE_ALGORITHMS (driver 'func') :
 *
 * 1. L'extension suit l'API sodium (libsodium future, bindings au style
 *    sodium_crypto_sign_*) :
 *    - ajouter la ligne de l'algorithme dans PROBE_ALGORITHMS avec les noms
 *      exacts des 5 fonctions ;
 *    - rien d'autre à faire. Le driver 'func' prend la priorité sur 'cli',
 *      le registre, la façade, la vue de création d'entité et le lien
 *      d'algo suivent sans modification.
 *
 * 2. L'extension suit une autre API :
 *    - écrire dans ce fichier des fonctions privées d'adaptation qui
 *      reproduisent le contrat des 5 fonctions, et les référencer dans
 *      PROBE_ALGORITHMS ;
 *    - le driver 'cli' actuel montre la marche à suivre avec une API
 *      non sodium (voir _cliSign, _cliVerify, _cliNewKeys...).
 *
 * Règles de nommage canonique :
 *   - minuscules, segments alphanumériques de 2 à 12 caractères séparés par
 *     des points, compatibles des contraintes NID (501) ;
 *   - le nom doit rester stable : il est écrit dans les liens d'algo des
 *     nœuds de clé et dans les clés privées 'pqc1.<algo>...'.
 *
 * Limites du format des liens (501) à connaître :
 *   - la taille hexadécimale de la signature est plafonnée par
 *     NID_MAX_SIG_SIZE (102400) et LINK_MAX_RS_SIZE (102400) : tous les
 *     algorithmes déclarés peuvent signer des liens, y compris
 *     slhdsa.256f (99712) ;
 *   - la génération et la vérification autonomes marchent pour tous les
 *     algorithmes déclarés.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class CryptoPqc extends Functions implements CryptoBackendInterface
{
    public const array SESSION_SAVED_VARS = array();

    public const string TYPE = 'Pqc';

    // Préfixe des clés privées PQC.
    public const string KEY_PREFIX = 'pqc1.';

    // Modes de clé privée, driver cli : PEM clair ou PEM chiffré.
    public const string KEY_MODE_PEM = 'pem';
    public const string KEY_MODE_PEMENC = 'pemenc';

    // Modes de clé privée, driver func : hexa brut ou enveloppe chiffrée.
    public const string KEY_MODE_RAW = 'raw';
    public const string KEY_MODE_WRAPPED = 'wrapped';

    // Mode de clé publique : base64 d'un PEM (driver cli) ou hexa de la clé
    // brute (driver func). Le mode distingue publique et privée dans le
    // marqueur 'pqc1.', comme le mode 'pub' le fait pour 'sod1.'.
    public const string KEY_MODE_PUB = 'pub';

    // Driver cli : binaire, version minimale et paramètres.
    public const string CLI_BINARY = 'openssl';
    public const string CLI_MIN_VERSION = '3.5';
    public const string CLI_PEM_CIPHER = 'aes-256-cbc';
    public const string CLI_ENV_PASSWORD = 'NEBULE_PQC_PASS';
    public const string CLI_ENV_OLD_PASSWORD = 'NEBULE_PQC_OLDPASS';
    public const string CLI_ENV_NEW_PASSWORD = 'NEBULE_PQC_NEWPASS';
    public const int CLI_TIMEOUT = 30;

    /**
     * Noms des algorithmes auprès du CLI openssl, indexés par nom canonique.
     * Un algorithme n'est déclaré via le driver cli que si le binaire
     * l'expose (openssl list -signature-algorithms).
     */
    public const array CLI_ALGORITHMS = array(
        'mldsa.44' => 'ML-DSA-44',
        'mldsa.65' => 'ML-DSA-65',
        'mldsa.87' => 'ML-DSA-87',
        'slhdsa.sha2.128s' => 'SLH-DSA-SHA2-128s',
        'slhdsa.sha2.128f' => 'SLH-DSA-SHA2-128f',
        'slhdsa.sha2.192s' => 'SLH-DSA-SHA2-192s',
        'slhdsa.sha2.192f' => 'SLH-DSA-SHA2-192f',
        'slhdsa.sha2.256s' => 'SLH-DSA-SHA2-256s',
        'slhdsa.sha2.256f' => 'SLH-DSA-SHA2-256f',
        'slhdsa.shake.128s' => 'SLH-DSA-SHAKE-128s',
        'slhdsa.shake.128f' => 'SLH-DSA-SHAKE-128f',
        'slhdsa.shake.192s' => 'SLH-DSA-SHAKE-192s',
        'slhdsa.shake.192f' => 'SLH-DSA-SHAKE-192f',
        'slhdsa.shake.256s' => 'SLH-DSA-SHAKE-256s',
        'slhdsa.shake.256f' => 'SLH-DSA-SHAKE-256f',
    );

    /**
     * Jeux de fonctions sondés pour le driver func, au style de l'API sodium :
     *   keypair() : string ;
     *   publickey($keyPair) : string ;
     *   secretkey($keyPair) : string ;
     *   detached($data, $secretKey) : string ;
     *   verify_detached($signature, $data, $publicKey) : bool.
     * Un algorithme n'est déclaré via ce driver que si toutes ses fonctions
     * existent. C'est ici qu'il faut ajouter les fonctions d'une
     * implémentation PQC en processus à venir.
     */
    public const array PROBE_ALGORITHMS = array(
        'mldsa.44' => array(
            'keypair' => 'sodium_crypto_sign_mldsa44_keypair',
            'public' => 'sodium_crypto_sign_mldsa44_publickey',
            'secret' => 'sodium_crypto_sign_mldsa44_secretkey',
            'sign' => 'sodium_crypto_sign_mldsa44_detached',
            'verify' => 'sodium_crypto_sign_mldsa44_verify_detached',
        ),
        'mldsa.65' => array(
            'keypair' => 'sodium_crypto_sign_mldsa65_keypair',
            'public' => 'sodium_crypto_sign_mldsa65_publickey',
            'secret' => 'sodium_crypto_sign_mldsa65_secretkey',
            'sign' => 'sodium_crypto_sign_mldsa65_detached',
            'verify' => 'sodium_crypto_sign_mldsa65_verify_detached',
        ),
        'mldsa.87' => array(
            'keypair' => 'sodium_crypto_sign_mldsa87_keypair',
            'public' => 'sodium_crypto_sign_mldsa87_publickey',
            'secret' => 'sodium_crypto_sign_mldsa87_secretkey',
            'sign' => 'sodium_crypto_sign_mldsa87_detached',
            'verify' => 'sodium_crypto_sign_mldsa87_verify_detached',
        ),
        'slhdsa.sha2.128s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_128s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_128s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_128s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_128s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_128s_verify_detached',
        ),
        'slhdsa.sha2.128f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_128f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_128f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_128f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_128f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_128f_verify_detached',
        ),
        'slhdsa.sha2.192s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_192s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_192s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_192s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_192s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_192s_verify_detached',
        ),
        'slhdsa.sha2.192f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_192f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_192f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_192f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_192f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_192f_verify_detached',
        ),
        'slhdsa.sha2.256s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_256s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_256s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_256s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_256s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_256s_verify_detached',
        ),
        'slhdsa.sha2.256f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_sha2_256f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_sha2_256f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_sha2_256f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_sha2_256f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_sha2_256f_verify_detached',
        ),
        'slhdsa.shake.128s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_128s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_128s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_128s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_128s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_128s_verify_detached',
        ),
        'slhdsa.shake.128f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_128f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_128f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_128f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_128f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_128f_verify_detached',
        ),
        'slhdsa.shake.192s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_192s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_192s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_192s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_192s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_192s_verify_detached',
        ),
        'slhdsa.shake.192f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_192f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_192f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_192f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_192f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_192f_verify_detached',
        ),
        'slhdsa.shake.256s' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_256s_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_256s_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_256s_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_256s_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_256s_verify_detached',
        ),
        'slhdsa.shake.256f' => array(
            'keypair' => 'sodium_crypto_sign_slhdsa_shake_256f_keypair',
            'public' => 'sodium_crypto_sign_slhdsa_shake_256f_publickey',
            'secret' => 'sodium_crypto_sign_slhdsa_shake_256f_secretkey',
            'sign' => 'sodium_crypto_sign_slhdsa_shake_256f_detached',
            'verify' => 'sodium_crypto_sign_slhdsa_shake_256f_verify_detached',
        ),
    );

    // Algorithmes disponibles : nom canonique => descripteur du driver.
    // Descripteur : 'driver' => 'func'|'cli', 'functions' => array (func),
    // 'cli' => nom openssl (cli).
    private array $_probeAlgorithms = array();

    // Le driver cli est utilisable (binaire présent, version suffisante).
    private bool $_cliAvailable = false;

    protected function _initialisation(): void {
        $this->_probeAlgorithms = array();
        $this->_cliAvailable = false;

        // Le driver func est préféré : du code en processus est plus rapide
        // et plus sûr. Le driver cli ne complète que les manques.
        $this->_probeFunctionAlgorithms();
        $this->_probeCliAlgorithms();

        if ($this->_probeAlgorithms === array()) {
            // Aucune capacité PQC sur cet hôte : la façade ignore ce backend.
            throw new \RuntimeException('No PQC algorithm available');
        }
    }

    private function _probeFunctionAlgorithms(): void {
        foreach (self::PROBE_ALGORITHMS as $algo => $functions) {
            $present = true;
            foreach ($functions as $function) {
                if (!\function_exists($function)) {
                    $present = false;
                    break;
                }
            }
            if ($present) {
                $this->_probeAlgorithms[$algo] = array(
                    'driver' => 'func',
                    'functions' => $functions,
                );
            }
        }
    }

    private function _probeCliAlgorithms(): void {
        if (!\function_exists('proc_open')) {
            $this->_metrologyInstance->addLog('proc_open unavailable, PQC cli driver skipped', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '5f1e2a01');
            return;
        }

        $version = $this->_cliVersion();
        if ($version === ''
            || version_compare($version, self::CLI_MIN_VERSION) < 0) {
            $this->_metrologyInstance->addLog('openssl cli ' . ($version !== '' ? $version : 'absent') . ' too old for PQC', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '5f1e2a02');
            return;
        }

        $list = $this->_cliSignatureAlgorithms();
        if ($list === '') {
            $this->_metrologyInstance->addLog('openssl cli does not list signature algorithms', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '5f1e2a03');
            return;
        }

        $this->_cliAvailable = true;
        $added = 0;
        foreach (self::CLI_ALGORITHMS as $algo => $cliName) {
            if (!isset($this->_probeAlgorithms[$algo])
                && str_contains($list, $cliName)) {
                $this->_probeAlgorithms[$algo] = array(
                    'driver' => 'cli',
                    'cli' => $cliName,
                );
                $added++;
            }
        }
        if ($added > 0) {
            $this->_metrologyInstance->addLog('PQC cli driver: ' . $added . ' algorithms via openssl ' . $version, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '5f1e2a04');
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkFunction()
     *
     * Les algorithmes PQC sont de signature seule. Pas d'auto-test
     * asymétrique au chargement : la génération de clés PQC est trop
     * coûteuse, et le driver cli un appel de processus.
     */
    public function checkFunction(string $algo, int $type): bool {
        return match ($type) {
            Crypto::TYPE_ASYMMETRIC => $this->_checkAsymmetricAlgorithm($algo),
            default => false,
        };
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkValidAlgorithm()
     */
    public function checkValidAlgorithm(string $algo, int $type): bool {
        return match ($type) {
            Crypto::TYPE_ASYMMETRIC => $this->_checkAsymmetricAlgorithm($algo),
            default => false,
        };
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::getAlgorithmList()
     */
    public function getAlgorithmList(int $type): array {
        return match ($type) {
            Crypto::TYPE_ASYMMETRIC => array_keys($this->_probeAlgorithms),
            default => array(),
        };
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::getAlgorithmUsage()
     */
    public function getAlgorithmUsage(string $algo): string {
        // ML-DSA et SLH-DSA sont des algorithmes de signature.
        if (isset($this->_probeAlgorithms[$algo])) {
            return Crypto::USAGE_SIGN;
        }
        return '';
    }

    private function _checkAsymmetricAlgorithm(string $algo): bool {
        return isset($this->_probeAlgorithms[$algo]);
    }

    // --------------------------------------------------------------------------------
    // Random generation

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::getRandom()
     */
    public function getRandom(int $size = 32, int $quality = Crypto::RANDOM_PSEUDO): string {
        if ($size <= 0) {
            $this->_metrologyInstance->addLog(
                'Invalid size for random generation: ' . $size,
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0a01'
            );
            return '';
        }

        try {
            return \random_bytes($size);
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in random generation: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0a02'
            );
            return '';
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::getEntropy()
     */
    public function getEntropy(string &$data): float {
        return CryptoSoftware::getEntropyStatic($data);
    }

    // --------------------------------------------------------------------------------
    // Unsupported operations

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::hash()
     *
     * Le backend PQC ne porte pas d'algorithme de hash.
     */
    public function hash(string $data, string $algo = ''): string {
        $this->_metrologyInstance->addLog(
            'Hash is not supported by PQC backend: ' . $algo,
            Metrology::LOG_LEVEL_ERROR,
            __METHOD__,
            '5f1e0b01'
        );
        return '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::encrypt()
     *
     * Le backend PQC ne porte pas d'algorithme de chiffrement symétrique.
     */
    public function encrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string {
        $this->_metrologyInstance->addLog(
            'Symmetric encryption is not supported by PQC backend: ' . $algo,
            Metrology::LOG_LEVEL_ERROR,
            __METHOD__,
            '5f1e0b02'
        );
        return '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::decrypt()
     *
     * Le backend PQC ne porte pas d'algorithme de chiffrement symétrique.
     */
    public function decrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string {
        $this->_metrologyInstance->addLog(
            'Symmetric decryption is not supported by PQC backend: ' . $algo,
            Metrology::LOG_LEVEL_ERROR,
            __METHOD__,
            '5f1e0b03'
        );
        return '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::encryptTo()
     *
     * Les algorithmes PQC sont de signature seule.
     */
    public function encryptTo(string $data, ?string $publicKey): string {
        $this->_metrologyInstance->addLog(
            'Asymmetric encryption is not supported by PQC backend',
            Metrology::LOG_LEVEL_ERROR,
            __METHOD__,
            '5f1e0b04'
        );
        return '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::decryptTo()
     *
     * Les algorithmes PQC sont de signature seule.
     */
    public function decryptTo(string $code, ?string $privateKey, ?string $password): string {
        $this->_metrologyInstance->addLog(
            'Asymmetric decryption is not supported by PQC backend',
            Metrology::LOG_LEVEL_ERROR,
            __METHOD__,
            '5f1e0b05'
        );
        return '';
    }

    // --------------------------------------------------------------------------------
    // Private key parsing

    /**
     * Décode une clé privée PQC 'pqc1.<algo>.<mode>.<material>'.
     * Le mode et le material se prennent depuis la fin : l'algo porte
     * lui-même des points ('mldsa.65', 'slhdsa.sha2.128s').
     *
     * @return array|false algo, mode et material décodé, ou false si mal formée
     */
    private function _parsePrivateKey(string $privateKey): array|false {
        if (!str_starts_with($privateKey, self::KEY_PREFIX)) {
            return false;
        }
        $parts = explode('.', $privateKey);
        if (count($parts) < 4) {
            return false;
        }
        $material = (string)array_pop($parts);
        $mode = (string)array_pop($parts);
        array_shift($parts);
        $algo = implode('.', $parts);
        if ($algo === ''
            || !isset($this->_probeAlgorithms[$algo])) {
            return false;
        }

        switch ($mode) {
            case self::KEY_MODE_PEM:
            case self::KEY_MODE_PEMENC:
                $material = \base64_decode($material, true);
                break;
            case self::KEY_MODE_RAW:
            case self::KEY_MODE_WRAPPED:
                if (!ctype_xdigit($material)) {
                    return false;
                }
                $material = \hex2bin($material);
                break;
            default:
                return false;
        }
        if ($material === false || $material === '') {
            return false;
        }
        return array(
            'algo' => $algo,
            'mode' => $mode,
            'material' => $material,
        );
    }

    /**
     * Décode une clé publique PQC 'pqc1.<algo>.pub.<matériau>'.
     * L'algo et le mode se prennent depuis la fin : l'algo porte lui-même
     * des points ('mldsa.65', 'slhdsa.sha2.192s'). Le matériau est le
     * base64 d'un PEM (driver cli) ou l'hexadécimal de la clé brute
     * (driver func) : les deux s'écrivent sans ambiguïté, le base64 d'un
     * entête PEM commence par 'LS0tLS' qui n'est pas hexa.
     *
     * @return array|false algo et matériau décodé (PEM ou clé brute), ou false
     */
    private function _parsePublicKey(string $publicKey): array|false {
        if (!str_starts_with($publicKey, self::KEY_PREFIX)) {
            return false;
        }
        $parts = explode('.', $publicKey);
        if (count($parts) < 4) {
            return false;
        }
        $material = (string)array_pop($parts);
        $mode = (string)array_pop($parts);
        array_shift($parts);
        $algo = implode('.', $parts);
        if ($algo === ''
            || $mode !== self::KEY_MODE_PUB
            || !isset($this->_probeAlgorithms[$algo])) {
            return false;
        }

        if (ctype_xdigit($material)) {
            $material = \hex2bin($material);
        } else {
            $material = \base64_decode($material, true);
            if ($material !== false && !str_starts_with($material, '-----BEGIN')) {
                $material = false;
            }
        }
        if ($material === false || $material === '') {
            return false;
        }
        return array(
            'algo' => $algo,
            'material' => $material,
        );
    }

    // --------------------------------------------------------------------------------
    // Asymmetric functions

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::sign()
     *
     * Le paramètre $algo (algo de hash du champ RS) est sans effet ici :
     * ML-DSA et SLH-DSA signent les données brutes (mode -rawin du CLI),
     * le hash fait partie de l'algorithme lui-même. L'algo asymétrique
     * vient de la clé privée.
     */
    public function sign(string $data, string $privateKey, string $privatePassword, string $algo = ''): string {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for signing',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0c01'
            );
            return '';
        }
        if ($privateKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty private key for signing',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0c02'
            );
            return '';
        }

        try {
            $parsed = $this->_parsePrivateKey($privateKey);
            if ($parsed === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid PQC private key format',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    '5f1e0c03'
                );
                return '';
            }

            switch ($parsed['mode']) {
                case self::KEY_MODE_PEM:
                    return $this->_cliSign($parsed['material'], '', $data);
                case self::KEY_MODE_PEMENC:
                    if ($privatePassword === '') {
                        $this->_metrologyInstance->addLog(
                            'Password required for encrypted PQC private key',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0c04'
                        );
                        return '';
                    }
                    return $this->_cliSign($parsed['material'], $privatePassword, $data);
                case self::KEY_MODE_RAW:
                    $signFunction = $this->_probeAlgorithms[$parsed['algo']]['functions']['sign'];
                    return \sodium_bin2hex($signFunction($data, $parsed['material']));
                case self::KEY_MODE_WRAPPED:
                default:
                    if ($privatePassword === '') {
                        $this->_metrologyInstance->addLog(
                            'Password required for wrapped PQC private key',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0c05'
                        );
                        return '';
                    }
                    $secret = $this->_unwrapSecretKey($parsed['material'], $privatePassword);
                    if ($secret === false) {
                        $this->_metrologyInstance->addLog(
                            'Failed to decrypt wrapped PQC private key',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0c06'
                        );
                        return '';
                    }
                    $signFunction = $this->_probeAlgorithms[$parsed['algo']]['functions']['sign'];
                    $signature = $signFunction($data, $secret);
                    \sodium_memzero($secret);
                    return \sodium_bin2hex($signature);
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in PQC signing: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0c07'
            );
            return '';
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::verify()
     *
     * Le paramètre $algo (algo de hash du champ RS) est sans effet ici.
     * Une clé publique PEM porte son algorithme : la vérification est un
     * seul appel, sans connaître le nom canonique. Une clé publique hexa
     * (driver func) est essayée contre chaque algorithme déclaré : parcours
     * borné, sans faux positif possible.
     */
    public function verify(string $data, string $sign, string $publicKey, string $algo): bool {
        if ($data === '' || $sign === '' || $publicKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty argument for PQC verification',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0d01'
            );
            return false;
        }

        try {
            $signatureBin = \hex2bin($sign);
            if ($signatureBin === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid hex format for PQC verification',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    '5f1e0d02'
                );
                return false;
            }

            // Clé publique encapsulée 'pqc1.<algo>.pub.<matériau>' : l'algo
            // est porté par la clé, le matériau est un PEM ou une clé brute.
            if (str_starts_with($publicKey, self::KEY_PREFIX)) {
                $parsed = $this->_parsePublicKey($publicKey);
                if ($parsed === false) {
                    $this->_metrologyInstance->addLog(
                        'Invalid PQC public key format',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        '5f1e0d04'
                    );
                    return false;
                }
                if (str_starts_with($parsed['material'], '-----BEGIN')) {
                    return $this->_cliVerify($parsed['material'], $data, $signatureBin);
                }
                // Clé brute (driver func) : parcours borné sur les algos
                // déclarés func, comme pour une clé publique hexa nue.
                foreach ($this->_probeAlgorithms as $entry) {
                    if ($entry['driver'] !== 'func') {
                        continue;
                    }
                    $verifyFunction = $entry['functions']['verify'];
                    if ($verifyFunction($signatureBin, $data, $parsed['material'])) {
                        return true;
                    }
                }
                return false;
            }

            // Clé publique PEM (driver cli) : l'algo est dans la clé.
            if (str_starts_with($publicKey, '-----BEGIN')) {
                return $this->_cliVerify($publicKey, $data, $signatureBin);
            }

            // Clé publique hexa (driver func) : parcours borné.
            if (ctype_xdigit($publicKey)) {
                $publicKeyBin = \hex2bin($publicKey);
                if ($publicKeyBin !== false) {
                    foreach ($this->_probeAlgorithms as $entry) {
                        if ($entry['driver'] !== 'func') {
                            continue;
                        }
                        $verifyFunction = $entry['functions']['verify'];
                        if ($verifyFunction($signatureBin, $data, $publicKeyBin)) {
                            return true;
                        }
                    }
                }
            }
            return false;
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in PQC verification: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0d03'
            );
            return false;
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::newAsymmetricKeys()
     *
     * $algo doit être un nom canonique PQC, la taille est portée par le nom.
     * Driver cli : 'private' => 'pqc1.<algo>.<pem|pemenc>.<base64 PEM>',
     *              'public'  => 'pqc1.<algo>.pub.<base64 PEM>'.
     * Driver func : 'private' => 'pqc1.<algo>.<raw|wrapped>.<hexa>',
     *              'public'  => 'pqc1.<algo>.pub.<hexa>'.
     */
    public function newAsymmetricKeys(string $password = '', string $algo = '', int $size = 0): array {
        if ($algo === '') {
            $algo = (string)array_key_first($this->_probeAlgorithms);
        }
        if (!$this->_checkAsymmetricAlgorithm($algo)) {
            $this->_metrologyInstance->addLog(
                'Unsupported PQC algorithm: ' . $algo,
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0e01'
            );
            return array();
        }

        $entry = $this->_probeAlgorithms[$algo];
        if ($entry['driver'] === 'cli') {
            return $this->_cliNewKeys($entry['cli'], $algo, $password);
        }
        return $this->_funcNewKeys($entry['functions'], $algo, $password);
    }

    private function _funcNewKeys(array $functions, string $algo, string $password): array {
        try {
            $keyPair = $functions['keypair']();
            $publicKeyBin = $functions['public']($keyPair);
            $secretKeyBin = $functions['secret']($keyPair);
            \sodium_memzero($keyPair);

            if ($password !== '') {
                $wrapped = $this->_wrapSecretKey($secretKeyBin, $password);
                \sodium_memzero($secretKeyBin);
                if ($wrapped === false) {
                    return array();
                }
                $privateKey = self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
            } else {
                $privateKey = self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($secretKeyBin);
                \sodium_memzero($secretKeyBin);
            }

            return array(
                'private' => $privateKey,
                'public' => self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_PUB . '.' . \sodium_bin2hex($publicKeyBin),
            );
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'PQC key generation failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0e02'
            );
            return array();
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkPrivateKeyPassword()
     */
    public function checkPrivateKeyPassword(?string $privateKey, ?string $password): bool {
        if ($privateKey === null || $privateKey === '') {
            return false;
        }
        if ($password === null) {
            $password = '';
        }

        try {
            $parsed = $this->_parsePrivateKey($privateKey);
            if ($parsed === false) {
                return false;
            }

            switch ($parsed['mode']) {
                // PEM clair ou secret brut : le mot de passe doit être vide.
                case self::KEY_MODE_PEM:
                case self::KEY_MODE_RAW:
                    return $password === '';

                // Enveloppes chiffrées : le mot de passe doit déchiffrer.
                case self::KEY_MODE_PEMENC:
                    return $this->_cliCheckPassword($parsed['material'], $password);
                case self::KEY_MODE_WRAPPED:
                default:
                    return $this->_unwrapSecretKey($parsed['material'], $password) !== false;
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'PQC password check failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                '5f1e0f01'
            );
            return false;
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::changePrivateKeyPassword()
     */
    public function changePrivateKeyPassword(?string $privateKey, ?string $oldPassword, ?string $newPassword): string {
        if ($privateKey === null || $oldPassword === null || $newPassword === null) {
            $this->_metrologyInstance->addLog(
                'Null parameter for PQC password change',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0f02'
            );
            return '';
        }

        try {
            $parsed = $this->_parsePrivateKey($privateKey);
            if ($parsed === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid PQC private key format for password change',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    '5f1e0f03'
                );
                return '';
            }

            switch ($parsed['mode']) {
                case self::KEY_MODE_PEM:
                    if ($oldPassword !== '') {
                        $this->_metrologyInstance->addLog(
                            'Old password given for an unencrypted PQC key',
                            Metrology::LOG_LEVEL_WARNING,
                            __METHOD__,
                            '5f1e0f04'
                        );
                        return '';
                    }
                    if ($newPassword === '') {
                        return $privateKey;
                    }
                    $pem = $this->_cliChangePassword($parsed['material'], '', $newPassword);
                    return $pem === false ? '' : self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_PEMENC . '.' . \base64_encode($pem);

                case self::KEY_MODE_PEMENC:
                    if ($oldPassword === '') {
                        $this->_metrologyInstance->addLog(
                            'Empty old password for an encrypted PQC key',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0f07'
                        );
                        return '';
                    }
                    $pem = $this->_cliChangePassword($parsed['material'], $oldPassword, $newPassword);
                    if ($pem === false) {
                        $this->_metrologyInstance->addLog(
                            'Failed to change PQC key password',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0f08'
                        );
                        return '';
                    }
                    $mode = $newPassword === '' ? self::KEY_MODE_PEM : self::KEY_MODE_PEMENC;
                    return self::KEY_PREFIX . $parsed['algo'] . '.' . $mode . '.' . \base64_encode($pem);

                case self::KEY_MODE_RAW:
                    if ($oldPassword !== '') {
                        $this->_metrologyInstance->addLog(
                            'Old password given for an unencrypted PQC key',
                            Metrology::LOG_LEVEL_WARNING,
                            __METHOD__,
                            '5f1e0f04'
                        );
                        return '';
                    }
                    if ($newPassword === '') {
                        return $privateKey;
                    }
                    $wrapped = $this->_wrapSecretKey($parsed['material'], $newPassword);
                    \sodium_memzero($parsed['material']);
                    return $wrapped === false ? '' : self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;

                case self::KEY_MODE_WRAPPED:
                default:
                    if ($oldPassword === '') {
                        $this->_metrologyInstance->addLog(
                            'Empty old password for an encrypted PQC key',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0f07'
                        );
                        return '';
                    }
                    $secret = $this->_unwrapSecretKey($parsed['material'], $oldPassword);
                    if ($secret === false) {
                        $this->_metrologyInstance->addLog(
                            'Failed to decrypt PQC private key with old password',
                            Metrology::LOG_LEVEL_ERROR,
                            __METHOD__,
                            '5f1e0f05'
                        );
                        return '';
                    }
                    if ($newPassword === '') {
                        $plainKey = self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($secret);
                        \sodium_memzero($secret);
                        return $plainKey;
                    }
                    $wrapped = $this->_wrapSecretKey($secret, $newPassword);
                    \sodium_memzero($secret);
                    return $wrapped === false ? '' : self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'PQC password change failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0f06'
            );
            return '';
        }
    }

    // --------------------------------------------------------------------------------
    // CLI driver

    /**
     * Exécute le binaire openssl avec des arguments, sans shell.
     * Le mot de passe passe par l'environnement du processus fils,
     * jamais en ligne de commande.
     *
     * @param array $args Arguments du binaire
     * @param array $env Variables d'environnement supplémentaires
     * @return array Code de sortie, stdout, stderr
     */
    private function _cliExecute(array $args, array $env = array()): array {
        $command = array_merge(array(self::CLI_BINARY), $args);
        $descriptors = array(
            0 => array('pipe', 'r'),
            1 => array('pipe', 'w'),
            2 => array('pipe', 'w'),
        );
        $process = \proc_open($command, $descriptors, $pipes, null, array_merge(\getenv(), $env));
        if (!\is_resource($process)) {
            return array(1, '', 'proc_open failed');
        }
        \fclose($pipes[0]);

        $stdout = '';
        $stderr = '';
        $read = array($pipes[1], $pipes[2]);
        $deadline = \time() + self::CLI_TIMEOUT;
        while (\is_resource($pipes[1]) || \is_resource($pipes[2])) {
            $read = array();
            if (\is_resource($pipes[1])) {
                $read[] = $pipes[1];
            }
            if (\is_resource($pipes[2])) {
                $read[] = $pipes[2];
            }
            if ($read === array()) {
                break;
            }
            $write = null;
            $except = null;
            $ready = \stream_select($read, $write, $except, 1, 0);
            if ($ready === false) {
                break;
            }
            foreach ($read as $pipe) {
                $chunk = \stream_get_contents($pipe, 8192);
                if ($chunk !== false && $chunk !== '') {
                    if ($pipe === $pipes[1]) {
                        $stdout .= $chunk;
                    } else {
                        $stderr .= $chunk;
                    }
                }
                if ($chunk === '' || $chunk === false) {
                    \fclose($pipe);
                }
            }
            if (\time() > $deadline) {
                \proc_terminate($process);
                $this->_metrologyInstance->addLog('openssl cli timeout', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5f1e2a05');
                break;
            }
        }
        $exit = \proc_close($process);
        return array($exit, $stdout, $stderr);
    }

    private function _cliVersion(): string {
        list($exit, $stdout) = $this->_cliExecute(array('version'));
        if ($exit !== 0) {
            return '';
        }
        if (\preg_match('/(\d+\.\d+\.\d+)/', $stdout, $matches) === 1) {
            return $matches[1];
        }
        return '';
    }

    private function _cliSignatureAlgorithms(): string {
        list($exit, $stdout) = $this->_cliExecute(array('list', '-signature-algorithms'));
        return $exit === 0 ? $stdout : '';
    }

    /**
     * Crée un fichier temporaire 0600 avec le contenu donné.
     *
     * @return string|false Chemin du fichier, ou false
     */
    private function _cliTempFile(string $content): string|false {
        $path = \tempnam(\sys_get_temp_dir(), 'nebule-pqc-');
        if ($path === false) {
            return false;
        }
        if (\file_put_contents($path, $content) === false) {
            @\unlink($path);
            return false;
        }
        \chmod($path, 0600);
        return $path;
    }

    private function _cliCleanTempFiles(array $files): void {
        foreach ($files as $file) {
            if (\is_string($file) && $file !== '') {
                @\unlink($file);
            }
        }
    }

    /**
     * Signe les données avec une clé privée PEM via le CLI.
     * La signature est rendue en hexadécimal, comme les autres backends.
     */
    private function _cliSign(string $pem, string $password, string $data): string {
        if (!$this->_cliAvailable) {
            return '';
        }
        $keyFile = $this->_cliTempFile($pem);
        $dataFile = $this->_cliTempFile($data);
        if ($keyFile === false || $dataFile === false) {
            $this->_cliCleanTempFiles(array($keyFile, $dataFile));
            return '';
        }
        $sigFile = \tempnam(\sys_get_temp_dir(), 'nebule-pqc-');
        if ($sigFile === false) {
            $this->_cliCleanTempFiles(array($keyFile, $dataFile));
            return '';
        }
        \chmod($sigFile, 0600);

        $args = array('pkeyutl', '-sign', '-inkey', $keyFile, '-rawin', '-in', $dataFile, '-out', $sigFile);
        $env = array();
        if ($password !== '') {
            $args[] = '-passin';
            $args[] = 'env:' . self::CLI_ENV_PASSWORD;
            $env[self::CLI_ENV_PASSWORD] = $password;
        }
        list($exit, , $stderr) = $this->_cliExecute($args, $env);
        $signature = ($exit === 0) ? \file_get_contents($sigFile) : false;
        $this->_cliCleanTempFiles(array($keyFile, $dataFile, $sigFile));

        if ($exit !== 0 || $signature === false || $signature === '') {
            $this->_metrologyInstance->addLog(
                'openssl cli sign failed: ' . \trim($stderr),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e2a06'
            );
            return '';
        }
        return \bin2hex($signature);
    }

    /**
     * Vérifie une signature avec une clé publique PEM via le CLI.
     * La clé porte son algorithme : aucun nom canonique nécessaire.
     */
    private function _cliVerify(string $publicPem, string $data, string $signatureBin): bool {
        if (!$this->_cliAvailable) {
            return false;
        }
        $pubFile = $this->_cliTempFile($publicPem);
        $dataFile = $this->_cliTempFile($data);
        $sigFile = $this->_cliTempFile($signatureBin);
        if ($pubFile === false || $dataFile === false || $sigFile === false) {
            $this->_cliCleanTempFiles(array($pubFile, $dataFile, $sigFile));
            return false;
        }

        $args = array('pkeyutl', '-verify', '-pubin', '-inkey', $pubFile, '-rawin', '-in', $dataFile, '-sigfile', $sigFile);
        list($exit, , $stderr) = $this->_cliExecute($args);
        $this->_cliCleanTempFiles(array($pubFile, $dataFile, $sigFile));

        if ($exit !== 0) {
            $this->_metrologyInstance->addLog(
                'openssl cli verify failed: ' . \trim($stderr),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                '5f1e2a07'
            );
            return false;
        }
        return true;
    }

    /**
     * Génère une paire de clés PQC via le CLI.
     */
    private function _cliNewKeys(string $cliName, string $algo, string $password): array {
        $keyFile = \tempnam(\sys_get_temp_dir(), 'nebule-pqc-');
        if ($keyFile === false) {
            return array();
        }
        \chmod($keyFile, 0600);

        $args = array('genpkey', '-algorithm', $cliName, '-out', $keyFile);
        $env = array();
        if ($password !== '') {
            $args[] = '-' . self::CLI_PEM_CIPHER;
            $args[] = '-pass';
            $args[] = 'env:' . self::CLI_ENV_PASSWORD;
            $env[self::CLI_ENV_PASSWORD] = $password;
        }
        list($exit, , $stderr) = $this->_cliExecute($args, $env);
        $pem = ($exit === 0) ? \file_get_contents($keyFile) : false;
        @\unlink($keyFile);
        if ($exit !== 0 || $pem === false || $pem === '') {
            $this->_metrologyInstance->addLog(
                'openssl cli keygen failed: ' . \trim($stderr),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e2a08'
            );
            return array();
        }

        // Extrait la clé publique.
        $pubFile = \tempnam(\sys_get_temp_dir(), 'nebule-pqc-');
        if ($pubFile === false) {
            return array();
        }
        \chmod($pubFile, 0600);
        $privFile = $this->_cliTempFile($pem);
        $args = array('pkey', '-in', $privFile, '-pubout', '-out', $pubFile);
        if ($password !== '') {
            $args[] = '-passin';
            $args[] = 'env:' . self::CLI_ENV_PASSWORD;
        }
        list($exit, , $stderr) = $this->_cliExecute($args, $env);
        $pubPem = ($exit === 0) ? \file_get_contents($pubFile) : false;
        $this->_cliCleanTempFiles(array($privFile, $pubFile));
        if ($exit !== 0 || $pubPem === false || $pubPem === '') {
            $this->_metrologyInstance->addLog(
                'openssl cli pubkey extraction failed: ' . \trim($stderr),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e2a09'
            );
            return array();
        }

        $mode = $password !== '' ? self::KEY_MODE_PEMENC : self::KEY_MODE_PEM;
        return array(
            'private' => self::KEY_PREFIX . $algo . '.' . $mode . '.' . \base64_encode($pem),
            'public' => self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_PUB . '.' . \base64_encode($pubPem),
        );
    }

    /**
     * Vérifie qu'un mot de passe déchiffre un PEM chiffré.
     */
    private function _cliCheckPassword(string $pem, string $password): bool {
        if ($password === '' || !$this->_cliAvailable) {
            return false;
        }
        $keyFile = $this->_cliTempFile($pem);
        if ($keyFile === false) {
            return false;
        }
        $args = array('pkey', '-in', $keyFile, '-passin', 'env:' . self::CLI_ENV_PASSWORD, '-noout');
        list($exit) = $this->_cliExecute($args, array(self::CLI_ENV_PASSWORD => $password));
        @\unlink($keyFile);
        return $exit === 0;
    }

    /**
     * Rechiffre un PEM avec un nouveau mot de passe.
     * Ancien vide : la clé d'entrée est en clair.
     *
     * @return string|false Le nouveau PEM, ou false
     */
    private function _cliChangePassword(string $pem, string $oldPassword, string $newPassword): string|false {
        if (!$this->_cliAvailable) {
            return false;
        }
        $inFile = $this->_cliTempFile($pem);
        $outFile = \tempnam(\sys_get_temp_dir(), 'nebule-pqc-');
        if ($inFile === false || $outFile === false) {
            $this->_cliCleanTempFiles(array($inFile, $outFile));
            return false;
        }
        \chmod($outFile, 0600);

        $args = array('pkey', '-in', $inFile, '-out', $outFile);
        $env = array();
        if ($oldPassword !== '') {
            $args[] = '-passin';
            $args[] = 'env:' . self::CLI_ENV_OLD_PASSWORD;
            $env[self::CLI_ENV_OLD_PASSWORD] = $oldPassword;
        }
        if ($newPassword !== '') {
            $args[] = '-' . self::CLI_PEM_CIPHER;
            $args[] = '-passout';
            $args[] = 'env:' . self::CLI_ENV_NEW_PASSWORD;
            $env[self::CLI_ENV_NEW_PASSWORD] = $newPassword;
        }
        list($exit, , $stderr) = $this->_cliExecute($args, $env);
        $newPem = ($exit === 0) ? \file_get_contents($outFile) : false;
        $this->_cliCleanTempFiles(array($inFile, $outFile));
        if ($exit !== 0 || $newPem === false || $newPem === '') {
            $this->_metrologyInstance->addLog(
                'openssl cli password change failed: ' . \trim($stderr),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e2a0a'
            );
            return false;
        }
        return $newPem;
    }

    // --------------------------------------------------------------------------------
    // Enveloppe des secrets (driver func)

    /**
     * Chiffre une clé secrète PQC dans une enveloppe protégée par mot de passe.
     * Format hexadécimal : sel pwhash (16 octets) || nonce secretbox (24 octets)
     * || texte chiffré.
     *
     * @param string $secretKeyBin Clé secrète en binaire
     * @param string $password Mot de passe
     * @return string|false Enveloppe en hexadécimal, ou false si problème
     */
    private function _wrapSecretKey(string $secretKeyBin, string $password): string|false {
        try {
            $salt = \random_bytes(\SODIUM_CRYPTO_PWHASH_SALTBYTES);
            $key = \sodium_crypto_pwhash(
                \SODIUM_CRYPTO_SECRETBOX_KEYBYTES,
                $password,
                $salt,
                \SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
                \SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE
            );
            $nonce = \random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            $ciphertext = \sodium_crypto_secretbox($secretKeyBin, $nonce, $key);
            \sodium_memzero($key);
            return \sodium_bin2hex($salt . $nonce . $ciphertext);
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Wrap PQC secret key failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0a11'
            );
            return false;
        }
    }

    /**
     * Déchiffre une enveloppe de clé secrète protégée par mot de passe.
     *
     * @param string $envelopeBin Enveloppe en binaire (sel || nonce || texte chiffré)
     * @param string $password Mot de passe
     * @return string|false Clé secrète en binaire, ou false si problème
     */
    private function _unwrapSecretKey(string $envelopeBin, string $password): string|false {
        try {
            $saltSize = \SODIUM_CRYPTO_PWHASH_SALTBYTES;
            $nonceSize = \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            if (strlen($envelopeBin) < $saltSize + $nonceSize + \SODIUM_CRYPTO_SECRETBOX_MACBYTES) {
                return false;
            }
            $salt = substr($envelopeBin, 0, $saltSize);
            $nonce = substr($envelopeBin, $saltSize, $nonceSize);
            $ciphertext = substr($envelopeBin, $saltSize + $nonceSize);
            $key = \sodium_crypto_pwhash(
                \SODIUM_CRYPTO_SECRETBOX_KEYBYTES,
                $password,
                $salt,
                \SODIUM_CRYPTO_PWHASH_OPSLIMIT_INTERACTIVE,
                \SODIUM_CRYPTO_PWHASH_MEMLIMIT_INTERACTIVE
            );
            $secret = \sodium_crypto_secretbox_open($ciphertext, $nonce, $key);
            \sodium_memzero($key);
            return $secret;
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Unwrap PQC secret key failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                '5f1e0a12'
            );
            return false;
        }
    }
}
