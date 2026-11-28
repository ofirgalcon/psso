#!/usr/local/munkireport/munkireport-python3

"""
PSSO (Platform Single Sign-On) module
Collects PSSO configuration and status information
"""

import os
import subprocess
import sys
import plistlib
import json
import re
import pwd
from datetime import datetime

VERSION = "1.0.3"

def get_logged_in_user():
    """Get the currently logged in user"""
    try:
        # Check if there's a user logged in via console
        cmd = ['/usr/bin/stat', '-f', '%Su', '/dev/console']
        proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                                stdin=subprocess.PIPE,
                                stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        (output, unused_error) = proc.communicate()
        username = output.decode("utf-8", errors="ignore").strip()
        
        # Check if user is actually logged in (not loginwindow, root, or empty)
        if username and username not in ['loginwindow', 'root', '']:
            return username
        
        # Fallback to environment variable
        username = os.getenv("USER", "")
        if username and username not in ['loginwindow', 'root', '']:
            return username
            
        return None
    except Exception:
        return None

def run_command(cmd, as_user=None):
    """Run a command and return output"""
    try:
        if isinstance(cmd, str):
            cmd = cmd.split()
        
        # If we need to run as a specific user, use launchctl asuser
        if as_user:
            try:
                user_uid = pwd.getpwnam(as_user).pw_uid
                user_home = pwd.getpwnam(as_user).pw_dir
                # Use launchctl asuser to run command in user's context
                full_cmd = f"launchctl asuser {user_uid} sudo -u {as_user} env HOME={user_home} {' '.join(cmd)}"
                proc = subprocess.Popen(full_cmd, shell=True, bufsize=-1,
                                        stdin=subprocess.PIPE,
                                        stdout=subprocess.PIPE, stderr=subprocess.PIPE)
            except (KeyError, OSError):
                # Fallback to sudo -u if launchctl fails
                try:
                    full_cmd = f"sudo -u {as_user} {' '.join(cmd)}"
                    proc = subprocess.Popen(full_cmd, shell=True, bufsize=-1,
                                            stdin=subprocess.PIPE,
                                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
                except Exception:
                    # Last resort: try without user switching
                    proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                                            stdin=subprocess.PIPE,
                                            stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        else:
            proc = subprocess.Popen(cmd, shell=False, bufsize=-1,
                                    stdin=subprocess.PIPE,
                                    stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        
        (output, unused_error) = proc.communicate()
        return output.decode("utf-8", errors="ignore").strip()
    except Exception:
        return None

def parse_app_sso_platform(output):
    """Parse the output of `app-sso platform -s`"""
    result = {}
    
    if not output:
        return result
    
    # The output appears to be structured text with JSON-like sections
    # Try to extract JSON blocks from each section
    sections = {}
    current_section = None
    json_block = []
    in_json_block = False
    last_token_key = None  # Track last key for SSO Tokens section
    
    lines = output.split('\n')
    i = 0
    while i < len(lines):
        line = lines[i]
        line_stripped = line.strip()
        
        if not line_stripped:
            i += 1
            continue
        
        # Detect section headers (e.g., "Device Configuration:")
        if line_stripped.endswith("Configuration:") or line_stripped == "SSO Tokens:":
            # Save previous section if we have one
            if current_section and json_block and current_section != 'sso_tokens':
                try:
                    json_str = '\n'.join(json_block)
                    sections[current_section] = json.loads(json_str)
                except (json.JSONDecodeError, ValueError):
                    pass
            
            # Start new section
            current_section = line_stripped.replace(":", "").replace(" ", "_").lower()
            json_block = []
            in_json_block = False
            last_token_key = None
            i += 1
            continue
        
        # Handle SSO Tokens section (special format)
        if current_section == 'sso_tokens':
            if "Received:" in line_stripped:
                last_token_key = 'token_received'
                # Check if value is on same line
                if ':' in line_stripped:
                    parts = line_stripped.split("Received:", 1)
                    if len(parts) > 1 and parts[1].strip():
                        result['token_received'] = parts[1].strip()
                        last_token_key = None
            elif "Expiration:" in line_stripped:
                last_token_key = 'token_expiration'
                # Check if value is on same line
                if ':' in line_stripped:
                    parts = line_stripped.split("Expiration:", 1)
                    if len(parts) > 1 and parts[1].strip():
                        exp_str = parts[1].strip()
                        result['token_expiration'] = exp_str.replace(' (Not Expired)', '').replace(' (Expired)', '')
                        result['token_expired'] = '(Expired)' in exp_str
                        last_token_key = None
            elif last_token_key and line_stripped and not line_stripped.startswith('{') and not line_stripped.startswith('}'):
                # Value is on next line
                if last_token_key == 'token_received':
                    result['token_received'] = line_stripped
                elif last_token_key == 'token_expiration':
                    exp_str = line_stripped
                    result['token_expiration'] = exp_str.replace(' (Not Expired)', '').replace(' (Expired)', '')
                    result['token_expired'] = '(Expired)' in exp_str
                last_token_key = None
            i += 1
            continue
        
        # Check if we're entering a JSON block
        if line_stripped.startswith('{'):
            in_json_block = True
            json_block = [line_stripped]
            i += 1
            continue
        
        # If we're in a JSON block, collect lines
        if in_json_block:
            json_block.append(line_stripped)
            # Check if JSON block ends
            if line_stripped.endswith('}') or line_stripped == '}':
                try:
                    json_str = '\n'.join(json_block)
                    if current_section:
                        sections[current_section] = json.loads(json_str)
                    in_json_block = False
                    json_block = []
                except (json.JSONDecodeError, ValueError):
                    pass
            i += 1
            continue
        
        i += 1
    
    # Save any remaining JSON block
    if current_section and json_block and current_section != 'sso_tokens':
        try:
            json_str = '\n'.join(json_block)
            sections[current_section] = json.loads(json_str)
        except (json.JSONDecodeError, ValueError):
            pass
    
    # Process collected sections
    if 'device_configuration' in sections:
        device = sections['device_configuration']
        result['registration_completed'] = device.get('registrationCompleted', False)
        result['authorization_enabled'] = device.get('authorizationEnabled', False)
        result['login_policy'] = device.get('loginPolicy', '')
        result['filevault_policy'] = device.get('fileVaultPolicy', '')
        result['login_frequency'] = device.get('loginFrequency', 0)
        result['protocol_version'] = device.get('protocolVersion', 0)
        result['version'] = device.get('version', 0)
        result['auth_grace_period_start'] = device.get('authGracePeriodStart', '')
        result['last_encryption_key_change'] = device.get('lastEncryptionKeyChange', '')
        result['offline_grace_period'] = device.get('offlineGracePeriod', '')
        result['require_auth_grace_period'] = device.get('requireAuthGracePeriod', '')
        result['unlock_policy'] = device.get('unlockPolicy', '')
    
    if 'login_configuration' in sections:
        login = sections['login_configuration']
        result['issuer'] = login.get('issuer', '')
        result['client_id'] = login.get('clientID', '')
    
    if 'user_configuration' in sections:
        user = sections['user_configuration']
        result['user_state'] = user.get('state', '')
        result['user_unique_identifier'] = user.get('uniqueIdentifier', '')
        result['last_login_date'] = user.get('lastLoginDate', '')
        # loginType is at the top level of user_configuration, not inside userLoginConfiguration
        result['login_type'] = user.get('loginType', '')
        user_login = user.get('userLoginConfiguration', {})
        if isinstance(user_login, dict):
            result['login_user_name'] = user_login.get('loginUserName', '')
    
    # Debug: if we got sections but no results, try alternative parsing
    if not result and sections:
        # Try to extract data directly from sections
        for section_name, section_data in sections.items():
            if isinstance(section_data, dict):
                # Process device configuration
                if 'registrationCompleted' in section_data:
                    result['registration_completed'] = section_data.get('registrationCompleted', False)
                    result['authorization_enabled'] = section_data.get('authorizationEnabled', False)
                    result['login_policy'] = section_data.get('loginPolicy', '')
                    result['filevault_policy'] = section_data.get('fileVaultPolicy', '')
                    result['login_frequency'] = section_data.get('loginFrequency', 0)
                    result['protocol_version'] = section_data.get('protocolVersion', 0)
                    result['version'] = section_data.get('version', 0)
                    result['auth_grace_period_start'] = section_data.get('authGracePeriodStart', '')
                    result['last_encryption_key_change'] = section_data.get('lastEncryptionKeyChange', '')
                    result['offline_grace_period'] = section_data.get('offlineGracePeriod', '')
                    result['require_auth_grace_period'] = section_data.get('requireAuthGracePeriod', '')
                    result['unlock_policy'] = section_data.get('unlockPolicy', '')
                # Process login configuration
                if 'issuer' in section_data:
                    result['issuer'] = section_data.get('issuer', '')
                    result['client_id'] = section_data.get('clientID', '')
                # Process user configuration
                if 'state' in section_data:
                    result['user_state'] = section_data.get('state', '')
                    result['user_unique_identifier'] = section_data.get('uniqueIdentifier', '')
                    result['last_login_date'] = section_data.get('lastLoginDate', '')
                    # loginType is at the top level of user_configuration, not inside userLoginConfiguration
                    result['login_type'] = section_data.get('loginType', '')
                    user_login = section_data.get('userLoginConfiguration', {})
                    if isinstance(user_login, dict):
                        result['login_user_name'] = user_login.get('loginUserName', '')
    
    return result

def parse_json_data(data):
    """Parse JSON data from app-sso platform -s"""
    result = {}
    
    # Device Configuration
    if 'Device Configuration' in data or isinstance(data, dict):
            device_config = data.get('Device Configuration', {}) if isinstance(data, dict) else data
            if isinstance(device_config, dict):
                result['registration_completed'] = device_config.get('registrationCompleted', False)
                result['authorization_enabled'] = device_config.get('authorizationEnabled', False)
                result['login_policy'] = device_config.get('loginPolicy', '')
                result['filevault_policy'] = device_config.get('fileVaultPolicy', '')
                result['login_frequency'] = device_config.get('loginFrequency', 0)
                result['protocol_version'] = device_config.get('protocolVersion', 0)
                result['version'] = device_config.get('version', 0)
                result['auth_grace_period_start'] = device_config.get('authGracePeriodStart', '')
                result['last_encryption_key_change'] = device_config.get('lastEncryptionKeyChange', '')
                result['offline_grace_period'] = device_config.get('offlineGracePeriod', '')
                result['require_auth_grace_period'] = device_config.get('requireAuthGracePeriod', '')
                result['unlock_policy'] = device_config.get('unlockPolicy', '')
    
    # Login Configuration
    login_config = data.get('Login Configuration', {}) if isinstance(data, dict) else {}
    if isinstance(login_config, dict):
        result['issuer'] = login_config.get('issuer', '')
        result['client_id'] = login_config.get('clientID', '')
    
    # User Configuration
    user_config = data.get('User Configuration', {}) if isinstance(data, dict) else {}
    if isinstance(user_config, dict):
        result['user_state'] = user_config.get('state', '')
        result['user_unique_identifier'] = user_config.get('uniqueIdentifier', '')
        result['last_login_date'] = user_config.get('lastLoginDate', '')
        # loginType is at the top level of User Configuration, not inside userLoginConfiguration
        result['login_type'] = user_config.get('loginType', '')
        
        user_login_config = user_config.get('userLoginConfiguration', {})
        if isinstance(user_login_config, dict):
            result['login_user_name'] = user_login_config.get('loginUserName', '')
    
    # SSO Tokens
    sso_tokens = data.get('SSO Tokens', {}) if isinstance(data, dict) else {}
    if isinstance(sso_tokens, dict):
        result['token_received'] = sso_tokens.get('Received', '')
        result['token_expiration'] = sso_tokens.get('Expiration', '')
        result['token_expired'] = sso_tokens.get('Expiration', '').endswith('(Expired)')
    
    return result

def get_psso_data(username=None):
    """Get PSSO data using app-sso platform -s"""
    result = {}
    
    if not os.path.exists('/usr/bin/app-sso'):
        return result
    
    # Run app-sso platform -s command as the logged-in user
    # This is critical because app-sso needs to access user-specific PSSO data
    output = run_command(['/usr/bin/app-sso', 'platform', '-s'], as_user=username)
    
    if not output:
        return result
    
    # Parse the output (handles both JSON and structured text)
    result = parse_app_sso_platform(output)
    
    # If we didn't get results, try parsing as pure JSON
    if not result:
        try:
            if output.strip().startswith('{'):
                json_data = json.loads(output)
                result = parse_json_data(json_data)
        except (json.JSONDecodeError, ValueError):
            pass
    
    # Parse token expiration status if not already set
    if 'token_expiration' in result and 'token_expired' not in result:
        expiration_str = result['token_expiration']
        if expiration_str:
            # Check if expired
            if '(Expired)' in expiration_str or '(Not Expired)' in expiration_str:
                result['token_expired'] = '(Expired)' in expiration_str
                # Clean up expiration string
                result['token_expiration'] = expiration_str.replace(' (Expired)', '').replace(' (Not Expired)', '')
            else:
                # Try to parse datetime and check if expired
                try:
                    # Parse ISO format datetime (handle both with and without timezone)
                    exp_str = expiration_str.replace('Z', '+00:00')
                    if '+' in exp_str or exp_str.count('-') >= 3:
                        exp_date = datetime.fromisoformat(exp_str)
                        now = datetime.now(exp_date.tzinfo) if exp_date.tzinfo else datetime.now()
                        result['token_expired'] = exp_date < now
                    else:
                        result['token_expired'] = False
                except Exception:
                    result['token_expired'] = False
    
    # Convert boolean strings to actual booleans
    bool_fields = ['registration_completed', 'authorization_enabled']
    for field in bool_fields:
        if field in result:
            if isinstance(result[field], str):
                result[field] = result[field].lower() in ['true', '1', 'yes']
            elif isinstance(result[field], bool):
                pass  # Already boolean
            else:
                result[field] = bool(result[field])
    
    # Ensure token_expired is boolean
    if 'token_expired' in result:
        if isinstance(result['token_expired'], str):
            result['token_expired'] = result['token_expired'].lower() in ['true', '1', 'yes']
        elif not isinstance(result['token_expired'], bool):
            result['token_expired'] = bool(result['token_expired'])
    
    # Convert numeric fields
    numeric_fields = ['login_frequency', 'protocol_version', 'version']
    for field in numeric_fields:
        if field in result and isinstance(result[field], str):
            try:
                result[field] = int(result[field])
            except ValueError:
                result[field] = 0
    
    return result

def main():
    """Main"""
    # Check if user is logged in
    username = get_logged_in_user()
    if not username:
        # No user logged in, exit silently (this is expected when no user is logged in)
        sys.exit(0)
    
    # Get PSSO data (must run as the logged-in user)
    result = get_psso_data(username=username)
    
    # Write results to cache
    cachedir = '%s/cache' % os.path.dirname(os.path.realpath(__file__))
    if not os.path.exists(cachedir):
        os.makedirs(cachedir)
    
    output_plist = os.path.join(cachedir, 'psso.plist')
    try:
        with open(output_plist, 'wb') as fp:
            plistlib.dump(result, fp, fmt=plistlib.FMT_XML)
    except Exception as e:
        # Fallback for older Python versions
        try:
            plistlib.writePlist(result, output_plist)
        except Exception:
            pass

if __name__ == "__main__":
    main()

