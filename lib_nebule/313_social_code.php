<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Classe de gestion du côté social code des liens de résolution du code :
 * branche de code, interfaces, applications et modules.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 *
 * Si le signataire du lien est un des maîtres de code ou une des entités
 * autorités locales, retourne un score de 1. Sinon retourne un score de 0.
 *
 * Le maître de code n'est pas une autorité locale : ses liens de code sont
 * reconnus par son rôle propre. Les autorités locales restent habilitées à
 * signer du code — c'est le mécanisme par lequel une instance adopte
 * localement sa structure logicielle.
 */
class SocialCode extends SocialMySelf implements SocialInterface
{
    public const string TYPE='code';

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
        $this->_nebuleInstance->getMetrologyInstance()->addLog('Ask link social=code score for ' . $link->getRaw(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, '09e2b3a4');

        // Si l'entité signataire du lien est une des entités autorités, retourne la valeur sociale 1.
        $authorities = $this->_nebuleInstance->getAuthoritiesInstance();
        $signersOK = $authorities->getCodeAuthoritiesEID();
        foreach ($authorities->getLocalAuthoritiesID() as $authority) {
            $signersOK[$authority] = $authority;
        }
        foreach ($link->getSignersEID() as $signer) {
            if (isset($signersOK[$signer])) {
                $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=code score 1 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, '14b9bfa8');
                return 1;
            }
        }

        // Sinon par défaut retourne la valeur sociale 0.
        foreach ($link->getSignersEID() as $signer) {
            $this->_nebuleInstance->getMetrologyInstance()->addLog('Link social=code score 0 for ' . $signer, Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'aa404567');
        }
        return 0;
    }
}
