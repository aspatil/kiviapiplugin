<?php


namespace Includes\model;

use Includes\baseClasses\KCAppModel;

class KCHealthiansBookingsModel extends KCAppModel
{

    public function __construct()
    {
        parent::__construct('patient_healthians_bookings');
    }

    public function healthians_bookings_get($data)
    {
        global $wpdb;
        $patient_package_bookings = $wpdb->prefix . 'kc_patient_healthians_bookings';
        $users_table              = $wpdb->base_prefix . 'users';

        $date_format =  kivicareConvertMomentFormatToPhp(get_option(KIVI_CARE_PREFIX . 'date_format',"D-MM-YYYY"));

        if($data['customer_id'] !== -1){
            $output = $this->get_by(
                array('customer_id' => $data['customer_id']),
                '=',
                false
            );
        }else{
            $output = $this->get_all();
        }

        if ($output === false) {
            return false;
        }

        // Ensure $output is an array
        $output_array = is_array($output) ? $output : (array)$output;

        $total_amount = 0;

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
        return array(
            'bookings' => $mapped_output,
            'total_amount' => $total_amount
        );
    }

}