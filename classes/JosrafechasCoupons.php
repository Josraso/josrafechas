<?php
/**
 * Cupones del calendario de adviento y del minijuego.
 *
 * Cada cupón es una regla de carrito nativa, personal (solo para ese cliente),
 * de un uso, y con fecha de fin como mucho el último día de la campaña: así
 * caduca solo. Al terminar la campaña, los que no se han usado se desactivan.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrafechasCoupons
{
    public static function tableCoupons()
    {
        return _DB_PREFIX_ . 'josrafechas_coupon';
    }

    public static function tableAttempts()
    {
        return _DB_PREFIX_ . 'josrafechas_attempt';
    }

    /** SQL de las tablas (también para la autorreparación al abrir la configuración) */
    public static function createTables()
    {
        $engine = defined('_MYSQL_ENGINE_') ? _MYSQL_ENGINE_ : 'InnoDB';
        $sql = array();
        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . self::tableCoupons() . '` (
            `id_josrafechas_coupon` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `id_customer` INT UNSIGNED NOT NULL,
            `source` VARCHAR(16) NOT NULL,
            `season` INT UNSIGNED NOT NULL,
            `day` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `id_cart_rule` INT UNSIGNED NOT NULL,
            `code` VARCHAR(64) NOT NULL,
            `date_to` DATETIME NOT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_josrafechas_coupon`),
            KEY `customer_season` (`id_customer`, `season`, `source`),
            KEY `shop_date` (`id_shop`, `source`, `date_add`)
        ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4';
        $sql[] = 'CREATE TABLE IF NOT EXISTS `' . self::tableAttempts() . '` (
            `id_josrafechas_attempt` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `id_customer` INT UNSIGNED NOT NULL,
            `ip` VARCHAR(45) NOT NULL,
            `won` TINYINT(1) NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_josrafechas_attempt`),
            KEY `customer_date` (`id_customer`, `date_add`),
            KEY `ip_date` (`ip`, `date_add`),
            KEY `shop_date` (`id_shop`, `date_add`)
        ) ENGINE=' . $engine . ' DEFAULT CHARSET=utf8mb4';

        $ok = true;
        foreach ($sql as $q) {
            $ok = Db::getInstance()->execute($q) && $ok;
        }

        return $ok;
    }

    public static function dropTables()
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . self::tableCoupons() . '`')
            && Db::getInstance()->execute('DROP TABLE IF EXISTS `' . self::tableAttempts() . '`');
    }

    /**
     * Crea el cupón personal.
     *
     * @return array|string array(id_cart_rule, code, date_to) o el motivo del fallo
     */
    public static function create($idCustomer, $idShop, $source, $season, $day, $type, $value, $minimum, $dateTo, $name, $prefix)
    {
        $code = self::newCode($prefix);
        $rule = new CartRule();
        $rule->id_customer = (int) $idCustomer;
        $rule->date_from = date('Y-m-d H:i:s', time() - 60);
        $rule->date_to = date('Y-m-d H:i:s', (int) $dateTo);
        $rule->quantity = 1;
        $rule->quantity_per_user = 1;
        $rule->priority = 1;
        $rule->partial_use = 0;
        $rule->code = $code;
        $rule->highlight = 1;
        $rule->active = 1;
        $rule->description = 'Generado por Fechas señaladas (' . $source . ')';

        $idCurrency = (int) Configuration::get('PS_CURRENCY_DEFAULT');
        $rule->minimum_amount = (float) $minimum;
        $rule->minimum_amount_tax = 1;
        $rule->minimum_amount_currency = $idCurrency;
        $rule->minimum_amount_shipping = 0;

        if ($type === 'percent') {
            $rule->reduction_percent = (float) max(0, min(100, $value));
        } elseif ($type === 'amount') {
            $rule->reduction_amount = (float) max(0, $value);
            $rule->reduction_tax = 1;
            $rule->reduction_currency = $idCurrency;
        } else {
            $rule->free_shipping = 1;
        }

        $names = array();
        foreach (Language::getLanguages(false) as $lang) {
            $names[(int) $lang['id_lang']] = Tools::substr($name, 0, 254);
        }
        $rule->name = $names;

        $multishop = Shop::isFeatureActive();
        if ($multishop) {
            $rule->shop_restriction = 1;
        }

        try {
            if (!$rule->add()) {
                return 'No se pudo crear la regla de carrito del cupón.';
            }
        } catch (Exception $e) {
            return 'No se pudo crear el cupón: ' . $e->getMessage();
        }

        if ($multishop) {
            Db::getInstance()->insert('cart_rule_shop', array(
                'id_cart_rule' => (int) $rule->id,
                'id_shop' => (int) $idShop,
            ));
        }

        Db::getInstance()->insert('josrafechas_coupon', array(
            'id_shop' => (int) $idShop,
            'id_customer' => (int) $idCustomer,
            'source' => pSQL($source),
            'season' => (int) $season,
            'day' => (int) $day,
            'id_cart_rule' => (int) $rule->id,
            'code' => pSQL($code),
            'date_to' => pSQL($rule->date_to),
            'date_add' => date('Y-m-d H:i:s'),
        ));

        return array('id_cart_rule' => (int) $rule->id, 'code' => $code, 'date_to' => $rule->date_to);
    }

    protected static function newCode($prefix)
    {
        $prefix = Tools::strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $prefix));
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        for ($try = 0; $try < 10; ++$try) {
            $rand = '';
            for ($i = 0; $i < 8; ++$i) {
                $rand .= $chars[mt_rand(0, Tools::strlen($chars) - 1)];
            }
            $code = ($prefix !== '' ? $prefix . '-' : '') . $rand;
            if (!CartRule::cartRuleExists($code)) {
                return $code;
            }
        }

        return ($prefix !== '' ? $prefix . '-' : '') . Tools::strtoupper(Tools::substr(md5(uniqid('', true)), 0, 10));
    }

    /**
     * Desactiva los cupones del módulo que ya han caducado y no se usaron
     * (la fecha de fin ya los hace inservibles; así además no salen en el carrito).
     */
    public static function expire()
    {
        return Db::getInstance()->execute('UPDATE `' . _DB_PREFIX_ . 'cart_rule` cr
            INNER JOIN `' . self::tableCoupons() . '` jc ON jc.`id_cart_rule` = cr.`id_cart_rule`
            SET cr.`active` = 0
            WHERE cr.`active` = 1 AND cr.`date_to` < \'' . pSQL(date('Y-m-d H:i:s')) . '\'');
    }

    /** Al desinstalar: desactiva los cupones sin usar (los usados se quedan por los pedidos) */
    public static function disableUnused()
    {
        return Db::getInstance()->execute('UPDATE `' . _DB_PREFIX_ . 'cart_rule` cr
            INNER JOIN `' . self::tableCoupons() . '` jc ON jc.`id_cart_rule` = cr.`id_cart_rule`
            SET cr.`active` = 0
            WHERE cr.`quantity` > 0');
    }

    /* ------------------------------------------------------------------ */
    /* Consultas                                                           */
    /* ------------------------------------------------------------------ */

    public static function adventClaims($idCustomer, $idShop, $season)
    {
        $rows = Db::getInstance()->executeS('SELECT jc.`day`, jc.`code`, jc.`date_to`, cr.`quantity`
            FROM `' . self::tableCoupons() . '` jc
            LEFT JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`id_cart_rule` = jc.`id_cart_rule`
            WHERE jc.`id_customer` = ' . (int) $idCustomer . ' AND jc.`id_shop` = ' . (int) $idShop . '
              AND jc.`season` = ' . (int) $season . ' AND jc.`source` = \'advent\'');
        $out = array();
        foreach ($rows ?: array() as $r) {
            $out[(int) $r['day']] = $r;
        }

        return $out;
    }

    public static function countAttempts($where)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::tableAttempts() . '` WHERE ' . $where);
    }

    public static function countCoupons($where)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . self::tableCoupons() . '` WHERE ' . $where);
    }

    public static function addAttempt($idShop, $idCustomer, $ip, $won)
    {
        Db::getInstance()->insert('josrafechas_attempt', array(
            'id_shop' => (int) $idShop,
            'id_customer' => (int) $idCustomer,
            'ip' => pSQL(Tools::substr((string) $ip, 0, 45)),
            'won' => $won ? 1 : 0,
            'date_add' => date('Y-m-d H:i:s'),
        ));

        return (int) Db::getInstance()->Insert_ID();
    }

    public static function markWon($idAttempt)
    {
        return Db::getInstance()->update('josrafechas_attempt', array('won' => 1), '`id_josrafechas_attempt` = ' . (int) $idAttempt);
    }

    /** Últimos cupones generados, para la configuración */
    public static function latest($idShop, $limit = 50)
    {
        return Db::getInstance()->executeS('SELECT jc.*, c.`firstname`, c.`lastname`, c.`email`, cr.`quantity`, cr.`active`
            FROM `' . self::tableCoupons() . '` jc
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.`id_customer` = jc.`id_customer`
            LEFT JOIN `' . _DB_PREFIX_ . 'cart_rule` cr ON cr.`id_cart_rule` = jc.`id_cart_rule`
            WHERE jc.`id_shop` = ' . (int) $idShop . '
            ORDER BY jc.`id_josrafechas_coupon` DESC
            LIMIT ' . (int) $limit) ?: array();
    }
}
