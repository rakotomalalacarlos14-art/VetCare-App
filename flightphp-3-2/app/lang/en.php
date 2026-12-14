<?php
/** Interface texts in English. Same keys as fr.php (checked by tests/langues.php). */
return [
    // Menu and header
    'nav.home'           => 'Home',
    'nav.verify'         => 'Verify my address',
    'nav.dashboard'      => 'Dashboard',
    'nav.clients'        => 'Clients',
    'nav.products'       => 'Products',
    'nav.orders'         => 'Orders',
    'nav.trash'          => 'Trash',
    'nav.journal'        => 'Audit log',
    'nav.login'          => 'Log in',
    'nav.register'       => 'Sign up',
    'nav.profile'        => 'My profile',
    'nav.logout'         => 'Log out',
    'nav.logout_loading' => 'Logging out…',
    'nav.breadcrumb'     => 'Breadcrumb',

    // Roles
    'role.utilisateur'    => 'User',
    'role.gestionnaire'   => 'Manager',
    'role.administrateur' => 'Administrator',

    // Messages and form errors
    'flash.success'    => '✔ Success:',
    'flash.error'      => '✖ Error:',
    'form.errors_one'  => '✖ 1 field to fix',
    'form.errors_many' => '✖ :count fields to fix',

    // Home
    'home.title'    => 'Welcome to VetCare',
    'home.intro'    => 'Veterinary clinic management: clients, animals, products and orders.',
    'home.login'    => 'Log in',
    'home.register' => 'Create an account',
    'home.clients'  => 'See clients',

    // Preferences
    'prefs.link'           => 'My preferences (language, notifications)',
    'prefs.title'          => 'My preferences',
    'prefs.intro'          => 'Your choices are saved with your account: you get them back on any computer or browser.',
    'prefs.language'       => 'Application language',
    'prefs.notifications'  => 'Show notifications (low stock and overdue order alerts on the dashboard)',
    'prefs.security_mails' => 'Account security e-mails (forgotten password, address change) are always sent.',
    'prefs.notifications_label' => 'Notifications',
    'prefs.no_notifications' => 'No notifications for your role: low stock and overdue order alerts are for managers and administrators.',
    'prefs.alerts_off'       => 'Dashboard alerts are hidden (notifications turned off in your preferences).',
    'prefs.alerts_on_link'   => 'Turn notifications back on',
    'prefs.save'           => 'Save',
    'prefs.saving'         => 'Saving…',
    'prefs.saved'          => 'Your preferences have been saved.',
    'prefs.error_locale'   => 'Choose a language from the list.',

    // Connexion
    'auth.logged_in' => 'You are logged in.',

    // Connection loss
    'net.offline' => '⚠ You are offline: pages and forms will not work until the connection is back.',
    'net.online'  => '✔ Connection restored.',
    'net.send_failed' => '✖ Sending failed: the server is not answering, the network connection is probably down. What you typed is still here. Check the connection, then click the button again.',
    'net.draft_restored' => '↺ What you typed before (not sent) has been put back in the form. Check it, then save.',
    'net.retry'          => 'Try sending again',
    'net.retrying'       => 'Trying again…',
    'net.back_online'    => '✔ The connection is back: you can try again.',
];
