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
    const OBFUSCATE = 'actobflnk';
    const SIGN1 = 'actsiglnk1';
    const SIGN1_OBFUSCATE = 'actsiglnk1o';
    const SIGN2 = 'actsiglnk2';
    const SIGN2_OBFUSCATE = 'actsiglnk2o';
    const SIGN3 = 'actsiglnk3';
    const SIGN3_OBFUSCATE = 'actsiglnk3o';
    const UPLOAD_SIGNED = 'actupsl';
    const UPLOAD_FILE_LINKS = 'actupfl';
    const SYNCHRONIZE = 'actsynlnk';
    const ADD_PROPERTY = 'actaddprop';
    const ADD_PROPERTY_OBJECT = 'actaddpropobj';
    const ADD_PROPERTY_VALUE = 'actaddpropval';
    const ADD_PROPERTY_PROTECTED = 'actaddpropprf';
    const ADD_PROPERTY_OBFUSCATED = 'actaddpropobf';



    public function initialisation(): void {}
    public function genericActions(): void {
        $this->_extractActionObfuscateLink();
        $this->_extractActionSynchronizeObjectLinks();
        $this->_extractActionAddProperty();

        if ($this->_actionObfuscateLinkInstance !== null
            && $this->_actionObfuscateLinkInstance != ''
            && is_a($this->_actionObfuscateLinkInstance, 'Nebule\Library\LinkRegister')
            && $this->_configurationInstance->getOptionAsBoolean('permitObfuscatedLink')
        ) {
            $this->_actionObfuscateLink();
        }
        if ($this->_actionSynchronizeObjectLinksInstance != '') {
            $this->_actionSynchronizeObjectLinks();
        }
        if ($this->_actionAddProperty != '') {
            $this->_actionAddProperty();
        }
    }
    public function specialActions(): void {
        // Vérifie que l'action de chargement de lien soit permise.
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
        ) {
            if ($this->_nebuleInstance->getHaveInput(self::SIGN1)) {
                $this->_actionSignLinkNew($this::SIGN1, $this::SIGN1_OBFUSCATE);
            }
            if ($this->_nebuleInstance->getHaveInput(self::SIGN2)) {
                $this->_actionSignLinkNew($this::SIGN2, $this::SIGN2_OBFUSCATE);
            }
            if ($this->_nebuleInstance->getHaveInput(self::SIGN3)) {
                $this->_actionSignLinkNew($this::SIGN3, $this::SIGN3_OBFUSCATE);
            }


            // Extrait les actions.
            //$this->_extractActionSignLink1();
            //$this->_extractActionSignLink2();
            //$this->_extractActionSignLink3();
            $this->_extractActionUploadLink();
            $this->_extractActionUploadFileLinks();
        }

        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            && ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            // Lien à signer 1.
            /*if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
                && $this->_actionSignLinkInstance1 != ''
            )
                $this->_actionSignLink($this->_actionSignLinkInstance1, $this->_actionSignLinkInstance1Obfuscate);

            // Lien à signer 2.
            if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
                && is_a($this->_actionSignLinkInstance2, 'Nebule\Library\LinkRegister')
            )
                $this->_actionSignLink($this->_actionSignLinkInstance2, $this->_actionSignLinkInstance2Obfuscate);

            // Lien à signer 3.
            if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupCreateLink')
                && is_a($this->_actionSignLinkInstance3, 'Nebule\Library\LinkRegister')
            )
                $this->_actionSignLink($this->_actionSignLinkInstance3, $this->_actionSignLinkInstance3Obfuscate);*/

            // Liens pré-signés.
            if ($this->_actionUploadLinkInstance !== null
                && is_a($this->_actionUploadLinkInstance, 'Nebule\Library\LinkRegister')
            ) {
                $this->_actionUploadLink_DISABLED($this->_actionUploadLinkInstance);
            }

            // Fichier de liens pré-signés.
            if ($this->_actionUploadFileLinks) {
                $this->_actionUploadFileLinks();
            }
        }
    }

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
    protected function _extractActionObfuscateLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupObfuscateLink')) {
            return;
        }

        $arg = $this->getFilterInput(self::OBFUSCATE);

        if ($arg != '') {
            $this->_actionObfuscateLinkInstance = $this->_cacheInstance->newBlockLink($arg);
        }
    }
    protected function _actionObfuscateLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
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
    protected function _extractActionUploadLink(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadLink')
            && ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            $arg = $this->getFilterInput(self::UPLOAD_SIGNED);

            $permitNotCodeMaster = false;
            if ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            ) {
                $permitNotCodeMaster = true;
            }

            if ($arg != '') {
                $instance = $this->_cacheInstance->newBlockLink($arg);
                if ($instance->getValid()
                    && $instance->getSigned()
                    && ($instance->getSignersEID() == $this->_authoritiesInstance->getCodeAuthoritiesEID()
                        || $permitNotCodeMaster
                    )
                ) {
                    $this->_actionUploadLinkInstance = $instance;
                }
                unset($instance);
            }
        }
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
    protected function _extractActionUploadFileLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if ($this->_configurationInstance->checkGroupedBooleanOptions('GroupUploadFileLinks')
            && ($this->_configurationInstance->getOptionAsBoolean('permitPublicUploadLink')
                || $this->_configurationInstance->getOptionAsBoolean('permitPublicUploadCodeAuthoritiesLink')
                || $this->_entitiesInstance->getConnectedEntityIsUnlocked()
            )
        ) {
            // Lit le contenu de la variable _FILE si un fichier est téléchargé.
            if (isset($_FILES[self::UPLOAD_FILE_LINKS]['error'])
                && $_FILES[self::UPLOAD_FILE_LINKS]['error'] == UPLOAD_ERR_OK
                && trim($_FILES[self::UPLOAD_FILE_LINKS]['name']) != ''
            ) {
                // Extraction des méta données du fichier.
                $upname = mb_convert_encoding(strtok(trim((string)htmlspecialchars($_FILES[self::UPLOAD_FILE_LINKS]['name'])), "\n"), 'UTF-8');
                $upsize = $_FILES[self::UPLOAD_FILE_LINKS]['size'];
                $uppath = $_FILES[self::UPLOAD_FILE_LINKS]['tmp_name'];

                // Si le fichier est bien téléchargé.
                if (file_exists($uppath)) {
                    // Si le fichier n'est pas trop gros.
                    if ($upsize <= $this->_configurationInstance->getOptionUntyped('ioReadMaxData')) {
                        // Ecriture des variables.
                        $this->_actionUploadFileLinks = true;
                        $this->_actionUploadFileLinksName = $upname;
                        $this->_actionUploadFileLinksSize = $upsize;
                        $this->_actionUploadFileLinksPath = $uppath;
                    } else {
                        $this->_metrologyInstance->addLog('action _extractActionUploadFileLinks File size too big', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
                        $this->_actionUploadFileLinksError = true;
                        $this->_actionUploadFileLinksErrorMessage = 'File size too big';
                    }
                } else {
                    $this->_metrologyInstance->addLog('action _extractActionUploadFileLinks File upload error', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
                    $this->_actionUploadFileLinksError = true;
                    $this->_actionUploadFileLinksErrorMessage = 'File upload error';
                }
            }
        }
    }
    /**
     * Transfert un fichier de liens pré-signés et les ajoute.
     *
     * Cette fonction est appelée par la fonction specialActions().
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
    protected function _actionUploadFileLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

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
    protected function _extractActionSynchronizeObjectLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupSynchronizeObjectLinks')) {
            return;
        }

        $arg = $this->getFilterInput(self::SYNCHRONIZE, FILTER_FLAG_ENCODE_LOW);

        if (Node::checkNID($arg)) {
            $this->_actionSynchronizeObjectLinksInstance = $this->_cacheInstance->newNodeByType($arg);
        }
    }
    protected function _actionSynchronizeObjectLinks(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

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
    protected function _extractActionAddProperty(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->checkGroupedBooleanOptions('GroupAddProperty')) {
            return;
        }

        $argAdd = $this->getFilterInput(self::ADD_PROPERTY, FILTER_FLAG_ENCODE_LOW);

        if ($argAdd != '') {
            $this->_actionAddProperty = $argAdd;
        }

        // Si on crée une nouvelle propriété.
        if ($this->_actionAddProperty != '') {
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
                $this->_metrologyInstance->addLog('action _extractActionAddProperty null value', Metrology::LOG_LEVEL_ERROR, __METHOD__, '00000000');
                $this->_actionAddPropertyError = true;
                $this->_actionAddPropertyErrorMessage = 'Valeur vide.';
            }
        }
    }
    protected function _actionAddProperty(): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');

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