<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Sodium cryptography implementation.
 * Uses PHP's sodium extension for modern, secure cryptography.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 * @requires ext-sodium
 */
class CryptoSodium extends Functions implements CryptoBackendInterface
{
    public const array SESSION_SAVED_VARS = array();

    public const string TYPE = 'Sodium';

    // Hash algorithms supported by Sodium
    public const array HASH_ALGORITHM = array(
        'sha2.256',
        'sha2.512',
        'sha3.256',
        'sha3.512',
        'blake2b.256',
        'blake2b.512',
    );

    // Symmetric algorithms
    public const array SYMMETRIC_ALGORITHM = array(
        'xsalsa20.poly1305',
    );

    // Asymmetric algorithms
    // Seule l'orthographe canonique 'algo.taille' est déclarée : le nom nu
    // 'ed25519' est un doublon de 'ed25519.256' dans les listes exposées.
    public const array ASYMMETRIC_ALGORITHM = array(
        'ed25519.256',
        'x25519.256',
    );

    // Encapsulation des clés sodium : 'sod1.<algo>.<mode>.<hex>'. Par
    // homogénéité, les clés publiques sont encapsulées comme les privées.
    // Le marqueur porte l'algo asymétrique, indispensable au routage par
    // la façade car ed25519 et x25519 sont indiscernables par leur seule
    // taille, et le mode : 'pub' pour une clé publique, 'raw' pour une
    // clé privée hexadécimale brute, 'wrapped' pour une enveloppe chiffrée
    // par mot de passe. Les clés historiques en hexadécimal nu restent
    // acceptées à la lecture.
    public const string KEY_PREFIX = 'sod1.';
    public const string KEY_MODE_PUB = 'pub';
    public const string KEY_MODE_RAW = 'raw';
    public const string KEY_MODE_WRAPPED = 'wrapped';

    // Translation tables
    public const array TRANSLATE_HASH_ALGORITHM = array(
        'sha2.256' => 'sha256',
        'sha2.512' => 'sha512',
        'sha3.256' => 'sha3-256',
        'sha3.512' => 'sha3-512',
        'blake2b.256' => 'blake2b',
        'blake2b.512' => 'blake2b',
    );

    // Test values for verification
    public const array TEST_HASH_ALGORITHM = array(
        'value' => 'Bienvenue dans le projet nebule.',
        'sha2.256' => '0b8dc4408e7ab1c81716ae978abe1f75d4bd3ea9a7b882b8da6afacdafc0e32b',
        'sha2.512' => 'b9d7b17462c0e2657171975ee0bd37e8dc0cab5d6ebc6496864af2e261f16d35c16642898ba0af5174ad80bada202032c641595be0fc56e4d35599add72f8079',
        'sha3.256' => '4378ee77991c59a56f483190c8d7bb09b2b6b954c2ccb8e91485ecb498595383',
        'sha3.512' => 'cdd57932fe42974537a02de6b9710ec45dd3ef3df0e6366fbb190c6034062068b04b3df5dcb350db26ba3146cf9ddfd3036e6987d61f6019beb5eed4a4ee01e2',
        'blake2b.256' => '8e8c84a91b21824fa7c6b78c5f3330a10d22bd6def42fd2701a6d403a27c65f5',
        'blake2b.512' => '2c637f4c01e44b87b39c7fdb4cc711de891a8228b60058a39d855bf517fcd9a99b3bec4fbd0903a57400049d3eb516d294ea1579270a339885f2f5f14f204306',
    );

