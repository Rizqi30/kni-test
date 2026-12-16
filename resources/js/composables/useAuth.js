import { ref } from 'vue';
import { useApi } from './useApi';

const user = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'));

export function useAuth() {
    const { loading, error, request } = useApi();

    async function login(email, password) {
        const data = await request('/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
        });

        localStorage.setItem('auth_token', data.token);
        localStorage.setItem('auth_user', JSON.stringify(data.user));
        user.value = data.user;
        return data.user;
    }

    async function logout() {
        try {
            await request('/logout', { method: 'POST' });
        } finally {
            localStorage.removeItem('auth_token');
            localStorage.removeItem('auth_user');
            user.value = null;
        }
    }

    return { user, loading, error, login, logout };
}
