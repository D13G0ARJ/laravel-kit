const dateTime = new Intl.DateTimeFormat('es', {
    dateStyle: 'medium',
    timeStyle: 'short',
});

export const formatDateTime = (value: string | number): string =>
    dateTime.format(new Date(value));
