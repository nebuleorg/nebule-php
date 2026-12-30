<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Crypto extends Functions implements CryptoInterface
{
    public const array SESSION_SAVED_VARS = array(
            '_listClasses',
            '_listTypes',
            '_listInstances',
    );

    public const int RANDOM_PSEUDO = 1;
    public const int RANDOM_STRONG = 2;
    public const int TYPE_HASH = 1;
    public const int TYPE_SYMMETRIC = 2;
    public const int TYPE_ASYMMETRIC = 3;
    // Usage d'un algorithme asymétrique. Un algo de usage 'crypt' seul ne
    // peut pas être l'algo d'une entité : une entité signe ses liens.
    public const string USAGE_SIGN = 'sign';
    public const string USAGE_CRYPT = 'crypt';
    public const string USAGE_BOTH = 'both';

    // Priorités statiques des libs cryptographiques : plus haute = préférée
    // quand plusieurs libs supportent le même algorithme. Pqc ne porte que
    // des algos de signature que les autres libs n'ont pas : sa priorité
    // basse lui évite surtout d'être l'instance par défaut sans besoin.
    public const array LIBRARY_PRIORITIES = array(
        'sodium' => 100,
        'openssl' => 80,
        'pqc' => 50,
        'software' => 10,
    );

    // Libs de secours : implémentations théoriques, plus lentes, voire moins
    // sûres. Elles ne sont choisies que si aucune autre lib ne supporte l'algo.
    public const array RESCUE_LIBRARIES = array(
        'software',
    );

    // Nombre de mesures pour le départage de vitesse entre libs de même priorité.
    public const int SPEED_TEST_ITERATIONS = 10;

    private ?CryptoBackendInterface $_defaultInstance = null;
    private array $_registryAlgorithms = array();

    public function __toString(): string
    {
        return self::TYPE;
    }

    protected function _initialisation(): void
    {
        foreach (get_declared_classes() as $class) {
            if (str_starts_with($class, __NAMESPACE__ . '\\Crypto')
                && $class != get_class($this)
                && is_subclass_of($class, CryptoBackendInterface::class)) {
                try {
                    $this->_initSubInstance($class);
                } catch (\Throwable $e) {
                    // Un backend indisponible ne doit pas bloquer le chargement
                    // de la librairie : on le ignore et le registre s'en passe.
                    $this->_metrologyInstance->addLog('crypto backend unavailable ' . $class . ' : ' . $e->getMessage(), Metrology::LOG_LEVEL_WARNING, __METHOD__, '1a57843c');
                    continue;
                }
                $this->_metrologyInstance->addLog('add crypto class ' . $class, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '53556863');
            }
        }

        $this->_defaultInstance = $this->_resolveDefaultInstance();
        $this->_registryAlgorithms = $this->_buildAlgorithmRegistry();
        if ($this->_defaultInstance !== null) {
            $this->_ready = true;
        }
    }

    /**
     * Résout l'instance par défaut : la lib de plus haute priorité disponible.
     * Elle sert de repli aux dispatch d'algorithmes inconnus, jamais de routage principal.
     *
     * @return CryptoBackendInterface|null
     */
    private function _resolveDefaultInstance(): ?CryptoBackendInterface
    {
        $libs = self::LIBRARY_PRIORITIES;
        arsort($libs);
        foreach ($libs as $lib => $priority) {
            if (isset($this->_listInstances[$lib])) {
                $this->_metrologyInstance->addLog('default crypto instance ' . $lib, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '4c6d1e52');
                return $this->_listInstances[$lib];
            }
        }
        if ($this->_listInstances !== array()) {
            return $this->_listInstances[array_key_first($this->_listInstances)];
        }
        $this->_metrologyInstance->addLog('no crypto backend instance found', Metrology::LOG_LEVEL_ERROR, __METHOD__, '5e7f2a13');
        return null;
    }

    /**
     * Construit le registre des algorithmes à partir des capacités déclarées
     * par les libs, complétées d'auto-tests peu coûteux (hash, symétrique).
     * Chaque entrée donne la lib retenue pour router l'algorithme :
     * les opérations appariées (chiffrer/déchiffrer, signer/vérifier) suivent
     * la même entrée, donc la même implémentation et le même format de sortie.
     *
     * Les auto-tests asymétriques ne sont pas joués ici : certaines
     * implémentations génèrent des clés, ce qui est trop coûteux au chargement.
     *
     * @return array
     */
    private function _buildAlgorithmRegistry(): array
    {
        $registry = array();
        foreach ($this->_listInstances as $lib => $instance) {
            foreach (array(self::TYPE_HASH, self::TYPE_SYMMETRIC, self::TYPE_ASYMMETRIC) as $type) {
                foreach ($instance->getAlgorithmList($type) as $algo) {
                    $registry[$algo]['type'] = $type;
                    $registry[$algo]['libs'][$lib] = null; // Statut d'auto-test : null = non testé.
                }
            }
        }

        // Usage des algos asymétriques : fusion des déclarations des libs.
        foreach ($registry as $algo => &$entry) {
            if ($entry['type'] === self::TYPE_ASYMMETRIC) {
                $entry['usage'] = $this->_mergeAlgorithmUsage($algo, $entry['libs']);
            }
        }
        unset($entry);

        foreach ($registry as $algo => &$entry) {
            if ($entry['type'] === self::TYPE_ASYMMETRIC) {
                continue;
            }
            foreach (array_keys($entry['libs']) as $lib) {
                $instance = $this->_listInstances[$lib] ?? null;
                $tested = ($instance !== null) && $instance->checkFunction($algo, $entry['type']);
                $entry['libs'][$lib] = $tested;
                if (!$tested) {
                    $this->_metrologyInstance->addLog('self test failed ' . $algo . ' on ' . $lib, Metrology::LOG_LEVEL_WARNING, __METHOD__, '94d2e6f0');
                }
            }
        }
        unset($entry);

        foreach (array_keys($registry) as $algo) {
            $registry[$algo]['impl'] = $this->_resolveAlgorithmImplementation($algo, $registry[$algo]);
            $this->_metrologyInstance->addLog('registry ' . $algo . ' -> ' . $registry[$algo]['impl'], Metrology::LOG_LEVEL_DEBUG, __METHOD__, '608f3c25');
        }
        return $registry;
    }

    /**
     * Fusionne l'usage d'un algo asymétrique déclaré par les libs qui le
     * portent. 'both' l'emporte ; des usages 'sign' et 'crypt' distincts se
     * combinent en 'both'. Une lib qui ne déclare rien ne pèse pas.
     *
     * @param string $algo
     * @param array $libs Liste des libs de l'entrée de registre
     * @return string 'sign', 'crypt', 'both', ou ''
     */
    private function _mergeAlgorithmUsage(string $algo, array $libs): string
    {
        $usage = '';
        foreach (array_keys($libs) as $lib) {
            $instance = $this->_listInstances[$lib] ?? null;
            if ($instance === null) {
                continue;
            }
            $declared = $instance->getAlgorithmUsage($algo);
            if ($declared === '') {
                continue;
            }
            if ($usage === '') {
                $usage = $declared;
            } elseif ($usage !== $declared) {
                $usage = self::USAGE_BOTH;
            }
        }
        return $usage;
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getAlgorithmUsage()
     */
    public function getAlgorithmUsage(string $algo): string
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        return $this->_registryAlgorithms[$algo]['usage'] ?? '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::checkAlgorithmCanSign()
     */
    public function checkAlgorithmCanSign(string $algo): bool
    {
        $usage = $this->getAlgorithmUsage($algo);
        return $usage === self::USAGE_SIGN || $usage === self::USAGE_BOTH;
    }

    /**
     * Retient la lib qui portera un algorithme.
     * Les libs de secours passent après toutes les autres. Si plusieurs libs
     * de même priorité restent en lice sur un hash, elles sont départagées par
     * une mesure grossière de vitesse : seuls les hashs ont des sorties
     * strictement identiques entre libs, les autres familles tranchent par priorité.
     *
     * @param string $algo
     * @param array $entry
     * @return string Nom de la lib retenue, ou '' si aucune.
     */
    private function _resolveAlgorithmImplementation(string $algo, array $entry): string
    {
        $hasPassing = false;
        foreach ($entry['libs'] as $lib => $tested) {
            if ($tested !== false) {
                $hasPassing = true;
            }
        }

        $candidates = array();
        foreach ($entry['libs'] as $lib => $tested) {
            // Une lib qui échoue son auto-test est écartée si une autre lib
            // le réussit ; sinon toutes restent candidates pour ne pas rendre
            // l'algorithme indisponible sur un simple échec de test.
            if ($tested === false && $hasPassing) {
                continue;
            }
            $priority = self::LIBRARY_PRIORITIES[$lib] ?? 0;
            if (in_array($lib, self::RESCUE_LIBRARIES, true)) {
                $priority -= 1000;
            }
            $candidates[$lib] = $priority;
        }
        if ($candidates === array()) {
            return '';
        }

        arsort($candidates);
        $bestPriority = (int)reset($candidates);
        $bestLibs = array();
        foreach ($candidates as $lib => $priority) {
            if ($priority === $bestPriority) {
                $bestLibs[] = $lib;
            } else {
                break;
            }
        }

        if (count($bestLibs) > 1 && $entry['type'] === self::TYPE_HASH) {
            return $this->_speedTieBreakHash($algo, $bestLibs);
        }
        return $bestLibs[0];
    }

    /**
     * Départage de vitesse entre plusieurs libs supportant le même hash.
     * Mesure volontairement grossière : peu de données, peu d'itérations.
     *
     * @param string $algo
     * @param array $libs
     * @return string Nom de la lib la plus rapide.
     */
    private function _speedTieBreakHash(string $algo, array $libs): string
    {
        $data = str_repeat('nebule', 200);
        $times = array();
        foreach ($libs as $lib) {
            $instance = $this->_listInstances[$lib] ?? null;
            if ($instance === null) {
                continue;
            }
            for ($i = 0; $i < 2; $i++) {
                $instance->hash($data, $algo);
            }
            $best = PHP_FLOAT_MAX;
            for ($i = 0; $i < self::SPEED_TEST_ITERATIONS; $i++) {
                $start = microtime(true);
                $instance->hash($data, $algo);
                $duration = microtime(true) - $start;
                if ($duration < $best) {
                    $best = $duration;
                }
            }
            $times[$lib] = $best;
        }
        asort($times);
        $fastest = (string)array_key_first($times);
        $this->_metrologyInstance->addLog('speed tie break hash ' . $algo . ' -> ' . $fastest, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '83a0f5d1');
        return $fastest;
    }

    /**
     * Retourne l'instance par défaut, ou lève une exception si aucune lib
     * cryptographique n'est disponible. L'instance par défaut n'est jamais
     * la façade elle-même : une opération déléguée en boucle serait infinie.
     *
     * @return CryptoBackendInterface
     */
    private function _getCheckedDefaultInstance(): CryptoBackendInterface
    {
        if ($this->_defaultInstance !== null) {
            return $this->_defaultInstance;
        }
        $this->_metrologyInstance->addLog('no crypto backend available', Metrology::LOG_LEVEL_ERROR, __METHOD__, '72b1d4e9');
        throw new \RuntimeException('no crypto backend available');
    }

    /**
     * Retourne l'instance qui porte un algorithme, selon le registre.
     * En cas d'algorithme inconnu ou mal typé, retombe sur l'instance par
     * défaut : l'opération échouera proprement selon le contrat de l'interface.
     *
     * @param string $algo
     * @param int $type
     * @return CryptoBackendInterface
     */
    private function _getInstanceForAlgorithm(string $algo, int $type): CryptoBackendInterface
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        if ($algo === '') {
            $this->_metrologyInstance->addLog('no algorithm given for dispatch', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3b4a9f60');
            return $this->_getCheckedDefaultInstance();
        }
        if (!isset($this->_registryAlgorithms[$algo])) {
            $this->_metrologyInstance->addLog('unknown algorithm ' . $algo, Metrology::LOG_LEVEL_ERROR, __METHOD__, '0a5c2b41');
            return $this->_getCheckedDefaultInstance();
        }
        $entry = $this->_registryAlgorithms[$algo];
        if ($entry['type'] !== $type) {
            $this->_metrologyInstance->addLog('algorithm type mismatch ' . $algo, Metrology::LOG_LEVEL_ERROR, __METHOD__, '17d3e8a2');
            return $this->_getCheckedDefaultInstance();
        }
        $impl = $entry['impl'];
        if ($impl === '' || !isset($this->_listInstances[$impl])) {
            $this->_metrologyInstance->addLog('no implementation for algorithm ' . $algo, Metrology::LOG_LEVEL_ERROR, __METHOD__, '2f91c7d3');
            return $this->_getCheckedDefaultInstance();
        }
        return $this->_listInstances[$impl];
    }

    /**
     * Retourne l'instance qui porte l'algorithme asymétrique par défaut.
     * Utilisée quand le type de clé ne peut pas être déduit.
     *
     * @return CryptoBackendInterface
     */
    private function _getInstanceForConfiguredAsymmetric(): CryptoBackendInterface
    {
        $algo = '';
        if ($this->_configurationInstance !== null) {
            $algo = $this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm');
        }
        return $this->_getInstanceForAlgorithm($algo, self::TYPE_ASYMMETRIC);
    }

    /**
     * Déduit l'algorithme asymétrique du type de la clé présentée.
     * Le champ RS des liens porte l'algorithme de hash ; l'algorithme
     * asymétrique, lui, vient de la clé : les clés PEM relèvent d'openssl
     * (RSA, EC, DSA), les clés hexadécimales de sodium (ed25519 pour signer,
     * x25519 pour chiffrer).
     * L'usage sert à départager ed25519 et x25519, indiscernables par
     * leur seule taille : 'sign' pour signer/vérifier, 'crypt' pour
     * chiffrer/déchiffrer.
     * Retourne '' si le type ne peut pas être déduit.
     *
     * @param string $key Clé publique ou privée
     * @param string $usage 'sign' ou 'crypt'
     * @return string Nom d'algorithme au sens du registre, ou ''
     */
    private function _detectKeyAlgorithm(string $key, string $usage): string
    {
        if ($key === '') {
            return '';
        }

        // Clé PQC (publique en mode 'pub' ou privée) : le marqueur 'pqc1.'
        // porte l'algo asymétrique.
        if (str_starts_with($key, CryptoPqc::KEY_PREFIX)) {
            $parts = explode('.', $key);
            if (count($parts) >= 4) {
                array_pop($parts);
                array_pop($parts);
                array_shift($parts);
                $keyAlgo = implode('.', $parts);
                if ($this->checkValidAlgorithm($keyAlgo, self::TYPE_ASYMMETRIC)) {
                    return $keyAlgo;
                }
            }
            return '';
        }

        // Clé privée sodium : le marqueur 'sod1.' porte l'algo asymétrique.
        // Sans lui, l'heuristique ci-dessous confond ed25519 et x25519.
        if (str_starts_with($key, CryptoSodium::KEY_PREFIX)) {
            $parts = explode('.', $key);
            if (count($parts) >= 4) {
                array_pop($parts);
                array_pop($parts);
                array_shift($parts);
                $keyAlgo = implode('.', $parts);
                if ($this->checkValidAlgorithm($keyAlgo, self::TYPE_ASYMMETRIC)) {
                    return $keyAlgo;
                }
            }
            return '';
        }

        if (str_starts_with($key, '-----BEGIN')) {
            $res = \openssl_pkey_get_public($key);
            if ($res === false) {
                $res = \openssl_pkey_get_private($key);
            }
            if ($res !== false) {
                $details = \openssl_pkey_get_details($res);
                if ($details !== false && isset($details['type'])) {
                    return match ($details['type']) {
                        \OPENSSL_KEYTYPE_RSA => 'rsa.' . $details['bits'],
                        \OPENSSL_KEYTYPE_DSA => 'dsa.' . $details['bits'],
                        \OPENSSL_KEYTYPE_EC => 'ec.' . (($details['bits'] <= 256) ? 256 : $details['bits']),
                        default => '',
                    };
                }
            }
            return '';
        }

        if (ctype_xdigit($key)) {
            if ($usage === 'crypt') {
                return 'x25519.256';
            }
            return 'ed25519.256';
        }
        return '';
    }

    /**
     * Retourne l'instance qui porte une opération asymétrique sur une clé,
     * selon le type de la clé présentée. Si le type ne peut pas être déduit,
     * ou si l'algo n'est pas au registre, retombe sur l'asymétrique configuré.
     *
     * @param string $key Clé publique ou privée
     * @param string $usage 'sign' ou 'crypt'
     * @return CryptoBackendInterface
     */
    private function _getInstanceForKey(string $key, string $usage): CryptoBackendInterface
    {
        $algo = $this->_detectKeyAlgorithm($key, $usage);
        if ($algo !== ''
            && isset($this->_registryAlgorithms[$algo])
            && $this->_registryAlgorithms[$algo]['type'] === self::TYPE_ASYMMETRIC) {
            return $this->_getInstanceForAlgorithm($algo, self::TYPE_ASYMMETRIC);
        }

        // Clé publique PEM d'un type inconnu de l'extension PHP : c'est le
        // cas des clés PQC, dont la bibliothèque openssl sous-jacente
        // connaît le type mais pas le bind PHP. Le backend pqc vérifie
        // sans nom d'algo : la clé PEM porte son algorithme.
        // Seule une clé publique passe ici : les clés privées PQC portent
        // le marqueur 'pqc1.', et une clé privée PEM illisible sans mot de
        // passe (chiffrée) doit rester sur le backend openssl configuré.
        if (str_starts_with($key, '-----BEGIN PUBLIC KEY-----')
            && isset($this->_listInstances['pqc'])) {
            return $this->_listInstances['pqc'];
        }

        return $this->_getInstanceForConfiguredAsymmetric();
    }

    /**
     * Retourne le registre des algorithmes.
     * Entrée par algorithme : type, libs supportantes avec statut d'auto-test,
     * et lib retenue pour le routage.
     *
     * @return array
     */
    public function getAlgorithmRegistry(): array
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        return $this->_registryAlgorithms;
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getCryptoInstance()
     *
     * La façade route les opérations via son registre : elle est
     * elle-même l'instance cryptographique à utiliser.
     */
    public function getCryptoInstance(): CryptoInterface
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        return $this;
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getCryptoInstanceName()
     */
    public function getCryptoInstanceName(): string
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        return get_class($this);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::checkFunction()
     */
    public function checkFunction(string $algo, int $type): bool
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        if (!isset($this->_registryAlgorithms[$algo])
            || $this->_registryAlgorithms[$algo]['type'] !== $type) {
            return false;
        }

        // Hash et symétrique : les auto-tests ont déjà été joués au chargement.
        if ($type !== self::TYPE_ASYMMETRIC) {
            foreach ($this->_registryAlgorithms[$algo]['libs'] as $lib => $tested) {
                if ($tested === true) {
                    return true;
                }
            }
            return false;
        }

        // Asymétrique : auto-test à la demande. Les libs de secours ne sont
        // testées qu'en dernier recours, leur test peut générer des clés.
        foreach ($this->_registryAlgorithms[$algo]['libs'] as $lib => $tested) {
            if (in_array($lib, self::RESCUE_LIBRARIES, true)) {
                continue;
            }
            $instance = $this->_listInstances[$lib] ?? null;
            if ($instance !== null && $instance->checkFunction($algo, $type)) {
                return true;
            }
        }
        foreach ($this->_registryAlgorithms[$algo]['libs'] as $lib => $tested) {
            if (!in_array($lib, self::RESCUE_LIBRARIES, true)) {
                continue;
            }
            $instance = $this->_listInstances[$lib] ?? null;
            if ($instance !== null && $instance->checkFunction($algo, $type)) {
                return true;
            }
        }
        return false;
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::checkValidAlgorithm()
     */
    public function checkValidAlgorithm(string $algo, int $type): bool
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        return isset($this->_registryAlgorithms[$algo])
            && $this->_registryAlgorithms[$algo]['type'] === $type;
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getAlgorithmList()
     */
    public function getAlgorithmList(int $type): array
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        $list = array();
        foreach ($this->_listInstances as $instance) {
            foreach ($instance->getAlgorithmList($type) as $algo) {
                if (!in_array($algo, $list, true)) {
                    $list[] = $algo;
                }
            }
        }
        return $list;
    }

    // --------------------------------------------------------------------------------

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getRandom()
     */
    public function getRandom(int $size = 32, int $quality = Crypto::RANDOM_PSEUDO): string
    {
        if (!$this->_initialisationSet) {
            $this->initialisation();
        }
        if ($size <= 0) {
            return '';
        }

        $libs = self::LIBRARY_PRIORITIES;
        arsort($libs);

        if ($quality === self::RANDOM_STRONG) {
            // L'aléa fort consomme l'entropie : la lib de plus haute priorité
            // le fournit. Les libs de secours n'en fournissent pas.
            foreach ($libs as $lib => $priority) {
                if (in_array($lib, self::RESCUE_LIBRARIES, true)) {
                    continue;
                }
                if (isset($this->_listInstances[$lib])) {
                    return $this->_listInstances[$lib]->getRandom($size, $quality);
                }
            }
            $this->_metrologyInstance->addLog('no strong random backend available', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'a3f5c1d8');
            return '';
        }

        // L'aléa pseudo n'a pas besoin d'entropie : les libs de secours sont
        // privilégiées pour économiser les sources fortes.
        foreach (self::RESCUE_LIBRARIES as $lib) {
            if (isset($this->_listInstances[$lib])) {
                return $this->_listInstances[$lib]->getRandom($size, $quality);
            }
        }
        foreach ($libs as $lib => $priority) {
            if (isset($this->_listInstances[$lib])) {
                return $this->_listInstances[$lib]->getRandom($size, $quality);
            }
        }
        $this->_metrologyInstance->addLog('no pseudo random backend available', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'b4e9d2f7');
        return '';
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::getEntropy()
     */
    public function getEntropy(string &$data): float
    {
        return CryptoSoftware::getEntropyStatic($data);
    }

    // --------------------------------------------------------------------------------

    /**
     * {@inheritDoc}
     * @see CryptoInterface::hash()
     */
    public function hash(string $data, string $algo = ''): string
    {
        if ($algo === '') {
            $algo = \Nebule\Library\References::REFERENCE_CRYPTO_HASH_ALGORITHM;
        }
        return $this->_getInstanceForAlgorithm($algo, self::TYPE_HASH)->hash($data, $algo);
    }

    // --------------------------------------------------------------------------------

    /**
     * {@inheritDoc}
     * @see CryptoInterface::encrypt()
     */
    public function encrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string
    {
        return $this->_getInstanceForAlgorithm($algo, self::TYPE_SYMMETRIC)->encrypt($data, $algo, $hexKey, $hexIV);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::deriveIV()
     */
    public function deriveIV(string $key, string $context = '', int $size = 16): string
    {
        if ($key === ''
            || $context === ''
            || $size <= 0
        ) {
            $this->_metrologyInstance->addLog(
                'Invalid argument to derive IV',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '7a11e5f2'
            );
            return '';
        }

        $mac = hash_hmac('sha256', \Nebule\Library\References::REFERENCE_DERIVE_IV . $context, $key, true);
        if ($mac === false) {
            $this->_metrologyInstance->addLog(
                'Error computing HMAC to derive IV',
                Metrology::LOG_LEVEL_ERROR,
                __METHOD__,
                '9b32c8d4'
            );
            return '';
        }

        return substr(bin2hex($mac), 0, $size * 2);
    }

    // --------------------------------------------------------------------------------

    /**
     * {@inheritDoc}
     * @see CryptoInterface::decrypt()
     */
    public function decrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string
    {
        return $this->_getInstanceForAlgorithm($algo, self::TYPE_SYMMETRIC)->decrypt($data, $algo, $hexKey, $hexIV);
    }

    // --------------------------------------------------------------------------------

    /**
     * {@inheritDoc}
     * @see CryptoInterface::sign()
     */
    public function sign(string $data, string $privateKey, string $privatePassword, string $algo = ''): string
    {
        return $this->_getInstanceForKey($privateKey, 'sign')->sign($data, $privateKey, $privatePassword, $algo);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::verify()
     */
    public function verify(string $data, string $sign, string $publicKey, string $algo): bool
    {
        // Le paramètre $algo est l'algorithme de hash du champ RS. L'algorithme
        // asymétrique est déduit du type de la clé publique présentée.
        return $this->_getInstanceForKey($publicKey, 'sign')->verify($data, $sign, $publicKey, $algo);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::encryptTo()
     */
    public function encryptTo(string $data, ?string $publicKey): string
    {
        if ($publicKey === null) {
            return '';
        }
        return $this->_getInstanceForKey($publicKey, 'crypt')->encryptTo($data, $publicKey);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::decryptTo()
     */
    public function decryptTo(string $code, ?string $privateKey, ?string $password): string
    {
        if ($privateKey === null) {
            return '';
        }
        return $this->_getInstanceForKey($privateKey, 'crypt')->decryptTo($code, $privateKey, $password);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::newAsymmetricKeys()
     */
    public function newAsymmetricKeys(string $password = '', string $algo = '', int $size = 0): array
    {
        $registryAlgo = $algo;
        if ($registryAlgo === '') {
            if ($this->_configurationInstance !== null) {
                $registryAlgo = $this->_configurationInstance->getOptionAsString('cryptoAsymmetricAlgorithm');
            }
        } elseif ($size > 0 && !str_contains($registryAlgo, '.')) {
            // Un algo sans taille, comme 'rsa' avec $size=2048, se complète
            // en 'rsa.2048' pour chercher dans le registre.
            $registryAlgo = $registryAlgo . '.' . $size;
        }
        return $this->_getInstanceForAlgorithm($registryAlgo, self::TYPE_ASYMMETRIC)
            ->newAsymmetricKeys($password, $algo, $size);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::checkPrivateKeyPassword()
     */
    public function checkPrivateKeyPassword(?string $privateKey, ?string $password): bool
    {
        if ($privateKey === null) {
            return false;
        }
        return $this->_getInstanceForKey($privateKey, 'sign')->checkPrivateKeyPassword($privateKey, $password);
    }

    /**
     * {@inheritDoc}
     * @see CryptoInterface::changePrivateKeyPassword()
     */
    public function changePrivateKeyPassword(?string $privateKey, ?string $oldPassword, ?string $newPassword): string
    {
        if ($privateKey === null) {
            return '';
        }
        return $this->_getInstanceForKey($privateKey, 'sign')->changePrivateKeyPassword($privateKey, $oldPassword, $newPassword);
    }
}
