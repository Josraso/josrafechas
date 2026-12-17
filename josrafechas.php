<?php
/**
 * Fechas señaladas: ambienta la tienda en fechas especiales.
 * Primera campaña: Navidad (nieve, gorro en el logo, guirnalda, barra con cuenta
 * atrás, marco en las fotos, arbolitos, Papá Noel y Reyes, insignias, calendario
 * de adviento, minijuego con cupón, favicon y confeti de Año Nuevo).
 *
 * Compatible con PrestaShop 1.7, 8 y 9. Sin overrides.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/JosrafechasUpdater.php';
require_once dirname(__FILE__) . '/classes/JosrafechasSettings.php';
require_once dirname(__FILE__) . '/classes/JosrafechasCoupons.php';

class Josrafechas extends Module
{
    /** Cada cuánto se desactivan los cupones caducados desde el front (segundos) */
    const EXPIRE_EVERY = 21600;

    /** @var array|null productos con insignia en esta petición */
    protected static $badgeMap = null;

    public function __construct()
    {
        $this->name = 'josrafechas';
        $this->tab = 'front_office_features';
        $this->version = '1.0.1';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);

        parent::__construct();

        $this->displayName = $this->l('Fechas señaladas');
        $this->description = $this->l('Ambienta la tienda en fechas especiales. Navidad: nieve, gorro en el logo, guirnalda, cuenta atrás, marco en las fotos, Papá Noel y Reyes, insignias, calendario de adviento y minijuego con cupón.');
        $this->confirmUninstall = $this->l('Se borrarán los ajustes y el registro de cupones. Los cupones sin usar se desactivarán. ¿Seguro?');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function getUpdater()
    {
        return new JosrafechasUpdater($this);
    }

    /** Hooks propios del módulo en esta versión de PrestaShop */
    public function getModuleHooks()
    {
        $hooks = array('actionFrontControllerSetMedia');
        // actionProductFlagsModifier existe desde 1.7.6; antes, las insignias se ponen por JS
        if (version_compare(_PS_VERSION_, '1.7.6.0', '>=')) {
            $hooks[] = 'actionProductFlagsModifier';
        }

        return array_merge($hooks, $this->getUpdater()->getHooks());
    }

    public function install()
    {
        if (!parent::install() || !JosrafechasCoupons::createTables()) {
            return false;
        }
        foreach ($this->getModuleHooks() as $hook) {
            if (!$this->registerHook($hook)) {
                return false;
            }
        }

        return true;
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        JosrafechasCoupons::disableUnused();
        JosrafechasCoupons::dropTables();

        Configuration::deleteByName(JosrafechasSettings::KEY);
        foreach (JosrafechasSettings::langKeys() as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('JOSRAFECHAS_EXPIRE_TS');
        Configuration::deleteByName('JOSRAFECHAS_UPD_TS');
        Configuration::deleteByName('JOSRAFECHAS_UPD_INFO');
        Configuration::deleteByName('JOSRAFECHAS_UPD_SU');
        Configuration::deleteByName('JOSRAFECHAS_UPD_LT');

        return parent::uninstall();
    }

    /** Autorreparación (actualizaciones por FTP sin reinstalar): tablas y hooks */
    protected function selfRepair()
    {
        JosrafechasCoupons::createTables();
        foreach ($this->getModuleHooks() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $this->registerHook($hook);
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Hooks del actualizador                                              */
    /* ------------------------------------------------------------------ */

    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();

        if (Tools::getValue('configure') === $this->name && isset($this->context->controller)) {
            $this->context->controller->addJqueryUI('ui.datepicker');
            $this->context->controller->addCSS($this->_path . 'views/css/admin.css');
            $this->context->controller->addJS($this->_path . 'views/js/admin.js');
        }
    }

    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Fecha actual (con simulación para las IPs de vista previa)          */
    /* ------------------------------------------------------------------ */

    /**
     * Ahora. Desde una IP de vista previa se puede simular otro día con
     * ?josrafechas_fecha=dd/mm/aaaa (se recuerda en la cookie hasta cerrar el navegador).
     */
    public function now($settings = null)
    {
        $settings = $settings === null ? JosrafechasSettings::get() : $settings;
        if (!JosrafechasSettings::inPreview($settings) || !JosrafechasSettings::visibleForIp($settings)) {
            return time();
        }
        $cookie = $this->context->cookie;
        $sim = Tools::getValue('josrafechas_fecha');
        if ($sim !== false && $sim !== null) {
            $sim = (string) $sim;
            if ($sim === '' || $sim === 'hoy') {
                unset($cookie->josrafechas_fecha);
            } else {
                $cookie->josrafechas_fecha = $sim;
            }
        } elseif (isset($cookie->josrafechas_fecha)) {
            $sim = (string) $cookie->josrafechas_fecha;
        }
        if ($sim && preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $sim, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return mktime((int) date('H'), (int) date('i'), (int) date('s'), (int) $m[2], (int) $m[1], (int) $m[3]);
        }

        return time();
    }

    /* ------------------------------------------------------------------ */
    /* Front                                                               */
    /* ------------------------------------------------------------------ */

    public function hookActionFrontControllerSetMedia($params)
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $s = JosrafechasSettings::get();
        if (empty($s['enabled']) || !JosrafechasSettings::visibleForIp($s)) {
            return;
        }

        // Cupones caducados: se desactivan solos, como mucho cada 6 horas
        $last = (int) Configuration::getGlobalValue('JOSRAFECHAS_EXPIRE_TS');
        if ($last < time() - self::EXPIRE_EVERY) {
            Configuration::updateGlobalValue('JOSRAFECHAS_EXPIRE_TS', time());
            JosrafechasCoupons::expire();
        }

        $payload = $this->frontPayload($s);
        if (!$payload) {
            return;
        }

        $controller = $this->context->controller;
        if (method_exists($controller, 'registerStylesheet')) {
            $controller->registerStylesheet('josrafechas-front', 'modules/' . $this->name . '/views/css/front.css', array('media' => 'all', 'priority' => 150));
            $controller->registerJavascript('josrafechas-front', 'modules/' . $this->name . '/views/js/front.js', array('position' => 'bottom', 'priority' => 150));
        } else {
            $controller->addCSS($this->_path . 'views/css/front.css');
            $controller->addJS($this->_path . 'views/js/front.js');
        }
        Media::addJsDef(array('josrafechas' => $payload));
    }

    /**
     * Datos para el JS del front: solo los efectos activos hoy.
     *
     * @return array|null
     */
    public function frontPayload(array $s)
    {
        $now = $this->now($s);
        $idLang = (int) $this->context->language->id;
        $img = $this->_path . 'views/img/';
        $active = array();
        foreach (array_keys(JosrafechasSettings::effects()) as $effect) {
            $active[$effect] = JosrafechasSettings::effectActive($effect, $now, $s);
        }
        if (!in_array(true, $active, true)) {
            return null;
        }

        $logged = isset($this->context->customer) && $this->context->customer->isLogged();
        $p = array(
            'ajax' => $this->context->link->getModuleLink($this->name, 'ajax', array(), true),
            'token' => Tools::getToken(false),
            'logged' => $logged ? 1 : 0,
            'login' => $this->context->link->getPageLink('authentication', true, null, 'back=' . urlencode($this->currentUrl())),
            'img' => $img,
            'day' => date('Y-m-d', $now),
            'i18n' => array(
                'close' => $this->l('Cerrar'),
                'copy' => $this->l('Copiar'),
                'copied' => $this->l('¡Copiado!'),
                'login' => $this->l('Inicia sesión para participar'),
                'loginBtn' => $this->l('Iniciar sesión'),
                'error' => $this->l('No se ha podido completar. Inténtalo de nuevo en un momento.'),
                'yourCode' => $this->l('Tu código de descuento'),
                'validUntil' => $this->l('Válido hasta el'),
                'auto' => $this->l('Lo verás también en tu carrito al pagar.'),
                'days' => $this->l('días'),
                'day' => $this->l('día'),
                'locked' => $this->l('Esta casilla aún no se puede abrir. ¡Vuelve ese día!'),
                'missed' => $this->l('Esta casilla ya pasó.'),
                'opened' => $this->l('Ya abriste esta casilla'),
                'used' => $this->l('Cupón ya usado'),
                'expired' => $this->l('Cupón caducado'),
                'today' => $this->l('Hoy'),
                'adventHelp' => $this->l('Abre la casilla de hoy y llévate un descuento.'),
            ),
        );

        if ($active['snow']) {
            $p['snow'] = array(
                'count' => (int) $s['snow_count'],
                'speed' => $s['snow_speed'],
                'size' => $s['snow_size'],
                'mobile' => (int) $s['snow_mobile'],
            );
        }
        if ($active['hat']) {
            $p['hat'] = array(
                'selector' => (string) $s['hat_selector'],
                'side' => $s['hat_side'],
                'size' => (int) $s['hat_size'],
                'x' => (int) $s['hat_x'],
                'y' => (int) $s['hat_y'],
                'rotate' => (int) $s['hat_rotate'],
            );
        }
        if ($active['garland']) {
            $p['garland'] = array(
                'style' => $s['garland_style'],
                'position' => $s['garland_position'],
                'selector' => (string) $s['garland_selector'],
                'blink' => (int) $s['garland_blink'],
                'mobile' => (int) $s['garland_mobile'],
            );
        }
        if ($active['bar']) {
            $occ = JosrafechasSettings::occurrence($s['bar_from'], $s['bar_to'], $now);
            $target = $this->barTarget($s, $occ ? $occ[0] : $now);
            $p['bar'] = array(
                'text' => JosrafechasSettings::text('bar_text', $idLang),
                'after' => JosrafechasSettings::text('bar_text_after', $idLang),
                'target' => $target ? $target * 1000 : 0,
                'now' => $now * 1000,
                'link' => (string) $s['bar_link'],
                'bg' => $s['bar_bg'],
                'color' => $s['bar_color'],
                'close' => (int) $s['bar_close'],
                'key' => md5($s['bar_from'] . $s['bar_to'] . JosrafechasSettings::text('bar_text', $idLang)),
            );
        }
        if ($active['frame']) {
            $sel = array();
            if ($s['frame_where'] !== 'product') {
                $sel[] = (string) $s['frame_sel_list'];
            }
            if ($s['frame_where'] !== 'list') {
                $sel[] = (string) $s['frame_sel_product'];
            }
            $p['frame'] = array(
                'img' => $s['frame_image'] !== '' && is_file(dirname(__FILE__) . '/views/img/upload/' . $s['frame_image'])
                    ? $img . 'upload/' . $s['frame_image'] : $img . 'esquina.png',
                'corner' => $s['frame_corner'],
                'mirror' => $s['frame_mirror'],
                'size' => (int) $s['frame_size'],
                'selector' => implode(', ', array_filter($sel)),
            );
        }
        if ($active['trees'] || $active['game']) {
            $p['trees'] = array(
                'show' => $active['trees'] ? 1 : 0,
                'pos' => $s['trees_pos'],
                'size' => (int) $s['trees_size'],
                'mobile' => (int) $s['trees_mobile'],
            );
        }
        if ($active['santa'] || $active['reyes']) {
            $p['sleigh'] = array(
                'kind' => $active['reyes'] ? 'reyes' : 'santa',
                'every' => (int) $s['sleigh_every'],
                'size' => (int) $s['sleigh_size'],
                'mobile' => (int) $s['sleigh_mobile'],
            );
        }
        $badges = array();
        foreach (array(1, 2) as $n) {
            if ($active['badge' . $n]) {
                $badges[] = array(
                    'cls' => 'josrafechas-' . $n,
                    'text' => JosrafechasSettings::text('badge' . $n . '_text', $idLang),
                    'bg' => $s['badge' . $n . '_bg'],
                    'color' => $s['badge' . $n . '_color'],
                    // Sin el hook de etiquetas (antes de 1.7.6), el JS las pone en los listados
                    'ids' => version_compare(_PS_VERSION_, '1.7.6.0', '<') ? array_keys($this->badgeProducts($n, $s, 3000)) : array(),
                );
            }
        }
        if ($badges) {
            $p['badges'] = $badges;
        }
        if ($active['advent']) {
            $occ = JosrafechasSettings::occurrence($s['advent_from'], $s['advent_to'], $now);
            $p['advent'] = array(
                'title' => JosrafechasSettings::text('advent_title', $idLang),
                'side' => $s['advent_side'],
                'count' => count(JosrafechasSettings::adventDays($s)),
                'today' => $occ ? (int) floor(($now - $occ[0]) / 86400) + 1 : 0,
                'past' => (int) $s['advent_past'],
                'start' => $occ ? date('Y-m-d', $occ[0]) : '',
            );
        }
        if ($active['game']) {
            $p['game'] = array('hint' => JosrafechasSettings::text('game_hint', $idLang));
        }
        if ($active['favicon']) {
            $p['favicon'] = $s['fav_image'] !== '' && is_file(dirname(__FILE__) . '/views/img/upload/' . $s['fav_image'])
                ? $img . 'upload/' . $s['fav_image'] : $img . 'favicon.png';
        }
        if ($active['newyear']) {
            $p['newyear'] = array('duration' => (int) $s['ny_duration']);
        }

        return $p;
    }

    protected function currentUrl()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/';

        return Tools::getShopDomainSsl(true) . $uri;
    }

    /** Momento al que cuenta la barra (timestamp) o 0 */
    protected function barTarget(array $s, $from)
    {
        $year = (int) date('Y', $from);
        switch ($s['bar_target']) {
            case 'navidad':
                $md = array(12, 25);
                break;
            case 'reyes':
                $md = array(1, 6);
                break;
            case 'custom':
                if (preg_match('#^\s*(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2}))?\s*$#', (string) $s['bar_custom'], $m)
                    && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                    return mktime(isset($m[4]) ? (int) $m[4] : 0, isset($m[5]) ? (int) $m[5] : 0, 0, (int) $m[2], (int) $m[1], (int) $m[3]);
                }

                return 0;
            default:
                $md = array(12, 24);
        }
        // La primera vez que llega esa fecha desde el inicio de la barra
        $t = mktime(0, 0, 0, $md[0], $md[1], $year);
        if ($t < $from) {
            $t = mktime(0, 0, 0, $md[0], $md[1], $year + 1);
        }

        return $t;
    }

    /* ------------------------------------------------------------------ */
    /* Insignias                                                           */
    /* ------------------------------------------------------------------ */

    /** Productos con la insignia $n: id => true (elegidos a mano y de las categorías elegidas) */
    public function badgeProducts($n, array $s, $limit = 0)
    {
        $ids = array();
        foreach ((array) $s['badge' . $n . '_products'] as $id) {
            $ids[(int) $id] = true;
        }
        $cats = array_filter(array_map('intval', (array) $s['badge' . $n . '_categories']));
        if ($cats) {
            $rows = Db::getInstance()->executeS('SELECT DISTINCT `id_product` FROM `' . _DB_PREFIX_ . 'category_product`
                WHERE `id_category` IN (' . implode(',', $cats) . ')' . ($limit ? ' LIMIT ' . (int) $limit : ''));
            foreach ($rows ?: array() as $r) {
                $ids[(int) $r['id_product']] = true;
            }
        }

        return $ids;
    }

    public function hookActionProductFlagsModifier($params)
    {
        if (!isset($params['flags']) || !isset($params['product'])) {
            return;
        }
        $s = JosrafechasSettings::get();
        if (empty($s['enabled']) || !JosrafechasSettings::visibleForIp($s)) {
            return;
        }
        if (self::$badgeMap === null) {
            self::$badgeMap = array();
            $now = $this->now($s);
            foreach (array(1, 2) as $n) {
                if (JosrafechasSettings::effectActive('badge' . $n, $now, $s)) {
                    self::$badgeMap[$n] = $this->badgeProducts($n, $s);
                }
            }
        }
        if (!self::$badgeMap) {
            return;
        }
        $product = $params['product'];
        $idProduct = isset($product['id_product']) ? (int) $product['id_product'] : (isset($product['id']) ? (int) $product['id'] : 0);
        if (!$idProduct) {
            return;
        }
        $idLang = (int) $this->context->language->id;
        foreach (self::$badgeMap as $n => $ids) {
            if (isset($ids[$idProduct])) {
                $params['flags']['josrafechas-' . $n] = array(
                    'type' => 'josrafechas-' . $n,
                    'label' => JosrafechasSettings::text('badge' . $n . '_text', $idLang),
                );
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Adviento y minijuego (los llama controllers/front/ajax.php)         */
    /* ------------------------------------------------------------------ */

    protected function prizeLabel($type, $value, $min)
    {
        if ($type === 'percent') {
            $label = sprintf($this->l('%s %% de descuento'), (float) $value);
        } elseif ($type === 'amount') {
            $label = sprintf($this->l('%s de descuento'), $this->formatPrice($value));
        } else {
            $label = $this->l('Envío gratis');
        }
        if ((float) $min > 0) {
            $label .= ' ' . sprintf($this->l('en compras desde %s'), $this->formatPrice($min));
        }

        return $label;
    }

    protected function formatPrice($amount)
    {
        $currency = Currency::getDefaultCurrency();
        if (method_exists($this->context, 'getCurrentLocale') && $this->context->getCurrentLocale()) {
            return $this->context->getCurrentLocale()->formatPrice((float) $amount, $currency->iso_code);
        }
        if (method_exists('Tools', 'displayPrice')) {
            return call_user_func(array('Tools', 'displayPrice'), (float) $amount, $currency);
        }

        return number_format((float) $amount, 2, ',', '.') . ' ' . $currency->iso_code;
    }

    /** Fin de validez de un cupón: N días (0 = hasta el final de la campaña), nunca después de la campaña */
    protected function couponEnd($validDays, $now, array $s)
    {
        $end = JosrafechasSettings::campaignEnd($now, $s);
        if ((int) $validDays > 0) {
            $byDays = mktime(23, 59, 59, (int) date('n', $now), (int) date('j', $now) + (int) $validDays - 1, (int) date('Y', $now));
            $end = min($end, $byDays);
        }

        return $end;
    }

    protected function couponOut(array $c, $label)
    {
        return array(
            'code' => $c['code'],
            'prize' => $label,
            'until' => date('d/m/Y', strtotime($c['date_to'])),
        );
    }

    /** Estado del calendario para el cliente: casillas abiertas con su código */
    public function adventState()
    {
        $s = JosrafechasSettings::get();
        $now = $this->now($s);
        if (!JosrafechasSettings::effectActive('advent', $now, $s)) {
            return array('ok' => false, 'error' => $this->l('El calendario de adviento no está activo.'));
        }
        $out = array('ok' => true, 'opened' => array());
        if (!$this->context->customer->isLogged()) {
            return $out;
        }
        $season = (int) date('Y', JosrafechasSettings::campaignStart($now, $s));
        $days = JosrafechasSettings::adventDays($s);
        foreach (JosrafechasCoupons::adventClaims($this->context->customer->id, $this->context->shop->id, $season) as $day => $c) {
            $d = isset($days[$day]) ? $days[$day] : JosrafechasSettings::defaultDay($day);
            $item = $this->couponOut($c, $this->prizeLabel($d['type'], $d['value'], $d['min']));
            $item['used'] = isset($c['quantity']) && (int) $c['quantity'] < 1 ? 1 : 0;
            $item['expired'] = strtotime($c['date_to']) < time() ? 1 : 0;
            $out['opened'][$day] = $item;
        }

        return $out;
    }

    /** Abrir una casilla del adviento */
    public function adventOpen($day)
    {
        $s = JosrafechasSettings::get();
        $now = $this->now($s);
        $day = (int) $day;
        if (empty($s['enabled']) || !JosrafechasSettings::effectActive('advent', $now, $s)) {
            return array('ok' => false, 'error' => $this->l('El calendario de adviento no está activo.'));
        }
        if (!$this->context->customer->isLogged()) {
            return array('ok' => false, 'login' => 1, 'error' => $this->l('Inicia sesión para abrir la casilla de hoy.'));
        }
        $occ = JosrafechasSettings::occurrence($s['advent_from'], $s['advent_to'], $now);
        $today = (int) floor(($now - $occ[0]) / 86400) + 1;
        $days = JosrafechasSettings::adventDays($s);
        if ($day < 1 || !isset($days[$day])) {
            return array('ok' => false, 'error' => $this->l('Esa casilla no existe.'));
        }
        if ($day > $today) {
            return array('ok' => false, 'error' => $this->l('Esta casilla aún no se puede abrir. ¡Vuelve ese día!'));
        }
        if ($day < $today && empty($s['advent_past'])) {
            return array('ok' => false, 'error' => $this->l('Esta casilla ya pasó: solo se puede abrir la de hoy.'));
        }
        $d = $days[$day];
        if (empty($d['on']) || ($d['type'] !== 'shipping' && (float) $d['value'] <= 0)) {
            return array('ok' => false, 'error' => $this->l('Hoy esta casilla no tiene premio. ¡Mañana más!'));
        }

        $idCustomer = (int) $this->context->customer->id;
        $idShop = (int) $this->context->shop->id;
        $season = (int) date('Y', JosrafechasSettings::campaignStart($now, $s));

        $lock = $this->lock('advent_' . $idCustomer);
        if (!$lock) {
            return array('ok' => false, 'error' => $this->l('Hay mucha gente abriendo casillas ahora mismo. Inténtalo de nuevo en unos segundos.'));
        }
        $claims = JosrafechasCoupons::adventClaims($idCustomer, $idShop, $season);
        if (isset($claims[$day])) {
            $this->unlock('advent_' . $idCustomer);
            $item = $this->couponOut($claims[$day], $this->prizeLabel($d['type'], $d['value'], $d['min']));
            $item['ok'] = true;
            $item['again'] = 1;

            return $item;
        }

        $label = $this->prizeLabel($d['type'], $d['value'], $d['min']);
        $name = sprintf($this->l('Adviento, día %d: %s'), $day, $label);
        $c = JosrafechasCoupons::create($idCustomer, $idShop, 'advent', $season, $day, $d['type'], $d['value'], $d['min'],
            $this->couponEnd($s['advent_valid_days'], max($now, time()), $s), $name, $s['coupon_prefix']);
        $this->unlock('advent_' . $idCustomer);
        if (!is_array($c)) {
            return array('ok' => false, 'error' => $c);
        }
        $item = $this->couponOut($c, $label);
        $item['ok'] = true;

        return $item;
    }

    /**
     * Una jugada del minijuego. Todos los límites se comprueban en el servidor:
     * cliente registrado, intentos al día por cliente y por IP, premios por cliente,
     * tope de premios al día y en total, fechas, y probabilidad 1 entre N.
     */
    public function gamePlay()
    {
        $s = JosrafechasSettings::get();
        $now = $this->now($s);
        $idLang = (int) $this->context->language->id;
        if (empty($s['enabled']) || !JosrafechasSettings::effectActive('game', $now, $s)) {
            return array('ok' => false, 'error' => $this->l('El juego no está activo ahora mismo.'));
        }
        if (!$this->context->customer->isLogged()) {
            return array('ok' => false, 'login' => 1, 'error' => $this->l('Inicia sesión para jugar.'));
        }

        $idCustomer = (int) $this->context->customer->id;
        $idShop = (int) $this->context->shop->id;
        $ip = Tools::getRemoteAddr();
        $dayStart = date('Y-m-d 00:00:00');
        $campaignStart = date('Y-m-d H:i:s', JosrafechasSettings::campaignStart($now, $s));
        $season = (int) date('Y', JosrafechasSettings::campaignStart($now, $s));

        if (!$this->lock('game')) {
            return array('ok' => false, 'error' => $this->l('Hay mucha gente jugando ahora mismo. Inténtalo de nuevo en unos segundos.'));
        }

        $tries = JosrafechasCoupons::countAttempts('`id_customer` = ' . $idCustomer . ' AND `date_add` >= \'' . pSQL($dayStart) . '\'');
        if ($tries >= (int) $s['game_tries_customer']) {
            $this->unlock('game');

            return array('ok' => false, 'limit' => 1, 'error' => $this->l('Ya has jugado hoy. ¡Vuelve mañana!'));
        }
        $triesIp = JosrafechasCoupons::countAttempts('`ip` = \'' . pSQL($ip) . '\' AND `date_add` >= \'' . pSQL($dayStart) . '\'');
        if ($triesIp >= (int) $s['game_tries_ip']) {
            $this->unlock('game');

            return array('ok' => false, 'limit' => 1, 'error' => $this->l('Ya se ha jugado hoy desde esta conexión. ¡Vuelve mañana!'));
        }
        $wins = JosrafechasCoupons::countCoupons('`id_customer` = ' . $idCustomer . ' AND `source` = \'game\' AND `season` = ' . $season);
        if ($wins >= (int) $s['game_wins_customer']) {
            $this->unlock('game');

            return array('ok' => false, 'limit' => 1, 'error' => $this->l('Ya conseguiste tu premio en esta campaña. ¡Gracias por jugar!'));
        }

        $idAttempt = JosrafechasCoupons::addAttempt($idShop, $idCustomer, $ip, false);

        $winsToday = JosrafechasCoupons::countCoupons('`id_shop` = ' . $idShop . ' AND `source` = \'game\' AND `date_add` >= \'' . pSQL($dayStart) . '\'');
        $winsTotal = JosrafechasCoupons::countCoupons('`id_shop` = ' . $idShop . ' AND `source` = \'game\' AND `date_add` >= \'' . pSQL($campaignStart) . '\'');
        $lucky = mt_rand(1, max(2, (int) $s['game_odds'])) === 1;

        if (!$lucky || $winsToday >= (int) $s['game_cap_day'] || $winsTotal >= (int) $s['game_cap_total']) {
            $this->unlock('game');

            return array('ok' => true, 'win' => 0, 'text' => JosrafechasSettings::text('game_text_lose', $idLang));
        }

        $label = $this->prizeLabel($s['game_type'], $s['game_value'], $s['game_min']);
        $c = JosrafechasCoupons::create($idCustomer, $idShop, 'game', $season, 0, $s['game_type'], $s['game_value'], $s['game_min'],
            $this->couponEnd($s['game_valid_days'], max($now, time()), $s), sprintf($this->l('Premio del árbol: %s'), $label), $s['coupon_prefix']);
        if (!is_array($c)) {
            $this->unlock('game');

            return array('ok' => false, 'error' => $c);
        }
        JosrafechasCoupons::markWon($idAttempt);
        $this->unlock('game');

        $out = $this->couponOut($c, $label);
        $out['ok'] = true;
        $out['win'] = 1;
        $out['text'] = JosrafechasSettings::text('game_text_win', $idLang);

        return $out;
    }

    /** Bloqueo con MySQL para que dos peticiones a la vez no se salten los topes */
    protected function lock($name)
    {
        return (int) Db::getInstance()->getValue('SELECT GET_LOCK(\'' . pSQL($this->lockName($name)) . '\', 5)') === 1;
    }

    /** Nombre corto (MySQL admite 64 caracteres como mucho) y distinto por base de datos */
    protected function lockName($name)
    {
        return 'jf_' . md5(_DB_NAME_ . '|' . $name);
    }

    protected function unlock($name)
    {
        Db::getInstance()->getValue('SELECT RELEASE_LOCK(\'' . pSQL($this->lockName($name)) . '\')');
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    /** URL completa de la configuración (en PS 8/9 una relativa da 404) */
    public function adminUrl($withToken = true)
    {
        $adminDir = defined('_PS_ADMIN_DIR_') ? basename(_PS_ADMIN_DIR_) . '/' : '';

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . $adminDir
            . 'index.php?controller=AdminModules&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name
            . ($withToken ? '&token=' . Tools::getAdminTokenLite('AdminModules') : '');
    }

    public function getContent()
    {
        // Buscador de productos para las insignias (AJAX)
        if (Tools::getValue('josrafechas_ajax') === 'products') {
            $this->ajaxProducts();
        }

        $updater = $this->getUpdater();
        $output = $updater->processRequest();
        $this->selfRepair();
        JosrafechasCoupons::expire();

        if (Tools::isSubmit('submitJosrafechas')) {
            $output .= $this->processSave();
        }

        $s = JosrafechasSettings::get();
        if (empty($s['enabled'])) {
            $output .= $this->displayWarning($this->l('El módulo está apagado en la pestaña General: no se muestra ningún efecto.'));
        } elseif (JosrafechasSettings::inPreview($s)) {
            $output .= $this->displayWarning(sprintf(
                $this->l('Modo vista previa: los efectos solo los ven estas IPs: %s. Tu IP es %s. Para probar otro día, abre la tienda con ?josrafechas_fecha=31/12/%d (y ?josrafechas_fecha=hoy para volver).'),
                Tools::safeOutput($s['preview_ips']),
                Tools::safeOutput(Tools::getRemoteAddr()),
                (int) date('Y')
            ));
        }
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            $output .= $this->displayWarning($this->l('Multitienda: estás editando los ajustes de todas las tiendas. Elige una tienda arriba para darle ajustes propios.'));
        }

        $forms = $this->renderCalendar($s) . $this->renderForm($s) . $this->renderCoupons($s);
        $info = $updater->getInfo();
        $panel = $updater->renderPanel();

        return !empty($info['update_available'])
            ? $output . $panel . $forms
            : $output . $forms . $panel;
    }

    protected function ajaxProducts()
    {
        $q = trim((string) Tools::getValue('q'));
        $out = array();
        if (Tools::strlen($q) >= 2) {
            $idLang = (int) $this->context->language->id;
            $idShop = (int) $this->context->shop->id;
            $like = '%' . pSQL($q) . '%';
            $rows = Db::getInstance()->executeS('SELECT p.`id_product`, pl.`name`, p.`reference`
                FROM `' . _DB_PREFIX_ . 'product` p
                INNER JOIN `' . _DB_PREFIX_ . 'product_lang` pl ON pl.`id_product` = p.`id_product` AND pl.`id_lang` = ' . $idLang . ' AND pl.`id_shop` = ' . $idShop . '
                WHERE pl.`name` LIKE \'' . $like . '\' OR p.`reference` LIKE \'' . $like . '\'' . (ctype_digit($q) ? ' OR p.`id_product` = ' . (int) $q : '') . '
                ORDER BY pl.`name` ASC
                LIMIT 20');
            foreach ($rows ?: array() as $r) {
                $out[] = array('id' => (int) $r['id_product'], 'name' => $r['name'], 'ref' => $r['reference']);
            }
        }
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        die(json_encode($out));
    }

    protected function productNames(array $ids)
    {
        $ids = array_filter(array_map('intval', $ids));
        if (!$ids) {
            return array();
        }
        $rows = Db::getInstance()->executeS('SELECT pl.`id_product`, pl.`name` FROM `' . _DB_PREFIX_ . 'product_lang` pl
            WHERE pl.`id_lang` = ' . (int) $this->context->language->id . ' AND pl.`id_shop` = ' . (int) $this->context->shop->id . '
              AND pl.`id_product` IN (' . implode(',', $ids) . ')');
        $names = array();
        foreach ($rows ?: array() as $r) {
            $names[(int) $r['id_product']] = $r['name'];
        }
        $out = array();
        foreach ($ids as $id) {
            $out[] = array('id' => $id, 'name' => isset($names[$id]) ? $names[$id] : sprintf($this->l('Producto %d (no encontrado)'), $id));
        }

        return $out;
    }

    /** Guardado: valida cada ajuste según su tipo y explica lo que no vale */
    protected function processSave()
    {
        $old = JosrafechasSettings::get();
        $new = $old;
        $errors = array();
        $labels = $this->fieldLabels();

        foreach (JosrafechasSettings::fields() as $name => $def) {
            $type = $def[0];
            $label = isset($labels[$name]) ? $labels[$name] : $name;
            switch ($type) {
                case 'bool':
                    $new[$name] = (int) Tools::getValue($name) ? 1 : 0;
                    break;
                case 'int':
                    $v = (int) Tools::getValue($name, $def[1]);
                    $min = $def[2][0];
                    $max = $def[2][1];
                    if ($v < $min || $v > $max) {
                        $errors[] = sprintf($this->l('«%s» debe estar entre %d y %d; se ha ajustado.'), $label, $min, $max);
                        $v = max($min, min($max, $v));
                    }
                    $new[$name] = $v;
                    break;
                case 'date':
                    $v = JosrafechasSettings::normalizeDayMonth(Tools::getValue($name));
                    if ($v === false) {
                        $errors[] = sprintf($this->l('«%s»: la fecha debe ir como día/mes (por ejemplo 01/12). Se mantiene la anterior.'), $label);
                    } else {
                        $new[$name] = $v;
                    }
                    break;
                case 'select':
                    $v = (string) Tools::getValue($name);
                    $new[$name] = isset($def[2][$v]) ? $v : $def[1];
                    break;
                case 'color':
                    $v = (string) Tools::getValue($name);
                    if (preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
                        $new[$name] = Tools::strtolower($v);
                    }
                    break;
                case 'text':
                    $new[$name] = trim(strip_tags((string) Tools::getValue($name)));
                    break;
                case 'css':
                    // Selectores CSS: sin etiquetas ni llaves
                    $new[$name] = trim(str_replace(array('<', '>', '{', '}', ';'), '', (string) Tools::getValue($name)));
                    break;
                case 'lang':
                    $values = array();
                    foreach (Language::getLanguages(false) as $lang) {
                        $values[(int) $lang['id_lang']] = trim(strip_tags((string) Tools::getValue($name . '_' . (int) $lang['id_lang'])));
                    }
                    JosrafechasSettings::saveLang($name, $values);
                    break;
                case 'ids':
                    $raw = (string) Tools::getValue($name);
                    $new[$name] = array_values(array_unique(array_filter(array_map('intval', explode(',', $raw)))));
                    break;
                case 'cats':
                    $v = Tools::getValue($name);
                    $new[$name] = is_array($v) ? array_values(array_unique(array_filter(array_map('intval', $v)))) : array();
                    break;
                case 'file':
                    if (Tools::getValue($name . '_default')) {
                        $this->deleteUpload($old[$name]);
                        $new[$name] = '';
                        break;
                    }
                    $up = $this->processUpload($name, $label);
                    if (is_array($up)) {
                        $errors[] = $up[0];
                    } elseif ($up !== '') {
                        $this->deleteUpload($old[$name]);
                        $new[$name] = $up;
                    }
                    break;
                case 'days':
                    $new[$name] = $this->readAdventDays($new);
                    break;
            }
        }

        if ($new['bar_target'] === 'custom' && !preg_match('#^\s*(\d{1,2})/(\d{1,2})/(\d{4})(\s+\d{1,2}:\d{2})?\s*$#', $new['bar_custom'])) {
            $errors[] = $this->l('Barra: con «Otra fecha y hora», escribe la fecha como dd/mm/aaaa hh:mm (por ejemplo 24/12/2026 20:00). Sin ella la barra no muestra cuenta atrás.');
        }
        if ($new['game_type'] !== 'shipping' && (int) $new['game_value'] <= 0 && $new['game_on']) {
            $errors[] = $this->l('Minijuego: el premio tiene valor 0; pon un porcentaje o importe, o elige «Envío gratis».');
        }

        JosrafechasSettings::save($new);

        $html = $this->displayConfirmation($this->l('Ajustes guardados.'));
        foreach ($errors as $e) {
            $html .= $this->displayWarning($e);
        }

        return $html;
    }

    protected function readAdventDays(array $s)
    {
        $count = max(1, min(31, JosrafechasSettings::periodLength($s['advent_from'], $s['advent_to'])));
        $types = array('percent', 'amount', 'shipping');
        $on = (array) Tools::getValue('advent_on_day');
        $type = (array) Tools::getValue('advent_type');
        $value = (array) Tools::getValue('advent_value');
        $min = (array) Tools::getValue('advent_min');
        $out = array();
        for ($i = 1; $i <= $count; ++$i) {
            $def = JosrafechasSettings::defaultDay($i);
            if (!isset($type[$i])) {
                // Casilla nueva (se amplió el periodo): valores de serie
                $out[$i] = isset($s['advent_days'][$i]) ? $s['advent_days'][$i] : $def;
                continue;
            }
            $t = in_array($type[$i], $types, true) ? $type[$i] : 'percent';
            $v = isset($value[$i]) ? (float) str_replace(',', '.', $value[$i]) : 0;
            if ($t === 'percent') {
                $v = max(0, min(100, $v));
            }
            $out[$i] = array(
                'on' => !empty($on[$i]) ? 1 : 0,
                'type' => $t,
                'value' => max(0, $v),
                'min' => isset($min[$i]) ? max(0, (float) str_replace(',', '.', $min[$i])) : 0,
            );
        }

        return $out;
    }

    /**
     * @return string|array nombre del archivo guardado, '' si no se subió nada, o array(motivo) si falla
     */
    protected function processUpload($name, $label)
    {
        if (!isset($_FILES[$name]) || !is_array($_FILES[$name]) || (int) $_FILES[$name]['error'] === UPLOAD_ERR_NO_FILE || $_FILES[$name]['name'] === '') {
            return '';
        }
        $f = $_FILES[$name];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            return array(sprintf($this->l('«%s»: no se pudo subir la imagen (código %d; puede que pese más de lo que permite el servidor).'), $label, (int) $f['error']));
        }
        $ext = Tools::strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $allowed = array('png', 'jpg', 'jpeg', 'gif', 'webp', 'ico');
        if (!in_array($ext, $allowed, true)) {
            return array(sprintf($this->l('«%s»: formato no válido (%s). Usa PNG, JPG, GIF, WEBP o ICO.'), $label, Tools::safeOutput($ext)));
        }
        if ((int) $f['size'] > 3 * 1024 * 1024) {
            return array(sprintf($this->l('«%s»: la imagen pesa más de 3 MB.'), $label));
        }
        if ($ext !== 'ico' && !@getimagesize($f['tmp_name'])) {
            return array(sprintf($this->l('«%s»: el archivo no es una imagen válida.'), $label));
        }
        $dir = dirname(__FILE__) . '/views/img/upload/';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return array(sprintf($this->l('«%s»: no se puede crear la carpeta %s (permisos).'), $label, $dir));
        }
        $file = $name . '_' . (int) $this->context->shop->id . '_' . time() . '.' . $ext;
        if (!@move_uploaded_file($f['tmp_name'], $dir . $file)) {
            return array(sprintf($this->l('«%s»: no se pudo guardar la imagen en %s (permisos).'), $label, $dir));
        }

        return $file;
    }

    protected function deleteUpload($file)
    {
        $file = basename((string) $file);
        if ($file !== '' && $file !== 'index.php' && is_file(dirname(__FILE__) . '/views/img/upload/' . $file)) {
            @unlink(dirname(__FILE__) . '/views/img/upload/' . $file);
        }
    }

    /** Etiquetas de los campos (formulario y mensajes de error) */
    protected function fieldLabels()
    {
        return array(
            'enabled' => $this->l('Módulo activo'),
            'campaign_from' => $this->l('Campaña de Navidad: desde'),
            'campaign_to' => $this->l('Campaña de Navidad: hasta'),
            'preview_ips' => $this->l('Vista previa solo para estas IPs'),
            'coupon_prefix' => $this->l('Prefijo de los cupones'),
            'snow_on' => $this->l('Copos de nieve'),
            'snow_from' => $this->l('Desde'),
            'snow_to' => $this->l('Hasta'),
            'snow_count' => $this->l('Cantidad de copos'),
            'snow_speed' => $this->l('Velocidad'),
            'snow_size' => $this->l('Tamaño'),
            'snow_mobile' => $this->l('Mostrar en móvil'),
            'hat_on' => $this->l('Gorro de Papá Noel en el logo'),
            'hat_from' => $this->l('Desde'),
            'hat_to' => $this->l('Hasta'),
            'hat_selector' => $this->l('Selector del logo'),
            'hat_side' => $this->l('Lado'),
            'hat_size' => $this->l('Tamaño (% del alto del logo)'),
            'hat_x' => $this->l('Mover en horizontal (px)'),
            'hat_y' => $this->l('Mover en vertical (px)'),
            'hat_rotate' => $this->l('Inclinación (grados)'),
            'garland_on' => $this->l('Guirnalda en la cabecera'),
            'garland_from' => $this->l('Desde'),
            'garland_to' => $this->l('Hasta'),
            'garland_style' => $this->l('Estilo'),
            'garland_position' => $this->l('Posición'),
            'garland_selector' => $this->l('Selector de la cabecera'),
            'garland_blink' => $this->l('Luces parpadeando'),
            'garland_mobile' => $this->l('Mostrar en móvil'),
            'bar_on' => $this->l('Barra superior con cuenta atrás'),
            'bar_from' => $this->l('Desde'),
            'bar_to' => $this->l('Hasta'),
            'bar_target' => $this->l('Cuenta atrás hasta'),
            'bar_custom' => $this->l('Otra fecha y hora'),
            'bar_text' => $this->l('Texto'),
            'bar_text_after' => $this->l('Texto cuando ya ha llegado la fecha'),
            'bar_link' => $this->l('Enlace (opcional)'),
            'bar_bg' => $this->l('Color de fondo'),
            'bar_color' => $this->l('Color del texto'),
            'bar_close' => $this->l('El cliente puede cerrarla'),
            'frame_on' => $this->l('Marco de esquina en las fotos'),
            'frame_from' => $this->l('Desde'),
            'frame_to' => $this->l('Hasta'),
            'frame_image' => $this->l('Imagen de la esquina'),
            'frame_corner' => $this->l('Esquina'),
            'frame_mirror' => $this->l('Espejo'),
            'frame_size' => $this->l('Tamaño (% del ancho de la foto)'),
            'frame_where' => $this->l('Dónde'),
            'frame_sel_list' => $this->l('Selector de las fotos en listados'),
            'frame_sel_product' => $this->l('Selector de la foto en la ficha'),
            'trees_on' => $this->l('Arbolitos de Navidad'),
            'trees_from' => $this->l('Desde'),
            'trees_to' => $this->l('Hasta'),
            'trees_pos' => $this->l('Posición'),
            'trees_size' => $this->l('Tamaño (px)'),
            'trees_mobile' => $this->l('Mostrar en móvil'),
            'santa_on' => $this->l('Papá Noel en trineo cruzando la web'),
            'santa_from' => $this->l('Papá Noel: desde'),
            'santa_to' => $this->l('Papá Noel: hasta'),
            'reyes_on' => $this->l('Reyes Magos en camello cruzando la web'),
            'reyes_from' => $this->l('Reyes: desde'),
            'reyes_to' => $this->l('Reyes: hasta'),
            'sleigh_every' => $this->l('Frecuencia'),
            'sleigh_size' => $this->l('Tamaño (px de ancho)'),
            'sleigh_mobile' => $this->l('Mostrar en móvil'),
            'badge1_on' => $this->l('Insignia 1'),
            'badge1_from' => $this->l('Desde'),
            'badge1_to' => $this->l('Hasta'),
            'badge1_text' => $this->l('Texto'),
            'badge1_bg' => $this->l('Color de fondo'),
            'badge1_color' => $this->l('Color del texto'),
            'badge1_products' => $this->l('Productos'),
            'badge1_categories' => $this->l('Categorías'),
            'badge2_on' => $this->l('Insignia 2'),
            'badge2_from' => $this->l('Desde'),
            'badge2_to' => $this->l('Hasta'),
            'badge2_text' => $this->l('Texto'),
            'badge2_bg' => $this->l('Color de fondo'),
            'badge2_color' => $this->l('Color del texto'),
            'badge2_products' => $this->l('Productos'),
            'badge2_categories' => $this->l('Categorías'),
            'advent_on' => $this->l('Calendario de adviento'),
            'advent_from' => $this->l('Desde'),
            'advent_to' => $this->l('Hasta'),
            'advent_title' => $this->l('Título'),
            'advent_side' => $this->l('Botón en el'),
            'advent_valid_days' => $this->l('Días de validez del cupón'),
            'advent_past' => $this->l('Dejar abrir casillas de días pasados'),
            'advent_days' => $this->l('Premio de cada casilla'),
            'game_on' => $this->l('Minijuego: toca el árbol'),
            'game_from' => $this->l('Desde'),
            'game_to' => $this->l('Hasta'),
            'game_odds' => $this->l('Probabilidad: gana 1 de cada'),
            'game_tries_customer' => $this->l('Intentos al día por cliente'),
            'game_tries_ip' => $this->l('Intentos al día por IP'),
            'game_wins_customer' => $this->l('Premios por cliente en toda la campaña'),
            'game_cap_day' => $this->l('Máximo de premios al día'),
            'game_cap_total' => $this->l('Máximo de premios en toda la campaña'),
            'game_type' => $this->l('Tipo de premio'),
            'game_value' => $this->l('Valor del premio'),
            'game_min' => $this->l('Pedido mínimo para usarlo'),
            'game_valid_days' => $this->l('Días de validez del cupón'),
            'game_hint' => $this->l('Texto junto al árbol'),
            'game_text_win' => $this->l('Texto si gana'),
            'game_text_lose' => $this->l('Texto si no gana'),
            'fav_on' => $this->l('Favicon navideño'),
            'fav_from' => $this->l('Desde'),
            'fav_to' => $this->l('Hasta'),
            'fav_image' => $this->l('Imagen del favicon'),
            'ny_on' => $this->l('Confeti de Feliz Año'),
            'ny_from' => $this->l('Desde'),
            'ny_to' => $this->l('Hasta'),
            'ny_duration' => $this->l('Duración del confeti (segundos)'),
        );
    }

    /** Ayudas bajo los campos */
    protected function fieldHelp()
    {
        return array(
            'enabled' => $this->l('Interruptor general. Cada efecto tiene además su interruptor y sus fechas en su pestaña.'),
            'campaign_to' => $this->l('Las fechas van como día/mes y se repiten cada año solas. Los cupones del adviento y del minijuego caducan como muy tarde el último día de la campaña.'),
            'preview_ips' => sprintf($this->l('Déjalo vacío para que lo vea todo el mundo. Si pones IPs (separadas por comas), solo esas verán los efectos: útil para probar. Tu IP: %s'), Tools::getRemoteAddr()),
            'coupon_prefix' => $this->l('Los códigos salen como PREFIJO-XXXXXXXX.'),
            'snow_count' => $this->l('Entre 10 y 250. En móvil sale la mitad.'),
            'hat_selector' => $this->l('Déjalo vacío: el gorro busca solo el logo (Classic, Hummingbird, Warehouse y la mayoría de temas). Solo si no aparece, pon aquí el selector CSS de la imagen del logo.'),
            'hat_size' => $this->l('El ancho del gorro en % del alto del logo. Prueba entre 50 y 100.'),
            'hat_x' => $this->l('Ajuste fino de la posición, si tu logo tiene márgenes. Negativo = izquierda / arriba.'),
            'garland_selector' => $this->l('Déjalo vacío para buscar la cabecera sola (#header o header).'),
            'bar_custom' => $this->l('Solo con «Otra fecha y hora»: dd/mm/aaaa hh:mm.'),
            'bar_text' => $this->l('{cuenta} se cambia por la cuenta atrás (por ejemplo «12 días 04:22:10»).'),
            'bar_text_after' => $this->l('Lo que sale cuando ya ha pasado la fecha de la cuenta atrás. Vacío = la barra desaparece.'),
            'frame_image' => $this->l('Una esquina en PNG con fondo transparente, dibujada para ir arriba a la izquierda (el módulo la gira para las otras esquinas). Sin subir nada se usa la de serie.'),
            'frame_sel_list' => $this->l('Solo si tu tema no muestra el marco: el contenedor de la foto en las miniaturas de producto.'),
            'trees_size' => $this->l('Si el minijuego está activo, el árbol de la derecha es el del juego (aunque los arbolitos estén apagados, sale uno para jugar).'),
            'reyes_on' => $this->l('En los días en que coinciden las dos fechas, salen los Reyes.'),
            'badge1_products' => $this->l('Busca por nombre, referencia o ID.'),
            'badge1_categories' => $this->l('La insignia sale en todos los productos de las categorías marcadas.'),
            'advent_valid_days' => $this->l('1 = solo el día que se abre. 0 = hasta el final de la campaña. Nunca después del final de la campaña.'),
            'advent_days' => $this->l('Cada cliente registrado abre la casilla del día y recibe un cupón personal, de un solo uso.'),
            'game_odds' => $this->l('20 = de media gana 1 de cada 20 jugadas. Además se aplican todos los topes de abajo: si se llega a uno, no gana nadie más.'),
            'game_tries_ip' => $this->l('Evita que alguien cree varias cuentas desde la misma conexión.'),
            'game_value' => $this->l('Porcentaje o importe (con IVA) según el tipo. Con «Envío gratis» no se usa.'),
            'game_valid_days' => $this->l('0 = hasta el final de la campaña. Nunca después del final de la campaña.'),
            'fav_image' => $this->l('PNG o ICO cuadrado (64x64 o mayor). Sin subir nada se usa una bola de Navidad de serie.'),
        );
    }

    protected function renderForm(array $s)
    {
        $labels = $this->fieldLabels();
        $help = $this->fieldHelp();
        $fieldsDef = JosrafechasSettings::fields();
        $tabOf = $this->fieldTabs();
        $inputs = array();
        $values = array();
        $switchValues = array(
            array('id' => 'active_on', 'value' => 1, 'label' => $this->l('Sí')),
            array('id' => 'active_off', 'value' => 0, 'label' => $this->l('No')),
        );

        foreach ($fieldsDef as $name => $def) {
            $type = $def[0];
            $in = array(
                'name' => $name,
                'label' => isset($labels[$name]) ? $labels[$name] : $name,
                'tab' => isset($tabOf[$name]) ? $tabOf[$name] : 'general',
            );
            if (isset($help[$name])) {
                $in['desc'] = $help[$name];
            }
            switch ($type) {
                case 'bool':
                    $in['type'] = 'switch';
                    $in['is_bool'] = true;
                    $in['values'] = $switchValues;
                    $values[$name] = (int) $s[$name];
                    break;
                case 'int':
                    $in['type'] = 'text';
                    $in['class'] = 'fixed-width-sm';
                    $values[$name] = (int) $s[$name];
                    break;
                case 'date':
                    $in['type'] = 'text';
                    $in['class'] = 'fixed-width-sm jfs-date';
                    $in['maxlength'] = 5;
                    $in['prefix'] = '<i class="icon-calendar"></i>';
                    $values[$name] = $s[$name];
                    break;
                case 'select':
                    $opts = array();
                    foreach ($def[2] as $k => $v) {
                        $opts[] = array('id' => $k, 'name' => $this->l($v));
                    }
                    $in['type'] = 'select';
                    $in['options'] = array('query' => $opts, 'id' => 'id', 'name' => 'name');
                    $values[$name] = $s[$name];
                    break;
                case 'color':
                    $in['type'] = 'color';
                    $values[$name] = $s[$name];
                    break;
                case 'text':
                case 'css':
                    $in['type'] = 'text';
                    $values[$name] = $s[$name];
                    break;
                case 'lang':
                    $in['type'] = 'text';
                    $in['lang'] = true;
                    $values[$name] = JosrafechasSettings::langValues($name);
                    break;
                case 'file':
                    $in['type'] = 'html';
                    $in['html_content'] = $this->fileField($name, $s[$name]);
                    break;
                case 'ids':
                    $in['type'] = 'html';
                    $in['html_content'] = $this->productsField($name, (array) $s[$name]);
                    break;
                case 'cats':
                    $in['type'] = 'html';
                    $in['html_content'] = $this->categoriesField($name, (array) $s[$name]);
                    break;
                case 'days':
                    $in['type'] = 'html';
                    $in['html_content'] = $this->adventDaysField($s);
                    break;
            }
            $inputs[] = $in;
        }

        $form = array('form' => array(
            'legend' => array('title' => $this->l('Ajustes de Navidad'), 'icon' => 'icon-cogs'),
            'tabs' => array_map(array($this, 'l'), JosrafechasSettings::tabs()),
            'input' => $inputs,
            'submit' => array('title' => $this->l('Guardar'), 'class' => 'btn btn-default pull-right'),
        ));

        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->module = $this;
        $helper->name_controller = $this->name;
        $helper->table = $this->name;
        $helper->identifier = 'id_' . $this->name;
        $helper->submit_action = 'submitJosrafechas';
        $helper->currentIndex = $this->adminUrl(false);
        $helper->token = Tools::getAdminTokenLite('AdminModules');
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->allow_employee_form_lang = (int) Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG');
        $helper->languages = $this->context->controller->getLanguages();
        $helper->tpl_vars = array(
            'fields_value' => $values,
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => (int) $this->context->language->id,
        );

        // multipart para las imágenes
        $html = $helper->generateForm(array($form));

        return str_replace('<form ', '<form enctype="multipart/form-data" ', $html);
    }

    /** Pestaña de cada campo, por su prefijo */
    protected function fieldTabs()
    {
        $map = array(
            'snow_' => 'snow', 'hat_' => 'hat', 'garland_' => 'garland', 'bar_' => 'bar', 'frame_' => 'frame',
            'trees_' => 'trees', 'santa_' => 'sleigh', 'reyes_' => 'sleigh', 'sleigh_' => 'sleigh',
            'badge' => 'badges', 'advent_' => 'advent', 'game_' => 'game', 'fav_' => 'favicon', 'ny_' => 'newyear',
        );
        $out = array();
        foreach (array_keys(JosrafechasSettings::fields()) as $name) {
            $out[$name] = 'general';
            foreach ($map as $prefix => $tab) {
                if (strpos($name, $prefix) === 0) {
                    $out[$name] = $tab;
                    break;
                }
            }
        }

        return $out;
    }

    protected function fileField($name, $current)
    {
        $default = $name === 'fav_image' ? 'favicon.png' : 'esquina.png';
        $hasOwn = $current !== '' && is_file(dirname(__FILE__) . '/views/img/upload/' . $current);
        $src = $this->_path . 'views/img/' . ($hasOwn ? 'upload/' . $current : $default);
        $this->context->smarty->assign(array(
            'jf_name' => $name,
            'jf_src' => $src,
            'jf_own' => $hasOwn,
            'jf_small' => $name === 'fav_image',
        ));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/file.tpl');
    }

    protected function productsField($name, array $ids)
    {
        $this->context->smarty->assign(array(
            'jf_name' => $name,
            'jf_products' => $this->productNames($ids),
            'jf_ids' => implode(',', array_map('intval', $ids)),
            'jf_search_url' => $this->adminUrl() . '&josrafechas_ajax=products',
        ));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/products.tpl');
    }

    protected function categoriesField($name, array $selected)
    {
        $tree = new HelperTreeCategories('jfs-tree-' . $name, null);
        $tree->setInputName($name)
            ->setSelectedCategories(array_map('intval', $selected))
            ->setUseCheckBox(true)
            ->setUseSearch(false);

        return $tree->render();
    }

    protected function adventDaysField(array $s)
    {
        $days = JosrafechasSettings::adventDays($s);
        $f = JosrafechasSettings::parseDayMonth($s['advent_from']);
        $rows = array();
        foreach ($days as $i => $d) {
            $ts = $f ? mktime(12, 0, 0, $f[1], $f[0] + $i - 1, 2025) : 0;
            $rows[] = array(
                'n' => $i,
                'date' => $ts ? date('d/m', $ts) : '',
                'on' => (int) $d['on'],
                'type' => $d['type'],
                'value' => $d['value'],
                'min' => $d['min'],
            );
        }
        $this->context->smarty->assign(array(
            'jf_days' => $rows,
            'jf_types' => array('percent' => $this->l('Porcentaje (%)'), 'amount' => $this->l('Importe (€)'), 'shipping' => $this->l('Envío gratis')),
        ));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/advent.tpl');
    }

    /** Calendario: qué efecto está activo cada día de noviembre a enero */
    protected function renderCalendar(array $s)
    {
        $effects = JosrafechasSettings::effects();
        $year = (int) date('n') >= 7 ? (int) date('Y') : (int) date('Y') - 1;
        $months = array(array(11, $year), array(12, $year), array(1, $year + 1));
        $names = array(1 => $this->l('Enero'), 11 => $this->l('Noviembre'), 12 => $this->l('Diciembre'));
        $today = date('Y-m-d');
        $legend = array();
        foreach ($effects as $key => $e) {
            $legend[] = array('key' => $key, 'label' => $this->l($e[0]), 'color' => $e[4], 'on' => !empty($s[$e[1]]),
                'dates' => $s[$e[2]] . ' – ' . $s[$e[3]]);
        }
        $out = array();
        foreach ($months as $m) {
            $first = mktime(12, 0, 0, $m[0], 1, $m[1]);
            $daysIn = (int) date('t', $first);
            $lead = ((int) date('N', $first)) - 1;
            $cells = array();
            for ($i = 0; $i < $lead; ++$i) {
                $cells[] = null;
            }
            for ($d = 1; $d <= $daysIn; ++$d) {
                $ts = mktime(12, 0, 0, $m[0], $d, $m[1]);
                $act = array();
                if (!empty($s['enabled'])) {
                    foreach ($effects as $key => $e) {
                        if (JosrafechasSettings::effectActive($key, $ts, $s)) {
                            $act[] = array('label' => $this->l($e[0]), 'color' => $e[4]);
                        }
                    }
                }
                $cells[] = array('day' => $d, 'today' => date('Y-m-d', $ts) === $today, 'effects' => $act,
                    'campaign' => JosrafechasSettings::isActiveOn($s['campaign_from'], $s['campaign_to'], $ts));
            }
            $out[] = array('name' => $names[$m[0]] . ' ' . $m[1], 'cells' => $cells);
        }
        $this->context->smarty->assign(array('jf_months' => $out, 'jf_legend' => $legend, 'jf_enabled' => !empty($s['enabled'])));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/calendar.tpl');
    }

    protected function renderCoupons(array $s)
    {
        $idShop = (int) $this->context->shop->id;
        $now = time();
        $dayStart = date('Y-m-d 00:00:00');
        $campaignStart = date('Y-m-d H:i:s', JosrafechasSettings::campaignStart($now, $s));
        $rows = array();
        foreach (JosrafechasCoupons::latest($idShop, 50) as $r) {
            $rows[] = array(
                'date' => date('d/m/Y H:i', strtotime($r['date_add'])),
                'customer' => trim($r['firstname'] . ' ' . $r['lastname']) . ($r['email'] ? ' (' . $r['email'] . ')' : ''),
                'source' => $r['source'] === 'advent' ? sprintf($this->l('Adviento, día %d'), (int) $r['day']) : $this->l('Minijuego'),
                'code' => $r['code'],
                'until' => date('d/m/Y', strtotime($r['date_to'])),
                'state' => $r['quantity'] === null ? $this->l('Borrado') : ((int) $r['quantity'] < 1 ? $this->l('Usado') : (strtotime($r['date_to']) < $now ? $this->l('Caducado') : $this->l('Sin usar'))),
            );
        }
        $this->context->smarty->assign(array(
            'jf_coupons' => $rows,
            'jf_stats' => array(
                'tries_today' => JosrafechasCoupons::countAttempts('`id_shop` = ' . $idShop . ' AND `date_add` >= \'' . pSQL($dayStart) . '\''),
                'wins_today' => JosrafechasCoupons::countCoupons('`id_shop` = ' . $idShop . ' AND `source` = \'game\' AND `date_add` >= \'' . pSQL($dayStart) . '\''),
                'wins_total' => JosrafechasCoupons::countCoupons('`id_shop` = ' . $idShop . ' AND `source` = \'game\' AND `date_add` >= \'' . pSQL($campaignStart) . '\''),
                'advent_total' => JosrafechasCoupons::countCoupons('`id_shop` = ' . $idShop . ' AND `source` = \'advent\' AND `date_add` >= \'' . pSQL($campaignStart) . '\''),
                'cap_day' => (int) $s['game_cap_day'],
                'cap_total' => (int) $s['game_cap_total'],
            ),
        ));

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/admin/coupons.tpl');
    }
}
