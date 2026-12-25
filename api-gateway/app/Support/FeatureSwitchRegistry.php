<?php

namespace App\Support;

use Illuminate\Http\Request;

class FeatureSwitchRegistry
{
    /**
     * Central static catalog of all CardNest API functionalities grouped by domain.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function groups(): array
    {
        return [
            [
                'key' => 'auth_registration',
                'label' => 'User Registration & Authentication',
                'description' => 'Signup, login, and authenticated user profile resolution.',
                'service' => 'Auth Service / Gateway',
                'endpoints' => [
                    [
                        'key' => 'auth.signup',
                        'label' => 'User Registration (Signup)',
                        'method' => 'POST',
                        'route' => '/api/auth/signup',
                    ],
                    [
                        'key' => 'auth.login',
                        'label' => 'User Login',
                        'method' => 'POST',
                        'route' => '/api/auth/login',
                    ],
                    [
                        'key' => 'auth.user',
                        'label' => 'Get Authenticated User Profile',
                        'method' => 'GET',
                        'route' => '/api/auth/user',
                    ],
                ],
            ],
            [
                'key' => 'encryption_scan_tokens',
                'label' => 'Encryption, Decryption & Scan Tokens',
                'description' => 'AES-256 + JWT scan token wrapping/unwrapping and encrypted card payload transfer.',
                'service' => 'Subscriptions & Scan',
                'endpoints' => [
                    [
                        'key' => 'scan.generate_token',
                        'label' => 'Generate Encrypted Scan Token (AES-256 + JWT)',
                        'method' => 'ANY',
                        'route' => '/api/merchantscan/*',
                    ],
                    [
                        'key' => 'scan.create_token',
                        'label' => 'Create Customer Scan Token (AES-256)',
                        'method' => 'POST',
                        'route' => '/api/scan/token',
                    ],
                    [
                        'key' => 'scan.decode_token',
                        'label' => 'Decrypt / Decode Auth Token (AES-256 Decrypt)',
                        'method' => 'POST',
                        'route' => '/api/scan/decodeToken',
                    ],
                    [
                        'key' => 'scan.submit_encrypted',
                        'label' => 'Submit Encrypted Card Data',
                        'method' => 'POST',
                        'route' => '/api/scan/submitEncryptedData',
                    ],
                    [
                        'key' => 'scan.get_encrypted',
                        'label' => 'Retrieve Encrypted Card Data',
                        'method' => 'POST',
                        'route' => '/api/scan/getEncryptedData',
                    ],
                ],
            ],
            [
                'key' => 'card_scans',
                'label' => 'Card Scans & Merchant Scan Info',
                'description' => 'Recording scans, querying scan history, and managing merchant scan configuration.',
                'service' => 'Subscriptions & Scan',
                'endpoints' => [
                    [
                        'key' => 'scans.update_card_scan',
                        'label' => 'Record / Update Card Scan',
                        'method' => 'ANY',
                        'route' => '/api/UpdateCardScan',
                    ],
                    [
                        'key' => 'scans.get_card_scans',
                        'label' => 'Get Merchant Card Scans',
                        'method' => 'GET',
                        'route' => '/api/merchant/getCardScans',
                    ],
                    [
                        'key' => 'scans.get_merchant_scan_info',
                        'label' => 'Get Merchant Scan Info',
                        'method' => 'ANY',
                        'route' => '/api/getmerchantscanInfo',
                    ],
                    [
                        'key' => 'scans.update_merchant_scan_info',
                        'label' => 'Update Merchant Scan Info',
                        'method' => 'ANY',
                        'route' => '/api/updateMerchantScanInfo',
                    ],
                    [
                        'key' => 'scans.other_scan_routes',
                        'label' => 'Other Scan Routes (Fallback)',
                        'method' => 'ANY',
                        'route' => '/api/scan/*',
                    ],
                ],
            ],
            [
                'key' => 'merchant_admin_iam',
                'label' => 'Merchant Admin IAM (Additional Admins)',
                'description' => 'Manage sub-admin accounts, granular permissions, and active/inactive revocation.',
                'service' => 'Auth Service',
                'endpoints' => [
                    [
                        'key' => 'iam.list_admins',
                        'label' => 'List Additional Admins',
                        'method' => 'GET',
                        'route' => '/api/merchant/admins',
                    ],
                    [
                        'key' => 'iam.create_admin',
                        'label' => 'Create Additional Admin',
                        'method' => 'POST',
                        'route' => '/api/merchant/admins',
                    ],
                    [
                        'key' => 'iam.show_admin',
                        'label' => 'View Single Additional Admin',
                        'method' => 'GET',
                        'route' => '/api/merchant/admins/{id}',
                    ],
                    [
                        'key' => 'iam.update_permissions',
                        'label' => 'Update Admin Permissions',
                        'method' => 'PUT',
                        'route' => '/api/merchant/admins/{id}/permissions',
                    ],
                    [
                        'key' => 'iam.update_status',
                        'label' => 'Toggle Admin Active/Inactive Status',
                        'method' => 'PATCH',
                        'route' => '/api/merchant/admins/{id}/status',
                    ],
                    [
                        'key' => 'iam.delete_admin',
                        'label' => 'Delete Additional Admin',
                        'method' => 'DELETE',
                        'route' => '/api/merchant/admins/{id}',
                    ],
                    [
                        'key' => 'iam.other',
                        'label' => 'Other Merchant Admin Routes (Fallback)',
                        'method' => 'ANY',
                        'route' => '/api/merchant/admins/*',
                    ],
                ],
            ],
            [
                'key' => 'business_profile_kyc',
                'label' => 'Business Profile & KYC Verification',
                'description' => 'Merchant KYC submissions, verification status checks, and admin approval decisions.',
                'service' => 'Auth Service',
                'endpoints' => [
                    [
                        'key' => 'kyc.verification_status',
                        'label' => 'Business Verification Status',
                        'method' => 'GET',
                        'route' => '/api/business-profile/business-verification-status',
                    ],
                    [
                        'key' => 'kyc.decision',
                        'label' => 'Admin Approve / Reject Business Profile',
                        'method' => 'POST',
                        'route' => '/api/business-profile/decision',
                    ],
                    [
                        'key' => 'kyc.approved_profiles',
                        'label' => 'List Approved Business Profiles',
                        'method' => 'GET',
                        'route' => '/api/business-profile/approved',
                    ],
                    [
                        'key' => 'kyc.submit_profile',
                        'label' => 'Submit / Create Business Profile',
                        'method' => 'POST',
                        'route' => '/api/business-profile',
                    ],
                    [
                        'key' => 'kyc.list_profiles',
                        'label' => 'List Business Profiles',
                        'method' => 'GET',
                        'route' => '/api/business-profile',
                    ],
                    [
                        'key' => 'kyc.other',
                        'label' => 'Other Business Profile Routes (Fallback)',
                        'method' => 'ANY',
                        'route' => '/api/business-profile/*',
                    ],
                ],
            ],
            [
                'key' => 'subscriptions_packages',
                'label' => 'Subscriptions & Packages',
                'description' => 'Public packages, subscription lookups, custom pricing, renewals, and billing history.',
                'service' => 'Subscriptions & Scan',
                'endpoints' => [
                    [
                        'key' => 'subs.list_packages',
                        'label' => 'List Public Packages',
                        'method' => 'GET',
                        'route' => '/api/Packages',
                    ],
                    [
                        'key' => 'subs.manage_packages',
                        'label' => 'Show / Update Packages',
                        'method' => 'ANY',
                        'route' => '/api/Packages/*',
                    ],
                    [
                        'key' => 'subs.get_subscription',
                        'label' => 'Get Subscription by User/Merchant',
                        'method' => 'GET',
                        'route' => '/api/Subscriptions/GetByUserIDorMerchantID',
                    ],
                    [
                        'key' => 'subs.custom_pricing',
                        'label' => 'Custom Package Pricing',
                        'method' => 'POST',
                        'route' => '/api/Subscriptions/customPackagePricing',
                    ],
                    [
                        'key' => 'subs.setup_renewal',
                        'label' => 'Setup Auto-Renewal',
                        'method' => 'POST',
                        'route' => '/api/Subscriptions/setup-renewal',
                    ],
                    [
                        'key' => 'subs.old_subscriptions',
                        'label' => 'Get Old Subscriptions History',
                        'method' => 'GET',
                        'route' => '/api/merchant/getOldSubscriptions',
                    ],
                    [
                        'key' => 'subs.other_subscription_routes',
                        'label' => 'Other Subscription Routes (Fallback)',
                        'method' => 'ANY',
                        'route' => '/api/Subscriptions/*',
                    ],
                ],
            ],
            [
                'key' => 'features_preferences',
                'label' => 'Security Features, Display & Preferences',
                'description' => 'Card verification features, card preferences, screen detection, display info, and docs.',
                'service' => 'Subscriptions / Auth',
                'endpoints' => [
                    [
                        'key' => 'feat.get_features',
                        'label' => 'Get Merchant Security Features',
                        'method' => 'ANY',
                        'route' => '/api/feature/get',
                    ],
                    [
                        'key' => 'feat.store_feature',
                        'label' => 'Store Security Features',
                        'method' => 'ANY',
                        'route' => '/api/feature/store, POST /api/scan/storeFeature',
                    ],
                    [
                        'key' => 'feat.card_preferences',
                        'label' => 'Get / Update Card Preferences',
                        'method' => 'ANY',
                        'route' => '/api/merchant/card-preferences',
                    ],
                    [
                        'key' => 'feat.screen_detection',
                        'label' => 'Screen Detection Preference',
                        'method' => 'POST',
                        'route' => '/api/preferences/screen-detection',
                    ],
                    [
                        'key' => 'feat.display_info_get',
                        'label' => 'Get Merchant Display Info',
                        'method' => 'GET',
                        'route' => '/api/getmerchantDisplayInfo',
                    ],
                    [
                        'key' => 'feat.display_info_update',
                        'label' => 'Update Merchant Display Info',
                        'method' => 'ANY',
                        'route' => '/api/updateMerchantDisplayInfo',
                    ],
                    [
                        'key' => 'feat.documentation',
                        'label' => 'Get Merchant Documentation',
                        'method' => 'ANY',
                        'route' => '/api/getDocumentation',
                    ],
                ],
            ],
            [
                'key' => 'devices_locations_ips',
                'label' => 'Devices, Locations & Merchant Extras',
                'description' => 'Device telemetry, merchant geolocation tracking, user details, and merchant fallback.',
                'service' => 'Auth / Subscriptions',
                'endpoints' => [
                    [
                        'key' => 'dev.store_device_info',
                        'label' => 'Store Device Info (Public)',
                        'method' => 'POST',
                        'route' => '/api/device-info',
                    ],
                    [
                        'key' => 'dev.store_user_device_info',
                        'label' => 'Store User Device Info (Auth)',
                        'method' => 'POST',
                        'route' => '/api/user-device-info',
                    ],
                    [
                        'key' => 'dev.get_merchant_devices',
                        'label' => 'Get Devices by Merchant',
                        'method' => 'GET',
                        'route' => '/api/device/merchant/{merchantId}',
                    ],
                    [
                        'key' => 'dev.get_all_devices',
                        'label' => 'List All Devices',
                        'method' => 'GET',
                        'route' => '/api/devices',
                    ],
                    [
                        'key' => 'dev.store_location',
                        'label' => 'Store Merchant Location',
                        'method' => 'POST',
                        'route' => '/api/merchant-location',
                    ],
                    [
                        'key' => 'dev.get_merchant_locations',
                        'label' => 'Get Locations by Merchant',
                        'method' => 'GET',
                        'route' => '/api/location/merchant/{merchantId}',
                    ],
                    [
                        'key' => 'dev.get_all_locations',
                        'label' => 'List All Locations',
                        'method' => 'GET',
                        'route' => '/api/locations',
                    ],
                    [
                        'key' => 'dev.user_details',
                        'label' => 'Get User Details with Locations',
                        'method' => 'GET',
                        'route' => '/api/user/{merchantId}/details',
                    ],
                    [
                        'key' => 'dev.save_blocked_ip',
                        'label' => 'Save Merchant IPv4 Address',
                        'method' => 'POST',
                        'route' => '/api/merchant/blocked-ips',
                    ],
                    [
                        'key' => 'dev.get_blocked_ips',
                        'label' => 'Get Merchant IPv4 Address(es)',
                        'method' => 'GET',
                        'route' => '/api/merchant/blocked-ips',
                    ],
                    [
                        'key' => 'dev.merchant_other',
                        'label' => 'Other Merchant Routes (Catch-All)',
                        'method' => 'ANY',
                        'route' => '/api/merchant/*',
                    ],
                ],
            ],
            [
                'key' => 'superadmin_endpoints',
                'label' => 'Super Admin Endpoints',
                'description' => 'Global scan audits, documentation management, subadmin access, and enterprise sub-businesses.',
                'service' => 'Subscriptions & Scan',
                'endpoints' => [
                    [
                        'key' => 'admin.access_all_scans',
                        'label' => 'Access All Scans & Scan Details',
                        'method' => 'GET',
                        'route' => '/api/superadmin/access-all-scans*',
                    ],
                    [
                        'key' => 'admin.old_subscriptions',
                        'label' => 'Access All Old Subscriptions',
                        'method' => 'GET',
                        'route' => '/api/superadmin/access-all-old-subscriptions',
                    ],
                    [
                        'key' => 'admin.documentation',
                        'label' => 'Superadmin Documentation',
                        'method' => 'POST/GET',
                        'route' => '/api/superadmin/uploadDocumentation, getDocumentation',
                    ],
                    [
                        'key' => 'admin.grant_subadmin',
                        'label' => 'Grant Subadmin Access',
                        'method' => 'POST',
                        'route' => '/api/superadmin/grant-subadmin-access',
                    ],
                    [
                        'key' => 'admin.store_show',
                        'label' => 'Store / Show Superadmin Profiles',
                        'method' => 'POST/GET',
                        'route' => '/api/superadmin/store, show',
                    ],
                    [
                        'key' => 'admin.sub_businesses',
                        'label' => 'Enterprise & Sub-Business Management',
                        'method' => 'POST/GET',
                        'route' => '/api/superadmin/sub-business-store, get-sub-business, get-enterprise-sub-business',
                    ],
                    [
                        'key' => 'admin.other_superadmin',
                        'label' => 'Other Super Admin Routes (Fallback)',
                        'method' => 'ANY',
                        'route' => '/api/superadmin/*',
                    ],
                ],
            ],
            [
                'key' => 'internal_endpoints',
                'label' => 'Internal Admin Proxy Endpoints',
                'description' => 'Admin-authenticated internal microservice proxy endpoints routed via the gateway.',
                'service' => 'Auth Service',
                'endpoints' => [
                    [
                        'key' => 'internal.all',
                        'label' => 'Internal Gateway Proxy Routes',
                        'method' => 'ANY',
                        'route' => '/api/internal/*',
                    ],
                ],
            ],
        ];
    }

    /**
     * Ordered route matchers: specific routes MUST precede wildcard fallbacks.
     *
     * @return array<int, array{group: string, endpoint: string, methods: array<int, string>, pattern: string}>
     */
    private static function matchers(): array
    {
        return [
            // 1. Auth & Registration
            ['group' => 'auth_registration', 'endpoint' => 'auth.signup', 'methods' => ['POST'], 'pattern' => '#^api/auth/signup$#'],
            ['group' => 'auth_registration', 'endpoint' => 'auth.login', 'methods' => ['POST'], 'pattern' => '#^api/auth/login$#'],
            ['group' => 'auth_registration', 'endpoint' => 'auth.user', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/auth/user$#'],

            // 2. Encryption, Decryption & Scan Tokens (explicit /api/scan/* before fallback)
            ['group' => 'encryption_scan_tokens', 'endpoint' => 'scan.generate_token', 'methods' => ['*'], 'pattern' => '#^api/merchantscan(/.*)?$#'],
            ['group' => 'encryption_scan_tokens', 'endpoint' => 'scan.create_token', 'methods' => ['POST'], 'pattern' => '#^api/scan/token$#'],
            ['group' => 'encryption_scan_tokens', 'endpoint' => 'scan.decode_token', 'methods' => ['POST'], 'pattern' => '#^api/scan/decodetoken$#'],
            ['group' => 'encryption_scan_tokens', 'endpoint' => 'scan.submit_encrypted', 'methods' => ['POST'], 'pattern' => '#^api/scan/submitencrypteddata$#'],
            ['group' => 'encryption_scan_tokens', 'endpoint' => 'scan.get_encrypted', 'methods' => ['POST'], 'pattern' => '#^api/scan/getencrypteddata$#'],

            // 7. Features (explicit /api/scan/storeFeature before /api/scan/* fallback)
            ['group' => 'features_preferences', 'endpoint' => 'feat.get_features', 'methods' => ['*'], 'pattern' => '#^api/feature/get$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.store_feature', 'methods' => ['*'], 'pattern' => '#^api/feature/store$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.store_feature', 'methods' => ['POST'], 'pattern' => '#^api/scan/storefeature$#'],

            // 3. Card Scans & Merchant Scan Info
            ['group' => 'card_scans', 'endpoint' => 'scans.update_card_scan', 'methods' => ['*'], 'pattern' => '#^api/updatecardscan$#'],
            ['group' => 'card_scans', 'endpoint' => 'scans.get_card_scans', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/merchant/getcardscans$#'],
            ['group' => 'card_scans', 'endpoint' => 'scans.get_merchant_scan_info', 'methods' => ['*'], 'pattern' => '#^api/getmerchantscaninfo$#'],
            ['group' => 'card_scans', 'endpoint' => 'scans.update_merchant_scan_info', 'methods' => ['*'], 'pattern' => '#^api/updatemerchantscaninfo$#'],
            ['group' => 'card_scans', 'endpoint' => 'scans.other_scan_routes', 'methods' => ['*'], 'pattern' => '#^api/scan(/.*)?$#'],

            // 4. Merchant Admin IAM (explicit before /api/merchant/* catch-all)
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.list_admins', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/merchant/admins$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.create_admin', 'methods' => ['POST'], 'pattern' => '#^api/merchant/admins$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.update_permissions', 'methods' => ['PUT'], 'pattern' => '#^api/merchant/admins/[^/]+/permissions$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.update_status', 'methods' => ['PATCH'], 'pattern' => '#^api/merchant/admins/[^/]+/status$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.show_admin', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/merchant/admins/[^/]+$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.delete_admin', 'methods' => ['DELETE'], 'pattern' => '#^api/merchant/admins/[^/]+$#'],
            ['group' => 'merchant_admin_iam', 'endpoint' => 'iam.other', 'methods' => ['*'], 'pattern' => '#^api/merchant/admins(/.*)?$#'],

            // 5. Business Profile & KYC Verification
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.verification_status', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/business-profile/business-verification-status$#'],
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.decision', 'methods' => ['POST'], 'pattern' => '#^api/business-profile/decision$#'],
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.approved_profiles', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/business-profile/approved$#'],
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.submit_profile', 'methods' => ['POST'], 'pattern' => '#^api/business-profile$#'],
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.list_profiles', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/business-profile$#'],
            ['group' => 'business_profile_kyc', 'endpoint' => 'kyc.other', 'methods' => ['*'], 'pattern' => '#^api/business-profile(/.*)?$#'],

            // 6. Subscriptions & Packages
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.list_packages', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/packages$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.manage_packages', 'methods' => ['*'], 'pattern' => '#^api/packages/.+$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.get_subscription', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/subscriptions/getbyuseridormerchantid$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.custom_pricing', 'methods' => ['POST'], 'pattern' => '#^api/subscriptions/custompackagepricing$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.setup_renewal', 'methods' => ['POST'], 'pattern' => '#^api/subscriptions/setup-renewal$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.old_subscriptions', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/merchant/getoldsubscriptions$#'],
            ['group' => 'subscriptions_packages', 'endpoint' => 'subs.other_subscription_routes', 'methods' => ['*'], 'pattern' => '#^api/subscriptions(/.*)?$#'],

            // 7. Remaining Security Features, Display & Preferences
            ['group' => 'features_preferences', 'endpoint' => 'feat.card_preferences', 'methods' => ['*'], 'pattern' => '#^api/merchant/card-preferences$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.screen_detection', 'methods' => ['POST'], 'pattern' => '#^api/preferences/screen-detection$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.display_info_get', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/getmerchantdisplayinfo$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.display_info_update', 'methods' => ['*'], 'pattern' => '#^api/updatemerchantdisplayinfo$#'],
            ['group' => 'features_preferences', 'endpoint' => 'feat.documentation', 'methods' => ['*'], 'pattern' => '#^api/getdocumentation$#'],

            // 8. Devices, Locations & Merchant Catch-All
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.store_device_info', 'methods' => ['POST'], 'pattern' => '#^api/device-info$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.store_user_device_info', 'methods' => ['POST'], 'pattern' => '#^api/user-device-info$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.get_merchant_devices', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/device/merchant/[^/]+$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.get_all_devices', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/devices$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.store_location', 'methods' => ['POST'], 'pattern' => '#^api/merchant-location$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.get_merchant_locations', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/location/merchant/[^/]+$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.get_all_locations', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/locations$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.user_details', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/user/[^/]+/details$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.save_blocked_ip', 'methods' => ['POST'], 'pattern' => '#^api/merchant/blocked-ips$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.get_blocked_ips', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/merchant/blocked-ips$#'],
            ['group' => 'devices_locations_ips', 'endpoint' => 'dev.merchant_other', 'methods' => ['*'], 'pattern' => '#^api/merchant(/.*)?$#'],

            // 9. Super Admin Endpoints
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.access_all_scans', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/access-all-scans(/.*)?$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.old_subscriptions', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/access-all-old-subscriptions$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.documentation', 'methods' => ['POST'], 'pattern' => '#^api/superadmin/uploaddocumentation$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.documentation', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/getdocumentation$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.grant_subadmin', 'methods' => ['POST'], 'pattern' => '#^api/superadmin/grant-subadmin-access$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.store_show', 'methods' => ['POST'], 'pattern' => '#^api/superadmin/store$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.store_show', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/show$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.sub_businesses', 'methods' => ['POST'], 'pattern' => '#^api/superadmin/sub-business-store$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.sub_businesses', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/get-sub-business$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.sub_businesses', 'methods' => ['GET', 'HEAD'], 'pattern' => '#^api/superadmin/get-enterprise-sub-business$#'],
            ['group' => 'superadmin_endpoints', 'endpoint' => 'admin.other_superadmin', 'methods' => ['*'], 'pattern' => '#^api/superadmin(/.*)?$#'],

            // 10. Internal Admin Proxy Endpoints
            ['group' => 'internal_endpoints', 'endpoint' => 'internal.all', 'methods' => ['*'], 'pattern' => '#^api/internal(/.*)?$#'],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allEndpointKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $group) {
            foreach ($group['endpoints'] as $endpoint) {
                $keys[] = $endpoint['key'];
            }
        }
        return $keys;
    }

