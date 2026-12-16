import { ref } from 'vue';

export function useApi() {
    const loading = ref(false);
    const error = ref(null);
    const fieldErrors = ref({});

    async function request(url, options = {}) {
        loading.value = true;
        error.value = null;
        fieldErrors.value = {};

        const token = localStorage.getItem('auth_token');
        const headers = {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            ...(token ? { Authorization: `Bearer ${token}` } : {}),
            ...(options.headers || {}),
        };

        try {
            const response = await fetch(`/api${url}`, {
                ...options,
                headers,
            });

            const data = await response.json().catch(() => ({}));

            if (!response.ok) {
                if (response.status === 401) {
                    localStorage.removeItem('auth_token');
                    localStorage.removeItem('auth_user');
                    window.location.href = '/login';
                }
                if (response.status === 422 && data.errors) {
                    fieldErrors.value = data.errors;
                }
                error.value = data.message || `Request gagal (${response.status})`;
                throw new Error(error.value);
            }

            return data;
        } finally {
            loading.value = false;
        }
    }

    return { loading, error, fieldErrors, request };
}
