<?php

namespace Wolf\Api;

class Admin
{

    public function setup()
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_init', [$this, 'registerSettings']);
        // New credentials: the cached token belongs to the old ones.
        foreach (['wolf_api_client_id', 'wolf_api_client_secret', 'wolf_api_sandbox'] as $option) {
            add_action('update_option_' . $option, [TokenProvider::class, 'forget']);
        }
    }

    public function registerMenu()
    {
        add_submenu_page(
            'options-general.php',
            'Wolf',
            'Wolf',
            'manage_options',
            'wolf_api',
            [$this, 'renderSettingsPage']
        );
    }

    public function registerSettings()
    {
        register_setting('wolf_api_settings', 'wolf_api_client_id');
        register_setting('wolf_api_settings', 'wolf_api_client_secret', [
            // Empty field: keep the stored secret (it is never displayed).
            'sanitize_callback' => fn ($value) => ($value === '' || $value === null)
                ? get_option('wolf_api_client_secret', '')
                : $value,
        ]);
        register_setting('wolf_api_settings', 'wolf_api_sandbox');

        add_settings_section(
            'wolf_api_settings',
            'API Credentials',
            [$this, 'renderApiSectionText'],
            'wolf_api_settings'
        );

        add_settings_field(
            'wolf_api_client_id',
            'Client ID',
            [$this, 'renderClientIdField'],
            'wolf_api_settings',
            'wolf_api_settings'
        );

        add_settings_field(
            'wolf_api_client_secret',
            'Client secret',
            [$this, 'renderClientSecretField'],
            'wolf_api_settings',
            'wolf_api_settings'
        );

        add_settings_field(
            'wolf_api_sandbox',
            'Sandbox Mode',
            [$this, 'renderSandboxField'],
            'wolf_api_settings',
            'wolf_api_settings'
        );
    }

    public function renderApiSectionText()
    {
        echo '<p>OAuth client of the website on the auth server (client_credentials grant, role "Site web"). '
            . 'Leave empty to use the client of the OpenID Connect login plugin.</p>';
    }

    public function renderOrganizationSectionText()
    {
        echo '<p>Enter your HelloAsso organization slug (the part after helloasso.com/ in your URL).</p>';
    }

    public function renderClientIdField()
    {
        $clientId = get_option('wolf_api_client_id', '');
        echo '<input type="text" name="wolf_api_client_id" value="' . esc_attr($clientId) . '" class="regular-text" placeholder="wordpress">';
    }

    public function renderClientSecretField()
    {
        $placeholder = get_option('wolf_api_client_secret', '') !== '' ? 'Unchanged' : '';
        echo '<input type="password" name="wolf_api_client_secret" value="" class="regular-text" autocomplete="new-password" placeholder="' . esc_attr($placeholder) . '">';
    }

    public function renderSandboxField()
    {
        $sandbox = get_option('wolf_api_sandbox', '');
        echo '<input type="checkbox" name="wolf_api_sandbox" value="1"' . checked(1, $sandbox, false) . '>';
    }

    public function renderSettingsPage()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        // add error/update messages

        // check if the user have submitted the settings
        // WordPress will add the "settings-updated" $_GET parameter to the url
        if (isset($_GET['settings-updated'])) {
            // add settings saved message with the class of "updated"
            add_settings_error('wolf_api_messages', 'wolf_api_message', __('Settings Saved', 'wolf_api'), 'updated');
        }

        // show error/update messages
        settings_errors('wolf_api_messages');
        ?>
        <div class="wrap">
            <h1>Wolf API Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('wolf_api_settings'); ?>
                <?php do_settings_sections('wolf_api_settings'); ?>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}