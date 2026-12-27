<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Authorities class for the nebule library.
 * Must be serialized on PHP session with nebule class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Authorities extends Functions
{
    public const array SESSION_SAVED_VARS = array(
        '_puppetmasterID',
        '_puppetmasterInstance',
        '_securityAuthoritiesID',
        '_securityAuthoritiesInstance',
        '_securitySignersInstance',
        '_codeAuthoritiesID',
        '_codeAuthoritiesInstance',
        '_codeSignersInstance',
        '_directoryAuthoritiesID',
        '_directoryAuthoritiesInstance',
        '_directorySignersInstance',
        '_timeAuthoritiesID',
        '_timeAuthoritiesInstance',
        '_timeSignersInstance',
        '_authoritiesID',
        '_authoritiesInstances',
        '_localAuthoritiesID',
        '_localAuthoritiesInstances',
        '_localAuthoritiesForced',
        '_localAuthoritiesSigners',
        '_specialEntitiesID',
    );

    private string $_puppetmasterID = '';
    private ?Entity $_puppetmasterInstance = null;
    private array $_securityAuthoritiesID = array();
    private array $_securityAuthoritiesInstance = array();
    private array $_securitySignersInstance = array();
    private array $_codeAuthoritiesID = array();
    private array $_codeAuthoritiesInstance = array();
    private array $_codeSignersInstance = array();
    private array $_directoryAuthoritiesID = array();
    private array $_directoryAuthoritiesInstance = array();
    private array $_directorySignersInstance = array();
    private array $_timeAuthoritiesID = array();
    private array $_timeAuthoritiesInstance = array();
    private array $_timeSignersInstance = array();
    private array $_authoritiesID = array();
    private array $_authoritiesInstances = array();
    private array $_localAuthoritiesID = array();
    private array $_localAuthoritiesInstances = array();
    private array $_localAuthoritiesForced = array();
    private array $_localAuthoritiesSigners = array();
    private array $_specialEntitiesID = array();

    protected function _initialisation(): void {
        $this->_findPuppetmaster();
        $this->_findGlobalAuthorities();
        $this->_findLocalAuthorities();
        $this->_metrologyInstance->addLog('instancing class Authorities', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '16aa56f1');
    }

    /**
     * Récupération du maître.
     *
     * Définit par une option ou en dur dans une constante.
     *
     * @return void
     */
    private function _findPuppetmaster(): void {
        $this->_puppetmasterID = $this->_configurationInstance->getOptionUntyped('puppetmaster');
        $this->_puppetmasterInstance = $this->_cacheInstance->newNodeByType($this->_puppetmasterID, \Nebule\Library\Cache::TYPE_ENTITY);
        $this->_metrologyInstance->addLog('Find puppetmaster ' . $this->_puppetmasterID, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '88848d09');
    }



    /**
     * Find all global authorities entities after the puppetmaster.
     *
     * @return void
     */
    private function _findGlobalAuthorities(): void {
        $this->findEntityByType(References::RID_SECURITY_AUTHORITY,
            $this->_securityAuthoritiesID,
            $this->_securityAuthoritiesInstance,
            $this->_securitySignersInstance,
            'security');
        $this->findEntityByType(References::RID_CODE_AUTHORITY,
            $this->_codeAuthoritiesID,
            $this->_codeAuthoritiesInstance,
            $this->_codeSignersInstance,
            'code');
        $this->findEntityByType(References::RID_DIRECTORY_AUTHORITY,
            $this->_directoryAuthoritiesID,
            $this->_directoryAuthoritiesInstance,
            $this->_directorySignersInstance,
            'directory');
        $this->findEntityByType(References::RID_TIME_AUTHORITY,
            $this->_timeAuthoritiesID,
            $this->_timeAuthoritiesInstance,
            $this->_timeSignersInstance,
            'time');
    }

    /**
     * Find authorities designated by the links of a signer, by their role.
     *
     * The designation links are 'l > rid > designated entity eid > rid' signed
     * by the signer. With the default signer (empty), the puppetmaster of the
     * configuration is used; if no designation link exists, the signer itself
     * holds the role, unless fallbackOnSigner is false.
     * Used by modules to compute the designations written by another entity
     * than the puppetmaster, e.g. the pending designations of the permitDefaultEntityAsMaster mode.
     *
     * @param string $rid
     * @param array  $listEID
     * @param array  $listInstances
     * @param array  $signersInstances
     * @param string $name
     * @param string $signerEID
     * @param bool   $fallbackOnSigner
     * @return void
     */
    public function findEntityByType(string $rid, array &$listEID, array &$listInstances, array &$signersInstances, string $name, string $signerEID = '', bool $fallbackOnSigner = true): void {
        if ($signerEID === '') {
            $signerEID = $this->_puppetmasterID;
        }
        $instance = $this->_cacheInstance->newNodeByType($rid, Cache::TYPE_NODE);
        $links = array();
        $filter = array(
            'bl/rl/req' => 'l',
            'bl/rl/nid1' => $rid,
            'bl/rl/nid3' => $rid,
            'bl/rl/nid4' => '',
            'bs/rs1/eid' => $signerEID,
        );
        // Lecture de résolution de l'instance : mode restreint, une
        // suppression signée de l'entité ghost n'y est pas prise en compte.
        $instance->getLinksRestricted($links, $filter, 'all', false);

        if (count($links) === 0) {
            if ($fallbackOnSigner) {
                $signerInstance = $this->_cacheInstance->newNodeByType($signerEID, Cache::TYPE_ENTITY);
                $listEID[$signerEID] = $signerEID;
                $listInstances[$signerEID] = $signerInstance;
                $signersInstances[$signerEID] = $signerInstance;
            }
            return;
        }

        foreach ($links as $link) {
            $eid = $link->getParsed()['bl/rl/nid2'];
            $instance = $this->_cacheInstance->newNodeByType($eid, \Nebule\Library\Cache::TYPE_ENTITY);
            // Une autorité désignée doit être une entité à clé publique valide.
            // Les liens non signés du puppetmaster sont déjà écartés par le
            // filtre structurel ; ceci écarte une désignation invalide.
            if (!$instance instanceof \Nebule\Library\Entity
                || !$instance->getIsPublicKey()
            ) {
                $this->_metrologyInstance->addLog('Find ' . $name . ' authority ' . $eid . ', not a valid public key entity', Metrology::LOG_LEVEL_ERROR, __METHOD__, '3f7c5a90');
                continue;
            }
            $listEID[$eid] = $eid;
            $listInstances[$eid] = $instance;
            $signersInstances[$eid] = $link->getSignersEID();
            $this->_metrologyInstance->addLog('Find ' . $name . ' authority ' . $eid, Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'e6f75b5e');
        }
    }

    public function getPuppetmasterEID(): string { return $this->_puppetmasterID; }
    public function getPuppetmasterInstance(): Entity { return $this->_puppetmasterInstance; }

    public function getSecurityAuthoritiesEID(): array { return $this->_securityAuthoritiesID; }
    public function getSecurityAuthoritiesInstance(): array { return $this->_securityAuthoritiesInstance; }
    public function getSecuritySignersInstance(): array { return $this->_securitySignersInstance; }

    public function getCodeAuthoritiesEID(): array { return $this->_codeAuthoritiesID; }
    public function getCodeAuthoritiesInstance(): array { return $this->_codeAuthoritiesInstance; }
    public function getCodeSignersInstance(): array { return $this->_codeSignersInstance; }

    public function getDirectoryAuthoritiesEID(): array { return $this->_directoryAuthoritiesID; }
    public function getDirectoryAuthoritiesInstance(): array { return $this->_directoryAuthoritiesInstance; }
    public function getDirectorySignersInstance(): array { return $this->_directorySignersInstance; }

    public function getTimeAuthoritiesEID(): array { return $this->_timeAuthoritiesID; }
    public function getTimeAuthoritiesInstance(): array { return $this->_timeAuthoritiesInstance; }
    public function getTimeSignersInstance(): array { return $this->_timeSignersInstance; }



    /**
     * Ajoute les autorités locales par défaut.
     *
     * @return void
     */
    private function _findLocalAuthorities(): void {
        $this->_authoritiesID[$this->_puppetmasterID] = $this->_puppetmasterID;
        $this->_authoritiesInstances[$this->_puppetmasterID] = $this->_puppetmasterInstance;
        $this->_specialEntitiesID[$this->_puppetmasterID] = $this->_puppetmasterID;
        foreach ($this->_securityAuthoritiesID as $item) {
            $this->_authoritiesID[$item] = $item;
            $this->_authoritiesInstances[$item] = $this->_securityAuthoritiesInstance[$item];
            $this->_specialEntitiesID[$item] = $item;
        }
        foreach ($this->_codeAuthoritiesID as $item) {
            $this->_authoritiesID[$item] = $item;
            $this->_authoritiesInstances[$item] = $this->_codeAuthoritiesInstance[$item];
            $this->_specialEntitiesID[$item] = $item;
            $this->_localAuthoritiesID[$item] = $item;
            $this->_localAuthoritiesInstances[$item] =$this->_codeAuthoritiesInstance[$item];
            $this->_localAuthoritiesForced[$item] = true;
            $this->_localAuthoritiesSigners[$item] = $this->_puppetmasterID;
        }
        foreach ($this->_directoryAuthoritiesID as $item) {
            $this->_specialEntitiesID[$item] = $item;
        }
        foreach ($this->_timeAuthoritiesID as $item) {
            $this->_specialEntitiesID[$item] = $item;
        }
    }

    public function setServerEntityAsAuthorities(Entity $instance): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $eid = $instance->getID();
        if ($this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority') && !$this->_rescueInstance->getModeRescue()) {
            $this->_addAsLocalAuthority($instance, $eid, '0', true);
            $this->_metrologyInstance->addLog('Add server entity as authority', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '0ccb0886');
        }
    }

    public function setDefaultEntityAsAuthorities(Entity $instance): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        $eid = $instance->getID();
        if ($this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsAuthority') && !$this->_rescueInstance->getModeRescue()) {
            $this->_addAsLocalAuthority($instance, $eid, '0', true);
            $this->_metrologyInstance->addLog('Add default entity as authority', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '95cc6196');
        }
    }

    /**
     * Ajoute une entité comme autorité locale.
     *
     * Le marqueur $forced indique si la désignation comme autorité locale
     * vient de la configuration (serveur, défaut ou autorités de code) ou
     * d'un lien signé. Seules les autorités non forcées peuvent être
     * révoquées par un lien.
     *
     * @param Entity $instance
     * @param string $eid
     * @param string $signer
     * @param boolean $forced
     * @return void
     */
    private function _addAsLocalAuthority(Entity $instance, string $eid, string $signer='0', bool $forced=false): void {
        if ($eid == '0') {
            return;
        }
        $this->_authoritiesID[$eid] = $eid;
        $this->_authoritiesInstances[$eid] = $instance;
        $this->_specialEntitiesID[$eid] = $eid;
        $this->_localAuthoritiesID[$eid] = $eid;
        $this->_localAuthoritiesInstances[$eid] = $instance;
        $this->_localAuthoritiesSigners[$eid] = $signer;
        $this->_localAuthoritiesForced[$eid] = $forced;
    }

    /**
     * Ajoute les entités marquées comme autorités locales par des liens.
     *
     * Ne réinitialise pas toute la liste : les autorités locales forcées,
     * définies par la configuration (serveur, défaut ou autorités de code),
     * se cumulent avec celles déclarées par des liens. Seules les autorités
     * non forcées, issues des liens, sont purgées avant relecture, afin
     * qu'une révocation par lien 'x' soit bien prise en compte.
     *
     * @param Entities $entitiesInstance
     * @return void
     */
    public function setLinkedLocalAuthorities(Entities $entitiesInstance): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        foreach ($this->_localAuthoritiesID as $eid => $id) {
            if (!($this->_localAuthoritiesForced[$eid] ?? false)) {
                unset($this->_localAuthoritiesID[$eid]);
                unset($this->_localAuthoritiesInstances[$eid]);
                unset($this->_localAuthoritiesSigners[$eid]);
                unset($this->_localAuthoritiesForced[$eid]);
                if (!$this->getIsGlobalAuthorityEID($eid)) {
                    unset($this->_authoritiesID[$eid]);
                    unset($this->_authoritiesInstances[$eid]);
                    unset($this->_specialEntitiesID[$eid]);
                }
            }
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitLocalSecondaryAuthorities')) {
            return;
        }

        $refAuthority = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_ENTITE_AUTORITE_LOCALE);

        // Les liens d'autorités locales sont créés par l'action d'ajout de la
        // page des options avec la forme : f>serverEID>cibleEID>refAuthority.
        $list = array();
        if ($this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority') && !$this->_rescueInstance->getModeRescue()) {
            $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entitiesInstance->getServerEntityEID(),
                'bl/rl/nid3' => $refAuthority,
                'bl/rl/nid4' => '',
                'bs/rs1/eid' => $entitiesInstance->getServerEntityEID(),
            );
            // Lecture de résolution de l'instance : mode restreint, une
            // suppression signée de l'entité ghost n'y est pas prise en compte.
            $entitiesInstance->getServerEntityInstance()->getLinksRestricted($list, $filter, 'authority', false);
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsAuthority') && !$this->_rescueInstance->getModeRescue()) {
            $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entitiesInstance->getServerEntityEID(),
                'bl/rl/nid3' => $refAuthority,
                'bl/rl/nid4' => '',
                'bs/rs1/eid' => $entitiesInstance->getDefaultEntityEID(),
            );
            // Lecture de résolution de l'instance : mode restreint, une
            // suppression signée de l'entité ghost n'y est pas prise en compte.
            $entitiesInstance->getServerEntityInstance()->getLinksRestricted($list, $filter, 'authority', false);
        }

        foreach ($list as $link) {
            $eid = $link->getParsed()['bl/rl/nid2'];
            if ($eid == '0' || $eid == '') {
                continue;
            }
            $instance = $this->_cacheInstance->newNodeByType($eid, \Nebule\Library\Cache::TYPE_ENTITY);
            $signers = $link->getSignersEID();
            $this->_addAsLocalAuthority($instance, $eid, $signers[0] ?? '0');
            $this->_metrologyInstance->addLog('add as local authority EID=' . $eid, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '0074f2c6');
        }
        unset($list);
    }

    /**
     * Lit la liste des ID des autorités.
     *
     * @return array:string
     */
    public function getAuthoritiesID(): array { return $this->_authoritiesID; }

    /**
     * Lit la liste des instances des autorités.
     *
     * @return array:Entity
     */
    public function getAuthoritiesInstance(): array { return $this->_authoritiesInstances; }

    /**
     * Lit la liste des ID des autorités locales.
     *
     * @return array:string
     */
    public function getLocalAuthoritiesID(): array { return $this->_localAuthoritiesID; }

    /**
     * Lit la liste des instances des autorités locales.
     *
     * @return array:Entity
     */
    public function getLocalAuthoritiesInstance(): array { return $this->_localAuthoritiesInstances; }

    /**
     * Lit la liste des autorités locales déclarants des autorités locales.
     *
     * @return array:string
     */
    public function getLocalAuthoritiesSigners(): array { return $this->_localAuthoritiesSigners; }

    /**
     * Lit la liste des marqueurs « forcé » des autorités locales.
     * Une autorité locale forcée est définie par la configuration,
     * les autres sont définies par des liens.
     *
     * @return array:boolean
     */
    public function getLocalAuthoritiesForced(): array { return $this->_localAuthoritiesForced; }

    /**
     * Lit la liste des ID des entités avec des rôles.
     *
     * @return array:string
     */
    public function getSpecialEntitiesID(): array { return $this->_specialEntitiesID; }

    public function getIsGlobalAuthority(Entity $entity): bool { return $this->getIsGlobalAuthorityEID($entity->getID()); }
    public function getIsGlobalAuthorityEID(string $eid): bool {
        return ($eid == $this->_puppetmasterID || in_array($eid, $this->_securityAuthoritiesID) || in_array($eid, $this->_codeAuthoritiesID));
    }

    public function getIsLocalAuthority(Entity $entity): bool { return $this->getIsLocalAuthorityEID($entity->getID()); }
    public function getIsLocalAuthorityEID(string $eid): bool { return in_array($eid, $this->_localAuthoritiesID); }

    public function getIsForcedLocalAuthority(Entity $entity): bool { return $this->getIsForcedLocalAuthorityEID($entity->getID()); }
    public function getIsForcedLocalAuthorityEID(string $eid): bool { return ($this->_localAuthoritiesForced[$eid] ?? false); }

    public function getIsPuppetMaster(Entity $entity): bool { return $this->getIsPuppetMasterEID($entity->getID()); }
    public function getIsPuppetMasterEID(string $eid): bool { return $eid == $this->_puppetmasterID; }

    public function getIsSecurityMaster(Entity $entity): bool { return $this->getIsSecurityMasterEID($entity->getID()); }
    public function getIsSecurityMasterEID(string $eid): bool { return in_array($eid, $this->_securityAuthoritiesID); }

    public function getIsCodeMaster(Entity $entity): bool { return $this->getIsCodeMasterEID($entity->getID()); }
    public function getIsCodeMasterEID(string $eid): bool { return in_array($eid, $this->_codeAuthoritiesID); }
    /**
     * Retourne si au moins un des signataires fait partie des maîtres du code.
     * Les maîtres du code pouvant être détenus et utilisés de façon
     * désynchronisée, chaque lien n'est généralement signé que d'un seul.
     *
     * @param array:string $eids Liste des EID des signataires.
     * @return boolean
     */
    public function getIsCodeMasterEIDs(array $eids): bool {
        foreach ($eids as $eid) {
            if (in_array($eid, $this->_codeAuthoritiesID)) {
                return true;
            }
        }
        return false;
    }

    public function getIsDirectoryMaster(Entity $entity): bool { return $this->getIsDirectoryMasterEID($entity->getID()); }
    public function getIsDirectoryMasterEID(string $eid): bool { return in_array($eid, $this->_directoryAuthoritiesID); }

    public function getIsTimeMaster(Entity $entity): bool { return $this->getIsTimeMasterEID($entity->getID()); }
    public function getIsTimeMasterEID(string $eid): bool { return in_array($eid, $this->_timeAuthoritiesID); }
}