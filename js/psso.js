var formatPSSOBoolean = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    colvar = colvar == '1' ? '<span class="label label-success">'+i18n.t('yes')+'</span>' :
    (colvar === '0' ? '<span class="label label-danger">'+i18n.t('no')+'</span>' : colvar)
    col.html(colvar)
}

// Token expired formatter (inverted logic - No = success/green, Yes = warning/yellow)
var formatPSSOTokenExpired = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        colvar = col.text();
    colvar = colvar == '1' ? '<span class="label label-warning">'+i18n.t('yes')+'</span>' :
    (colvar === '0' ? '<span class="label label-success">'+i18n.t('no')+'</span>' : colvar)
    col.html(colvar)
}

// Date formatter for relative dates (ISO format strings)
var formatPSSODate = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        dateStr = col.text().trim();
    
    if (!dateStr || dateStr === '' || dateStr === 'null' || dateStr === 'NULL') {
        col.html('');
        return;
    }
    
    try {
        // Parse ISO date string (e.g., "2025-12-06T00:07:02Z")
        var date = moment(dateStr);
        if (date.isValid()) {
            col.html('<span title="' + date.format('llll') + '">' + date.fromNow() + '</span>');
        } else {
            col.html(dateStr);
        }
    } catch (e) {
        col.html(dateStr);
    }
}

// User state formatter (Normal = green, others = yellow)
var formatPSSOUserState = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        state = col.text().trim();
    
    if (!state || state === '' || state === 'null' || state === 'NULL') {
        col.html('');
        return;
    }
    
    // Check if it's "POUserStateNormal (0)"
    if (state === 'POUserStateNormal (0)' || state.indexOf('POUserStateNormal') !== -1) {
        col.html('<span class="label label-success">Normal</span>');
    } else {
        col.html('<span class="label label-warning">' + state + '</span>');
    }
}

// Policy formatter (converts "AttemptAuthentication (1)" to "Attempt Authentication", "None (0)" to "None")
var formatPSSOPolicy = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        policy = col.text().trim();
    
    if (!policy || policy === '' || policy === 'null' || policy === 'NULL') {
        col.html('');
        return;
    }
    
    // Convert "AttemptAuthentication (1)" to "Attempt IdP Authentication"
    if (policy.indexOf('AttemptAuthentication') !== -1) {
        col.html('Attempt IdP Authentication');
    }
    // Convert "None (0)" to "Local Authentication"
    else if (policy === 'None (0)' || policy.indexOf('None (') !== -1) {
        col.html('Local Authentication');
    }
    // For other patterns like "Something (number)", remove the number part and format
    else {
        // Remove trailing " (number)" pattern
        var cleaned = policy.replace(/\s*\(\d+\)\s*$/, '');
        // Add space before capital letters (camelCase to Title Case)
        cleaned = cleaned.replace(/([a-z])([A-Z])/g, '$1 $2');
        col.html(cleaned);
    }
}

// Login type formatter (converts "POLoginTypePassword (1)" to "Password")
var formatPSSOLoginType = function(colNumber, row){
    var col = $('td:eq('+colNumber+')', row),
        loginType = col.text().trim();
    
    if (!loginType || loginType === '' || loginType === 'null' || loginType === 'NULL') {
        col.html('');
        return;
    }
    
    // Convert "POLoginTypePassword (1)" to "Password"
    if (loginType.indexOf('POLoginTypePassword') !== -1) {
        col.html('Password');
    }
    // For other patterns, remove "POLoginType" prefix and number suffix, then format
    else {
        // Remove "POLoginType" prefix if present
        var cleaned = loginType.replace(/^POLoginType/, '');
        // Remove trailing " (number)" pattern
        cleaned = cleaned.replace(/\s*\(\d+\)\s*$/, '');
        // Add space before capital letters (camelCase to Title Case)
        cleaned = cleaned.replace(/([a-z])([A-Z])/g, '$1 $2');
        col.html(cleaned);
    }
}

// Token expired filter for widget search components
var psso_token_expired_filter = function(colNumber, d) {
    // Look for 'token_expired_yes' keyword - expired tokens (token_expired = 1)
    if (d.search.value == 'token_expired_yes') {
        // Add column specific search - exact match for 1
        d.columns[colNumber].search.value = '= 1';
        // Clear global search
        d.search.value = '';
    }
    
    // Look for 'token_expired_no' keyword - valid tokens (token_expired = 0)
    if (d.search.value == 'token_expired_no') {
        // Add column specific search - exact match for 0
        d.columns[colNumber].search.value = '= 0';
        // Clear global search
        d.search.value = '';
    }
}

var psso_registration_filter = function(colNumber, d) {
    if (d.search.value == 'registration_yes') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'registration_no') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
}

var psso_authorization_filter = function(colNumber, d) {
    if (d.search.value == 'authorization_yes') {
        d.columns[colNumber].search.value = '= 1';
        d.search.value = '';
    } else if (d.search.value == 'authorization_no') {
        d.columns[colNumber].search.value = '= 0';
        d.search.value = '';
    }
}

var psso_user_state_filter = function(colNumber, d) {
    if (d.search.value == 'user_state_normal') {
        d.columns[colNumber].search.value = '%POUserStateNormal%';
        d.search.value = '';
    } else if (d.search.value == 'user_state_other') {
        // Exact common Normal form; other Normal spellings may still appear.
        d.columns[colNumber].search.value = '!= POUserStateNormal (0)';
        d.search.value = '';
    }
}

// Handle hash-based filtering for token_expired status
$(document).on('appReady', function(e, lang) {
    // Wait for table to be initialized, then convert hash to search value
    setTimeout(function() {
        var oTable = $('.table').DataTable();
        if (oTable && window.location.hash.substring(1)) {
            var hash = decodeURIComponent(window.location.hash.substring(1));
            // Convert hash to search value - this will trigger the filter function
            oTable.fnFilter(hash);
        }
    }, 200);
});

