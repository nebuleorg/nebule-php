<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe de gestion du côté social des liens limités à l'entité en cours.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Si le signataire du lien est l'entité en cours, retourne un score de 1.
 * Sinon retourne un score de 0.
 */
class SocialMySelf extends Social implements SocialInterface {
    public const string TYPE='myself';

    protected function _initialisation(): void {}

    /**
     * @param array &$links
     * @param string $socialClass
     * @return void
     */
    public function arraySocialFilter(array &$links, string $socialClass = ''): void {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        foreach ($links as $i => $link) {
            if ($this->linkSocialScore($link) != 1) {
                unset($links[$i]);
            }
        }
    }

    /**
     * @param LinkRegister  &$link
     * @param string         $socialClass
     * @return float
     */
    public function linkSocialScore(LinkRegister &$link, string $socialClass = ''): float {
        $this->_nebuleInstance->getMetrologyInstance()->addLog('Ask link social=myself score for ' . $link->getRaw(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'fef0e929');

        foreach ($link->getSignersEID() as $signer) {
            if ($signer == $this->_nebuleInstance->getEntitiesInstance()->getGhostEntityEID()) {
                $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=myself score 1 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'b10ae177');
                return 1;
            }
        }

        //foreach ($link->getSignersEID() as $signer)
        //    $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=myself score 0 for ' . $signer, Metrology::LOG_LEVEL_DEBUG);
        return 0;
    }



    /**
     * Liste pour le calcul/filtrage social.
     * @var array:string
     */
    protected array $_list = array();

    /**
     * Permet d'injecter une liste pour le calcul/filtrage social.
     * La liste doit contenir de préférence des ID d'objet et non des objets.
     * N'est utile que pour certains types de calculs sociaux.
     * La liste remplace la liste précédente. Un appel avec une liste vide ou
     * sans aucune entrée valide échoue et laisse la liste précédente intacte.
     *
     * @param array $listID
     * @param string $socialClass
     * @return boolean
     */
    public function setList(array $listID, string $socialClass = ''): bool {
//        $this->_metrologyInstance->addLog('track functions', Metrology::LOG_LEVEL_FUNCTION, __METHOD__, '1111c0de');
        if (sizeof($listID) == 0) {
            return false;
        }

        $list = array();
        foreach ($listID as $nid) {
            if (is_string($nid)
                && Node::checkNID($nid)
            ) {
                $list[$nid] = $nid;
            } elseif (is_a($nid, 'Nebule\Library\Entity')) {
                $id = $nid->getID();
                $list[$id] = $id;
            }
        }

        if (sizeof($list) == 0) {
            return false;
        }
        $this->_list = $list;
        return true;
    }

    /**
     * Permet de vider la liste pour le calcul/filtrage social.
     *
     * @param string $socialClass
     * @return boolean
     */
    public function unsetList(string $socialClass = ''): bool {
        $this->_list = array();
        return true;
    }
}
