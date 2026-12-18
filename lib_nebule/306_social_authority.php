<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe de gestion du côté social authority des liens générés par des autorités locales et globales.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Si le signataire du lien est une des entités autorités locales, retourne un score de 1.
 * Sinon retourne un score de 0.
 */
class SocialAuthority extends SocialMySelf implements SocialInterface
{
    public const string TYPE='authority';

    /**
     * Gère le classement social des liens.
     *
     * @param array  &$links
     * @param string $socialClass
     * @return void
     */
    public function arraySocialFilter(array &$links, string $socialClass = ''): void
    {
        foreach ($links as $i => $link) {
            if ($this->linkSocialScore($link) != 1) {
                unset($links[$i]);
            }
        }
    }

    /**
     * Calcul le score social d'un lien.
     *
     * @param LinkRegister   &$link
     * @param string          $socialClass
     * @return float
     */
    public function linkSocialScore(LinkRegister &$link, string $socialClass = ''): float
    {
        $this->_nebuleInstance->getMetrologyInstance()->addLog('Ask link social=authority score for ' . $link->getRaw(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '02897782');

        // Si l'entité signataire du lien est une des entités autorités, retourne la valeur sociale 1.
        foreach ($this->_nebuleInstance->getAuthoritiesInstance()->getLocalAuthoritiesID() as $authority) {
            foreach ($link->getSignersEID() as $signer) {
                if ($signer == $authority) {
                    $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=authority score 1 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '67d18e91');
                    return 1;
                }
            }
        }

        // Sinon par défaut retourne la valeur sociale 0.
        foreach ($link->getSignersEID() as $signer) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=authority score 0 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '10d4a3fc');
        }
        return 0;
    }
}