    /**
     * @return array<int, string>
     */
    public static function groupKeys(): array
    {
        return array_column(self::groups(), 'key');
    }

    /**
     * @return array<int, string>
     */
    public static function endpointKeysForGroup(string $groupKey): array
    {
        foreach (self::groups() as $group) {
            if ($group['key'] === $groupKey) {
                return array_column($group['endpoints'], 'key');
            }
        }
        return [];
    }

    /**
     * @return array<string, string>
     */
    public static function endpointLabels(): array
    {
        $labels = [];
        foreach (self::groups() as $group) {
            foreach ($group['endpoints'] as $endpoint) {
                $labels[$endpoint['key']] = $endpoint['label'];
            }
        }
        return $labels;
    }

    /**
     * @return array<string, string>
     */
    public static function groupLabels(): array
    {
        $labels = [];
        foreach (self::groups() as $group) {
            $labels[$group['key']] = $group['label'];
        }
        return $labels;
    }

    /**
     * Match an incoming request against the ordered registry matchers.
     *
     * @return array{group: string, endpoint: string}|null
     */
    public static function matchRequest(Request $request): ?array
    {
        $path = strtolower(trim($request->path(), '/'));
        $method = strtoupper($request->method());

        foreach (self::matchers() as $matcher) {
            if (!in_array('*', $matcher['methods'], true) && !in_array($method, $matcher['methods'], true)) {
                continue;
            }

            if (preg_match($matcher['pattern'], $path) === 1) {
                return [
                    'group' => $matcher['group'],
                    'endpoint' => $matcher['endpoint'],
                ];
            }
        }

        return null;
    }
}