    protected function _initialisation(): void {
        // Verify sodium extension is loaded
        if (!extension_loaded('sodium')) {
            throw new \RuntimeException('Sodium extension is required for CryptoSodium');
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkFunction()
     */
    public function checkFunction(string $algo, int $type): bool {
        return match ($type) {
            Crypto::TYPE_HASH => $this->_checkHashFunction($algo),
            Crypto::TYPE_SYMMETRIC => $this->_checkSymmetricFunction($algo),
            Crypto::TYPE_ASYMMETRIC => $this->_checkAsymmetricFunction(),
            default => false,
        };
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::checkValidAlgorithm()
     */
    public function checkValidAlgorithm(string $algo, int $type): bool {
        return match ($type) {
            Crypto::TYPE_HASH => $this->_checkHashAlgorithm($algo),
            Crypto::TYPE_SYMMETRIC => $this->_checkSymmetricAlgorithm($algo),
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
            Crypto::TYPE_HASH => self::HASH_ALGORITHM,
            Crypto::TYPE_SYMMETRIC => self::SYMMETRIC_ALGORITHM,
            Crypto::TYPE_ASYMMETRIC => self::ASYMMETRIC_ALGORITHM,
            default => array(),
        };
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::getAlgorithmUsage()
     */
    public function getAlgorithmUsage(string $algo): string {
        // ed25519 signe, x25519 chiffre : la même taille de clé ne fait pas
        // le même usage.
        if (str_starts_with($algo, 'ed25519.')) {
            return Crypto::USAGE_SIGN;
        }
        if (str_starts_with($algo, 'x25519.')) {
            return Crypto::USAGE_CRYPT;
        }
        return '';
    }

    // --------------------------------------------------------------------------------
    // Validation helpers

    private function _checkHashAlgorithm(string $algo): bool {
        return isset(self::TRANSLATE_HASH_ALGORITHM[$algo]);
    }

    private function _translateHashAlgorithm(string $algo): string {
        return self::TRANSLATE_HASH_ALGORITHM[$algo] ?? '';
    }

    private function _checkHashFunction(string $algo): bool {
        if (!$this->_checkHashAlgorithm($algo)) {
            return false;
        }

        $testValue = self::TEST_HASH_ALGORITHM['value'];
        $expected = self::TEST_HASH_ALGORITHM[$algo] ?? '';
        if ($expected === '') {
            return false;
        }

        $result = $this->hash($testValue, $algo);
        return hash_equals($result, $expected);
    }

    private function _checkSymmetricAlgorithm(string $algo): bool {
        return in_array($algo, self::SYMMETRIC_ALGORITHM);
    }

    private function _checkSymmetricFunction(string $algo): bool {
        if (!$this->_checkSymmetricAlgorithm($algo)) {
            return false;
        }

        $data = 'Test data for symmetric encryption';
        $hexKey = '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef';

        $encrypted = $this->encrypt($data, $algo, $hexKey);
        if ($encrypted === '') {
            return false;
        }

        $decrypted = $this->decrypt($encrypted, $algo, $hexKey);
        return hash_equals($decrypted, $data);
    }

    private function _checkAsymmetricAlgorithm(string $algo): bool {
        return in_array($algo, self::ASYMMETRIC_ALGORITHM);
    }

    private function _checkAsymmetricFunction(string $algo = ''): bool {
        if (!$this->_checkAsymmetricAlgorithm($algo)) {
            // For generic check, use a common algorithm
            if ($algo === '') {
                $algo = 'ed25519.256';
                if (!$this->_checkAsymmetricAlgorithm($algo)) {
                    return false;
                }
            }
        }

        try {
            // Test key generation and usage
            $keys = $this->newAsymmetricKeys('', $algo, 0);
            if (empty($keys)) {
                return false;
            }

            $testData = 'Test data for asymmetric encryption';
            $encrypted = $this->encryptTo($testData, $keys['public'] ?? null);
            if ($encrypted === '') {
                return false;
            }

            $decrypted = $this->decryptTo($encrypted, $keys['private'] ?? null, '');
            return hash_equals($decrypted, $testData);
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Asymmetric function check failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'asy001'
            );
            return false;
        }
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
                'rand001'
            );
            return '';
        }

        try {
            // Sodium always provides cryptographically strong random
            // For pseudo-random, we can use a seeded generator, but Sodium doesn't
            // have a built-in pseudo-random, so we use the strong one for both
            // This is actually better security-wise
            return \random_bytes($size);
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in random generation: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'rand002'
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
    // Hash functions

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::hash()
     */
    public function hash(string $data, string $algo = ''): string {
        if ($algo === '') {
            $algo = \Nebule\Library\References::REFERENCE_CRYPTO_HASH_ALGORITHM;
        }

        if (!$this->_checkHashAlgorithm($algo)) {
            $this->_metrologyInstance->addLog(
                'Unsupported hash algorithm: ' . $algo,
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'hash002'
            );
            return '';
        }

        $translatedAlgo = $this->_translateHashAlgorithm($algo);

        try {
            switch ($translatedAlgo) {
                case 'sha256':
                case 'sha512':
                    // Use PHP's native hash() function for SHA-2
                    return \hash($translatedAlgo, $data);
                case 'sha3-256':
                case 'sha3-512':
                    // Use PHP's hash() if available, as sodium_crypto_hash_sha3_* may not exist
                    if (function_exists('hash') && in_array($translatedAlgo, hash_algos())) {
                        return \hash($translatedAlgo, $data);
                    }
                    // Fallback: use generichash with appropriate size
                    $size = ($translatedAlgo === 'sha3-256') ? 32 : 64;
                    return \sodium_bin2hex(\sodium_crypto_generichash($data, '', $size));
                case 'blake2b':
                    // Taille de sortie depuis l'algo : blake2b.256 -> 32 octets,
                    // blake2b.512 -> 64 octets.
                    $size = str_contains($algo, '512') ? 64 : 32;
                    return \sodium_bin2hex(\sodium_crypto_generichash($data, '', $size));
                default:
                    $this->_metrologyInstance->addLog(
                        'Unsupported hash algorithm in Sodium: ' . $algo,
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'hash003'
                    );
                    return '';
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Hash computation failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'hash004'
            );
            return '';
        }
    }

    // --------------------------------------------------------------------------------
    // Symmetric encryption

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::encrypt()
     */
    public function encrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for encryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'enc001'
            );
            return '';
        }

        if ($hexKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty key for encryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'enc002'
            );
            return '';
        }

