<?php
declare(strict_types=1);
namespace Nebule\Library;

/**
 * Class Application for app8 - gnav
 *
 * Reproduction de l'ancien script gnav.php : trace l'arborescence des liens
 * d'un nœud sous la forme d'un graphe circulaire dans une image PNG.
 * L'image est stockée comme objet (sans aucun lien), puis affichée.
 * Le nœud central est l'objet courant, sélectionné par l'argument standard
 * de la librairie 'obj'. La valeur 'h' de cet argument trace l'historique
 * des liens générés (fichier l/h). Aucune dépendance à l'extension GD :
 * le PNG est encodé localement.
 *
 * Correspondance avec l'ancien format des liens : NID1 = source,
 * NID2 = cible, NID3 = objet de caractérisation (meta).
 *
 * @author Projet nebule
 * @license GNU GPLv3
 * @copyright Projet nebule
 * @link www.nebule.org
 */
class App8 extends App0 {
    public const string APPLICATION_NAME = 'gnav';
    public const string APPLICATION_SURNAME = 'nebule/gnav';
    public const string APPLICATION_AUTHOR = 'Projet nebule';
    public const string APPLICATION_VERSION = '020261218';
    public const string APPLICATION_LICENCE = 'GNU GPL v3 2024-2026';
    public const string APPLICATION_WEBSITE = 'www.nebule.org';
    // RID unique : marqueur famille 111111 + index + sha256('nebule/objet/application/app8')
    public const string APPLICATION_NODE = '1111110833071175869d07f7446e0cf34a9fe8822261e90f8f613df9d43895af531ae7c5.none.288';
    public const string APPLICATION_CODING = 'application/x-httpd-php';

    // Paramètres du graphe, repris de l'ancien gnav.php.
    public const int GRAPH_NODE_DIAMETER = 40;
    public const int GRAPH_ACTION_DIAMETER = 12;
    public const int GRAPH_MAX_IMAGE_SIZE = 2008;
    public const int GRAPH_MAX_LINKS = 3000;

    // Pseudo-nœud de l'historique des liens générés : fichier l/h.
    public const string GRAPH_HISTORY = 'h';

    // Couleurs de tracé au format 0xRRGGBBAA.
    public const int GRAPH_COLOR_BLACK = 0x000000FF;
    public const int GRAPH_COLOR_WHITE = 0xFFFFFFFF;
    public const int GRAPH_COLOR_ORBIT = 0x7F7F7F36;
    public const int GRAPH_COLOR_GHOST_ALPHA = 72;

    // Police bitmap 5x7 pour les étiquettes : préfixe de NID (hexa) et requête.
    public const array GRAPH_FONT = array(
        '0' => array('.###.', '#...#', '#..##', '#.#.#', '##..#', '#...#', '.###.'),
        '1' => array('..#..', '.##..', '..#..', '..#..', '..#..', '..#..', '.###.'),
        '2' => array('.###.', '#...#', '....#', '...#.', '..#..', '.#...', '#####'),
        '3' => array('.###.', '#...#', '....#', '..##.', '....#', '#...#', '.###.'),
        '4' => array('...#.', '..##.', '.#.#.', '#..#.', '#####', '...#.', '...#.'),
        '5' => array('#####', '#....', '####.', '....#', '....#', '#...#', '.###.'),
        '6' => array('..##.', '.#...', '#....', '####.', '#...#', '#...#', '.###.'),
        '7' => array('#####', '....#', '...#.', '..#..', '..#..', '..#..', '..#..'),
        '8' => array('.###.', '#...#', '#...#', '.###.', '#...#', '#...#', '.###.'),
        '9' => array('.###.', '#...#', '#...#', '.####', '....#', '...#.', '.##..'),
        'a' => array('.###.', '#...#', '#...#', '#####', '#...#', '#...#', '#...#'),
        'b' => array('####.', '#...#', '#...#', '####.', '#...#', '#...#', '####.'),
        'c' => array('.####', '#....', '#....', '#....', '#....', '#....', '.####'),
        'd' => array('.####', '....#', '....#', '....#', '....#', '....#', '.####'),
        'e' => array('.###.', '#...#', '#....', '####.', '#....', '#...#', '.###.'),
        'f' => array('.####', '#....', '#....', '####.', '#....', '#....', '#....'),
        'k' => array('#...#', '#..#.', '#.#..', '##...', '#.#..', '#..#.', '#...#'),
        'l' => array('####.', '#....', '#....', '#....', '#....', '#....', '#....'),
        's' => array('.####', '#....', '#....', '.###.', '....#', '....#', '####.'),
        'u' => array('#...#', '#...#', '#...#', '#...#', '#...#', '#...#', '.###.'),
        'x' => array('#...#', '#...#', '.#.#.', '..#..', '.#.#.', '#...#', '#...#'),
    );

