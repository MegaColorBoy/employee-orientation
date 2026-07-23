<?php

namespace App\Enums;

enum PermissionName: string
{
    case AccessAdminPanel = 'access_admin_panel';
    case ManageUsers = 'manage_users';
    case ManageDepartments = 'manage_departments';
    case ManageReferenceData = 'manage_reference_data';
    case ManageProgrammes = 'manage_programmes';
    case ViewAllOrientationSessions = 'view_all_orientation_sessions';
    case ReopenOrientationSessions = 'reopen_orientation_sessions';
    case ExportOrientationSessions = 'export_orientation_sessions';
    case ManageOidcBindings = 'manage_oidc_bindings';
    case ManageOperationalRecipients = 'manage_operational_recipients';
    case SubmitDepartmentOrientationSession = 'submit_department_orientation_session';
}
