export type PatientGender = 'male' | 'female';

export type PatientInsuranceType = 'none' | 'bpjs' | 'insurance';

export type Patient = {
    id: number;
    medical_record_no: string;
    nik: string | null;
    full_name: string;
    birth_place: string | null;
    birth_date: string | null;
    gender: PatientGender;
    gender_label: string;
    phone: string | null;
    is_incomplete: boolean;
};

export type PatientDetail = {
    id: number;
    medical_record_no: string;
    nik: string | null;
    full_name: string;
    birth_place: string | null;
    birth_date: string | null;
    estimated_age: number | null;
    gender: PatientGender;
    address: string | null;
    phone: string | null;
    email: string | null;
    blood_type: string | null;
    religion: string | null;
    marital_status: string | null;
    occupation: string | null;
    emergency_contact_name: string | null;
    emergency_contact_phone: string | null;
    insurance_type: PatientInsuranceType;
    insurance_no: string | null;
    is_incomplete: boolean;
};

export type PatientFilters = {
    search: string;
    birth_date: string | null;
    per_page: number;
    sort: string;
    direction: 'asc' | 'desc';
};
