<?php

add_action("kcapi_save_config", function ($request) {
    update_option(KIVI_CARE_PREFIX.'onesignal_config', $request['config']);
    wp_send_json(['status' => true, 'message' => __("App configuration data has been saved successfully", 'kivicare-api')]);
});
