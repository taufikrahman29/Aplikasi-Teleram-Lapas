import axios from 'axios';

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

export const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
    },
});

export function formatDateId(dateStr?: string | null): string {
    if (!dateStr) return '-';
    const parts = dateStr.split('T')[0].split('-');
    if (parts.length !== 3) return dateStr;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

export function extractErrorMessage(err: any): string {
    if (err?.response?.data?.errors) {
        const firstKey = Object.keys(err.response.data.errors)[0];
        if (firstKey) return err.response.data.errors[firstKey][0];
    }
    return err?.response?.data?.message || err?.message || 'Terjadi kesalahan pada server.';
}

