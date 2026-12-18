<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for preloading another application.
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class AppPreload extends App0
{
    public const string APPLICATION_NAME = 'preload';
    public const string APPLICATION_SURNAME = 'nebule/preload';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/preload')
    public const string APPLICATION_NODE = '1111110e43998f266a41a57e0d358d1b934736cb0b0cc9c4c8ff8f9f287cf5139b75d272.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public function display(): void
    {
        $this->_metrologyInstance->log_reopen('preload');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '331f2c5b');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('preload');
        $this->_htmlTop();

        echo '<div class="preload">' . "\n";
        echo "Please wait...<br/>\n";
        echo 'tB=' . \Nebule\Bootstrap\lib_getMetrologyTimer('tB') . "<br />\n";
        echo '</div>' . "\n";
        flush();

        echo '<div class="preload">' . "\n";
        echo '<img title="bootstrap" style="background:#ababab;" alt="[]" src="data:image/png;base64,' . References::OBJ_IMG['nebule'] . '"/>' . "\n";
        echo 'Load nebule library POO<br/>' . "\n";
        echo 'ID=' . $this->_routerInstance->getLibraryIID() . "<br />\n";
        echo 'tL=' . \Nebule\Bootstrap\lib_getMetrologyTimer('tL') . "<br />\n";
        echo '</div>' . "\n";
        flush();

        echo '<div class="preload">' . "\n";
        echo '<img title="bootstrap" style="background:#' . substr($this->_routerInstance->getApplicationIID() . '000000', 0, 6) . ';"' . "\n";
        echo 'alt="[]" src="data:image/png;base64,' . References::OBJ_IMG['lo'] . '"/>' . "\n";
        echo 'Load application<br/>' . "\n";
        echo 'IID=' . $this->_routerInstance->getApplicationIID() . "<br />\n";
        echo 'OID=' . $this->_routerInstance->getApplicationOID() . "<br />\n";
        flush();

        $this->_routerInstance->instancingApplication();

        if ($this->_routerInstance->getApplicationInstance() === null) {
            $this->_metrologyInstance->addLog('error preload application code OID=' . $this->_routerInstance->getApplicationOID() . ' null', Metrology::LOG_LEVEL_ERROR, __FUNCTION__, '9c685c75');
            echo ' <span class="error">ERROR!</span> error preload application code OID null';
            echo '<br/>' . "\n";
            return;
        } elseif (!is_a($this->_routerInstance->getApplicationInstance(), $this->_routerInstance->getApplicationNameSpace() . '\Application')) {
            $this->_metrologyInstance->addLog('error preload application code OID=' . $this->_routerInstance->getApplicationOID() . ' with class=' . get_class($this->_routerInstance->getApplicationInstance()), Metrology::LOG_LEVEL_ERROR, __FUNCTION__, '2e87a827');
            echo ' <span class="error">ERROR!</span> error preload application code OID with class ' . get_class($this->_routerInstance->getApplicationInstance());
            echo '<br/>' . "\n";
            return;
        } else {
            echo 'Name=' . $this->_routerInstance->getApplicationInstance()->getClassName() . "<br/>\n";

            echo 'sync<span class="preloadsync">' . "\n";
            $items = $this->_routerInstance->getApplicationInstance()->getDisplayInstance()->getNeededObjectsList();
            $nb = 0;
            foreach ($items as $item) {
                if (!$this->_ioInstance->checkObjectPresent($item)) {
                    $instance = $this->_cacheInstance->newNodeByType($item);
                    $this->_routerInstance->getApplicationInstance()->getDisplayInstance()->displayInlineObjectColorNolink($instance);
                    echo "\n";
                    $this->_syncObjectFromCodeMaster($instance);
                    $nb++;
                }
            }
            if ($nb == 0) {
                echo '-';
            }
            echo '</span><br/>' . "\n";
            \Nebule\Bootstrap\lib_setMetrologyTimer('tP');
            echo 'tP=' . \Nebule\Bootstrap\lib_getMetrologyTimer('tP') . "<br />\n";
        }
        echo '</div>' . "\n";
        flush();

        $this->_partDisplayReloadPage(true, 500);
        $this->_htmlBottom();
    }

    /**
     * Synchronise un objet nécessaire depuis l'instance maîtresse du code.
     *
     * Sur une instance vierge, le nœud de l'objet n'a aucun lien local, donc
     * syncObject() ne peut pas trouver de propriété de localisation. Les liens
     * du nœud sont d'abord rapatriés depuis l'instance maîtresse du code puis
     * écrits localement : seuls les liens structurellement valides et signés
     * sont écrits, le contrôle est fait par le bloc de lien à la lecture puis
     * à l'écriture. Les objets texte contenant les URLs de localisation sont
     * aussi rapatriés pour que syncObject() puisse lire l'URL de
     * téléchargement. Enfin, le contenu de l'objet est synchronisé par le
     * mécanisme standard.
     *
     * @param \Nebule\Library\Node $instance
     * @return boolean
     */
    private function _syncObjectFromCodeMaster(Node $instance): bool
    {
        // Si l'objet est déjà présent, ne fait rien de plus.
        if ($this->_ioInstance->checkObjectPresent($instance->getID())) {
            return true;
        }

        // Sans autorisation de synchroniser les liens, tente juste l'objet.
        if (!$this->_configurationInstance->checkBooleanOptions(array('permitWrite', 'permitWriteLink', 'permitSynchronizeLink'))) {
            return $instance->syncObject(false);
        }

        $location = References::CODE_MASTER_URL;
        $localisationNID = $this->_nebuleInstance->getFromDataNID(References::REFERENCE_NEBULE_OBJET_LOCALISATION);

        // Rapatrie les liens du nœud depuis l'instance maîtresse du code.
        $distantBlocs = $this->_ioInstance->getBlockLinks($instance->getID(), $location);
        foreach ($distantBlocs as $distantBloc) {
            $blocLink = $this->_cacheInstance->newBlockLink($distantBloc);
            if (!$blocLink->write()) {
                continue;
            }

            // Rapatrie les objets texte des propriétés de localisation.
            foreach ($blocLink->getLinks() as $link) {
                $parsed = $link->getParsed();
                if (isset($parsed['bl/rl/req'])
                    && $parsed['bl/rl/req'] === 'l'
                    && isset($parsed['bl/rl/nid3'])
                    && $parsed['bl/rl/nid3'] === $localisationNID
                    && isset($parsed['bl/rl/nid2'])
                    && !$this->_ioInstance->checkObjectPresent($parsed['bl/rl/nid2'])
                ) {
                    $data = $this->_ioInstance->getObject($parsed['bl/rl/nid2'], 0, $location);
                    if ($data !== false && $data !== '') {
                        $urlInstance = new Node($this->_nebuleInstance, '0');
                        $urlInstance->setEnvironmentLibrary($this->_nebuleInstance);
                        if ($urlInstance->setContent($data)) {
                            $urlInstance->write();
                        }
                    }
                }
            }
        }

        // Synchronise le contenu de l'objet par le mécanisme standard.
        return $instance->syncObject(false);
    }
}
