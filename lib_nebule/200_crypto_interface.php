<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
/**
 * Interface d'un backend cryptographique : opérations pures seulement.
 * Une classe l'implémentant est enregistrée par la façade Crypto qui
 * construit le registre des algorithmes à partir des capacités déclarées
 * et route chaque algorithme vers le backend qui le porte.
 * Les backends n'ont pas à connaître la façade : ils étendent Functions,
 * pas Crypto.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
interface CryptoBackendInterface
{
    /**
     * Check if the cryptographique function has the correct return value.
     *
     * @param string $algo
     * @param int $type
     * @return bool
     */
    public function checkFunction(string $algo, int $type): bool;

    /**
     * Check if the cryptographique function is supported.
     *
     * @param string $algo
     * @param int $type
     * @return bool
     */
    public function checkValidAlgorithm(string $algo, int $type): bool;

    /**
     * Get a list of supported cryptographique function by type.
     * C'est la déclaration de capacités que la façade agrège dans son registre.
     *
     * @param int $type
     * @return array
     */
    public function getAlgorithmList(int $type): array;

    /**
     * Get the usage of an asymmetric algorithm.
     * C'est la déclaration de capacité que la façade fusionne dans son
     * registre : 'sign' pour signer, 'crypt' pour chiffrer, 'both' pour
     * les deux. Un algo de usage 'crypt' ne peut pas être une entité.
     *
     * @param string $algo
     * @return string 'sign', 'crypt', 'both', ou '' si inconnu
     */
    public function getAlgorithmUsage(string $algo): string;

    // --------------------------------------------------------------------------------

    /**
     * Get $size octets of a random string in raw form (strong) or in hexadecimal form (pseudo).
     * The quality of a random sequence can be selected with strong or pseudo random.
     * But to save precious entropy, you have to use pseudo random in all cases where you do not absolutely need strong random.
     * If problem, return an empty string.
     *
     * @param int $size
     * @param int $quality
     * @return string
     */
    public function getRandom(int $size = 32, int $quality = Crypto::RANDOM_PSEUDO): string;

    /**
     * Get the value of the data entropy.
     *
     * @param string $data
     * @return float
     */
    public function getEntropy(string &$data): float;

    // --------------------------------------------------------------------------------

    /**
     * Get the hash value for $data with a specified hash algorithm.
     * If problem, return an empty string.
     *
     * @param string $data
     * @param string $algo
     * @return string
     */
    public function hash(string $data, string $algo = ''): string;

    // --------------------------------------------------------------------------------

    /**
     * Get encrypted $data with specified cryptographic algorithm, key in hexadecimal and IV in hexadecimal.
     * If problem, return an empty string.
     *
     * @param string $data
     * @param string $algo
     * @param string $hexKey
     * @param string $hexIV
     * @return string
     */
    public function encrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string;

    /**
     * Get unencrypted data with specified cryptographic algorithm, key in hexadecimal and IV in hexadecimal.
     * If problem, return an empty string.
     *
     * @param string $data
     * @param string $algo
     * @param string $hexKey
     * @param string $hexIV
     * @return string
     */
    public function decrypt(string $data, string $algo, string $hexKey, string $hexIV = ''): string;

    // --------------------------------------------------------------------------------

    /**
     * Get sign value of $data with a private key (not EID).
     * The $algo argument is the hash algorithm used inside the signature, as
     * written in the RS field of links. The asymmetric algorithm is deduced
     * from the type of the presented private key. If $algo is empty, the
     * default hash algorithm from configuration is used.
     * If problem, return an empty string.
     *
     * @param string $data
     * @param string $privateKey
     * @param string $privatePassword
     * @param string $algo
     * @return string
     */
    public function sign(string $data, string $privateKey, string $privatePassword, string $algo = ''): string;

    /**
     * Verify sign value of data with a public key (not EID).
     * The $algo argument is the hash algorithm used inside the signature, as
     * written in the RS field of links. The asymmetric algorithm is deduced
     * from the type of the presented public key.
     * If problem, return false.
     *
     * @param string $data
     * @param string $sign
     * @param string $publicKey
     * @param string $algo
     * @return bool
     */
    public function verify(string $data, string $sign, string $publicKey, string $algo): bool;

    /**
     * Encode $data with a public key (not EID).
     * Data has a maximum size minus padding to pass without a split.
     * If problem, return an empty string.
     *
     * @param string $data
     * @param ?string $publicKey
     * @return string
     */
    public function encryptTo(string $data, ?string $publicKey): string;

    /**
     * Decode $data with a private key (not EID).
     * Data has a maximum size minus padding to pass without a split.
     * If problem, return an empty string.
     *
     * @param string $code
     * @param ?string $privateKey
     * @param ?string $password
     * @return string
     */
    public function decryptTo(string $code, ?string $privateKey, ?string $password): string;

    /**
     * Generate a new asymmetric cryptographic bi-key.
     * If problem, return an empty array.
     *
     * @param string $password
     * @param string $algo
     * @param int    $size
     * @return array
     */
    public function newAsymmetricKeys(string $password = '', string $algo = '', int $size = 0): array;

    /**
     * Check the password on a private key (not EID).
     *
     * @param ?string $privateKey
     * @param ?string $password
     * @return bool
     */
    public function checkPrivateKeyPassword(?string $privateKey, ?string $password): bool;

    /**
     * Change the password on a private key (not EID).
     * If problem, return an empty string.
     *
     * @param ?string $privateKey
     * @param ?string $oldPassword
     * @param ?string $newPassword
     * @return string
     */
    public function changePrivateKeyPassword(?string $privateKey, ?string $oldPassword, ?string $newPassword): string;
}

/**
 * Interface de la façade cryptographique : les opérations d'un backend,
 * plus la gestion des instances. C'est le contrat exposé au reste de la
 * bibliothèque et aux applications, voir nebule::getCryptoInstance().
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
interface CryptoInterface extends CryptoBackendInterface
{
    /**
     * Return the crypto instance to use. La façade route les opérations
     * via son registre : elle est elle-même cette instance.
     *
     * @return CryptoInterface
     */
    public function getCryptoInstance(): CryptoInterface;

    /**
     * Return the crypto class name to use.
     *
     * @return string
     */
    public function getCryptoInstanceName(): string;

    /**
     * Retourne l'état de préparation'.
     *
     * @return bool
     */
    public function getReady(): bool;

    /**
     * Derive a deterministic IV from the encryption key and a context (ex: the OID of the encrypted object).
     * The derivation is a HMAC with a fixed label for domain separation, so the IV never needs
     * to be transmitted: both parts can recompute it. The IV is unique per key and per context,
     * and unpredictable without the key.
     * If problem, return an empty string.
     *
     * @param string $key     Binary key material used as the HMAC secret key.
     * @param string $context Context bound to the derivation, typically the OID of the protected object.
     * @param integer $size   Size of the IV in octets. By default, the size of an AES block.
     * @return string         The IV in hexadecimal.
     */
    public function deriveIV(string $key, string $context = '', int $size = 16): string;

    /**
     * Retourne l'usage fusionné d'un algorithme asymétrique du registre :
     * 'sign', 'crypt', 'both', ou '' si l'algo n'y est pas.
     *
     * @param string $algo
     * @return string
     */
    public function getAlgorithmUsage(string $algo): string;

    /**
     * Vérifie qu'un algorithme asymétrique peut signer. C'est la capacité
     * requise pour être l'algo d'une entité : une entité signe les liens
     * de sa création. Un algo de chiffrement seul (ex. x25519.256) ne
     * peut pas être une entité.
     *
     * @param string $algo
     * @return bool
     */
    public function checkAlgorithmCanSign(string $algo): bool;
}



abstract class HelpCrypto {
    public static function echoDocumentationTitles(): void {
        ?>

        <li><a href="#c">C / Confiance</a>
            <ul>
                <li><a href="#cfo">CFO / Fable des Origines</a></li>
                <li><a href="#co">CO / Confiance dans l’Objet</a>
                    <ul>
                        <li><a href="#coe">COE / Confiance dans l'Objet Entité</a></li>
                    </ul>
                </li>
                <li><a href="#cl">CL / Confiance dans le Lien</a></li>
                <li><a href="#ca">CA / Autorités</a>
                    <ul>
                        <li><a href="#cam">CAM / Autorité du tout</a></li>
                        <li><a href="#cams">CAMS / Autorité de la Sécurité</a></li>
                        <li><a href="#camc">CAMC / Autorité du Code</a></li>
                        <li><a href="#cama">CAMA / Autorité de l'Annuaire</a></li>
                        <li><a href="#camt">CAMT / Autorité du Temps</a></li>
                    </ul>
                </li>
                <li><a href="#cac">CAC / Création d'un nouveau puppetmaster</a>
                    <ul>
                        <li><a href="#cacg">CACG / Création graphique via ModuleEntities</a></li>
                        <li><a href="#cacl">CACL / Création par les liens</a></li>
                    </ul>
                </li>
                <li><a href="#cc">CC / Configuration</a>
                    <ul>
                        <li><a href="#cco">CCO / Options</a>
                            <ul>
                                <li><a href="#ccor">CCOR / Réservation</a></li>
                                <li><a href="#ccof">CCOF / Options via Fichier</a></li>
                                <li><a href="#ccol">CCOL / Options via Liens</a></li>
                                <li><a href="#ccos">CCOS / Subordination</a></li>
                            </ul>
                        </li>
                    </ul>
                </li>
                <li><a href="#ce">CE / Confiance dans les Échanges</a>
                    <ul>
                        <li><a href="#cem">CEM / Moyens et Supports</a></li>
                        <li><a href="#cet">CEM / Comportement au Téléchargement</a>
                            <ul>
                                <li><a href="#ceto">CETO / Comportement au Téléchargement d’Objets</a></li>
                                <li><a href="#cetl">CETL / Comportement au Téléchargement de Liens</a></li>
                                <li><a href="#cete">CETE / Comportement au Téléchargement d'Entités</a></li>
                            </ul>
                        </li>
                    </ul>
                </li>
                <li><a href="#ck">CK / Cryptographie</a>
                    <ul>
                        <li><a href="#ckl">CKL / Cryptographie du Lien</a></li>
                        <li><a href="#cko">CKO / Cryptographie de l'Objet</a>
                            <ul>
                                <li><a href="#ckoe">CKOE / Cryptographie de l'Objet - Étapes</a>
                                    <ul>
                                        <li><a href="#ckoes">CKOES / Cryptographie de l'Objet - Étape Chiffrement Symétrique</a></li>
                                        <li><a href="#ckoea">CKOEA / Cryptographie de l'Objet - Étape Chiffrement Asymétrique</a></li>
                                        <li><a href="#ckoee">CKOEE / Cryptographie de l'Objet - Ensemble du Processus</a></li>
                                        <li><a href="#ckoei">CKOEI / Cryptographie de l'Objet - Vecteur Initial</a></li>
                                    </ul>
                                </li>
                                <li><a href="#ckoc">CKOC / Cryptographie de l'Objet - Compression</a></li>
                                <li><a href="#ckot">CKOT / Cryptographie de l'Objet - Type Mime</a></li>
                                <li><a href="#ckor">CKOR / Cryptographie de l'Objet - Résolution de Conflits</a></li>
                            </ul>
                        </li>
                        <li><a href="#cka">CKA / Aléas cryptographiques</a></li>
                    </ul>
                </li>
                <li><a href="#cs">CS / Sociabilité</a></li>
                <li><a href="#cn">CN / Nettoyage, suppression et oubli</a></li>
            </ul>
        </li>
        <?php
    }

