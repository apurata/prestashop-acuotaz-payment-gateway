<?php
/**
 * Shopper return after aCuotaz. The order does not exist when validation.php
 * builds this URL: Apurata creates it later with the onhold webhook.
 * This controller waits for that order and sends the shopper to the real
 * order-confirmation page, which needs id_cart, id_module, id_order and key.
 */
class Ps_ApurataReturnModuleFrontController extends ModuleFrontController
{
    public $ssl = true;

    public function postProcess()
    {
        $cart = $this->loadCustomerCart();
        if (!$cart) {
            Tools::redirect('index.php?controller=order');
        }

        $idOrder = (int) Order::getIdByCartId((int) $cart->id);
        if (!$idOrder) {
            return;
        }

        $order = new Order($idOrder);
        if (!Validate::isLoadedObject($order) || $order->module !== $this->module->name) {
            Tools::redirect('index.php?controller=order');
        }

        $customer = new Customer((int) $order->id_customer);
        Tools::redirect($this->context->link->getPageLink('order-confirmation', true, null, array(
            'id_cart' => (int) $cart->id,
            'id_module' => (int) $this->module->id,
            'id_order' => (int) $order->id,
            'key' => $customer->secure_key,
        )));
    }

    public function initContent()
    {
        parent::initContent();
        $this->setTemplate('module:ps_apurata/views/templates/front/return_pending.tpl');
    }

    /**
     * Cart from the return URL, only if it belongs to the logged-in customer.
     */
    private function loadCustomerCart()
    {
        $customer = $this->context->customer;
        if (!$customer->isLogged()) {
            return null;
        }

        $idCart = (int) Tools::getValue('id_cart');
        if (!$idCart) {
            $idCart = (int) $this->context->cart->id;
        }
        $cart = new Cart($idCart);
        if (!Validate::isLoadedObject($cart) || (int) $cart->id_customer !== (int) $customer->id) {
            return null;
        }

        return $cart;
    }
}
