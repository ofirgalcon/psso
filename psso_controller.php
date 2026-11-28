<?php
/**
 * psso module class
 *
 * @package munkireport
 * @author
 **/
class Psso_controller extends Module_controller
{
    /*** Protect methods with auth! ****/
    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    /**
    * Default method
    *
    * @author AvB
    **/
    public function index()
    {
        echo "You've loaded the psso module!";
    }

    /**
     * Get data for button widget
     *
     * @return void
     * @author
     **/
    public function get_button_widget($column)
    {
        // Enhanced input validation - column names are lowercase with underscores
        $column = preg_replace("/[^a-z0-9_]/", '', strtolower($column));
        
        // Whitelist allowed columns to prevent column injection
        $allowed_columns = [
            'registration_completed',
            'authorization_enabled',
            'token_expired'
        ];
        
        if (!in_array($column, $allowed_columns) || empty($column)) {
            jsonView(['error' => "Column '$column' not allowed"], 400);
            return;
        }

        // Safe to use column name since it's whitelisted
        $sql = "SELECT COUNT(CASE WHEN `$column` = '1' THEN 1 END) AS 'yes',
                    COUNT(CASE WHEN `$column` = '0' THEN 1 END) AS 'no'
                    FROM psso
                    LEFT JOIN reportdata USING (serial_number)
                    WHERE ".get_machine_group_filter('');

        $out = [];
        $queryobj = new Psso_model();
        foreach($queryobj->query($sql)[0] as $label => $value){
                $out[] = ['label' => $label, 'count' => $value];
        }

        jsonView($out);
    }

    /**
     * Get data for user state widget
     *
     * @return void
     * @author
     **/
    public function get_user_state_widget()
    {
        $sql = "SELECT 
                    COUNT(CASE WHEN user_state LIKE '%POUserStateNormal%' OR user_state = 'POUserStateNormal (0)' THEN 1 END) AS 'normal',
                    COUNT(CASE WHEN user_state IS NOT NULL AND user_state != '' AND (user_state NOT LIKE '%POUserStateNormal%' AND user_state != 'POUserStateNormal (0)') THEN 1 END) AS 'other'
                    FROM psso
                    LEFT JOIN reportdata USING (serial_number)
                    WHERE ".get_machine_group_filter('');

        $out = [];
        $queryobj = new Psso_model();
        foreach($queryobj->query($sql)[0] as $label => $value){
                $out[] = ['label' => $label, 'count' => $value];
        }

        jsonView($out);
    }

    /**
    * Retrieve data in json format
    *
    * @return void
    * @author
    **/
    public function get_tab_data($serial_number = '')
    {
        // Sanitize input
        $serial_number = preg_replace("/[^A-Za-z0-9_\-]/", '', $serial_number);
        
        if (empty($serial_number)) {
            jsonView(['error' => 'Invalid serial number'], 400);
            return;
        }

        // Add authorization check
        if (!authorized_for_serial($serial_number)) {
            jsonView(['error' => 'Unauthorized access to device data'], 403);
            return;
        }

            // Use parameterized query to prevent SQL injection
            $sql = "SELECT `registration_completed`, `authorization_enabled`, `user_state`, 
                            `token_expired`, `token_expiration`, `token_received`, `issuer`, 
                            `client_id`, `user_unique_identifier`, `login_user_name`, 
                            `login_type`, `last_login_date`, `login_policy`, `filevault_policy`, 
                            `login_frequency`, `protocol_version`, `version`,
                            `auth_grace_period_start`, `last_encryption_key_change`, 
                            `offline_grace_period`, `require_auth_grace_period`, `unlock_policy`
                            FROM psso 
                            WHERE serial_number = ?";

        $obj = new View();
        $queryobj = new Psso_model();
        $psso_tab_data = $queryobj->query($sql, [$serial_number]);
        if (array_key_exists(0, $psso_tab_data)){
            $obj->view('json', array('msg' => current(array('msg' => $psso_tab_data[0]))));
        }
    }
} // End class Psso_controller