    /**
     * Affiche la page de l'application : le graphe circulaire des liens
     * de l'objet courant.
     *
     * @return void
     */
    public function display(): void {
        \Nebule\Library\Metrology::log_reopen('app8');
        $this->_metrologyInstance->addLog('Loading', Metrology::LOG_LEVEL_NORMAL, __METHOD__, '2067738b');

        echo 'CHK';
        ob_end_clean();

        $this->_htmlHeader('app 8 - ' . self::APPLICATION_NAME);
        $this->_htmlTop();

        $this->_displayGraph();

        $this->_htmlBottom();
    }

    /**
     * Extrait le graphe des liens d'un nœud : liste des liens avec
     * requête, source, cible et meta, et liste ordonnée des nœuds.
     * Le filtre social 'all' garde tous les liens valides.
     *
     * @param Node $node
     * @return array
     */
    private function _extractGraph(Node $node): array {
        $this->_metrologyInstance->addLog('extract graph from ' . $node->getID(), Metrology::LOG_LEVEL_DEBUG, __METHOD__, 'c9d3a1f7');

        $links = array();
        $node->getLinks($links, array(), 'all', false, false);

        $graph = array('nodes' => array(), 'links' => array());
        foreach ($links as $link) {
            $this->_addLinkToGraph($graph, $link);
        }
        return $this->_flattenGraph($graph);
    }

    /**
     * Extrait le graphe de l'historique des liens : le fichier de liens
     * créé à chaque écriture de lien. Tous les blocs valides sont retenus,
     * y compris les liens de type 'x', pour montrer tout ce qui a été
     * généré.
     *
     * @return array
     */
    private function _extractHistoryGraph(): array {
        $this->_metrologyInstance->addLog('extract graph from links history', Metrology::LOG_LEVEL_DEBUG, __METHOD__, '7d94c1e8');

        $graph = array('nodes' => array(), 'links' => array());
        $path = References::LINKS_FOLDER . '/' . self::GRAPH_HISTORY;
        if (!file_exists($path) || is_dir($path)) {
            return $this->_flattenGraph($graph);
        }
        $lines = file($path);
        if ($lines === false) {
            return $this->_flattenGraph($graph);
        }
        foreach ($lines as $line) {
            $line = rtrim($line);
            if ($line === '') {
                continue;
            }
            $bloc = $this->_cacheInstance->newBlockLink($line, Cache::TYPE_BLOCLINK);
            if (!$bloc->getValidStructure() || !$bloc->getValid()) {
                $this->_cacheInstance->unsetOnCache($line, Cache::TYPE_BLOCLINK);
                continue;
            }
            foreach ($bloc->getLinks() as $link) {
                $this->_addLinkToGraph($graph, $link);
            }
            if (count($graph['links']) >= self::GRAPH_MAX_LINKS) {
                break;
            }
        }
        return $this->_flattenGraph($graph);
    }

