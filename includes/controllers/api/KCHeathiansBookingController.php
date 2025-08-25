<?php

namespace Includes\Controllers\Api;

use Includes\baseClasses\KCAppModel;
use Includes\baseClasses\KCBase;
use Includes\model\KCReviewModel;
use Includes\model\KCHealthiansBookingsModel;
use WP_Error;
use WP_REST_Response;
use WP_REST_Server;
use DateTime;
use WP_User;


class KCHeathiansBookingController extends KCBase
{

    public $module = 'heathians';
    public $tableName;
    public $nameSpace;
    public $healthiansBaseUrl;

    private $requestParam;

    public function __construct()
    {
        global $wpdb;
        $this->nameSpace = KIVICARE_API_NAMESPACE;
        $this->healthiansBaseUrl = $this->getHealthiansBaseUrl();

        $this->tableName = $wpdb->prefix . "kc_patient_healthians_bookings";

        add_action('rest_api_init', function () {
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_bookings', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'get_healthians_bookings'],
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/delete', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'healthians_booking_delete'],
                'permission_callback' => '__return_true',
                'args'                => array(
                    'booking_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'absint',
                    ),
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_partner_products', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'handlePartnerProductsRequest'],
                'args'                => array(
                    'zipcode'   => array(
                        'required'    => true,
                        'type'        => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/check_availability', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'checkAvailability'],
                'args'                => array(
                    'date'   => array(
                        'required'    => true,
                        'type'        => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'postal_code'      => array(
                        'required'    => true,
                        'type'        => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'zone_id'      => array(
                        'required'    => false,
                        'type'        => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/create_booking', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'createBooking']
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/reschedule_booking', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'rescheduleBooking']
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_booking_status', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'getBookingStatus'],
                'args'                => array(
                    'booking_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
                
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_customer_report', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'getCustomerReport'],
                'args'                => array(
                    'booking_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
                
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/prescribe_to_patient', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'prescribeToPatient']
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/lab_prescription_delete', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'labPrescriptionDelete'],
                'args'                => array(
                    'id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/lab_prescription_list', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'labPrescriptionList'],
                'args'                => array(
                    'encounter_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/addon_booking', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'addOnBooking'],
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/add_to_healthians_cart', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'addToHealthiansCart'],
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_healthians_cart', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'getHealthiansCart'],
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/delete_from_healthians_cart', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'deleteFromHealthiansCart'],
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/save_patient_address', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'kcSavePatientAddress'],
                'args'                => array(
                    'patient_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/delete_patient_address', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'kcDeletePatientAddress'],
                'args'                => array(
                    'id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_patient_address', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'kcGetPatientAddress'],
                'args'                => array(
                    'patient_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/set_default_address', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'kcsetDefaultPatientAddress'],
                'args'                => array(
                    'id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    ),
                    'patient_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
            register_rest_route($this->nameSpace . '/api/v1/' . $this->module, '/get_default_address', array(
                'methods'             => WP_REST_Server::ALLMETHODS,
                'callback'            => [$this, 'kcgetDefaultPatientAddress'],
                'args'                => array(
                    'patient_id'   => array(
                        'required'    => true,
                        'type'        => 'int',
                        'sanitize_callback' => 'sanitize_text_field',
                    )
                ),
            ));
        });
    }

    public function getHealthiansBaseUrl()
    {
        $default_healthians_base_url = 'https://int19870.healthians.com/api/miror/';

        try {
            $healthians_api_config = get_option(KIVI_CARE_PREFIX . 'healthians_api_config');

            if ($healthians_api_config) {
                $healthians_api_config = json_decode($healthians_api_config);

                if (isset($healthians_api_config->healthians_base_url) && !empty($healthians_api_config->healthians_base_url)) {
                    return $healthians_api_config->healthians_base_url;
                }
            }
            return $default_healthians_base_url;

        } catch (Exception $e) {
            error_log('Error fetching Healthians base URL: ' . $e->getMessage());
            return $default_healthians_base_url;
        }
    }

    public function addOnBooking($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        $rules = [
			'order_id'               => 'required',
			'patient_id'             => 'required',
			'payment_mode'           => 'required',
			'price'                  => 'required',
			'products'               => 'required',
		];

		$message = [
            'order_id'               => 'Appointment time is required',
			'patient_id'             => 'patient is required',
			'payment_mode'           => 'payment mode is required',
			'price'                  => 'price is required',
			'products'               => 'product is required',
		];

        $validation = kcaValidateRequest($rules, $parameters, $message);

		if (count($validation)) {
			return comman_message_response($validation[0], 400);
		}

        $products = $parameters['products'];

        if(!empty($products)){
            if (! $this->checkMissingValues($products)) {
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Product is not proper.', 'kivicare-api'),
                ]);
            }
        }else{
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('Product is required', 'kivicare-api'),
            ]);
        }

        $booking_id = $parameters['order_id'];
        $payment_mode = $parameters['payment_mode'];
        $discounted_price = $parameters['price'];
        
        $deal_id = $parameters['deal_id'];
        $addon_discounted_price = $parameters['price'];

        $patient_id = 0;
        if ($this->getLoginUserRole() === $this->getPatientRole()) {
            $patient_id = get_current_user_id();
        }
        $user_role = get_userdata($patient_id);
        $patient_user_meta = json_decode(get_user_meta($patient_id, 'basic_data', true));
        $customer_id = $user_role->data->user_login;
        $customer_name = $user_role->data->display_name;
        $dobDateTime = new DateTime($patient_user_meta->dob);
        $currentDate = new DateTime();
        $age = (int)$dobDateTime->diff($currentDate)->y;
        $gender = strtoupper(substr($patient_user_meta->gender, 0, 1));

        $original_date = $original_time = "";
        $healthians_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
        $sql = "SELECT * FROM {$healthians_bookings} WHERE booking_id = {$booking_id}";
        $original_booking = $wpdb->get_row($sql);
        if($original_booking){
            $datetime = new DateTime($original_booking->booking_date_time);
            $original_date = $datetime->format('Y-m-d');
            $original_time = $datetime->format('H:i:s');
        }

        $addon_order_type = 'prepaid';

        $testNames = array_column($products, 'test_name');
        $test_name = implode(', ', $testNames);

        $existingBookingValidation = $this->existingBookingValidation($booking_id, $products);

        if($existingBookingValidation['status']){
            wp_send_json([
                'status'  => false,
                'message' => $existingBookingValidation['data'] . esc_html__(' already booked', 'kivicare-api')
            ]);
            return;
        }

        $package = [];

        foreach ($products as $product) {
            $package[] = [
                'deal_id' => [
                    $product['deal_id']
                ]
            ];
        }

        $payment_data = [
            'payment_mode' => $payment_mode,
            'payment_amount' => $discounted_price,
            'payment_status' => 'unpaid'
        ];

        $data = 
            array(
                "order_id" => $booking_id,
                "customer" => array(
                    array(
                        "customer_id" => $customer_id,
                        "customer_name" => $customer_name,
                        "customer_age" => $age,
                        "customer_gender" => $gender,
                    )
                ),
                "package" => $package,
                "vendor_billing_user_id" => $customer_id,
                "addon_discounted_price" => $addon_discounted_price,
                "addon_order_type" => $addon_order_type
            );
        
        $postFields = json_encode($data,JSON_PRETTY_PRINT);

        $access_token = get_user_meta($patient_id, 'access_token', true);
        $refresh_token = get_user_meta($patient_id, 'refresh_token', true);
        
        // Check if we have an access token, if not get one
        if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        }

        $checksum = $this->kcGenerateCustomerHash($data);

        $data1 = [
            'booking_id' => $booking_id,
            'booking_type' => 'healthians_addon',
            'patient_id' => $patient_id,
            'test_name' => $test_name,
            'price' => $discounted_price,
            'appointment_start_date' => $original_date,
            'appointment_start_time' => $original_time,
            'postFields' => $postFields,
            'checksum' => $checksum,
            'payment_mode' => $payment_mode
        ];

        // create addon booking
        $result = $this->addOnBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name, $original_booking);
                
        $response = $result['response'];
        $responseArray = json_decode($response, true);
        
        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();
        
            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->addOnBookingAPI($new_access_token, $postFields, $checksum, $patient_id, $test_name, $original_booking);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }

        if($responseArray['status'] && ($responseArray['code'] == 200) && ($responseArray['message'] == 'Addon is not allowed on cancelled or rescheduled bookings')){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message'],
                'code'    => 200
            ]);
        }else if($responseArray['status'] && ($responseArray['code'] == 200) && ($responseArray['message'] == 'Product already exist for this customer.')){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message'],
                'code'    => 200
            ]);
        }else if($responseArray['status'] && ($responseArray['code'] == 200) && ($responseArray['message'] == 'Booking is successfully upgraded.')){
            $this->UpdateExistingBooking($booking_id, $products, $payment_data);

            switch($payment_mode){
                case 'paymentWoocommerce':
                    $woocommerce_response  = kcWoocommerceRedirect($booking_id, $data1);
                    if(isset($woocommerce_response['status']) && $woocommerce_response['status']) {
                        if(!empty($woocommerce_response['woocommerce_cart_data'])) {
                            wp_send_json($woocommerce_response);
                        }
                    }
                    break;
                case 'paymentRazorpay':
                    $request_data['appointment_id'] = $booking_id;
                    $request_data['page'] = 'dashboard';
                    $request_data['booking_type'] = 'healthians_package';
                    $request_data['price'] = $discounted_price;
                    $request_data['test_name'] = $test_name;
    
                    $razorpay_response = apply_filters('kivicare_create_razorpay_order',$request_data);
                    if(is_array($razorpay_response) && array_key_exists('checkout_detail',$razorpay_response) && !empty($razorpay_response['status'])){
                        $razorpay_response['appointment_id'] = $booking_id;
                        $razorpay_response['data'] = $request_data;
                        wp_send_json($razorpay_response);
                    }else{
                        wp_send_json(['status' => false,
                            'message' => esc_html__('Failed to create razorpay payment link','kivicare-api'),
                            'error_message' => is_array($razorpay_response) && !empty($razorpay_response['message']) ? $razorpay_response['message'] : '']);
                    }
                    break;
                case 'paymentOffline':
                    wp_send_json([
                        'status'  => true,
                        'message' => esc_html__('Order Created', 'kivicare-api'),
                        'data'    => $responseArray,
                    ]);
                    break;
            }
        }

    }

    public function UpdateExistingBooking($booking_id, $products, $payment_data)
    {
        $payment_mode = $payment_data['payment_mode'];
        $due_amount = $payment_data['payment_amount'];

        global $wpdb;
        $table_name = $wpdb->prefix . 'kc_patient_healthians_bookings';

        $query = $wpdb->prepare(
            "SELECT * FROM $table_name WHERE booking_id = %s",
            $booking_id
        );

        // Execute the query
        $existing_booking = $wpdb->get_row($query);

        // Update payment amount
        $new_amount = (float)$existing_booking->payment_amount + (float)$due_amount;

        // Update test names
        $existing_test_name = $existing_booking->test_name;
        $newTestNames = array_column($products, 'test_name');
        $new_test_name = implode(', ', $newTestNames);

        $existing_test_names_array = explode(', ', $existing_test_name);
        $new_test_names_array = explode(', ', $new_test_name);

        $merged_test_names_array = array_merge($existing_test_names_array, $new_test_names_array);
        $unique_test_names_array = array_unique($merged_test_names_array);
        $unique_test_names = implode(', ', $unique_test_names_array);

        // Prepare the data to update
        $temp = [
            'payment_amount' => $new_amount,
            'due_amount'     => $due_amount,
            'payment_status' => 'unpaid',
            'payment_mode'   => $payment_mode,
            'test_name'      => $unique_test_names,
            'order_id'       => ''
        ];

        // Update the booking
        $wpdb->update($table_name, $temp, ['booking_id' => (int)$booking_id]);
    }

    public function existingBookingValidation($booking_id, $products)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'kc_patient_healthians_bookings';
        $existing_test_names = array();
        $booking_exists = false;

        $query = $wpdb->prepare(
            "SELECT test_name FROM $table_name WHERE booking_id = %s",
            $booking_id,
        );

        // Execute the query
        $existing_test_name = $wpdb->get_var($query);

        $testNames = array_column($products, 'test_name');

        $existing_test_names = array();

        foreach ($testNames as $testName) {
            if (strpos($existing_test_name, $testName) !== false) {
                $existing_test_names[] = $testName;
            }
        }
        
        if (!empty($existing_test_names)) {
            $existing_tests = implode(', ', $existing_test_names);

            return [
                'status'  => true,
                'data'    => $existing_tests,
            ];
        } else {
            return [
                'status'  => false,
            ];
        }
    }

    public function checkMissingValues($products)
    {
        $expectedKeys = ['test_name', 'product_type', 'product_type_id', 'deal_id'];

        foreach ($products as $product) {
            foreach ($expectedKeys as $key) {
                if (!isset($product[$key]) || empty($product[$key])) {
                    return false;
                }
            }
        }

        return true;
    }

    public function addOnBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name, $original_booking)
    {
        $endpoint = 'addOnBooking_v1';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>$postFields,
            CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'X-Checksum: ' . $checksum,
            'Authorization: Bearer ' . $access_token
            ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        $response_json = json_decode($response);
        

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function get_healthians_bookings($request)
    {
        global $wpdb;
        $this->requestParam = $request->get_params();
        
        $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
        $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
		$users_table              = $wpdb->base_prefix . 'users';
        //$data = $this->kcaCheckAuthenticateUser($request);
        $patient_user_condition = $doctor_user_condition = $clinic_condition = $search_condition = $paginationCondition = '';
        $orderByCondition = " ORDER BY {$patient_package_bookings}.id DESC ";

        if (!is_user_logged_in()) {
            return comman_message_response(__("User not logged in", 'kivicare-api'), 200);
        }else{
            $login_id = get_current_user_id();

            $user_id = get_current_user_id();
            $userObj = new WP_User($user_id);

            $kc_user_roles =	array_intersect(array_merge(
                ['administrator'],
                $this->KCGetRoles()
            ), $userObj->roles);
            $role = array_shift($kc_user_roles);
            $user_role = (!empty($role) ? $role  : '');

            if(($user_role === 'patient') || ($user_role === 'kiviCare_patient')){
                $temp['customer_id'] = $user_id;
                $patient_user_condition =  " AND {$patient_package_bookings}.customer_id = {$login_id}" ;
            }else if($user_role === 'administrator'){
                $temp['customer_id'] = -1;
            }else{
                return comman_message_response(__("User role not allowed", 'kivicare-api'), 200);
            }
            
            $result = (new KCHealthiansBookingsModel())->healthians_bookings_get($temp);
    
            $common_query = " FROM  {$patient_package_bookings}
                   LEFT JOIN {$users_table} patients
                          ON {$patient_package_bookings}.customer_id = patients.id
                WHERE 0 = 0  {$patient_user_condition} {$search_condition} ";
    
            $output_array = $wpdb->get_results( "SELECT {$patient_package_bookings}.*,
                   patients.display_name AS patient_name 
                  {$common_query} {$orderByCondition} {$paginationCondition} " );
    
    
            $total_amount = 0;
            $date_format =  kivicareConvertMomentFormatToPhp(get_option(KIVI_CARE_PREFIX . 'date_format',"D-MM-YYYY"));
    
            if (!empty($output_array)) {
                $mapped_output = array_map(function ($item) use($date_format, &$total_amount) {
                    $item->checkout_url = '';
                    $item->id = (int)$item->id;
                    $item->patient_id = (int)$item->customer_id;
                    $item->payment_amount = $item->payment_amount;
                    $item->payment_status = $item->payment_status;
                    $item->patient_name =  get_user_by('id', $item->customer_id)->display_name;
                    $item->booking_date_time = kc_wp_date($date_format, strtotime($item->booking_date_time));
                    $item->created_at = kc_wp_date($date_format, strtotime($item->created_at));
                    $item->updated_at = kc_wp_date($date_format, strtotime($item->updated_at));
        
                    if( $item->payment_status === 'unpaid' && !empty($item->order_id) ){
                        $order = wc_get_order($item->order_id);
                        if ($order) {
                            // Get the checkout URL
                            $checkout_url = wc_get_checkout_url();
                        
                            // For example, if you want to pass the order key and order ID
                            $order_key = $order->get_order_key();
                            $checkout_url = add_query_arg(array(
                                'order-pay' => $item->order_id,
                                'key' => $order_key
                            ), $checkout_url);
        
                            $item->checkout_url = $checkout_url;
                        }
                    }else if($item->payment_status === 'paid'){
                        // $total_amount += $item->payment_amount;
                        $total_amount += (float)$item->payment_amount;
                    }
        
                    // Add the payment amount to the total amount
                    //$total_amount += (float)$item->payment_amount;
        
                    return $item;
                }, $output_array);
                
                // Add the total amount to the output array
                $result = array(
                    'bookings' => $mapped_output,
                    'total_amount' => $total_amount
                );
                return comman_custom_response(array("data" => $result), 200);
            }else{
                return comman_message_response(__("No Bookings Found", 'kivicare-api'), 200);
            }
        }
    }

    public function labPrescriptionList($request)
    {
        global $wpdb;
        $request_data = $request->get_params();

		if ( ! isset( $request_data['encounter_id'] ) ) {
			wp_send_json( [
				'status'  => false,
				'message' => esc_html__('Encounter not found', 'kc-lang'),
				'data'    => []
			] );
		}

		$encounter_id        = (int)$request_data['encounter_id'];
		$prescribed_lab_test = $wpdb->prefix . 'kc_prescribed_lab_test';
        
		$query = "SELECT * FROM {$prescribed_lab_test} WHERE encounter_id = {$encounter_id}";

		$prescriptions = collect( $wpdb->get_results( $query, OBJECT ) )->map( function ( $data ) {
			$data->name = [
				'id'    => $data->test_name,
				'label' => $data->test_name
			];
            
            $data->booking_status = 'Pending';
            if($data->status === '0'){
                $data->booking_status = 'Pending';
            }else if($data->status === '1'){
                $data->booking_status = 'Booked';
            }
			return $data;
		} );
        
		$total_rows = count( $prescriptions );

		if ( ! count( $prescriptions ) ) {
			wp_send_json( [
				'status'  => false,
				'message' => esc_html__('No lab prescription found', 'kc-lang'),
				'data'    => [],
			] );
		}

		wp_send_json( [
			'status'     => true,
			'message'    => esc_html__('Lab prescription records', 'kc-lang'),
			'data'       => $prescriptions,
			'total_rows' => $total_rows
		] );
    }

    public function labPrescriptionDelete($request)
    {
        global $wpdb;
		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $request_data = $request->get_params();
        $prescribed_lab_test = $wpdb->prefix . 'kc_prescribed_lab_test';

        try {

			$id = (int)$request_data['id'];

            $results = $wpdb->delete(
                $prescribed_lab_test,
                array(
                    'ID' => $id,
                ),
                array(
                    '%d',
                )
            );

			if ( $results ) {
				wp_send_json( [
					'status'  => true,
					'message' => esc_html__('Lab prescription has been deleted successfully', 'kivicare-api'),
				] );
			} else {
                wp_send_json( [
					'status'  => true,
					'message' => esc_html__('Failed to delete lab prescription', 'kivicare-api'),
				] );
			}

		} catch ( Exception $e ) {

			wp_send_json( [
				'status'  => false,
				'message' => esc_html__('Failed to delete lab prescription', 'kivicare-api')
			] );
		}
    }

    public function prescribeToPatient($request)
    {
        global $wpdb;
		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $requestData = $request->get_params();

        $rules = [
			'test_name'       => 'required',
			'city_name'       => 'required',
			'city_id'         => 'required',
			'price'           => 'required',
			'mrp'             => 'required',
			'product_type'    => 'required',
			'product_type_id' => 'required',
			'deal_id'         => 'required',
		];

		$message = [
            'test_name'       => 'test name is required',
			'city_name'       => 'city name is required',
			'city_id'         => 'city id is required',
			'price'           => 'price is required',
			'mrp'             => 'mrp is required',
			'product_type'    => 'product type is required',
			'product_type_id' => 'product type id is required',
			'deal_id'         => 'deal id is required',
		];

		$validation = kcaValidateRequest($rules, $requestData['pkg'], $message);

		if (count($validation)) {
			return comman_message_response($validation[0], 400);
		}

        $rules1 = [
			'encounter_id'    => 'required'
		];

		$message1 = [
			'encounter_id'    => 'encounter id is required'
		];

		$validation1 = kcaValidateRequest($rules1, $requestData, $message1);

		if (count($validation1)) {
			return comman_message_response($validation1[0], 400);
		}

        $prescribed_lab_test = $wpdb->prefix . 'kc_prescribed_lab_test';
        $encounter_table = $wpdb->prefix . 'kc_patient_encounters';

        $pkg = $requestData['pkg'];
        $encounter_id = $requestData['encounter_id'];
        $test_name = $pkg['test_name'];
        $deal_id = $pkg['deal_id'];
        $product_type = $pkg['product_type'];
        $product_type_id = $pkg['product_type_id'];
        $city_id = $pkg['city_id'];
        $price = $pkg['price'];

        $patient_id = $wpdb->get_var("SELECT patient_id FROM {$encounter_table} WHERE id = {$encounter_id}");

        if($patient_id){

            if(isset($requestData['prescriptionData']['id'])){
                $lab_test_id = $requestData['prescriptionData']['id'];

                $wpdb->update($prescribed_lab_test,
                        [
                            'product_type'      => $product_type,
                            'product_type_id'   => $product_type_id,
                            'test_name'         => $test_name,
                            'deal_id'           => $deal_id,
                            'price'             => $price,
                            'added_by'          => get_current_user_id(),
                            'updated_at'        => current_time('Y-m-d H:i:s'),
                        ],
                        ['id' => $lab_test_id]);

                wp_send_json([
                    'status'  => true,
                    'message' => esc_html__('Prescriptopm updated successfully', 'kivicare-api'),
                ]);
                
            }else{
                $temp = [
                    'encounter_id'      => $encounter_id,
                    'customer_id'       => $patient_id,
                    'product_type'      => $product_type,
                    'product_type_id'   => $product_type_id,
                    'test_name'         => $test_name,
                    'deal_id'           => $deal_id,
                    'price'             => $price,
                    'added_by'          => get_current_user_id(),
                    'status'            => 0,
                    'updated_at'        => current_time('Y-m-d H:i:s'),
                    'created_at'        => current_time('Y-m-d H:i:s')
                ];
    
                $insert_id = $wpdb->insert(
                    $prescribed_lab_test,
                    $temp
                );
    
                if($insert_id){
                    wp_send_json([
                        'status'  => true,
                        'message' => esc_html__('Prescriptopm added successfully', 'kivicare-api'),
                    ]);
                }else{
                    wp_send_json([
                        'status'  => false,
                        'message' => esc_html__('Failed', 'kivicare-api'),
                    ]);
                }
            }
        }else{
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('Encounter not found', 'kivicare-api'),
            ]);
        }
    }

    public function getCustomerReport($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
        $booking_id = $parameters['booking_id'];
        $patient_id = $wpdb->get_var("SELECT customer_id FROM {$patient_package_bookings} WHERE booking_id = {$booking_id}");

        if(empty($patient_id)){
            wp_send_json( [
                'status'     => false,
                'message' => esc_html__('booking id is not proper', 'kivicare-api'),
            ] );
        }else{
            $user_role = get_userdata($patient_id);
    
            $patient_user_meta = json_decode(get_user_meta($patient_id, 'basic_data', true));
            $customer_id = $user_role->data->user_login;
    
            // Get the current access token and refresh token
            $access_token = get_user_meta($patient_id, 'access_token', true);
            $refresh_token = get_user_meta($patient_id, 'refresh_token', true);
            
            // Check if we have an access token, if not get one
            if (empty($access_token)) {
                $access_token = $this->kcGetAccessToken();
            }
    
            $data = [
                "booking_id"=>$booking_id,
                "customer_id"=>$customer_id,
            ];
    
            // get report
            $result = $this->getCustomerReportAPI($access_token, $data);
    
            $response = $result['response'];
    
            $responseArray = json_decode($response, true);
    
            // Check if the token has expired
            if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
                // Fetch a new access token
                $new_access_token = $this->kcGetAccessToken();
    
                if ($new_access_token !== false) {
                    update_user_meta($patient_id, 'access_token', $new_access_token);
                    // Retry fetching partner products with the new token
                    $result = $this->getCustomerReportAPI($new_access_token, $data);
                    $response = $result['response'];
                    $responseArray = json_decode($response, true);
                } else {
                    // Handle the case where fetching a new access token fails
                    wp_send_json([
                        'status'  => false,
                        'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                    ]);
                }
            }
            else{
                wp_send_json($responseArray);
            }
        }
    }

    public function getCustomerReportAPI($access_token, $requestData)
    {
        $endpoint = 'getCustomerReport_v2';
        $url = $this->healthiansBaseUrl . $endpoint;
        $data = array("booking_id"=> $requestData['booking_id'], "vendor_billing_user_id"=> $requestData['customer_id'], "vendor_customer_id"=> $requestData['customer_id'] );
        $postFields = json_encode($data,JSON_PRETTY_PRINT);

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>$postFields,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer '. $access_token
        ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function getBookingStatus($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        if ($this->getLoginUserRole() === $this->getPatientRole()) {
            $patient_id = $data['user_id'];
        }

        $user_role = get_userdata($patient_id);

        // Get the current access token and refresh token
        $access_token = get_user_meta($patient_id, 'access_token', true);
        $refresh_token = get_user_meta($patient_id, 'refresh_token', true);
        
        // Check if we have an access token, if not get one
        if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        }

        // create booking
        $result = $this->getBookingStatusAPI($access_token, $parameters);

        $response = $result['response'];

        $responseArray = json_decode($response, true);

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->getBookingStatusAPI($new_access_token, $parameters);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }
        else{
            wp_send_json($responseArray);
        }

    }

    public function getBookingStatusAPI($access_token, $requestData){
        $endpoint = 'getBookingStatus';
        $url = $this->healthiansBaseUrl . $endpoint;
        $data = array("booking_id"=> $requestData['booking_id']);
        $postFields = json_encode($data,JSON_PRETTY_PRINT);

        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>$postFields,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'Authorization: Bearer '. $access_token
        ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        // $decoded_response = json_decode($response, true);

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function rescheduleBooking($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        if ($this->getLoginUserRole() === $this->getPatientRole()) {
            $patient_id = $data['user_id'];
        }

        $rules = [
			'appointment_start_time' => 'required',
			'stm_id'                 => 'required',
			'state_id'               => 'required',
			'city_id'                => 'required',
			'booking_id'             => 'required',
			'date'                   => 'required',
			'postal_code'            => 'required',
			'zone_id'                => 'required',
			'reschedule_reason'      => 'required'
		];

		$message = [
            'appointment_start_time' => 'Appointment time is required',
			'stm_id'                 => 'slot is required',
			'state_id'               => 'state is required',
			'city_id'                => 'city id is required',
			'booking_id'             => 'booking id id is required',
			'date'                   => 'date is required',
			'postal_code'            => 'postal code is required',
			'zone_id'                => 'zone is required',
			'reschedule_reason'      => 'reschedule reason is required'
		];

		$validation = kcaValidateRequest($rules, $parameters, $message);

		if (count($validation)) {
			return comman_message_response($validation[0], 400);
		}

        // Get the current access token and refresh token
        $access_token = get_user_meta($patient_id, 'access_token', true);
        $refresh_token = get_user_meta($patient_id, 'refresh_token', true);
        
        // Check if we have an access token, if not get one
        if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        }
        
        // create booking
        $result = $this->rescheduleBookingByCustomerAPI($access_token, $parameters, $patient_id);

        $response = $result['response'];
        $responseArray = json_decode($response, true);

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->rescheduleBookingByCustomerAPI($new_access_token, $parameters, $patient_id);
                // $response = $result['response'];
                $responseArray = json_decode($response, true);
                wp_send_json($responseArray);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }else{
            wp_send_json($responseArray);
        }

    }

    public function rescheduleBookingByCustomerAPI($access_token, $requestData, $patient_id)
    {
        $endpoint = 'rescheduleBookingByCustomer_v1';
        $url = $this->healthiansBaseUrl . $endpoint;
        $user_role = get_userdata($patient_id);
        $patient_user_meta = json_decode(get_user_meta($patient_id, 'basic_data', true));
        $customer_id = $user_role->data->user_login;

        $booking_id = $requestData['booking_id'];
        $slot_id = $requestData['stm_id'];
        $reschedule_reason = $requestData['reschedule_reason'];
        // $reschedule_reason = 'Customer did not maintain fasting';

        $data = 
            array(
                "booking_id" => $booking_id,
                "slot" => array(
                    "slot_id" => $slot_id
                ),
                "customers" => array(
                    array(
                        "vendor_customer_id" => $customer_id,
                    )
                ),
                "reschedule_reason" => $reschedule_reason
            );

        $postFields = json_encode($data,JSON_PRETTY_PRINT);
        // $postFields = json_encode($data,JSON_PRETTY_PRINT);
        
        $checksum = $this->kcGenerateCustomerHash($data);
        
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'X-Checksum: ' . $checksum,
                'Authorization: Bearer '. $access_token
            ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function createBooking($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        $rules = [
			'appointment_start_time' => 'required',
			'stm_id'                 => 'required',
			'state_id'               => 'required',
			'city_id'                => 'required',
			'payment_mode'           => 'required',
			'patient_id'             => 'required',
			'date'                   => 'required',
			'postal_code'            => 'required',
			'zone_id'                => 'required',
			'package'                => 'required',
			'city_name'              => 'required',
			'address'                => 'required',
		];

		$message = [
            'appointment_start_time' => 'Appointment time is required',
			'stm_id'                 => 'slot is required',
			'state_id'               => 'state is required',
			'city_id'                => 'city id is required',
			'payment_mode'           => 'payment mode is required',
			'patient_id'             => 'patient is required',
			'date'                   => 'date is required',
			'postal_code'            => 'postal code is required',
			'zone_id'                => 'zone is required',
			'city_name'              => 'city name is required',
			'package'                => 'product type is required',
			'address'                => 'address is required',
		];

		$validation = kcaValidateRequest($rules, $parameters, $message);

		if (count($validation)) {
			return comman_message_response($validation[0], 400);
		}

        $payment_mode = $parameters['payment_mode'];

        $allowedPaymentModes = ['paymentOffline', 'paymentWoocommerce', 'paymentRazorpay'];

        if (!in_array($payment_mode, $allowedPaymentModes)) {
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('Payment method not available', 'kivicare-api'),
            ]);
        }

        $deal_id = ['deal_id' => []];
        $test_names = [];
        $discounted_price = 0;
        $prescribed_lab_test_id = 0;
        $cart_booking = false;
        $prescriptionLabBooking = false;
        $test_name_list_array = [];
        $test_name_list = '';
        $prescriptionLab = [];

        if(isset($parameters['cart_booking'])){
            $cart_booking = $parameters['cart_booking'];
        }

        if(isset($parameters['prescriptionLab'])){
            /* $prescriptionLabBooking = $parameters['prescriptionLab']['prescriptionLabBooking'];
            $prescribed_lab_test_id = $parameters['prescriptionLab']['prescribed_lab_test_id']; */
            $prescriptionLab = [
                'prescriptionLabBooking' => $parameters['prescriptionLab']['prescriptionLabBooking'],
                'prescribed_lab_test_id' => $parameters['prescriptionLab']['prescribed_lab_test_id']
            ];
        }

        foreach ($parameters['package'] as $package) {
            $test_names[] = $package['test_name'];
            $deal_id['deal_id'][] = $package['deal_id'];
            $discounted_price += $package['price'];
            $test_name_list_array[] = $package['test_name'];
            $test_name_list = implode(', ', $test_name_list_array);
        }

        $test_name = implode(', ', $test_names);

        $time = $parameters['appointment_start_time'];
        $state = (int)$parameters['state_id'];
        $zone_id = (int)$parameters['zone_id'];
        $cityId = (int)$parameters['city_id'];
        $slot_id = $parameters['stm_id'];
        $zipcode = $parameters['postal_code'];
        $date = $parameters['date'];
        $address1 = $parameters['address'];

        $datetime = new DateTime("$date $time");
        $formattedDateTime = $datetime->format('Y-m-d H:i:s');

        $latlongdata = $this->getLatLongFromZip($zipcode);
        $latitude = $latlongdata['latitude'];
        $longitude = $latlongdata['longitude'];
        $relation = 'self';

        $patient_id = 0;
        if ($this->getLoginUserRole() === $this->getPatientRole()) {
            $patient_id = get_current_user_id();
        }
        $user_role = get_userdata($patient_id);
        $patient_user_meta = json_decode(get_user_meta($patient_id, 'basic_data', true));
        $customer_id = $user_role->data->user_login;
        $customer_name = $user_role->data->display_name;
        
        $gender = strtoupper(substr($patient_user_meta->gender, 0, 1));
        $contact_number = $patient_user_meta->mobile_number ?? '';
        $email = $user_role->data->user_email ?? '';
        $address = $address1 ?? $patient_user_meta->address;
        $hard_copy = 0;
        $payment_option = 'prepaid';
        $vendor_booking_id = $this->generateRandomString();
        $dob = date('d/m/Y', strtotime($patient_user_meta->dob));
        $dobDateTime = new DateTime($patient_user_meta->dob);
        $currentDate = new DateTime();
        $age = (int)$dobDateTime->diff($currentDate)->y;

        $data = 
            array(
                "customer" => array(
                    array(
                        "customer_id" => $customer_id,
                        "customer_name" => $customer_name,
                        "relation" => "self",
                        "age" => $age,
                        "gender" => $gender,
                        "contact_number" => $contact_number,
                        "email" => $email
                    )
                ),
                "slot" => array(
                    "slot_id" => $slot_id
                ),
                "package" => array($deal_id),
                "customer_calling_number" => $contact_number,
                "billing_cust_name" => $customer_name,
                "gender" => $gender,
                "mobile" => $contact_number,
                "email" => $email,
                "state" => $state,
                "cityId" => $cityId,
                "sub_locality" => $address,
                "latitude" => $latitude,
                "longitude" => $longitude,
                "address" => $address,
                "zipcode" => $zipcode,
                "altmobile" => "",
                "altemail" => "",
                "hard_copy" => 0,
                "vendor_booking_id" => $vendor_booking_id,
                "vendor_billing_user_id" => $customer_id,
                "payment_option" => $payment_option,
                "discounted_price" => $discounted_price,
                "zone_id" => $zone_id
            );

        $postFields = json_encode($data,JSON_PRETTY_PRINT);

        $key = "S3TetioxaQntzej2B142LSEk";
        
        // Get the current access token and refresh token
        $access_token = get_user_meta($patient_id, 'access_token', true);
        $refresh_token = get_user_meta($patient_id, 'refresh_token', true);
        
        // Check if we have an access token, if not get one
        if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        }

        $checksum = $this->kcGenerateCustomerHash($data);

        $data1 = [
            'booking_type' => 'healthians_package',
            'patient_id' => $patient_id,
            'test_name' => $test_name_list,
            'price' => $discounted_price,
            'appointment_start_date' => $date,
            'appointment_start_time' => $time,
            'payment_mode' => $payment_mode,
            'prescriptionLab' => $prescriptionLab,
            'checksum' => $checksum,
            'widgetType' => 'mobile_app',
            'postFields' => $postFields,
            'cart_booking' => $cart_booking
        ];

        $freezeSlotData = 
            array(
                "slot_id" => $slot_id,
                "vendor_billing_user_id" => $customer_id,
                "customer_list" => array(
                    array(
                        "customer_id" => $customer_id
                    )
                )
            );
        
        $freezeSlotPostFields = json_encode($freezeSlotData,JSON_PRETTY_PRINT);
    
        // create booking
        $freezeSlotAPIResponse = $this->freezeSlotAPI($access_token, $freezeSlotPostFields);

        $freezeSlotResponse = $freezeSlotAPIResponse['response'];
        $freezeSlotResponseArray = json_decode($freezeSlotResponse, true);

        // Check if the token has expired
        if (isset($freezeSlotResponseArray['error']) && $freezeSlotResponseArray['error'] === 'Token Expired' && $freezeSlotResponseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $freezeSlotAPIResponse = $this->freezeSlotAPI($access_token, $freezeSlotPostFields);
                $freezeSlotResponse = $freezeSlotAPIResponse['response'];
                $freezeSlotResponseArray = json_decode($freezeSlotResponse, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }

        $payment_data = [
            'payment_mode' => $payment_mode,
            'payment_amount' => $discounted_price,
            'payment_status' => 'unpaid'
        ];

        // create booking
        $result = $this->createBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name_list, $formattedDateTime, $payment_data, $prescriptionLab, $cart_booking);

        $response = $result['response'];
        $responseArray = json_decode($response, true);

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->createBookingAPI($new_access_token, $postFields, $checksum, $patient_id, $test_name_list, $formattedDateTime, $payment_data, $prescriptionLab, $cart_booking);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }
        
        if(($responseArray['status'] === false)){

            if($responseArray['resCode'] ==='RES0032'){
                wp_send_json([
                    'status'  => false,
                    'message' => $responseArray['message']
                ]);
            }else if(isset($responseArray['message']) && (isset($responseArray['data']))){
                $messageArray = array_values($responseArray['data']);
                $message = implode(', ', $messageArray);
    
                wp_send_json([
                    'status'  => false,
                    'message' => $message
                ]);
            }else{
                wp_send_json([
                    'status'  => false,
                    'message' => $responseArray['message']
                ]);
            }
            
        }else if($responseArray['resCode'] ==='RES0003'){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message']
            ]);
        }else if($responseArray['resCode'] ==='RES0002'){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message']
            ]);
        }else{
            if(($responseArray['status'] === true) && ($responseArray['resCode'] === 'RES0001')){
    
                $booking_id = $responseArray['booking_id'];
                //$booking_id = 1387687259708;
                switch($payment_mode){
                    case 'paymentWoocommerce':
                        $woocommerce_response  = kcWoocommerceRedirect($booking_id, $data1);
                        if(isset($woocommerce_response['status']) && $woocommerce_response['status']) {
                            if(!empty($woocommerce_response['woocommerce_cart_data'])) {
                                wp_send_json($woocommerce_response);
                            }
                        }
                        break;
                    case 'paymentRazorpay':
                        $request_data['appointment_id'] = $booking_id;
                        $request_data['page'] = 'dashboard';
                        $request_data['booking_type'] = 'healthians_package';
                        $request_data['price'] = $discounted_price;
                        $request_data['test_name'] = $test_name;
        
                        $razorpay_response = apply_filters('kivicare_create_razorpay_order',$request_data);
                        if(is_array($razorpay_response) && array_key_exists('checkout_detail',$razorpay_response) && !empty($razorpay_response['status'])){
                            $razorpay_response['appointment_id'] = $booking_id;
                            $razorpay_response['data'] = $request_data;
                            wp_send_json($razorpay_response);
                        }else{
                            wp_send_json(['status' => false,
                                'message' => esc_html__('Failed to create razorpay payment link','kivicare-api'),
                                'error_message' => is_array($razorpay_response) && !empty($razorpay_response['message']) ? $razorpay_response['message'] : '']);
                        }
                        break;
                    case 'paymentOffline':
                        wp_send_json([
                            'status'  => true,
                            'message' => esc_html__('Order Created', 'kivicare-api'),
                            'data'    => $responseArray,
                        ]);
                        break;
                }
            }
        }
        
		/*

        $booking_id = $this->generateRandomString(6);
        switch($payment_mode){
            case 'paymentWoocommerce':
                $woocommerce_response  = kcWoocommerceRedirect($booking_id, $data1);
                if(isset($woocommerce_response['status']) && $woocommerce_response['status']) {
                    if(!empty($woocommerce_response['woocommerce_cart_data'])) {
                        wp_send_json($woocommerce_response);
                    }
                }
                break;
            case 'paymentRazorpay':
                //
                // $booking_id = 1387687259708;
                //
                $request_data['appointment_id'] = $booking_id;
                $request_data['page'] = 'dashboard';
                $request_data['booking_type'] = 'healthians_package';
                $request_data['price'] = $discounted_price;
                $request_data['test_name'] = $test_name;

                $razorpay_response = apply_filters('kivicare_create_razorpay_order',$request_data);
                if(is_array($razorpay_response) && array_key_exists('checkout_detail',$razorpay_response) && !empty($razorpay_response['status'])){
                    $razorpay_response['appointment_id'] = $booking_id;
                    $razorpay_response['data'] = $request_data;
                    wp_send_json($razorpay_response);
                }else{
                    wp_send_json(['status' => false,
                        'message' => esc_html__('Failed to create razorpay payment link','kivicare-api'),
                        'error_message' => is_array($razorpay_response) && !empty($razorpay_response['message']) ? $razorpay_response['message'] : '']);
                }
                break;
            // case 'paymentOffline':
            //     $payment_data = [
            //         'payment_mode' => $payment_mode,
            //         'payment_amount' => $discounted_price,
            //         'payment_status' => 'paid'
            //     ];
            //     $result = $this->createBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name, $formattedDateTime, $payment_data);

            //     $response = $result['response'];
            //     $responseArray = json_decode($response, true);

            //     // Check if the token has expired
            //     if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            //         // Fetch a new access token
            //         $new_access_token = $this->kcGetAccessToken();

            //         if ($new_access_token !== false) {
            //             update_user_meta($patient_id, 'access_token', $new_access_token);
            //             // Retry fetching partner products with the new token
            //             $result = $this->createBookingAPI($new_access_token, $postFields, $checksum, $patient_id, $test_name, $formattedDateTime, $payment_data);
            //             $response = $result['response'];
            //             $responseArray = json_decode($response, true);
            //         } else {
            //             // Handle the case where fetching a new access token fails
            //             wp_send_json([
            //                 'status'  => false,
            //                 'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
            //             ]);
            //         }
            //     }

            //     if(($responseArray['status'] === false)){

            //         if($responseArray['resCode'] ==='RES0032'){
            //             wp_send_json([
            //                 'status'  => false,
            //                 'message' => $responseArray['message']
            //             ]);
            //         }else if(isset($responseArray['message']) && (isset($responseArray['data']))){
            //             $messageArray = array_values($responseArray['data']);
            //             $message = implode(', ', $messageArray);
            
            //             wp_send_json([
            //                 'status'  => false,
            //                 'message' => $message
            //             ]);
            //         }else{
            //             wp_send_json([
            //                 'status'  => false,
            //                 'message' => $responseArray['message']
            //             ]);
            //         }
                    
            //     }else if($responseArray['resCode'] ==='RES0003'){
            //         wp_send_json([
            //             'status'  => false,
            //             'message' => $responseArray['message']
            //         ]);
            //     }else if($responseArray['resCode'] ==='RES0002'){
            //         wp_send_json([
            //             'status'  => false,
            //             'message' => $responseArray['message']
            //         ]);
            //     }else{
            //         wp_send_json([
            //             'status'  => true,
            //             'message' => esc_html__('Order Created', 'kivicare-api'),
            //             'data'    => $responseArray,
            //         ]);
            //     }
            //     break;
        }

        /* // create booking
        $result = $this->createBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name, $formattedDateTime, $payment_data);

        $response = $result['response'];
        $responseArray = json_decode($response, true);

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta($patient_id, 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->createBookingAPI($new_access_token, $postFields, $checksum, $patient_id, $test_name, $formattedDateTime, $payment_data);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }

        if(($responseArray['status'] === false)){

            if($responseArray['resCode'] ==='RES0032'){
                wp_send_json([
                    'status'  => false,
                    'message' => $responseArray['message']
                ]);
            }else if(isset($responseArray['message']) && (isset($responseArray['data']))){
                $messageArray = array_values($responseArray['data']);
                $message = implode(', ', $messageArray);
    
                wp_send_json([
                    'status'  => false,
                    'message' => $message
                ]);
            }else{
                wp_send_json([
                    'status'  => false,
                    'message' => $responseArray['message']
                ]);
            }
            
        }else if($responseArray['resCode'] ==='RES0003'){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message']
            ]);
        }else if($responseArray['resCode'] ==='RES0002'){
            wp_send_json([
                'status'  => false,
                'message' => $responseArray['message']
            ]);
        }else{
            if(($responseArray['status'] === true) && ($responseArray['resCode'] === 'RES0001')){
                $booking_id = $responseArray['booking_id'];
                switch($payment_mode){
                    case 'paymentWoocommerce':
                        $woocommerce_response  = kcWoocommerceRedirect($booking_id, $data1);
                        if(isset($woocommerce_response['status']) && $woocommerce_response['status']) {
                            if(!empty($woocommerce_response['woocommerce_cart_data'])) {
                                wp_send_json($woocommerce_response);
                            }
                        }
                        break;
                    case 'paymentRazorpay':
                        $request_data['appointment_id'] = $booking_id;
                        $request_data['page'] = 'dashboard';
                        $request_data['booking_type'] = 'healthians_package';
                        $request_data['price'] = $discounted_price;
                        $request_data['test_name'] = $test_name;
        
                        $razorpay_response = apply_filters('kivicare_create_razorpay_order',$request_data);
                        if(is_array($razorpay_response) && array_key_exists('checkout_detail',$razorpay_response) && !empty($razorpay_response['status'])){
                            $razorpay_response['appointment_id'] = $booking_id;
                            $razorpay_response['data'] = $request_data;
                            wp_send_json($razorpay_response);
                        }else{
                            wp_send_json(['status' => false,
                                'message' => esc_html__('Failed to create razorpay payment link','kivicare-api'),
                                'error_message' => is_array($razorpay_response) && !empty($razorpay_response['message']) ? $razorpay_response['message'] : '']);
                        }
                        break;
                    case 'paymentOffline':
                        wp_send_json([
                            'status'  => true,
                            'message' => esc_html__('Order Created', 'kivicare-api'),
                            'data'    => $responseArray,
                        ]);
                        break;
                }
            }
        } */
    }

    public function freezeSlotAPI($access_token, $postFields)
    {
        $endpoint = 'freezeSlot_v1';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $postFields,
        CURLOPT_HTTPHEADER => array(
            'Authorization: Bearer ' . $access_token
        ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $response_json = json_decode($response);
    }

    //public function createBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name, $formattedDateTime, $payment_data)
    public function createBookingAPI($access_token, $postFields, $checksum, $patient_id, $test_name_list, $formattedDateTime, $payment_data, $prescriptionLab, $cart_booking = false)
    {
        $endpoint = 'createBooking_v1';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'X-Checksum: ' . $checksum,
            'Authorization: Bearer ' . $access_token
            ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $response_json = json_decode($response);
        
        if($response_json->status == true){
            global $wpdb;

            $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';

            if(isset($prescriptionLab['prescriptionLabBooking']) && $prescriptionLab['prescriptionLabBooking']){
                $prescribed_lab_test = $wpdb->prefix . 'kc_prescribed_lab_test';
                $prescribed_lab_test_id = $prescriptionLab['prescribed_lab_test_id'];
    
                $temp1 = [
                    'status' => 1
                ];
        
                $wpdb->update($prescribed_lab_test, $temp1, ['id' => (int)$prescribed_lab_test_id]);
            }

            if($cart_booking){
                $healthians_cart = $wpdb->prefix . 'kc_healthians_cart';
                $conditionValue = [
                    'patient_id' => $patient_id
                ];
                $wpdb->delete( $healthians_cart, $conditionValue );
            }

            $postFields_decoded = json_decode($postFields);

            $temp = [
                'test_name'         => $test_name_list,
                'booking_id'        => $response_json->booking_id,
                'slot_id'           => $postFields_decoded->slot->slot_id,
                'customer_id'       => $patient_id,
                'lead_id'           => $response_json->lead_id,
                'resCode'           => $response_json->resCode,
                'payment_mode'      => $payment_data['payment_mode'],
                'payment_amount'    => $payment_data['payment_amount'],
                'due_amount'        => ($payment_data['payment_status'] === 'unpaid') ? $payment_data['payment_amount'] : '',
                'payment_status'    => $payment_data['payment_status'],
                'added_by'          => get_current_user_id(),
                'status'            => $response_json->status,
                'booking_date_time' => $formattedDateTime,
                'updated_at'        => current_time('Y-m-d H:i:s'),
                'created_at'        => current_time('Y-m-d H:i:s')
            ];

            $insert_id = $wpdb->insert(
                $patient_package_bookings,
                $temp
            );
        }

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }
    
    public function handlePartnerProductsRequest($request)
    {
        global $wpdb;
        $patient_id = 0;
        $data = $this->kcaCheckAuthenticateUser($request);
        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $patient_id = get_current_user_id();

        $this->requestParam = $request->get_params();

        $zipcode = $this->requestParam['zipcode'];
        
        // Get the current access token and refresh token
        $access_token = get_user_meta(get_current_user_id(), 'access_token', true);
        $refresh_token = get_user_meta(get_current_user_id(), 'refresh_token', true);
        
        // Check if we have an access token, if not get one
        if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        }

        // Fetch partner products
        $result = $this->fetchPartnerProducts($access_token, $zipcode);
        
        $response = $result['response'];
        $responseArray = json_decode($response, true);

        $lab_pricing = $wpdb->prefix . 'lab_pricing';

        foreach ($responseArray['data'] as $key => $val) {
            $product_type_id = $val['product_type_id'];
            $query1 = $wpdb->prepare("SELECT price FROM {$lab_pricing} WHERE product_type_id = %s", $product_type_id);
            $editAdminPricingList = $wpdb->get_row($query1);
            
            // Check if a result is returned and update the price
            if (!empty($editAdminPricingList)) {
                $responseArray['data'][$key]['price'] = $editAdminPricingList->price; // Access the first row and its price property
            } else {
                // $responseArray['data'][$key]['price'] = null; // Or set a default value if no matching record is found
                error_log('Test price must not be Zero done for patient lab booking. Patient id '. $patient_id);
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Test price must not be Zero', 'kivicare-api'),
                ]);
            }
        }
        
        

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta(get_current_user_id(), 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->fetchPartnerProducts($new_access_token, $zipcode);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }

        $healthians_cart = $wpdb->prefix . 'kc_healthians_cart';

        // Retrieve the deal_id and cart_id from the cart table
        $cart_items = $wpdb->get_results(
            $wpdb->prepare("
                SELECT id, deal_id FROM {$healthians_cart}
                WHERE patient_id = %d AND status = 1
            ", $patient_id),
            ARRAY_A
        );

        // Create an associative array to map deal_id to cart_id
        $cart_deal_ids = [];
        foreach ($cart_items as $item) {
            $cart_deal_ids[$item['deal_id']] = $item['id'];
        }

        // Loop through $responseArray['data'] and add the in_cart and cart_id keys
        foreach ($responseArray['data'] as $key => $test) {
            // Check if the deal_id exists in the cart_deal_ids array
            if (isset($cart_deal_ids[$test['deal_id']])) {
                $responseArray['data'][$key]['in_cart'] = true;
                $responseArray['data'][$key]['cart_id'] = $cart_deal_ids[$test['deal_id']];
            } else {
                $responseArray['data'][$key]['in_cart'] = false;
            }
            $responseArray['data'][$key]['loading'] = false;
        }

        wp_send_json([
            'status'  => true,
            'message' => esc_html__('Packages list', 'kivicare-api'),
            'data'    => $responseArray,
        ]);

    }

    public function fetchPartnerProducts($access_token, $zipcode)
    {
        $endpoint = 'getPartnerProducts';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode([
                "zipcode" => $zipcode,
                "product_type" => "profile",
                "test_type" => "pathology"
// 				"limit"=>"40"
				
            ]),
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ),
            CURLOPT_VERBOSE => true, // Enable verbose output
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function checkAvailability($request)
    {
        $this->requestParam = $request->get_params();

        $postal_code = $this->requestParam['postal_code'];
        $slot_date = $this->requestParam['date'];

        $response = $this->getLatLongFromZip($postal_code);
        $zone_id = '';
        $availibility = [];

        if($response['status'] === true){
            $lat = $response['latitude'];
            $long = $response['longitude'];

            $service_ability = json_decode($this->checkServiceabilityByLocation_v2($lat, $long), true);

            if($service_ability['status']){
                $zone_id = $service_ability['data']['zone_id'];
                $availibility = json_decode($this->getSlotsByLocation($slot_date, $zone_id, $lat, $long), true);
            }
        }

        if(!empty($availibility)){
            if(empty($availibility['data'])){
                wp_send_json( [
                    'status'  => $availibility['status'],
                    'data' => $availibility['data'],
                    'zone_id' => $zone_id,
                    'message' => esc_html__('No timeslots available.', 'kivicare-api'),
                ] );
            }else{
                wp_send_json( [
                    'status'  => $availibility['status'],
                    'data' => $availibility['data'],
                    'zone_id' => $zone_id,
                    'message' => $availibility['status']
                ] );
            }
        }else{
            wp_send_json( [
                'status'  => false,
                'data'    => $availibility,
                'message' => esc_html__('This zip code is not servicable.', 'kivicare-api'),
            ] );
        }
    }

    public function getLatLongFromZip($zipcode)
    {
        $url = "https://nominatim.openstreetmap.org/search?postalcode=" . urlencode($zipcode) . "&format=json&addressdetails=1&limit=1";

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_USERAGENT, 'YourAppName');
        $response = curl_exec($ch);
        curl_close($ch);

        $response = json_decode($response, true);

        if (!empty($response) && isset($response[0]['lat']) && isset($response[0]['lon'])) {
            $latitude = $response[0]['lat'];
            $longitude = $response[0]['lon'];
            return ['status' => true, 'latitude' => $latitude, 'longitude' => $longitude];
        } else {
            return ['status' => false, 'error' => 'Unable to get the latitude and longitude for the given ZIP code.'];
        }
    }

    public function checkServiceabilityByLocation_v2($lat, $long)
    {
        $endpoint = 'checkServiceabilityByLocation_v2';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();
        $authToken = $this->kcGetAccessToken();

        $data = array(
            "lat" => $lat,
            "long" => $long
        );

        $postFields = json_encode($data);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $authToken  // Add the authorization token here
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        return $response;
    }

    public function getSlotsByLocation($slot_date, $zone_id, $lat, $long)
    {
        $endpoint = 'getSlotsByLocation';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();
        $authToken = $this->kcGetAccessToken();
        $data = array(
            "slot_date" => $slot_date,
            "zone_id" => $zone_id,
            "lat" => $lat,
            "long" => $long
        );

        $postFields = json_encode($data);

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json',
                'Authorization: Bearer ' . $authToken  // Add the authorization token here
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        return $response;
    }

    public function healthians_booking_delete($request)
	{
		global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);
        
		if (!$data['status']) {
            return comman_custom_response($data, 401);
		}
		$medical_history_table = $wpdb->prefix . 'kc_' . 'medical_history';
		$parameters = $request->get_params();

        $patient_details = get_userdata((int)$data['user_id']);
        $user_login = $patient_details->user_login;

        $api_data = [
            "booking_id" => $parameters['booking_id'],
            "vendor_billing_user_id" => $user_login,
            "vendor_customer_id" => $user_login,
            "remarks" => 'Cancel Booking'
        ];
        
        $postFields = json_encode($api_data, JSON_PRETTY_PRINT);

        // Get the current access token and refresh token
        $access_token = get_user_meta(get_current_user_id(), 'access_token', true);
        $refresh_token = get_user_meta(get_current_user_id(), 'refresh_token', true);

        // Check if we have an access token, if not get one
        /* if (empty($access_token)) {
            $access_token = $this->kcGetAccessToken();
        } */

        // create booking
        $cancel_result = $this->cancelBookingAPI($access_token, $postFields);

        $response = $cancel_result['response'];
        $responseArray = json_decode($response, true);

        // Check if the token has expired
        if (isset($responseArray['error']) && $responseArray['error'] === 'Token Expired' && $responseArray['code'] == '403') {
            // Fetch a new access token
            $new_access_token = $this->kcGetAccessToken();

            if ($new_access_token !== false) {
                update_user_meta(get_current_user_id(), 'access_token', $new_access_token);
                // Retry fetching partner products with the new token
                $result = $this->cancelBookingAPI($access_token, $postFields);
                $response = $result['response'];
                $responseArray = json_decode($response, true);
            } else {
                // Handle the case where fetching a new access token fails
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to refresh access token', 'kivicare-api'),
                ]);
            }
        }

        /* wp_send_json([
            'status'  => $responseArray['status'],
            'message' => $responseArray['message']
        ]); */
        
        $message = $responseArray['message'];

		return comman_message_response($message);
	}

    public function cancelBookingAPI($access_token, $postFields)
    {
        global $wpdb;
        $endpoint = 'cancelBooking';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();
        
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_HTTPHEADER => array(
                'Authorization: Bearer ' . $access_token,
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        $response_json = json_decode($response);
        
        if((!empty($response_json->status) && $response_json->status == true) || ($response_json->resCode === 'RES0003' && $response_json->message === 'Invalid Booking Id/CustomerId')){
            $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
            $postFields_decoded = json_decode($postFields);
            $booking_id = $postFields_decoded->booking_id;
            
            $wpdb->delete(
               $patient_package_bookings,
               array(
                'booking_id' => $booking_id,
               )
            );
        }

        return [
            'response' => $response,
            'http_code' => $http_code
        ];
    }

    public function kcGetAccessToken($refresh_token = '')
    {
        $endpoint = 'getAccessToken';
        $url = $this->healthiansBaseUrl . $endpoint;
        $curl = curl_init();
        $headers = [
            'Content-Type: application/json',
        ];

        // if (!empty($refresh_token)) {
        //     // Use refresh token to get a new access token
        //     $url .= '?refresh_token=' . urlencode($refresh_token);
        // } else {
            // Use credentials to get a new access token
            $data = json_decode(get_option(KIVI_CARE_PREFIX . 'healthians_api_config'));

            $username = $data->username ?? '6qHEhzkborYsEN9YgFJAvHgmZuDBh4XrQk82nbc2DzQAllhOw5AoXSpXn4JG6Mi7';
            $password = $data->password ?? 'jcztFmcDSV8CTOjhUH14PwWxSwkiHoOq';
            
            $credentials = base64_encode($username . ':' . $password);
            $headers[] = 'Authorization: Basic ' . $credentials;
            //$headers[] = 'Authorization: Basic NnFIRWh6a2JvcllzRU45WWdGSkF2SGdtWnVEQmg0WHJRazgybmJjMkR6UUFsbGhPdzVBb1hTcFhuNEpHNk1pNzpqY3p0Rm1jRFNWOENUT2poVUgxNFB3V3hTd2tpSG9PcQ==';
        // }

        curl_setopt_array($curl, array(
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_VERBOSE => true,
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $responseArray = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('JSON Decode Error: ' . json_last_error_msg());
            return false;
        }

        if (!isset($responseArray['access_token'])) {
            error_log('Access Token Missing in Response: ' . print_r($responseArray, true));
            return false;
        }

        // Store the new access and refresh tokens in user meta
        $new_access_token = $responseArray['access_token'];
        $new_refresh_token = isset($responseArray['refresh_token']) ? $responseArray['refresh_token'] : $refresh_token;
        update_user_meta(get_current_user_id(), 'access_token', $new_access_token);
        update_user_meta(get_current_user_id(), 'refresh_token', $new_refresh_token);

        return $new_access_token;
    }

    /**
     * If the current user doesn't have the permission to do the action, return an error
     * 
     * @param request The request object.
     * 
     * @return return new WP_Error('rest_forbidden', __('Sorry, you are not allowed to make requests.',
     * 'kivicare-api'), array('status' => rest_authorization_required_code()));
     *     return true;
     */
    public function hasPermission($request)
    {
        /**
         * $request->get_attributes()['callback'][1]
         * it can get text of callback function
         */
        if (!current_user_can(KIVI_CARE_PREFIX . 'patient_' . $request->get_attributes()['callback'][1])) {
            return new WP_Error('rest_forbidden', __('Sorry, you are not allowed to make requests.', 'kivicare-api'), array('status' => rest_authorization_required_code()));
        }
        $this->user  = ['id' => get_current_user_id(), "role" => getUserRole(get_current_user_id())];
        $this->requestParam = $request->get_params();
        return true;
    }

    public function generateRandomString($length = 54)
    {
        // Generate half the number of bytes because bin2hex will double the length
        $bytes = random_bytes($length / 2);
        // Convert bytes to a hex string
        return bin2hex($bytes);
    }

    public function kcGenerateCustomerHash($data)
    {
        $key = "S3TetioxaQntzej2B142LSEk";

        // Convert data to JSON string
        $json_data = json_encode($data);
    
        // Generate checksum using hash_hmac
        $checksum = hash_hmac('sha256', $json_data, $key);
    
        return $checksum;
    }

    public function addToHealthiansCart($request)
    {
        global $wpdb;
        
		$data = $this->kcaCheckAuthenticateUser($request);
        
        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        $healthians_cart = $wpdb->prefix . 'kc_healthians_cart';
        $patient_id = $data['user_id'];

        $test_name = $parameters['test_name'] ?? '';
        $deal_id = $parameters['deal_id'] ?? '';
        $query1 = $wpdb->prepare("SELECT * FROM {$healthians_cart} WHERE patient_id = %s AND test_name = %s AND deal_id = %s AND status = 1", $patient_id, $test_name, $deal_id);
        $existing_items = $wpdb->get_results($query1);

        if($existing_items){
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('This item already exists in the cart', 'kivicare-api'),
            ]);
        }else{
            $temp = [
                'test_name' => $parameters['test_name'] ?? '',
                'city_name' => $parameters['city_name'] ?? '',
                'city_id' => $parameters['city_id'] ?? '',
                'price' => $parameters['price'] ?? '',
                'mrp' => $parameters['mrp'] ?? '',
                'product_type' => $parameters['product_type'] ?? '',
                'product_type_id' => $parameters['product_type_id'] ?? '',
                'deal_id' => $parameters['deal_id'] ?? '',
                'patient_id' => $patient_id,
                'status' => 1,
                'created_at' => current_time('Y-m-d H:i:s'),
                'updated_at' => current_time('Y-m-d H:i:s')
            ];
    
            $insert_id = $wpdb->insert(
                $healthians_cart,
                $temp
            );
            
            if($insert_id){
                $count = 0;
                $query = $wpdb->prepare("SELECT COUNT(*) FROM {$healthians_cart} WHERE patient_id = %s AND status = 1", $patient_id);
                $count = $wpdb->get_var($query);
                wp_send_json([
                    'status'  => true,
                    'cart_count'  => (int)$count,
                    'message' => esc_html__('Item added to cart successfully', 'kivicare-api'),
                ]);
            }else{
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed', 'kivicare-api'),
                ]);
            }
        }
    }

    public function deleteFromHealthiansCart($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        global $wpdb;
        $healthians_cart = $wpdb->prefix . 'kc_healthians_cart';
        $patient_id = get_current_user_id();

        try {
			$id = (int)$parameters['id'];
            $results = $wpdb->delete(
                $healthians_cart,
                array(
                    'ID' => $id,
                ),
                array(
                    '%d',
                )
            );
			if ( $results ) {
                $count = 0;
                $query = $wpdb->prepare("SELECT COUNT(*) FROM {$healthians_cart} WHERE patient_id = %s AND status = 1", $patient_id);
                $count = $wpdb->get_var($query);
				wp_send_json( [
					'status'  => true,
                    'cart_count'  => (int)$count,
					'message' => esc_html__('Item has been deleted successfully', 'kivicare-api'),
				] );
			} else {
				wp_send_json(kcThrowExceptionResponse( esc_html__('Failed to delete item', 'kivicare-api'), 400 ));
			}
		} catch ( Exception $e ) {
			wp_send_json( [
				'status'  => false,
				'message' => esc_html__('Failed to delete item', 'kivicare-api')
			] );
		}
    }
    
    public function getHealthiansCart($request)
    {
        global $wpdb;

		$data = $this->kcaCheckAuthenticateUser($request);

        if (!$data['status']) {
			return comman_custom_response($data, 401);
		}

        $parameters = $request->get_params();

        $healthians_cart = $wpdb->prefix . 'kc_healthians_cart';
        $patient_id = $data['user_id'];

        $query = "SELECT * FROM {$healthians_cart} WHERE patient_id = {$patient_id}";
        $cart_data = $wpdb->get_results( $query );

        if($cart_data){
            $test_names = [];
            foreach ($cart_data as $item) {
                $test_names[] = $item->test_name;
                /* if (!in_array($item->test_name, $test_names)) {
                    $test_names[] = $item->test_name;
                } */
            }

            $comma_separated_test_names = implode(', ', $test_names);

            wp_send_json([
                'status'  => true,
                'cart_data'  => $cart_data,
                'cart_count'  => count($cart_data),
                'cart_test_names'  => $comma_separated_test_names,
                'message' => esc_html__('Cart data', 'kivicare-api'),
            ]);
        }else{
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('No data found', 'kivicare-api'),
            ]);
        }
    }

    public function kcsetDefaultPatientAddress($request)
    {
        global $wpdb;
        $request_data = $request->get_params();
        $patient_address = $wpdb->prefix . 'kc_patient_address';
        $id = (int)$request_data['id'];
        $patient_id = (int)$request_data['patient_id'];

        try {
            // Start a transaction
            $wpdb->query('START TRANSACTION');

            // Set the specified address as the default
            $update_default = $wpdb->update(
                $patient_address,
                ['is_default' => 1],
                ['id' => $id, 'patient_id' => $patient_id],
                ['%d'],
                ['%d', '%d']
            );

            // Set all other addresses for the same patient as not default
            $update_others_query = $wpdb->prepare("
                UPDATE {$patient_address}
                SET is_default = 0
                WHERE patient_id = %d AND id != %d
            ", $patient_id, $id);

            $update_others = $wpdb->query($update_others_query);

            // Commit the transaction
            $wpdb->query('COMMIT');

            if ($update_default !== false && $update_others !== false) {
                wp_send_json([
                    'status'  => true,
                    'message' => esc_html__('Address has been updated successfully', 'kc-lang-helper'),
                ]);
            } else {
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed to update address', 'kc-lang-helper'),
                ]);
            }
        } catch (Exception $e) {
            // Rollback the transaction in case of an error
            $wpdb->query('ROLLBACK');

            wp_send_json([
                'status'  => false,
                'message' => esc_html__('Failed to update address', 'kc-lang-helper'),
            ]);
        }
    }

    public function kcgetDefaultPatientAddress($request)
    {
        global $wpdb;
        $request_data = $request->get_params();
        $patient_address = $wpdb->prefix . 'kc_patient_address';
        $patient_id = (int)$request_data['patient_id'];
    
        try {
            // Prepare the query to fetch the default address
            $query = $wpdb->prepare(
                "SELECT * FROM {$patient_address} WHERE patient_id = %d AND is_default = 1",
                $patient_id
            );
    
            // Execute the query and get the result
            $default_address = $wpdb->get_row($query);
    
            if ($default_address) {
                wp_send_json([
                    'status'  => true,
                    'address_data'  => $default_address,
                    'message' => esc_html__('Default address retrieved successfully', 'kc-lang-helper'),
                ]);
            } else {
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('No default address found', 'kc-lang-helper'),
                ]);
            }
        } catch (Exception $e) {
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('Failed to retrieve default address', 'kc-lang-helper'),
            ]);
        }
    }

    public function kcSavePatientAddress($request)
    {
        global $wpdb;
        $request_data = $request->get_params();
        $patient_address = $wpdb->prefix . 'kc_patient_address';
        $patient_id = $request_data['patient_id'];

        $temp = [
            'address' => $request_data['address'] ?? '',
            'patient_id' => $patient_id,
            'status' => $request_data['status'] ?? 1,
            'created_at' => current_time('Y-m-d H:i:s'),
            'updated_at' => current_time('Y-m-d H:i:s')
        ];

        if (isset($request_data['id']) && !empty($request_data['id'])) {
            $id = $request_data['id'];

            $update_id = $wpdb->update($patient_address, $temp, ['id' => (int)$id]);

            if ($update_id) {
                wp_send_json([
                    'status'  => true,
                    'message' => esc_html__('Address updated successfully', 'kc-lang-helper'),
                ]);
            } else {
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Failed', 'kc-lang-helper'),
                ]);
            }
        } else {
            // Check if the address already exists
            $query = $wpdb->prepare("
                SELECT COUNT(*) FROM {$patient_address}
                WHERE address = %s AND patient_id = %d
            ", $temp['address'], $patient_id);

            $existing_count = $wpdb->get_var($query);

            if ($existing_count > 0) {
                wp_send_json([
                    'status'  => false,
                    'message' => esc_html__('Address already exists', 'kc-lang-helper'),
                ]);
            } else {
                $insert_id = $wpdb->insert(
                    $patient_address,
                    $temp
                );

                if ($insert_id) {
                    wp_send_json([
                        'status'  => true,
                        'message' => esc_html__('Address saved successfully', 'kc-lang-helper'),
                    ]);
                } else {
                    wp_send_json([
                        'status'  => false,
                        'message' => esc_html__('Failed', 'kc-lang-helper'),
                    ]);
                }
            }
        }

    }

    public function kcDeletePatientAddress($request)
    {
        global $wpdb;
		$request_data = $request->get_params();
        $prescribed_lab_test = $wpdb->prefix . 'kc_patient_address';

		try {

			$id = (int)$request_data['id'];

            $results = $wpdb->delete(
                $prescribed_lab_test,
                array(
                    'ID' => $id,
                ),
                array(
                    '%d',
                )
            );

			if ( $results ) {
				wp_send_json( [
					'status'  => true,
					'message' => esc_html__('Address has been deleted successfully', 'kc-lang-helper'),
				] );
			} else {
				wp_send_json(kcThrowExceptionResponse( esc_html__('Failed to delete address', 'kc-lang-helper'), 400 ));
			}

		} catch ( Exception $e ) {

			wp_send_json( [
				'status'  => false,
				'message' => esc_html__('Failed to delete address', 'kc-lang-helper')
			] );
		}
	}

    public function kcGetPatientAddress($request)
    {
        global $wpdb;
        $request_data = $request->get_params();
        $healthians_cart = $wpdb->prefix . 'kc_patient_address';
        //$patient_id = get_current_user_id();
        $patient_id = isset($request_data['patient_id']) ? $request_data['patient_id'] : get_current_user_id();

        $query = "SELECT * FROM {$healthians_cart} WHERE patient_id = {$patient_id} AND status = 1";
        $cart_data = $wpdb->get_results( $query );

        if($cart_data){
            wp_send_json([
                'status'  => true,
                'address_data'  => $cart_data,
                'message' => esc_html__('Address data', 'kc-lang-helper'),
            ]);
        }else{
            wp_send_json([
                'status'  => false,
                'message' => esc_html__('No data found', 'kc-lang-helper'),
            ]);
        }
    }
}
