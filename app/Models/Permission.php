<?php

namespace App\Models;

class Permission extends \Spatie\Permission\Models\Permission
{
    /**
     * Default Permissions of the Application.
     */
    public static function defaultPermissions()
    {
        return [
            'view_backend',
            'edit_settings',
            'view_logs',

            'generate_magic_link',

            'view_users',
            'add_users',
            'edit_users',
            'edit_users_permissions',
            'delete_users',
            'restore_users',
            'block_users',

            'view_roles',
            'add_roles',
            'edit_roles',
            'delete_roles',
            'restore_roles',

            'view_backups',
            'add_backups',
            'create_backups',
            'download_backups',
            'delete_backups',

            'view_students',
            'add_students',
            'edit_students',
            'delete_students',
            'restore_students',

            'view_courses',
            'add_courses',
            'create_courses',
            'edit_courses',
            'delete_courses',
            'restore_courses',

            'view_languages',
            'add_languages',
            'edit_languages',
            'delete_languages',
            'restore_languages',

            'view_enrollments',
            'add_enrollments',
            'edit_enrollments',
            'delete_enrollments',

            'view_email_templates',
            'add_email_templates',
            'edit_email_templates',
            'delete_email_templates',
            'restore_email_templates',
        ];
    }

    /**
     * Name should be lowercase.
     *
     * @param  string  $value  Name value
     */
    public function setNameAttribute($value)
    {
        $this->attributes['name'] = strtolower($value);
    }
}
