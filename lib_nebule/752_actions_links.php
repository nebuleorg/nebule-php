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
    public const string UPLOAD_SIGNED = 'actupsl';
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
     * Écrit un lien pré-signé téléchargé.
     * Fonction désactivée en attente de refactoring : le corps est commenté.
     */
    protected function _actionUploadLink_DISABLED(LinkRegister $link): void
    {
        /*if (!$link->getValid()
            || true // FIXME
        )
            return;

        $this->_metrologyInstance->addLog('action upload link', Metrology::LOG_LEVEL_AUDIT, __METHOD__, '00000000');

        if ($link->getSigned()
            && (($link->getSignersEID() == $this->_authoritiesInstance->getCodeAuthoritiesEID()
                    && $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                )
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            $link->write();
            $this->_metrologyInstance->addLog('action upload link - signed link ' . $link->getRaw(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
        } elseif ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
            $link = $this->_cacheInstance->newBlockLink('new');
            $link->addLink(
                $link->getParsed()['bl/rl/req'] . '>'
                . $link->getParsed()['bl/rl/nid1'] . '>'
                . $link->getParsed()['bl/rl/nid2'] . '>'
                . $link->getParsed()['bl/rl/nid3']
            );
            $link->signWrite();
            $this->_metrologyInstance->addLog('action upload link - unsigned link ' . $link->getRaw(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
        }*/
    }



    protected ?BlocLink $_actionObfuscateLinkInstance = null;
    /**
     * Obfusque un lien signé.
     * Lit l'ID du bloc de lien dans l'argument OBFUSCATE et dissimule le lien
     * s'il est valide et signé. Nécessite l'option groupée GroupObfuscateLink
     * et l'option permitObfuscatedLink.
     * Le traitement est partiellement désactivé (FIXME).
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
            || !$this->_actionObfuscateLinkInstance->getSigned() // FIXME
        ) {
            return;
        }

        // On dissimule le lien.
        //$this->_actionObfuscateLinkInstance->obfuscateWrite(); FIXME
    }

    //protected string $_actionSignLinkInstance1 = '';
    //protected bool $_actionSignLinkInstance1Obfuscate = false;
    /*protected function _extractActionSignLink1(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSignLink'))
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
    /**
     * Signe un lien à partir de sa forme texte.
     * Si l'entité est déverrouillée, le lien est recréé et signé par l'entité
     * fantôme, avec obfuscation possible via l'argument $sign_obfuscate ;
     * sinon le lien n'est écrit que s'il est déjà signé et que les droits
     * permitPublicUploadLink ou permitPublicUploadCodeAuthoritiesLink le
     * permettent.
     *
     * @param string $sign          Nom de l'argument portant le lien à signer.
     * @param string $sign_obfuscate Nom de l'argument de demande d'obfuscation.
     */
    protected function _actionSignLinkNew(string $sign, string $sign_obfuscate): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $link = $this->getFilterInput($sign);
        if ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, 'new');
            $obfuscate = false;
            if ($this->_configurationInstance->getOptionUntyped('defaultObfuscateLinks')) {
                $obfuscate = $this->_nebuleInstance->getHaveInput($sign_obfuscate);
            }
            $blockLinkInstance->addLink($link, $obfuscate);
            $this->_metrologyInstance->addLog('sign arg=' . $sign . ' RL=' . $link, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'be97740a');
            $blockLinkInstance->signWrite();
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            if ($blockLinkInstance->getSigned()) {
                $blockLinkInstance->write();
            }
        } elseif ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')) {
            $blockLinkInstance = new BlocLink($this->_nebuleInstance, $link);
            //if ($blockLinkInstance->getSigned()) // FIXME check the signer
            //    $blockLinkInstance->write();
        }
    }

    //protected string $_actionSignLinkInstance2 = '';
    //protected bool $_actionSignLinkInstance2Obfuscate = false;
    /*protected function _extractActionSignLink2(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSignLink'))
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
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSignLink'))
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
     * Lit le lien dans l'argument UPLOAD_SIGNED, vérifie sa validité, sa
     * signature et le droit du signataire, puis le transmet à l'écriture.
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
            && ($instance->getSignersEID() == $this->_authoritiesInstance->getCodeAuthoritiesEID()
                || $permitNotCodeMaster
            )
        ) {
            $this->_actionUploadLinkInstance = $instance;

            // Lien pré-signé.
            if (is_a($this->_actionUploadLinkInstance, 'Nebule\\Library\\LinkRegister')) {
                $this->_actionUploadLink_DISABLED($this->_actionUploadLinkInstance);
            }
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
    public function getUploadFileSignedLinks(): bool
    {
        return $this->_actionUploadFileLinks;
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
        $upname = mb_convert_encoding(strtok(trim((string)htmlspecialchars($_FILES[self::UPLOAD_FILE_LINKS]['name'])), "\n"), 'UTF-8');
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
        $this->_actionUploadFileLinksSize = $upsize;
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
     *   les liens signés du maître du code sont acceptés ;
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
     *
     * @return void
     */
    protected function _writeUploadFileLinks(): void
    {
        // Ecrit les liens correctement signés.
        $updata = file($this->_actionUploadFileLinksPath);
        $nbLinks = 0; // FIXME unused
        $nbLines = 0; // FIXME unused
        foreach ($updata as $line) {
            if (substr($line, 0, 21) != 'nebule/liens/version/') {
                $nbLines++;
                $instance = $this->_cacheInstance->newBlockLink($line);
                if ($instance->getValid()) {
                    if ($instance->getSigned()
                        && (($instance->getSignersEID() == $this->_authoritiesInstance->getCodeAuthoritiesEID()
                                && $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                            )
                            || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                            || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
                        )
                    ) {
                        $instance->write();
                        $nbLinks++;
                        $this->_metrologyInstance->addLog('action upload file links - signed link ' . $instance->getRaw(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
                    } elseif ($this->_entitiesInstance->getConnectedEntityIsUnlocked()) {
                        /*$instance = $this->_cacheInstance->newBlockLink('new'); FIXME
                        $instance->addLink(
                            $instance->getParsed()['bl/rl/req'] . '>'
                            . $instance->getParsed()['bl/rl/nid1'] . '>'
                            . $instance->getParsed()['bl/rl/nid2'] . '>'
                            . $instance->getParsed()['bl/rl/nid3']
                        );
                        $instance->signWrite();*/
                        $nbLinks++;
                        $this->_metrologyInstance->addLog('action upload file links - unsigned link ' . $instance->getRaw(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '00000000');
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

        $instanceBL = new \Nebule\Library\BlocLink($this->_nebuleInstance, 'new');
        $instanceBL->addLink('l>' . $objectID . '>' . $valueID . '>' . $propID);
        $instanceBL->signWrite($this->_entitiesInstance->getGhostEntityInstance(), '');
    }
}