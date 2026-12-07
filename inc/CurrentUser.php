<?php

namespace Wolf\Api;

/**
 * Club account of the signed-in WordPress user, as linked by the wolf-auth
 * login plugin.
 */
class CurrentUser
{
    /** Auth server user id ("sub"), or null when not signed in through it. */
    public static function subject(): ?string
    {
        if (!is_user_logged_in() || !function_exists('wolf_auth_subject')) {
            return null;
        }

        return wolf_auth_subject();
    }

    /**
     * Access token of the user for the club API, refreshed by wolf-auth when
     * it expires, or null when the user must sign in again.
     */
    public static function accessToken(): ?string
    {
        if (!is_user_logged_in() || !function_exists('wolf_auth_access_token')) {
            return null;
        }

        return wolf_auth_access_token();
    }
}
