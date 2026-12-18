<?php
declare(strict_types=1);
namespace Nebule\Library;
use Nebule\Library\nebule;

/**
 * Classe de gestion du côté social des liens par rapport à la réputation des entités.
 * Ne sélectionne que les liens des entités qui ne sont pas bien réputées.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Si le signataire du lien est une des entités de la liste, retourne un score de 1.
 * Sinon retourne un score de 0.
 */
class SocialUnreputation extends SocialMySelf implements SocialInterface
{
    public const string TYPE='unreputation';

    /**
     * Gère le classement social des liens.
     *
     * @param array &$links
     * @param string $socialClass
     * @return void
     */
    public function arraySocialFilter(array &$links, string $socialClass = ''): void
    {
        foreach ($links as $i => $link) {
            if ($this->linkSocialScore($link) < 1) {
                unset($links[$i]);
            }
        }
    }

    /**
     * Calcul le score social d'un lien.
     *
     * @param LinkRegister  &$link
     * @param string         $socialClass
     * @return float
     */
    public function linkSocialScore(LinkRegister &$link, string $socialClass = ''): float
    {
        $this->_nebuleInstance->getMetrologyInstance()->addLog('Ask link social=unreputation score for ' . $link->getRaw(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '8ebdabfa');

        // Si l'entité signataire du lien est une des entités autorités, retourne la valeur sociale 1.
        foreach ($this->_list as $id) {
            foreach ($link->getSignersEID() as $signer) {
                if (true) { // TODO
                    $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=unreputation score 1 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'fd932a98');
                    return 1;
                }
            }
        }

        // Sinon par défaut retourne la valeur sociale 0.
        foreach ($link->getSignersEID() as $signer) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=unreputation score 0 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '38f0db2c');
        }
        return 0;
    }
}
