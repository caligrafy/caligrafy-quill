<?php

/**
 * Payment.php is the file that controls all the payment transactions
 * @copyright 2019
 * @author Dory A.Azar
 * @version 1.0
 */

/**
 * The Payment handles all payment transactions
 * @author Dory A.Azar
 * @version 1.0
 */

namespace Caligrafy;
use \Exception as Exception;

class Payment extends \stdClass {


	/**
	* @var string the Stripe public_key
	* @property string Stripe public_key
	*/
	private $_public_key;

	/**
	* @var string the Stripe private_key
	* @property string Stripe private_key
	*/
	private $_private_key;

  	/**
	* @var object Stripe instance
	* @property object Stripe instance
	*/
	private $_stripe;
  

	/**
	 * Constructs the Payment Controller to initiate the Stripe api
	 * @param $key_args containing the public and private keys for the appropriate environment
	 * @author Dory A.Azar
	 * @version 1.0
	 */

	public function __construct($client = null)
	{
		if (strtolower(APP_ENV) == 'production') {
            $this->_public_key = PAY_PUBLIC_KEY_PRODUCTION;
            $this->_private_key = PAY_PRIVATE_KEY_PRODUCTION;
        } else {
            $this->_public_key = PAY_PUBLIC_KEY_TEST;
            $this->_private_key = PAY_PRIVATE_KEY_TEST;
        }

		// a client passed in (a test's stand-in for Stripe) is used as it is (2.34.0)
		if ($client !== null) {
			$this->_stripe = $client;
			return $this;
		}
		// stripe/stripe-php is optional since 2.26.0: php caligrafer.php add payments
		Features::need('payments', 'Caligrafy\\Payment');
		$this->_stripe = new \Stripe\StripeClient($this->_private_key);
        return $this;
	}

	/**
	 * Creates a new payment transaction
	 * @param Integer $amount defines the amount of the transaction in cents
	 * @param string $currency defines the currecy of the transaction
	 * @param Object $card takes the card object submitted
	 * @param string $receipt_email takes the customer email
	 * @param string $metadata defines the metadata information that can be passed on to the transaction
	 * @param string $description defines the description that can be passed on to the transaction
	 * @param boolean $save defines whether the transaction should be saved or not for a particular customer
	 * @return $result to report on the result of the creation
	 * @author Dory A.Azar
	 * @version 1.0
	 */

