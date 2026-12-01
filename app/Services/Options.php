<?php

namespace App\Services;

/** Closed option lists and display labels shared with the Angular app (src/contracts/options.ts). */
final class Options
{
    public const EMPLOYMENT = [
        'FARMER' => 'Farmer', 'AGRI_LABOUR' => 'Agricultural Labour', 'DAILY_WAGE' => 'Daily Wage Labour',
        'PRIVATE_JOB' => 'Private Job', 'GOVT_JOB' => 'Government Job', 'SELF_EMPLOYED' => 'Self Employed',
        'HOMEMAKER' => 'Homemaker', 'STUDENT' => 'Student', 'UNEMPLOYED' => 'Unemployed', 'OTHER' => 'Other',
    ];

    public const INCOME = [
        'BELOW_5K' => 'Below ₹5,000', 'FROM_5K_TO_10K' => '₹5,000–10,000',
        'FROM_10K_TO_20K' => '₹10,000–20,000', 'ABOVE_20K' => 'Above ₹20,000',
    ];

    public const ACTIVITY_TYPES = [
        'HEALTH_EDUCATION' => 'Health Education', 'AWARENESS_SESSION' => 'Awareness Session',
        'SCREENING_CAMP' => 'Screening Camp', 'TRAINING' => 'Training', 'OTHER' => 'Other',
    ];

    public const BLOOD_GROUPS = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public const CATEGORIES = ['GENERAL' => 'General', 'NA' => 'N/A', 'OBC' => 'OBC', 'SC' => 'SC', 'ST' => 'ST'];

    public const GENDERS = ['MALE' => 'Male', 'FEMALE' => 'Female', 'OTHER' => 'Other'];

    public const STAFF_STATUS = ['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive'];

    public const MEDICINE_REQUEST_STATUS = ['REQUESTED' => 'Requested', 'DISPATCHED' => 'Dispatched', 'DELIVERED' => 'Delivered'];

    /** Requisition dosage forms (old-app parity; src/contracts DOSAGE_FORM_LABELS). */
    public const DOSAGE_FORMS = [
        'TAB' => 'Tab', 'CAP' => 'Cap', 'SYRUP' => 'Syrup', 'SUSPENSION' => 'Suspension', 'INJECTION' => 'Injection',
        'DROPS' => 'Drops', 'OINTMENT' => 'Ointment', 'CREAM' => 'Cream', 'GEL' => 'Gel', 'SACHET' => 'Sachet',
        'INHALER' => 'Inhaler', 'OTHER' => 'Other',
    ];

    public const TRIMESTERS = ['FIRST' => 'First', 'SECOND' => 'Second', 'THIRD' => 'Third'];

    public const CALL_OUTCOMES = [
        'NOT_CALLED' => 'Not called', 'CONNECTED' => 'Connected', 'NO_ANSWER' => 'No answer',
        'SWITCHED_OFF' => 'Switched off', 'WRONG_NUMBER' => 'Wrong number',
    ];

    public const DEVICE_KEYS = ['bpMachine' => 'bp_machine', 'sugarMachine' => 'sugar_machine', 'hemoglobinMachine' => 'hemoglobin_machine', 'weightMachine' => 'weight_machine'];

    public const DEVICE_STATUSES = ['WORKING', 'NOT_WORKING', 'NA', 'PURCHASE_REQUESTED'];

    public const ATTACHMENT_KINDS = ['PROFILE_IMAGE', 'SIGNATURE', 'PRESCRIPTION', 'ACTIVITY_PHOTO', 'ATTENDANCE_PHOTO'];

    public const STAFF_SLUGS = ['doctors' => 'DOCTOR', 'counsellors' => 'COUNSELLOR', 'pharmacists' => 'PHARMACIST'];

    public static function bundleLists(): array
    {
        $opts = fn (array $labels) => array_map(fn ($v, $l) => ['value' => $v, 'label' => $l], array_keys($labels), $labels);

        return [
            'employment' => $opts(self::EMPLOYMENT),
            'income' => $opts(self::INCOME),
            'activityTypes' => $opts(self::ACTIVITY_TYPES),
            'bloodGroups' => array_map(fn ($v) => ['value' => $v, 'label' => $v], self::BLOOD_GROUPS),
            'categories' => $opts(self::CATEGORIES),
        ];
    }
}
