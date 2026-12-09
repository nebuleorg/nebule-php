<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Backend cryptographique post-quantique (PQC) : ML-DSA et SLH-DSA.
 *
 * Backend d'amorçage : les algorithmes sont sondés à l'initialisation par
 * la présence des fonctions qui les implémentent, au style de l'API sodium.
 * La table PROBE_ALGORITHMS est le point de branchement des implémentations
 * futures : quand une extension expose les fonctions ML-DSA ou SLH-DSA,
 * les algorithmes apparaissent dans le registre de la façade Crypto et
 * sont routés automatiquement, sans autre modification du code.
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
 *   - clé publique : hexadécimal, comme dans le backend Sodium ;
 *   - clé privée : chaîne auto-descriptive
 *     'pqc1.<algo>.<mode>.<hex>' avec mode 'raw' (secret en clair) ou
 *     'wrapped' (enveloppe sel pwhash 16 octets || nonce secretbox
 *     24 octets || texte chiffré). L'algo porté par la clé dispense de
 *     deviner l'algorithme à partir de la seule taille du secret.
 *
 * Les algorithmes PQC sont de signature seule : hash, chiffrement
 * symétrique et chiffrement asymétrique rendent un résultat vide.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 * @requires ext-sodium
 */
class CryptoPqc extends Functions implements CryptoBackendInterface
{
    const SESSION_SAVED_VARS = array();

    const TYPE = 'Pqc';

    // Préfixe des clés privées PQC.
    const KEY_PREFIX = 'pqc1.';

    // Modes de clé privée : secret en clair ou enveloppe chiffrée.
    const KEY_MODE_RAW = 'raw';
    const KEY_MODE_WRAPPED = 'wrapped';