	public function createTransaction($amount, $currency, $card, $receipt_email = null, $metadata = null, $description = '', $transfer = array(), $save = false) {
        
        $result = array('action_success' => false, 'error' => 'Transaction could not be completed');
        // Create a charge: this will charge the user's card
		try {
          
          if ($card) {

              $token = is_array($card)? $this->_stripe->tokens->create($card) : $card;
			  $emails = isset($receipt_email)? ['receipt_email' => $receipt_email] : array();
              
              if (isset($token)) {
				$input = array(
                "amount" => $amount, // Amount in cents
                "currency" => $currency,
                "source" => $token,
                "metadata" => $metadata,
                "description" => $description
                );
				$input = !empty($emails)? array_merge($input, $emails) : $input;
				$input = !empty($transfer)? array_merge($input, $transfer) : $input;
                $outcome = $this->_stripe->charges->create($input);
                $result = $outcome && $outcome->id?  array('action_success' => true, 'data' => array('confirmation' => $outcome->id)) : $result;
              }
          }
            
		} catch(Exception $e) {
		  // The card has been declined
		  $result['error'] = $e->getMessage();
		}
		return $result;
	}
    
	
	/**
	 * Creates a new payment transaction that might require a customer authentication flow (3DSecure for example)
	 * @param Integer $amount defines the amount of the transaction in cents
	 * @param string $currency defines the currecy of the transaction
	 * @param string $metadata defines the metadata information that can be passed on to the transaction
	 * @param string $receipt_email defines the email address where the receipt should be sent
	 * @param string $description defines a description of the product beind sold
	 * @param array $transfer defines the transfer data to vendors if they  exist. keys possible: 'destination' for connected stripe account. 'amount' to define the amount the vendor will receive
	 * @return $result to report on the result of the creation
	 * @author Dory A.Azar
	 * @version 1.0
	 */
	public function createPaymentIntent($amount, $currency, $metadata = array(), $receipt_email = null, $description = '', $transfer = array() ) 
	{
		$result = array('action_success' => false, 'error' => 'Transaction could not be completed');
		$emails = isset($receipt_email)? ['receipt_email' => $receipt_email] : array();
		try {
			
			$input = array(
				'amount' => $amount,
		  		'currency' => $currency,
				// the Payment Element shows every payment method enabled in the Stripe dashboard
				'automatic_payment_methods' => ['enabled' => true],
		  		// Verify your integration in this guide by including this parameter
				'metadata' => strtolower(APP_ENV) == 'production'? $metadata : array_merge($metadata, ['integration_check' => 'accept_a_payment']),
				'description' => $description
			);
			$input = !empty($emails)? array_merge($input, $emails) : $input;
			$input = !empty($transfer)? array_merge($input, $transfer) : $input;
			$intent = $this->_stripe->paymentIntents->create($input);
			
            $result = $intent?  array('action_success' => true, 'data' => $intent) : $result;
			
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}
	
	/**
	 * Retrieve Payment Intent
	 * @param string $intentId 
	 * @return $result to report on the result of the creation
	 * @author Dory A.Azar
	 * @version 1.0
	 */
	public function retrieveIntent($intentId)
	{
		$result = array('action_success' => false, 'error' => 'Transaction could not be completed');
		try {
			$intent = null;
			if (isset($intentId)) {
				$intent = $this->_stripe->paymentIntents->retrieve(
					$intentId,
					[]
				);	
				$result = $intent?  array('action_success' => true, 'data' => $intent) : $result;
			}
	
		} catch(Exception $e) {
		 	$result['error'] = $e->getMessage();
		}
		return $result;

	}
	
	/**
	 * Creates a new integrated checkout session
	 * @param Integer $amount defines the amount of the transaction in cents
	 * @param string $currency defines the currency of the transaction
	 * @param string $quantity defines the quantity of products
	 * @param string $productData defines the product information that can be passed on to the transaction
	 * @param string $successUrl defines the url that it will redirect to when successful payment
	 * @param string $cancelUrl defines the url that it will redirect to when the payment fails
	 * @param array $paymentType the only payment methods the page offers (array('card')); null: every method on in the Stripe dashboard. Sent as allowed_payment_method_types (2.34.1)
	 * @param array $payment_intent_data merged at the top level of the Checkout Session, not under Stripe's 'payment_intent_data': it adds or replaces any session field ('line_items' to show several lines, such as a bill and a tip; 'payment_intent_data' => array('application_fee_amount' => ..., 'receipt_email' => ..., 'description' => ...) for the payment itself; 'customer' to use a saved customer)
	 * @param array $vendor. Potential array keys: 'stripe_account' for the vendor account
	 * @return $result to report on the result of the creation
	 * @author Dory A.Azar
	 * @version 1.0
	 */
	public function createCheckout($amount = 1000, $currency = 'usd', $quantity = 1, $productData = array(), $successUrl = '', $cancelUrl = '', $customerEmail = null, $locale = null, $paymentType = null, $payment_intent_data = array(), $vendor = array())
	{
		$result = array('action_success' => false, 'error' => 'Transaction could not be completed');
		$locales = isset($locale)? ['locale' => $locale] : array();
		$emails = isset($customerEmail)? ['customer_email' => $customerEmail] : array();

		try {
			
			// Initial parameters area
			// Payment methods are managed in the Stripe dashboard; $paymentType narrows them for this page. Current API
			// versions refuse payment_method_types on Checkout: it is sent as allowed_payment_method_types (2.34.1)
			$parameters = [
  				'line_items' => [[
    				'price_data' => [
      					'currency' => $currency,
      					'product_data' => $productData,
      					'unit_amount' => $amount,
    				],
    				'quantity' => $quantity,
  				]],
  				'mode' => 'payment'
			]; 

			// Append to input when needed
			$parameters = array_merge($parameters, $locales, $emails);
			if (!empty($paymentType)) { $parameters['allowed_payment_method_types'] = $paymentType; }

			// Stripe Managed Payments (on by default for new accounts) rejects products without a tax code:
			// without 'tax_code' in $productData, the session is a classic Checkout; with one, Managed Payments stays on
			if (empty($productData['tax_code']) && !isset($payment_intent_data['managed_payments'])) {
				$parameters['managed_payments'] = ['enabled' => false];
			}

			// If success URL specified, then add to parameters
			if (isset($successUrl) && trim($successUrl) != '') { $parameters = array_merge($parameters, ['success_url' => $successUrl]); }
			
			// If cancel URL specified then add to parameters
			if (isset($cancelUrl) && trim($cancelUrl) != '') { $parameters = array_merge($parameters, ['cancel_url' => $cancelUrl]); }
			
			$parameters = array_merge($parameters, $payment_intent_data);
			
			$checkout = $this->_stripe->checkout->sessions->create($parameters, $vendor);
			
			// 'url' is the Stripe-hosted payment page: redirect the customer to it (redirectToCheckout no longer exists in Stripe.js)
			$result = $checkout? array('action_success' => true, 'data' => $checkout, 'url' => $checkout->url?? null) : $result;
			
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
		
	}
	
	
	/**
	 * Retrieve Checkout Session
	 * @param string $sessionId 
	 * @return $result to report on the result of the creation
	 * @author Dory A.Azar
	 * @version 1.0
	 */
	
	
	public function retrieveCheckout($sessionId)
	{
		$result = array('action_success' => false, 'error' => 'Session could not be retrieved');
		
		try {
			
			$session = $this->_stripe->checkout->sessions->retrieve($sessionId);
			if ($session) {
				$result = array('action_success' => true, 'data' => $session);
			}
			
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}
	
	/* Create Vendor Account in Stripe
	 * This allows vendors to receive direct payouts
	 * An account needs to be created in order to onboard the vendor
	 * @param string $email. Default is 'null'
	 * @param string $type. Default is 'express'
	 * @param string $country. Country code. Default 'US'
	 * @param array $capabilities. Defines the capabilities requested for the account. Defaut is card_payment: false and transfer: true
	 * @param array $accountInformation. Default is empty. Stripe Account additional fields
	 */
	
	public function createAccount($email = null, $country = null, $type = 'express', $capabilities = array(), $accountInformation = array())
	{
		$result = array('action_success' => false, 'error' => 'Account could not be created');
		
		$cardRequired = strtolower($country) != 'us';
		$email = $email? ['email' => $email] : [];
		$country = $country? ['country' => $country] : [];
		
		try {
			$capabilities = !empty($capabilities)? $capabilities : array('card_payments' => [ 'requested' => $cardRequired,],
 								'transfers' => ['requested' => true,]);
			$input = array_merge($email, $country, array('type' => $type, 'capabilities' => $capabilities), $accountInformation);
			$account = $this->_stripe->accounts->create($input);
			$result = $account? array('action_success' => true, 'data' => $account) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		
		return $result;

	}
	
	
	/* Create Account Link for onboarding vendor
	 * An account link needs to be created to onboard a vendor
	 * @param string $accountId. Required Id of the Stripe Account
	 * @param string $refreshUrl. Required. The URL that will regenerate the onboarding in case it expired
	 * @param string $returnUrl. Required. The URL that will be redirected when process completed (even if not finalized)
	 * @param string $type. Default is 'account_onboarding'. Other possible values is 'account_update'
	 */
	
	public function createAccountLink($accountId, $refreshUrl, $returnUrl, $type = 'account_onboarding')
	{
		$result = array('action_success' => false, 'error' => 'Account Link could not be created');
		try {
			$input = array('account' => $accountId, 'refresh_url' => $refreshUrl, 'return_url' => $returnUrl, 'type' => $type);
			$account_links = $this->_stripe->accountLinks->create($input);
			$result = $account_links? array('action_success' => true, 'data' => $account_links) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
		
	}
	
	/* Create Login Link for onboarding vendor
	 * An account link needs to be created to onboard a vendor
	 * @param string $accountId. Required Id of the Stripe Account
	 */
	
	public function createLoginLink($accountId)
	{
		$result = array('action_success' => false, 'error' => 'Account Link could not be created');
		try {
			$account_links = $this->_stripe->accounts->createLoginLink($accountId);
			$result = $account_links? array('action_success' => true, 'data' => $account_links) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
		
	}
	
	/* Update a vendor account
	 * @param string $accountId. Required Id of the Stripe Account
	 * @param array $updates
	 */
	public function updateAccount($accountId, $updates)
	{
		$result = array('action_success' => false, 'error' => 'Account could not be updated');
		try {
			$account = $this->_stripe->accounts->update($accountId, $updates);
			$result = $account? array('action_success' => true, 'data' => $account) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}
	
	/* Retrieve Vendor Account
	 * @param string $accountId. Required Id of the Stripe Account
	 */
	public function retrieve($accountId)
	{
		$result = array('action_success' => false, 'error' => 'Account could not be found');
		try {
			$account = $this->_stripe->accounts->retrieve($accountId, []);
			$result = $account && !isset($account['error'])? array('action_success' => true, 'data' => $account) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}
    
	/**
	 * Sends money from the platform's Stripe balance to a connected account (Stripe Connect transfer)
	 * The platform's available balance must cover the amount, and the connected account needs the 'transfers' capability
	 * (createAccount requests it by default)
	 * @param integer $amount the amount in the smallest currency unit (cents for usd: 1250 is $12.50), like createPaymentIntent and createCheckout
	 * @param string $currency the currency of the transfer ('usd')
	 * @param string $destination the id of the connected account that receives the money ('acct_...')
	 * @param array $metadata key-value pairs kept on the transfer (an ambassador id, a month)
	 * @param string $transferGroup a string that groups the transfer with related charges or transfers
	 * @param string $description a description of the transfer
	 * @param string $idempotencyKey sent as Stripe's Idempotency-Key: a retry with the same key returns the first transfer instead of sending the money twice (a monthly run can be run again safely)
	 * @return array array('action_success' => true, 'data' => the Stripe Transfer) or array('action_success' => false, 'error' => the message)
	 */
	public function createTransfer($amount, $currency, $destination, $metadata = array(), $transferGroup = null, $description = null, $idempotencyKey = null)
	{
		$result = array('action_success' => false, 'error' => 'Transfer could not be created');
		try {
			$input = array('amount' => $amount, 'currency' => $currency, 'destination' => $destination);
			if (!empty($metadata)) { $input['metadata'] = $metadata; }
			if (isset($transferGroup) && trim($transferGroup) != '') { $input['transfer_group'] = $transferGroup; }
			if (isset($description) && trim($description) != '') { $input['description'] = $description; }
			$options = isset($idempotencyKey) && trim($idempotencyKey) != '' ? array('idempotency_key' => $idempotencyKey) : array();
			$transfer = $this->_stripe->transfers->create($input, $options);
			$result = $transfer? array('action_success' => true, 'data' => $transfer) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/**
	 * Retrieves a transfer to a connected account
	 * @param string $transferId the id of the transfer ('tr_...')
	 * @return array array('action_success' => true, 'data' => the Stripe Transfer) or array('action_success' => false, 'error' => the message)
	 */
	public function retrieveTransfer($transferId)
	{
		$result = array('action_success' => false, 'error' => 'Transfer could not be found');
		try {
			$transfer = $this->_stripe->transfers->retrieve($transferId, []);
			$result = $transfer? array('action_success' => true, 'data' => $transfer) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/**
	 * Reverses a transfer: the money comes back from the connected account to the platform's balance
	 * (the connected account's balance must still hold it)
	 * @param string $transferId the id of the transfer ('tr_...')
	 * @param integer $amount the amount to reverse in the smallest currency unit; null reverses the whole transfer
	 * @return array array('action_success' => true, 'data' => the Stripe TransferReversal) or array('action_success' => false, 'error' => the message)
	 */
	public function reverseTransfer($transferId, $amount = null)
	{
		$result = array('action_success' => false, 'error' => 'Transfer could not be reversed');
		try {
			$input = isset($amount)? array('amount' => $amount) : array();
			$reversal = $this->_stripe->transfers->createReversal($transferId, $input);
			$result = $reversal? array('action_success' => true, 'data' => $reversal) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	// ------------------------------------------------------------------ saved cards (2.34.0)

	/**
	 * Creates a Stripe customer, the one a saved card belongs to. Keep its id ('cus_...') with the person
	 * @param string $email the customer's email (Stripe's receipts), or null
	 * @param string $name the customer's name, or null
	 * @param array $metadata key-value pairs kept on the customer (your user id)
	 * @return array array('action_success' => true, 'data' => the Stripe Customer) or array('action_success' => false, 'error' => the message)
	 */
	public function createCustomer($email = null, $name = null, $metadata = array())
	{
		$result = array('action_success' => false, 'error' => 'Customer could not be created');
		try {
			$input = array();
			if (isset($email) && trim($email) != '') { $input['email'] = $email; }
			if (isset($name) && trim($name) != '') { $input['name'] = $name; }
			if (!empty($metadata)) { $input['metadata'] = $metadata; }
			$customer = $this->_stripe->customers->create($input);
			$result = $customer? array('action_success' => true, 'data' => $customer) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/**
	 * A Stripe-hosted page where a customer saves a card without paying (Checkout in setup mode). Once they are back,
	 * retrieveCheckout($id) gives the session; savedCard($session) gives the card saved and its label
	 * @param string $customerId the customer the card is saved for ('cus_...', createCustomer)
	 * @param string $successUrl where Stripe sends them once saved; put {CHECKOUT_SESSION_ID} in it to know the session
	 * @param string $cancelUrl where Stripe's back arrow goes
	 * @param string $currency the currency the card will be charged in ('usd'): Stripe shows the methods that take it
	 * @param string $locale Stripe's language ('en', 'fr', 'auto'), or null
	 * @param array $metadata key-value pairs kept on the session and its SetupIntent
	 * @param array $paymentTypes the kinds it may save (array('card'): cards, Apple Pay and Google Pay included); null: every method on in the Stripe dashboard (bank debits too, which take days to settle)
	 * @return array array('action_success' => true, 'data' => the Checkout Session, 'url' => the page) or array('action_success' => false, 'error' => the message)
	 */
	public function createSetupCheckout($customerId, $successUrl, $cancelUrl, $currency = 'usd', $locale = null, $metadata = array(), $paymentTypes = null)
	{
		$result = array('action_success' => false, 'error' => 'Session could not be created');
		try {
			$parameters = array('mode' => 'setup', 'customer' => $customerId, 'currency' => $currency,
				'success_url' => $successUrl, 'cancel_url' => $cancelUrl);
			if (isset($locale)) { $parameters['locale'] = $locale; }
			if (!empty($metadata)) { $parameters['metadata'] = $metadata; $parameters['setup_intent_data'] = array('metadata' => $metadata); }
			if (!empty($paymentTypes)) { $parameters['allowed_payment_method_types'] = $paymentTypes; }   // current API versions reject payment_method_types here
			$checkout = $this->_stripe->checkout->sessions->create($parameters);
			$result = $checkout? array('action_success' => true, 'data' => $checkout, 'url' => $checkout->url ?? null) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/**
	 * The card a setup Checkout session saved: its payment method id and a label to show ("Visa •••• 4242")
	 * @param object|string $session the session (retrieveCheckout's data) or its id ('cs_...')
	 * @return array array('action_success' => true, 'data' => array('payment_method' => 'pm_...', 'customer' => 'cus_...', 'label' => ..., 'brand' => ..., 'last4' => ..., 'expires' => 'MM/YY')) or array('action_success' => false, 'error' => the message)
	 */
	public function savedCard($session)
	{
		$result = array('action_success' => false, 'error' => 'No card was saved');
		try {
			if (is_string($session)) {
				$session = $this->_stripe->checkout->sessions->retrieve($session);
			}
			if (!$session || ($session->mode ?? '') !== 'setup' || ($session->status ?? '') !== 'complete' || empty($session->setup_intent)) {
				return $result;
			}
			$intentId = is_string($session->setup_intent) ? $session->setup_intent : $session->setup_intent->id;
			$intent = $this->_stripe->setupIntents->retrieve($intentId, array());
			if (($intent->status ?? '') !== 'succeeded' || empty($intent->payment_method)) {
				return $result;
			}
			$methodId = is_string($intent->payment_method) ? $intent->payment_method : $intent->payment_method->id;
			$method = $this->_stripe->paymentMethods->retrieve($methodId, array());
			$result = array('action_success' => true, 'data' => array_merge(array('payment_method' => $methodId,
				'customer' => is_string($session->customer) ? $session->customer : ($session->customer->id ?? null)), self::cardLabel($method)));
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/**
	 * Charges a saved card without the customer on the page (off session): a meal after it is eaten, a subscription
	 * renewed. Their bank may still ask the cardholder to confirm it (3-D Secure): then the result has
	 * 'requires_action' => true and the payment must be made with the customer present (a Checkout page).
	 * @param integer $amount the amount in the smallest currency unit (cents)
	 * @param string $currency the currency ('usd')
	 * @param string $customerId the customer ('cus_...')
	 * @param string $paymentMethodId the saved card ('pm_...', savedCard)
	 * @param array $metadata key-value pairs kept on the payment
	 * @param string $description a description of the payment
	 * @param array $transfer merged into the PaymentIntent as is: for a marketplace (Stripe Connect) 'application_fee_amount' and 'transfer_data' => array('destination' => 'acct_...'); any other field of the PaymentIntent too, such as 'receipt_email' (Stripe emails its receipt there, in live mode)
	 * @param string $idempotencyKey sent as Stripe's Idempotency-Key: the same key never charges twice
	 * @return array array('action_success' => true, 'data' => the PaymentIntent) or array('action_success' => false, 'error' => the message, 'code' => Stripe's code, 'requires_action' => bool, 'data' => the PaymentIntent when Stripe made one)
	 */
	public function chargeSavedCard($amount, $currency, $customerId, $paymentMethodId, $metadata = array(), $description = '', $transfer = array(), $idempotencyKey = null)
	{
		$result = array('action_success' => false, 'error' => 'Transaction could not be completed', 'code' => null, 'requires_action' => false);
		try {
			$input = array('amount' => $amount, 'currency' => $currency, 'customer' => $customerId, 'payment_method' => $paymentMethodId,
				'off_session' => true, 'confirm' => true);
			if (!empty($metadata)) { $input['metadata'] = $metadata; }
			if (isset($description) && trim($description) != '') { $input['description'] = $description; }
			$input = !empty($transfer)? array_merge($input, $transfer) : $input;
			$options = isset($idempotencyKey) && trim($idempotencyKey) != '' ? array('idempotency_key' => $idempotencyKey) : array();
			$intent = $this->_stripe->paymentIntents->create($input, $options);
			if ($intent && ($intent->status ?? '') === 'succeeded') {
				return array('action_success' => true, 'data' => $intent);
			}
			$result['data'] = $intent;
			$result['requires_action'] = $intent && in_array($intent->status ?? '', array('requires_action', 'requires_payment_method'), true);
			$result['error'] = 'The payment needs the customer: ' . ($intent->status ?? 'unknown');
		} catch(Exception $e) {
			// Stripe's CardException: declined, or authentication_required (the bank wants the cardholder)
			$result['error'] = $e->getMessage();
			$result['code'] = method_exists($e, 'getStripeCode') ? $e->getStripeCode() : null;
			$error = method_exists($e, 'getError') ? $e->getError() : null;
			if ($error && !empty($error->payment_intent)) { $result['data'] = $error->payment_intent; }
			$result['requires_action'] = $result['code'] === 'authentication_required';
		}
		return $result;
	}

	/**
	 * Removes a saved card from its customer: it can never be charged again
	 * @param string $paymentMethodId the saved card ('pm_...')
	 * @return array array('action_success' => true, 'data' => the PaymentMethod) or array('action_success' => false, 'error' => the message)
	 */
	public function removeSavedCard($paymentMethodId)
	{
		$result = array('action_success' => false, 'error' => 'Card could not be removed');
		try {
			$method = $this->_stripe->paymentMethods->detach($paymentMethodId, array());
			$result = $method? array('action_success' => true, 'data' => $method) : $result;
		} catch(Exception $e) {
			$result['error'] = $e->getMessage();
		}
		return $result;
	}

	/** A payment method as people read it: "Visa •••• 4242", or its type ("Link") when it is not a card */
	private static function cardLabel($method)
	{
		$card = $method->card ?? null;
		if ($card) {
			$brand = (string) ($card->brand ?? 'card');
			$names = array('amex' => 'American Express', 'diners' => 'Diners Club', 'mastercard' => 'Mastercard', 'unionpay' => 'UnionPay', 'jcb' => 'JCB', 'visa' => 'Visa', 'discover' => 'Discover', 'cartes_bancaires' => 'Cartes Bancaires');
			$name = $names[$brand] ?? ucfirst($brand);
			$month = (int) ($card->exp_month ?? 0);
			$year = (int) ($card->exp_year ?? 0);
			return array('label' => $name . ' •••• ' . ($card->last4 ?? ''), 'brand' => $brand, 'last4' => (string) ($card->last4 ?? ''),
				'expires' => $month && $year ? sprintf('%02d/%02d', $month, $year % 100) : null);
		}
		$type = (string) ($method->type ?? 'card');
		return array('label' => ucwords(str_replace('_', ' ', $type)), 'brand' => $type, 'last4' => '', 'expires' => null);
	}

    private function createStripeToken($card)
    {
        return $this->_stripe->tokens->create($card);
    }

	/**
	 * Accessor that returns the public key
	 */

	public function getPublicKey() {
		return $this->_public_key;

	}

}