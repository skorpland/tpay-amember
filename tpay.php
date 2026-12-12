<?php
/**
 * @table paysystems
 * @id tpay
 * @title Tpay
 * @visible_link https://21t.cc/
 * @recurring none
 */

class Am_Paysystem_Tpay extends Am_Paysystem_Abstract
{
    const PLUGIN_STATUS = self::STATUS_PRODUCTION;
    const PLUGIN_DATE = '$Date$';
    const PLUGIN_REVISION = '5.4.4';

    const URL_LIVE = 'https://api.21t.cc/payment-form';
    const URL_TEST = 'https://api.21t.cc/payment-form';

    protected $defaultTitle = 'Tpay';
    protected $defaultDescription = 'Pay by UPI, QR, Bitcoin and crypto';

    public function supportsCancelPage()
    {
        return true;
    }

    public function getSupportedCurrencies()
    {
        return array('USD', 'INR');
    }

    public function _initSetupForm(Am_Form_Setup $form)
    {
        $form->addText('merchant_id')
            ->setLabel('Tpay Merchant ID (or Key ID)')
            ->addRule('required');

        $form->addText('ipn_secret')
            ->setLabel('Tpay IPN Secret')
            ->addRule('required');

        $form->addAdvCheckbox('test_mode')
            ->setLabel('Test Mode');
    }

    public function _process(Invoice $invoice, Am_Mvc_Request $request, Am_Paysystem_Result $result)
    {
        /* @var $user User */
        $user = $invoice->getUser();
        $isTest = (bool) $this->getConfig('test_mode');
        $a = new Am_Paysystem_Action_Form($isTest ? self::URL_TEST : self::URL_LIVE);
        $post = array(
            'merchant_id' => trim((string) $this->getConfig('merchant_id')),
            'order_id'    => $invoice->public_id,
            'amount'      => number_format((float) $invoice->first_total, 2, '.', ''),
            'currency'    => strtoupper((string) ($invoice->currency ?: 'INR')),
            'item_name'   => $invoice->getLineDescription(),
            'name'        => trim($user->name_f . ' ' . $user->name_l),
            'email'       => $user->email,
            'contact'     => $user->phone,
            'return_url'  => $this->getPluginUrl('thanks'),
            'cancel_url'  => $this->getCancelUrl(),
            'notify_url'  => $this->getPluginUrl('ipn'),
            'test_mode'   => $isTest ? 1 : 0,
        );
        foreach ($post as $k => $v) {
            if ($k !== '' && $v !== null && $v !== '') {
                $a->$k = $v;
            }
        }
        $this->logRequest($post, 'POST');
        $result->setAction($a);
    }

    public function createTransaction(Am_Mvc_Request $request, Zend_Controller_Response_Http $response, array $invokeArgs)
    {
        return new Am_Paysystem_Transaction_Tpay($this, $request, $response, $invokeArgs);
    }

    public function createThanksTransaction(Am_Mvc_Request $request, Zend_Controller_Response_Http $response, array $invokeArgs)
    {
        return new Am_Paysystem_Transaction_Tpay($this, $request, $response, $invokeArgs);
    }

    public function getRecurringType()
    {
        return self::REPORTS_NOT_RECURRING;
    }

    public function getReadme()
    {
        return <<<CUT
<strong>Tpay Pay plugin readme</strong>

Get your merchant credentials from
https://21t.cc/payment-gateway/apis/apikey

CUT;
    }
}

class Am_Paysystem_Transaction_Tpay extends Am_Paysystem_Transaction_Incoming
{
    public function getUniqId()
    {
        return (string) ($this->request->get('tpay_payment_id') ?: $this->findInvoiceId());
    }

    public function validateSource()
    {
        $ipnSecret = trim((string) $this->plugin->getConfig('ipn_secret'));
        if ($ipnSecret === '') {
            return false;
        }

        $txnid = (string) ($this->request->get('order_id') ?: $this->request->get('txnid'));
        $tpaySignature = (string) $this->request->get('tpay_signature');
        $amount = (string) ($this->request->get('amt') !== null ? $this->request->get('amt') : $this->request->get('amount'));
        $currency = (string) ($this->request->get('curr') !== null ? $this->request->get('curr') : $this->request->get('currency'));
        $received = (string) ($this->request->get('received') !== null ? $this->request->get('received') : ($amount . $currency));
        $status = (string) $this->request->get('status');

        if ($txnid === '' || $tpaySignature === '') {
            return false;
        }

        $localSignature = md5($txnid . $currency . $amount . $received . $ipnSecret . $status);
        if (hash_equals($localSignature, $tpaySignature)) {
            return true;
        }

        $payId = (string) $this->request->get('tpay_payment_id');
        if ($payId !== '') {
            $hmac = hash_hmac('sha256', $txnid . '|' . $payId, $ipnSecret);
            if (hash_equals($hmac, $tpaySignature)) {
                return true;
            }
        }

        return false;
    }

    public function validateStatus()
    {
        return strtolower((string) $this->request->get('status')) === 'captured';
    }

    public function validateTerms()
    {
        $amt = $this->request->get('amt') !== null ? $this->request->get('amt') : $this->request->get('amount');
        $this->assertAmount($this->invoice->first_total, $amt);
        return true;
    }

    public function findInvoiceId()
    {
        return (string) ($this->request->get('order_id') ?: $this->request->get('txnid'));
    }
}
