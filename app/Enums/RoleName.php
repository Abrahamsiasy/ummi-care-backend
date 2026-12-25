<?php

namespace App\Enums;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case ClinicalLead = 'clinical_lead';
    case Supervisor = 'supervisor';
    case Midwife = 'midwife';
    case DataClerk = 'data_clerk';
    case PartnerViewer = 'partner_viewer';
    case Mother = 'mother';
}
