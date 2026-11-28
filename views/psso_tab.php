<div id="psso-tab"></div>

<div id="lister" style="font-size: large; float: right;">
    <a href="/show/listing/psso/psso" title="List">
        <i class="btn btn-default tab-btn fa fa-list-alt"></i>
    </a>
</div>
<div id="report_btn" style="font-size: large; float: right;">
    <a href="/show/report/psso/psso_report" title="Report">
        <i class="btn btn-default tab-btn fa fa-bar-chart-o"></i>
    </a>
</div>
<h2><i class="fa fa-user-shield"></i> <span data-i18n="psso.psso"></span></h2>
<div id="psso-msg" data-i18n="listing.loading" class="col-lg-12 text-center"></div>


<script>
$(document).on('appReady', function(){
    var esc = function(s) {
        return $('<div>').text(s == null ? '' : String(s)).html();
    };

    $.getJSON(appUrl + '/module/psso/get_tab_data/' + serialNumber, function(d){
        if( ! d ||  d['registration_completed'] == null){
            // Change loading message to no data
            $('#psso-msg').text(i18n.t('no_data'));

        } else {

            // Hide loading/no data message
            $('#psso-msg').text('');

            // Generate rows from data
            var rows = ''
            var policyRows = '' // Store policy rows separately to display together
            var policyFields = ['login_policy', 'filevault_policy', 'unlock_policy']
            
            // Helper function to format policy text
            function formatPolicyText(policy) {
                if (!policy || policy === '' || policy === null) {
                    return '';
                }
                // Convert "AttemptAuthentication (1)" to "Attempt IdP Authentication"
                if (policy.indexOf('AttemptAuthentication') !== -1) {
                    return 'Attempt IdP Authentication';
                }
                // Convert "None (0)" to "Local Authentication"
                else if (policy === 'None (0)' || policy.indexOf('None (') !== -1) {
                    return 'Local Authentication';
                }
                // For other patterns, remove the number part and format
                else {
                    // Remove trailing " (number)" pattern
                    var cleaned = policy.replace(/\s*\(\d+\)\s*$/, '');
                    // Add space before capital letters (camelCase to Title Case)
                    cleaned = cleaned.replace(/([a-z])([A-Z])/g, '$1 $2');
                    return cleaned;
                }
            }
            
            // Helper function to format login type text
            function formatLoginTypeText(loginType) {
                if (!loginType || loginType === '' || loginType === null) {
                    return '';
                }
                // Convert "POLoginTypePassword (1)" to "Password"
                if (loginType.indexOf('POLoginTypePassword') !== -1) {
                    return 'Password';
                }
                // For other patterns, remove "POLoginType" prefix and number suffix, then format
                else {
                    // Remove "POLoginType" prefix if present
                    var cleaned = loginType.replace(/^POLoginType/, '');
                    // Remove trailing " (number)" pattern
                    cleaned = cleaned.replace(/\s*\(\d+\)\s*$/, '');
                    // Add space before capital letters (camelCase to Title Case)
                    cleaned = cleaned.replace(/([a-z])([A-Z])/g, '$1 $2');
                    return cleaned;
                }
            }
            
            for (var prop in d){
                // Skip policy fields - we'll handle them separately
                if (policyFields.indexOf(prop) !== -1) {
                    if (d[prop] && d[prop] !== '' && d[prop] != null) {
                        var formattedPolicy = formatPolicyText(d[prop]);
                        if (formattedPolicy !== '') {
                            policyRows = policyRows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(formattedPolicy)+'</td></tr>';
                        }
                    }
                    continue;
                }
                
                // Do nothing for empty values to blank them
                if ((d[prop] == '' || d[prop] == null) && d[prop] != "0"){
                    rows = rows

                // Format booleans
                } else if((prop == 'registration_completed' || prop == 'authorization_enabled') && d[prop] == 1){
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-success">'+i18n.t('yes')+'</span></td></tr>';
                } else if((prop == 'registration_completed' || prop == 'authorization_enabled') && d[prop] == 0){
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-danger">'+i18n.t('no')+'</span></td></tr>';
                } else if(prop == 'token_expired' && d[prop] == 1){
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-warning">'+i18n.t('yes')+'</span></td></tr>';
                } else if(prop == 'token_expired' && d[prop] == 0){
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-success">'+i18n.t('no')+'</span></td></tr>';

                // Format login type
                } else if(prop == 'login_type' && d[prop]){
                    var formattedLoginType = formatLoginTypeText(d[prop]);
                    if (formattedLoginType !== '') {
                        rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(formattedLoginType)+'</td></tr>';
                    }

                // Format login frequency (convert seconds to hours)
                } else if(prop == 'login_frequency' && d[prop] >= 0){
                    var hours = Math.floor(d[prop] / 3600);
                    var formattedTime = hours + ' hours';
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(formattedTime)+'</td></tr>';

                // Format user state (Normal = green, others = yellow)
                } else if(prop == 'user_state' && d[prop]){
                    var state = String(d[prop]);
                    if (state === 'POUserStateNormal (0)' || state.indexOf('POUserStateNormal') !== -1) {
                        rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-success">Normal</span></td></tr>';
                    } else {
                        rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span class="label label-warning">'+esc(state)+'</span></td></tr>';
                    }

                // Format date fields (ISO format strings)
                } else if((prop == 'token_expiration' || prop == 'token_received' || prop == 'last_login_date' || prop == 'auth_grace_period_start' || prop == 'last_encryption_key_change') && d[prop]){
                    try {
                        var date = moment(d[prop]);
                        if (date.isValid()) {
                            rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td><span title="'+esc(date.format('llll'))+'">'+esc(date.fromNow())+'</span></td></tr>';
                        } else {
                            rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(d[prop])+'</td></tr>';
                        }
                    } catch(e) {
                        rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(d[prop])+'</td></tr>';
                    }

                // Else, build out rows 
                } else {
                    rows = rows + '<tr><th>'+i18n.t('psso.'+prop)+'</th><td>'+esc(d[prop])+'</td></tr>';
                }
            }
            
            // Append policy rows together at the end (Login Policy, FileVault Policy, Unlock Policy)
            rows = rows + policyRows

            $('#psso-tab')
                .append($('<div style="max-width:550px;">')
                    .append($('<table>')
                        .addClass('table table-striped table-condensed')
                        .append($('<tbody>')
                            .append(rows))))
        }
    });
});
</script>