        if (!$this->_checkSymmetricAlgorithm($algo)) {
            $this->_metrologyInstance->addLog(
                'Unsupported symmetric algorithm: ' . $algo,
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'enc003'
            );
            return '';
        }

        try {
            // Convert hex key to binary
            $binKey = \hex2bin($hexKey);
            if ($binKey === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid hex key format',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'enc004'
                );
                return '';
            }

            switch ($algo) {
                case 'xsalsa20.poly1305':
                    return $this->_encryptXSalsa20($data, $binKey);
                default:
                    $this->_metrologyInstance->addLog(
                        'Symmetric algorithm not implemented: ' . $algo,
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'enc005'
                    );
                    return '';
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Encryption failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'enc006'
            );
            return '';
        }
    }

    /**
     * Encrypt using XSalsa20-Poly1305.
     * Les fonctions sodium_crypto_aead_xsalsa20poly1305_* ont été retirées des
     * versions récentes de l'extension : crypto_secretbox est la même
     * construction XSalsa20-Poly1305 (nonce 24 octets, clé 32 octets).
     */
    private function _encryptXSalsa20(string $data, string $key): string {
        // Generate random nonce
        $nonce = \random_bytes(\SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        // Encrypt
        $ciphertext = \sodium_crypto_secretbox($data, $nonce, $key);

        // Return nonce + ciphertext (nonce is needed for decryption)
        return $nonce . $ciphertext;
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::decrypt()
     */
    public function decrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for decryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec001'
            );
            return '';
        }

        if ($hexKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty key for decryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec002'
            );
            return '';
        }

        if (!$this->_checkSymmetricAlgorithm($algo)) {
            $this->_metrologyInstance->addLog(
                'Unsupported symmetric algorithm: ' . $algo,
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec003'
            );
            return '';
        }

        try {
            // Convert hex key to binary
            $binKey = \hex2bin($hexKey);
            if ($binKey === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid hex key format',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'dec004'
                );
                return '';
            }

            switch ($algo) {
                case 'xsalsa20.poly1305':
                    return $this->_decryptXSalsa20($data, $binKey);
                default:
                    $this->_metrologyInstance->addLog(
                        'Symmetric algorithm not implemented: ' . $algo,
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'dec005'
                    );
                    return '';
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Decryption failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec006'
            );
            return '';
        }
    }

    /**
     * Decrypt using XSalsa20-Poly1305
     */
    private function _decryptXSalsa20(string $data, string $key): string {
        $nonceLength = \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

        if (strlen($data) < $nonceLength) {
            $this->_metrologyInstance->addLog(
                'Invalid ciphertext length for XSalsa20 decryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec007'
            );
            return '';
        }

        // Extract nonce and ciphertext
        $nonce = substr($data, 0, $nonceLength);
        $ciphertext = substr($data, $nonceLength);

        // Decrypt
        $plaintext = \sodium_crypto_secretbox_open($ciphertext, $nonce, $key);

        if ($plaintext === false) {
            $this->_metrologyInstance->addLog(
                'XSalsa20 decryption failed (authentication error)',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'dec008'
            );
            return '';
        }

        return $plaintext;
    }

    // --------------------------------------------------------------------------------
    // Asymmetric functions

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::sign()
     *
     * Le paramètre $algo (algo de hash du champ RS) est sans effet ici :
     * ed25519 signe les données brutes, le hash interne SHA-512 fait partie
     * de l'algorithme lui-même (RFC 8032).
     */
    public function sign(string $data, string $privateKey, string $privatePassword, string $algo = ''): string {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for signing',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'sign001'
            );
            return '';
        }

        if ($privateKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty private key for signing',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'sign002'
            );
            return '';
        }

        try {
            // Les clés privées sodium sont en hexadécimal, encapsulées
            // 'sod1.<algo>.<mode>.<hex>' ou historiques nues : soit la clé
            // brute, soit une enveloppe chiffrée (sel||nonce||texte chiffré).
            $parsedKey = $this->_parsePrivateKey($privateKey);
            if ($parsedKey === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid private key format for signing',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'sign003'
                );
                return '';
            }

            $key = \hex2bin($parsedKey['hex']);
            if ($key === false || strlen($key) !== \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
                // Clé protégée par mot de passe : déchiffrer l'enveloppe.
                if ($privatePassword === '') {
                    $this->_metrologyInstance->addLog(
                        'Password required for wrapped private key',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'sign006'
                    );
                    return '';
                }
                $key = $this->_unwrapSecretKey($parsedKey['hex'], $privatePassword);
                if ($key === false || strlen($key) !== \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
                    $this->_metrologyInstance->addLog(
                        'Unable to unwrap private key for signing',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'sign007'
                    );
                    return '';
                }
            }

            // Create signature
            $signature = \sodium_crypto_sign_detached($data, $key);
            
            // Clean up sensitive data
            \sodium_memzero($key);

            if ($signature === false) {
                $this->_metrologyInstance->addLog(
                    'Failed to create signature',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'sign004'
                );
                return '';
            }

            // Return as hex
            return \sodium_bin2hex($signature);
            
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in signing: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'sign005'
            );
            return '';
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::verify()
     */
    public function verify(string $data, string $sign, string $publicKey, string $algo): bool {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for verification',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'ver001'
            );
            return false;
        }

        if ($sign === '') {
            $this->_metrologyInstance->addLog(
                'Empty signature for verification',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'ver002'
            );
            return false;
        }

        if ($publicKey === '') {
            $this->_metrologyInstance->addLog(
                'Empty public key for verification',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'ver003'
            );
            return false;
        }

        try {
            // Signature is expected to be in hexadecimal format, convert to binary
            // Use hex2bin which is more tolerant than sodium_hex2bin
            $signatureBin = \hex2bin($sign);
            if ($signatureBin === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid hex signature format',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'ver004'
                );
                return false;
            }

            // Convert public key to binary format
            // Support multiple formats: PEM, DER (binary), or hex
            $pubKeyBin = $this->_convertPublicKeyToBinary($publicKey);
            if ($pubKeyBin === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid public key format',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'ver005'
                );
                return false;
            }

            // Ed25519 verification only: the asymmetric algorithm is deduced
            // from the key type, and Sodium only supports Ed25519 signatures.
            // \SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES = 32 bytes for Ed25519
            if (strlen($pubKeyBin) === \SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                $result = \sodium_crypto_sign_verify_detached($signatureBin, $data, $pubKeyBin);
                if ($result !== false) {
                    $this->_metrologyInstance->addLog(
                        'Ed25519 signature verified successfully with Sodium',
                        Metrology::LOG_LEVEL_DEBUG,
                        __METHOD__,
                        'ver010'
                    );
                    return true;
                }
                $this->_metrologyInstance->addLog(
                    'Ed25519 signature verification failed with Sodium',
                    Metrology::LOG_LEVEL_DEBUG,
                    __METHOD__,
                    'ver011'
                );
            }
            
            // Other key types (RSA, etc.) are not supported by pure Sodium.
            $this->_metrologyInstance->addLog(
                'Public key format not supported for verification (length=' . strlen($pubKeyBin) . ' bytes)',
                Metrology::LOG_LEVEL_WARNING,
                __METHOD__,
                'ver007'
            );
            
            return false;
            
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in verification: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'ver006'
            );
            return false;
        }
    }

    /**
     * Convert a public key from various formats to binary.
     * Supports PEM, DER (binary), and hex formats.
     *
     * @param string $publicKey Public key in various formats
     * @return string|false Binary public key or false on failure
     */
    private function _convertPublicKeyToBinary(string $publicKey): string|false
    {
        // Clé publique sodium, encapsulée 'sod1.' ou historique hexadécimale.
        $parsedPublicKey = $this->_parsePublicKey($publicKey);
        if ($parsedPublicKey !== false) {
            return \hex2bin($parsedPublicKey['hex']);
        }

        // Debug logging for troubleshooting
        $this->_metrologyInstance->addLog(
            'Converting public key, length=' . strlen($publicKey) . ', first 50 chars: ' . substr($publicKey, 0, 50),
            Metrology::LOG_LEVEL_DEBUG,
            __METHOD__,
            'conv002'
        );

        // Try PEM format first (most common in Nebule)
        if (str_starts_with($publicKey, '-----BEGIN')) {
            $this->_metrologyInstance->addLog(
                'Public key is in PEM format',
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                'conv003'
            );
            
            // More robust regex to extract base64 content
            // Matches: -----BEGIN ...----- [any whitespace including newlines] BASE64 [any whitespace including newlines] -----END ...-----
            // Remove all whitespace including newlines from the PEM content for easier parsing
            $normalizedPem = preg_replace('/\s+/', '', $publicKey);
            
            // Try to match: -----BEGIN...-----[BASE64]-----END...-----
            if (preg_match('/-----BEGIN(.*?)-----(.*?)-----END(.*?)-----/', $normalizedPem, $matches)) {
                $base64Content = $matches[2];
                $binary = \base64_decode($base64Content, true);
                if ($binary !== false) {
                    $this->_metrologyInstance->addLog(
                        'Successfully decoded PEM to binary, length=' . strlen($binary),
                        Metrology::LOG_LEVEL_DEBUG,
                        __METHOD__,
                        'conv004'
                    );
                    return $binary;
                }
            }
            
            // Try alternative approach: find the first -----BEGIN and last -----END
            $beginPos = strpos($publicKey, '-----BEGIN');
            $endPos = strrpos($publicKey, '-----END');
            if ($beginPos !== false && $endPos !== false && $endPos > $beginPos) {
                $content = substr($publicKey, $beginPos + 11, $endPos - ($beginPos + 11));
                // Remove header and footer lines, keep only base64 content
                $content = preg_replace('/-----BEGIN.*?-----/', '', $content);
                $content = preg_replace('/-----END.*?-----/', '', $content);
                $content = trim($content);
                $binary = \base64_decode($content, true);
                if ($binary !== false) {
                    $this->_metrologyInstance->addLog(
                        'Successfully decoded PEM to binary (alternative method), length=' . strlen($binary),
                        Metrology::LOG_LEVEL_DEBUG,
                        __METHOD__,
                        'conv009'
                    );
                    return $binary;
                }
            }
            
            $this->_metrologyInstance->addLog(
                'Failed to extract or decode PEM content',
                Metrology::LOG_LEVEL_WARNING,
                __METHOD__,
                'conv005'
            );
            return false;
        }

        // Try hex format
        if (ctype_xdigit($publicKey)) {
            $this->_metrologyInstance->addLog(
                'Public key is in hex format',
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                'conv006'
            );
            return \hex2bin($publicKey);
        }

        // Check if it's already in binary format
        // Binary data should contain non-printable characters
        if (preg_match('/[\x00-\x1F\x7F-\xFF]/', $publicKey)) {
            $this->_metrologyInstance->addLog(
                'Public key appears to be in binary format, length=' . strlen($publicKey),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                'conv007'
            );
            return $publicKey;
        }

        // If it's all printable ASCII but not hex or PEM, it's invalid
        $this->_metrologyInstance->addLog(
            'Public key in unknown format (printable ASCII but not PEM or hex)',
            Metrology::LOG_LEVEL_WARNING,
            __METHOD__,
            'conv008'
        );
        return false;
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::encryptTo()
     */
    public function encryptTo(string $data, ?string $publicKey): string {
        if ($data === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for asymmetric encryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'encTo001'
            );
            return '';
        }

        if ($publicKey === null) {
            $this->_metrologyInstance->addLog(
                'Null public key for asymmetric encryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'encTo002'
            );
            return '';
        }

        try {
            // Convert public key
            $pubKeyBin = $this->_convertPublicKeyToBinary($publicKey);
            if ($pubKeyBin === false) {
                return '';
            }

            // Check key type by size.
            // Une clé publique de 32 octets est une clé X25519 : c'est le
            // contrat de l'opération (chiffrer). Les clés ed25519, de même
            // taille, ne sont pas chiffrables avec sodium et sont rejetées
            // d'autant mieux qu'elles ne relèvent pas de cet usage.
            $keyLength = strlen($pubKeyBin);

            if ($keyLength === \SODIUM_CRYPTO_BOX_PUBLICKEYBYTES) {
                // X25519 : boîte scellée, avec clé éphémère interne.
                // Format de sortie : clé publique éphémère || texte chiffré.
                return \sodium_crypto_box_seal($data, $pubKeyBin);
            } else {
                // Might be RSA or other - not supported in pure Sodium
                $this->_metrologyInstance->addLog(
                    'Unsupported key type for encryption: ' . $keyLength . ' bytes',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'encTo004'
                );
                return '';
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in asymmetric encryption: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'encTo005'
            );
            return '';
        }
    }

    /**
     * {@inheritDoc}
     * @see CryptoBackendInterface::decryptTo()
     */
    public function decryptTo(string $code, ?string $privateKey, ?string $password): string {
        if ($code === '') {
            $this->_metrologyInstance->addLog(
                'Empty data for asymmetric decryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'decTo001'
            );
            return '';
        }

        if ($privateKey === null) {
            $this->_metrologyInstance->addLog(
                'Null private key for asymmetric decryption',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'decTo002'
            );
            return '';
        }

        try {
            // Convert private key
            $privKeyBin = $this->_convertPrivateKey($privateKey, $password);
            if ($privKeyBin === false) {
                return '';
            }

            $keyLength = strlen($privKeyBin);

            if ($keyLength === \SODIUM_CRYPTO_BOX_SECRETKEYBYTES) {
                // Clé privée X25519 : ouverture d'une boîte scellée.
                // L'ouverture exige le couple (secrète||publique), la clé
                // publique se recalcule depuis la clé secrète.
                $keyPair = $privKeyBin . \sodium_crypto_box_publickey_from_secretkey($privKeyBin);

                $plaintext = \sodium_crypto_box_seal_open($code, $keyPair);
                \sodium_memzero($keyPair);

                if ($plaintext === false) {
                    $this->_metrologyInstance->addLog(
                        'Sealed box decryption failed (authentication error)',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'decTo004'
                    );
                    return '';
                }

                return $plaintext;
            } else {
                $this->_metrologyInstance->addLog(
                    'Unsupported private key type for decryption: ' . $keyLength . ' bytes',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'decTo005'
                );
                return '';
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Exception in asymmetric decryption: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'decTo006'
            );
            return '';
        }
    }

    /**
     * Convert private key to binary format
     */
    private function _convertPrivateKey(string $privateKey, ?string $password): string|false {
        // Clé privée sodium, encapsulée 'sod1.' ou historique hexadécimale :
        // le mode dit si une enveloppe doit être ouverte avec le mot de passe.
        $parsedKey = $this->_parsePrivateKey($privateKey);
        if ($parsedKey !== false) {
            if ($parsedKey['mode'] !== self::KEY_MODE_WRAPPED) {
                return \hex2bin($parsedKey['hex']);
            }
            if ($password === null || $password === '') {
                $this->_metrologyInstance->addLog(
                    'Password required for wrapped private key',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'pkey004'
                );
                return false;
            }
            return $this->_unwrapSecretKey($parsedKey['hex'], $password);
        }

        if (str_starts_with($privateKey, '-----BEGIN')) {
            // PEM format - this is complex, we'd need proper PEM parsing
            // For now, we'll skip password-protected PEM keys
            if ($password !== null && $password !== '') {
                $this->_metrologyInstance->addLog(
                    'Password-protected PEM keys not supported in Sodium implementation',
                    Metrology::LOG_LEVEL_WARNING,
                    __METHOD__,
                    'pkey001'
                );
                return false;
            }
            
            // More robust PEM extraction
            $normalizedPem = preg_replace('/\s+/', '', $privateKey);
            if (preg_match('/-----BEGIN(.*?)-----(.*?)-----END(.*?)-----/', $normalizedPem, $matches)) {
                return \base64_decode($matches[2], true);
            }
            
            // Alternative approach
            $beginPos = strpos($privateKey, '-----BEGIN');
            $endPos = strrpos($privateKey, '-----END');
            if ($beginPos !== false && $endPos !== false && $endPos > $beginPos) {
                $content = substr($privateKey, $beginPos + 11, $endPos - ($beginPos + 11));
                $content = preg_replace('/-----BEGIN.*?-----/', '', $content);
                $content = preg_replace('/-----END.*?-----/', '', $content);
                $content = trim($content);
                return \base64_decode($content, true);
            }
            return false;
        }

        // Try hex
        $bin = \sodium_hex2bin($privateKey);
        if ($bin !== false) {
            return $bin;
        }

        // Try base64
        $bin = \base64_decode($privateKey);
        if ($bin !== false) {
            return $bin;
        }

        return false;
    }

    /**
     * {@inheritDoc}
     * @param string $password
     * @param string $algo
     * @param int    $size
     * @see CryptoBackendInterface::newAsymmetricKeys()
     */
    public function newAsymmetricKeys(string $password = '', string $algo = '', int $size = 0): array {
        try {
            // For now, we'll generate Ed25519 keys by default
            // Ed25519 is excellent for signing, X25519 for encryption
            
            // Si l'algo contient x25519, c'est une clé de chiffrement.
            // La vérification doit être faite avant ed25519 car 'x25519' contient '25519'.
            if ($algo !== '' && str_contains($algo, 'x25519')) {
                // Generate X25519 key pair for encryption
                $keyPair = \sodium_crypto_box_keypair();

                $publicKey = \sodium_crypto_box_publickey($keyPair);
                $privateKey = \sodium_crypto_box_secretkey($keyPair);

                if ($password !== '') {
                    $wrapped = $this->_wrapSecretKey($privateKey, $password);
                    if ($wrapped === false) {
                        return [];
                    }
                    $privateKey = self::KEY_PREFIX . 'x25519.256.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
                } else {
                    $privateKey = self::KEY_PREFIX . 'x25519.256.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($privateKey);
                }

                return [
                    'private' => $privateKey,
                    'public' => self::KEY_PREFIX . 'x25519.256.' . self::KEY_MODE_PUB . '.' . \sodium_bin2hex($publicKey),
                ];
            } elseif ($algo === '' || str_contains($algo, 'ed25519')) {
                // Generate Ed25519 key pair
                $keyPair = \sodium_crypto_sign_keypair();

                $publicKey = \sodium_crypto_sign_publickey($keyPair);
                $privateKey = \sodium_crypto_sign_secretkey($keyPair);

                // Si un mot de passe est fourni, la clé privée est chiffrée
                // dans une enveloppe sel||nonce||texte chiffré.
                if ($password !== '') {
                    $wrapped = $this->_wrapSecretKey($privateKey, $password);
                    if ($wrapped === false) {
                        return [];
                    }
                    $privateKey = self::KEY_PREFIX . 'ed25519.256.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
                } else {
                    $privateKey = self::KEY_PREFIX . 'ed25519.256.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($privateKey);
                }

                return [
                    'private' => $privateKey,
                    'public' => self::KEY_PREFIX . 'ed25519.256.' . self::KEY_MODE_PUB . '.' . \sodium_bin2hex($publicKey),
                ];
            } else {
                // For RSA, fall back to OpenSSL or return empty
                $this->_metrologyInstance->addLog(
                    'RSA key generation not implemented in Sodium, use OpenSSL',
                    Metrology::LOG_LEVEL_WARNING,
                    __METHOD__,
                    'keys001'
                );
                return [];
            }
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Key generation failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'keys002'
            );
            return [];
        }
    }

    /**
     * Analyse une clé privée.
     * Formats acceptés :
     *   - encapsulée : 'sod1.<algo>.<mode>.<hex>' ;
     *   - historique : hexadécimal nu, clé brute ou enveloppe chiffrée.
     * Le mode d'une clé historique se déduit de sa taille.
     *
     * @param string $privateKey
     * @return array|false array('algo', 'mode', 'hex'), ou false
     */
    private function _parsePrivateKey(string $privateKey): array|false {
        if (str_starts_with($privateKey, self::KEY_PREFIX)) {
            $parts = explode('.', $privateKey);
            if (count($parts) < 4) {
                return false;
            }
            $hex = (string)array_pop($parts);
            $mode = (string)array_pop($parts);
            array_shift($parts);
            $algo = implode('.', $parts);
            if ($algo === ''
                || !in_array($mode, array(self::KEY_MODE_RAW, self::KEY_MODE_WRAPPED), true)
                || !ctype_xdigit($hex)
            ) {
                return false;
            }
            return array('algo' => $algo, 'mode' => $mode, 'hex' => $hex);
        }
        if (!ctype_xdigit($privateKey)) {
            return false;
        }
        $bin = \hex2bin($privateKey);
        if ($bin === false) {
            return false;
        }
        $mode = (strlen($bin) === \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
                || strlen($bin) === \SODIUM_CRYPTO_BOX_SECRETKEYBYTES)
            ? self::KEY_MODE_RAW : self::KEY_MODE_WRAPPED;
        return array('algo' => '', 'mode' => $mode, 'hex' => $privateKey);
    }

    /**
     * Analyse une clé publique.
     * Formats acceptés :
     *   - encapsulée : 'sod1.<algo>.pub.<hex>' ;
     *   - historique : hexadécimal nu.
     *
     * @param string $publicKey
     * @return array|false array('algo', 'hex'), ou false
     */
    private function _parsePublicKey(string $publicKey): array|false {
        if (str_starts_with($publicKey, self::KEY_PREFIX)) {
            $parts = explode('.', $publicKey);
            if (count($parts) < 4) {
                return false;
            }
            $hex = (string)array_pop($parts);
            $mode = (string)array_pop($parts);
            array_shift($parts);
            $algo = implode('.', $parts);
            if ($algo === ''
                || $mode !== self::KEY_MODE_PUB
                || !ctype_xdigit($hex)
            ) {
                return false;
            }
            return array('algo' => $algo, 'hex' => $hex);
        }
        if (!ctype_xdigit($publicKey)) {
            return false;
        }
        return array('algo' => '', 'hex' => $publicKey);
    }

    /**
     * Chiffre une clé privée sodium dans une enveloppe protégée par mot de passe.
     * Format hexadécimal : sel pwhash (16 octets) || nonce secretbox (24 octets) || texte chiffré.
     *
     * @param string $secretKeyBin Clé privée en binaire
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
                'Wrap secret key failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'wrap001'
            );
            return false;
        }
    }

    /**
     * Déchiffre une enveloppe de clé privée protégée par mot de passe.
     *
     * @param string $privateKeyHex Enveloppe en hexadécimal
     * @param string $password Mot de passe
     * @return string|false Clé privée en binaire, ou false si problème
     */
    private function _unwrapSecretKey(string $privateKeyHex, string $password): string|false {
        try {
            $bin = \hex2bin($privateKeyHex);
            if ($bin === false) {
                return false;
            }
            $saltLength = \SODIUM_CRYPTO_PWHASH_SALTBYTES;
            $nonceLength = \SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            if (strlen($bin) <= $saltLength + $nonceLength) {
                return false;
            }
            $salt = substr($bin, 0, $saltLength);
            $nonce = substr($bin, $saltLength, $nonceLength);
            $ciphertext = substr($bin, $saltLength + $nonceLength);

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
                'Unwrap secret key failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                'wrap002'
            );
            return false;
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
            $parsedKey = $this->_parsePrivateKey($privateKey);
            if ($parsedKey === false) {
                return false;
            }

            // Clé non chiffrée : le mot de passe doit être vide.
            if ($parsedKey['mode'] === self::KEY_MODE_RAW) {
                $bin = \hex2bin($parsedKey['hex']);
                if ($bin === false) {
                    return false;
                }
                if (strlen($bin) !== \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
                    && strlen($bin) !== \SODIUM_CRYPTO_BOX_SECRETKEYBYTES
                ) {
                    return false;
                }
                return $password === '';
            }

            // Enveloppe chiffrée : le mot de passe doit déchiffrer la clé.
            $secret = $this->_unwrapSecretKey($parsedKey['hex'], $password);
            if ($secret === false) {
                return false;
            }
            return strlen($secret) === \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
                || strlen($secret) === \SODIUM_CRYPTO_BOX_SECRETKEYBYTES;
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Password check failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_DEBUG,
                __METHOD__,
                'pwd001'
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
                'Null parameter for password change',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'chpwd001'
            );
            return '';
        }

        try {
            $parsedKey = $this->_parsePrivateKey($privateKey);
            if ($parsedKey === false) {
                $this->_metrologyInstance->addLog(
                    'Invalid private key format for password change',
                    Metrology::LOG_LEVEL_ERROR,
                    __METHOD__,
                    'chpwd004'
                );
                return '';
            }

            // Clé non chiffrée : l'ancien mot de passe doit être vide.
            if ($parsedKey['mode'] === self::KEY_MODE_RAW) {
                $secret = \hex2bin($parsedKey['hex']);
                if ($secret === false) {
                    $this->_metrologyInstance->addLog(
                        'Invalid private key format for password change',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'chpwd004'
                    );
                    return '';
                }
                if ($oldPassword !== '') {
                    $this->_metrologyInstance->addLog(
                        'Old password given for an unencrypted key',
                        Metrology::LOG_LEVEL_WARNING,
                        __METHOD__,
                        'chpwd005'
                    );
                    \sodium_memzero($secret);
                    return '';
                }
            } else {
                // Clé chiffrée : déchiffrer avec l'ancien mot de passe.
                if ($oldPassword === '') {
                    $this->_metrologyInstance->addLog(
                        'Empty old password for an encrypted key',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'chpwd006'
                    );
                    return '';
                }
                $secret = $this->_unwrapSecretKey($parsedKey['hex'], $oldPassword);
                if ($secret === false
                    || (strlen($secret) !== \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES
                        && strlen($secret) !== \SODIUM_CRYPTO_BOX_SECRETKEYBYTES)) {
                    $this->_metrologyInstance->addLog(
                        'Failed to decrypt private key with old password',
                        Metrology::LOG_LEVEL_ERROR,
                        __METHOD__,
                        'chpwd002'
                    );
                    return '';
                }
            }

            // Algo : porté par la clé, ou déduit de la taille du secret.
            $algo = $parsedKey['algo'];
            if ($algo === '') {
                $algo = (strlen($secret) === \SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) ? 'ed25519.256' : 'x25519.256';
            }

            if ($newPassword === '') {
                $plainKey = self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_RAW . '.' . \sodium_bin2hex($secret);
                \sodium_memzero($secret);
                return $plainKey;
            }
            $wrapped = $this->_wrapSecretKey($secret, $newPassword);
            \sodium_memzero($secret);
            return $wrapped === false
                ? ''
                : self::KEY_PREFIX . $algo . '.' . self::KEY_MODE_WRAPPED . '.' . $wrapped;
        } catch (\Throwable $e) {
            $this->_metrologyInstance->addLog(
                'Password change failed: ' . $e->getMessage(),
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                'chpwd003'
            );
            return '';
        }
    }
}
