<?php
/**
 * Llamadas del front: calendario de adviento y minijuego.
 * Siempre responde JSON con el motivo cuando algo no se puede hacer.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class JosrafechasAjaxModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        $action = (string) Tools::getValue('action');
        if (!$this->module->active) {
            $this->out(array('ok' => false, 'error' => 'No disponible.'));
        }
        if ($action !== 'advent_state' && (string) Tools::getValue('token') !== Tools::getToken(false)) {
            $this->out(array('ok' => false, 'error' => $this->module->l('La página ha caducado. Recárgala y vuelve a intentarlo.', 'ajax')));
        }

        switch ($action) {
            case 'advent_state':
                $this->out($this->module->adventState());
                break;
            case 'advent_open':
                $this->out($this->module->adventOpen((int) Tools::getValue('day')));
                break;
            case 'game_play':
                $this->out($this->module->gamePlay());
                break;
            default:
                $this->out(array('ok' => false, 'error' => 'Acción no válida.'));
        }
    }

    protected function out(array $data)
    {
        if (ob_get_length()) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        die(json_encode($data));
    }
}
