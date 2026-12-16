<?php

namespace App\Enums;

enum UserRole: string
{
    case TopDirector = 'top_director';
    case Manager = 'manager';
    case ProgramManager = 'program_manager';
    case AssistantManager = 'assistant_manager';
    case Accountant = 'accountant';
    case HeadSupervisor = 'head_supervisor';
    case AssistantSupervisor = 'assistant_supervisor';
    case Cook = 'cook';
    case Doctor = 'doctor';
    case Nurse = 'nurse';
    case Psychologist = 'psychologist';
    case Counsellor = 'counsellor';

    public function label(string $locale = 'en'): string
    {
        return match ($this) {
            self::TopDirector => $locale === 'sw' ? 'Mkurugenzi Mkuu' : 'Top Director',
            self::Manager => $locale === 'sw' ? 'Meneja Mkuu' : 'General Manager',
            self::ProgramManager => $locale === 'sw' ? 'Meneja wa Programu' : 'Program Manager',
            self::AssistantManager => $locale === 'sw' ? 'Meneja Msaidizi' : 'Assistant Manager',
            self::Accountant => $locale === 'sw' ? 'Mhasibu' : 'Accountant',
            self::HeadSupervisor => $locale === 'sw' ? 'Msimamizi Mkuu' : 'Head Supervisor',
            self::AssistantSupervisor => $locale === 'sw' ? 'Msimamizi Msaidizi' : 'Assistant Supervisor',
            self::Cook => $locale === 'sw' ? 'Mpishi' : 'Cook',
            self::Doctor => $locale === 'sw' ? 'Daktari' : 'Doctor',
            self::Nurse => $locale === 'sw' ? 'Nesi' : 'Nurse',
            self::Psychologist => $locale === 'sw' ? 'Mwanasaikolojia' : 'Psychologist',
            self::Counsellor => $locale === 'sw' ? 'Mshauri wa Uraibu' : 'Counsellor',
        };
    }

    public function tierGroup(): string
    {
        return match ($this) {
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::AssistantManager,
            self::Accountant => 'hq',
            self::Doctor,
            self::Nurse,
            self::Psychologist,
            self::Counsellor => 'clinical',
            self::HeadSupervisor,
            self::AssistantSupervisor,
            self::Cook => 'ops',
        };
    }

    public function scopeMode(): string
    {
        return match ($this) {
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::AssistantManager,
            self::Accountant => 'global',
            self::HeadSupervisor,
            self::AssistantSupervisor,
            self::Cook => 'single',
            self::Doctor,
            self::Nurse,
            self::Psychologist,
            self::Counsellor => 'multi',
        };
    }

    public function isGlobal(): bool
    {
        return $this->scopeMode() === 'global';
    }

    public function isClinical(): bool
    {
        return in_array($this, [
            self::Doctor,
            self::Nurse,
            self::Psychologist,
            self::Counsellor,
        ], true);
    }

    public function isFinanceOnly(): bool
    {
        return $this === self::Accountant;
    }

    public function canViewClinicalRecords(): bool
    {
        return ! in_array($this, [self::Cook, self::Accountant], true);
    }

    public function canManageAdmissions(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::AssistantManager,
            self::HeadSupervisor,
            self::AssistantSupervisor,
        ], true);
    }

    public function canWriteDailyOps(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::AssistantManager,
            self::HeadSupervisor,
            self::AssistantSupervisor,
            self::Psychologist,
            self::Counsellor,
        ], true);
    }

    public function canOverrideDailyLock(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::HeadSupervisor,
        ], true);
    }

    public function canManageGovernance(): bool
    {
        return in_array($this, [self::TopDirector, self::Manager], true);
    }

    public function canEditStaffAndRoles(): bool
    {
        return $this === self::TopDirector;
    }

    public function canApproveTransfersAndDischarges(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::HeadSupervisor,
        ], true);
    }

    public function canAccessDoctorWorkspace(): bool
    {
        return in_array($this, [self::Doctor, self::TopDirector], true);
    }

    public function canAccessNurseWorkspace(): bool
    {
        return in_array($this, [self::Nurse, self::Doctor, self::TopDirector], true);
    }

    public function canAccessPsychologistWorkspace(): bool
    {
        return in_array($this, [
            self::Psychologist,
            self::Counsellor,
            self::ProgramManager,
            self::Doctor,
            self::TopDirector,
        ], true);
    }

    public function canViewConfidentialPsychologyNotes(): bool
    {
        return in_array($this, [self::Psychologist, self::Doctor, self::TopDirector], true);
    }

    public function canViewClinicalLabAndDoctorTab(): bool
    {
        return in_array($this, [
            self::Doctor,
            self::Nurse,
            self::Psychologist,
            self::Counsellor,
            self::ProgramManager,
            self::TopDirector,
        ], true);
    }

    public function canManageBilling(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::AssistantManager,
            self::Accountant,
            self::HeadSupervisor,
        ], true);
    }

    public function canApproveBillingAdjustments(): bool
    {
        return in_array($this, [self::TopDirector, self::Manager], true);
    }

    public function canDispatchParentReports(): bool
    {
        return in_array($this, [
            self::TopDirector,
            self::Manager,
            self::ProgramManager,
            self::HeadSupervisor,
        ], true);
    }

    public function canManageKitchen(): bool
    {
        return in_array($this, [
            self::Cook,
            self::HeadSupervisor,
            self::AssistantSupervisor,
            self::AssistantManager,
            self::Manager,
            self::TopDirector,
        ], true);
    }

    public function canAccessInventory(): bool
    {
        return ! $this->isFinanceOnly();
    }

    public function canManageMaintenanceAndRequisitions(): bool
    {
        return true;
    }

    public function canEndorseRequisition(): bool
    {
        return in_array($this, [
            self::HeadSupervisor,
            self::AssistantManager,
            self::Accountant,
            self::Manager,
            self::TopDirector,
        ], true);
    }

    public function canApproveRequisition(): bool
    {
        return in_array($this, [self::Manager, self::TopDirector], true);
    }
}
