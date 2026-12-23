<?php

use Razorpay\Api\Api;
use Razorpay\Api\Errors;
use Razorpay\PaymentButton\Errors as BtnErrors;

require_once __DIR__ . '/../includes/rzp-payment-buttons.php';

class RZP_Button_Action
{
    public function __construct()
    {
        $this->razorpay = new RZP_Payment_Button_Loader(false);

        $this->api = $this->razorpay->get_razorpay_api_instance();
    }

    /**
     * Generates admin page options using Settings API
    **/
    function process() 
    {
        // admin_post_* fires for every logged-in user, so the menu capability
        // alone does not protect this handler.
        if (!current_user_can('administrator'))
        {
            wp_die('You are not allowed to perform this action.', 403);
        }

        $btn_id = isset($_POST['btn_id']) ? sanitize_text_field(wp_unslash($_POST['btn_id'])) : '';

        // The nonce is bound to the button, so a token issued for one button
        // cannot be replayed against another.
        check_admin_referer('rzp_btn_action_' . $btn_id, 'rzp_btn_nonce');

        // Payment page IDs are alphanumeric with an underscore (e.g. pl_XXXXXXXX).
        // Reject anything else so the ID cannot traverse to a different API path.
        if (!preg_match('/^[A-Za-z0-9_]+$/', $btn_id))
        {
            wp_die('Invalid button ID', 400);
        }

        // $action is used as a method name below, so only allow the two
        // operations this handler is meant to perform.
        $action = isset($_POST['btn_action']) ? sanitize_text_field(wp_unslash($_POST['btn_action'])) : '';

        if (!in_array($action, array('activate', 'deactivate'), true))
        {
            wp_die('Invalid action', 400);
        }

        $type = (isset($_POST['type']) and $_POST['type'] === 'subscription') ? 'subscription' : 'payment';
        $paged = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;

        $page_url = add_query_arg(
            array(
                'page'  => 'rzp_button_view',
                'btn'   => $btn_id,
                'type'  => $type,
                'paged' => $paged,
            ),
            admin_url('admin.php')
        );

        try
        {
            $this->api->paymentPage->$action($btn_id);
        }
        catch (Exception $e)
        {
            $message = $e->getMessage();

            throw new Errors\Error(
                $message,
                BtnErrors\Payment_Button_Error_Code::API_PAYMENT_BUTTON_ACTION_FAILED,
                400
            );
        }
        wp_safe_redirect( $page_url );
        exit;
    }
}
