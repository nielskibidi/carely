export type Clinic = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

export type ClinicOption = {
    id: number;
    code: string;
    name: string;
    is_active: boolean;
};

export type Doctor = {
    id: number;
    code: string;
    name: string;
    specialty: string;
    clinic: {
        id: number;
        name: string;
    } | null;
    is_active: boolean;
};

export type DoctorOption = {
    id: number;
    code: string;
    name: string;
    clinic: string | null;
};

export type DoctorFilterOption = {
    id: number;
    code: string;
    name: string;
};

export type ClinicFilterOption = {
    id: number;
    name: string;
};

export type DoctorSchedule = {
    id: number;
    doctor: {
        id: number;
        code: string;
        name: string;
    } | null;
    clinic: {
        id: number;
        name: string;
    } | null;
    day_of_week: number;
    start_time: string;
    end_time: string;
    quota: number;
    slot_minutes: number;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type MasterDataFilters = {
    search: string;
    per_page: number;
    sort: string;
    direction: 'asc' | 'desc';
};

export type ClinicFilters = MasterDataFilters & {
    status: 'active' | 'inactive' | 'all';
};

export type DoctorFilters = MasterDataFilters & {
    status: 'active' | 'inactive' | 'all';
    clinic: number | null;
};

export type DoctorScheduleFilters = MasterDataFilters & {
    doctor: number | null;
    clinic: number | null;
    day: number | null;
};
