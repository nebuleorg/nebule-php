<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app4
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App4 extends App0 {
    public const string APPLICATION_NAME = 'app4';
    public const string APPLICATION_SURNAME = 'nebule/app4';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app4')
    public const string APPLICATION_NODE = '111111042a6be713be7cc5f7a12b57dda37cb2ff5ff7ce6d6e4a33fa143b79b35c6d0438.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    public const int CUT_NID = 16;
    public const int CUT_NID3 = 32;

    public function display(): void {
        \Nebule\Library\Metrology::log_reopen('app4');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, 'a1613ff2');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 4 - links');
        $this->_htmlTop();

        echo '<div class="layout-main">' . "\n";
        echo ' <div class="layout-content">' . "\n";

        $nid = '';
        $arg = '';
        if (filter_has_var(INPUT_GET, References::COMMAND_SELECT_LINK)) {
            $arg = $this->getFilterInput(References::COMMAND_SELECT_LINK, FILTER_FLAG_ENCODE_LOW);
        }
        if (\Nebule\Bootstrap\nod_checkNID($arg)) {
            $nid = $arg;
        }

        if ($nid === '') {
            echo 'invalid NID' . "\n";
        } else {
            if (\Nebule\Bootstrap\io_checkNodeHaveContent($nid)) {
                echo 'NID=<a href="o/' . $nid . '">' . $nid . '</a>';
            } else {
                echo 'NID=' . $nid;
            }
            echo '<br />hyper-graph:<br /><br />' . "\n";

            $blocLinks = array();
            \Nebule\Bootstrap\io_blockLinksRead($nid, $blocLinks);
            if (count($blocLinks) === 0) {
                echo 'not link for NID ' . $nid . "\n";
            } else {
                foreach ($blocLinks as $bloc) {
                    if ((string)$bloc === '') {
                        continue;
                    }
                    $parsedBloc = \Nebule\Bootstrap\blk_parse($bloc);

                    echo 'BH / RF=' . $parsedBloc['bh/rf'] . ' RV=' . $parsedBloc['bh/rv'] . "<br />\n";
                    echo 'BL / RC=' . $parsedBloc['bl/rc'] . '<br />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;RL=' . $parsedBloc['bl/rl/req'] . '>';
                    \Nebule\Bootstrap\bootstrap_echoLinkNID($parsedBloc['bl/rl/nid1'], $this->_seqNid($parsedBloc['bl/rl/nid1']));
                    $i = 2;
                    while (isset($parsedBloc['bl/rl/nid'.$i]) && $parsedBloc['bl/rl/nid'.$i] !== '') {
                        echo '>';
                        \Nebule\Bootstrap\bootstrap_echoLinkNID($parsedBloc['bl/rl/nid'.$i], $this->_seqNid($parsedBloc['bl/rl/nid'.$i]));
                        $i++;
                        if ($i > $this->_configurationInstance->getOptionAsString('linkMaxUIDbyRL')) {
                            break;
                        }
                    }

                    $translate = $this->_translate($parsedBloc);
                    if ($translate !== '') {
                        echo '<br />&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;> ' . $translate . "\n";
                    }

                    echo "<br />\n";
                    echo 'BS / EID=';
                    \Nebule\Bootstrap\bootstrap_echoLinkNID($parsedBloc['bs/rs1/eid'], $this->_seqNid($parsedBloc['bs/rs1/eid']));
                    echo ' SIG=' . $this->_seqNid($parsedBloc['bs/rs1/sig']) . ' ';
                    if (\Nebule\Bootstrap\blk_verify($bloc)) { // FIXME
                        echo 'OK';
                    } else {
                        echo 'NOK';
                    }
                    echo "<br /><br />\n";
                }
            }
        }


        echo " </div>\n";
        echo "</div>\n";

        $this->_htmlBottom();
    }

    private function _translate(array $parsedBloc): string {
        $nid1 = $this->_seqNid($parsedBloc['bl/rl/nid1']);
        $nid2 = $this->_seqNid($parsedBloc['bl/rl/nid2']);
        //$nid3 = $this->_seqNid($parsedBloc['bl/rl/nid3']);
        foreach (References::NODE_REFERENCES as $ref) {
            $hash = \nebule\bootstrap\crypto_getDataHash($ref, 'sha2.256') . '.sha2.256';
            $nid3 = $parsedBloc['bl/rl/nid3'];
            if ($nid3 === $hash) {
                $val = \nebule\bootstrap\obj_getAsText1line($parsedBloc['bl/rl/nid2'], self::CUT_NID3);
                if ($val === '') {
                    $val = $nid2;
                }
                return "$nid1 have $ref = $val";
            }
        }
        return '';
    }

    private function _seqNid(?string $nid): string {
        if ( !is_string($nid)) { return 'unknown'; }
        return substr($nid, 0, self::CUT_NID);
    }
}
