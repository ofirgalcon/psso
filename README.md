PSSO Module
===========

Gets data about Platform Single Sign-On (PSSO) configuration and status on macOS devices.

This module collects information about:
- SSO token expiry time and state
- Device registration and authentication status
- Authorization and login policies
- Identity provider configuration (Okta, etc.)
- User configuration and login information


Table Schema
----

* registration_completed - BOOLEAN - Whether device registration is completed
* authorization_enabled - BOOLEAN - Whether authorization is enabled
* user_state - TEXT - Current user state (e.g., "POUserStateNormal (0)")
* token_expired - BOOLEAN - Whether the SSO token is expired
* token_expiration - DATETIME - Token expiration timestamp
* token_received - DATETIME - Token received timestamp
* issuer - TEXT - Identity provider issuer URL (e.g., Okta)
* client_id - TEXT - OAuth client ID
* user_unique_identifier - TEXT - User unique identifier
* login_user_name - TEXT - User login name (masked)
* last_login_date - DATETIME - Last login date
* login_policy - TEXT - Login policy setting
* filevault_policy - TEXT - FileVault policy setting
* login_frequency - INTEGER - Login frequency in seconds
* protocol_version - INTEGER - PSSO protocol version
* version - INTEGER - Configuration version
* auth_grace_period_start - DATETIME - When authentication grace period started
* last_encryption_key_change - DATETIME - Last FileVault encryption key change
* offline_grace_period - TEXT - How long device can be offline (e.g., "0 hours")
* require_auth_grace_period - TEXT - Required authentication grace period (e.g., "0 hours")
* unlock_policy - TEXT - Unlock policy setting (e.g., "None (0)")
* login_type - VARCHAR(255) - Login type (e.g., `password`, `password_and_biometric`)