    /**
     * Ajoute un lien au graphe : enregistre le lien et les nœuds qu'il
     * référence. Ne fait rien une fois la limite de liens atteinte.
     *
     * @param array        $graph
     * @param LinkRegister $link
     * @return void
     */
    private function _addLinkToGraph(array &$graph, LinkRegister $link): void {
        if (count($graph['links']) >= self::GRAPH_MAX_LINKS) {
            return;
        }
        $parsed = $link->getParsed();
        $src = $parsed['bl/rl/nid1'] ?? '0';
        if ($src === '0' || $src === '') {
            return;
        }
        $graph['links'][] = array(
            'req' => (string)($parsed['bl/rl/req'] ?? ''),
            'src' => $src,
            'dst' => (string)($parsed['bl/rl/nid2'] ?? '0'),
            'met' => (string)($parsed['bl/rl/nid3'] ?? '0'),
        );
        $graph['nodes'][$src] = true;
        if (isset($parsed['bl/rl/nid2']) && $parsed['bl/rl/nid2'] !== '0') {
            $graph['nodes'][$parsed['bl/rl/nid2']] = true;
        }
        if (isset($parsed['bl/rl/nid3']) && $parsed['bl/rl/nid3'] !== '0') {
            $graph['nodes'][$parsed['bl/rl/nid3']] = true;
        }
    }

    /**
     * Retourne la forme finale du graphe : liste ordonnée des nœuds et
     * liste des liens.
     *
     * @param array $graph
     * @return array
     */
    private function _flattenGraph(array $graph): array {
        return array(
            'nodes' => array_keys($graph['nodes']),
            'links' => $graph['links'],
        );
    }

    /**
     * Calcule la masse d'un nœud : le logarithme du nombre de liens où le
     * nœud est source, plus deux. Reprise de la fonction calcmass() de
     * l'ancien gnav.php : lecture directe du fichier de liens, sans
     * instancier les blocs ni vérifier les signatures, pour ne pas
     * saturer la mémoire sur les gros graphes.
     *
     * @param string $nid
     * @return float
     */
    private function _computeNodeMass(string $nid): float {
        $path = References::LINKS_FOLDER . '/' . $nid;
        if (!file_exists($path) || is_dir($path)) {
            return log(2);
        }
        $handle = fopen($path, 'r');
        if ($handle === false) {
            return log(2);
        }
        $count = 0;
        while (($line = fgets($handle)) !== false) {
            // Bloc BH_BL_BS : seul BL contient les registres de liens.
            $parts = explode('_', $line, 3);
            if (count($parts) < 2) {
                continue;
            }
            // BL = RC/RL1/RL2/... : un registre par élément après RC.
            $registers = explode('/', $parts[1]);
            $countRegisters = count($registers);
            for ($i = 1; $i < $countRegisters; $i++) {
                // RL = REQ>NID1>NID2>... : compte si le nœud est source.
                $sep = strpos($registers[$i], '>');
                if ($sep === false) {
                    continue;
                }
                $sep2 = strpos($registers[$i], '>', $sep + 1);
                if ($sep2 === false) {
                    continue;
                }
                if (substr($registers[$i], $sep + 1, $sep2 - $sep - 1) === $nid) {
                    $count++;
                }
            }
        }
        fclose($handle);
        return log((float)($count + 2));
    }

    /**
     * Calcule le facteur de rayon d'un nœud sur son orbite. Une masse
     * élevée rapproche le nœud du centre. Reprise de la formule de
     * l'ancien gnav.php.
     *
     * @param float $mass
     * @param float $min
     * @param float $max
     * @return float
     */
    private function _computeRadiusFactor(float $mass, float $min, float $max): float {
        return 1 - (($mass - $min) * (($max - $min) / (1 + $max - $min))) / $max;
    }

