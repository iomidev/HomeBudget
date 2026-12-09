export type AppointmentListItem = {
    id: number;
    title: string;
    date: string;
    all_day: boolean;
    start_time: string | null;
    end_time: string | null;
    location: string | null;
    notes: string | null;
    member: string;
    can_update: boolean;
    can_delete: boolean;
};

export type AppointmentFilters = {
    month: string;
    member: number | null;
};

export type EditableAppointment = {
    id: number;
    title: string;
    date: string;
    all_day: boolean;
    start_time: string | null;
    end_time: string | null;
    location: string | null;
    notes: string | null;
};

export type AppointmentDefaults = {
    date: string;
};

export type UpcomingAppointment = {
    id: number;
    title: string;
    date: string;
    all_day: boolean;
    start_time: string | null;
    member: string;
};
