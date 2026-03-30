<?php
// services/XeroLineClassifier.php

/**
 * Service for classifying payslip lines into appropriate types
 * Handles detection of earnings, leave, super, and reimbursements
 */
class XeroLineClassifier
{
    /**
     * Detect line type from description
     */
    public function detectLineType(string $lineDescription): string
    {
        $lineDescriptionLower = strtolower($lineDescription);

        // Check for super
        if (str_contains($lineDescriptionLower, 'superannuation')) {
            return 'super';
        }

        // Check for leave
        if ($this->isLeaveRelatedLine($lineDescriptionLower)) {
            return 'leave';
        }

        // CRITICAL FIX: Force Travel Km to be EARNINGS, not Reimbursement
        // Even though the name contains "Reimbursement", Xero treats this as an Earnings Allowance
        if (str_contains($lineDescriptionLower, 'travel kilom') ||
            str_contains($lineDescriptionLower, "travel km")) {
            return 'earnings';
        }

        // Check for actual reimbursements (Parking, etc.)
        if ($this->isReimbursement($lineDescriptionLower)) {
            return 'reimbursement';
        }

        // Default to earnings
        return 'earnings';
    }

    /**
     * Detect specific earnings rate name from description
     */
    public function detectRateName(string $lineDescription): ?string
    {
        $lineDescriptionLower = strtolower($lineDescription);

        // Check for reimbursement keywords first (highest priority)
        // These map to your local system names
        $isReimbursementKeyword = str_contains($lineDescriptionLower, 'reimbursement') ||
            str_contains($lineDescriptionLower, 'km') ||
            str_contains($lineDescriptionLower, 'kilometers') ||
            str_contains($lineDescriptionLower, 'kilometres');

        return match (true) {
            // Force Public Holiday to be unclassified so it's skipped by the sync service
            str_contains($lineDescriptionLower, 'public holiday') => null,

            // Mapped Name: "Travel Kilometers Reimbursement" (From your Mapping Screenshot)
            str_contains($lineDescriptionLower, 'travel kilometers reimbursement') ||
            str_contains($lineDescriptionLower, 'travel kilometres reimbursement') ||
            str_contains($lineDescriptionLower, "travel km's") => 'Travel Kilometers Reimbursement',

            // Overtime
            str_contains($lineDescriptionLower, 'overtime 1.5x') => 'Overtime 1.5x',
            str_contains($lineDescriptionLower, 'overtime 2.0x') => 'Overtime 2.0x',

            // Shift allowances
            str_contains($lineDescriptionLower, 'shift allowance 30%') => 'Shift Allowance 30%',
            str_contains($lineDescriptionLower, 'shift allowance 50%') => 'Shift Allowance 50%',
            str_contains($lineDescriptionLower, 'shift allowance 100%') => 'Shift Allowance 100%',

            // Travel and allowances
            str_contains($lineDescriptionLower, 'travel time') => 'Travel Time',
            str_contains($lineDescriptionLower, 'site allowance 1') => 'Site Allowance 1',
            str_contains($lineDescriptionLower, 'site allowance 2') => 'Site Allowance 2',
            str_contains($lineDescriptionLower, 'daily travel allowance') => 'Daily Travel Allowance',
            str_contains($lineDescriptionLower, 'meal allowance') => 'Meal Allowance',

            // Default to Regular Hours if not a reimbursement
            !$isReimbursementKeyword => 'Regular Hours',

            // If none match and it's a reimbursement keyword, return null
            default => null,
        };
    }

    /**
     * Detect reimbursement type from description
     */
    public function detectReimbursementType(string $lineDescription): ?string
    {
        $lineDescriptionLower = strtolower($lineDescription);

        return match (true) {
            str_contains($lineDescriptionLower, 'parking') => 'Parking',
            str_contains($lineDescriptionLower, 'other reimbursable costs') ||
            str_contains($lineDescriptionLower, 'other expenses') => 'Other Reimbursable Costs',
            default => null,
        };
    }

    /**
     * Check if line is leave-related
     */
    public function isLeaveRelatedLine(string $lineDescriptionLower): bool
    {
        $leaveKeywords = [
            'roster day off',
            'annual leave',
            'sick leave',
            'personal leave',
            'school',
            'public holiday',
            'leave',
            'rdo'
        ];

        foreach ($leaveKeywords as $keyword) {
            if (str_contains($lineDescriptionLower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if line is a reimbursement
     */
    public function isReimbursement(string $lineDescriptionLower): bool
    {
        return str_contains($lineDescriptionLower, 'parking') ||
            str_contains($lineDescriptionLower, 'reimbursement') ||
            str_contains($lineDescriptionLower, 'km') ||
            str_contains($lineDescriptionLower, 'kilometers') ||
            str_contains($lineDescriptionLower, 'kilometres');
    }

    /**
     * Detect leave type from description
     */
    public function detectLeaveType(string $lineDescription): ?string
    {
        $lineDescriptionLower = strtolower($lineDescription);

        return match (true) {
            str_contains($lineDescriptionLower, 'roster day off') => 'Roster Day Off',
            str_contains($lineDescriptionLower, 'annual leave') => 'Annual Leave',
            str_contains($lineDescriptionLower, 'sick leave') ||
            str_contains($lineDescriptionLower, 'personal leave') => 'Sick Leave',
            str_contains($lineDescriptionLower, 'school') => 'School',
            default => null,
        };
    }
}