    public static function echoDocumentationCore(): void {
        ?>

        <?php Displays::docDispTitle(1, 'c', 'Confiance'); ?>
        <p>La confiance n’est pas quelque chose de palpable, même numériquement. Elle tient à la façon de concevoir
            l’ensemble et au soin mis à le rendre solide : cohérent et résistant. On doit pouvoir compter sur ce que
            l’on a — et être capable de le vérifier soi-même.</p>
        <p>Sous nebule, la confiance n’est ni déclarée ni déléguée : elle est calculable localement. Elle ne repose pas
            sur des <i>méta-données</i> honorées par convention, mais sur des fonctions mathématiques : la prise
            d’empreinte pour l’intégrité, la signature pour l’authenticité, le chiffrement pour la confidentialité.
            En l’absence de découverte mathématique majeure, ces fonctions offrent aujourd’hui une offuscation forte
            et une prise d’empreinte fiable. Toute modification devient impossible
            <span style="font-weight:bold;">si l’on prend le temps de vérifier</span>.</p>
        <p>Trois piliers portent cette confiance :</p>
        <ul>
            <li>l’<b>objet</b>, identifié par l’empreinte de son contenu : sa fiabilité ne dépend d’aucune autorité
                (cf <a href="#co">CO</a>) ;</li>
            <li>le <b>lien</b>, signé par une entité : un acte attesté, historique et infalsifiable
                (cf <a href="#cl">CL</a>) ;</li>
            <li>l’<b>entité</b>, identité dont l’empreinte est la clé publique : elle engage sa clé privée dans
                chaque signature (cf <a href="#coe">COE</a>).</li>
        </ul>
        <p>La confiance est sous-jacente aux objets et aux liens, et elle est <b>choisie</b> plus qu’imposée : les
            autorités qui structurent l’ensemble sont des ancrages désignés, concurrençables et remplaçables, y compris
            le puppetmaster (cf <a href="#ca">CA</a>). Elle est aussi <b>sociale</b> : la forme des liens fait émerger
            du relationnel entre les humains, et c’est ce relationnel qui apporte du sens aux objets et aux liens qui
            les relient (cf <a href="#cs">CS</a>).</p>
        <p>Le reste de cette partie décline cette confiance : la fable des origines en pose la genèse (CFO) ; la
            confiance dans l’objet, dans le lien et dans l’objet entité en sont les trois piliers (CO, CL, COE) ; les
            autorités les structurent (CA) ; la configuration en contrôle les réglages (CC) ; les échanges la propagent
            entre les instances (CE) ; la cryptographie la calcule (CK) ; la sociabilité la relie (CS) ; le nettoyage
            en gère l’oubli (CN).</p>

        <?php Displays::docDispTitle(3, 'cfo', 'Fable des Origines'); ?>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 001 -</span><br />Le premier jour, il créa l'<span style="font-weight:bold;">objet</span>, essence de toute chose.<br />Ainsi la matière de l'information naquit du néant de l'éther binaire.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 010 -</span><br />Le deuxième jour, il créa le <span style="font-weight:bold;">lien</span>, pour les relier tous.<br />Ainsi apparurent les objets à la lumière, ils pouvaient se voir mutuellement.<br />Ainsi l'univers informationnel naquit des objets et des liens.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 011 -</span><br />Le troisième jour, il créa l'<span style="font-weight:bold;">entité</span>.<br />La matière inerte et uniforme devint active et protéiforme.<br />Ainsi la vie naquit de l'univers informationnel.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 100 -</span><br />Le quatrième jour, il créa la <span style="font-weight:bold;">signature</span>.<br />L'univers informationnel s'illumina  du feu des entités attirants inexorablement les objets.<br />Ainsi les nébuleuses naquirent des entités.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 101 -</span><br />Le cinquième jour, il créa le <span style="font-weight:bold;">groupe</span>.<br />A l'intérieur des nébuleuses, les objets se rassemblèrent en orbite autour des groupes.<br />Ainsi les galaxies naquirent des nébuleuses.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 110 -</span><br />Le sixième jour, il créa le <span style="font-weight:bold;">cryptogramme</span>.<br />Pour la première fois, la matière des objets commença à disparaître de la lumière.<br />Ainsi les trous noirs naquirent des galaxies.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 111 -</span><br />Le septième jour, il créa l'<span style="font-weight:bold;">interface</span>.<br />Et permit à l'homme de voir l'univers.<br />Ainsi l'univers fut achevé.</p>
        <p style="text-align:center; margin-bottom:10px;"><span style="font-weight:bold; font-family:monospace;">- 8 -</span><br />Le huitième jour, au nom de lui, l'homme créa la religion.<br />Il s'appropria tous les objets et soumit toutes les entités sous une seule.<br />Ainsi disparut l'univers dans un trou noir super-massif.</p>

        <?php Displays::docDispTitle(2, 'co', 'Confiance dans l’Objet'); ?>
        <p>L’intégrité d’un objet est garantie par les mathématiques qui animent les fonctions de prise d’empreinte cryptographiques, et non pas par une <i>méta-donnée</i> attachée à l’objet. La confidentialité, elle, relève du chiffrement de l’objet (cf <a href="#cko">CKO</a>) et n’intervient pas dans son identification.</p>
        <p>Un objet numérique est identifié par une empreinte ou condensat (hash) numérique. Cette empreinte doit avoir des caractéristiques propres fortes correspondant à des fonctions de prise d’empreinte cryptographiques. C’est à dire :</p>
        <ol>
            <li>L’espace des valeurs possibles est suffisamment grand ;</li>
            <li>La répartition des valeurs possibles est équiprobable ;</li>
            <li>La résistance aux collisions est forte ;</li>
            <li>La fonction utilisée est non réversible.</li>
        </ol>
        <p>Il est donc extrêmement difficile de créer deux contenus différents ayants la même empreinte, et extrêmement peu probable de trouver par hasard deux contenus différents ayants la même empreinte. Par « extrêmement », on entend impossible avec les technologies actuelles ou prévisibles dans un proche avenir. Même à moyen terme, ces fonctions de prise d’empreinte seront à même d’empêcher une falsification massive des données.</p>
        <p>Un objet est désigné par un NID (Node ID) au format <code>empreinte.algorithme.taille</code> :</p>
        <ul>
            <li><code>empreinte</code> : le condensat du contenu, en hexadécimal ;</li>
            <li><code>algorithme</code> : le nom canonique de la fonction de prise d’empreinte (ex : <code>sha2.256</code>) ;</li>
            <li><code>taille</code> : la taille de l’empreinte en bits.</li>
        </ul>
        <p>Le nom de l’algorithme fait partie de l’identité de l’objet : deux objets de même contenu mais calculés avec des algorithmes différents ont des NID différents. L’empreinte fait au minimum 64 bits avec un algorithme cryptographique, et 8 bits avec un algorithme de type <code>none</code> ou <code>string</code> ; elle est plafonnée à 8192 bits. Le nom de l’algorithme est limité à 12 caractères alphanumériques.</p>
        <p>La fonction de prise d’empreinte par défaut est <code>sha2.256</code>, définie par l’option <code>cryptoHashAlgorithm</code>. Les autres fonctions disponibles sont <code>sha2.224</code>, <code>sha2.384</code>, <code>sha2.512</code>, <code>sha3.256</code>, <code>sha3.512</code>, <code>blake2b.256</code> et <code>blake2b.512</code> (cf <a href="#ck">CK</a>). Avec le temps, les fonctions de prise d’empreinte vont évoluer avec les besoins et la technologie ; l’ajout de nouvelles fonctions ne remet pas en cause les NID déjà calculés.</p>
        <p>L’empreinte d’un objet doit être vérifiée à la réception de l’objet, et elle est recalculée à la première lecture de son contenu. Un contenu d’objet avec une empreinte qui ne lui correspond pas est supprimé : l’objet est effacé, mais les liens le référençant sont conservés. La vérification de la validité des objets est complètement indépendante de celle des liens, et inversement (cf <a href="#oov">OOV</a> et <a href="#lv">LV</a>).</p>
        <p>L’implémentation de cette vérification repose sur trois options :</p>
        <ul>
            <li><code>permitCheckObjectHash</code> : si elle est fausse, un objet dont l’empreinte est invalide est journalisé en avertissement et son contenu reste utilisable, c’est un mode dégradé ;</li>
            <li><code>permitDeleteObjectOnUnknownHash</code> : si elle est fausse, le contenu n’est ni lu ni vérifié ;</li>
            <li><code>ioReadMaxData</code> : un contenu tronqué à cette taille limite n’est pas vérifié.</li>
        </ul>
        <p>La confiance dans le contenu d’un objet ne repose pas que sur son empreinte : un objet peut aussi être marqué
            comme dangereux ou d’avertissement par un signataire reconnu (cf <a href="#cams">CAMS</a>). Quand l’option
            <code>permitDeleteContentOnMarkDanger</code> ou <code>permitDeleteContentOnMarkWarning</code> est active, le
            contenu d’un objet ainsi marqué est supprimé du stockage local à sa lecture comme à son écriture, sans
            générer de lien de suppression : l’objet reste référencé par ses liens, mais son contenu n’est plus servi
            ni propagé, et la suppression est irréversible.</p>
        <p>La confidentialité d’un objet relève d’un autre mécanisme : sa protection par chiffrement
            (cf <a href="#cko">CKO</a> et <a href="#oop">OOP</a>). Elle est orthogonale à la confiance dans
            l’intégrité : l’objet chiffré est un objet comme un autre, vérifié par son empreinte, et la
            marque de protection — portée par un registre signé — est un fait public que toute instance
            peut lire. Ce qui reste privé, c'est la capacité de déchiffrement : elle est détenue par les
            entités auxquelles la clé a été explicitement déléguée, et une instance qui ne détient que
            la marque et le contenu chiffré ne peut rien déduire du contenu clair. La confiance dans
            l’objet reste donc calculable localement — l’ancre, ses liens et la marque sont publics et
            vérifiables — tandis que le contenu, lui, se partage par décision et non par défaut.
            Comme pour les marques, la suppression du contenu clair qui l’accompagne est réglée par
            une option, <code>permitDeleteContentOnProtected</code>, et reste conditionnée à une
            preuve d’usage préalable de l’objet par le signataire du registre (cf
            <a href="#ckor">CKOR</a>).</p>

        <?php Displays::docDispTitle(3, 'coe', "Confiance dans l'Objet Entité"); ?>
        <p>Une entité est d’abord un objet : l’intégrité de son contenu est garantie comme celle de tout objet (cf
            <a href="#co">CO</a>). Ce contenu est la clé cryptographique publique de l’entité, au format PEM de type
            <code>application/x-pem-file</code>. La nature et les types d’entités sont décrits en <a href="#oe">OE</a>.</p>
        <p>L’empreinte d’entité <code>EID</code> est le NID de l’objet entité, c’est à dire l’empreinte de la clé publique
            elle-même. La liaison entre l’identité et la clé est donc intrinsèque : toute modification de la clé change
            l’empreinte de l’objet, donc l’<code>EID</code>. Il n’y a pas besoin d’un certificat extérieur,
            l’identifiant tient lieu de certificat.</p>
        <p>Un objet n’est chargé comme entité que s’il est présent avec ses liens : un objet sans lien ne peut pas être
            chargé comme entité, même si son contenu est une clé publique valide.</p>
        <p>La confiance dans les liens repose sur cette liaison : un registre de signature <code>RS</code> désigne un
            signataire par son <code>EID</code>, et la signature est vérifiée avec la clé publique portée par l’objet entité
            (cf <a href="#cl">CL</a>). Vérifier un lien, c’est vérifier l’intégrité de l’objet entité du signataire, puis la
            signature avec sa clé publique.</p>
        <p>La clé privée n’est pas dans l’objet entité. Elle est un objet distinct, référencé par un lien de type
            <code>f</code> marqué par la référence <code>nebule/objet/entite/prive</code>, et stockée chiffrée, protégée par
            un mot de passe et un sel. Une entité ne peut signer que déverrouillée, c’est à dire avec la valeur de sa clé
            privée et son mot de passe.</p>
        <p>La perte de la clé privée ne remet pas en cause l’objet entité ni les liens déjà signés, qui restent vérifiables
            avec la clé publique. En revanche, une clé privée compromise permet de signer de nouveaux liens au nom de
            l’entité ; il n’y a pas aujourd’hui de mécanisme de révocation (cf <a href="#ca">CA</a>).</p>
        <p>Seuls les algorithmes asymétriques capables de signer sont acceptés pour une entité. L’algorithme par défaut est
            défini par l’option <code>cryptoAsymmetricAlgorithm</code>.</p>
        <p>La confiance accordée aux autorités repose sur le même mécanisme, complété par des liens de désignation (cf
            <a href="#ca">CA</a>).</p>

        <?php Displays::docDispTitle(2, 'cl', 'Confiance dans le Lien'); ?>
        <p>L’intégrité des liens est garantie par les fonctions mathématiques utilisées par les algorithmes cryptographiques
            de signature, et non pas par une <i>méta-donnée</i> attachée au lien.</p>
        <p>Un bloc de liens est identifié par l’empreinte de son contenu complet <code>BH_BL_BS</code>. Il est signé en
            quasi-totalité : la signature porte sur l’en-tête <code>BH</code> et sur la partie liens <code>BL</code>, c’est à
            dire sur tout le bloc à l’exception de la partie signatures <code>BS</code> elle-même. La valeur de la signature
            est au format <code>valeur.algorithme.taille</code>, comme un NID : l’algorithme de signature est donc porté par
            la signature elle-même, et non par une option.</p>
        <p>La signature est obligatoire : un bloc de liens sans signature valide ne peut être ni utilisé, ni écrit. Toute
            modification de l’un des champs de <code>BH</code> ou de <code>BL</code> entraîne l’invalidation de toutes les
            signatures du bloc.</p>
        <p>Chaque registre de signature <code>RS</code> désigne un signataire par son empreinte d’entité <code>EID</code> et
            porte sa signature. L’<code>EID</code> n’est pas dans la partie signée, mais l’usurpation d’identité est
            impossible : la signature n’est vérifiable qu’avec la clé publique portée par l’objet entité désigné par
            l’<code>EID</code>. Remplacer l’<code>EID</code> par celui d’une autre entité invalide la vérification.</p>
        <p>Un bloc de liens peut porter plusieurs signatures, jusqu’à la limite <code>linkMaxRS</code>. Chacune est vérifiable
            indépendamment, et le bloc est considéré signé dès qu’au moins une signature est valide.</p>
        <p>La vérification d’un bloc de liens porte sur :</p>
        <ul>
            <li>la structure de la partie signatures <code>BS</code> et de chaque registre <code>RS</code> ;</li>
            <li>la validité cryptographique : la clé publique de l’entité doit être présente localement, elle n’est
                pas recherchée ailleurs que dans les stockages prévus par la configuration des IO ; l’empreinte de
                <code>BH_BL</code> est recalculée avec l’algorithme porté par la signature, puis la signature est vérifiée
                avec cette clé publique.</li>
        </ul>
        <p>Deux options pilotent la vérification des signatures, l’une restant maître :</p>
        <ul>
            <li><code>permitCheckSignOnVerify</code> (défaut vrai) est le maître : à faux, aucune vérification cryptographique
                n’a lieu, ni à la lecture ni à l’écriture, et seule la structure est vérifiée. C’est un mode dégradé, à
                réserver à des usages maîtrisés : toute instance l’utilisant est à considérer compromise. L’option n’est
                pas inscriptible par liens ;</li>
            <li><code>permitCheckSignOnlyOnWrite</code> (défaut faux, sans effet si le maître est faux) : à vrai, la
                lecture des liens locaux ne vérifie que la structure — le stockage local est réputé sain, car tout lien
                qui y entre l’a été après vérification complète à l’écriture — et l’écriture force la vérification
                cryptographique complète, quelle que soit l’origine du lien (création locale, téléversement,
                synchronisation). Un bloc mal signé n’entre jamais dans les fichiers de liens. Ce mode accélère le
                traitement des liens des instances isolées, qui n’ont plus à revérifier à chaque lecture des signatures
                déjà vérifiées à l’écriture. En contrepartie, la falsification des fichiers de liens après écriture
                (accès en écriture au stockage local) n’est plus détectée à la lecture.</li>
        </ul>
        <p>Un bloc de liens avec une signature invalide ou non vérifiable est ignoré : il n’est ni utilisé ni réécrit. La
            vérification de la validité des objets est complètement indépendante de celle des liens, et inversement (cf
            <a href="#lv">LV</a> et <a href="#oov">OOV</a>).</p>

        <?php Displays::docDispTitle(2, 'ca', 'Autorités'); ?>
        <p>Les autorités sont des entités qui structurent la confiance dans le code et dans son utilisation, au niveau
            global comme au niveau de chaque instance. Elles sont chargées à l’initialisation de la bibliothèque : le
            puppetmaster d’abord, par l’option du même nom, puis les autorités globales par leurs liens de désignation
            (cf <a href="#cam">CAM</a>), puis les autorités locales.</p>
        <p>La bibliothèque tient trois listes, qui se recoupent partiellement :</p>
        <ul>
            <li>les <b>autorités globales</b> : le puppetmaster, les maîtres de la sécurité et les maîtres du code ;</li>
            <li>les <b>entités spéciales</b> : les cinq familles de maîtres, y compris celles de l’annuaire et du temps,
                qui n’ont pas encore de rôle implémenté ;</li>
            <li>les <b>autorités locales</b> : les maîtres du code, l’entité serveur et l’entité par défaut si les
                options <code>permitServerEntityAsAuthority</code> et <code>permitDefaultEntityAsAuthority</code> le
                permettent, et les entités désignées par des liens d’autorité locale.</li>
        </ul>
        <p>Les liens d’autorité locale sont de la forme
            <code>f>{EID serveur}>{EID désignée}>nebule/objet/entite/autorite/locale</code>, signés par l’entité serveur
            ou par l’entité par défaut, et ne sont lus que si l’option <code>permitLocalSecondaryAuthorities</code>
            est à vrai. Les autorités locales définies par la configuration sont dites forcées ; seules celles
            désignées par des liens peuvent être révoquées, par un lien de type <code>x</code>.</p>
        <p>Le rôle concret des autorités passe par les classes sociales <code>authority</code> et
            <code>code</code> : tout lien signé par une autorité locale porte la classe <code>authority</code>, et
            c’est au travers de ces liens que sont résolus la branche de code, les interfaces et les applications,
            et que l’activation des modules est validée — la classe <code>code</code> y reconnaît en plus les liens
            signés par les maîtres de code, qui ne sont pas des autorités locales (cf
            <a href="#camc">CAMC</a>). La classe sociale par
            défaut d’affichage de la bibliothèque est <code>authority</code>, fixée par la constante
            <code>Social::DEFAULT_CLASS</code> (cf <a href="#cs">CS</a>).</p>
        <p>La restriction à cinq familles de maîtres est une facilité pour le développement aujourd’hui, mais ce n’est
            pas un modèle viable à moyen terme. L’autorité maîtresse pourra être concurrencée par une entité désignée
            par l’entité de l’instance locale du serveur, et les autres entités appartiendront à des groupes
            spécifiques dépendant à la fois de l’autorité maîtresse et de cette entité désignée.</p>
        <p>Note pour un futur à traiter : il n’existe pas aujourd’hui de mécanisme de révocation d’une entité dont la clé
            privée serait compromise, car une révocation forte exigerait une autorité de confiance supérieure. Deux pistes
            sont envisagées, éventuellement combinables :</p>
        <ul>
            <li>un mécanisme de remplacement de l’entité par une entité successeuse, via un lien de type <code>f</code>,
                validé par un défi de confiance des entités amies de l’entité d’origine ;</li>
            <li>la désignation de maîtres de l’annuaire comme notaires de révocation, chacun sur un périmètre propre, et
                chacun étant un choix délibéré de l’utilisateur.</li>
        </ul>
        <p>Une piste complémentaire de prévention serait une politique de co-signature des actes sensibles par un ensemble
            d’entités tuteurs choisies par l’entité.</p>

        <?php Displays::docDispTitle(3, 'cam', 'Autorité du tout'); ?>
        <p>Autrement appelée puppetmaster ou entité maîtresse du tout, cette entité est la racine de la structure de
            confiance. Elle est la seule déclarée en dur dans la bibliothèque, par la valeur par défaut de l’option
            <code>puppetmaster</code>. Cette option est en lecture seule : elle ne peut être modifiée que dans le fichier
            de configuration, pas par des liens.</p>
        <p>La valeur inscrite lors du premier démarrage est donc déterminante : tant que le fichier de configuration
            n’existe pas, c’est le premier visiteur HTTP qui choisit l’empreinte du puppetmaster et sa localisation de
            synchronisation (cf <a href="#oabf">OABF</a>). Ce choix de conception, assumé pour faciliter
            l’installation, expose la confiance de toute l’instance : quiconque atteint l’instance par le réseau
            avant son installateur peut y inscrire son propre puppetmaster, et faire désigner par lui ses propres
            autorités, notamment de code.</p>
        <p>Un puppetmaster alternatif est un besoin légitime : la vérification ne compare donc pas l’empreinte à
            celle par défaut du projet, mais à l’empreinte voulue par l’installateur. L’empreinte en vigueur est
            visible dans les options, sur la page d’interruption du <i>bootstrap</i> comme dans le fichier de
            configuration.</p>
        <p>Pour vérifier qu’une instance fraîchement installée n’a pas été ainsi détournée :</p>
        <ul>
            <li>comparer l’empreinte du puppetmaster affichée sur la page d’interruption du <i>bootstrap</i>
                (cf <a href="#oabb">OABB</a>), ou lue dans le fichier de configuration, avec l’empreinte voulue :
                celle par défaut du projet si elle a été gardée, ou celle du puppetmaster alternatif choisi et
                notée hors de l’instance lors de l’installation ;</li>
            <li>vérifier le fichier de configuration : l’empreinte de l’option <code>puppetmaster</code>, celle de
                l’option <code>subordinationEntity</code>, et l’absence d’options inhabituelles, notamment
                <code>permitCheckSignOnVerify</code> à faux ;</li>
            <li>vérifier l’entité de l’instance : l’empreinte affichée doit être celle notée lors de
                l’installation, et son mot de passe doit fonctionner.</li>
        </ul>
        <p>L’intégrité du <i>bootstrap</i> est contrôlée par ailleurs : à chaque démarrage, il calcule sa propre
            empreinte et exige un lien de la forme
            <code>f>{IID de l’interface bootstrap}>{empreinte du bootstrap}>{branche de code}</code>, signé par une
            autorité locale et généré côté préparation par l’outillage du maître du code. Un <i>bootstrap</i>
            modifié sans lien correspondant interrompt le démarrage sur l’erreur 51 (cf <a href="#oabb">OABB</a>).
            Ce contrôle reste relatif à la racine de confiance : il détecte une modification du <i>bootstrap</i>
            vis-à-vis des autorités de l’instance, pas une capture de la racine opérée avant ou pendant le
            premier démarrage — d’où la vérification de l’empreinte du puppetmaster ci-dessus.</p>
        <p>À l’initialisation, l’instance des autorités charge le puppetmaster par son empreinte, puis en déduit toutes
            les autorités globales. Quand aucun lien de désignation n’existe pour un rôle, le puppetmaster endosse
            lui-même ce rôle : c’est le défaut de secours de chaque autorité.</p>
        <p>Les autres autorités globales sont désignées par des liens portant le RID du rôle, de la forme :</p>
        <p><code>l>{RID du rôle}>{EID de l’entité désignée}>{RID du rôle}</code></p>
        <p>Plusieurs entités peuvent être désignées pour un même rôle, et les signataires de chaque lien de désignation
            sont mémorisés. En pratique, ces liens sont signés par le puppetmaster : seuls les liens de désignation
            signés du puppetmaster sont pris en compte à la découverte, et l’entité désignée doit être une entité à clé
            publique valide ; tout autre lien est ignoré. La révocation d’une désignation suit la même règle : seul un
            lien de suppression signé du puppetmaster peut la révoquer.</p>
        <p>L’instance par défaut s’appelle <i><?php echo \Nebule\Library\References::PUPPETMASTER_NAME; ?></i> et est
            localisée en
            <a href="<?php echo \Nebule\Library\References::PUPPETMASTER_URL; ?>"><?php echo \Nebule\Library\References::PUPPETMASTER_URL; ?></a>.
            Son empreinte par défaut est :<br />
            <code><?php echo \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE['puppetmaster']; ?></code>.</p>

        <?php Displays::docDispTitle(4, 'cams', 'Autorité de la Sécurité'); ?>
        <p>Le rôle de l'autorité de la sécurité est défini par l’objet réservé
            <code>nebule/objet/entite/maitre/securite</code>, d’identifiant pré-calculé :<br />
            <code><?php echo \Nebule\Library\References::RID_SECURITY_AUTHORITY; ?></code>. :<br />
            Voir <a href="#oor">OOR</a> et <a href="#oer">OER</a>.</p>
        <p>Les entités désignées par des liens portant ce RID sont des autorités globales et des entités spéciales.
            Elles font partie de la liste des autorités au même titre que le puppetmaster.</p>
        <p>Le rôle de l’autorité de la sécurité est de marquer les contenus problématiques. Deux niveaux existent :
            danger et avertissement (warning). Une marque est un lien de groupe dont l’objet marqué est membre, de la
            forme <code>l>{RID danger ou warning}>{ID de l’objet}>{RID danger ou warning}</code>
            (cf <a href="#oop">OOP</a>). Dans le modèle ouvert des liens, tout le monde peut écrire une marque ; la
            sémantique est imposée à la lecture en ne reconnaissant que les marques signées d’une autorité de la
            sécurité, d’une autorité locale ou de l’entité fantôme. Une marque reconnue peut être retirée par un lien
            de suppression signé d’un signataire habilité. Des sous-catégories d’avertissement sont à l’étude.</p>
        <p>L’autorité de la sécurité n’est pas une autorité locale : le rôle de marquage ne requiert pas ce statut,
            qui porterait des pouvoirs plus larges que le marquage — visibilité sociale de tous les liens, habilitation
            à la suppression générique des liens. Les marques de l’autorité de la sécurité comptent par son rôle
            propre. Le <i>bootstrap</i> procédural ne tient pas compte de l’entité fantôme pour les marques, pour ne
            pas perturber le chargement de l’ensemble : seules les autorités de la sécurité et les autorités locales
            y sont reconnues, et un contenu marqué dangereux n’y est pas synchronisé.</p>
        <p>Les options <code>permitDeleteContentOnMarkDanger</code> et <code>permitDeleteContentOnMarkWarning</code>
            suppriment, quand elles sont actives, le contenu d’un objet marqué — à sa lecture comme à son écriture,
            sans générer de lien de suppression : la suppression est physique, locale et irréversible, et bloque la
            propagation du contenu. Une marque retirée ensuite ne ressuscite pas un contenu déjà supprimé.</p>
        <p>L’instance actuelle s’appelle <i><?php echo \Nebule\Library\References::SECURITY_MASTER_NAME; ?></i> et est
            localisée en
            <a href="<?php echo \Nebule\Library\References::SECURITY_MASTER_URL; ?>"><?php echo \Nebule\Library\References::SECURITY_MASTER_URL; ?></a>.</p>

        <?php Displays::docDispTitle(4, 'camc', 'Autorité du code'); ?>
        <p>Le rôle de l'autorité du code est défini par l’objet réservé <code>nebule/objet/entite/maitre/code</code>,
            d’identifiant pré-calculé :<br />
            <code><?php echo \Nebule\Library\References::RID_CODE_AUTHORITY; ?></code>.</p>
        <p>Les autorités de code sont des autorités globales et des entités spéciales, mais pas des autorités
            locales : le rôle de signature du code ne requiert pas ce statut, qui porterait des pouvoirs plus larges —
            visibilité sociale de tous les liens, habilitation générique à la suppression. Les liens de structure
            logicielle — branche de code, interfaces, applications, activation des modules — sont résolus via la
            classe sociale <code>code</code>, qui reconnaît les liens signés d’une autorité de code ou d’une
            autorité locale : c’est le mécanisme par lequel le code exécutable est résolu via des liens de
            confiance (cf <a href="#lv">LV</a>, <a href="#cc">CC</a> et <a href="#cs">CS</a>). Les autorités locales
            restent habilitées à signer du code — c’est le mécanisme par lequel une instance adopte localement sa
            structure logicielle. Quand aucun lien de désignation n’existe, le puppetmaster endosse le rôle de
            maître de code : c’est un repli voulu, qui facilite le chargement du <i>bootstrap</i> et évite des
            erreurs à gérer en cas de perte d’objets importants. L’option
            <code>permitPublicUploadCodeAuthoritiesLink</code> autorise le dépôt de liens signés par une
            autorité de code.</p>
        <p>Cette option est activée par défaut et assumée comme telle : elle sert au dépannage et à
            l’accompagnement des mises à jour. Elle permet à l’outillage du maître du code de déposer sur
            l’instance, sans qu’aucune entité locale ne soit connectée ni déverrouillée, les liens qui font
            vivre la branche de code — ancrages de code, interfaces, applications, activation de modules — par
            les chemins de téléversement de liens (cf <a href="#bt">BT</a> et <a href="#cem">CEM</a>). Elle est
            aussi le chemin de réception du pilotage des options d’une instance subordonnée à une autorité de
            code (cf <a href="#ccos">CCOS</a>).</p>
        <p>Le risque est assumé et doit être pesé à l’installation : c’est une voie d’écriture publique, sans
            authentification. N’importe quel visiteur peut soumettre des liens, mais seuls ceux signés d’une
            autorité de code sont écrits, la validité cryptographique des signatures restant vérifiée — la
            protection repose donc entièrement sur les clés privées des autorités de code. La compromission
            d’une de ces clés ouvre à distance, sur toute instance gardant l’option, l’écriture de liens de
            classe sociale <code>authority</code> : bascule de la branche de code, activation ou désactivation
            d’applications et de modules, pilotage des options des instances subordonnées à l’entité
            signataire, suppression de liens antérieurs des mêmes nœuds. Les liens déjà publiés par une
            autorité de code peuvent par ailleurs être rejoués vers l’instance par n’importe qui, mais un
            lien valide reste valide : ce rejeu ne fait qu’anticiper une synchronisation qui les aurait écrits
            de la même façon (cf <a href="#oot">OOT</a>). Une instance qui juge le risque inacceptable peut
            désactiver l’option dans son fichier de configuration, au prix d’un accompagnement des mises à
            jour par une entité locale déverrouillée ou par synchronisation.</p>
        <p>L’instance actuelle s’appelle <i><?php echo \Nebule\Library\References::CODE_MASTER_NAME; ?></i> et est
            localisée en
            <a href="<?php echo \Nebule\Library\References::CODE_MASTER_URL; ?>"><?php echo \Nebule\Library\References::CODE_MASTER_URL; ?></a>.</p>

        <?php Displays::docDispTitle(4, 'cama', "Autorité de l'annuaire"); ?>
        <p>Le rôle de l'autorité de l’annuaire est défini par l’objet réservé
            <code>nebule/objet/entite/maitre/annuaire</code>, d’identifiant pré-calculé :<br />
            <code><?php echo \Nebule\Library\References::RID_DIRECTORY_AUTHORITY; ?></code>.</p>
        <p>Les entités désignées sont aujourd’hui des entités spéciales, sans rôle supplémentaire implémenté dans la
            bibliothèque. Elles sont des candidates naturelles au notariat de révocation évoqué plus haut.</p>
        <p>L’instance actuelle s’appelle <i><?php echo \Nebule\Library\References::DIRECTORY_MASTER_NAME; ?></i> et est
            localisée en
            <a href="<?php echo \Nebule\Library\References::DIRECTORY_MASTER_URL; ?>"><?php echo \Nebule\Library\References::DIRECTORY_MASTER_URL; ?></a>.</p>

        <?php Displays::docDispTitle(4, 'camt', 'Autorité du temps'); ?>
        <p>Le rôle de l'autorité du temps est défini par l’objet réservé <code>nebule/objet/entite/maitre/temps</code>,
            d’identifiant pré-calculé :<br />
            <code><?php echo \Nebule\Library\References::RID_TIME_AUTHORITY; ?></code>.</p>
        <p>Les entités désignées sont aujourd’hui des entités spéciales, sans rôle supplémentaire implémenté dans la
            bibliothèque. À terme, la confiance dans la chronologie des liens pourrait reposer sur elles.</p>
        <p>L’instance actuelle s’appelle <i><?php echo \Nebule\Library\References::TIME_MASTER_NAME; ?></i> et est
            localisée en
            <a href="<?php echo \Nebule\Library\References::TIME_MASTER_URL; ?>"><?php echo \Nebule\Library\References::TIME_MASTER_URL; ?></a>.</p>

        <?php Displays::docDispTitle(3, 'cac', "Création d'un nouveau puppetmaster"); ?>
        <p>Créer un nouveau puppetmaster est une opération légitime : remplacement de l’ancien après perte ou compromission
            de sa clé privée, réorganisation de la chaîne de confiance, rattachement à une autre entité. La création
            déroule le mécanisme décrit en <a href="#cam">CAM</a> dans l’ordre de ses dépendances : le puppetmaster
            lui-même n’est jamais désigné par un lien, mais par l’option <code>puppetmaster</code> du fichier de
            configuration, en lecture seule pour les liens ; les autres autorités sont désignées par des liens signés du
            puppetmaster, et la découverte ne prend en compte que les liens de désignation signés du puppetmaster de la
            configuration.</p>
        <p>La création se fait donc toujours en deux temps :</p>
        <ul>
            <li><b>préparer la branche</b> : créer ou choisir l’entité qui deviendra puppetmaster, et lui faire signer les
                liens de désignation de ses autorités — ces liens restent en attente tant que l’entité n’est pas le
                puppetmaster de la configuration ;</li>
            <li><b>basculer l’option</b> : inscrire l’empreinte de l’entité dans l’option <code>puppetmaster</code> du
                fichier de configuration ; à l’initialisation suivante, l’entité devient puppetmaster de la
                configuration et ses liens de désignation en attente deviennent les autorités effectives.</li>
        </ul>
        <p>Deux voies complémentaires sont décrites : la voie graphique via le module ModuleEntities (cf
            <a href="#cacg">CACG</a>), et la voie technique par les liens (cf <a href="#cacl">CACL</a>). Dans les deux
            cas, les clés publiques des entités désignées doivent être présentes localement pour que leurs désignations
            soient lues : une désignation d’entité dont la clé publique manque localement est écartée à la découverte.</p>

        <?php Displays::docDispTitle(4, 'cacg', 'Création graphique via ModuleEntities'); ?>
        <p>Le module d’entités ModuleEntities (vue <code>slst</code>, liste des entités spéciales) offre la voie
            graphique. Elle repose sur l’option <code>permitDefaultEntityAsMaster</code> : l’entité par défaut de la
            configuration (option <code>defaultEntity</code>), connectée et déverrouillée, se comporte comme un
            puppetmaster pour l’interface seule. Le mode est actif quand l’option est à vrai, que l’entité de session est
            l’entité par défaut, qu’elle est déverrouillée, et qu’elle n’est pas déjà le puppetmaster de la
            configuration.</p>
        <p>Dans ce mode, la vue <code>slst</code> affiche un message d’avertissement, puis le bloc des désignations en
            attente — les liens de désignation signés de l’entité par défaut, sans effet pour l’instant —, puis le
            sélecteur de toutes les entités connues, hors désignations en attente et entité en cours, avec les boutons
            d’assignation et de révocation pour les quatre rôles : maîtres de la sécurité, du code, de l’annuaire et du
            temps (cf <a href="#cams">CAMS</a> à <a href="#camt">CAMT</a>). Les maîtres désignés par le puppetmaster de la
            configuration ne sont pas affichés — on n’agit pas sur les maîtres d’un autre puppetmaster — et l’état des
            boutons reflète les désignations de l’entité par défaut, pas celles du puppetmaster en vigueur.</p>
        <p>Les liens de désignation écrits ici sont signés de l’entité par défaut : la signature suffit, un lien signé
            d’une entité ne devient une désignation effective que lorsque cette entité est le puppetmaster de la
            configuration. La dernière étape est donc manuelle : inscrire l’empreinte de l’entité par défaut dans
            l’option <code>puppetmaster</code> du fichier de configuration (cf <a href="#cam">CAM</a>).</p>
        <p>Limites assumées : le mode n’ouvre que les désignations de l’interface ; il ne donne aucun des droits du
            puppetmaster de la configuration tant que l’option n’est pas basculée. Une entité seulement désignée maître —
            sécurité, code, annuaire ou temps — par le puppetmaster de la configuration n’a pas ce mode.</p>

        <?php Displays::docDispTitle(4, 'cacl', 'Création par les liens'); ?>
        <p>La voie technique décrit les liens à écrire, tels que les produit l’outillage du maître du code (script
            <code>prep_loop_code_master_php.sh</code>). Les liens sont signés avec la clé du nouveau puppetmaster puis
            déposés sur l’instance — par téléversement (cf <a href="#bt">BT</a> et <a href="#cem">CEM</a>), par une
            entité locale déverrouillée, ou par synchronisation (cf <a href="#oot">OOT</a>). Le puppetmaster et ses
            autorités sont des entités comme les autres (cf <a href="#coe">COE</a>) : l’empreinte d’une entité est celle
            de l’objet de sa clé publique, et cet objet doit être présent localement pour que l’entité soit lisible.</p>
        <p>L’entité qui deviendra puppetmaster, comme chaque autorité qu’elle désignera, doit d’abord exister comme
            entité. Les liens structurels, signés de l’entité elle-même :</p>
        <ul>
            <li><code>f>{EID}>{OID de la clé privée}>nebule/objet/entite/prive</code> : rattache la clé privée chiffrée
                (cf <a href="#coe">COE</a>) ;</li>
            <li><code>l>{EID}>{OID du type x-pem-file}>nebule/objet/type</code> : le type de l’objet de clé publique ;</li>
            <li><code>l>{EID}>{OID de l’algorithme}>nebule/objet/entite/algorithme</code> : l’algorithme de signature ;</li>
            <li><code>l>{EID}>{OID du nom}>nebule/objet/nom</code> : le nom de l’entité ;</li>
            <li><code>l>{EID}>{OID de l’URL}>nebule/objet/entite/localisation</code> : la localisation de synchronisation
                — indispensable pour que les autres instances puissent venir chercher la clé publique, les objets et les
                liens.</li>
        </ul>
        <p>Les liens de désignation des autorités, signés du nouveau puppetmaster, reprennent la forme décrite en
            <a href="#cam">CAM</a> :</p>
        <p><code>l>{RID du rôle}>{EID de l’entité désignée}>{RID du rôle}</code></p>
        <p>avec, pour les quatre rôles, les identifiants pré-calculés des objets réservés
            <code>nebule/objet/entite/maitre/securite</code>, <code>nebule/objet/entite/maitre/code</code>,
            <code>nebule/objet/entite/maitre/annuaire</code> et <code>nebule/objet/entite/maitre/temps</code> (cf
            <a href="#cams">CAMS</a> à <a href="#camt">CAMT</a>). Plusieurs entités peuvent être désignées pour un même
            rôle ; sans lien de désignation, le puppetmaster endosse le rôle. La révocation d’une désignation se fait
            par un lien <code>x</code> miroir, signé du puppetmaster.</p>
        <p>Viennent ensuite les liens qui font vivre la bibliothèque. Ils sont signés d’une autorité de code ou
            d’une autorité locale : leurs liens de structure logicielle portent la classe sociale
            <code>code</code> (cf <a href="#camc">CAMC</a>), et c’est par eux que l’instance résout son code (cf
            <a href="#lv">LV</a>) :</p>
        <ul>
            <li>l’ancrage de la branche de code :
                <code>l>{RID de la branche de code}>{NID de la branche}>{RID de la branche de code}</code> ;</li>
            <li>l’interface du <i>bootstrap</i> :
                <code>f>{RID de l’interface bootstrap}>{IID du bootstrap}>{OID du code php}>{NID de la branche de code}</code>
                — c’est le lien d’intégrité vérifié à chaque démarrage (cf <a href="#oabb">OABB</a>) ;</li>
            <li>l’interface de la bibliothèque : même forme, sur le RID de l’interface de la bibliothèque ; la résolution
                de l’interface de bibliothèque au premier démarrage suit le processus du <i>firstboot</i> (cf
                <a href="#oabf">OABF</a>).</li>
        </ul>
        <p>Puis les liens des applications, décrits en détail par ailleurs (cf <a href="#oaice">OAICE</a> et
            <a href="#oail">OAIL</a>) :</p>
        <ul>
            <li>déclaration :
                <code>f>{RID des applications déclarées}>{IID de l’application}>{OID du code php}>{NID de la branche de
                code}</code>, signé d’une autorité de code ;</li>
            <li>activation :
                <code>l>{IID de l’application}>{RID des applications activées}</code>, signé d’une autorité locale,
                révocable par un lien <code>x</code> équivalent plus récent ;</li>
            <li>sans pré-chargement :
                <code>l>{IID de l’application}>{RID des applications sans pré-chargement}</code> ;</li>
            <li>nom, type et icône de l’application : mêmes formes que pour les entités ci-dessus.</li>
        </ul>
        <p>Les objets de code — <i>bootstrap</i>, bibliothèque, applications, modules — doivent être déposés sur
            l’instance, dans l’arborescence <code>o/</code> sous leur empreinte, ou récupérables par synchronisation
            depuis les localisations désignées. Les modules suivent le même mécanisme que les applications (cf
            <a href="#oam">OAM</a>).</p>

        <?php Displays::docDispTitle(2, 'cc', 'Configuration'); ?>
        <p>La configuration est la politique de confiance de l’instance : elle ne change pas ce qui est
            vrai — les empreintes et les signatures se vérifient toujours — mais ce que l’instance accepte
            de faire, de retenir et de croire. Les options modifient le comportement du code de la
            bibliothèque et des applications (cf <a href="#cco">CCO</a>).</p>
        <p>Cette influence s’exerce sur plusieurs plans :</p>
        <ul>
            <li>les permissions : chaque écriture — d’objet, de lien, d’entité — et chaque synchronisation
                sont gardées par des options <code>permit*</code> ; une instance peut ainsi se faire
                observatrice silencieuse, ou au contraire accepter les créations publiques ;</li>
            <li>la rigueur de la vérification : avec <code>permitCheckObjectHash</code> à faux, un objet
                invalide reste utilisable en mode dégradé (cf <a href="#co">CO</a>) ; avec
                <code>permitDeleteObjectOnUnknownHash</code> à faux, le contenu d’algorithme inconnu
                n’est même pas lu ;</li>
            <li>la désignation des ancrages : le puppetmaster et les autorités sont des options (cf
                <a href="#ca">CA</a>) — l’instance choisit ses autorités, qui restent concurrençables
                et remplaçables ;</li>
            <li>le calcul de la confiance : la fonction de prise d’empreinte par défaut
                <code>cryptoHashAlgorithm</code> est une option (cf <a href="#ck">CK</a>), la classe sociale
                par défaut est fixée par la bibliothèque (cf <a href="#cs">CS</a>) ;</li>
            <li>le pilotage à distance : la subordination délègue la configuration d’une entité à une
                autre entité (cf <a href="#ccos">CCOS</a>).</li>
        </ul>
        <p>Les options se posent par le fichier local ou par des liens signés (cf <a href="#ccof">CCOF</a>
            et <a href="#ccol">CCOL</a>). Les valeurs du fichier sont dites forcées : elles priment sur
            tout lien, et les options en lecture seule ne changent que par lui. Le fichier est donc le
            socle de confiance de l’instance — hors du monde des objets et des liens, il ne relève que
            de l’administrateur de la machine ; le compromettre, c’est compromettre la politique tout
            entière, jusqu’au pilotage à distance des entités (cf <a href="#ccos">CCOS</a>).</p>

        <?php Displays::docDispTitle(3, 'cco', 'Options'); ?>
        <p>Les options permettent de modifier le comportement du code de la bibliothèque et des applications.</p>
        <p>La sensibilité des options est variable. On compte trois niveaux de sensibilité :</p>
        <ul>
            <li>Utile (useful)</li>
            <li>Important (careful)</li>
            <li>Critique (critical)</li>
        </ul>
        <p>Les options sont rangées par catégories, c'est juste de l'affichage :</p>
        <ul>
            <?php foreach (\Nebule\Library\Configuration::OPTIONS_CATEGORIES as $o ) { echo "\t<li>".$o."</li>\n"; } ?>
        </ul>
        <p>Toutes les options ont une valeur par défaut. Les valeurs peuvent être modifiées via un fichier de configuration et via des liens. Les modifications appliquées dans le fichier de configuration ne sont pas écrasables par des modifications faites via des liens, cela force le comportement du code sur un serveur. Pour des raisons de sécurité, certaines options ne peuvent être modifiées que dans le fichier de configuration, elles sont dites en lecture seule.</p>
        <p>Liste des options :</p>
        <ul>
            <?php
            foreach ( \Nebule\Library\Configuration::OPTIONS_CATEGORIES as $categorie )
            {
                echo "\t<li>Catégorie '<code>".$categorie."</code>' :\n\t\t<ul>\n";
                foreach ( \Nebule\Library\Configuration::OPTIONS_LIST as $option )
                {
                    if ( \Nebule\Library\Configuration::OPTIONS_CATEGORY[$option] == $categorie )
                    {
                        echo "\t\t\t<li>Option '<code>$option</code>' :\n\t\t\t\t<ul>\n";
                        echo "\t\t\t\t\t<li>Description : <code>".\Nebule\Library\Configuration::OPTIONS_DESCRIPTION[$option]."</code></li>\n";
                        echo "\t\t\t\t\t<li>Criticité : <code>".\Nebule\Library\Configuration::OPTIONS_CRITICALITY[$option]."</code></li>\n";
                        echo "\t\t\t\t\t<li>Type : <code>".\Nebule\Library\Configuration::OPTIONS_TYPE[$option]."</code></li>\n";
                        $value = '';
                        if ( \Nebule\Library\Configuration::OPTIONS_TYPE[$option] == 'boolean' )
                        {
                            if ( \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option] == 'true' ) {
                                $value = 'true';
                            } else {
                                $value = 'false';
                            }
                        } else {
                            $value = \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option];
                        }
                        echo "\t\t\t\t\t<li>Valeur par défaut : <code>$value</code></li>\n";
                        if ( \Nebule\Library\Configuration::OPTIONS_WRITABLE[$option] != 'true' ) {
                            echo "\t\t\t\t\t<li>En lecture seule.</li>\n";
                        }
                        echo "\t\t\t\t</ul>\n\t\t\t</li>\n";
                    }
                }
                echo "\t\t</ul>\n\t</li>\n";
            }
            ?>
        </ul>

        <?php Displays::docDispTitle(4, 'ccor', 'Réservation'); ?>
        <p>Les objets réservés spécifiquement pour les options :</p>
        <ul>
            <li><code>nebule/option</code> : la famille des options ;</li>
            <li><code>nebule/option/{nom de l'option}</code> : la propriété de chaque option, telle
                qu'employée en nid3 du lien d'option (cf <a href="#ccol">CCOL</a>).</li>
        </ul>

        <?php Displays::docDispTitle(4, 'ccof', 'Options via Fichier'); ?>
        <p>Dans les deux méthodes pour gérer les options, il y a le fichier des options. Toutes les options inscrites
            dans ce fichier sont dites forcées et ne peuvent être surchargées par un lien d'option. Les options dites en
            lecture seule ne peuvent être changées que via le fichier des options.</p>
        <p>Le fichier contenant les options doit s'appeler
            <code><?php echo \Nebule\Bootstrap\LIB_LOCAL_ENVIRONMENT_FILE; ?></code>, doit être positionné à côté du
            fichier <code>index.php</code> utilisé, et doit être lisible de l'utilisateur du service web. Par sécurité,
            les fichiers <code><?php echo \Nebule\Bootstrap\LIB_LOCAL_ENVIRONMENT_FILE; ?></code> et
            <code>index.php</code> doivent être protégés en écriture, c'est-à-dire en lecture seule, pour l'utilisateur
            du service web.</p>
        <p>Chaque option est représentée sur une seule ligne commençant par le nom de l'option suivi du caractère
            <code>=</code> entouré ou non d'espaces. Tout ce qui est après le signe <code>=</code> constitue la valeur
            de l'option. La valeur ne nécessite par de simple ou double côte de protection.</p>
        <p>Dans le fichier des options, une ligne commençant par le caractère <code>#</code> est entièrement ignorée.
            C'est un commentaire. Une ligne ne contenant pas le signe <code>=</code> est ignorée, mais cela peut être
            perçu comme ambiguë, à éviter.</p>
        <p>Si des espaces sont présents en début ou fin de ligne, ils sont ignorés lors du traitement de l'option. Les
            espaces autour du signe <code>=</code> sont ignorés lors du traitement de l'option.</p>
        <p>Le fichier des options peut contenir indifféremment des options pour plusieurs bibliothèques et applications.
            Le fichier des options n'est parcouru que lors de la recherche d'une option. Les options inconnues sont
            ignorées. Seule la première occurrence d'une option est prise en compte.</p>
        <p>Les booléens sont comparés par rapport à <code>true</code>. C'est-à-dire que toute autre valeur équivaut à
            <code>false</code>.</p>
        <p>Pour modifier une option, si cela est authorisé, il faut aller modifier sa valeur dans le fichier
            <code><?php echo \Nebule\Bootstrap\LIB_LOCAL_ENVIRONMENT_FILE; ?></code> et au besoin retirer le
            <code>#</code> de mise en commentaire pour que la nouvelle valeur soit prise en compte. Ensuite, si une
            session est déjà ouverte, il faut vider le cache des options pour que ce soit pris en compte, voir
            <a href="oabc">OABC</a>.</p>
        <p>Par défaut, le fichier des options contient :</p>
        <pre>
# Generated by the <?php echo \Nebule\Bootstrap\BOOTSTRAP_NAME; ?>, part of the <?php echo \Nebule\Bootstrap\BOOTSTRAP_AUTHOR; ?>.
# <?php echo \Nebule\Bootstrap\BOOTSTRAP_SURNAME; ?>.
# Version : <?php echo \Nebule\Bootstrap\BOOTSTRAP_VERSION; ?>.
# <?php echo \Nebule\Bootstrap\BOOTSTRAP_WEBSITE; ?>.

# nebule php
<?php
foreach ( \Nebule\Library\Configuration::OPTIONS_LIST as $option ) {
    if ( \Nebule\Library\Configuration::OPTIONS_TYPE[$option] == 'boolean' ) {
        if ( \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option] == 'true' ) {
            $value = 'true';
        } else {
            $value = 'false';
        }
    } elseif ( \Nebule\Library\Configuration::OPTIONS_TYPE[$option] == 'integer' ) {
        $value = (string)\Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option];
    } else {
        $value = \Nebule\Library\Configuration::OPTIONS_DEFAULT_VALUE[$option];
    }
    echo '#'.$option.' = '.$value."\n";
}
?>
        </pre>

        <?php Displays::docDispTitle(4, 'ccol', 'Options via Liens'); ?>
        <p>Dans les deux méthodes pour gérer les options, il y a le lien d'option. Toutes les options, à l'exception de celles dites en lecture seule, peuvent être définies par les liens d'options correspondants.</p>
        <p>Toutes les options définies par des liens sont attachées à des entités. C'est à dire que le lien d'une option doit contenir l'entité locale de l'instance sur laquelle s'applique le lien, portée par nid1. L'utilisation ou non de l'option se fait par l'instance si le lien s'applique à son entité locale et qu'il est signé par cette entité ou par l'entité de subordination (voir <a href="#ccos">CCOS</a>). Les liens de l'entité de subordination sont prioritaires sur les liens propres.</p>
        <p>Toutes les options inscrites dans le fichier des options sont dites forcées et ne peuvent être surchargées par un lien d'option.</p>
        <p>La valeur de l'option doit être présente ou écrite dans l'objet correspondant. Si la valeur de l'option ne peut être lu, elle ne sera pas prise en compte. Le nom de l'option n'a pas besoin d'être écrit dans l'objet correspondant, il est déjà défini dans le code.</p>
        <p>Les options définies par les liens ne sont pas prises en compte par la bibliothèque nebule en PHP procédurale du bootstrap.</p>
        <p>L'option se définit en créant un lien :</p>
        <ul>
            <li>req : <code>l</code></li>
            <li>nid1 : ID de l'entité visée, l'entité locale de l'instance sur laquelle s'applique l'option</li>
            <li>nid2 : hash(valeur de l'option)</li>
            <li>nid3 : hash(‘nebule/option/’ + nom de l'option)</li>
        </ul>
        <p>Le signataire du lien est porté par la signature du bloc de liens conteneur : l'entité locale pour elle-même, ou l'entité de subordination pour une instance précise, sans que le lien soit pour elle-même.</p>
        <p>La signature, le signataire et la chronologie du lien sont portés par le bloc de liens conteneur.</p>
        <p>Liste des options non modifiables via des liens :</p>
        <ul>
            <?php
            foreach ( \Nebule\Library\Configuration::OPTIONS_LIST as $option )
            {
                if ( \Nebule\Library\Configuration::OPTIONS_WRITABLE[$option] != 'true' ) {
                    echo "\t<li>Option '<code>$option</code>'</li>\n";
                }
            }
            ?>
        </ul>
        <?php Displays::docDispTitle(4, 'ccos', 'Subordination'); ?>
        <p>Une entité peut définir ses propres options mais peut aussi se voir défini ses options par une autre entité. C'est principalement utilisé afin de piloter des instances sur des serveurs distants.</p>
        <p>La mise en place de ce mécanisme permet de maintenir autant que possible le contrôle sur un serveur que l'on ne maîtrise pas physiquement. Elle est mise en place via l'option <code>subordinationEntity</code> en lecture seule écrite dans le fichier des options. Cela veut dire aussi qu'une entité peut être compromise et pilotée à distance si le fichier des options est modifié par une entité tièrce.</p>
        <p>Le pilotage se joue en deux désignations, chacune dans un sens. D'un côté, l'entité pilote désigne
            ses entités subordonnées par un lien :</p>
        <ul>
            <li>action : <code>f</code> ;</li>
            <li>nid1 : ID de l'entité pilote ;</li>
            <li>nid2 : ID de l'entité subordonnée ;</li>
            <li>nid3 : RID de l'objet réservé <code>nebule/objet/entite/subordination</code>.</li>
        </ul>
        <p>Le lien est signé de l'entité pilote, et révocable par un lien <code>x</code> plus récent. Une
            entité subordonnée n'a pas besoin d'être connue localement de l'entité pilote : son empreinte
            suffit. De l'autre côté, l'instance pilotée désigne son entité de subordination par l'option
            <code>subordinationEntity</code> — c'est cette option locale qui donne effet aux liens d'options
            signés de cette entité (cf <a href="#ccol">CCOL</a>). Une désignation par lien sans option locale
            correspondante reste sans effet sur l'instance pilotée.</p>
        <p>Les liens d'options pour une entité subordonnée sont écrits avec cette entité en nid1, puis
            synchronisés vers ses localisations (cf <a href="#oll">OLL</a>) ; l'instance pilotée les tire
            depuis les localisations de son entité de subordination. Le pilotage suit ainsi le mécanisme
            générique de transfert des objets et liens (cf <a href="#oot">OOT</a>).</p>
        <p>La subordination peut être faite vers une seule entité, défini par son identifiant, ou pour un groupe d'entités. La gestion du groupe n'est pas encore fonctionnel, seule une entité peut être défini.</p>
        <p>La subordination n'est pas prise en compte par la bibliothèque nebule en PHP procédurale du bootstrap.</p>

        <?php Displays::docDispTitle(2, 'ce', 'Confiance dans les Échanges'); ?>
        <p>Les échanges propagent la confiance entre les instances : un objet ou un lien qui voyage y arrive
            avec sa preuve — l’empreinte pour l’objet, la signature pour le lien — et la destination vérifie
            localement, sans rien devoir croire de l’instance source ni du canal de transport (cf
            <a href="#co">CO</a> et <a href="#cl">CL</a>).</p>
        <p>Les échanges sont asymétriques : une instance ne pousse rien à distance, elle publie ses objets et
            ses liens, et les autres instances viennent les lire. C’est le téléchargement, c’est-à-dire la
            synchronisation (cf <a href="#oot">OOT</a> et <a href="#bt">BT</a>).</p>
        <p>La confiance ne dépend donc pas du protocole de transport : que l’échange passe en clair ou
            chiffré, sur un canal sûr ou écouté, le contenu reçu est vérifié à l’arrivée. Un échange ne
            remplace jamais la vérification locale.</p>

        <?php Displays::docDispTitle(4, 'cem', 'Moyens et Supports'); ?>
        <p>Il est possible de télécharger des objets et des liens avec différents protocoles. Le plus simple
            étant le <i>http</i>, avec sa variante chiffrée <i>https</i>. Le protocole et le serveur distant
            doivent être capables de transmettre une requête et de renvoyer en sens inverse une réponse.</p>
        <p>Côté serveur, c’est-à-dire la machine qui fait office de relais des objets et liens, tout ne peut
            pas être demandé. Les requêtes doivent être triviales à traiter, ne pas nécessiter de forte
            puissance de calcul ni d’empreinte mémoire démesurée. Une avalanche de requêtes diverses ne doit
            pas mettre à plat le serveur. C’est pourquoi le stockage par défaut expose directement les
            dossiers <code>/o</code> et <code>/l</code> au serveur web : la lecture d’un objet ou d’un bloc
            de liens est une simple récupération de fichier, sans exécution de code côté serveur.</p>
        <p>Le téléversement montant des liens est implémenté pour les liens pré-signés : un bloc de liens
            déjà signé est envoyé par l’argument <code>actupsl</code>, accompagné si nécessaire du contenu
            de son objet valeur par l’argument <code>actupslv</code> — l’instance vérifie que l’empreinte
            du contenu correspond au nid2 d’un des liens du bloc et que sa taille respecte
            <code>ioReadMaxData</code>. La réception nécessite l’option groupée <code>GroupUploadLink</code>
            et, parmi <code>permitPublicUploadLink</code>, <code>permitPublicUploadCodeAuthoritiesLink</code>
            ou une entité déverrouillée, au moins une active ; hors entité déverrouillée et
            <code>permitPublicUploadLink</code>, seuls les blocs signés des maîtres de code sont acceptés.
            L’écriture de l’objet valeur nécessite de plus <code>permitWrite</code> et
            <code>permitWriteObject</code>.</p>
        <p>À faire : le téléversement générique d’objets et de liens
            non signés à la volée, via une application ou une API, n’est pas implémenté.</p>

        <?php Displays::docDispTitle(4, 'cet', 'Comportement au Téléchargement'); ?>

        <?php Displays::docDispTitle(5, 'ceto', 'Comportement au Téléchargement d’Objets'); ?>
        <p>Comportement implémenté :</p>
        <ol>
            <li>Si l’objet est déjà présent localement, on quitte le processus de téléchargement.</li>
            <li>Si les options <code>permitWrite</code>, <code>permitWriteObject</code> et
                <code>permitSynchronizeObject</code> ne sont pas toutes actives, on quitte.</li>
            <li>On lit les liens de localisation de l’objet — <code>l > {objet} > {adresse} >
                {RID nebule/objet/localisation}</code> (cf <a href="#oll">OLL</a>) — pour trouver les
                instances qui le détiennent.</li>
            <li>On parcourt les localisations une à une jusqu’à obtenir une copie de l’objet : lecture à
                l’adresse <code>{localisation}/o/{ID}</code> (cf <a href="#oosa">OOSA</a>), dans la limite
                de l’option <code>ioReadMaxData</code>, puis écriture dans le stockage local, un objet déjà
                présent n’étant pas réécrit.</li>
            <li>Le contenu doit être vérifié : son empreinte est recalculée et comparée à son ID, et un
                contenu qui ne correspond pas est supprimé.</li>
        </ol>
        <p>À faire : aujourd’hui, la vérification n’est faite qu’à la première lecture du contenu
            (cf <a href="#oov">OOV</a>), pas à la réception.</p>
        <p>À faire : un objet n’a pas forcément de lien de localisation. Dans ce cas, il faudra aller le
            chercher ailleurs : soit chez toutes les entités connues — ce qui suppose de bien gérer les
            timeouts et peut-être de faire un choix dans les localisations —, soit via une application de
            recherche récursive par rebond, qui reste à développer. Le processus de téléchargement est à
            repenser en conséquence ; les notions de comportement global et local ne sont plus
            pertinentes.</p>

        <?php Displays::docDispTitle(5, 'cetl', 'Comportement au Téléchargement de Liens'); ?>
        <p>Le téléchargement des liens suit le même schéma que celui des objets :</p>
        <ol>
            <li>Si les options <code>permitWrite</code>, <code>permitWriteLink</code> et
                <code>permitSynchronizeLink</code> ne sont pas toutes actives, on quitte.</li>
            <li>On lit les liens de localisation du nœud pour trouver les instances qui détiennent ses
                liens.</li>
            <li>Le bloc de liens est lu à l’adresse <code>{localisation}/l/{ID}</code>, dans la limite de
                l’option <code>ioReadMaxLinks</code>.</li>
            <li>Chaque lien lu est instancié, vérifié comme tout lien — structure et signature (cf
                <a href="#lv">LV</a>) — puis écrit localement.</li>
        </ol>
        <p>Un garde-fou anti-boucle empêche qu’une instance ne resynchronise indéfiniment des liens qu’elle
            vient d’écrire.</p>

        <?php Displays::docDispTitle(5, 'cete', "Comportement au Téléchargement d'Entités"); ?>
        <p>Une entité se télécharge comme tout objet : sa clé publique est lue à l’adresse
            <code>{localisation}/o/{EID}</code> et vérifiée par son empreinte, et ses liens suivent le
            comportement des liens. La clé privée, elle, ne circule jamais (cf <a href="#oet">OET</a>).</p>
        <p>À faire : les actions dédiées à la synchronisation d’entité sont désactivées en attente de
            refactoring ; le téléchargement d’une entité passe aujourd’hui par le comportement générique
            des objets et des liens.</p>

        <?php Displays::docDispTitle(2, 'ck', 'Cryptographie'); ?>
        <p>La bibliothèque cryptographique est organisée autour d'une façade, la classe <code>Crypto</code>, et de
            plusieurs backends : <code>openssl</code>, <code>sodium</code>, <code>pqc</code> (post-quantique) et
            <code>software</code> (implémentation de secours). Chaque backend déclare les algorithmes qu'il supporte ;
            la façade agrège ces déclarations dans un registre d'algorithmes et route chaque opération vers le backend
            qui porte l'algorithme.</p>
        <p>Les algorithmes sont nommés de façon canonique <code>algorithme.taille</code>, avec pour le chiffrement
            symétrique une précision supplémentaire du mode. Les familles d'algorithmes supportés :</p>
        <ul>
            <li>Prise d'empreinte : <code>sha1.128</code>, <code>sha2.224</code>, <code>sha2.256</code>,
                <code>sha2.384</code>, <code>sha2.512</code>, <code>sha3.256</code>, <code>sha3.512</code>,
                <code>blake2b.256</code>, <code>blake2b.512</code> ;</li>
            <li>Chiffrement symétrique : <code>aes.128.cbc</code>, <code>aes.128.ctr</code>, <code>aes.192.cbc</code>,
                <code>aes.192.ctr</code>, <code>aes.256.cbc</code>, <code>aes.256.ctr</code>,
                <code>xsalsa20.poly1305</code>, et <code>xor.simple</code> en secours ;</li>
            <li>Chiffrement et signature asymétriques : <code>rsa.1024</code>, <code>rsa.2048</code>,
                <code>rsa.4096</code>, <code>dsa.2048</code>, <code>ec.256</code>, <code>ec.384</code>,
                <code>ec.521</code>, <code>ed25519.256</code> (signature), <code>x25519.256</code> (chiffrement),
                et les algorithmes de signature post-quantiques <code>mldsa.44</code>, <code>mldsa.65</code>,
                <code>mldsa.87</code>, <code>slhdsa.sha2.*</code> et <code>slhdsa.shake.*</code>.</li>
        </ul>
        <p>Les algorithmes par défaut sont définis par les options <code>cryptoHashAlgorithm</code>,
            <code>cryptoSymmetricAlgorithm</code> et <code>cryptoAsymmetricAlgorithm</code>. L'algorithme de prise
            d'empreinte par défaut est <code>sha2.256</code>, le chiffrement symétrique par défaut est
            <code>aes.256.ctr</code> et l'algorithme asymétrique par défaut est <code>rsa.2048</code>.</p>

        <?php Displays::docDispTitle(3, 'ckl', 'Cryptographie du Lien'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>Le chiffrement permet de dissimuler des liens. Il est optionnel.</p>
        <p>A faire...</p>
        <p>L'option <code>permitObfuscatedLink</code> permet de désactiver la dissimulation (offuscation) des liens des objets. Dans ce cas le lien de type <code>c</code> est aussi rejeté comme invalide (cf <a href="#lrac">LRAC</a>).</p>

        <?php Displays::docDispTitle(3, 'cko', "Cryptographie de l'Objet"); ?>
        <p>Le chiffrement permet de cacher le contenu des objets. Il est optionnel : c’est la protection
            des objets, posée par des liens <code>k</code> (cf <a href="#lrak">LRAK</a> et
            <a href="#oop">OOP</a>).</p>
        <p>Ce chiffrement doit être résistant, c’est à dire correspondre à l’état de l’art en cryptographie appliquée. On doit être en mesure de parfaitement distinguer l’objet en clair de l’objet chiffré, même si le second est dérivé du premier : l’objet chiffré est un objet à part entière, avec son propre identifiant, et l’ancre reste l’objet en clair.</p>
        <p>Les suites employées sont les algorithmes canoniques de la bibliothèque (cf <a href="#ck">CK</a>) : une suite symétrique pour le contenu, une suite asymétrique pour la clé. Chaque suite est désignée dans les registres par l’identifiant d’un objet texte portant son nom canonique — l’empreinte du texte <code>aes.256.ctr</code> pour la suite symétrique, celle de <code>rsa.2048</code> pour la suite asymétrique — de sorte qu’un registre reste lisible même si une suite disparaît de la configuration locale.</p>
        <p>L'option <code>permitProtectedObject</code> permet de désactiver la protection (chiffrement) des objets. Dans ce cas le lien de type <code>k</code> est aussi rejeté comme invalide (cf <a href="#lrak">LRAK</a>).</p>

        <?php Displays::docDispTitle(4, 'ckoe', "Cryptographie de l'Objet - Étapes"); ?>
        <p>Les entités sont des objets contenant le matériel cryptographique nécessaire au chiffrement asymétrique. Cependant, le chiffrement asymétrique est très consommateur en ressources CPU (calcul). On peut l’utiliser directement pour chiffrer les objets avec la clé publique d’un correspondant, mais cela devient rapidement catastrophique en terme de performances et donc en expérience utilisateur. D’un autre côté, le chiffrement symétrique est beaucoup plus performant, mais sa gestion des clés de chiffrement est délicate. Pour améliorer l’ensemble, il faut mixer les deux pour profiter des avantages de chacun.</p>
        <p>Ainsi, le chiffrement d’un objet se fait en deux étapes distinctes : le contenu est chiffré en symétrique avec une clé à usage unique, puis cette clé est chiffrée en asymétrique pour chaque entité destinataire. C’est le schéma classique du chiffrement hybride, adapté aux objets et aux liens de nebule : la première étape produit l’objet chiffré et la seconde produit autant d’objets de clé qu’il y a d’entités destinataires.</p>
        <p>Pour la compréhension des schémas, ne pas oublier que les propriétés des objets sont elles-mêmes des objets…</p>

        <?php Displays::docDispTitle(5, 'ckoes', "Cryptographie de l'Objet - Étape Chiffrement Symétrique"); ?>
        <p>Le chiffrement d’un objet peut prendre du temps, surtout si il est volumineux. On va donc privilégier le chiffrement symétrique qui est assez rapide. Nous avons besoin pour ce chiffrement de deux valeurs.</p>
        <p>La première valeur est la clé de chiffrement, dite clé de session. Sa taille est celle qu’exige la suite symétrique — 32 octets pour <code>aes.256.ctr</code> par exemple — et elle est générée aléatoirement avec l’aléa fort de la bibliothèque. Elle est unique pour chaque objet protégé : une clé ne protège jamais deux objets. C’est cette valeur qui permet le déchiffrement de l’objet et elle ne doit jamais circuler en clair. Elle n’est pas un objet nébulisé : elle est gérée comme un objet virtuel (cf <a href="#ooa">OOA</a>), dont l’identifiant aléatoire sert de pivot aux registres de protection et de délégation (cf <a href="#lrak">LRAK</a>).</p>
        <p>La seconde valeur est le vecteur initial (IV), nécessaire au chiffrement par blocs. Il n’est ni transporté ni dérivé de l’identifiant de l’objet : il est calculé localement par une fonction de dérivation à secret à partir de la clé et de l’objet (cf <a href="#ckoei">CKOEI</a>). Chaque entité qui détient la clé retrouve ainsi le même IV sans aucune donnée supplémentaire.</p>
        <p>Le résultat du chiffrement est un objet à part entière, l’objet chiffré, avec son propre identifiant. Une fois le registre de protection écrit et signé, l’objet source en clair peut être marqué à supprimer : il pourra être restauré depuis l’objet chiffré et la clé de session, et il reste l’ancre de tous les liens qui décrivent l’objet.</p>

        <?php Displays::docDispTitle(5, 'ckoea', "Cryptographie de l'Objet - Étape Chiffrement Asymétrique"); ?>
        <p>Suite à la première étape de chiffrement, nous nous retrouvons avec un objet chiffré et une clé de session. Si l’objet chiffré est protégé par les mathématiques et peut donc être rendu public, la clé de session est au contraire la valeur sensible. C’est là qu’intervient le chiffrement asymétrique et les clés publiques/privées.</p>
        <p>La clé de session est chiffrée avec la clé publique d’une entité destinataire : le résultat est un objet à part entière, l’objet de clé chiffrée. Cette entité, avec sa clé privée, est la seule à pouvoir retrouver la clé de session et donc à lire l’objet source. En rechiffrant cette même clé de session avec d’autres clés publiques, ce qui génère autant d’objets de clé chiffrés, nous permettons à autant de nouvelles entités de lire l’objet source : chaque association d’une clé chiffrée à une entité destinataire est posée par un registre de délégation <code>k > VID > KID > EID > SUITE_ASYM</code> (cf <a href="#lrak">LRAK</a>).</p>
        <p>Le créateur de l’objet chiffré doit obligatoirement faire partie des entités destinataires si il souhaite pouvoir déchiffrer l’objet source plus tard. Sinon, il passe intégralement sous le contrôle d’une des entités destinataires — c’est un usage possible et assumé, par exemple pour protéger un objet pour une autre entité sans en conserver l’accès.</p>

        <?php Displays::docDispTitle(5, 'ckoee', "Cryptographie de l'Objet - Ensemble du Processus"); ?>
        <p>Évidemment, ce schéma de chiffrement ne ré-invente pas la roue. C’est une façon de faire assez commune, voire un cas d’école. Mais il est ici adapté au fonctionnement particulier de nebule et de ses objets : la clé de session est un objet virtuel pivot, les suites sont des objets texte, et les capacités d’accès sont des registres signés.</p>
        <p>Deux constats sur le contrôle de l’information :</p>
        <ul>
            <li>partager l’objet chiffré avec une autre entité, c’est lui donner la capacité d’accès à la clé de session : cette entité peut ensuite rediffuser cette capacité vers d’autres entités, en rechiffrant la clé pour leurs clés publiques. Rien ne l’en empêche, et c’est le même constat pour tout ce qui est chiffré en symétrique : on perd automatiquement le contrôle de toute information que l’on diffuse à autrui. L’objet source peut toujours être reprotégé avec une nouvelle clé de session et de nouvelles clés publiques — une rotation qui ne retire pas les anciennes capacités déjà diffusées, mais rend caduques les futures ;</li>
            <li>la clé de session n’est jamais un objet nébulisé : son empreinte n’est donc pas publique. Seul l’objet de clé chiffrée circule, et il ne révèle rien sans la clé privée d’une entité destinataire. Le nœud virtuel pivot, lui, est un identifiant aléatoire sans contenu, sans lien avec la valeur de la clé.</li>
        </ul>
        <p>Le lien explicite entre l’objet chiffré et chaque entité destinataire existe : c’est le registre de délégation <code>k > VID > KID > EID > SUITE_ASYM</code>, qui pose en un seul lien signé la capacité d’accès, la clé chiffrée pour le destinataire et la suite asymétrique employée (cf <a href="#lrak">LRAK</a>).</p>

        <?php Displays::docDispTitle(5, 'ckoei', "Cryptographie de l'Objet - Vecteur Initial"); ?>
        <p>Pour la plupart des modes de chiffrement symétrique, un vecteur initial (semence ou IV) est nécessaire. Il est lié à l’objet chiffré pour permettre le déchiffrement de celui-ci.</p>
        <p>L’IV n’est jamais transporté : aucune donnée dépendante de la suite — taille de bloc, format du compteur — ne circule dans les registres. Il est calculé localement à chaque chiffrement et à chaque déchiffrement par une fonction de dérivation à secret : un HMAC dont la clé est la clé de session et dont le message est un label de séparation de domaine, <code>nebule/objet/iv</code>, suivi de l’identifiant de l’objet à chiffrer. Le résultat est tronqué à la taille de bloc de la suite — 16 octets pour AES, tous modes.</p>
        <p>Cette dérivation a trois vertus : toute entité qui détient la clé retrouve le même IV sans donnée supplémentaire ; l’IV dépend à la fois de la clé et de l’objet, de sorte que la même clé ne produirait pas le même flux de chiffrement sur deux objets différents ; et le mélange par HMAC ne révèle rien de la clé. Du fait du fonctionnement du mode CTR (CounTeR), l’IV s’incrémente à chaque bloc chiffré. Un champ nid5 est réservé dans le registre de protection pour une éventuelle valeur de salage, il n’est pas utilisé.</p>

        <?php Displays::docDispTitle(4, 'ckoc', "Cryptographie de l'Objet - Compression"); ?>
        <p>Il est préférable d’associer de la compression avec le chiffrement.</p>
        <p>La compression des données déjà chiffrées est impossible, non que l’on ne puisse le faire, mais le gain de compression sera nul. L’entropie détermine la limite théorique maximum vers laquelle un algorithme de compression sans pertes peut espérer compresser des données. Quelque soit l’entropie des données d’origine, une fois chiffrées leur entropie est maximale. Si un algorithme obtient une compression des données chiffrées, il faut sérieusement remettre en question la fiabilité de l’algorithme de chiffrement. CF <a class="external text" title="http://fr.wikipedia.org/wiki/Entropie_de_Shannon" href="http://fr.wikipedia.org/wiki/Entropie_de_Shannon" rel="nofollow">Wikipedia – Entropie de Shannon</a>.</p>
        <p>À cause de l’entropie après chiffrement, si on veut compresser les données, il est donc nécessaire de le faire avant le chiffrement.</p>
        <p>Ensuite, il faut choisir l’algorithme de compression. On pourrait forcer par défaut cet algorithme, pour tout le monde. C’est notamment ce qui se passe pour le HTML5 avec le WebM ou le H.264… et c’est précisément ce qui pose un problème. En dehors des problèmes de droits d’utilisation à s’acquitter, c’est une facilité pour l’implémentation de cette compression par défaut dans les programmes. Cela évite de devoir négocier préalablement l’algorithme de compression. Mais s'il est difficile de présenter des vidéos en plusieurs formats à pré-négocier, ce n’est pas le cas de la plupart des données. On perd la capacité d’évolution que l’on a en acceptant de nouveaux algorithmes de compression. Et plus encore, on perd la capacité du choix de l’algorithme le plus adapté aux données à compresser. Il faut donc permettre l’utilisation de différents algorithmes de compression.</p>
        <p>Cependant, si l’objet à chiffrer est déjà compressé en interne, comme le PNG ou OGG par exemple, la compression avant chiffrement est inutile. Ce serait une sur-compression qui bien souvent n’apporte rien. Le chiffrement n’implique donc pas automatiquement une compression.</p>
        <p>La seule contrainte, c’est l’obligation d’utiliser un algorithme de compression sans perte. L’objet, une fois décompressé doit être vérifiable par son empreinte. Il doit donc être strictement identique, aucune modification ou perte n’est tolérée.</p>
        <p>La protection des objets ne compresse pas aujourd’hui et n'est pas prévu.</p>

        <?php Displays::docDispTitle(4, 'ckot', "Cryptographie de l'Objet - Type Mime"); ?>
        <p>Il n’existe pas de type mime généraliste pour des fichiers chiffrés, et les objets chiffrés ne sont liés à aucune application en particulier. Plutôt que d’encoder la suite de chiffrement dans un type mime, l’implémentation la porte dans les registres : le nid4 du registre de protection référence l’objet de suite symétrique, celui du registre de délégation l’objet de suite asymétrique — des objets texte dont le contenu est le nom canonique de la suite (cf <a href="#lrak">LRAK</a>).</p>
        <p>Un objet chiffré n’a pas besoin d’être désigné par un type pour être déchiffré : l’ancre conserve le type mime du contenu clair, et c’est ce type qui est présenté à l’affichage une fois le contenu déchiffré. Le type <code>application/x-encrypted</code> est réservé pour marquer explicitement, à l’affichage, un objet dont le contenu est affiché chiffré — un avertissement de protection est alors présenté.</p>

        <?php Displays::docDispTitle(4, 'ckor', "Cryptographie de l'Objet - Résolution de Conflits"); ?>
        <p>Comment se comporter face à un objet que l’on sait chiffré (lien <code>k</code>) mais dont le contenu clair est disponible — chez d’autres entités, ou revenu localement par un autre canal ? Si on est destinataire légitime de cet objet, on ne le propage pas en clair. On ne télécharge pas la version en clair. On garde la version chiffrée : la marque de protection est un fait public, la capacité de déchiffrement une affaire privée, et détenir les deux ne donne pas le droit de publier le clair.</p>
        <p>L’option <code>permitDeleteContentOnProtected</code> implémente ce comportement côté réception : à la protection d’abord, puis à chaque lecture, le contenu clair d’un objet marqué protégé est supprimé physiquement du stockage local, sans lien <code>x</code> — suppression locale, irréversible, qui bloque la propagation du clair. La lecture déchiffrée n’est pas affectée : elle sert le contenu depuis l’objet chiffré et la clé déléguée.</p>
        <p>La suppression est volontairement conditionnée : le signataire du registre de protection doit contrôler l’objet, c’est-à-dire avoir signé tous ses liens — la même preuve d’usage préalable que la suppression locale à la protection (cf <a href="#oop">OOP</a>). Sans cette condition, la marque de protection serait un vecteur de déni : posée par n’importe quelle entité, lisible sans filtre social, et dont la cohérence — un objet chiffré présent — ne coûte rien à forger, elle offrirait à un tiers le moyen de faire détruire le contenu clair d’un objet arbitraire sur toutes les instances qui appliquent la règle.</p>
        <p>Cette condition ne clôt pas le risque pour autant, et il doit être connu : sur un objet sans liens — un contenu nu que personne n’a encore décrit — la preuve d’usage préalable est trivialement satisfaite par le seul registre de l’attaquant, et la suppression s’applique. Le mécanisme actuel est un compromis assumé ; si ce déni se matérialise en usage réel, la piste est de n’agir que sur un registre signé de sa propre entité ou de son entité fantôme — la suppression n’exécuterait alors que des décisions locales, jamais celles d’un tiers.</p>
        <p>A faire : la synchronisation ne détecte pas encore ce conflit en amont ; une instance qui télécharge le contenu clair d’un objet marqué protégé l’écrit comme un objet ordinaire, et le nettoyage n’a lieu qu’à la première lecture.</p>

        <?php Displays::docDispTitle(3, 'cka', 'Aléas cryptographiques'); ?>
        <p>L'aléa de qualité cryptographique est défini comme une suite de bits reconnue comme aléatoire, c'est à dire lorsque son état futur est parfaitement imprédictible, y compris en disposant de l'intégralité de l'aléa généré par la machine dans le passé. Elle est nécessaire à certains processus cryptographiques.</p>
        <p>L'aléa de qualité cryptographique étant long à générer, il doit être utilisé avec précaution pour ne pas se retrouver épuisée lorsque le besoin est réel.</p>
        <p>Cependant, l'aléa peut être utile dans certaines fonctions sans pour autant nécessiter d'être de bonne qualité. Il faut donc disposer d'un aléa de qualité cryptographique et un aléa généraliste.</p>
        <p>La bibliothèque propose dans son code deux qualités d'aléa, portées par les constantes <code>RANDOM_PSEUDO</code> et <code>RANDOM_STRONG</code> de la classe <code>Crypto</code>.</p>

        <?php Displays::docDispTitle(2, 'cs', 'Sociabilité'); ?>
        <p>La cryptographie dit si un lien est valide ; elle ne dit pas s’il compte. Parmi tous les liens
            valides qui décrivent un objet, une entité n’en retient qu’une partie : c’est le rôle de la
            sociabilité, le filtre social, de faire ce tri. La validité est universelle, la sociabilité est
            un choix.</p>
        <p>Lors de l’exploitation des liens, plusieurs classes sociales permettent une analyse prédéfinie de
            la validité dite sociale des liens, afin de les trier ou de les filtrer. Chaque classe calcule
            pour chaque lien un score, et seuls les liens de score 1 sont conservés. Le score se calcule à
            partir des entités signataires — l’entité en cours, les autorités, des listes d’entités — et
            jamais à partir du contenu des objets. Le filtrage s’applique à chaque lecture de liens, après
            la vérification cryptographique (cf <a href="#cl">CL</a> et <a href="#lv">LV</a>).</p>
        <p>Les classes implémentées — <b>myself</b>, <b>notmyself</b>, <b>self</b>, <b>notself</b>,
            <b>authority</b>, <b>code</b>, <b>all</b>, <b>none</b>, <b>onlist</b>, <b>offlist</b>, <b>reputation</b>,
            <b>unreputation</b> — sont décrites avec leur usage en <a href="#s">S</a>. La classe par défaut
            est <b>authority</b> : les liens signés par les autorités locales sont retenus (cf
            <a href="#ca">CA</a>). La classe <b>code</b> reconnaît en plus les liens signés par les maîtres de
            code, pour la résolution de la structure logicielle (cf <a href="#camc">CAMC</a>). Certaines classes,
            comme <b>onlist</b> et <b>offlist</b>, se nourrissent
            d’une liste d’entités injectée avant le filtrage ; d’autres, comme <b>reputation</b> et
            <b>unreputation</b>, restent à implémenter.</p>
        <p>C’est par ce filtre que le relationnel entre les entités — donc entre les humains qui les
            portent — prend sens dans nebule : suivre des entités, faire confiance à certaines plutôt
            qu’à d’autres, c’est choisir le monde que l’on voit. La sociabilité est le pendant humain de la
            confiance calculée.</p>

        <?php Displays::docDispTitle(2, 'cn', 'Nettoyage, suppression et oubli'); ?>
        <p style="color: red; font-weight: bold">A revoir...</p>
        <p>L'oubli vonlontaire de certains liens et objets n'est encore ni théorisé ni implémenté mais deviendra indispensable lorsque l'espace viendra à manquer (cf <a href="#ooo">OOO</a> et <a href="#lo">LO</a>).</p>

        <?php
    }
}
