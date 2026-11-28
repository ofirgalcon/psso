<?php

/** @var \Illuminate\Database\Eloquent\Factory $factory */
$factory->define(Psso_model::class, function (Faker\Generator $faker) {
    $registered = $faker->boolean(80);
    $fmtU = function ($weight, $from, $to = 'now') use ($faker) {
        $dt = $faker->optional($weight)->dateTimeBetween($from, $to);
        return $dt ? $dt->format('U') : null;
    };

    return [
        'registration_completed' => $registered ? 1 : 0,
        'authorization_enabled' => $registered ? 1 : 0,
        'user_state' => $registered
            ? $faker->randomElement(['registered', 'active', 'needs_reauth'])
            : 'not_registered',
        'token_expired' => $faker->boolean(15) ? 1 : 0,
        'token_expiration' => $fmtU(0.7, 'now', '+90 days'),
        'token_received' => $fmtU(0.7, '-30 days'),
        'issuer' => $faker->optional(0.8)->randomElement([
            'https://login.microsoftonline.com/',
            'https://login.okta.com/',
        ]),
        'client_id' => $registered ? strtolower($faker->uuid) : null,
        'user_unique_identifier' => $registered ? strtolower($faker->uuid) : null,
        'login_user_name' => $registered ? $faker->randomElement(['demo', 'labadmin', 'office']) : null,
        'login_type' => $faker->optional(0.7)->randomElement(['password', 'password_and_biometric']),
        'last_login_date' => $fmtU(0.6, '-14 days'),
        'login_policy' => $faker->optional(0.5)->randomElement(['AttemptAuthentication', 'AttemptAuthenticationThenPassword']),
        'filevault_policy' => $faker->optional(0.5)->randomElement(['RequireFileVault', 'AllowFileVault']),
        'login_frequency' => $faker->optional(0.5)->randomElement(['everyLogin', 'everyUnlock']),
        'protocol_version' => $faker->optional(0.6)->randomElement(['1.0', '2.0']),
        'version' => $faker->optional(0.6)->numerify('#.#.#'),
        'auth_grace_period_start' => $fmtU(0.2, '-7 days'),
        'last_encryption_key_change' => $fmtU(0.3, '-180 days'),
        'offline_grace_period' => $faker->optional(0.4)->numberBetween(0, 90),
        'require_auth_grace_period' => $faker->optional(0.3)->numberBetween(0, 30),
        'unlock_policy' => $faker->optional(0.5)->randomElement(['BiometricOrPassword', 'Password']),
    ];
});