    /**
     * Calcule les positions des nœuds sur leurs orbites et la taille de
     * l'image. Les positions sont normalisées entre 0 et 1. La taille de
     * l'image garantit une distance minimale entre nœuds du diamètre d'un
     * nœud, dans la limite GRAPH_MAX_IMAGE_SIZE.
     *
     * @param array $graph
     * @return array
     */
    private function _computeLayout(array $graph): array {
        $nodes = $graph['nodes'];
        $count = count($nodes);
        if ($count === 0) {
            return array(
                'positions' => array(),
                'size' => 0,
            );
        }

        $min = 1000000.0;
        $max = 0.0;
        $masses = array();
        foreach ($nodes as $nid) {
            $mass = $this->_computeNodeMass($nid);
            $masses[$nid] = $mass;
            if ($mass < $min) {
                $min = $mass;
            }
            if ($mass > $max) {
                $max = $mass;
            }
        }

        $angleStep = 2 * M_PI / $count;
        $positions = array();
        $dminSquared = 1.0;
        for ($i = 0; $i < $count; $i++) {
            $nid = $nodes[$i];
            $atr = $this->_computeRadiusFactor($masses[$nid], $min, $max);
            $x = (1 + $atr * sin($angleStep * $i)) / 2;
            $y = (1 + $atr * cos($angleStep * $i)) / 2;
            foreach ($positions as $p) {
                $dx = ($x - $p['x']) / 2;
                $dy = ($y - $p['y']) / 2;
                $d = $dx * $dx + $dy * $dy;
                if ($d < $dminSquared) {
                    $dminSquared = $d;
                }
            }
            $positions[$nid] = array('x' => $x, 'y' => $y, 'atr' => $atr);
        }

        if ($dminSquared <= 0) {
            $size = self::GRAPH_MAX_IMAGE_SIZE;
        } else {
            $size = (int)min(self::GRAPH_MAX_IMAGE_SIZE, self::GRAPH_NODE_DIAMETER / sqrt($dminSquared));
        }

        return array(
            'positions' => $positions,
            'size' => $size,
        );
    }

    /**
     * Retourne la couleur opaque d'un nœud, dérivée des six premiers
     * caractères hexadécimaux de son NID. Reprise de l'ancien gnav.php.
     *
     * @param string $nid
     * @return int
     */
    private function _nodeColor(string $nid): int {
        $r = (int)hexdec(substr($nid, 0, 2));
        $g = (int)hexdec(substr($nid, 2, 2));
        $b = (int)hexdec(substr($nid, 4, 2));
        return ($r << 24) | ($g << 16) | ($b << 8) | 0xFF;
    }

    /**
     * Retourne la couleur translucide d'un nœud, pour les traits fins.
     *
     * @param string $nid
     * @return int
     */
    private function _nodeGhostColor(string $nid): int {
        return ($this->_nodeColor($nid) & 0xFFFFFF00) | self::GRAPH_COLOR_GHOST_ALPHA;
    }

