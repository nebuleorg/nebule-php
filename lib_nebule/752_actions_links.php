<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Actions on links and bloclinks.
 * This class must not be used directly but via the entry point Actions->getInstanceActionsLinks().
 * TODO must be refactored!
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class ActionsLinks extends Actions implements ActionsInterface {
    // WARNING: the contents of constants for actions must be uniq for all actions classes!
    public const string OBFUSCATE = 'actobflnk';
    public const string SIGN1 = 'actsiglnk1';
    public const string SIGN1_OBFUSCATE = 'actsiglnk1o';
    public const string SIGN2 = 'actsiglnk2';
    public const string SIGN2_OBFUSCATE = 'actsiglnk2o';
    public const string SIGN3 = 'actsiglnk3';
    public const string SIGN3_OBFUSCATE = 'actsiglnk3o';
    public const string SIGN_RL = 'actsigrlnk';
    public const string SIGN_RL_REQ = 'actsigrlnkr';
    public const string SIGN_RL_NID = 'actsigrlnk';
    public const string SIGN_RL_OBFUSCATE = 'actsigrlnko';
    public const string UPLOAD_SIGNED = 'actupsl';
    public const string UPLOAD_SIGNED_VALUE = 'actupslv';
    public const string UPLOAD_FILE_LINKS = 'actupfl';
    public const string SYNCHRONIZE = 'actsynlnk';
    public const string ADD_PROPERTY = 'actaddprop';
    public const string ADD_PROPERTY_OBJECT = 'actaddpropobj';
    public const string ADD_PROPERTY_VALUE = 'actaddpropval';
    public const string ADD_PROPERTY_PROTECTED = 'actaddpropprf';
    public const string ADD_PROPERTY_OBFUSCATED = 'actaddpropobf';



    public function initialisation(): void {}
    /**
     * Traite les actions génériques sur les liens et blocs de liens.
     * Détecte chaque action par la présence de son argument d'entrée, puis
     * délègue à la fonction de traitement dédiée : obfuscation d'un lien,
     * synchronisation des liens d'un objet, ajout d'une propriété.
     */
    public function genericActions(): void {
        if ($this->getHaveInput(self::OBFUSCATE)) {
            $this->_obfuscateLink();
        }
        if ($this->getHaveInput(self::SYNCHRONIZE)) {
            $this->_synchronizeObjectLinks();
        }
        if ($this->getHaveInput(self::ADD_PROPERTY)) {
            $this->_addProperty();
        }
    }
    /**
     * Traite les actions spéciales sur les liens.
     * Nécessite l'option groupée GroupUploadLink ou une entité déverrouillée.
     * Détecte et traite la signature de liens (arguments SIGN1 à SIGN3), le
     * téléchargement d'un lien pré-signé (UPLOAD_SIGNED) et d'un fichier de
     * liens pré-signés (UPLOAD_FILE_LINKS).
     */
    public function specialActions(): void {
        // Vérifie que l'action de chargement de lien soit permise.
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            // Liens à signer.
            if ($this->getHaveInput(self::SIGN1)) {
                $this->_actionSignLinkNew(self::SIGN1, self::SIGN1_OBFUSCATE);
            }
            if ($this->getHaveInput(self::SIGN2)) {
                $this->_actionSignLinkNew(self::SIGN2, self::SIGN2_OBFUSCATE);
            }
            if ($this->getHaveInput(self::SIGN3)) {
                $this->_actionSignLinkNew(self::SIGN3, self::SIGN3_OBFUSCATE);
            }

            // Lien à signer, morceau par morceau.
            if ($this->getHaveInput(self::SIGN_RL)) {
                $this->_actionSignLinkParts();
            }

            // Lien pré-signé.
            if ($this->getHaveInput(self::UPLOAD_SIGNED)) {
                $this->_uploadLink();
            }

            // Fichier de liens pré-signés.
            if (isset($_FILES[self::UPLOAD_FILE_LINKS])) {
                $this->_uploadFileLinks();
            }
        }
    }

    /**
     * Écrit un bloc de liens pré-signé téléchargé.
     * Le bloc a déjà été vérifié valide et signé par _uploadLink(). Si un
     * contenu de valeur l'accompagne dans l'argument UPLOAD_SIGNED_VALUE, et
     * que son empreinte correspond à un objet valeur (nid2) référencé par le
     * bloc, l'objet est écrit après le bloc. L'objet n'est écrit que s'il est
     * absent, que sa taille reste sous la limite de lecture et que l'écriture
     * d'objets est permise.
     *
     * @param BlocLink $instance Bloc de liens à écrire.
     * @return void
     */
    protected function _actionUploadLink(BlocLink $instance): void
    {
        $this->_metrologyInstance->addLog('action upload link', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');

        if (!$instance->write()) {
            $this->_metrologyInstance->addLog('action upload link write error', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            return;
        }

        // Extrait les objets valeurs référencés par les liens du bloc.
        $listValueID = array();
        foreach ($instance->getLinks() as $link) {
            $nid2 = $link->getParsed()['bl/rl/nid2'];
            if ($nid2 != '' && $nid2 != '0') {
                $listValueID[$nid2] = true;
            }
        }

        // Ecrit le contenu de valeur transmis avec le bloc.
        $argValue = trim((string)filter_input(INPUT_POST, self::UPLOAD_SIGNED_VALUE, FILTER_UNSAFE_RAW));
        if ($argValue === '') {
            return;
        }
        $maxSize = $this->_configurationInstance->getOptionAsInteger('ioReadMaxData');
        if (strlen($argValue) > $maxSize) {
            $this->_metrologyInstance->addLog('action upload link value too big', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            return;
        }
        $valueID = $this->getNidFromData($argValue);
        if ($valueID == '0' || !isset($listValueID[$valueID])) {
            $this->_metrologyInstance->addLog('action upload link value not referenced by link', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            return;
        }
        if ($this->_nebuleInstance->getIoInstance()->checkObjectPresent($valueID)) {
            return;
        }
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteObject'))) {
            $this->_metrologyInstance->addLog('action upload link value not permitted', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            return;
        }
        $data = $argValue;
        if ($this->_nebuleInstance->getIoInstance()->setObject($valueID, $data)) {
            $this->_metrologyInstance->addLog('action upload link - value object ' . $valueID, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
        } else {
            $this->_metrologyInstance->addLog('action upload link value write error ' . $valueID, Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
        }
    }



    protected ?BlocLink $_actionObfuscateLinkInstance = null;
    protected bool $_actionObfuscateLinkError = false;
    /**
     * Dissimule les liens d'un bloc de liens signé.
     * Lit l'ID du bloc de liens dans l'argument OBFUSCATE et réécrit chaque
     * registre cachable via Node::addLink() en mode dissimulation : une marque
     * 'c' est posée sur le nid1 du registre, chiffrée pour l'entité signataire
     * (cf LSD). Les registres 'c' et 'i' ne sont pas dissimulables et sont
     * ignorés. Nécessite l'option groupée GroupObfuscateLink, l'option
     * permitObfuscatedLink et une entité déverrouillée.
     */
    protected function _obfuscateLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupObfuscateLink')
            || !$this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
        ) {
            return;
        }

        $arg = $this->getFilterInput(self::OBFUSCATE);
        if ($arg == '') {
            return;
        }

        $this->_actionObfuscateLinkInstance = $this->_cacheInstance->newBlockLink($arg);
        if ($this->_actionObfuscateLinkInstance === null
            || !$this->_actionObfuscateLinkInstance->getValid()
            || !$this->_actionObfuscateLinkInstance->getSigned()
        ) {
            return;
        }

        // Réécrit chaque registre du bloc en mode dissimulation.
        foreach ($this->_actionObfuscateLinkInstance->getLinks() as $link) {
            $parsed = $link->getParsed();
            if ($parsed['bl/rl/req'] === 'c' || $parsed['bl/rl/req'] === 'i') {
                continue;
            }
            $node = $this->_cacheInstance->newNode($parsed['bl/rl/nid1']);
            if ($node === null) {
                $this->_actionObfuscateLinkError = true;
                continue;
            }
            if (!$node->addLink($link->getRaw(), true)) {
                $this->_metrologyInstance->addLog('action obfuscate link error RL=' . $link->getRaw(), Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e4a7c1d9');
                $this->_actionObfuscateLinkError = true;
            }
        }
    }

    //protected string $_actionSignLinkInstance1 = '';
    //protected bool $_actionSignLinkInstance1Obfuscate = false;
    /*protected function _extractActionSignLink1(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink'))
            return;

        $this->_actionSignLinkInstance1 = $this->getFilterInput(self::SIGN1);
        $this->_actionSignLinkInstance1Obfuscate = filter_has_var(INPUT_GET, self::SIGN1_OBFUSCATE);
    }*/
    /*protected function _actionSignLink(string $link, bool $obfuscate = false): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
            if (! $this->_configurationInstance->getOptionUntyped('defaultObfuscateLinks'))
                $obfuscate = false;
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, 'new');
            $blockLinkInstance->addLink($link, $obfuscate);
            if (! $blockLinkInstance->getValid())
                return ;
            $this->_metrologyInstance->addLog('action sign link', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'be97740a');
            $blockLinkInstance->signWrite();
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
            || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
        ) {

            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            if ($blockLinkInstance->getSigned())
                $blockLinkInstance->write();
        }
    }*/
    protected bool $_actionSignLinkDone = false;
    protected bool $_actionSignLinkError = false;
    public function getSignLinkDone(): bool
    {
        return $this->_actionSignLinkDone;
    }
    public function getSignLinkError(): bool
    {
        return $this->_actionSignLinkError;
    }
    /**
     * Signe un lien à partir de sa forme texte.
     * Si l'entité est déverrouillée, les droits publics ne sont pas pris en
     * compte : un lien signé et vérifiable est écrit tel quel, quel que soit
     * son signataire ; un lien non signé ou non vérifiable est recréé et
     * signé par l'entité fantôme, avec obfuscation possible via l'argument
     * $sign_obfuscate. Sinon le lien n'est écrit que s'il est déjà signé et
     * que les droits permitPublicUploadLink ou
     * permitPublicUploadCodeAuthoritiesLink le permettent. Le résultat de
     * l'action est exposé par getSignLinkDone() et getSignLinkError().
     *
     * @param string $sign          Nom de l'argument portant le lien à signer.
     * @param string $sign_obfuscate Nom de l'argument de demande d'obfuscation.
     */
    protected function _actionSignLinkNew(string $sign, string $sign_obfuscate): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $link = $this->getFilterInput($sign);
        $this->_actionSignLinkDone = true;
        if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            if ($blockLinkInstance->getValid() && $blockLinkInstance->getSigned()) {
                // Lien signé et vérifiable : écrit tel quel, le signataire importe peu.
                $this->_metrologyInstance->addLog('sign link as-is RL=' . $link, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'e8f45a21');
                $this->_actionSignLinkError = !$blockLinkInstance->write();
            } else {
                // Lien non signé ou non vérifiable : recréé et signé par l'entité en cours.
                $parsed = $blockLinkInstance->getParsed();
                $rls = array();
                $i = 1;
                while (isset($parsed['bl/rl' . $i])) {
                    $rls[] = $parsed['bl/rl' . $i];
                    $i++;
                }
                if (sizeof($rls) == 0) {
                    $rls[] = $link;
                }
                $obfuscate = false;
                if ($this->_configurationInstance->getOptionUntyped('defaultObfuscateLinks')) {
                    $obfuscate = $this->_nebuleInstance->getHaveInput($sign_obfuscate);
                }
                $blockLinkNew = new BlocLink($this->_nebuleInstance, 'new');
                if ($obfuscate) {
                    // Dissimulation : chaque registre est réécrit via
                    // Node::addLink(), qui pose les marques 'c' (cf LSD).
                    $this->_metrologyInstance->addLog('sign arg=' . $sign . ' RL=' . $link . ' obfuscated', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'be97740a');
                    foreach ($rls as $rl) {
                        $instanceRL = new LinkRegister($this->_nebuleInstance, $rl, $blockLinkNew);
                        if ($instanceRL->getValidStructure()) {
                            $parsedRL = $instanceRL->getParsed();
                            $node = $this->_cacheInstance->newNode($parsedRL['bl/rl/nid1']);
                            if ($node === null || !$node->addLink($rl, true)) {
                                $this->_actionSignLinkError = true;
                                break;
                            }
                        }
                    }
                } else {
                    $valid = false;
                    foreach ($rls as $rl) {
                        $instanceRL = new LinkRegister($this->_nebuleInstance, $rl, $blockLinkNew);
                        if ($instanceRL->getValidStructure()) {
                            $blockLinkNew->addLink($rl);
                            $valid = true;
                        }
                    }
                    if ($valid) {
                        $this->_metrologyInstance->addLog('sign arg=' . $sign . ' RL=' . $link, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'be97740a');
                        $this->_actionSignLinkError = !$blockLinkNew->signWrite();
                    } else {
                        $this->_actionSignLinkError = true;
                    }
                }
            }
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            if ($blockLinkInstance->getSigned()) {
                $this->_actionSignLinkError = !$blockLinkInstance->write();
            } else {
                $this->_actionSignLinkError = true;
            }
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            if ($blockLinkInstance->getValid()
                && $blockLinkInstance->getSigned()
                && $this->_authoritiesInstance->getIsCodeMasterEIDs($blockLinkInstance->getSignersEID())
            ) {
                $this->_metrologyInstance->addLog('sign link by code authorities RL=' . $link, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a1c4e802');
                $this->_actionSignLinkError = !$blockLinkInstance->write();
            } else {
                $this->_metrologyInstance->addLog('sign link not signed by code authorities RL=' . $link, Metrology::LOG_LEVEL_ERROR, __METHOD__, '5f8b2d31');
                $this->_actionSignLinkError = true;
            }
        }
    }

    /**
     * Signe un lien à partir de ses morceaux.
     * Assemble la requête et les NID lus dans les arguments SIGN_RL_REQ et
     * SIGN_RL_NID suivi du rang (actsigrlnk1, actsigrlnk2, ...), en un
     * registre de lien, puis le signe avec l'entité en cours. Le nombre de
     * NID suit la limite de l'option linkMaxUIDbyRL. NID1 est obligatoire,
     * les suivants sont optionnels ; le premier NID absent (ou '0') termine
     * le registre : la forme canonique ne contient pas de NID '0', jugé
     * invalide par LinkRegister::_checkRL().
     * L'obfuscation est possible via l'argument SIGN_RL_OBFUSCATE si l'option
     * defaultObfuscateLinks est active.
     * Nécessite l'option groupée GroupCreateLink, donc une entité déverrouillée.
     * Le résultat de l'action est exposé par getSignLinkDone() et
     * getSignLinkError().
     */
    protected function _actionSignLinkParts(): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')) {
            return;
        }

        $this->_actionSignLinkDone = true;
        $req = $this->getFilterInput(self::SIGN_RL_REQ, FILTER_FLAG_ENCODE_LOW);
        $maxNID = $this->_configurationInstance->getOptionAsInteger('linkMaxUIDbyRL');
        if ($maxNID < 1) {
            $maxNID = 1;
        }
        $nids = array();
        for ($i = 1; $i <= $maxNID; $i++) {
            $nid = $this->getFilterInput(self::SIGN_RL_NID . $i, FILTER_FLAG_ENCODE_LOW);
            // Un NID absent au-delà du premier termine le registre : les NID
            // suivants ne sont pas lus.
            if ($i > 1 && ($nid === '' || $nid === '0')) {
                break;
            }
            $nids[$i] = $nid;
        }
        if ($req === '' || $nids[1] === '') {
            $this->_actionSignLinkError = true;
            return;
        }
        if (!in_array($req, array('l', 'f', 'u', 'd', 'e', 'c', 'k', 's', 'x'))) {
            $this->_metrologyInstance->addLog('sign link parts invalid REQ=' . $req, Metrology::LOG_LEVEL_ERROR, __METHOD__, '7c3e91ab');
            $this->_actionSignLinkError = true;
            return;
        }
        foreach ($nids as $i => $nid) {
            if (!Node::checkNID($nid, $i > 1, $i > 1)) {
                $this->_metrologyInstance->addLog('sign link parts invalid NID' . $i, Metrology::LOG_LEVEL_ERROR, __METHOD__, 'd84b60f3');
                $this->_actionSignLinkError = true;
                return;
            }
        }

        $link = $req . '>' . implode('>', $nids);
        $obfuscate = false;
        if ($this->_configurationInstance->getOptionUntyped('defaultObfuscateLinks')) {
            $obfuscate = $this->_nebuleInstance->getHaveInput(self::SIGN_RL_OBFUSCATE);
        }
        if ($obfuscate) {
            // Dissimulation : réécrit le registre via Node::addLink(), qui
            // pose les marques 'c' (cf LSD).
            $this->_metrologyInstance->addLog('sign link parts RL=' . $link . ' obfuscated', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '91b2f7e4');
            $node = $this->_cacheInstance->newNode($nids[1]);
            $this->_actionSignLinkError = ($node === null || !$node->addLink($link, true));
            return;
        }
        $blockLinkInstance = new BlocLink($this->_nebuleInstance, 'new');
        $blockLinkInstance->addLink($link);
        $this->_metrologyInstance->addLog('sign link parts RL=' . $link, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '91b2f7e4');
        $this->_actionSignLinkError = !$blockLinkInstance->signWrite();
    }

    //protected string $_actionSignLinkInstance2 = '';
    //protected bool $_actionSignLinkInstance2Obfuscate = false;
    /*protected function _extractActionSignLink2(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink'))
            return;

        $arg = $this->getFilterInput(self::SIGN2);
        $argObfuscate = filter_has_var(INPUT_GET, self::SIGN2_OBFUSCATE);

        if ($arg == '')
            return ;
        $this->_actionSignLinkInstance2 = $arg;
        $this->_actionSignLinkInstance2Obfuscate = $argObfuscate;
    }*/

    //protected string $_actionSignLinkInstance3 = '';
    //protected bool $_actionSignLinkInstance3Obfuscate = false;
    /*protected function _extractActionSignLink3(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink'))
            return;

        $arg = $this->getFilterInput(self::SIGN3);
        $argObfuscate = filter_has_var(INPUT_GET, self::SIGN3_OBFUSCATE);

        if ($arg == '')
            return ;
        $this->_actionSignLinkInstance3 = $arg;
        $this->_actionSignLinkInstance3Obfuscate = $argObfuscate;
    }*/

    protected ?BlocLink $_actionUploadLinkInstance = null;
    /**
     * Télécharge un lien pré-signé.
     * Lit le bloc de liens dans l'argument UPLOAD_SIGNED, vérifie sa validité,
     * sa signature et le droit du signataire, puis l'écrit. Un contenu de
     * valeur peut accompagner le bloc dans l'argument UPLOAD_SIGNED_VALUE :
     * si son empreinte correspond à un objet valeur (nid2) référencé par le
     * bloc, l'objet est aussi écrit. C'est le chemin de réception du
     * pilotage des options d'une instance distante.
     * Nécessite l'option groupée GroupUploadLink et un des droits
     * permitPublicUploadLink, permitPublicUploadCodeAuthoritiesLink ou une
     * entité déverrouillée.
     */
    protected function _uploadLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            || !($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            return;
        }

        $arg = $this->getFilterInput(self::UPLOAD_SIGNED);
        if ($arg == '') {
            return;
        }

        $permitNotCodeMaster = false;
        if ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
            || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            $permitNotCodeMaster = true;
        }

        $instance = $this->_cacheInstance->newBlockLink($arg);
        if ($instance->getValid()
            && $instance->getSigned()
            && ($this->_authoritiesInstance->getIsCodeMasterEIDs($instance->getSignersEID())
                || $permitNotCodeMaster
            )
        ) {
            $this->_actionUploadLinkInstance = $instance;

            $this->_actionUploadLink($instance);
        }
        unset($instance);
    }

    /*protected ?BlocLink $_actionObfuscateLinkInstance = null;
    protected function _extractActionObfuscateLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupObfuscateLink'))
            return;

        $arg = $this->getFilterInput(self::DEFAULT_COMMAND_ACTION_OBFUSCATE_LINK);

        if ($arg != '')
            $this->_actionObfuscateLinkInstance = $this->_cacheInstance->newBlockLink($arg);
    }
    protected function _actionObfuscateLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_actionObfuscateLinkInstance === null
            || !$this->_actionObfuscateLinkInstance->getValid()
            || !$this->_actionObfuscateLinkInstance->getSigned() // FIXME
        )
            return;

        // On dissimule le lien.
        $this->_actionObfuscateLinkInstance->obfuscateWrite();
    }*/

    protected bool $_actionUploadFileLinks = false;
    protected string $_actionUploadFileLinksName = '';
    protected string $_actionUploadFileLinksSize = '';
    protected string $_actionUploadFileLinksPath = '';
    protected bool $_actionUploadFileLinksError = false;
    protected string $_actionUploadFileLinksErrorMessage = 'Initialisation du transfert.';
    protected int $_actionUploadFileLinksRead = 0;
    protected int $_actionUploadFileLinksWritten = 0;
    public function getUploadFileSignedLinks(): bool
    {
        return $this->_actionUploadFileLinks;
    }
    public function getUploadFileLinksError(): bool
    {
        return $this->_actionUploadFileLinksError;
    }
    public function getUploadFileLinksErrorMessage(): string
    {
        return $this->_actionUploadFileLinksErrorMessage;
    }
    public function getUploadFileLinksRead(): int
    {
        return $this->_actionUploadFileLinksRead;
    }
    public function getUploadFileLinksWritten(): int
    {
        return $this->_actionUploadFileLinksWritten;
    }
    /**
     * Télécharge un fichier de liens pré-signés.
     * Vérifie les droits, la présence et la taille du fichier, sauvegarde ses
     * métadonnées, puis délègue l'écriture des liens à _writeUploadFileLinks().
     * Nécessite l'option groupée GroupUploadFileLinks et un des droits
     * permitPublicUploadLink, permitPublicUploadCodeAuthoritiesLink ou une
     * entité déverrouillée.
     */
    protected function _uploadFileLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFileLinks')
            || !($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            return;
        }

        // Extrait les méta données du fichier téléchargé.
        if (!isset($_FILES[self::UPLOAD_FILE_LINKS]['error'])
            || $_FILES[self::UPLOAD_FILE_LINKS]['error'] != UPLOAD_ERR_OK
            || trim($_FILES[self::UPLOAD_FILE_LINKS]['name']) == ''
        ) {
            return;
        }
        $upname = strtok(trim((string)htmlspecialchars($_FILES[self::UPLOAD_FILE_LINKS]['name'])), "\n");
        if (extension_loaded('mbstring')) {
            $upname = mb_convert_encoding($upname, 'UTF-8');
        } else {
            $this->_metrologyInstance->addLog('mbstring extension not installed or activated!', Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'd9b40c76');
        }
        $upsize = $_FILES[self::UPLOAD_FILE_LINKS]['size'];
        $uppath = $_FILES[self::UPLOAD_FILE_LINKS]['tmp_name'];

        // Si le fichier est bien téléchargé.
        if (!file_exists($uppath)) {
            $this->_metrologyInstance->addLog('action _uploadFileLinks File upload error', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionUploadFileLinksError = true;
            $this->_actionUploadFileLinksErrorMessage = 'File upload error';
            return;
        }
        // Si le fichier n'est pas trop gros.
        if ($upsize > $this->_configurationInstance->getOptionUntyped('ioReadMaxData')) {
            $this->_metrologyInstance->addLog('action _uploadFileLinks File size too big', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionUploadFileLinksError = true;
            $this->_actionUploadFileLinksErrorMessage = 'File size too big';
            return;
        }

        // Ecriture des variables.
        $this->_actionUploadFileLinks = true;
        $this->_actionUploadFileLinksName = $upname;
        $this->_actionUploadFileLinksSize = (string)$upsize;
        $this->_actionUploadFileLinksPath = $uppath;

        $this->_writeUploadFileLinks();
    }

    /**
     * Transfert un fichier de liens pré-signés et les ajoute.
     *
     * Cette fonction est appelée par la fonction _uploadFileLinks().
     * Elle est utilisée par l'application upload et le module module_upload de l'application sylabe.
     * Le fonctionnement est identique dans ces deux usages même si l'affichage ne le montre pas.
     *
     * La fonction nécessite au minimum les droits :
     *   - permitWrite
     *   - permitWriteLink
     *   - permitUploadLink
     * L'activation de la fonction est ensuite conditionnée par une combination d'autres droits ou facteurs.
     *
     * Si le droit permitPublicUploadCodeAuthoritiesLink est activé :
     *   les liens signés d'au moins un des maîtres du code sont acceptés ;
     *   les liens des autres entités sont ignorés avec seulement ce droit.
     *
     * Si le droit permitPublicUploadLink est activé :
     *   tous les liens signés sont acceptés ;
     *   les entités signataires doivent exister localement pour la vérification les signatures.
     *
     * Si l'entité en cours est déverrouillée, this->_unlocked :
     *   la réception de liens est prise comme une action légitime ;
     *   les liens signés de toutes les entités sont acceptés ;
     *   les liens non signés sont signés par l'entité en cours.
     * Si un lien est structurellement valide, mais non signé, il est régénéré et signé par l'entité en cours.
     *
     * Les liens ne sont écrit que si leurs signatures sont valides.
     * Le nombre de liens lus et le nombre de liens réellement écrits sont
     * exposés par getUploadFileLinksRead() et getUploadFileLinksWritten().
     *
     * @return void
     */
    protected function _writeUploadFileLinks(): void
    {
        // Ecrit les liens correctement signés.
        $updata = file($this->_actionUploadFileLinksPath);
        if ($updata === false) {
            $this->_metrologyInstance->addLog('action upload file links - file read error', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'c4b8a2f1');
            return;
        }
        $this->_actionUploadFileLinksRead = 0;
        $this->_actionUploadFileLinksWritten = 0;
        foreach ($updata as $line) {
            if (substr($line, 0, 21) != 'nebule/liens/version/') {
                $this->_actionUploadFileLinksRead++;
                $instance = $this->_cacheInstance->newBlockLink($line);
                if ($instance->getValid()) {
                    if ($instance->getSigned()
                        && (($this->_authoritiesInstance->getIsCodeMasterEIDs($instance->getSignersEID())
                                && $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                            )
                            || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                            || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
                        )
                    ) {
                        $this->_actionUploadFileLinksWritten += (int)$instance->write();
                        $this->_metrologyInstance->addLog('action upload file links - signed link ' . $instance->getRaw(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
                    } elseif ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                        // Lien structurellement valide mais non signé : recréé et signé par l'entité en cours.
                        $lineTrim = trim($line);
                        $instanceNew = new BlocLink($this->_nebuleInstance, 'new');
                        $instanceRL = new LinkRegister($this->_nebuleInstance, $lineTrim, $instanceNew);
                        if ($instanceRL->getValidStructure()) {
                            $instanceNew->addLink($lineTrim);
                            $this->_actionUploadFileLinksWritten += (int)$instanceNew->signWrite();
                            $this->_metrologyInstance->addLog('action upload file links - signed new link ' . $lineTrim, Metrology::LOG_LEVEL_NORMAL, __METHOD__, '4a5d2c8e');
                        } else {
                            $this->_metrologyInstance->addLog('action upload file links - invalid unsigned link ' . $lineTrim, Metrology::LOG_LEVEL_ERROR, __METHOD__, '3f6c85e1');
                        }
                    }
                }
            }
        }
    }

    protected ?Node $_actionSynchronizeObjectLinksInstance = null;
    public function getSynchronizeObjectLinksInstance(): ?Node
    {
        return $this->_actionSynchronizeObjectLinksInstance;
    }
    /**
     * Synchronise les liens d'un objet.
     * Lit l'ID de l'objet dans l'argument SYNCHRONIZE ; si l'ID est valide,
     * synchronise les liens de l'objet.
     * Nécessite l'option groupée GroupSynchronizeObjectLinks.
     */
    protected function _synchronizeObjectLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObjectLinks')) {
            return;
        }

        $arg = $this->getFilterInput(self::SYNCHRONIZE, FILTER_FLAG_ENCODE_LOW);

        if (!Node::checkNID($arg)) {
            return;
        }
        $this->_actionSynchronizeObjectLinksInstance = $this->_cacheInstance->newNodeByType($arg);

        echo $this->_displayInstance->convertInlineIconFace('DEFAULT_ICON_SYNLNK') . $this->_displayInstance->convertInlineObjectColor($this->_actionSynchronizeObjectLinksInstance);

        // Synchronisation.
        $this->_actionSynchronizeObjectLinksInstance->syncLinks();
    }

    protected string $_actionAddProperty = '';
    protected string $_actionAddPropertyObject = '';
    protected string $_actionAddPropertyValue = '';
    protected bool $_actionAddPropertyProtected = false;
    protected bool $_actionAddPropertyObfuscateLinks = false;
    protected bool $_actionAddPropertyError = false;
    protected string $_actionAddPropertyErrorMessage = 'Initialisation de la supression.';
    public function getAddPropertyError(): bool
    {
        return $this->_actionAddPropertyError;
    }
    public function getAddPropertyErrorMessage(): string
    {
        return $this->_actionAddPropertyErrorMessage;
    }
    /**
     * Ajoute une propriété à l'objet en cours.
     * Lit la propriété dans l'argument ADD_PROPERTY, l'objet concerné dans
     * ADD_PROPERTY_OBJECT (objet en cours si absent) et sa valeur dans
     * ADD_PROPERTY_VALUE. Crée si besoin les objets textes de la propriété et
     * de la valeur, puis écrit le lien l>objet>valeur>propriété signé par
     * l'entité fantôme.
     * Nécessite l'option groupée GroupAddProperty.
     */
    protected function _addProperty(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddProperty')) {
            return;
        }

        $argAdd = $this->getFilterInput(self::ADD_PROPERTY, FILTER_FLAG_ENCODE_LOW);
        if ($argAdd == '') {
            return;
        }
        $this->_actionAddProperty = $argAdd;

        // Si on crée une nouvelle propriété.
        $argObj = $this->getFilterInput(self::ADD_PROPERTY_OBJECT, FILTER_FLAG_ENCODE_LOW);
        $argVal = $this->getFilterInput(self::ADD_PROPERTY_VALUE);
        $argPrt = filter_has_var(INPUT_POST, self::ADD_PROPERTY_PROTECTED);
        $argObf = filter_has_var(INPUT_POST, self::ADD_PROPERTY_OBFUSCATED);

        // Sauvegarde les valeurs.
        if ($argVal != '') {
            if ($argObj == '') {
                $this->_actionAddPropertyObject = $this->_nebuleInstance->getCurrentObjectOID();
            } else {
                $this->_actionAddPropertyObject = $argObj;
            }
            $this->_actionAddPropertyValue = $argVal;
            if ($this->_configurationInstance->getOptionAsBoolean('permitProtectedObject')) {
                $this->_actionAddPropertyProtected = $argPrt;
            }
            if ($this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')) {
                $this->_actionAddPropertyObfuscateLinks = $argObf;
            }
        } else {
            $this->_metrologyInstance->addLog('action _addProperty null value', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
            $this->_actionAddPropertyError = true;
            $this->_actionAddPropertyErrorMessage = 'Valeur vide.';
        }

        $prop = $this->_actionAddProperty;
        $propID = $this->getNidFromData($prop);
        $this->_metrologyInstance->addLog('action add property ' . $prop, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
        $objectID = $this->_actionAddPropertyObject;
        $this->_metrologyInstance->addLog('action add property for ' . $objectID, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
        $value = $this->_actionAddPropertyValue;
        $valueID = $this->getNidFromData($value);
        $this->_metrologyInstance->addLog('action add property value : ' . $value, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
        $protected = $this->_actionAddPropertyProtected;
        if ($protected) {
            $this->_metrologyInstance->addLog('action add property protected', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
        }
        if ($this->_actionAddPropertyObfuscateLinks) {
            $this->_metrologyInstance->addLog('action add property with obfuscated links', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');
        }

        if (!$this->_nebuleInstance->getIoInstance()->checkObjectPresent($propID)) {
            $this->createTextAsObject($prop);
        }
        if (!$this->_nebuleInstance->getIoInstance()->checkObjectPresent($valueID)) {
            $this->createTextAsObject($value, $protected, $this->_actionAddPropertyObfuscateLinks);
        }

        $link = 'l>' . $objectID . '>' . $valueID . '>' . $propID;
        if ($this->_actionAddPropertyObfuscateLinks
            && $this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
        ) {
            // Dissimulation : réécrit le registre via Node::addLink(), qui
            // pose les marques 'c' (cf LSD).
            $node = $this->_cacheInstance->newNode($objectID);
            if ($node !== null) {
                $node->addLink($link, true);
            }
        } else {
            $instanceBL = new \Nebule\Library\BlocLink($this->_nebuleInstance, 'new');
            $instanceBL->addLink($link);
            $instanceBL->signWrite($this->_entitiesInstance->getGhostEntityInstance(), '');
        }
    }
}