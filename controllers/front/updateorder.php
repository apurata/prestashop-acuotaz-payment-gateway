<?php
/**
 * 2007-2020 PrestaShop and Contributors
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License 3.0 (AFL-3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA <contact@prestashop.com>
 * @copyright 2007-2020 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License 3.0 (AFL-3.0)
 * International Registered Trademark & Property of PrestaShop SA
 */

/**
 * @since 1.5.0
 */
class Ps_ApurataUpdateOrderModuleFrontController extends ModuleFrontController
{
    public $ssl = true;
    public $display_header = false;
    public $display_footer = false;
    public $content_only = true;

	/**
	 * @see FrontController::postProcess()
	 */
	public function postProcess()
	{
        // Same contract as Magento/OpenCart: Apurata-Auth Bearer must match the module token
        // before any cart/order mutation (DEV-1018 / CWE-306).
        if (!$this->isAuthorizedApurataWebhook()) {
            $this->finish(401);
        }

        $id_cart = (int) Tools::getValue('order_id');
        $event = (string) Tools::getValue('event');
        $cart = new Cart($id_cart);
        if (!Validate::isLoadedObject($cart)) {
            $this->finish(400);
        }
        $customer = new Customer($cart->id_customer);
        if (!Validate::isLoadedObject($customer)) {
            $this->finish(400);
        }

        $stateByEvent = array(
            'validated' => 'PS_OS_PAYMENT',
            'funded' => 'PS_OS_PAYMENT',
            'rejected' => 'PS_OS_ERROR',
            'canceled' => 'PS_OS_CANCELED',
        );

        if ($event === 'onhold') {
            $this->createApurataOrder($cart, $customer);
            $this->finish(200);
        }
        if ($event === 'created' || $event === 'approved') {
            $this->finish(200);
        }
        if (!isset($stateByEvent[$event])) {
            $this->finish(400);
        }

        $order = $this->loadApurataOrder($id_cart);
        if (!$order) {
            $this->finish(409);
        }
        $history = new OrderHistory();
        $history->id_order = (int) $order->id;
        $history->changeIdOrderState((int) Configuration::get($stateByEvent[$event]), $order, true);
        // changeIdOrderState updates the order. add() writes the history row the merchant sees.
        $history->add();
        $this->finish(200);
	}

    private function createApurataOrder($cart, $customer)
    {
        $existing = $this->loadApurataOrder((int) $cart->id);
        if ($existing) {
            return;
        }
        $id_order = (int) Order::getIdByCartId((int) $cart->id);
        if ($id_order) {
            $this->finish(409);
        }
        $currency = new Currency((int) $cart->id_currency);
        $this->module->validateOrder(
            (int) $cart->id,
            (int) Configuration::get('PS_OS_APURATA'),
            (float) $cart->getOrderTotal(true, Cart::BOTH),
            $this->module->displayName,
            null,
            array(),
            (int) $currency->id,
            false,
            $customer->secure_key
        );
    }

    /**
     * Order created by this module, or null when missing or owned by another module.
     */
    private function loadApurataOrder($id_cart)
    {
        $id_order = (int) Order::getIdByCartId((int) $id_cart);
        if (!$id_order) {
            return null;
        }
        $order = new Order($id_order);
        if (!Validate::isLoadedObject($order) || $order->module !== $this->module->name) {
            return null;
        }

        return $order;
    }

    private function finish($statusCode)
    {
        http_response_code((int) $statusCode);
        exit;
    }

    /**
     * True when Apurata-Auth Bearer matches APURATA_CLIENT_TOKEN (server-to-server webhook).
     */
    private function isAuthorizedApurataWebhook()
    {
        $expected = Configuration::get('APURATA_CLIENT_TOKEN');
        if (!$expected) {
            return false;
        }
        $auth = $this->getApurataAuthHeader();
        if (!$auth || stripos($auth, 'Bearer ') !== 0) {
            return false;
        }
        $token = trim(substr($auth, strlen('Bearer ')));
        return hash_equals((string) $expected, $token);
    }

    private function getApurataAuthHeader()
    {
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp($name, 'Apurata-Auth') === 0) {
                        return $value;
                    }
                }
            }
        }
        return isset($_SERVER['HTTP_APURATA_AUTH']) ? $_SERVER['HTTP_APURATA_AUTH'] : '';
    }
}