    /**
     * Pose un pixel dans le tampon de l'image. Le tampon est un tableau de
     * lignes, chaque ligne étant une chaîne d'octets RGBA : quatre octets
     * par pixel, comme une bitmap native. Une ligne absente du tableau est
     * entièrement transparente. Les coordonnées hors image sont ignorées.
     *
     * @param array $rows
     * @param int   $size
     * @param int   $x
     * @param int   $y
     * @param int   $color
     * @return void
     */
    private function _paintPixel(array &$rows, int $size, int $x, int $y, int $color): void {
        if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
            return;
        }
        if (!isset($rows[$y])) {
            $rows[$y] = str_repeat("\x00\x00\x00\x00", $size);
        }
        $offset = $x * 4;
        $rows[$y][$offset] = chr(($color >> 24) & 0xFF);
        $rows[$y][$offset + 1] = chr(($color >> 16) & 0xFF);
        $rows[$y][$offset + 2] = chr(($color >> 8) & 0xFF);
        $rows[$y][$offset + 3] = chr($color & 0xFF);
    }

    /**
     * Remplit un segment horizontal de pixels d'une ligne. Les coordonnées
     * hors image sont rognées.
     *
     * @param array $rows
     * @param int   $size
     * @param int   $x1
     * @param int   $x2
     * @param int   $y
     * @param int   $color
     * @return void
     */
    private function _paintRowSpan(array &$rows, int $size, int $x1, int $x2, int $y, int $color): void {
        if ($y < 0 || $y >= $size || $x1 > $x2 || $x2 < 0 || $x1 >= $size) {
            return;
        }
        if ($x1 < 0) {
            $x1 = 0;
        }
        if ($x2 >= $size) {
            $x2 = $size - 1;
        }
        if (!isset($rows[$y])) {
            $rows[$y] = str_repeat("\x00\x00\x00\x00", $size);
        }
        $pixel = chr(($color >> 24) & 0xFF) . chr(($color >> 16) & 0xFF)
            . chr(($color >> 8) & 0xFF) . chr($color & 0xFF);
        $length = $x2 - $x1 + 1;
        $rows[$y] = substr_replace($rows[$y], str_repeat($pixel, $length), $x1 * 4, $length * 4);
    }

    /**
     * Trace une ligne entre deux points, algorithme de Bresenham.
     *
     * @param array $rows
     * @param int   $size
     * @param int   $x1
     * @param int   $y1
     * @param int   $x2
     * @param int   $y2
     * @param int   $color
     * @return void
     */
    private function _paintLine(array &$rows, int $size, int $x1, int $y1, int $x2, int $y2, int $color): void {
        $dx = abs($x2 - $x1);
        $dy = -abs($y2 - $y1);
        $sx = ($x1 < $x2) ? 1 : -1;
        $sy = ($y1 < $y2) ? 1 : -1;
        $err = $dx + $dy;
        while (true) {
            $this->_paintPixel($rows, $size, $x1, $y1, $color);
            if ($x1 == $x2 && $y1 == $y2) {
                break;
            }
            $e2 = 2 * $err;
            if ($e2 >= $dy) {
                $err += $dy;
                $x1 += $sx;
            }
            if ($e2 <= $dx) {
                $err += $dx;
                $y1 += $sy;
            }
        }
    }

    /**
     * Trace le contour d'une ellipse de centre et diamètre donnés.
     *
     * @param array $rows
     * @param int   $size
     * @param float $cx
     * @param float $cy
     * @param float $diameter
     * @param int   $color
     * @return void
     */
    private function _paintEllipseOutline(array &$rows, int $size, float $cx, float $cy, float $diameter, int $color): void {
        $r = $diameter / 2;
        if ($r < 0.5) {
            $this->_paintPixel($rows, $size, (int)round($cx), (int)round($cy), $color);
            return;
        }
        $steps = max(16, (int)ceil(4 * M_PI * $r));
        for ($i = 0; $i < $steps; $i++) {
            $angle = 2 * M_PI * $i / $steps;
            $x = (int)round($cx + $r * cos($angle));
            $y = (int)round($cy + $r * sin($angle));
            $this->_paintPixel($rows, $size, $x, $y, $color);
        }
    }

    /**
     * Remplit une ellipse de centre et diamètre donnés.
     *
     * @param array $rows
     * @param int   $size
     * @param float $cx
     * @param float $cy
     * @param float $diameter
     * @param int   $color
     * @return void
     */
    private function _paintEllipseFilled(array &$rows, int $size, float $cx, float $cy, float $diameter, int $color): void {
        $r = $diameter / 2;
        if ($r < 0.5) {
            $this->_paintPixel($rows, $size, (int)round($cx), (int)round($cy), $color);
            return;
        }
        $spanMax = (int)floor($r - 0.5);
        for ($dy = -$spanMax; $dy <= $spanMax; $dy++) {
            $span = $r * sqrt(max(0, 1 - ($dy / $r) * ($dy / $r)));
            $y = (int)round($cy + $dy);
            $this->_paintRowSpan($rows, $size, (int)round($cx - $span), (int)round($cx + $span), $y, $color);
        }
    }

    /**
     * Trace un texte avec la police bitmap 5x7 de l'application.
     *
     * @param array  $rows
     * @param int    $size
     * @param int    $x
     * @param int    $y
     * @param string $text
     * @param int    $color
     * @return void
     */
    private function _paintText(array &$rows, int $size, int $x, int $y, string $text, int $color): void {
        $offset = 0;
        $length = strlen($text);
        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];
            if (isset(self::GRAPH_FONT[$char])) {
                $glyph = self::GRAPH_FONT[$char];
                for ($row = 0; $row < 7; $row++) {
                    for ($col = 0; $col < 5; $col++) {
                        if ($glyph[$row][$col] === '#') {
                            $this->_paintPixel($rows, $size, $x + $offset + $col, $y + $row, $color);
                        }
                    }
                }
            }
            $offset += 6;
        }
    }

    /**
     * Peint le graphe complet et retourne les données binaires du PNG.
     *
     * @param array  $graph
     * @param array  $layout
     * @param string $centerNID
     * @return string
     */
    private function _paintGraph(array $graph, array $layout, string $centerNID): string {
        $positions = $layout['positions'];
        $width = $layout['size'];
        $diam = self::GRAPH_NODE_DIAMETER;
        $size = $width + $diam;
        $center = ($width + $diam) / 2;
        $rows = array();

        // Positions en pixels de chaque nœud.
        $px = array();
        $py = array();
        foreach ($positions as $nid => $p) {
            $px[$nid] = (int)round($width * $p['x'] + $diam / 2);
            $py[$nid] = (int)round($width * $p['y'] + $diam / 2);
        }

        // Trace les orbites. Les nœuds de même masse partagent la même
        // orbite : chaque diamètre distinct n'est tracé qu'une fois.
        $orbits = array();
        foreach ($positions as $p) {
            $orbits[(int)round($width * $p['atr'])] = true;
        }
        foreach ($orbits as $orbitDiameter => $unused) {
            $this->_paintEllipseOutline($rows, $size, $center, $center, (float)$orbitDiameter, self::GRAPH_COLOR_ORBIT);
        }

        // Trace les liens : quatre traits translucides décalés puis un trait
        // plein de la source vers la cible, et du milieu vers la meta.
        foreach ($graph['links'] as $link) {
            $src = $link['src'];
            if (!isset($px[$src])) {
                continue;
            }
            $dst = $link['dst'];
            if ($dst === '0' || !isset($px[$dst])) {
                continue;
            }
            $this->_paintLinkLine($rows, $size, $px[$src], $py[$src], $px[$dst], $py[$dst], $this->_nodeColor($src), $this->_nodeGhostColor($src));

            $met = $link['met'];
            if ($met !== '0' && isset($px[$met])) {
                $mx = ($px[$src] + $px[$dst]) / 2;
                $my = ($py[$src] + $py[$dst]) / 2;
                $this->_paintLinkLine($rows, $size, (int)$mx, (int)$my, $px[$met], $py[$met], $this->_nodeColor($met), $this->_nodeGhostColor($met));
            }
        }

        // Trace les pastilles d'action avec la requête.
        foreach ($graph['links'] as $link) {
            $src = $link['src'];
            $dst = $link['dst'];
            if (!isset($px[$src]) || $dst === '0' || !isset($px[$dst])) {
                continue;
            }
            $mx = (int)(($px[$src] + $px[$dst]) / 2);
            $my = (int)(($py[$src] + $py[$dst]) / 2);
            $met = $link['met'];
            $color = ($met !== '0' && isset($px[$met])) ? $this->_nodeColor($met) : $this->_nodeColor($src);
            $this->_paintEllipseFilled($rows, $size, $mx, $my, self::GRAPH_ACTION_DIAMETER, $color);
            $this->_paintText($rows, $size, $mx - 2, $my - 3, $link['req'], self::GRAPH_COLOR_BLACK);
        }

        // Trace les nœuds.
        foreach ($graph['nodes'] as $nid) {
            if (!isset($px[$nid])) {
                continue;
            }
            $label = substr($nid, 0, 6);
            if ($nid === $centerNID) {
                $this->_paintEllipseFilled($rows, $size, $px[$nid], $py[$nid], $diam, $this->_nodeColor($nid));
                $this->_paintText($rows, $size, $px[$nid] - 17, $py[$nid] - 3, $label, self::GRAPH_COLOR_WHITE);
            } else {
                $this->_paintEllipseFilled($rows, $size, $px[$nid], $py[$nid], $diam, 0x00000000);
                $this->_paintEllipseFilled($rows, $size, $px[$nid], $py[$nid], $diam, $this->_nodeGhostColor($nid));
                $this->_paintEllipseOutline($rows, $size, $px[$nid], $py[$nid], $diam, $this->_nodeColor($nid));
                $this->_paintText($rows, $size, $px[$nid] - 16, $py[$nid] - 3, $label, self::GRAPH_COLOR_BLACK);
                $this->_paintText($rows, $size, $px[$nid] - 17, $py[$nid] - 2, $label, self::GRAPH_COLOR_BLACK);
                $this->_paintText($rows, $size, $px[$nid] - 17, $py[$nid] - 3, $label, $this->_nodeColor($nid));
            }
        }

        return $this->_encodePNG($rows, $size);
    }

    /**
     * Trace un lien : quatre traits translucides décalés en diagonale puis
     * un trait plein central. Reprise du style de l'ancien gnav.php.
     *
     * @param array $rows
     * @param int   $size
     * @param int   $x1
     * @param int   $y1
     * @param int   $x2
     * @param int   $y2
     * @param int   $color
     * @param int   $ghostColor
     * @return void
     */
    private function _paintLinkLine(array &$rows, int $size, int $x1, int $y1, int $x2, int $y2, int $color, int $ghostColor): void {
        $this->_paintLine($rows, $size, $x1 + 1, $y1 + 1, $x2 + 1, $y2 + 1, $ghostColor);
        $this->_paintLine($rows, $size, $x1 + 1, $y1 - 1, $x2 + 1, $y2 - 1, $ghostColor);
        $this->_paintLine($rows, $size, $x1 - 1, $y1 + 1, $x2 - 1, $y2 + 1, $ghostColor);
        $this->_paintLine($rows, $size, $x1 - 1, $y1 - 1, $x2 - 1, $y2 - 1, $ghostColor);
        $this->_paintLine($rows, $size, $x1, $y1, $x2, $y2, $color);
    }

    /**
     * Encode le tampon de l'image en un PNG RGBA. Le fond est totalement
     * transparent. Les lignes sont libérées au fur et à mesure de la
     * compression, en flux zlib continu. Aucune dépendance à GD.
     *
     * @param array $rows
     * @param int   $size
     * @return string
     */
    private function _encodePNG(array &$rows, int $size): string {
        $empty = str_repeat("\x00\x00\x00\x00", $size);

        // IDAT contient un flux zlib complet (en-tête + deflate + Adler-32),
        // tel qu'exigé par la spec PNG. Compression en flux continu pour
        // ne pas garder les données brutes entières en mémoire.
        $deflate = deflate_init(\ZLIB_ENCODING_DEFLATE, array('level' => 6));
        $idat = '';
        for ($y = 0; $y < $size; $y++) {
            $line = "\x00" . (isset($rows[$y]) ? $rows[$y] : $empty);
            $idat .= deflate_add($deflate, $line, \ZLIB_NO_FLUSH);
            unset($rows[$y]);
        }
        $idat .= deflate_add($deflate, '', \ZLIB_FINISH);

        return "\x89PNG\r\n\x1a\n"
            . $this->_encodePNGChunk('IHDR', pack('NNCCCCC', $size, $size, 8, 6, 0, 0, 0))
            . $this->_encodePNGChunk('IDAT', $idat)
            . $this->_encodePNGChunk('IEND', '');
    }

    /**
     * Encode un bloc PNG avec son en-tête de longueur et son CRC.
     *
     * @param string $type
     * @param string $data
     * @return string
     */
    private function _encodePNGChunk(string $type, string $data): string {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    /**
     * Stocke l'image du graphe comme objet, sans aucun lien.
     * Retourne l'OID de l'objet, ou une chaîne vide si l'écriture est
     * refusée.
     *
     * @param string $png
     * @return string
     */
    private function _storeGraphImage(string &$png): string {
        $object = new Node($this->_nebuleInstance, 'new');
        if (!$object->setWriteContent($png)) {
            $this->_metrologyInstance->addLog('cannot store graph image', Metrology::LOG_LEVEL_ERROR, __METHOD__, 'e0c95d18');
            return '';
        }
        $this->_metrologyInstance->addLog('store graph image as object ' . $object->getID(), Metrology::LOG_LEVEL_NORMAL, __METHOD__, '3f1e78c2');
        return $object->getID();
    }

    /**
     * Affiche le graphe des liens de l'objet courant, avec un formulaire
     * de sélection d'un autre nœud. La valeur 'h' de l'argument de
     * sélection affiche l'historique des liens générés.
     *
     * @return void
     */
    private function _displayGraph(): void {
        // Historique des liens générés : la valeur 'h' de l'argument de
        // sélection d'objet désigne le fichier d'historique, pas un nœud.
        if ($this->getHaveInput(References::COMMAND_SELECT_OBJECT)
            && $this->getFilterInput(References::COMMAND_SELECT_OBJECT, FILTER_FLAG_ENCODE_LOW) === self::GRAPH_HISTORY
        ) {
            $nid = self::GRAPH_HISTORY;
            if (!file_exists(References::LINKS_FOLDER . '/' . $nid) || is_dir(References::LINKS_FOLDER . '/' . $nid)) {
                echo '  <p class="error">no history of links</p>' . "\n";
                return;
            }
            $graph = $this->_extractHistoryGraph();
        } else {
            $node = $this->_nebuleInstance->getCurrentObjectInstance();
            if (is_null($node) || $node->getID() === '0' || !$node->checkObjectHaveLinks()) {
                echo '  <p class="error">no node with links</p>' . "\n";
                return;
            }
            $nid = $node->getID();
            $graph = $this->_extractGraph($node);
        }

        if (count($graph['links']) === 0 || count($graph['nodes']) === 0) {
            echo '  <p class="error">node ' . $nid . ' have no valid links to graph</p>' . "\n";
            return;
        }

        $layout = $this->_computeLayout($graph);
        $png = $this->_paintGraph($graph, $layout, $nid);
        $oid = $this->_storeGraphImage($png);

        echo '  <p>node: <b>' . $nid . '</b></p>' . "\n";
        echo '  <p>links: ' . count($graph['links']) . ' - nodes: ' . count($graph['nodes'])
            . ' - image: ' . ($layout['size'] + self::GRAPH_NODE_DIAMETER) . 'px</p>' . "\n";
        echo '  <form method="get" action="">' . "\n";
        echo '   <input type="hidden" name="' . References::COMMAND_SWITCH_APPLICATION . '" value="8" />' . "\n";
        echo '   <input type="text" name="' . References::COMMAND_SELECT_OBJECT . '" size="72" value="' . $nid . '" />' . "\n";
        echo '   <input type="submit" value="graph" />' . "\n";
        echo '  </form>' . "\n";

        if ($oid !== '') {
            echo '  <img alt="graph ' . $nid . '" src="' . References::OBJECTS_FOLDER . '/' . $oid . '" />' . "\n";
        } else {
            // Repli : si l'écriture d'objet est refusée, affiche l'image
            // directement dans la page.
            echo '  <img alt="graph ' . $nid . '" src="data:image/png;base64,' . base64_encode($png) . '" />' . "\n";
        }
    }
}
