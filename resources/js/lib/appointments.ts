const dateFormatter = new Intl.DateTimeFormat(undefined, {
    weekday: 'short',
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

/** Format an appointment's Y-m-d date, e.g. "Wed, 09.12.2026". */
export function formatAppointmentDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}

/** The appointment's time span, e.g. "09:00–10:00", "09:00" or "All day". */
export function formatAppointmentTime(appointment: {
    all_day: boolean;
    start_time: string | null;
    end_time?: string | null;
}): string {
    if (appointment.all_day || appointment.start_time === null) {
        return 'All day';
    }

    return appointment.end_time
        ? `${appointment.start_time}–${appointment.end_time}`
        : appointment.start_time;
}
