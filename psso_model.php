<?php

use CFPropertyList\CFPropertyList;

class Psso_model extends \Model
{
    public function __construct($serial = '')
    {
        parent::__construct('id', 'psso'); // Primary key, tablename
        $this->rs['id'] = '';
        $this->rs['serial_number'] = $serial;
        $this->rs['registration_completed'] = null;
        $this->rs['authorization_enabled'] = null;
        $this->rs['user_state'] = null;
        $this->rs['token_expired'] = null;
        $this->rs['token_expiration'] = null;
        $this->rs['token_received'] = null;
        $this->rs['issuer'] = null;
        $this->rs['client_id'] = null;
        $this->rs['user_unique_identifier'] = null;
        $this->rs['login_user_name'] = null;
        $this->rs['login_type'] = null;
        $this->rs['last_login_date'] = null;
        $this->rs['login_policy'] = null;
        $this->rs['filevault_policy'] = null;
        $this->rs['login_frequency'] = null;
        $this->rs['protocol_version'] = null;
        $this->rs['version'] = null;
        $this->rs['auth_grace_period_start'] = null;
        $this->rs['last_encryption_key_change'] = null;
        $this->rs['offline_grace_period'] = null;
        $this->rs['require_auth_grace_period'] = null;
        $this->rs['unlock_policy'] = null;

        if ($serial) {
            $this->retrieve_record($serial);
        }

        $this->serial_number = $serial;
    }

    // ------------------------------------------------------------------------
    /**
     * Process data sent by postflight
     *
     * @param string data
     *
     **/
    public function process($data)
    {
        // If data is empty, echo out error
        if (! $data) {
            echo ("Error Processing psso module: No data found");
        } else { 

            // Process incoming psso.plist
            $parser = new CFPropertyList();
            $parser->parse($data, CFPropertyList::FORMAT_XML);
            $plist = $parser->toArray();

            // Process all the plist keys
            $fields = [
                'registration_completed',
                'authorization_enabled',
                'user_state',
                'token_expired',
                'token_expiration',
                'token_received',
                'issuer',
                'client_id',
                'user_unique_identifier',
                'login_user_name',
                'login_type',
                'last_login_date',
                'login_policy',
                'filevault_policy',
                'login_frequency',
                'protocol_version',
                'version',
                'auth_grace_period_start',
                'last_encryption_key_change',
                'offline_grace_period',
                'require_auth_grace_period',
                'unlock_policy'
            ];

            // Define boolean fields that need conversion
            $boolean_fields = [
                'registration_completed',
                'authorization_enabled',
                'token_expired'
            ];

            foreach ($fields as $item) {
                // If key does not exist in $plist, null it
                if ( ! array_key_exists($item, $plist)) {
                    $this->$item = null;
                // Convert boolean fields to 0/1
                } else if (in_array($item, $boolean_fields)) {
                    // Convert PHP boolean true/false to 1/0
                    if ($plist[$item] === true || $plist[$item] === 'true' || $plist[$item] === '1' || $plist[$item] === 1) {
                        $this->$item = 1;
                    } else {
                        $this->$item = 0;
                    }
                // Handle empty strings for non-boolean fields
                } else if ($plist[$item] === '' || $plist[$item] === null) {
                    $this->$item = null;
                // Set the db fields to be the same as those in the plist cache file
                } else {
                    $this->$item = $plist[$item];
                }
            }

            // Save the data
            $this->save(); 
        }
    }
}

