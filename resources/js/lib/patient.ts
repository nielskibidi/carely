import type { PatientGender, PatientInsuranceType } from '@/types/patient';

const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

/**
 * Format a YYYY-MM-DD value as "5 Desember 2026" without timezone shifts.
 */
export function formatDate(value: string | null): string {
    if (value === null || value.length !== 10) {
        return '-';
    }

    const [year, month, day] = value.split('-').map(Number);

    if (!year || !month || !day) {
        return '-';
    }

    return `${day} ${MONTHS[month - 1] ?? '-'} ${year}`;
}

export const genderOptions: { value: PatientGender; label: string }[] = [
    { value: 'male', label: 'Laki-laki' },
    { value: 'female', label: 'Perempuan' },
];

export const insuranceOptions: {
    value: PatientInsuranceType;
    label: string;
}[] = [
    { value: 'none', label: 'Umum' },
    { value: 'bpjs', label: 'BPJS' },
    { value: 'insurance', label: 'Asuransi' },
];

export const bloodTypeOptions: string[] = ['A', 'B', 'AB', 'O'];
