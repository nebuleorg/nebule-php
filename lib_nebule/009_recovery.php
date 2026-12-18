<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Recovery entities class for the nebule library.
 * Must be serialized on PHP session with nebule class.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class Recovery extends Functions
{
    public const array SESSION_SAVED_VARS = array(
        '_recoveryEntities',
        '_recoveryEntitiesInstances',
        '_recoveryEntitiesSigners',
    );

    private array $_recoveryEntities = array();
    private array $_recoveryEntitiesInstances = array();
    private array $_recoveryEntitiesSigners = array();


    public function setServerEntityAsRecovery(Entity $instance): void
    {
        if (!$this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')) {
            return;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsRecovery')) {
            $this->_addAsLocalRecovery($instance);
            $this->_metrologyInstance->addLog('Add server entity as recovery', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'fa22c32d');
        }
    }

    public function setDefaultEntityAsRecovery(Entity $instance): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (!$this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')) {
            return;
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsRecovery')) {
            $this->_addAsLocalRecovery($instance);
            $this->_metrologyInstance->addLog('Add default entity as recovery', Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'd8bcdd46');
        }
    }

    private function _addAsLocalRecovery(Node $instance, string $signer='0'): void
    {
        $eid = $instance->getID();
        if ($eid == '0') {
            return;
        }
        $this->_recoveryEntities[$eid] = $eid;
        $this->_recoveryEntitiesInstances[$eid] = $instance;
        $this->_recoveryEntitiesSigners[$eid] = $signer;
    }

    public function setLinkedRecoveryEntities(Entities $entitiesInstance): void
    {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        // Ne réinitialise pas toute la liste : les entités serveur et défaut,
        // ajoutées comme entités de recouvrement forcées (signataire '0'),
        // se cumulent avec celles déclarées par des liens. Seules les entités
        // issues des liens sont purgées avant relecture, afin qu'une
        // révocation par lien 'x' soit bien prise en compte.
        foreach ($this->_recoveryEntitiesSigners as $eid => $signer) {
            if ($signer !== '0') {
                unset($this->_recoveryEntities[$eid]);
                unset($this->_recoveryEntitiesInstances[$eid]);
                unset($this->_recoveryEntitiesSigners[$eid]);
            }
        }

        if (!$this->_configurationInstance->getOptionAsBoolean('permitRecoveryEntities')) {
            return;
        }

        $refRecovery = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_ENTITE_RECOUVREMENT);

        // Les liens de recouvrement sont créés par l'action d'ajout de la page
        // des options avec la forme : f>serverEID>cibleEID>refRecovery.
        $list = array();
        if ($this->_configurationInstance->getOptionAsBoolean('permitServerEntityAsAuthority')) {
            $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entitiesInstance->getServerEntityEID(),
                'bl/rl/nid3' => $refRecovery,
                'bl/rl/nid4' => '',
                'bs/rs1/eid' => $entitiesInstance->getServerEntityEID(),
            );
            $entitiesInstance->getServerEntityInstance()->getLinks($list, $filter, 'authority', false);
        }

        if ($this->_configurationInstance->getOptionAsBoolean('permitDefaultEntityAsAuthority')) {
            $filter = array(
                'bl/rl/req' => 'f',
                'bl/rl/nid1' => $entitiesInstance->getServerEntityEID(),
                'bl/rl/nid3' => $refRecovery,
                'bl/rl/nid4' => '',
                'bs/rs1/eid' => $entitiesInstance->getDefaultEntityEID(),
            );
            $entitiesInstance->getServerEntityInstance()->getLinks($list, $filter, 'authority', false);
        }

        foreach ($list as $link) {
            $instance = $this->_cacheInstance->newNodeByType($link->getParsed()['bl/rl/nid2'], \Nebule\Library\Cache::TYPE_ENTITY);
            $signers = $link->getSignersEID();
            $this->_addAsLocalRecovery($instance, $signers[0] ?? '0');
        }
        unset($list);
    }

    public function getRecoveryEntities(): array
    {
        return $this->_recoveryEntities;
    }

    public function getRecoveryEntitiesInstance(): array
    {
        return $this->_recoveryEntitiesInstances;
    }

    public function getRecoveryEntitiesSigners(): array
    {
        return $this->_recoveryEntitiesSigners;
    }

    public function getIsRecoveryEntity($entity): bool
    {
        if (is_a($entity, 'Nebule\Library\Node')) {
            $entity = $entity->getID();
        }
        if ($entity == '0') {
            return false;
        }

        foreach ($this->_recoveryEntities as $recovery) {
            if ($entity == $recovery) {
                return true;
            }
        }
        return false;
    }
}
