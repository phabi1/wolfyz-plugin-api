<?php

namespace Wolf\Api;

class Admin
{

    public function setup()
    {
        add_action('admin_menu', [$this, 'registerMenu']);
        add_action('admin_init', [$this, 'registerSettings']);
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
        register_setting('wolf_api_settings', 'wolf_api_key');
        register_setting('wolf_api_settings', 'wolf_api_sandbox');

        add_settings_section(
            'wolf_api_settings',
            'API Credentials',
            [$this, 'renderApiSectionText'],
            'wolf_api_settings'
        );

        add_settings_field(
            'wolf_api_api_key',
            'API Key',
            [$this, 'renderApiKeyField'],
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
        echo '<p>Enter your HelloAsso API credentials below.</p>';
    }

    public function renderOrganizationSectionText()
    {
        echo '<p>Enter your HelloAsso organization slug (the part after helloasso.com/ in your URL).</p>';
    }

    public function renderApiKeyField()
    {
        $apiKey = get_option('wolf_api_key', '');
        echo '<input type="text" name="wolf_api_key" value="' . esc_attr($apiKey) . '" class="regular-text">';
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