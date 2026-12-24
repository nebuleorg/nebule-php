<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app1
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App1 extends App0 {
    public const string APPLICATION_NAME = 'applis';
    public const string APPLICATION_SURNAME = 'nebule/applis';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261224';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app1')
    public const string APPLICATION_NODE = '1111110122c55fd8717afc2620dac4b35064cceef725df6bfd5e6930005a5e5101370ece.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public const int COL = 7;

    public function display(): void {
        global $nebuleInstance;

        \Nebule\Library\Metrology::log_reopen('app1');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '314e6e9b');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 1 - ' . self::APPLICATION_NAME);
        $this->_htmlTop();

        echo '<div id="appslist">';
        $count = 0 ;

        // Display interrupt page.
        echo '<a href="/?b">';
        echo '<div class="apps" style="background:#000000;">';
        echo '<span class="appstitle">Nb</span><br /><span class="appsname">break</span>';
        echo "</div></a>\n";
        $count++;

        // Display flush page.
        echo '<a href="/?f">';
        echo '<div class="apps" style="background:#070707;">';
        echo '<span class="appstitle">Nf</span><br /><span class="appsname">flush</span>';
        echo "</div></a>\n";
        $count++;

        // Display default page.
        echo '<a href="/?a=0">';
        echo '<div class="apps" style="background:#101010;">';
        echo '<span class="appstitle">N0</span><br /><span class="appsname">defolt</span>';
        echo "</div></a>\n";
        $count++;

        // Display page of technical documentation.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication3')) {
            echo '<a href="/?a=3">';
            echo '<div class="apps" style="background:#171717;">';
            echo '<span class="appstitle">N3</span><br /><span class="appsname">doctec</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of app 4.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication4')) {
            echo '<a href="/?a=4">';
            echo '<div class="apps" style="background:#202020;">';
            echo '<span class="appstitle">N4</span><br /><span class="appsname">app 4</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of app 5.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication5')) {
            echo '<a href="/?a=5">';
            echo '<div class="apps" style="background:#272727;">';
            echo '<span class="appstitle">N5</span><br /><span class="appsname">app 5</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of app 6.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication6')) {
            echo '<a href="/?a=6">';
            echo '<div class="apps" style="background:#303030;">';
            echo '<span class="appstitle">N6</span><br /><span class="appsname">app 6</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of app 7.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication7')) {
            echo '<a href="/?a=7">';
            echo '<div class="apps" style="background:#373737;">';
            echo '<span class="appstitle">N7</span><br /><span class="appsname">app 7</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of app 8.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication8')) {
            echo '<a href="/?a=8">';
            echo '<div class="apps" style="background:#404040;">';
            echo '<span class="appstitle">N8</span><br /><span class="appsname">app 8</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // Display page of sleeping state.
        if ($this->_configurationInstance->getOptionAsBoolean('permitApplication9')) {
            echo '<a href="/?a=9">';
            echo '<div class="apps" style="background:#505050;">';
            echo '<span class="appstitle">N9</span><br /><span class="appsname">sleep</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        // List all applications.
        $instanceRID = $this->_cacheInstance->newNodeByType(References::RID_INTERFACE_APPLICATIONS);
        $phpNID = $this->getNidFromData(References::REFERENCE_OBJECT_APP_PHP);
        $links = array();
        $filter = array(
            'bl/rl/req' => 'f',
            'bl/rl/nid1' => References::RID_INTERFACE_APPLICATIONS,
            'bl/rl/nid3' => $phpNID,
            'bl/rl/nid4' => $this->_routerInstance->getCodeBranchNID(),
            'bl/rl/nid5' => '',
        );
        $instanceRID->getLinks($links, $filter, 'authority');
        $appList = array();
        foreach ($links as $i => $link) {
            if (isset($link->getParsed()['bl/rl/nid2'])) {
                $appList[$link->getParsed()['bl/rl/nid2']] = $link->getParsed()['bl/rl/nid2'];
            }
        }
        foreach ($appList as $application) {
            $nebuleInstance->getMetrologyInstance()->addLog('show application nid=' . $application, Metrology::LOG_LEVEL_AUDIT, __METHOD__, 'b4f17c9d');
            $instance = new Node($nebuleInstance, $application);

            // Ne lister que les applications activées : un lien l > application > RID
            // d'activation signé d'une autorité est requis, comme pour le routeur.
            $linksActive = array();
            $filterActive = array(
                'bl/rl/req' => 'l',
                'bl/rl/nid1' => $application,
                'bl/rl/nid2' => References::RID_INTERFACE_APPLICATIONS_ACTIVE,
                'bl/rl/nid3' => '',
                'bl/rl/nid4' => '',
            );
            $instance->getLinks($linksActive, $filterActive, 'authority');
            if (sizeof($linksActive) == 0) {
                $nebuleInstance->getMetrologyInstance()->addLog('application not activated nid=' . $application, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '3d9f47a1');
                continue;
            }
            $color = '#' . substr($application . '000000', 0, 6);
            $title = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_NOM,'authority');
            if ($title === '') {
                $title = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_NOM,'self');
            }
            if ($title === '') {
                $title = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_NOM,'all');
            }
            if ($title === '') {
                $title = $instance->getID();
            }
            $shortName = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_SURNOM,'authority');
            if ($shortName === '') {
                $shortName = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_SURNOM,'self');
            }
            if ($shortName === '') {
                $shortName = $instance->getProperty(References::REFERENCE_NEBULE_OBJET_SURNOM,'all');
            }
            $shortName = substr($shortName . '--', 0, 2);
            $subName = strtoupper($shortName[0]) . strtolower($shortName[1]);
            $nebuleInstance->getMetrologyInstance()->addLog('app=' . $application . ' name=' . $title . ' sname=' . $shortName, Metrology::LOG_LEVEL_AUDIT, __METHOD__, '9715d88e');
            echo '<a href="/?' . References::COMMAND_SWITCH_APPLICATION . '=' . $application . '">';
            echo '<div class="apps" style="background:' . $color . ';">';
            echo '<span class="appstitle">' . $subName . '</span><br /><span class="appsname">' . $title . '</span>';
            echo "</div></a>\n";
            $count++;
            if (($count % self::COL) === 0) {
                echo "<br />\n";
            }
        }

        echo "</div>\n";
        echo '<div id="sync">'."\n";
        echo "</div>\n";
        $this->_htmlBottom();
    }
}
