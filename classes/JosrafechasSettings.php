<?php
/**
 * Ajustes del módulo Fechas señaladas: definición de campañas y efectos,
 * lectura y guardado con valores por defecto, y cálculo de fechas.
 *
 * Las fechas de cada efecto se guardan como dd/mm, sin año: se repiten cada
 * año solas y un rango que cruza el fin de año (01/12 a 06/01) funciona tal cual.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrafechasSettings
{
    const KEY = 'JOSRAFECHAS_SETTINGS';
    const LANG_PREFIX = 'JOSRAFECHAS_L_';

    /** @var array|null caché por petición */
    protected static $cache = null;

    /**
     * Efectos con fechas propias: clave => array(etiqueta, campo activo, campo desde, campo hasta, color en el calendario).
     * Una campaña nueva (San Valentín, Black Friday...) añade aquí sus efectos y sus campos en fields().
     */
    public static function effects()
    {
        return array(
            'snow' => array('Copos de nieve', 'snow_on', 'snow_from', 'snow_to', '#5b9bd5'),
            'hat' => array('Gorro en el logo', 'hat_on', 'hat_from', 'hat_to', '#c8102e'),
            'garland' => array('Guirnalda en la cabecera', 'garland_on', 'garland_from', 'garland_to', '#2e8b57'),
            'bar' => array('Barra con cuenta atrás', 'bar_on', 'bar_from', 'bar_to', '#8e44ad'),
            'frame' => array('Marco en las fotos', 'frame_on', 'frame_from', 'frame_to', '#b8860b'),
            'trees' => array('Arbolitos', 'trees_on', 'trees_from', 'trees_to', '#1e6b34'),
            'santa' => array('Papá Noel en trineo', 'santa_on', 'santa_from', 'santa_to', '#e74c3c'),
            'reyes' => array('Reyes Magos en camello', 'reyes_on', 'reyes_from', 'reyes_to', '#d4a017'),
            'badge1' => array('Insignia 1', 'badge1_on', 'badge1_from', 'badge1_to', '#e67e22'),
            'badge2' => array('Insignia 2', 'badge2_on', 'badge2_from', 'badge2_to', '#16a085'),
            'advent' => array('Calendario de adviento', 'advent_on', 'advent_from', 'advent_to', '#a0522d'),
            'game' => array('Minijuego del árbol', 'game_on', 'game_from', 'game_to', '#27ae60'),
            'favicon' => array('Favicon navideño', 'fav_on', 'fav_from', 'fav_to', '#7f8c8d'),
            'newyear' => array('Feliz Año con confeti', 'ny_on', 'ny_from', 'ny_to', '#f1c40f'),
        );
    }

    /** Pestañas del formulario */
    public static function tabs()
    {
        return array(
            'general' => 'General',
            'snow' => 'Nieve',
            'hat' => 'Gorro',
            'garland' => 'Guirnalda',
            'bar' => 'Barra',
            'frame' => 'Marco de fotos',
            'trees' => 'Arbolitos',
            'sleigh' => 'Papá Noel y Reyes',
            'badges' => 'Insignias',
            'advent' => 'Adviento',
            'game' => 'Minijuego',
            'favicon' => 'Favicon',
            'newyear' => 'Feliz Año',
        );
    }

    /**
     * Definición de todos los ajustes: nombre => array(tipo, valor por defecto, extra).
     * Tipos: bool, int (min, max), date (dd/mm), select (opciones), color, text, css, lang, file, ids, cats, days.
     */
    public static function fields()
    {
        $speed = array('slow' => 'Lenta', 'normal' => 'Normal', 'fast' => 'Rápida');

        return array(
            // General
            'enabled' => array('bool', 1),
            'campaign_from' => array('date', '15/11'),
            'campaign_to' => array('date', '07/01'),
            'preview_ips' => array('text', ''),
            'coupon_prefix' => array('text', 'NAVIDAD'),

            // Nieve
            'snow_on' => array('bool', 1),
            'snow_from' => array('date', '01/12'),
            'snow_to' => array('date', '06/01'),
            'snow_count' => array('int', 60, array(10, 250)),
            'snow_speed' => array('select', 'normal', $speed),
            'snow_size' => array('select', 'medium', array('small' => 'Pequeños', 'medium' => 'Medianos', 'large' => 'Grandes')),
            'snow_mobile' => array('bool', 1),

            // Gorro
            'hat_on' => array('bool', 1),
            'hat_from' => array('date', '01/12'),
            'hat_to' => array('date', '06/01'),
            'hat_selector' => array('css', ''),
            'hat_side' => array('select', 'left', array('left' => 'Izquierda del logo', 'right' => 'Derecha del logo')),
            'hat_size' => array('int', 100, array(20, 200)),
            'hat_x' => array('int', 0, array(-200, 200)),
            'hat_y' => array('int', 0, array(-200, 200)),
            'hat_rotate' => array('int', -20, array(-60, 60)),

            // Guirnalda
            'garland_on' => array('bool', 1),
            'garland_from' => array('date', '01/12'),
            'garland_to' => array('date', '06/01'),
            'garland_style' => array('select', 'lights', array('lights' => 'Luces de colores', 'pine' => 'Guirnalda de abeto con bolas y luces')),
            'garland_position' => array('select', 'header', array('header' => 'Dentro de la cabecera, arriba', 'top' => 'Fija arriba de la ventana')),
            'garland_selector' => array('css', ''),
            'garland_blink' => array('bool', 1),
            'garland_mobile' => array('bool', 1),

            // Barra
            'bar_on' => array('bool', 1),
            'bar_from' => array('date', '01/12'),
            'bar_to' => array('date', '06/01'),
            'bar_target' => array('select', 'nochebuena', array(
                'nochebuena' => 'Nochebuena (24/12)',
                'navidad' => 'Navidad (25/12)',
                'reyes' => 'Reyes (06/01)',
                'custom' => 'Otra fecha y hora',
            )),
            'bar_custom' => array('text', ''),
            'bar_text' => array('lang', 'Faltan {cuenta} para Nochebuena'),
            'bar_text_after' => array('lang', '¡Feliz Navidad!'),
            'bar_link' => array('text', ''),
            'bar_bg' => array('color', '#b3121f'),
            'bar_color' => array('color', '#ffffff'),
            'bar_close' => array('bool', 1),

            // Marco de fotos
            'frame_on' => array('bool', 1),
            'frame_from' => array('date', '01/12'),
            'frame_to' => array('date', '06/01'),
            'frame_image' => array('file', ''),
            'frame_corner' => array('select', 'tl', array('tl' => 'Arriba a la izquierda', 'tr' => 'Arriba a la derecha', 'bl' => 'Abajo a la izquierda', 'br' => 'Abajo a la derecha')),
            'frame_mirror' => array('select', 'none', array(
                'none' => 'Solo en esa esquina',
                'horizontal' => 'También en espejo en la esquina del otro lado',
                'vertical' => 'También en espejo en la esquina de arriba/abajo',
                'diagonal' => 'También en espejo en la esquina opuesta (diagonal)',
            )),
            'frame_size' => array('int', 35, array(10, 80)),
            'frame_where' => array('select', 'both', array('both' => 'Listados y ficha de producto', 'list' => 'Solo listados', 'product' => 'Solo ficha de producto')),
            'frame_sel_list' => array('css', '.product-miniature .thumbnail-container'),
            'frame_sel_product' => array('css', '.product-cover, .product-images-large .product-lmage-large, .product__images .carousel-item, #product-images-large .swiper-slide'),

            // Arbolitos
            'trees_on' => array('bool', 1),
            'trees_from' => array('date', '01/12'),
            'trees_to' => array('date', '06/01'),
            'trees_pos' => array('select', 'both', array('left' => 'Abajo a la izquierda', 'right' => 'Abajo a la derecha', 'both' => 'En las dos esquinas de abajo')),
            'trees_size' => array('int', 70, array(40, 160)),
            'trees_mobile' => array('bool', 0),

            // Papá Noel y Reyes
            'santa_on' => array('bool', 1),
            'santa_from' => array('date', '01/12'),
            'santa_to' => array('date', '31/12'),
            'reyes_on' => array('bool', 1),
            'reyes_from' => array('date', '01/01'),
            'reyes_to' => array('date', '06/01'),
            'sleigh_every' => array('select', '60', array('20' => 'Cada 20 segundos', '60' => 'Cada minuto', '120' => 'Cada 2 minutos', '300' => 'Cada 5 minutos')),
            'sleigh_size' => array('int', 150, array(80, 300)),
            'sleigh_mobile' => array('bool', 1),

            // Insignias
            'badge1_on' => array('bool', 1),
            'badge1_from' => array('date', '15/11'),
            'badge1_to' => array('date', '06/01'),
            'badge1_text' => array('lang', 'Ideal para regalar'),
            'badge1_bg' => array('color', '#c8102e'),
            'badge1_color' => array('color', '#ffffff'),
            'badge1_products' => array('ids', array()),
            'badge1_categories' => array('cats', array()),
            'badge2_on' => array('bool', 0),
            'badge2_from' => array('date', '15/11'),
            'badge2_to' => array('date', '06/01'),
            'badge2_text' => array('lang', 'Edición Navidad'),
            'badge2_bg' => array('color', '#1e6b34'),
            'badge2_color' => array('color', '#ffffff'),
            'badge2_products' => array('ids', array()),
            'badge2_categories' => array('cats', array()),

            // Adviento
            'advent_on' => array('bool', 1),
            'advent_from' => array('date', '01/12'),
            'advent_to' => array('date', '24/12'),
            'advent_title' => array('lang', 'Calendario de adviento'),
            'advent_side' => array('select', 'left', array('left' => 'Lateral izquierdo', 'right' => 'Lateral derecho')),
            'advent_valid_days' => array('int', 1, array(0, 60)),
            'advent_past' => array('bool', 0),
            'advent_days' => array('days', array()),

            // Minijuego
            'game_on' => array('bool', 0),
            'game_from' => array('date', '01/12'),
            'game_to' => array('date', '06/01'),
            'game_odds' => array('int', 20, array(2, 1000)),
            'game_tries_customer' => array('int', 1, array(1, 10)),
            'game_tries_ip' => array('int', 3, array(1, 50)),
            'game_wins_customer' => array('int', 1, array(1, 10)),
            'game_cap_day' => array('int', 5, array(1, 10000)),
            'game_cap_total' => array('int', 50, array(1, 100000)),
            'game_type' => array('select', 'percent', array('percent' => 'Porcentaje', 'amount' => 'Importe fijo', 'shipping' => 'Envío gratis')),
            'game_value' => array('int', 10, array(0, 100000)),
            'game_min' => array('int', 0, array(0, 100000)),
            'game_valid_days' => array('int', 7, array(0, 60)),
            'game_hint' => array('lang', '¡Toca el árbol y prueba suerte!'),
            'game_text_win' => array('lang', '¡Enhorabuena! Te ha tocado un regalo.'),
            'game_text_lose' => array('lang', 'Esta vez no ha habido suerte. ¡Vuelve mañana!'),

            // Favicon
            'fav_on' => array('bool', 1),
            'fav_from' => array('date', '01/12'),
            'fav_to' => array('date', '06/01'),
            'fav_image' => array('file', ''),

            // Feliz Año
            'ny_on' => array('bool', 1),
            'ny_from' => array('date', '31/12'),
            'ny_to' => array('date', '01/01'),
            'ny_duration' => array('int', 5, array(2, 20)),
        );
    }

    /** Casillas del adviento por defecto: tipo, valor, pedido mínimo */
    public static function defaultDay($n)
    {
        $pattern = array(
            array('percent', 5, 0), array('percent', 10, 30), array('shipping', 0, 20),
            array('amount', 3, 25), array('percent', 7, 0), array('percent', 15, 60),
        );
        $d = $pattern[($n - 1) % count($pattern)];
        if ($n == 24 || $n == 25) {
            $d = array('percent', 20, 0);
        }

        return array('on' => 1, 'type' => $d[0], 'value' => $d[1], 'min' => $d[2]);
    }

    public static function defaults()
    {
        $out = array();
        foreach (self::fields() as $name => $def) {
            if ($def[0] !== 'lang') {
                $out[$name] = $def[1];
            }
        }

        return $out;
    }

    /**
     * Ajustes de la tienda del contexto, siempre completos (lo guardado encima de los valores por defecto).
     */
    public static function get()
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $raw = (string) Configuration::get(self::KEY);
        $saved = $raw !== '' ? json_decode($raw, true) : array();
        if (!is_array($saved)) {
            $saved = array();
        }
        self::$cache = array_merge(self::defaults(), $saved);
        if (!is_array(self::$cache['advent_days'])) {
            self::$cache['advent_days'] = array();
        }

        return self::$cache;
    }

    public static function save(array $values)
    {
        $clean = array_merge(self::defaults(), $values);
        self::$cache = null;

        return Configuration::updateValue(self::KEY, json_encode($clean));
    }

    /** Texto traducible guardado (o el de por defecto si está vacío) */
    public static function text($name, $idLang)
    {
        $value = (string) Configuration::get(self::LANG_PREFIX . Tools::strtoupper($name), (int) $idLang);
        if ($value === '') {
            $fields = self::fields();
            $value = isset($fields[$name]) && $fields[$name][0] === 'lang' ? (string) $fields[$name][1] : '';
        }

        return $value;
    }

    public static function langValues($name)
    {
        $out = array();
        foreach (Language::getLanguages(false) as $lang) {
            $out[(int) $lang['id_lang']] = (string) Configuration::get(self::LANG_PREFIX . Tools::strtoupper($name), (int) $lang['id_lang']);
            if ($out[(int) $lang['id_lang']] === '') {
                $out[(int) $lang['id_lang']] = self::text($name, (int) $lang['id_lang']);
            }
        }

        return $out;
    }

    public static function saveLang($name, array $values)
    {
        return Configuration::updateValue(self::LANG_PREFIX . Tools::strtoupper($name), $values, true);
    }

    /** Claves de idioma, para borrarlas al desinstalar */
    public static function langKeys()
    {
        $out = array();
        foreach (self::fields() as $name => $def) {
            if ($def[0] === 'lang') {
                $out[] = self::LANG_PREFIX . Tools::strtoupper($name);
            }
        }

        return $out;
    }

    public static function resetCache()
    {
        self::$cache = null;
    }

    /* ------------------------------------------------------------------ */
    /* Fechas                                                              */
    /* ------------------------------------------------------------------ */

    /** "dd/mm" => array(día, mes) o false */
    public static function parseDayMonth($value)
    {
        if (!preg_match('#^\s*(\d{1,2})/(\d{1,2})\s*$#', (string) $value, $m)) {
            return false;
        }
        $d = (int) $m[1];
        $mo = (int) $m[2];
        // 2024 es bisiesto: así se acepta el 29/02
        if (!checkdate($mo, $d, 2024)) {
            return false;
        }

        return array($d, $mo);
    }

    public static function normalizeDayMonth($value)
    {
        $p = self::parseDayMonth($value);

        return $p ? sprintf('%02d/%02d', $p[0], $p[1]) : false;
    }

    /**
     * Rango de la aparición del periodo dd/mm–dd/mm que contiene $ts, o null si $ts queda fuera.
     *
     * @return array|null array(inicio 00:00:00, fin 23:59:59) en timestamps
     */
    public static function occurrence($from, $to, $ts)
    {
        $f = self::parseDayMonth($from);
        $t = self::parseDayMonth($to);
        if (!$f || !$t) {
            return null;
        }
        $year = (int) date('Y', $ts);
        $md = (int) date('n', $ts) * 100 + (int) date('j', $ts);
        $mdFrom = $f[1] * 100 + $f[0];
        $mdTo = $t[1] * 100 + $t[0];

        if ($mdFrom <= $mdTo) {
            if ($md < $mdFrom || $md > $mdTo) {
                return null;
            }
            $startYear = $year;
            $endYear = $year;
        } else {
            // Cruza el fin de año
            if ($md >= $mdFrom) {
                $startYear = $year;
                $endYear = $year + 1;
            } elseif ($md <= $mdTo) {
                $startYear = $year - 1;
                $endYear = $year;
            } else {
                return null;
            }
        }

        return array(
            mktime(0, 0, 0, $f[1], self::fixDay($f[0], $f[1], $startYear), $startYear),
            mktime(23, 59, 59, $t[1], self::fixDay($t[0], $t[1], $endYear), $endYear),
        );
    }

    /** El 29/02 en un año no bisiesto pasa a 28/02 */
    protected static function fixDay($d, $m, $y)
    {
        return checkdate($m, $d, $y) ? $d : 28;
    }

    public static function isActiveOn($from, $to, $ts)
    {
        return self::occurrence($from, $to, $ts) !== null;
    }

    /** ¿El efecto está encendido y dentro de sus fechas en $ts? */
    public static function effectActive($effect, $ts, $settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;
        $effects = self::effects();
        if (!isset($effects[$effect])) {
            return false;
        }
        list(, $on, $from, $to) = $effects[$effect];

        return !empty($settings[$on]) && self::isActiveOn($settings[$from], $settings[$to], $ts);
    }

    /**
     * Fin de la campaña que contiene $ts (para que los cupones caduquen solos).
     * Si $ts queda fuera de la campaña, el final de hoy.
     */
    public static function campaignEnd($ts, $settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;
        $occ = self::occurrence($settings['campaign_from'], $settings['campaign_to'], $ts);

        return $occ ? $occ[1] : mktime(23, 59, 59, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts));
    }

    public static function campaignStart($ts, $settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;
        $occ = self::occurrence($settings['campaign_from'], $settings['campaign_to'], $ts);

        return $occ ? $occ[0] : mktime(0, 0, 0, (int) date('n', $ts), (int) date('j', $ts), (int) date('Y', $ts));
    }

    /** Número de días (inclusive) de un periodo dd/mm–dd/mm */
    public static function periodLength($from, $to)
    {
        $f = self::parseDayMonth($from);
        $t = self::parseDayMonth($to);
        if (!$f || !$t) {
            return 0;
        }
        $start = mktime(12, 0, 0, $f[1], $f[0], 2025);
        $endYear = ($t[1] * 100 + $t[0]) >= ($f[1] * 100 + $f[0]) ? 2025 : 2026;
        $end = mktime(12, 0, 0, $t[1], $t[0], $endYear);

        return (int) round(($end - $start) / 86400) + 1;
    }

    /** Casillas del adviento, siempre completas */
    public static function adventDays($settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;
        $count = max(1, min(31, self::periodLength($settings['advent_from'], $settings['advent_to'])));
        $saved = is_array($settings['advent_days']) ? $settings['advent_days'] : array();
        $out = array();
        for ($i = 1; $i <= $count; ++$i) {
            $d = isset($saved[$i]) && is_array($saved[$i]) ? $saved[$i] : (isset($saved[(string) $i]) && is_array($saved[(string) $i]) ? $saved[(string) $i] : array());
            $out[$i] = array_merge(self::defaultDay($i), $d);
        }

        return $out;
    }

    /** ¿La IP del visitante puede ver los efectos? (si hay lista de vista previa, solo esas IPs) */
    public static function visibleForIp($settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;
        $list = trim((string) $settings['preview_ips']);
        if ($list === '') {
            return true;
        }
        $ips = array_filter(array_map('trim', preg_split('/[\s,;]+/', $list)));

        return in_array(Tools::getRemoteAddr(), $ips, true);
    }

    public static function inPreview($settings = null)
    {
        $settings = $settings === null ? self::get() : $settings;

        return trim((string) $settings['preview_ips']) !== '';
    }
}