    /**
     * Jeux de fonctions sondés, au style de l'API sodium :
     *   keypair() : string ;
     *   publickey($keyPair) : string ;
     *   secretkey($keyPair) : string ;
     *   detached($data, $secretKey) : string ;
     *   verify_detached($signature, $data, $publicKey) : bool.
     * Un algorithme n'est déclaré au registre que si toutes ses fonctions
     * existent. C'est ici qu'il faut ajouter les fonctions d'une
     * implémentation PQC à venir.
     */
    const PROBE_ALGORITHMS = array(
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

    // Algorithmes sondés disponibles sur cet hôte : algo canonique => fonctions.
    private array $_probeAlgorithms = array();

    protected function _initialisation(): void {
        // L'enveloppe des clés privées protégées repose sur sodium.
        if (!extension_loaded('sodium')) {
            throw new \RuntimeException('Sodium extension is required for CryptoPqc');
        }

        foreach (self::PROBE_ALGORITHMS as $algo => $functions) {
            $present = true;
            foreach ($functions as $function) {
                if (!\function_exists($function)) {
                    $present = false;
                    break;
                }
            }
            if ($present) {
                $this->_probeAlgorithms[$algo] = $functions;
            }
        }

        if ($this->_probeAlgorithms === array()) {
            // Aucune capacité PQC sur cet hôte : la façade ignore ce backend.
            throw new \RuntimeException('No PQC algorithm available');
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkFunction()
     *
     * Les algorithmes PQC sont de signature seule. Pas d'auto-test
     * asymétrique ici : la génération de clés PQC est trop coûteuse pour
     * être jouée au chargement.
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
    // Asymmetric functions

    /**
     * Décode une clé privée PQC 'pqc1.<algo>.<mode>.<hex>'.
     *
     * @return array|false Tableau algo/mode/secret binaire, ou false si mal formée
     */
    private function _parsePrivateKey(string $privateKey): array|false {
        if (!str_starts_with($privateKey, self::KEY_PREFIX)) {
            return false;
        }
        // L'algo porte lui-même des points ('mldsa.65', 'slhdsa.sha2.128s') :
        // le secret et le mode se prennent depuis la fin, l'algo est le reste.
        $parts = explode('.', $privateKey);
        if (count($parts) < 4) {
            return false;
        }
        $hex = array_pop($parts);
        $mode = array_pop($parts);
        array_shift($parts);
        $algo = implode('.', $parts);
        if ($algo === ''
            || !isset($this->_probeAlgorithms[$algo])
            || ($mode !== self::KEY_MODE_RAW && $mode !== self::KEY_MODE_WRAPPED)
            || !ctype_xdigit($hex)) {
            return false;
        }
        $bin = \hex2bin($hex);
        if ($bin === false) {
            return false;
        }
        return array(
            'algo' => $algo,
            'mode' => $mode,
            'bin' => $bin,
        );
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::sign()
     *
     * Le paramètre $algo (algo de hash du champ RS) est sans effet ici :
     * ML-DSA et SLH-DSA signent les données brutes, le hash fait partie
     * de l'algorithme lui-même. L'algo asymétrique vient de la clé privée.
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

            $secret = $parsed['bin'];
            if ($parsed['mode'] === self::KEY_MODE_WRAPPED) {
                if ($privatePassword === '') {
                    $this->_metrologyInstance->addLog(
                        'Password required for wrapped PQC private key',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        '5f1e0c04'
                    );
                    return '';
                }
                $secret = $this->_unwrapSecretKey($parsed['bin'], $privatePassword);
                if ($secret === false) {
                    $this->_metrologyInstance->addLog(
                        'Failed to decrypt wrapped PQC private key',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        '5f1e0c05'
                    );
                    return '';
                }
            }

            $signFunction = $this->_probeAlgorithms[$parsed['algo']]['sign'];
            $signature = $signFunction($data, $secret);
            \sodium_memzero($secret);
            return \sodium_bin2hex($signature);
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in PQC signing: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '5f1e0c06'
            );
            return '';
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::verify()
     *
     * Le paramètre $algo (algo de hash du champ RS) est sans effet ici.
     * La clé publique PQC est en hexadécimal, sans marqueur : l'algo est
     * cherché parmi ceux déclarés, un parcours borné et sans faux positif
     * possible, la vérification ne réussit qu'avec l'algo de la clé.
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
            $publicKeyBin = \hex2bin($publicKey);
            if ($signatureBin === false || $publicKeyBin === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid hex format for PQC verification',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    '5f1e0d02'
                );
                return false;
            }

            foreach ($this->_probeAlgorithms as $functions) {
                $verifyFunction = $functions['verify'];
                if ($verifyFunction($signatureBin, $data, $publicKeyBin)) {
                    return true;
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
     * Retour : 'private' => 'pqc1.<algo>.<mode>.<hex>',
     *          'public'  => hexadécimal.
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

        try {
            $functions = $this->_probeAlgorithms[$algo];
            $keyPairFunction = $functions['keypair'];
            $keyPair = $keyPairFunction();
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
                'public' => \sodium_bin2hex($publicKeyBin),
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

            // Clé en clair : le mot de passe doit être vide.
            if ($parsed['mode'] === self::KEY_MODE_RAW) {
                return $password === '';
            }

            // Enveloppe chiffrée : le mot de passe doit déchiffrer la clé.
            return $this->_unwrapSecretKey($parsed['bin'], $password) !== false;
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

            $secret = null;
            if ($parsed['mode'] === self::KEY_MODE_RAW) {
                if ($oldPassword !== '') {
                    $this->_metrologyInstance->addLog(
                        'Old password given for an unencrypted PQC key',
                        Metrology::LOG_LEVEL_WARNING,
                        __METHOD__,
                        '5f1e0f04'
                    );
                    return '';
                }
                $secret = $parsed['bin'];
            } else {
                $secret = $this->_unwrapSecretKey($parsed['bin'], $oldPassword);
                if ($secret === false) {
                    $this->_metrologyInstance->addLog(
                        'Failed to decrypt PQC private key with old password',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        '5f1e0f05'
                    );
                    return '';
                }
            }

            if ($newPassword === '') {
                $plainKey = self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($secret);
                \sodium_memzero($secret);
                return $plainKey;
            }
            $wrapped = $this->_wrapSecretKey($secret, $newPassword);
            \sodium_memzero($secret);
            if ($wrapped === false) {
                return '';
            }
            return self::KEY_PREFIX . $parsed['algo'] . '.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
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
    // Private key envelope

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
